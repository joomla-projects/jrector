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

use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\Div;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Greater;
use PhpParser\Node\Expr\BinaryOp\GreaterOrEqual;
use PhpParser\Node\Expr\BinaryOp\LogicalXor;
use PhpParser\Node\Expr\BinaryOp\Minus;
use PhpParser\Node\Expr\BinaryOp\Mul;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Expr\BinaryOp\Smaller;
use PhpParser\Node\Expr\BinaryOp\SmallerOrEqual;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\If_;
use PhpParser\NodeVisitor;
use PHPStan\Type\ObjectType;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Splits `countModules()` calls that pass a condition string into individual calls.
 *
 * Verified against Joomla 6.1.1, libraries/src/Document/HtmlDocument.php:
 *
 *     public function countModules(string $positionName, bool $withContentOnly = false)
 *
 * The parameter is a plain, strictly typed position name — the expression evaluation is gone
 * entirely. A call such as `countModules('a and b')` therefore no longer counts anything; it
 * silently looks for a position literally named "a and b" and returns 0.
 *
 * Joomla 3.10 split the string on the operators `+ - * / == != <> < > <= >= and or xor` and
 * eval()'d the result. A string with a single operator is rewritten into one call per position,
 * joined by the matching PHP operator. A string that cannot be reconstructed safely (mixed
 * operators, parentheses, a chained comparison) is left untouched, but its statement is marked
 * with a `// TODO jrector:` comment, since it is broken in Joomla 6 either way.
 *
 * The generated calls deliberately do NOT pass `true` as the second argument. The old expression
 * form counted modules with the default `$withContentOnly = false`, so adding `true` would
 * silently switch to "only modules that actually render content" and change which branches of a
 * template are taken. Set WITH_CONTENT_ONLY if that stricter counting is what you want.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\CountModulesRectorTest
 */
final class CountModulesRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * Configuration key: pass `true` as the second argument of the generated calls.
     */
    public const WITH_CONTENT_ONLY = 'with_content_only';

    private const DOCUMENT_TYPE = 'Joomla\\CMS\\Document\\HtmlDocument';

    /**
     * The base document class; countModules() only exists on its HtmlDocument subclass.
     */
    private const BASE_DOCUMENT_TYPE = 'Joomla\\CMS\\Document\\Document';

    private const TODO_COMMENT = '// TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position';

    /**
     * The Joomla 3 operators. `+` is matched without surrounding whitespace, as before; every
     * other operator needs whitespace around it, so hyphenated position names stay intact.
     */
    private const OPERATOR_PATTERN = '/(?|\s*(\+)\s*|\s+(and|or|xor|==|!=|<>|<=|>=|<|>|-|\*|\/)\s+)/i';

    /**
     * Comparison operators are not associative; a chain of them is not valid PHP.
     */
    private const COMPARISON_OPERATORS = ['==', '!=', '<>', '<', '>', '<=', '>='];

    private bool $withContentOnly = false;

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $this->withContentOnly = (bool) ($configuration[self::WITH_CONTENT_ONLY] ?? false);
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Split countModules() condition strings into individual countModules() calls',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
if ($this->countModules('sidebar-left and sidebar-right')) {
    echo 'both';
}

$count = $this->countModules('top-a + top-b');
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
if ($this->countModules('sidebar-left') && $this->countModules('sidebar-right')) {
    echo 'both';
}

$count = $this->countModules('top-a') + $this->countModules('top-b');
CODE_SAMPLE,
                    [self::WITH_CONTENT_ONLY => false]
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Stmt::class, MethodCall::class];
    }

    /**
     * @param Stmt|MethodCall $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Stmt) {
            return $this->markUnsupportedExpressions($node);
        }

        $condition = $this->getLegacyCondition($node);

        if ($condition === null) {
            return null;
        }

        $parsed = $this->parseCondition($condition);

        if (!\is_array($parsed)) {
            return null;
        }

        [$operator, $positions] = $parsed;

        $calls = array_map(
            fn (string $position): MethodCall => $this->createCountModulesCall($node->var, $position),
            $positions
        );

        return $this->combine($calls, $operator);
    }

    // -------------------------------------------------------------------------

    /**
     * Returns the string literal of a single-argument countModules() call on the document.
     */
    private function getLegacyCondition(MethodCall $node): ?string
    {
        if (!$this->isName($node->name, 'countModules')) {
            return null;
        }

        // A second argument means the call was already written for the new signature.
        if (\count($node->args) !== 1) {
            return null;
        }

        if (!$this->isDocumentContext($node->var)) {
            return null;
        }

        $firstArg = $node->args[0];

        if (!$firstArg instanceof Arg || !$firstArg->value instanceof String_) {
            return null;
        }

        return $firstArg->value->value;
    }

    /**
     * Marks a statement that holds a Joomla 3 expression the rule cannot split.
     *
     * Only the statement's own expressions are inspected — nested statements are visited on
     * their own. The conditions of `elseif` branches are attributed to their `if`, since a
     * comment on an `elseif` is not printed.
     */
    private function markUnsupportedExpressions(Stmt $stmt): ?Stmt
    {
        if ($stmt instanceof ElseIf_) {
            return null;
        }

        $expressions = [];

        foreach ($stmt->getSubNodeNames() as $subNodeName) {
            $subNode = $stmt->{$subNodeName};

            if ($subNode instanceof Expr) {
                $expressions[] = $subNode;

                continue;
            }

            if (\is_array($subNode)) {
                foreach ($subNode as $item) {
                    if ($item instanceof Node && !$item instanceof Stmt) {
                        $expressions[] = $item;
                    }
                }
            }
        }

        if ($stmt instanceof If_) {
            foreach ($stmt->elseifs as $elseIf) {
                $expressions[] = $elseIf->cond;
            }
        }

        $isUnsupported = false;

        $this->traverseNodesWithCallable($expressions, function (Node $node) use (&$isUnsupported): ?int {
            // Statements nested in closures are visited on their own.
            if ($node instanceof Stmt) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if (!$node instanceof MethodCall) {
                return null;
            }

            $condition = $this->getLegacyCondition($node);

            if ($condition !== null && $this->parseCondition($condition) === false) {
                $isUnsupported = true;

                return NodeVisitor::STOP_TRAVERSAL;
            }

            return null;
        });

        if (!$isUnsupported) {
            return null;
        }

        $comments = $stmt->getAttribute(AttributeKey::COMMENTS, []);

        foreach ($comments as $comment) {
            // Idempotence: do not stack the same marker on every run.
            if (str_contains($comment->getText(), 'TODO jrector: countModules()')) {
                return null;
            }
        }

        $comments[] = new Comment(self::TODO_COMMENT);
        $stmt->setAttribute(AttributeKey::COMMENTS, $comments);

        return $stmt;
    }

    /**
     * Splits the condition into an operator and its position names.
     *
     * Returns null for a plain position name (nothing to do), and false for a Joomla 3 expression
     * that cannot be reconstructed unambiguously: mixed operators, parentheses, a chained
     * comparison, or something else than a plain list of positions.
     *
     * @return array{0: string, 1: string[]}|false|null
     */
    private function parseCondition(string $condition): array|false|null
    {
        // Operators are matched case insensitively and tolerate repeated whitespace.
        $parts = preg_split(self::OPERATOR_PATTERN, trim($condition), -1, \PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false || \count($parts) === 1) {
            // A plain position name is already the supported form.
            return null;
        }

        $positions = [];
        $operators = [];

        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                $operators[] = strtolower($part);

                continue;
            }

            $positions[] = trim($part);
        }

        // 'a and b or c' — the intended precedence is not recoverable.
        if (\count(array_unique($operators)) !== 1) {
            return false;
        }

        // 'a < b < c' is not valid PHP.
        if (\count($positions) > 2 && \in_array($operators[0], self::COMPARISON_OPERATORS, true)) {
            return false;
        }

        return $this->isValidPositionList($positions) ? [$operators[0], $positions] : false;
    }

    /**
     * @param string[] $positions
     */
    private function isValidPositionList(array $positions): bool
    {
        foreach ($positions as $position) {
            // A position name never contains whitespace or parentheses; if it does, the string
            // held something else than a plain list of positions.
            if ($position === '' || preg_match('/[\s()]/', $position) === 1) {
                return false;
            }
        }

        return true;
    }

    private function createCountModulesCall(Expr $caller, string $position): MethodCall
    {
        $args = [new Arg(new String_($position))];

        if ($this->withContentOnly) {
            $args[] = new Arg(new ConstFetch(new Name('true')));
        }

        return new MethodCall($caller, 'countModules', $args);
    }

    /**
     * @param MethodCall[] $calls
     */
    private function combine(array $calls, string $operator): Expr
    {
        $combined = array_shift($calls);

        foreach ($calls as $call) {
            $combined = $this->createOperation($operator, $combined, $call);
        }

        return $combined;
    }

    private function createOperation(string $operator, Expr $left, Expr $right): BinaryOp
    {
        return match ($operator) {
            'and'      => new BooleanAnd($left, $right),
            'or'       => new BooleanOr($left, $right),
            'xor'      => new LogicalXor($left, $right),
            '-'        => new Minus($left, $right),
            '*'        => new Mul($left, $right),
            '/'        => new Div($left, $right),
            '=='       => new Equal($left, $right),
            '!=', '<>' => new NotEqual($left, $right),
            '<'        => new Smaller($left, $right),
            '>'        => new Greater($left, $right),
            '<='       => new SmallerOrEqual($left, $right),
            '>='       => new GreaterOrEqual($left, $right),
            default    => new Plus($left, $right),
        };
    }

    /**
     * Decides whether the receiver is the document.
     *
     * When the type resolves to concrete classes, one of them has to be an HtmlDocument or the
     * base Document — otherwise an unrelated `countModules()` on some other class would be
     * rewritten. The base Document (`Factory::getDocument()`, a view's `$this->document`) is
     * accepted because countModules() only exists on HtmlDocument: such a call can only ever have
     * worked on an HtmlDocument, so the rewrite is correct whenever the original call was.
     *
     * When nothing resolves, only `$this` is accepted: that is the template file case, where
     * `$this` is the document but there is no class declaration for PHPStan to work from.
     */
    private function isDocumentContext(Expr $caller): bool
    {
        $classNames = $this->getType($caller)->getObjectClassNames();

        if ($classNames === []) {
            return $caller instanceof Variable && $caller->name === 'this';
        }

        $documentType = new ObjectType(self::DOCUMENT_TYPE);

        foreach ($classNames as $className) {
            if ($className === self::BASE_DOCUMENT_TYPE) {
                return true;
            }

            if ($documentType->isSuperTypeOf(new ObjectType($className))->yes()) {
                return true;
            }
        }

        return false;
    }
}
