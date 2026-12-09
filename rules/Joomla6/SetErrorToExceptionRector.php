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
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Cast\String_ as StringCast;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeFinder;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces the legacy Joomla error-return pattern with a proper exception throw.
 *
 * Before:
 *   $this->setError('Some error');
 *   return false;
 *
 * After:
 *   throw new \Exception('Some error');
 *
 * setError() accepts strings as well as exception objects, and getError() may
 * return a string, an exception or false. The thrown expression therefore
 * depends on the static type of the setError argument:
 *   - string     → throw new \Exception(<arg>);
 *   - Throwable  → throw <arg>;
 *   - otherwise  → throw <arg> instanceof \Throwable ? <arg> : new \Exception((string) <arg>);
 *                  (a non-variable argument is first assigned to a temporary variable)
 *
 * The rule recurses into nested blocks (if/elseif/else, foreach, for, while,
 * do-while, switch cases, try/catch/finally).
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\SetErrorToExceptionRector\SetErrorToExceptionRectorTest
 */
final class SetErrorToExceptionRector extends AbstractRector
{
    /**
     * Variable names used in the method currently being refactored.
     *
     * @var array<string, true>
     */
    private array $usedVariableNames = [];

    public function getNodeTypes(): array
    {
        return [ClassMethod::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            "Replace \$this->setError('msg') followed by return false with throw new \\Exception('msg')",
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
class ExampleModel extends BaseDatabaseModel
{
    public function save($data)
    {
        if (!$this->validate($data)) {
            $this->setError('Validation failed');
            return false;
        }
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
class ExampleModel extends BaseDatabaseModel
{
    public function save($data)
    {
        if (!$this->validate($data)) {
            throw new \Exception('Validation failed');
        }
    }
}
CODE_SAMPLE
                ),
            ]
        );
    }

    public function refactor(Node $node): ?Node
    {
        /** @var ClassMethod $node */
        if ($node->stmts === null || $node->stmts === []) {
            return null;
        }

        $this->usedVariableNames = [];

        foreach ((new NodeFinder())->findInstanceOf($node, Variable::class) as $variable) {
            if (\is_string($variable->name)) {
                $this->usedVariableNames[$variable->name] = true;
            }
        }

        $newStmts = $this->transformStmts($node->stmts);

        if ($newStmts === null) {
            return null;
        }

        $node->stmts = $newStmts;

        return $node;
    }

    // -------------------------------------------------------------------------

    /**
     * Scan a flat list of statements for the setError + return false pair.
     * Recurses into nested statement blocks (if, foreach, …).
     *
     * @param  Node\Stmt[]       $stmts
     * @return Node\Stmt[]|null  Modified list, or null when nothing changed.
     */
    private function transformStmts(array $stmts): ?array
    {
        $hasChanged = false;
        $result     = [];
        $count      = \count($stmts);
        $i          = 0;

        while ($i < $count) {
            $stmt = $stmts[$i];
            $next = ($i + 1 < $count) ? $stmts[$i + 1] : null;

            if ($next !== null && $this->isSetError($stmt) && $this->isReturnFalse($next)) {
                /** @var Expression $stmt */
                foreach ($this->buildThrow($stmt) as $newStmt) {
                    $result[] = $newStmt;
                }

                $i += 2;
                $hasChanged = true;
                continue;
            }

            $modified = $this->processNestedStmt($stmt);

            if ($modified !== null) {
                $result[]   = $modified;
                $hasChanged = true;
            } else {
                $result[] = $stmt;
            }

            $i++;
        }

        return $hasChanged ? $result : null;
    }

    /**
     * Recurse into blocks that can contain further statements.
     *
     * @return Node\Stmt|null  The (possibly mutated) node, or null if unchanged.
     */
    private function processNestedStmt(Node\Stmt $stmt): ?Node\Stmt
    {
        $changed = false;

        if ($stmt instanceof If_) {
            $newStmts = $this->transformStmts($stmt->stmts);

            if ($newStmts !== null) {
                $stmt->stmts = $newStmts;
                $changed     = true;
            }

            foreach ($stmt->elseifs as $elseif) {
                $newStmts = $this->transformStmts($elseif->stmts);

                if ($newStmts !== null) {
                    $elseif->stmts = $newStmts;
                    $changed       = true;
                }
            }

            if ($stmt->else instanceof Else_) {
                $newStmts = $this->transformStmts($stmt->else->stmts);

                if ($newStmts !== null) {
                    $stmt->else->stmts = $newStmts;
                    $changed           = true;
                }
            }
        } elseif ($stmt instanceof Foreach_ || $stmt instanceof For_ || $stmt instanceof While_ || $stmt instanceof Do_) {
            $newStmts = $this->transformStmts($stmt->stmts);

            if ($newStmts !== null) {
                $stmt->stmts = $newStmts;
                $changed     = true;
            }
        } elseif ($stmt instanceof Switch_) {
            foreach ($stmt->cases as $case) {
                $newStmts = $this->transformStmts($case->stmts);

                if ($newStmts !== null) {
                    $case->stmts = $newStmts;
                    $changed     = true;
                }
            }
        } elseif ($stmt instanceof TryCatch) {
            $newStmts = $this->transformStmts($stmt->stmts);

            if ($newStmts !== null) {
                $stmt->stmts = $newStmts;
                $changed     = true;
            }

            foreach ($stmt->catches as $catch) {
                $newStmts = $this->transformStmts($catch->stmts);

                if ($newStmts !== null) {
                    $catch->stmts = $newStmts;
                    $changed      = true;
                }
            }

            if ($stmt->finally !== null) {
                $newStmts = $this->transformStmts($stmt->finally->stmts);

                if ($newStmts !== null) {
                    $stmt->finally->stmts = $newStmts;
                    $changed              = true;
                }
            }
        }

        return $changed ? $stmt : null;
    }

    // -------------------------------------------------------------------------
    // Node pattern matchers
    // -------------------------------------------------------------------------

    /**
     * Matches: $this->setError(<expr>)  as a standalone statement.
     */
    private function isSetError(Node\Stmt $stmt): bool
    {
        if (!$stmt instanceof Expression || !$stmt->expr instanceof MethodCall) {
            return false;
        }

        $call = $stmt->expr;

        if (!$call->var instanceof Variable || !$this->isName($call->var, 'this')) {
            return false;
        }

        if (!$call->name instanceof Identifier || $call->name->name !== 'setError') {
            return false;
        }

        return \count($call->args) >= 1;
    }

    /**
     * Matches: return false;
     */
    private function isReturnFalse(Node\Stmt $stmt): bool
    {
        if (!$stmt instanceof Return_ || !$stmt->expr instanceof ConstFetch) {
            return false;
        }

        return strtolower($stmt->expr->name->toString()) === 'false';
    }

    // -------------------------------------------------------------------------
    // Node builder
    // -------------------------------------------------------------------------

    /**
     * Build the throw statement, preceded by a temp-variable assignment when needed.
     *
     * @return Node\Stmt[]
     */
    private function buildThrow(Expression $setErrorStmt): array
    {
        /** @var MethodCall $call */
        $call     = $setErrorStmt->expr;
        $firstArg = $call->args[0] ?? null;

        if (!$firstArg instanceof Arg) {
            return [new Expression(new Throw_(new New_(new Name\FullyQualified('Exception'))))];
        }

        $value = $firstArg->value;
        $type  = $this->getType($value);

        // setError() also accepts exception objects: re-throw them unchanged.
        if ((new ObjectType('Throwable'))->isSuperTypeOf($type)->yes()) {
            return [new Expression(new Throw_($value))];
        }

        if ($type->isString()->yes()) {
            return [new Expression(new Throw_($this->createException($value)))];
        }

        // Unknown type (e.g. getError() returns string|Exception|false): decide at runtime.
        $stmts = [];

        if (!$value instanceof Variable || !\is_string($value->name)) {
            $tempVariable = new Variable($this->createTempVariableName());
            $stmts[]      = new Expression(new Assign($tempVariable, $value));
            $value        = $tempVariable;
        }

        $stmts[] = new Expression(
            new Throw_(
                new Ternary(
                    new Instanceof_($value, new Name\FullyQualified('Throwable')),
                    $value,
                    $this->createException(new StringCast($value))
                )
            )
        );

        return $stmts;
    }

    private function createException(Expr $message): New_
    {
        return new New_(new Name\FullyQualified('Exception'), [new Arg($message)]);
    }

    private function createTempVariableName(): string
    {
        $name   = 'error';
        $suffix = 2;

        while (isset($this->usedVariableNames[$name])) {
            $name = 'error' . $suffix++;
        }

        $this->usedVariableNames[$name] = true;

        return $name;
    }
}
