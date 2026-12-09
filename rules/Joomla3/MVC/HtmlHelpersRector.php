<?php

/**
 * Joomla 3 Component Upgrade Rectors
 *
 * @copyright  2026 Nicholas K. Dionysopoulos
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

declare (strict_types=1);

namespace Joomla\Rector\Joomla3\MVC;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeVisitor;
use PHPStan\Reflection\ClassReflection;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Privatization\NodeManipulator\VisibilityManipulator;
use Rector\Privatization\VisibilityGuard\ClassMethodVisibilityGuard;
use Rector\Reflection\ReflectionResolver;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * A Rector rule to convert Joomla 3 Html helpers with static methods to Joomla 4 HTML Helper objects with non-static
 * methods **and** namespace them.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla3\MVC\HtmlHelpersRector\HtmlHelpersRectorTest
 */
final class HtmlHelpersRector extends LegacyMVCToJ4Rector implements ConfigurableRectorInterface
{
    use JoomlaNamespaceHandlingTrait;

    /**
     * @readonly
     * @var ClassMethodVisibilityGuard
     */
    private $classMethodVisibilityGuard;

    /**
     * @readonly
     * @var ReflectionResolver
     */
    private $reflectionResolver;

    /**
     * @readonly
     * @var VisibilityManipulator
     */
    private $visibilityManipulator;

    public function __construct(
        RenamedClassHandlerService    $renamedClassHandlerService,
        FileRenameCollectorService    $fileRenameCollectorService,
        ClassMethodVisibilityGuard    $classMethodVisibilityGuard,
        VisibilityManipulator         $visibilityManipulator,
        ReflectionResolver            $reflectionResolver
    ) {
        parent::__construct($renamedClassHandlerService, $fileRenameCollectorService);

        $this->classMethodVisibilityGuard = $classMethodVisibilityGuard;
        $this->visibilityManipulator      = $visibilityManipulator;
        $this->reflectionResolver         = $reflectionResolver;
    }

    public function getNodeTypes(): array
    {
        return array_merge(parent::getNodeTypes(), [Class_::class, ClassMethod::class]);
    }

    /**
     * Get the rule definition.
     *
     * This was used to generate the initial test fixture.
     *
     * @return  RuleDefinition
     * @throws  \Symplify\RuleDocGenerator\Exception\PoorDocumentationException
     * @since   1.0.0
     */
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Convert legacy Joomla 3 HTML Helper class names into Joomla 4 namespaced ones.', [
            new CodeSample(
                <<<'CODE_SAMPLE'
abstract class JHtmlExample
{
	static function derp(): string
	{
		return "derp";
	}
}
CODE_SAMPLE
                ,
                <<<'CODE_SAMPLE'
namespace Acme\Example\Administrator\Service\HTML;

class Example
{
	function derp(): string
	{
		return "derp";
	}
}
CODE_SAMPLE
            ),
        ]);
    }

    public function refactor(Node $node): ?Node
    {
        // Makes sure the immediate path is /helpers/html
        $filePath = $this->getFile()->getFilePath();
        $filePath = str_replace('\\', '/', $filePath);
        $pathBits = explode('/', $filePath);

        if (implode('/', \array_slice($pathBits, -3, 2)) !== 'helpers/html') {
            return null;
        }

        /**
         * Change abstract classes to non-abstract
         */
        if ($node instanceof Class_) {
            return $this->refactorClass($node);
        }

        /**
         * Change static methods to non-static and refactor local static calls to non-static
         *
         * @see \Rector\RemovingStatic\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector
         */
        if ($node instanceof ClassMethod) {
            return $this->refactorClassMethod($node);
        }

        /**
         * Add namespace and move the file
         */
        return parent::refactor($node);
    }


    /**
     * Process a Name or Identifier node but only if necessary!
     *
     * @param   Name|Identifier  $node  The node to possibly refactor
     *
     * @return  Identifier|Name|null  The refactored node; NULL if no refactoring was necessary / possible.
     * @since   1.0.0
     */
    protected function processNameOrIdentifier($node, bool $isNewFile = false): ?Node
    {
        // no name → skip
        if ($node->toString() === '') {
            return null;
        }

        $nodeName = $this->getName($node);

        if ($nodeName === null) {
            return null;
        }

        // The class name must begin with a form of "JHtml".
        if (!str_starts_with(strtolower($nodeName), 'jhtml')) {
            return null;
        }

        foreach ($this->legacyPrefixesToNamespaces as $legacyPrefixToNamespace) {
            $prefix          = substr($nodeName, 0, 5);
            $excludedClasses = $legacyPrefixToNamespace->getExcludedClasses();

            if ($excludedClasses !== [] && \in_array($nodeName, $excludedClasses, true)) {
                return null;
            }

            if ($node instanceof Name) {
                return $this->processName($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
            }

            return $this->processIdentifier($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
        }

        return null;
    }

    /**
     * Convert an abstract class to non-abstract, its static methods to non-static ones, and the local static calls to
     * those methods into `$this->method()` calls.
     *
     * The static calls are handled here, walking down from the class, because Rector 2 no longer provides parent node
     * information to find the class / method a static call is in.
     *
     * @param   Class_  $node
     *
     * @return  Class_|null
     */
    private function refactorClass(Class_ $node)
    {
        $hasChanged = false;

        if ($node->isAbstract()) {
            $node->flags = $node->flags & ~Modifiers::ABSTRACT;
            $hasChanged  = true;
        }

        // Convert static methods to non-static, remembering which ones were converted
        $convertedMethods = [];

        foreach ($node->getMethods() as $classMethod) {
            if ($this->refactorClassMethod($classMethod) === null) {
                continue;
            }

            $hasChanged = true;

            if (!$classMethod->isStatic()) {
                $convertedMethods[] = $classMethod->name->toLowerString();
            }
        }

        // Convert local static calls to the converted methods, but only inside non-static methods
        if ($convertedMethods !== [] && $node->name instanceof Identifier) {
            $className = $node->name->toLowerString();

            foreach ($node->getMethods() as $classMethod) {
                if ($classMethod->isStatic() || $classMethod->stmts === null) {
                    continue;
                }

                $this->traverseNodesWithCallable(
                    $classMethod->stmts,
                    function (Node $subNode) use ($className, $convertedMethods, &$hasChanged) {
                        // Nested classes have their own self/static; static closures have no $this
                        if ($subNode instanceof Class_
                            || (($subNode instanceof Closure || $subNode instanceof ArrowFunction) && $subNode->static)) {
                            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                        }

                        if (!$subNode instanceof StaticCall
                            || !$this->isLocalStaticCall($subNode, $className, $convertedMethods)) {
                            return null;
                        }

                        $hasChanged = true;

                        return new MethodCall(new Variable('this'), $subNode->name, $subNode->args);
                    }
                );
            }
        }

        return $hasChanged ? $node : null;
    }

    /**
     * Convert a static class method to non-static
     *
     * @param   ClassMethod  $classMethod
     *
     * @return  ClassMethod|null
     * @since   1.0.0
     * @see     \Rector\RemovingStatic\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector
     */
    private function refactorClassMethod(ClassMethod $classMethod): ?ClassMethod
    {
        if (!$classMethod->isStatic()) {
            return null;
        }

        $dirty = false;

        if (($classMethod->flags & Modifiers::VISIBILITY_MASK) === 0) {
            $this->visibilityManipulator->makePublic($classMethod);

            $dirty = true;
        }

        $classReflection = $this->reflectionResolver->resolveClassReflection($classMethod);

        if (!$classReflection instanceof ClassReflection) {
            return $dirty ? $classMethod : null;
        }

        if ($this->classMethodVisibilityGuard->isClassMethodVisibilityGuardedByParent($classMethod, $classReflection)) {
            return $dirty ? $classMethod : null;
        }

        // Change static calls to non-static ones, but only if in non-static method!!!
        $this->visibilityManipulator->makeNonStatic($classMethod);

        return $classMethod;
    }

    /**
     * Is this a static call to one of the given methods of the class we are in?
     *
     * @param   StaticCall  $staticCall        The static call to check
     * @param   string      $className         The lowercase short name of the class we are in
     * @param   string[]    $convertedMethods  Lowercase names of this class' methods converted to non-static
     *
     * @return  bool
     * @since   1.0.0
     */
    private function isLocalStaticCall(StaticCall $staticCall, string $className, array $convertedMethods): bool
    {
        if (!$staticCall->class instanceof Name || !$staticCall->name instanceof Identifier) {
            return false;
        }

        if (!\in_array($staticCall->name->toLowerString(), $convertedMethods, true)) {
            return false;
        }

        $calledClass = $staticCall->class->toLowerString();

        if (\in_array($calledClass, ['self', 'static'], true)) {
            return true;
        }

        // The class name has already been namespaced by the time we get here, so compare the short names
        return $staticCall->class->getLast() !== '' && strtolower($staticCall->class->getLast()) === $className;
    }
}
