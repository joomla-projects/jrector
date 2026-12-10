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

use Joomla\Rector\Joomla6\Event\JoomlaEventMap;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeVisitor;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionMethod;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionNamedType;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Adds Joomla\Event\SubscriberInterface and a generated getSubscribedEvents() method to classes
 * that directly or indirectly extend Joomla\CMS\Plugin\CMSPlugin and do not yet implement it.
 *
 * getSubscribedEvents() returns an entry for every public method whose name starts with "on" —
 * the exact condition CMSPlugin::registerListeners() uses for plugins without the interface —
 * including handlers inherited from an intermediate base plugin class or a trait. The method name
 * is used as both array key (event name) and value (handler).
 *
 * A plugin implementing SubscriberInterface loses the legacy listener layer: every handler is
 * called with the event object as its only argument and its return value is ignored. The class is
 * therefore only converted when every handler already has the event signature — one non-nullable
 * parameter typed with an event class, or no parameter and no return value. Plugins with legacy
 * handlers are skipped; the Joomla 6 plugin set (LegacyHandlerSignatureRector,
 * EventArgumentsToTypedEventRector, HandlerReturnToEventResultRector) converts their handlers.
 * Rector re-runs all rules on a changed file, so both sets can run in the same run.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla5\PluginSubscriberInterfaceRector\PluginSubscriberInterfaceRectorTest
 */
final class PluginSubscriberInterfaceRector extends AbstractRector
{
    private const PLUGIN_ANCESTOR  = 'Joomla\\CMS\\Plugin\\CMSPlugin';
    private const SHORT_ANCESTOR   = 'CMSPlugin';
    private const SUBSCRIBER_IFACE = 'Joomla\\Event\\SubscriberInterface';
    private const EVENT_IFACE      = 'Joomla\\Event\\EventInterface';

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add SubscriberInterface and getSubscribedEvents() to CMSPlugin subclasses whose handlers already take an event object',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(ContentPrepareEvent $event): void {}
    public function onAfterInitialise(): void {}
    public function helper(): string { return ''; }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class PlgContentExample extends CMSPlugin implements \Joomla\Event\SubscriberInterface
{
    public function onContentPrepare(ContentPrepareEvent $event): void {}
    public function onAfterInitialise(): void {}
    public function helper(): string { return ''; }

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare', 'onAfterInitialise' => 'onAfterInitialise'];
    }
}
CODE_SAMPLE
                ),
            ]
        );
    }

    public function refactor(Node $node): ?Node
    {
        /** @var Class_ $node */
        if ($node->isAnonymous() || !$this->isCmsPluginClass($node)) {
            return null;
        }

        if ($this->alreadyImplementsSubscriberInterface($node)) {
            return null;
        }

        $handlerNames = $this->collectHandlerNames($node);

        // null: at least one handler still relies on the legacy listener layer.
        if ($handlerNames === null) {
            return null;
        }

        $node->implements[] = new Name\FullyQualified(self::SUBSCRIBER_IFACE);
        $node->stmts[]      = $this->buildGetSubscribedEventsMethod($handlerNames);

        return $node;
    }

    // -------------------------------------------------------------------------

    private function isCmsPluginClass(Class_ $class): bool
    {
        if ($class->extends === null) {
            return false;
        }

        // Fast AST path: direct extension (no reflection needed)
        $parentShortName = $class->extends->getLast();
        $parentFqn       = ltrim($class->extends->toString(), '\\');

        if ($parentFqn === self::PLUGIN_ANCESTOR || $parentShortName === self::SHORT_ANCESTOR) {
            return true;
        }

        // Reflection path: walk the full parent chain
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

    private function alreadyImplementsSubscriberInterface(Class_ $class): bool
    {
        // Fast AST check: direct implements declaration
        foreach ($class->implements as $implement) {
            if (ltrim($implement->toString(), '\\') === self::SUBSCRIBER_IFACE) {
                return true;
            }
        }

        // Reflection check: interface inherited from a parent class
        $className = $this->getName($class);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        foreach ($this->reflectionProvider->getClass($className)->getInterfaces() as $iface) {
            if ($iface->getName() === self::SUBSCRIBER_IFACE) {
                return true;
            }
        }

        return false;
    }

    /**
     * Collects the names of all event handlers — the public methods starting with "on", the same
     * condition CMSPlugin::registerListeners() applies — declared in the class body, inherited
     * from an intermediate base plugin class or pulled in through a trait.
     *
     * @return string[]|null null when a handler does not have the event signature yet, or when
     *                       handlers outside the class body cannot be inspected
     */
    private function collectHandlerNames(Class_ $class): ?array
    {
        $names = [];

        foreach ($class->getMethods() as $method) {
            $methodName = $method->name->toString();

            if (!$method->isPublic() || !str_starts_with($methodName, 'on')) {
                continue;
            }

            if (!$this->hasEventSignature($method)) {
                return null;
            }

            $names[] = $methodName;
        }

        // Handlers declared outside the class body: an intermediate base class or a trait.
        $directPluginChild = $class->extends instanceof Name && $class->extends->getLast() === self::SHORT_ANCESTOR;

        $className = $this->getName($class);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            // Without reflection only a direct CMSPlugin child without traits is fully known.
            return $directPluginChild && $class->getTraitUses() === [] ? $names : null;
        }

        foreach ($this->reflectionProvider->getClass($className)->getNativeReflection()->getMethods() as $reflectionMethod) {
            $methodName = $reflectionMethod->getName();

            if (
                !$reflectionMethod->isPublic()
                || !str_starts_with($methodName, 'on')
                || \in_array($methodName, $names, true)
                || $class->getMethod($methodName) instanceof ClassMethod
                || $reflectionMethod->getDeclaringClass()->getName() === self::PLUGIN_ANCESTOR
            ) {
                continue;
            }

            if (!$this->reflectedMethodHasEventSignature($reflectionMethod)) {
                return null;
            }

            $names[] = $methodName;
        }

        return $names;
    }

    /**
     * A handler keeps working unchanged once the plugin is a subscriber when it takes the event
     * object as its only parameter, or takes no parameter at all and returns nothing.
     */
    private function hasEventSignature(ClassMethod $method): bool
    {
        if ($method->params === []) {
            if ($method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'void') {
                return true;
            }

            return $method->stmts !== null && !$this->returnsValue($method);
        }

        if (\count($method->params) !== 1) {
            return false;
        }

        $param = $method->params[0];

        if ($param->variadic || !$param->type instanceof Name) {
            return false;
        }

        $typeName = $this->getName($param->type);

        return $typeName !== null && $this->isEventClass($typeName);
    }

    private function reflectedMethodHasEventSignature(ReflectionMethod $method): bool
    {
        $parameters = $method->getParameters();

        // The body of an inherited method is not inspected, so only a void return type proves
        // that no return value gets lost.
        if ($parameters === []) {
            $returnType = $method->getReturnType();

            return $returnType instanceof ReflectionNamedType && $returnType->getName() === 'void';
        }

        if (\count($parameters) !== 1 || $parameters[0]->isVariadic()) {
            return false;
        }

        $type = $parameters[0]->getType();

        return $type instanceof ReflectionNamedType
            && !$type->allowsNull()
            && !$type->isBuiltin()
            && $this->isEventClass($type->getName());
    }

    private function isEventClass(string $className): bool
    {
        $className = ltrim($className, '\\');

        if (
            $className === self::EVENT_IFACE
            || JoomlaEventMap::isGenericEventClass($className)
            || isset(JoomlaEventMap::DEFAULT_EVENT_ARGUMENT_MAP[$className])
            || \in_array($className, JoomlaEventMap::DEFAULT_EVENT_NAME_MAP, true)
        ) {
            return true;
        }

        return $this->reflectionProvider->hasClass($className)
            && $this->reflectionProvider->getClass($className)->implementsInterface(self::EVENT_IFACE);
    }

    /**
     * Tells whether the method returns a value, ignoring nested closures and functions.
     */
    private function returnsValue(ClassMethod $method): bool
    {
        $returnsValue = false;

        $this->traverseNodesWithCallable((array) $method->stmts, static function (Node $node) use (&$returnsValue): ?int {
            if ($node instanceof FunctionLike) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if ($node instanceof Return_ && $node->expr !== null) {
                $returnsValue = true;
            }

            return null;
        });

        return $returnsValue;
    }

    /**
     * Build:  public static function getSubscribedEvents(): array { return [...]; }
     *
     * @param string[] $handlerNames
     */
    private function buildGetSubscribedEventsMethod(array $handlerNames): ClassMethod
    {
        $arrayItems = [];

        foreach ($handlerNames as $name) {
            $arrayItems[] = new ArrayItem(new String_($name), new String_($name));
        }

        return new ClassMethod(
            new Identifier('getSubscribedEvents'),
            [
                'flags'      => Modifiers::PUBLIC | Modifiers::STATIC,
                'returnType' => new Name('array'),
                'stmts'      => [
                    new Return_(
                        new Array_($arrayItems, ['kind' => Array_::KIND_SHORT])
                    ),
                ],
            ]
        );
    }
}
