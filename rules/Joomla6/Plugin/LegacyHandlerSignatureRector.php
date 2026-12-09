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

use Joomla\Rector\Joomla6\Event\JoomlaEventMap;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\StaticVar;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Static_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeVisitor;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\NodeTypeResolver\PHPStan\ParametersAcceptorSelectorVariantsWrapper;
use Rector\Rector\AbstractRector;
use Rector\Reflection\ReflectionResolver;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Converts a legacy plugin handler with individual parameters to the event object signature.
 *
 * Joomla 6 calls event handlers with an event object. The old signature with individual (and
 * reference) parameters only worked through the legacy listener layer, which disappears together
 * with the legacy listeners.
 *
 * The body is left untouched: the original parameter names are restored as local variables at
 * the top of the method, so the diff stays reviewable and the rule stays small.
 *
 * The event class is written fully qualified. Enable Rector's `importNames()` — the example
 * configuration in assets/rector.php does — to turn it into a `use` statement.
 *
 * Shares its event knowledge with the other plugin event rules through JoomlaEventMap, so the
 * argument order and getter names are never duplicated.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\LegacyHandlerSignatureRectorTest
 */
final class LegacyHandlerSignatureRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * Configuration key for additional or overriding event definitions.
     */
    public const EVENT_ARGUMENT_MAP = 'event_argument_map';

    /**
     * Configuration key for additional event name => event class entries.
     */
    public const EVENT_NAME_MAP = 'event_name_map';

    private const PLUGIN_ANCESTOR = 'Joomla\\CMS\\Plugin\\CMSPlugin';

    /**
     * @var array<string, array{order: string[], getters: array<string, string>, resultAware: bool}>
     */
    private array $eventArgumentMap = JoomlaEventMap::DEFAULT_EVENT_ARGUMENT_MAP;

    /**
     * @var array<string, string>
     */
    private array $extraNameMap = [];

    public function __construct(
        private readonly JoomlaEventMap $eventMap,
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ReflectionResolver $reflectionResolver,
    ) {
    }

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $this->eventArgumentMap = JoomlaEventMap::mergeConfiguration($configuration[self::EVENT_ARGUMENT_MAP] ?? []);

        $extraNameMap = $configuration[self::EVENT_NAME_MAP] ?? [];

        if (!\is_array($extraNameMap)) {
            return;
        }

        $normalised = [];

        foreach ($extraNameMap as $eventName => $className) {
            if (\is_string($eventName) && \is_string($className)) {
                $normalised[$eventName] = $className;
            }
        }

        $this->extraNameMap = $normalised;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Convert a legacy plugin handler signature to the typed event object signature',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare($context, &$article, &$params, $page = 0)
    {
        if ($context !== 'com_content.article') {
            return;
        }

        $article->text .= '<p>foo</p>';
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(\Joomla\CMS\Event\Content\ContentPrepareEvent $event): void
    {
        $context = $event->getContext();
        $article = $event->getItem();
        $params = $event->getParams();
        $page = $event->getPage();
        if ($context !== 'com_content.article') {
            return;
        }

        $article->text .= '<p>foo</p>';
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
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isAnonymous() || !$this->isCmsPluginClass($node)) {
            return null;
        }

        $subscribedEvents = $this->collectSubscribedEvents($node);

        $hasChanged = false;

        foreach ($node->getMethods() as $method) {
            if ($this->refactorHandler($method, $subscribedEvents)) {
                $hasChanged = true;
            }
        }

        return $hasChanged ? $node : null;
    }

    // -------------------------------------------------------------------------

    /**
     * @param array<string, list<string>> $subscribedEvents method name => event names
     */
    private function refactorHandler(ClassMethod $method, array $subscribedEvents): bool
    {
        if ($method->stmts === null || !$method->isPublic() || $method->isStatic()) {
            return false;
        }

        $methodName = $method->name->toString();

        // The event names come from getSubscribedEvents() first, so handlers whose method name
        // differs from the event name are covered too.
        $eventNames = $subscribedEvents[$methodName] ?? (str_starts_with($methodName, 'on') ? [$methodName] : []);

        if ($eventNames === []) {
            return false;
        }

        // Every event the method is subscribed to must resolve to a known event class.
        $eventClasses = [];

        foreach ($eventNames as $eventName) {
            $concreteClass = $this->eventMap->resolveEventClassByName($eventName, $this->extraNameMap);

            if ($concreteClass === null) {
                return false;
            }

            $eventClasses[$concreteClass] = $concreteClass;
        }

        // A method subscribed to several events is typed with their common event class.
        $eventClass = $this->resolveCommonEventClass(array_values($eventClasses));

        if ($eventClass === null) {
            return false;
        }

        $definition = $this->eventMap->resolveDefinition($this->eventArgumentMap, $eventClass);

        if ($definition === null || $definition['order'] === []) {
            return false;
        }

        // Each event passes its arguments in its own order; they must match the common class.
        foreach ($eventClasses as $concreteClass) {
            $concreteDefinition = $this->eventMap->resolveDefinition($this->eventArgumentMap, $concreteClass);
            $parameterCount     = \count($method->params);

            if (
                $concreteDefinition === null
                || \array_slice($concreteDefinition['order'], 0, $parameterCount) !== \array_slice($definition['order'], 0, $parameterCount)
            ) {
                return false;
            }
        }

        // Idempotence: the handler already takes an event object.
        if ($this->alreadyHasEventParameter($method)) {
            return false;
        }

        if ($method->params === []) {
            return false;
        }

        // More parameters than the event has known arguments — the lists do not match.
        if (\count($method->params) > \count($definition['order'])) {
            return false;
        }

        $assignments       = [];
        $eventVariableName = $this->resolveEventVariableName($method);

        foreach ($method->params as $position => $param) {
            if (!$param->var instanceof Variable || !\is_string($param->var->name) || $param->variadic) {
                return false;
            }

            // A reference parameter that is written to in the body was meant to hand a new value
            // back to the caller. A getter cannot express that, so the handler is left for manual
            // conversion to a setter.
            if ($param->byRef && $this->isVariableWritten($method, $param->var->name)) {
                return false;
            }

            $argumentName = $definition['order'][$position];
            $getter       = $definition['getters'][$argumentName] ?? null;

            if ($getter === null) {
                return false;
            }

            $assignments[] = new Expression(
                new Assign(
                    new Variable($param->var->name),
                    new MethodCall(new Variable($eventVariableName), $getter)
                )
            );
        }

        $method->params = [
            new Param(new Variable($eventVariableName), null, new Name\FullyQualified($eventClass)),
        ];

        $method->stmts = array_merge($assignments, $method->stmts);

        // A handler that still returns a value is the job of HandlerReturnToEventResultRector.
        if ($method->returnType === null && !$this->returnsValue($method)) {
            $method->returnType = new Identifier('void');
        }

        $this->rewriteDocblock($method, $eventClass, $eventVariableName);

        return true;
    }

    /**
     * Returns the common event class of the given concrete event classes, or null when they have
     * none that is specific enough to carry an argument list.
     *
     * @param list<string> $eventClasses
     */
    private function resolveCommonEventClass(array $eventClasses): ?string
    {
        if (\count($eventClasses) === 1) {
            return $eventClasses[0];
        }

        $candidates = [$eventClasses[0]];

        if ($this->reflectionProvider->hasClass($eventClasses[0])) {
            foreach ($this->reflectionProvider->getClass($eventClasses[0])->getParents() as $parentReflection) {
                $candidates[] = $parentReflection->getName();
            }
        }

        foreach ($candidates as $candidate) {
            if (JoomlaEventMap::isGenericEventClass($candidate)) {
                return null;
            }

            foreach ($eventClasses as $eventClass) {
                if ($eventClass === $candidate) {
                    continue;
                }

                if (
                    !$this->reflectionProvider->hasClass($eventClass)
                    || !$this->reflectionProvider->hasClass($candidate)
                    || !$this->reflectionProvider->getClass($eventClass)->isSubclassOfClass($this->reflectionProvider->getClass($candidate))
                ) {
                    continue 2;
                }
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Returns a name for the event parameter that does not clash with a variable of the method.
     */
    private function resolveEventVariableName(ClassMethod $method): string
    {
        $usedNames = [];

        $this->traverseNodesWithCallable($method, static function (Node $node) use (&$usedNames): ?Node {
            if ($node instanceof Variable && \is_string($node->name)) {
                $usedNames[$node->name] = true;
            }

            return null;
        });

        foreach (['event', 'eventObject'] as $candidate) {
            if (!isset($usedNames[$candidate])) {
                return $candidate;
            }
        }

        $suffix = 2;

        while (isset($usedNames['eventObject' . $suffix])) {
            ++$suffix;
        }

        return 'eventObject' . $suffix;
    }

    private function alreadyHasEventParameter(ClassMethod $method): bool
    {
        foreach ($method->params as $param) {
            if (!$param->type instanceof Name) {
                continue;
            }

            $className = $this->getName($param->type);

            if ($className === null) {
                continue;
            }

            if (JoomlaEventMap::isGenericEventClass($className)) {
                return true;
            }

            if ($this->eventMap->resolveDefinition($this->eventArgumentMap, $className) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tells whether the variable itself is written to anywhere in the method body.
     *
     * Only writes to the variable count; `$param->x = 1` changes the object, not the variable.
     * Closures and arrow functions have their own scope and are ignored, except for a closure
     * that imports the variable by reference.
     */
    private function isVariableWritten(ClassMethod $method, string $variableName): bool
    {
        $isWritten = false;

        $this->traverseNodesWithCallable((array) $method->stmts, function (Node $node) use ($variableName, &$isWritten): ?int {
            if ($node instanceof Closure) {
                foreach ($node->uses as $use) {
                    if ($use->byRef && $use->var->name === $variableName) {
                        $isWritten = true;
                    }
                }

                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if ($node instanceof ArrowFunction) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            $targets = [];

            if ($node instanceof Assign || $node instanceof AssignRef || $node instanceof AssignOp) {
                $targets[] = $node->var;
            } elseif ($node instanceof PreInc || $node instanceof PreDec || $node instanceof PostInc || $node instanceof PostDec) {
                $targets[] = $node->var;
            } elseif ($node instanceof Foreach_) {
                $targets[] = $node->keyVar;
                $targets[] = $node->valueVar;
            } elseif ($node instanceof Unset_ || $node instanceof Global_ || $node instanceof Static_) {
                $targets = $node->vars;
            } elseif ($node instanceof Catch_) {
                $targets[] = $node->var;
            } elseif ($node instanceof FuncCall || $node instanceof MethodCall || $node instanceof StaticCall || $node instanceof New_) {
                $targets = $this->resolveByReferenceArguments($node);
            }

            // `$alias = &$param;` lets the alias rebind the variable later on.
            if ($node instanceof AssignRef) {
                $targets[] = $node->expr;
            }

            foreach ($targets as $target) {
                if ($target instanceof StaticVar) {
                    $target = $target->var;
                }

                if ($target instanceof Node && $this->targetsVariable($target, $variableName)) {
                    $isWritten = true;
                }
            }

            return null;
        });

        return $isWritten;
    }

    /**
     * Whether a write target is the variable itself or destructures into it.
     */
    private function targetsVariable(Node $target, string $variableName): bool
    {
        if ($target instanceof Variable) {
            return $target->name === $variableName;
        }

        if ($target instanceof List_ || $target instanceof Array_) {
            foreach ($target->items as $item) {
                if ($item instanceof ArrayItem && $this->targetsVariable($item->value, $variableName)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Returns the argument values that the called function or method takes by reference.
     *
     * @return Node[]
     */
    private function resolveByReferenceArguments(FuncCall|MethodCall|StaticCall|New_ $call): array
    {
        if ($call->isFirstClassCallable()) {
            return [];
        }

        $scope = $call->getAttribute(AttributeKey::SCOPE);

        if (!$scope instanceof Scope) {
            return [];
        }

        $reflection = $this->reflectionResolver->resolveFunctionLikeReflectionFromCall($call);

        if ($reflection === null) {
            return [];
        }

        $parameters = ParametersAcceptorSelectorVariantsWrapper::select($reflection, $call, $scope)->getParameters();
        $lastParam  = $parameters === [] ? null : $parameters[\count($parameters) - 1];
        $targets    = [];

        foreach ($call->getArgs() as $position => $arg) {
            $parameter = null;

            if ($arg->name instanceof Identifier) {
                foreach ($parameters as $candidate) {
                    if ($candidate->getName() === $arg->name->toString()) {
                        $parameter = $candidate;
                    }
                }
            } else {
                $parameter = $parameters[$position] ?? ($lastParam !== null && $lastParam->isVariadic() ? $lastParam : null);
            }

            if ($parameter !== null && !$parameter->passedByReference()->no()) {
                $targets[] = $arg->value;
            }
        }

        return $targets;
    }

    private function returnsValue(ClassMethod $method): bool
    {
        $returnsValue = false;

        $this->traverseNodesWithCallable($method, static function (Node $node) use ($method, &$returnsValue) {
            // Returns inside closures belong to the closure.
            if ($node instanceof FunctionLike && $node !== $method) {
                return \PhpParser\NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if ($node instanceof Return_ && $node->expr !== null) {
                $returnsValue = true;
            }

            return null;
        });

        return $returnsValue;
    }

    /**
     * Replaces the `@param` lines of the old parameters with a single one for the event.
     */
    private function rewriteDocblock(ClassMethod $method, string $eventClass, string $eventVariableName): void
    {
        $docComment = $method->getDocComment();

        if (!$docComment instanceof Doc) {
            return;
        }

        $text  = $docComment->getText();
        $lines = explode("\n", $text);

        $result       = [];
        $paramWritten = false;

        foreach ($lines as $line) {
            if (preg_match('/^\s*\*\s*@param\b/', $line) !== 1) {
                $result[] = $line;

                continue;
            }

            if (!$paramWritten) {
                $result[]     = '     * @param   \\' . $eventClass . '  $' . $eventVariableName . '  The event.';
                $paramWritten = true;
            }
        }

        $updated = implode("\n", $result);

        if ($updated !== $text) {
            $method->setDocComment(new Doc($updated));
        }
    }

    /**
     * Reads getSubscribedEvents() and returns `method name => event names`.
     *
     * Supports both forms of SubscriberInterface: `'onEvent' => 'method'` and
     * `'onEvent' => ['method', $priority]`.
     *
     * @return array<string, list<string>>
     */
    private function collectSubscribedEvents(Class_ $class): array
    {
        $method = $class->getMethod('getSubscribedEvents');

        if (!$method instanceof ClassMethod || $method->stmts === null) {
            return [];
        }

        $map = [];

        $this->traverseNodesWithCallable($method, static function (Node $node) use (&$map): ?Node {
            if (!$node instanceof ArrayItem || !$node->key instanceof String_) {
                return null;
            }

            $handler = $node->value;

            // ['onContentPrepare' => ['myHandler', Priority::HIGH]] — the first item is the method name.
            if ($handler instanceof Array_) {
                $firstItem = $handler->items[0] ?? null;

                if (
                    !$firstItem instanceof ArrayItem
                    || ($firstItem->key !== null && !($firstItem->key instanceof Int_ && $firstItem->key->value === 0))
                ) {
                    return null;
                }

                $handler = $firstItem->value;
            }

            // ['onContentPrepare' => 'myHandler'] — the value is the method name.
            if (!$handler instanceof String_) {
                return null;
            }

            $eventName = $node->key->value;

            if (!\in_array($eventName, $map[$handler->value] ?? [], true)) {
                $map[$handler->value][] = $eventName;
            }

            return null;
        });

        return $map;
    }

    private function isCmsPluginClass(Class_ $class): bool
    {
        if ($class->extends === null) {
            return false;
        }

        if (
            ltrim($class->extends->toString(), '\\') === self::PLUGIN_ANCESTOR
            || $class->extends->getLast() === 'CMSPlugin'
        ) {
            return true;
        }

        $className = $this->getName($class);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        foreach ($this->reflectionProvider->getClass($className)->getParents() as $parentReflection) {
            if ($parentReflection->getName() === self::PLUGIN_ANCESTOR) {
                return true;
            }
        }

        return false;
    }
}
