<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Joomla6\Plugin;

use Joomla\Rector\Extension\ExtensionTemplateFactory;
use Joomla\Rector\FileSystem\AddedFileCollectorService;
use Joomla\Rector\FileSystem\AddedFileWithContent;
use Joomla\Rector\Joomla3\MVC\FileRenameCollectorService;
use Joomla\Rector\NodeManipulator\NamespaceWrapper;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeVisitor;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Lifts a legacy single file plugin onto the DI based structure.
 *
 * A legacy plugin is `plugins/<group>/<element>/<element>.php` holding a `Plg<Group><Element>`
 * class, with no `services/provider.php`. The rule
 *
 *   - namespaces the plugin class as `<Vendor>\Plugin\<Group>\<Name>\Extension\<Name>`,
 *   - registers the move of the class file to `src/Extension/<Name>.php` with the
 *     FileRenameCollectorService, which writes the rename.php the user runs once, and
 *   - creates `services/provider.php` through the AddedFileCollectorService.
 *
 * The class file moves two levels deeper, so `__DIR__` and `dirname(__FILE__)` based paths in it
 * are rebased onto the plugin root (`dirname(__DIR__, 2)`).
 *
 * The provider template is derived from plugins/content/joomla/services/provider.php of
 * Joomla 6.1.2.
 *
 * The vendor namespace is mandatory configuration. Guessing it is not an option: the rule would
 * otherwise occupy the `Joomla\` namespace of the core with third party code.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\Plugin\PluginServiceProviderRector\PluginServiceProviderRectorTest
 */
final class PluginServiceProviderRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * Configuration key for the vendor part of the namespace, e.g. `Acme`.
     */
    public const VENDOR_NAMESPACE = 'vendor_namespace';

    /**
     * Node attribute that marks a `__DIR__` this rule has already rebased.
     */
    private const REBASED = 'jrector_rebased_dir';

    private string $vendorNamespace = '';

    public function __construct(
        private readonly FileRenameCollectorService $fileRenameCollectorService,
        private readonly AddedFileCollectorService $addedFileCollectorService,
        private readonly ExtensionTemplateFactory $templateFactory,
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $vendorNamespace = $configuration[self::VENDOR_NAMESPACE] ?? '';

        if (\is_string($vendorNamespace)) {
            $this->vendorNamespace = trim($vendorNamespace, '\\');
        }
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Convert a legacy single file plugin to the namespaced structure with a service provider',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
// File: plugins/content/example/example.php
class PlgContentExample extends CMSPlugin
{
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
// File: plugins/content/example/src/Extension/Example.php (moved by rename.php)
namespace Acme\Plugin\Content\Example\Extension;

class Example extends CMSPlugin
{
}
// plus a generated plugins/content/example/services/provider.php
CODE_SAMPLE,
                    [self::VENDOR_NAMESPACE => 'Acme']
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [FileNode::class];
    }

    public function refactor(Node $node): ?Node
    {
        // Without a vendor namespace the rule cannot produce a valid namespace, so it stays off.
        if ($this->vendorNamespace === '') {
            return null;
        }

        $filePath = str_replace('\\', '/', $this->getFile()->getFilePath());

        $plugin = $this->matchLegacyPluginFile($filePath);

        if ($plugin === null) {
            return null;
        }

        [$pluginRoot, $group, $element] = $plugin;

        // Idempotence: an already converted plugin has a service provider.
        if (is_file($pluginRoot . '/services/provider.php')) {
            return null;
        }

        /** @var FileNode $node */
        $class = $this->findPluginClass($node, $group, $element);

        if ($class === null) {
            return null;
        }

        $name            = $this->toStudlyCase($element);
        $pluginNamespace = \sprintf(
            '%s\\Plugin\\%s\\%s',
            $this->vendorNamespace,
            $this->toStudlyCase($group),
            $name
        );

        // 1. Move the class file under src/Extension/.
        $this->fileRenameCollectorService->addRename(
            $pluginRoot,
            $this->getFile()->getFilePath(),
            $pluginRoot . '/src/Extension/' . $name . '.php'
        );

        // The file ends up two levels deeper, in src/Extension/.
        $this->rebaseFileRelativePaths($node->stmts);

        // 2. Create the service provider.
        $this->addedFileCollectorService->addFile(
            new AddedFileWithContent(
                $pluginRoot . '/services/provider.php',
                $this->templateFactory->pluginProvider($pluginNamespace, $group, $element, $name)
            )
        );

        // 3. Namespace the class and shorten its name, so the moved file is autoloadable.
        return $this->namespaceClass($node, $class, $pluginNamespace . '\\Extension', $name);
    }

    // -------------------------------------------------------------------------

    /**
     * Matches `plugins/<group>/<element>/<element>.php`.
     *
     * @return array{0: string, 1: string, 2: string}|null Plugin root, group and element.
     */
    private function matchLegacyPluginFile(string $filePath): ?array
    {
        if (preg_match('#^(.*/plugins/([^/]+)/([^/]+))/([^/]+)\.php(?:\.inc)?$#i', $filePath, $matches) !== 1) {
            return null;
        }

        [, $pluginRoot, $group, $element, $fileName] = $matches;

        // Only the plugin entry file itself, not some other PHP file in the folder.
        if (strcasecmp($fileName, $element) !== 0) {
            return null;
        }

        return [$pluginRoot, strtolower($group), strtolower($element)];
    }

    /**
     * Returns the plugin class of the file, i.e. the top level, not yet namespaced class that
     * extends CMSPlugin. The file may hold helper classes as well, so the first class is not
     * necessarily the plugin. When this is ambiguous, the class name Joomla instantiates decides.
     */
    private function findPluginClass(FileNode $fileNode, string $group, string $element): ?Class_
    {
        $classes = [];

        foreach ($fileNode->stmts as $stmt) {
            // Already namespaced — nothing to convert.
            if ($stmt instanceof Namespace_) {
                return null;
            }

            if ($stmt instanceof Class_ && $stmt->name instanceof Identifier && $stmt->extends !== null) {
                $classes[] = $stmt;
            }
        }

        $classMap = [];

        foreach ($classes as $class) {
            $classMap[strtolower((string) $class->name)] = $class;
        }

        $pluginClasses = array_values(array_filter(
            $classes,
            fn (Class_ $class): bool => $this->extendsCmsPlugin($class, $classMap, [])
        ));

        if (\count($pluginClasses) === 1) {
            return $pluginClasses[0];
        }

        // Several plugin classes, or a parent the reflection does not know: fall back to the class
        // name the plugin loader of Joomla instantiates (see ExtensionManagerTrait::loadPluginFromFilesystem()).
        $candidates = $pluginClasses === [] ? $classes : $pluginClasses;
        $names      = ['Plg' . str_replace('-', '', $group) . $element];

        if ($group === 'editors-xtd') {
            $names[] = 'PlgButton' . $element;
        }

        $matches = array_values(array_filter(
            $candidates,
            static function (Class_ $class) use ($names): bool {
                foreach ($names as $name) {
                    if (strcasecmp((string) $class->name, $name) === 0) {
                        return true;
                    }
                }

                return false;
            }
        ));

        return \count($matches) === 1 ? $matches[0] : null;
    }

    /**
     * Whether the class extends CMSPlugin (or its legacy alias JPlugin), directly or through a
     * parent class, which may be declared in the same file.
     *
     * @param array<string, Class_> $classMap Classes of the file, keyed by lower case name.
     * @param array<string, true>   $visited  Guards against inheritance cycles.
     */
    private function extendsCmsPlugin(Class_ $class, array $classMap, array $visited): bool
    {
        if ($class->extends === null) {
            return false;
        }

        $parentName = ltrim((string) $this->getName($class->extends), '\\');
        $parentKey  = strtolower($parentName);

        if (\in_array($parentKey, ['joomla\\cms\\plugin\\cmsplugin', 'jplugin'], true)) {
            return true;
        }

        if (isset($classMap[$parentKey])) {
            return !isset($visited[$parentKey])
                && $this->extendsCmsPlugin($classMap[$parentKey], $classMap, $visited + [$parentKey => true]);
        }

        if (!$this->reflectionProvider->hasClass($parentName)) {
            return false;
        }

        $parentReflection = $this->reflectionProvider->getClass($parentName);

        return $parentReflection->is('Joomla\\CMS\\Plugin\\CMSPlugin')
            || \in_array('Joomla\\CMS\\Plugin\\CMSPlugin', $parentReflection->getParentClassesNames(), true);
    }

    /**
     * Rebases paths relative to the plugin entry file onto the plugin root, as the file moves to
     * src/Extension/: `__DIR__` becomes `dirname(__DIR__, 2)`, `dirname(__FILE__)` becomes
     * `dirname(__DIR__, 2)` and `dirname(__DIR__, n)` becomes `dirname(__DIR__, n + 2)`.
     *
     * Constant expressions (constants, property and parameter defaults) cannot hold a function
     * call; there `__DIR__ . '/path'` becomes `__DIR__ . '/../../path'`, anything else is left alone.
     * A bare `__FILE__` keeps pointing to the class file itself and is left alone too.
     *
     * @param Node\Stmt[] $stmts
     */
    private function rebaseFileRelativePaths(array $stmts): void
    {
        $this->traverseNodesWithCallable($stmts, function (Node $node): int|Node|null {
            if (
                $node instanceof Node\Stmt\ClassConst
                || $node instanceof Node\Stmt\Const_
                || $node instanceof Node\Stmt\Property
                || $node instanceof Node\Stmt\EnumCase
                || $node instanceof Node\Param
                || $node instanceof Node\StaticVar
                || $node instanceof Node\AttributeGroup
            ) {
                $this->traverseNodesWithCallable($node, static function (Node $node): ?Node {
                    if (
                        $node instanceof Node\Expr\BinaryOp\Concat
                        && $node->left instanceof Node\Scalar\MagicConst\Dir
                        && $node->right instanceof Node\Scalar\String_
                        && str_starts_with($node->right->value, '/')
                    ) {
                        $node->right = new Node\Scalar\String_('/../..' . $node->right->value);

                        return $node;
                    }

                    return null;
                });

                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if ($node instanceof Node\Expr\FuncCall && $this->isName($node, 'dirname')) {
                return $this->rebaseDirname($node);
            }

            if ($node instanceof Node\Scalar\MagicConst\Dir && $node->getAttribute(self::REBASED) !== true) {
                return $this->createPluginRootDir(2);
            }

            return null;
        });
    }

    /**
     * `dirname(__FILE__ [, n])` and `dirname(__DIR__ [, n])` with a literal level, rebased.
     */
    private function rebaseDirname(Node\Expr\FuncCall $funcCall): ?Node\Expr\FuncCall
    {
        if ($funcCall->isFirstClassCallable()) {
            return null;
        }

        $args = $funcCall->getArgs();

        if ($args === [] || \count($args) > 2 || $args[0]->unpack || $args[0]->name !== null) {
            return null;
        }

        $levels = 1;

        if (isset($args[1])) {
            if (!$args[1]->value instanceof Node\Scalar\Int_ || $args[1]->unpack || $args[1]->name !== null) {
                return null;
            }

            $levels = $args[1]->value->value;
        }

        $path = $args[0]->value;

        if ($path instanceof Node\Scalar\MagicConst\File) {
            // dirname(__FILE__, n) equals dirname(__DIR__, n - 1).
            return $this->createPluginRootDir($levels + 1);
        }

        if ($path instanceof Node\Scalar\MagicConst\Dir && $path->getAttribute(self::REBASED) !== true) {
            return $this->createPluginRootDir($levels + 2);
        }

        return null;
    }

    /**
     * `dirname(__DIR__, $levels)`, marked so that the traversal does not rebase it again.
     */
    private function createPluginRootDir(int $levels): Node\Expr\FuncCall
    {
        $dir = new Node\Scalar\MagicConst\Dir();
        $dir->setAttribute(self::REBASED, true);

        return $this->nodeFactory->createFuncCall('dirname', [$dir, new Node\Scalar\Int_($levels)]);
    }

    /**
     * Wraps the file statements in a namespace and renames the class.
     */
    private function namespaceClass(FileNode $fileNode, Class_ $class, string $namespace, string $className): FileNode
    {
        $class->name = new Identifier($className);

        $fileNode->stmts = NamespaceWrapper::wrap($fileNode->stmts, $namespace);

        return $fileNode;
    }

    /**
     * `latest_news` becomes `LatestNews`.
     */
    private function toStudlyCase(string $value): string
    {
        $parts = preg_split('/[_\-]+/', $value) ?: [];

        return implode('', array_map(static fn (string $part): string => ucfirst($part), $parts));
    }
}
