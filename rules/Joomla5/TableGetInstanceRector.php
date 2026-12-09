<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla5
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Joomla5;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Expression;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces Table::getInstance($type) static calls with direct instantiation.
 *
 * The replacement class FQN is resolved by first checking whether a component-specific
 * table class exists (requires `component_namespace` configuration and autoloadPaths),
 * then falling back to the core Joomla\CMS\Table\<Type> namespace.
 *
 * The type is normalised like Table::getInstance() does it (invalid characters stripped,
 * first letter upper-cased). Core classes are only used when they actually exist: they are
 * looked up via the ReflectionProvider and, when Joomla is not autoloadable, in a list of
 * the core Joomla 5 table classes. Unknown types are skipped.
 *
 * The database is taken from a literal `['dbo' => $db]` config argument, otherwise from
 * Factory::getContainer()->get(DatabaseInterface::class), exactly like Table::getInstance().
 *
 * Only handles assignment expressions ($var = Table::getInstance('Type')) where
 * the type argument is a string literal, the optional second argument (prefix)
 * is the default 'JTable' and the optional third argument (config) is an array literal.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla5\TableGetInstanceRector\TableGetInstanceRectorTest
 */
final class TableGetInstanceRector extends AbstractRector implements ConfigurableRectorInterface
{
    public const COMPONENT_NAMESPACE = 'component_namespace';

    private const TABLE_CLASS = 'Joomla\\CMS\\Table\\Table';

    private const CORE_TABLE_NAMESPACE = 'Joomla\\CMS\\Table\\';

    /**
     * Concrete core table classes of Joomla 5 (libraries/src/Table), used when the
     * Joomla classes are not known to the ReflectionProvider.
     */
    private const CORE_TABLES = [
        'Asset',
        'Category',
        'Content',
        'ContentHistory',
        'ContentType',
        'CoreContent',
        'Extension',
        'Language',
        'Menu',
        'MenuType',
        'Module',
        'Tuf',
        'Ucm',
        'Update',
        'UpdateSite',
        'User',
        'Usergroup',
        'ViewLevel',
    ];

    private string $componentNamespace = '';

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function configure(array $configuration): void
    {
        $this->componentNamespace = $configuration[self::COMPONENT_NAMESPACE] ?? '';
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace Table::getInstance() with direct class instantiation',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
use Joomla\CMS\Table\Table;

$table = Table::getInstance('Content');
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
use Joomla\CMS\Table\Table;

$table = new \Joomla\CMS\Table\Content(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
CODE_SAMPLE,
                    [self::COMPONENT_NAMESPACE => 'Acme\\Component\\Example']
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Expression::class];
    }

    /**
     * @param Expression $node
     */
    public function refactor(Node $node): ?Node
    {
        if (!$node->expr instanceof Assign) {
            return null;
        }

        $assign = $node->expr;

        if (!$assign->expr instanceof StaticCall) {
            return null;
        }

        $call = $assign->expr;

        if (!$this->isName($call->class, self::TABLE_CLASS)) {
            return null;
        }

        if (!$this->isName($call->name, 'getInstance')) {
            return null;
        }

        $tableType = $this->extractTableType($call);

        if ($tableType === null) {
            return null;
        }

        $fqn = $this->resolveTableFqn($tableType);

        if ($fqn === null) {
            return null;
        }

        $db = $this->resolveDatabase($call);

        if ($db === null) {
            return null;
        }

        $assign->expr = new New_(new Name\FullyQualified($fqn), [new Arg($db)]);

        return $node;
    }

    /**
     * Returns the database expression to pass to the table constructor: the 'dbo' entry of a
     * literal config array, or the container database like Table::getInstance() does.
     * Returns null when the config argument cannot be evaluated statically.
     */
    private function resolveDatabase(StaticCall $call): ?Expr
    {
        $default = new MethodCall(
            new StaticCall(new Name\FullyQualified('Joomla\\CMS\\Factory'), 'getContainer'),
            'get',
            [new Arg(new ClassConstFetch(new Name\FullyQualified('Joomla\\Database\\DatabaseInterface'), 'class'))]
        );

        if (\count($call->args) < 3) {
            return $default;
        }

        $configArg = $call->args[2];

        if (!$configArg instanceof Arg || !$configArg->value instanceof Array_) {
            return null;
        }

        $db = null;

        foreach ($configArg->value->items as $item) {
            if ($item->unpack || !$item->key instanceof String_) {
                return null;
            }

            if ($item->key->value === 'dbo') {
                $db = $item->value;
            }
        }

        return $db ?? $default;
    }

    private function extractTableType(StaticCall $call): ?string
    {
        if ($call->args === []) {
            return null;
        }

        $firstArg = $call->args[0];

        if (!$firstArg instanceof Arg || !$firstArg->value instanceof String_) {
            return null;
        }

        // If a second argument (prefix) is given, only accept the default 'JTable'
        if (\count($call->args) >= 2) {
            $secondArg = $call->args[1];

            if (!$secondArg instanceof Arg || !$secondArg->value instanceof String_) {
                return null;
            }

            if ($secondArg->value->value !== 'JTable') {
                return null;
            }
        }

        // Same normalisation as Table::getInstance()
        $type = (string) preg_replace('/[^A-Z0-9_\\.-]/i', '', $firstArg->value->value);

        return $type === '' ? null : ucfirst($type);
    }

    private function resolveTableFqn(string $type): ?string
    {
        if ($this->componentNamespace !== '') {
            $componentClass = $this->resolveExistingClass(
                $this->componentNamespace . '\\Administrator\\Table\\' . $type . 'Table'
            );

            if ($componentClass !== null) {
                return $componentClass;
            }
        }

        $coreClass = $this->resolveExistingClass(self::CORE_TABLE_NAMESPACE . $type);

        if ($coreClass !== null && $coreClass !== self::TABLE_CLASS && $coreClass !== self::CORE_TABLE_NAMESPACE . 'Nested') {
            return $coreClass;
        }

        // Joomla is not autoloadable: fall back to the known core table classes
        foreach (self::CORE_TABLES as $coreTable) {
            if (strcasecmp($coreTable, $type) === 0) {
                return self::CORE_TABLE_NAMESPACE . $coreTable;
            }
        }

        return null;
    }

    /**
     * Returns the class name with its declared casing when it is a known, instantiable class.
     */
    private function resolveExistingClass(string $className): ?string
    {
        if (!$this->reflectionProvider->hasClass($className)) {
            return null;
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        if (!$classReflection->isClass() || $classReflection->isAbstract()) {
            return null;
        }

        return $classReflection->getName();
    }
}
