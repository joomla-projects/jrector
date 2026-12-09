<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Joomla6\Template;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PHPStan\Reflection\ReflectionProvider;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces `Factory::getDocument()` with the getter that fits the context.
 *
 * The static access bypasses the DI container and makes code untestable. Depending on the
 * context a suitable getter already exists, in the same spirit as GetDboToGetDatabaseRector and
 * CurrentUserInterfaceGetUserRector.
 *
 * The order of the checks is binding, first match wins:
 *
 *   1. the class implements `Joomla\CMS\Document\DocumentAwareInterface` => `$this->getDocument()`
 *   2. the class has a `getApplication()` => `$this->getApplication()->getDocument()`
 *   3. a variable assigned from `Factory::getApplication()` earlier in the same or an enclosing
 *      statement list, and visible in the current function/closure scope => `$app->getDocument()`
 *   4. otherwise the call is left alone
 *
 * Checks 1 and 2 need `$this`, so they are not used in static methods, static closures/arrow
 * functions and anonymous classes.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\Template\FactoryGetDocumentRector\FactoryGetDocumentRectorTest
 */
final class FactoryGetDocumentRector extends AbstractRector
{
    private const DOCUMENT_AWARE_INTERFACE = 'Joomla\\CMS\\Document\\DocumentAwareInterface';

    private const PLUGIN_ANCESTOR = 'Joomla\\CMS\\Plugin\\CMSPlugin';

    /**
     * Short names accepted for the Factory, so JFactory and the FQN form are covered too.
     *
     * @var string[]
     */
    private const FACTORY_NAMES = ['Factory', 'JFactory'];

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace Factory::getDocument() with the getter that fits the context',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class ExampleView implements DocumentAwareInterface
{
    public function display($tpl = null)
    {
        $doc = Factory::getDocument();
        $doc->setTitle('Example');
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class ExampleView implements DocumentAwareInterface
{
    public function display($tpl = null)
    {
        $doc = $this->getDocument();
        $doc->setTitle('Example');
    }
}
CODE_SAMPLE
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Class_::class, FileNode::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Class_) {
            return $this->refactorClass($node);
        }

        /** @var FileNode $node */
        return $this->refactorFileScope($node);
    }

    // -------------------------------------------------------------------------

    private function refactorClass(Class_ $class): ?Class_
    {
        if ($class->isAnonymous()) {
            return null;
        }

        // Checks 1 and 2 apply to the whole class.
        $classLevelReplacement = null;

        if ($this->implementsDocumentAware($class)) {
            $classLevelReplacement = new MethodCall(new Variable('this'), 'getDocument');
        } elseif ($this->hasApplicationGetter($class)) {
            $classLevelReplacement = new MethodCall(
                new MethodCall(new Variable('this'), 'getApplication'),
                'getDocument'
            );
        }

        $hasChanged = false;

        foreach ($class->getMethods() as $method) {
            if ($method->stmts === null) {
                continue;
            }

            // There is no $this in a static method, but check 3 may still apply.
            $thisReplacement = $method->isStatic() ? null : $classLevelReplacement;

            if ($this->replaceInStatements($method->stmts, $thisReplacement, null)) {
                $hasChanged = true;
            }
        }

        return $hasChanged ? $class : null;
    }

    /**
     * Handles calls outside any class, e.g. directly in a template file. Only check 3 can apply
     * there, because there is no `$this`.
     */
    private function refactorFileScope(FileNode $fileNode): ?FileNode
    {
        return $this->replaceInStatements($fileNode->stmts, null, null) ? $fileNode : null;
    }

    /**
     * Walks a statement list in order. Check 3 only uses an application variable that was assigned
     * in an earlier statement of this list or of an enclosing one, so it is known to exist.
     *
     * @param Node[] $stmts
     */
    private function replaceInStatements(array $stmts, ?Expr $thisReplacement, ?string $applicationVariable): bool
    {
        $hasChanged = false;

        foreach ($stmts as $stmt) {
            if ($this->replaceInChildren($stmt, $thisReplacement, $applicationVariable)) {
                $hasChanged = true;
            }

            if ($stmt instanceof Expression) {
                $applicationVariable = $this->matchApplicationAssignment($stmt->expr) ?? $applicationVariable;
            }
        }

        return $hasChanged;
    }

    /**
     * Replaces the calls below $node, honouring the scopes of functions, closures and classes.
     */
    private function replaceInChildren(Node $node, ?Expr $thisReplacement, ?string $applicationVariable): bool
    {
        // Named classes are handled by refactorClass(); in anonymous ones $this is another object.
        if ($node instanceof Class_) {
            return false;
        }

        if ($node instanceof Function_) {
            return $this->replaceInStatements($node->stmts, null, null);
        }

        if ($node instanceof Closure) {
            $imported = false;

            foreach ($node->uses as $use) {
                $imported = $imported || ($applicationVariable !== null && $this->isName($use->var, $applicationVariable));
            }

            return $this->replaceInStatements(
                $node->stmts,
                $node->static ? null : $thisReplacement,
                $imported ? $applicationVariable : null
            );
        }

        if ($node instanceof ArrowFunction) {
            $thisReplacement = $node->static ? null : $thisReplacement;

            foreach ($node->params as $param) {
                if ($applicationVariable !== null && $this->isName($param->var, $applicationVariable)) {
                    $applicationVariable = null;
                }
            }
        }

        $hasChanged = false;

        foreach ($node->getSubNodeNames() as $name) {
            $subNode = $node->{$name};

            if (\is_array($subNode) && $subNode !== [] && array_filter($subNode, static fn ($item): bool => !$item instanceof Stmt) === []) {
                if ($this->replaceInStatements($subNode, $thisReplacement, $applicationVariable)) {
                    $hasChanged = true;
                }

                continue;
            }

            $items = \is_array($subNode) ? $subNode : [$subNode];

            foreach ($items as $key => $item) {
                if (!$item instanceof Node) {
                    continue;
                }

                $replacement = $this->isFactoryGetDocumentCall($item)
                    ? $this->buildReplacement($thisReplacement, $applicationVariable)
                    : null;

                if ($replacement instanceof Expr) {
                    // Cloned, so every call site gets its own node.
                    if (\is_array($subNode)) {
                        $node->{$name}[$key] = $replacement;
                    } else {
                        $node->{$name} = $replacement;
                    }

                    $hasChanged = true;

                    continue;
                }

                if ($this->replaceInChildren($item, $thisReplacement, $applicationVariable)) {
                    $hasChanged = true;
                }
            }
        }

        return $hasChanged;
    }

    private function buildReplacement(?Expr $thisReplacement, ?string $applicationVariable): ?Expr
    {
        if ($thisReplacement instanceof Expr) {
            return clone $thisReplacement;
        }

        return $applicationVariable === null
            ? null
            : new MethodCall(new Variable($applicationVariable), 'getDocument');
    }

    private function isFactoryGetDocumentCall(Node $node): bool
    {
        if (!$node instanceof StaticCall || !$node->class instanceof Node\Name) {
            return false;
        }

        if (!$this->isName($node->name, 'getDocument')) {
            return false;
        }

        // A call with arguments is something else and is left alone.
        if ($node->args !== []) {
            return false;
        }

        $className = ltrim($node->class->toString(), '\\');

        return \in_array($node->class->getLast(), self::FACTORY_NAMES, true)
            || $className === 'Joomla\\CMS\\Factory';
    }

    /**
     * Matches `$x = Factory::getApplication();` and returns `x`.
     */
    private function matchApplicationAssignment(Node $node): ?string
    {
        if (!$node instanceof Assign || !$node->var instanceof Variable || !\is_string($node->var->name)) {
            return null;
        }

        if (!$node->expr instanceof StaticCall || !$node->expr->class instanceof Node\Name) {
            return null;
        }

        if (!$this->isName($node->expr->name, 'getApplication')) {
            return null;
        }

        $className = ltrim($node->expr->class->toString(), '\\');

        if (!\in_array($node->expr->class->getLast(), self::FACTORY_NAMES, true) && $className !== 'Joomla\\CMS\\Factory') {
            return null;
        }

        return $node->var->name;
    }

    // -------------------------------------------------------------------------
    // Context detection
    // -------------------------------------------------------------------------

    private function implementsDocumentAware(Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if (
                ltrim($interface->toString(), '\\') === self::DOCUMENT_AWARE_INTERFACE
                || $interface->getLast() === 'DocumentAwareInterface'
            ) {
                return true;
            }
        }

        $className = $this->getName($class);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        return $this->reflectionProvider->getClass($className)->implementsInterface(self::DOCUMENT_AWARE_INTERFACE);
    }

    /**
     * The class must be shown to have getApplication() — an own method, a CMSPlugin ancestry or
     * anything reflection can confirm. Guessing here would produce calls to a missing method.
     */
    private function hasApplicationGetter(Class_ $class): bool
    {
        if ($class->getMethod('getApplication') instanceof ClassMethod) {
            return true;
        }

        if (
            $class->extends !== null
            && (
                ltrim($class->extends->toString(), '\\') === self::PLUGIN_ANCESTOR
                || $class->extends->getLast() === 'CMSPlugin'
            )
        ) {
            return true;
        }

        $className = $this->getName($class);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        return $this->reflectionProvider->getClass($className)->hasMethod('getApplication');
    }
}
