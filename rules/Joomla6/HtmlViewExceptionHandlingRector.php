<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla6
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Joomla6;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PHPStan\Reflection\ReflectionProvider;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * In HtmlView classes:
 *  1. Ensures $model->setUseExceptions(true) follows every $model = $this->getModel() call.
 *  2. Removes if (count($errors = $model->getErrors())) blocks (including leading comments), but only
 *     for model variables that have exceptions enabled: either assigned from $this->getModel(), or
 *     assigned otherwise and immediately followed by $model->setUseExceptions(true) before any other use.
 *     All other getErrors() checks (e.g. $this->get('Errors'), createModel() results) are kept.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\HtmlViewExceptionHandlingRector\HtmlViewExceptionHandlingRectorTest
 */
final class HtmlViewExceptionHandlingRector extends AbstractRector
{
    private const STATE_FRESH = 'fresh';

    private const STATE_ENABLED = 'enabled';

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly BetterNodeFinder $betterNodeFinder,
    ) {
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add $model->setUseExceptions(true) after $this->getModel() and remove legacy getErrors() if-blocks in HtmlView classes',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class ExampleHtmlView extends HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();

        // Check for errors.
        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }

        $items = $model->getItems();
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class ExampleHtmlView extends HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $items = $model->getItems();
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
        if (!$this->isHtmlViewClass($node)) {
            return null;
        }

        $hasChanged = false;

        foreach ($node->getMethods() as $classMethod) {
            if ($this->transformMethod($classMethod)) {
                $hasChanged = true;
            }
        }

        return $hasChanged ? $node : null;
    }

    // -------------------------------------------------------------------------

    private function isHtmlViewClass(Class_ $class): bool
    {
        $className = $this->getName($class);
        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        if ($classReflection->getName() === 'Joomla\CMS\MVC\View\AbstractView') {
            return true;
        }

        while ($classReflection->getParentClass()) {
            $classReflection = $classReflection->getParentClass();
            if ($classReflection->getName() === 'Joomla\CMS\MVC\View\AbstractView') {
                return true;
            }
        }

        return false;
    }

    private function transformMethod(ClassMethod $classMethod): bool
    {
        if ($classMethod->stmts === null || $classMethod->stmts === []) {
            return false;
        }

        $hasChanged = false;
        $result     = [];

        /**
         * Exception state per variable name:
         *  - STATE_FRESH:   just assigned at top level, not used yet
         *  - STATE_ENABLED: setUseExceptions(true) is active before any other model call
         * Variables not in this map are unknown and their getErrors() checks are kept.
         *
         * @var array<string, string> $states
         */
        $states = [];
        $stmts  = $classMethod->stmts;

        foreach ($stmts as $index => $stmt) {
            $modelVarName = $this->extractGetModelVarName($stmt);

            if ($modelVarName !== null) {
                $result[]              = $stmt;
                $states[$modelVarName] = self::STATE_ENABLED;

                // Skip if the very next statement is already setUseExceptions(true)
                $nextStmt = $stmts[$index + 1] ?? null;

                if ($nextStmt !== null && $this->isSetUseExceptions($nextStmt, $modelVarName)) {
                    continue;
                }

                $result[] = new Expression(
                    new MethodCall(
                        new Variable($modelVarName),
                        'setUseExceptions',
                        [new Arg(new ConstFetch(new Name('true')))]
                    )
                );

                $hasChanged = true;

                continue;
            }

            $setUseExceptionsVarName = $this->extractSetUseExceptionsVarName($stmt);

            if ($setUseExceptionsVarName !== null) {
                $result[] = $stmt;

                if (isset($states[$setUseExceptionsVarName])) {
                    $states[$setUseExceptionsVarName] = self::STATE_ENABLED;
                }

                continue;
            }

            $errorsVarName = $this->extractGetErrorsIfBlockVarName($stmt);

            // Leading comments are part of the If_ node and are removed with it.
            if ($errorsVarName !== null && ($states[$errorsVarName] ?? null) === self::STATE_ENABLED) {
                $hasChanged = true;

                continue;
            }

            $result[] = $stmt;
            $states   = $this->updateStates($stmt, $states);
        }

        if ($hasChanged) {
            $classMethod->stmts = $result;
        }

        return $hasChanged;
    }

    /**
     * Track variable state across a statement that is neither a getModel() assignment,
     * a setUseExceptions(true) call nor a removable getErrors() block.
     *
     * @param  array<string, string>  $states
     * @return array<string, string>
     */
    private function updateStates(Node $stmt, array $states): array
    {
        $topLevelAssignVarName = null;

        if ($stmt instanceof Expression && $stmt->expr instanceof Assign && $stmt->expr->var instanceof Variable) {
            $topLevelAssignVarName = $this->getName($stmt->expr->var);
        }

        foreach ($this->betterNodeFinder->findInstanceOf($stmt, Variable::class) as $variable) {
            $name = $this->getName($variable);

            if ($name === null || !isset($states[$name])) {
                continue;
            }

            // Any use before setUseExceptions(true) means errors could already have been swallowed.
            if ($states[$name] === self::STATE_FRESH) {
                unset($states[$name]);
            }
        }

        // Any (nested) re-assignment makes the variable's state unknown.
        foreach ($this->betterNodeFinder->findInstanceOf($stmt, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && ($name = $this->getName($assign->var)) !== null) {
                unset($states[$name]);
            }
        }

        if ($topLevelAssignVarName !== null) {
            $states[$topLevelAssignVarName] = self::STATE_FRESH;
        }

        return $states;
    }

    // -------------------------------------------------------------------------
    // Node pattern matchers
    // -------------------------------------------------------------------------

    /**
     * Matches: $<name> = $this->getModel()
     * Returns the variable name, or null if the pattern does not match.
     */
    private function extractGetModelVarName(Node $stmt): ?string
    {
        if (!$stmt instanceof Expression || !$stmt->expr instanceof Assign) {
            return null;
        }

        $assign = $stmt->expr;

        if (!$assign->var instanceof Variable) {
            return null;
        }

        if (!$assign->expr instanceof MethodCall) {
            return null;
        }

        $call = $assign->expr;

        if (!$call->var instanceof Variable || !$this->isName($call->var, 'this')) {
            return null;
        }

        if (!$call->name instanceof Identifier || $call->name->name !== 'getModel') {
            return null;
        }

        return $this->getName($assign->var);
    }

    /**
     * Matches: $<modelVarName>->setUseExceptions(true)
     */
    private function isSetUseExceptions(Node $stmt, string $modelVarName): bool
    {
        return $this->extractSetUseExceptionsVarName($stmt) === $modelVarName;
    }

    /**
     * Matches: $<name>->setUseExceptions(true)
     * Returns the variable name, or null if the pattern does not match.
     */
    private function extractSetUseExceptionsVarName(Node $stmt): ?string
    {
        if (!$stmt instanceof Expression || !$stmt->expr instanceof MethodCall) {
            return null;
        }

        $call = $stmt->expr;

        if (!$call->var instanceof Variable || $this->isName($call->var, 'this')) {
            return null;
        }

        if (!$call->name instanceof Identifier || $call->name->name !== 'setUseExceptions') {
            return null;
        }

        if (\count($call->args) !== 1 || !$call->args[0] instanceof Arg) {
            return null;
        }

        $value = $call->args[0]->value;

        if (!$value instanceof ConstFetch || strtolower($value->name->toString()) !== 'true') {
            return null;
        }

        return $this->getName($call->var);
    }

    /**
     * Matches: if (count($<any> = $<name>->getErrors())) { ... }
     * Returns the variable name the getErrors() call is made on, or null if the pattern does not match.
     */
    private function extractGetErrorsIfBlockVarName(Node $stmt): ?string
    {
        // Blocks with else/elseif branches are kept: removing them would drop those branches.
        if (!$stmt instanceof If_ || $stmt->elseifs !== [] || $stmt->else !== null) {
            return null;
        }

        $cond = $stmt->cond;

        if (!$cond instanceof FuncCall) {
            return null;
        }

        if (!$cond->name instanceof Name || $cond->name->toString() !== 'count') {
            return null;
        }

        if (\count($cond->args) !== 1 || !$cond->args[0] instanceof Arg) {
            return null;
        }

        $innerExpr = $cond->args[0]->value;

        if (!$innerExpr instanceof Assign || !$innerExpr->var instanceof Variable) {
            return null;
        }

        if (!$innerExpr->expr instanceof MethodCall) {
            return null;
        }

        $call = $innerExpr->expr;

        if (!$call->var instanceof Variable || !$call->name instanceof Identifier || $call->name->name !== 'getErrors') {
            return null;
        }

        return $this->getName($call->var);
    }
}
