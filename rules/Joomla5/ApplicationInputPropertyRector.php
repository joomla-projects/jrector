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
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeFinder;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Rector\Reflection\ReflectionResolver;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces ->input with ->getInput() on application objects, i.e. on:
 *   - a call to Factory::getApplication(), JFactory::getApplication(),
 *     \Joomla\CMS\Factory::getApplication() or $this->getApplication()
 *     (e.g. Factory::getApplication()->input->get('id'))
 *   - a variable assigned from one of these calls in the same method/function body
 *   - any expression whose resolved type is a Joomla application class or interface
 *     (e.g. $this->app with a CMSApplication property type/docblock)
 *
 * Only read accesses are replaced. Write contexts are skipped because a method call cannot be
 * written to: assignment targets (=, op=, =&, list()/[] destructuring, foreach key/value),
 * the source of a reference assignment, ++/--, isset(), unset() and arguments passed to a
 * by-reference parameter.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla5\ApplicationInputPropertyRector\ApplicationInputPropertyRectorTest
 */
final class ApplicationInputPropertyRector extends AbstractRector
{
    private const GET_APPLICATION_CLASSES = ['Factory', 'JFactory', 'Joomla\\CMS\\Factory'];

    /**
     * Application classes/interfaces offering getInput() (incl. the J3 legacy aliases, which may
     * not be autoloadable during the run and are therefore matched by name).
     */
    private const APPLICATION_TYPES = [
        'Joomla\\CMS\\Application\\CMSApplicationInterface',
        'Joomla\\CMS\\Application\\CMSApplication',
        'Joomla\\CMS\\Application\\SiteApplication',
        'Joomla\\CMS\\Application\\AdministratorApplication',
        'Joomla\\CMS\\Application\\ApiApplication',
        'Joomla\\CMS\\Application\\ConsoleApplication',
        'Joomla\\CMS\\Application\\WebApplication',
        'Joomla\\Application\\AbstractWebApplication',
        'Joomla\\Application\\WebApplicationInterface',
        'JApplicationCms',
        'JApplicationSite',
        'JApplicationAdministrator',
        'JApplicationWeb',
    ];

    public function __construct(
        private readonly ReflectionResolver $reflectionResolver,
    ) {
    }

    public function getNodeTypes(): array
    {
        return [ClassMethod::class, Function_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace read accesses to ->input on application objects with ->getInput()',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class MyController extends BaseController
{
    public function execute(string $task): void
    {
        $app  = Factory::getApplication();
        $name = $app->input->get('name', '', 'string');
    }

    public function save(): void
    {
        $app  = $this->getApplication();
        $data = $app->input->getArray();
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class MyController extends BaseController
{
    public function execute(string $task): void
    {
        $app  = Factory::getApplication();
        $name = $app->getInput()->get('name', '', 'string');
    }

    public function save(): void
    {
        $app  = $this->getApplication();
        $data = $app->getInput()->getArray();
    }
}
CODE_SAMPLE
                ),
            ]
        );
    }

    public function refactor(Node $node): ?Node
    {
        /** @var ClassMethod|Function_ $node */
        if ($node->stmts === null || $node->stmts === []) {
            return null;
        }

        $appVarNames  = $this->findGetApplicationVarNames($node->stmts);
        $writeTargets = null;
        $hasChanged   = false;

        $this->traverseNodesWithCallable($node->stmts, function (Node $subNode) use ($node, $appVarNames, &$writeTargets, &$hasChanged): ?Node {
            if (!$subNode instanceof PropertyFetch) {
                return null;
            }

            if (!$subNode->name instanceof Identifier || $subNode->name->name !== 'input') {
                return null;
            }

            if (!$this->isApplicationExpr($subNode->var, $appVarNames)) {
                return null;
            }

            $writeTargets ??= $this->collectWriteTargets($node->stmts);

            if ($writeTargets->contains($subNode)) {
                return null;
            }

            $hasChanged = true;

            return new MethodCall($subNode->var, 'getInput', []);
        });

        return $hasChanged ? $node : null;
    }

    /**
     * @param  string[]  $appVarNames
     */
    private function isApplicationExpr(Expr $expr, array $appVarNames): bool
    {
        if ($expr instanceof Variable) {
            $varName = $this->getName($expr);

            if ($varName !== null && \in_array($varName, $appVarNames, true)) {
                return true;
            }
        }

        if ($this->isGetApplicationCall($expr)) {
            return true;
        }

        $classNames = $this->getType($expr)->getObjectClassNames();

        if ($classNames === []) {
            return false;
        }

        foreach ($classNames as $className) {
            $className = ltrim($className, '\\');

            if (\in_array($className, self::APPLICATION_TYPES, true)) {
                continue;
            }

            $isApplication = false;

            foreach (self::APPLICATION_TYPES as $applicationType) {
                if ((new ObjectType($applicationType))->isSuperTypeOf(new ObjectType($className))->yes()) {
                    $isApplication = true;
                    break;
                }
            }

            if (!$isApplication) {
                return false;
            }
        }

        return true;
    }

    /**
     * Collects all expressions in write context (see class docblock), which must not be replaced
     * by a method call.
     *
     * @param  Node[]  $stmts
     * @return \SplObjectStorage<Expr, null>
     */
    private function collectWriteTargets(array $stmts): \SplObjectStorage
    {
        /** @var \SplObjectStorage<Expr, null> $targets */
        $targets = new \SplObjectStorage();

        $this->traverseNodesWithCallable($stmts, function (Node $subNode) use ($targets): ?Node {
            if ($subNode instanceof Assign || $subNode instanceof AssignOp || $subNode instanceof AssignRef) {
                $this->addWriteTarget($targets, $subNode->var);
            }

            if ($subNode instanceof AssignRef) {
                $this->addWriteTarget($targets, $subNode->expr);
            }

            if ($subNode instanceof Foreach_) {
                $this->addWriteTarget($targets, $subNode->valueVar);

                if ($subNode->keyVar instanceof Expr) {
                    $this->addWriteTarget($targets, $subNode->keyVar);
                }
            }

            if ($subNode instanceof PreInc || $subNode instanceof PreDec || $subNode instanceof PostInc || $subNode instanceof PostDec) {
                $this->addWriteTarget($targets, $subNode->var);
            }

            if ($subNode instanceof Isset_ || $subNode instanceof Unset_) {
                foreach ($subNode->vars as $var) {
                    $this->addWriteTarget($targets, $var);
                }
            }

            if ($subNode instanceof CallLike && !$subNode->isFirstClassCallable()) {
                $this->addByRefArguments($targets, $subNode);
            }

            return null;
        });

        return $targets;
    }

    /**
     * @param \SplObjectStorage<Expr, null> $targets
     */
    private function addWriteTarget(\SplObjectStorage $targets, Expr $expr): void
    {
        // list() / [] destructuring: every item value is a write target, nested lists included
        if ($expr instanceof List_ || $expr instanceof Array_) {
            foreach ($expr->items as $item) {
                if ($item instanceof ArrayItem) {
                    $this->addWriteTarget($targets, $item->value);
                }
            }

            return;
        }

        $targets->attach($expr);
    }

    /**
     * Marks arguments passed to a by-reference parameter. Calls whose target cannot be resolved
     * are treated as by-value.
     *
     * @param \SplObjectStorage<Expr, null> $targets
     */
    private function addByRefArguments(\SplObjectStorage $targets, CallLike $call): void
    {
        $reflection = $this->reflectionResolver->resolveFunctionLikeReflectionFromCall($call);

        if ($reflection === null) {
            return;
        }

        foreach ($call->getArgs() as $position => $arg) {
            if (!$arg->value instanceof PropertyFetch) {
                continue;
            }

            foreach ($reflection->getVariants() as $variant) {
                $parameters = $variant->getParameters();
                $parameter  = null;

                if ($arg->name instanceof Identifier) {
                    foreach ($parameters as $candidate) {
                        if ($candidate->getName() === $arg->name->name) {
                            $parameter = $candidate;
                            break;
                        }
                    }
                } else {
                    $parameter = $parameters[$position] ?? null;

                    if ($parameter === null && $parameters !== [] && end($parameters)->isVariadic()) {
                        $parameter = end($parameters);
                    }
                }

                if ($parameter !== null && $parameter->passedByReference()->yes()) {
                    $targets->attach($arg->value);
                    break;
                }
            }
        }
    }

    /**
     * Collect variable names assigned from any getApplication() call in $stmts.
     *
     * @param  Node[]  $stmts
     * @return string[]
     */
    private function findGetApplicationVarNames(array $stmts): array
    {
        $assigns  = (new NodeFinder())->findInstanceOf($stmts, Assign::class);
        $varNames = [];

        foreach ($assigns as $assign) {
            if (!$assign->var instanceof Variable) {
                continue;
            }

            if (!$this->isGetApplicationCall($assign->expr)) {
                continue;
            }

            $varName = $this->getName($assign->var);

            if ($varName !== null) {
                $varNames[$varName] = true;
            }
        }

        return array_keys($varNames);
    }

    private function isGetApplicationCall(Node $node): bool
    {
        // Static call: Factory::getApplication(), JFactory::getApplication(), \Joomla\CMS\Factory::getApplication()
        if ($node instanceof StaticCall) {
            if (!$node->name instanceof Identifier || $node->name->name !== 'getApplication') {
                return false;
            }

            if (!$node->class instanceof Name) {
                return false;
            }

            return \in_array($node->class->toString(), self::GET_APPLICATION_CLASSES, true);
        }

        // Instance call: $this->getApplication()
        if ($node instanceof MethodCall) {
            if (!$node->var instanceof Variable || !$this->isName($node->var, 'this')) {
                return false;
            }

            return $node->name instanceof Identifier && $node->name->name === 'getApplication';
        }

        return false;
    }
}
