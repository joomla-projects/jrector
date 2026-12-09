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

use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Switches the direct access guard from JPATH_PLATFORM to _JEXEC.
 *
 * Verified against Joomla 6.1.1: `JPATH_PLATFORM` does not occur once in `libraries/`, so the
 * constant is only available while the backward compatibility plugin is active. A file guarded
 * with it then aborts immediately — and because `die` produces no message, the symptom is a blank
 * page that is unpleasant to trace. `_JEXEC` is the intended check.
 *
 * Only the string argument is touched. A leading backslash, the `or` / `||` form and the shape of
 * `die` are all preserved.
 *
 * Only direct access guards are rewritten: `defined('JPATH_PLATFORM') or die|exit` and
 * `if (!defined('JPATH_PLATFORM')) { die|exit|return; }`. Any other `defined('JPATH_PLATFORM')`
 * check is left alone: turning it into an always-true `_JEXEC` check would run code meant for the
 * old platform, which usually reads the then undefined constant.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\JpathPlatformToJexecRectorTest
 */
final class JpathPlatformToJexecRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * Configuration key: also mark other JPATH_PLATFORM usages with a TODO comment.
     */
    public const MARK_OTHER_USAGES = 'mark_other_usages';

    private const OLD_CONSTANT = 'JPATH_PLATFORM';

    private const NEW_CONSTANT = '_JEXEC';

    private const TODO_COMMENT = '// TODO jrector: JPATH_PLATFORM is no longer defined in Joomla 6';

    private bool $markOtherUsages = false;

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $this->markOtherUsages = (bool) ($configuration[self::MARK_OTHER_USAGES] ?? false);
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the JPATH_PLATFORM direct access guard with _JEXEC',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
\defined('JPATH_PLATFORM') or die;
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
\defined('_JEXEC') or die;
CODE_SAMPLE,
                    [self::MARK_OTHER_USAGES => false]
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Expression::class, If_::class];
    }

    /**
     * @param Expression|If_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $ownExpr      = $node instanceof If_ ? $node->cond : $node->expr;
        $definedCalls = $this->collectDefinedCalls($ownExpr);

        // A statement checking both constants cannot be rewritten mechanically — the author
        // meant something specific by it. Leave it and point at it instead.
        if ($this->checksBothConstants($definedCalls)) {
            return $this->markStatement($node);
        }

        $hasChanged = false;

        foreach ($this->collectGuardDefinedCalls($node) as $string) {
            if ($string->value !== self::OLD_CONSTANT) {
                continue;
            }

            $string->value = self::NEW_CONSTANT;
            $hasChanged    = true;
        }

        if ($hasChanged) {
            return $node;
        }

        // Any remaining JPATH_PLATFORM in this statement is a value usage, e.g. a path.
        if ($this->markOtherUsages && $this->usesConstantAsValue($ownExpr)) {
            return $this->markStatement($node);
        }

        return null;
    }

    // -------------------------------------------------------------------------

    /**
     * Collects the string literals of every `defined('...')` call in the expression.
     *
     * Only a statement's own expression (an If_'s condition, not its body) is passed in, so nested
     * statements are judged on their own.
     *
     * @return String_[]
     */
    private function collectDefinedCalls(Expr $expr): array
    {
        $strings = [];

        $this->traverseNodesWithCallable($expr, function (Node $node) use (&$strings): ?Node {
            if (!$node instanceof FuncCall || !$this->isName($node, 'defined')) {
                return null;
            }

            $firstArg = $node->args[0] ?? null;

            if ($firstArg instanceof Node\Arg && $firstArg->value instanceof String_) {
                $strings[] = $firstArg->value;
            }

            return null;
        });

        return $strings;
    }

    /**
     * Returns the `defined('...')` string literals of a direct access guard, or none when the
     * statement is not a guard.
     *
     * Guards are `defined('X') or die|exit` (also `||`, or several `defined()` calls chained with
     * `or`) and `if (!defined('X')) { die|exit|return; }` (also several negated calls chained with
     * `&&` / `and`) without elseif / else branches.
     *
     * @return String_[]
     */
    private function collectGuardDefinedCalls(Expression|If_ $stmt): array
    {
        if ($stmt instanceof Expression) {
            $expr = $stmt->expr;

            if (!($expr instanceof BooleanOr || $expr instanceof LogicalOr) || !$expr->right instanceof Exit_) {
                return [];
            }

            return $this->collectChainedDefinedCalls($expr->left, false) ?? [];
        }

        if ($stmt->elseifs !== [] || $stmt->else !== null || \count($stmt->stmts) !== 1) {
            return [];
        }

        $body = $stmt->stmts[0];

        if (!$body instanceof Return_ && !($body instanceof Expression && $body->expr instanceof Exit_)) {
            return [];
        }

        return $this->collectChainedDefinedCalls($stmt->cond, true) ?? [];
    }

    /**
     * Flattens `defined('A') or defined('B')` (or `!defined('A') && !defined('B')` when negated)
     * into its string literals. Returns null when the expression contains anything else.
     *
     * @return String_[]|null
     */
    private function collectChainedDefinedCalls(Expr $expr, bool $negated): ?array
    {
        $isChain = $negated
            ? $expr instanceof BooleanAnd || $expr instanceof LogicalAnd
            : $expr instanceof BooleanOr || $expr instanceof LogicalOr;

        if ($isChain) {
            /** @var BooleanAnd|BooleanOr|LogicalAnd|LogicalOr $expr */
            $left  = $this->collectChainedDefinedCalls($expr->left, $negated);
            $right = $this->collectChainedDefinedCalls($expr->right, $negated);

            return $left === null || $right === null ? null : [...$left, ...$right];
        }

        if ($negated) {
            if (!$expr instanceof BooleanNot) {
                return null;
            }

            $expr = $expr->expr;
        }

        if (!$expr instanceof FuncCall || !$this->isName($expr, 'defined')) {
            return null;
        }

        $firstArg = $expr->args[0] ?? null;

        return $firstArg instanceof Node\Arg && $firstArg->value instanceof String_ ? [$firstArg->value] : null;
    }

    /**
     * @param String_[] $definedCalls
     */
    private function checksBothConstants(array $definedCalls): bool
    {
        $values = array_map(static fn (String_ $string): string => $string->value, $definedCalls);

        return \in_array(self::OLD_CONSTANT, $values, true) && \in_array(self::NEW_CONSTANT, $values, true);
    }

    /**
     * Tells whether the expression reads JPATH_PLATFORM as a value, e.g. `JPATH_PLATFORM . '/src'`.
     */
    private function usesConstantAsValue(Expr $expr): bool
    {
        $usesConstant = false;

        $this->traverseNodesWithCallable($expr, function (Node $node) use (&$usesConstant): ?Node {
            if ($node instanceof ConstFetch && $this->isName($node, self::OLD_CONSTANT)) {
                $usesConstant = true;
            }

            return null;
        });

        return $usesConstant;
    }

    private function markStatement(Stmt $stmt): ?Stmt
    {
        $comments = $stmt->getAttribute(AttributeKey::COMMENTS, []);

        foreach ($comments as $comment) {
            // Idempotence: do not stack the same marker on every run.
            if (str_contains($comment->getText(), 'TODO jrector: JPATH_PLATFORM')) {
                return null;
            }
        }

        array_unshift($comments, new Comment(self::TODO_COMMENT));
        $stmt->setAttribute(AttributeKey::COMMENTS, $comments);

        return $stmt;
    }
}
