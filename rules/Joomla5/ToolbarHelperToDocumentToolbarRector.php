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
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces ToolbarHelper::<method>() static calls with the equivalent $toolbar instance calls
 * in classes that implement \Joomla\CMS\Document\DocumentAwareInterface.
 *
 * Every ToolbarHelper method is mapped explicitly to the Toolbar method (and argument order /
 * defaults / ->listCheck() chaining) that reproduces what the static helper does. Methods
 * without a faithful Toolbar equivalent (title, spacer, preview, jooa11y, back, versions,
 * saveGroup, modal, ...) and calls with named or unpacked arguments are left untouched.
 *
 * Inserts $toolbar = $this->getDocument()->getToolbar() once per method, immediately
 * before the first converted call, unless $toolbar is already assigned before that call.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla5\ToolbarHelperToDocumentToolbarRector\ToolbarHelperToDocumentToolbarRectorTest
 */
final class ToolbarHelperToDocumentToolbarRector extends AbstractRector
{
    private const TARGET_INTERFACE     = 'Joomla\CMS\Document\DocumentAwareInterface';
    private const TOOLBAR_HELPER_SHORT = 'ToolbarHelper';
    private const TOOLBAR_HELPER_FQN   = 'Joomla\CMS\Toolbar\ToolbarHelper';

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
            'Replace ToolbarHelper::x() static calls with the equivalent $toolbar instance calls in classes implementing DocumentAwareInterface',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::addNew('article.add');
        ToolbarHelper::editList('article.edit');
        ToolbarHelper::deleteList('', 'article.delete');
    }
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->addNew('article.add');
        $toolbar->edit('article.edit')->listCheck(true);
        $toolbar->standardButton('delete', 'JTOOLBAR_DELETE', 'article.delete')->listCheck(true);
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
        if (!$this->implementsDocumentAwareInterface($node)) {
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

    private function transformMethod(ClassMethod $classMethod): bool
    {
        if ($classMethod->stmts === null || $classMethod->stmts === []) {
            return false;
        }

        // Detect if any ToolbarHelper::x() calls exist (excluding title())
        $hasToolbarCall = false;
        $this->traverseNodesWithCallable($classMethod->stmts, function (Node $subNode) use (&$hasToolbarCall): ?Node {
            if ($this->isToolbarHelperCall($subNode)) {
                $hasToolbarCall = true;
            }

            return null;
        });

        if (!$hasToolbarCall) {
            return false;
        }

        // Find first top-level statement index that contains a ToolbarHelper call (before replacement)
        $firstIdx = $this->findFirstToolbarCallStatementIndex($classMethod->stmts);

        // Check if $toolbar is already assigned before the first converted call
        $toolbarAlreadyDefined = $firstIdx !== null
            && $this->isToolbarVariableDefinedBefore($classMethod->stmts, $firstIdx);

        // Replace ToolbarHelper::x(args) → the equivalent $toolbar call
        $this->traverseNodesWithCallable($classMethod->stmts, function (Node $subNode): ?Node {
            if (!$subNode instanceof StaticCall || !$this->isToolbarHelperCall($subNode)) {
                return null;
            }

            return $this->createToolbarCall($subNode);
        });

        // Insert $toolbar = $this->getDocument()->getToolbar() before the first replaced call
        if (!$toolbarAlreadyDefined && $firstIdx !== null) {
            $toolbarAssignment = new Expression(
                new Assign(
                    new Variable('toolbar'),
                    new MethodCall(
                        new MethodCall(new Variable('this'), 'getDocument'),
                        'getToolbar'
                    )
                )
            );
            array_splice($classMethod->stmts, $firstIdx, 0, [$toolbarAssignment]);
        }

        return true;
    }

    private function implementsDocumentAwareInterface(Class_ $class): bool
    {
        // Direct: check implements list in AST (no reflection needed)
        foreach ($class->implements as $implement) {
            if (ltrim($implement->toString(), '\\') === self::TARGET_INTERFACE) {
                return true;
            }
        }

        // Indirect: walk the full interface chain via PHPStan reflection
        $className = $this->getName($class);

        if ($className === null) {
            return false;
        }

        if (!$this->reflectionProvider->hasClass($className)
            || !$this->reflectionProvider->hasClass(self::TARGET_INTERFACE)) {
            return false;
        }

        return $this->reflectionProvider->getClass($className)->implementsInterface(self::TARGET_INTERFACE);
    }

    /**
     * Returns true for ToolbarHelper::<method>() static calls that can be converted to a Toolbar call.
     */
    private function isToolbarHelperCall(Node $node): bool
    {
        if (!$node instanceof StaticCall) {
            return false;
        }

        if (!$node->class instanceof Name) {
            return false;
        }

        $className = ltrim($node->class->toString(), '\\');

        if ($className !== self::TOOLBAR_HELPER_SHORT && $className !== self::TOOLBAR_HELPER_FQN) {
            return false;
        }

        if (!$node->name instanceof Identifier) {
            return false;
        }

        return $this->createToolbarCall($node) !== null;
    }

    /**
     * Builds the $toolbar call equivalent to the given ToolbarHelper call, or null when the
     * method has no faithful Toolbar equivalent (call is then left untouched).
     *
     * The mapping mirrors the ToolbarHelper implementation (Joomla 5.4 / 6.x): default tasks are
     * made explicit (Toolbar methods require $task), list buttons get ->listCheck(true), and
     * argument order differences are resolved.
     */
    private function createToolbarCall(StaticCall $staticCall): ?Expr
    {
        if (!$staticCall->name instanceof Identifier || $staticCall->isFirstClassCallable()) {
            return null;
        }

        $args = $staticCall->getArgs();

        foreach ($args as $arg) {
            if ($arg->name !== null || $arg->unpack || $arg->byRef) {
                return null;
            }
        }

        $count = \count($args);

        switch (strtolower($staticCall->name->name)) {
            // ($task, $alt, $check = false): same method, $check becomes ->listCheck()
            case 'addnew':
                return $this->taskCall('addNew', $args, 'add', 3, false);
            case 'publish':
                return $this->taskCall('publish', $args, 'publish', 3, false);
            case 'unpublish':
                return $this->taskCall('unpublish', $args, 'unpublish', 3, false);
            case 'trash':
                return $this->taskCall('trash', $args, 'remove', 3, true);
            case 'checkin':
                // Toolbar::checkin() already sets ->listCheck(true)
                return $this->taskCall('checkin', $args, 'checkin', 3, null);

                // ($task, $alt): list buttons always set listCheck = true
            case 'publishlist':
                return $this->taskCall('publish', $args, 'publish', 2, true);
            case 'unpublishlist':
                return $this->taskCall('unpublish', $args, 'unpublish', 2, true);
            case 'archivelist':
                return $this->taskCall('archive', $args, 'archive', 2, true);
            case 'unarchivelist':
                return $this->taskCall('unarchive', $args, 'unarchive', 2, true);
            case 'editlist':
                return $this->taskCall('edit', $args, 'edit', 2, true);
            case 'edithtml':
                return $this->taskCall('editHtml', $args, 'edit_source', 2, true);
            case 'editcss':
                return $this->taskCall('editCss', $args, 'edit_css', 2, true);
            case 'makedefault':
                return $this->taskCall('makeDefault', $args, 'default', 2, true);
            case 'assign':
                return $this->taskCall('assign', $args, 'assign', 2, true);

                // ($task, $alt): identical Toolbar methods
            case 'apply':
                return $this->taskCall('apply', $args, 'apply', 2, null);
            case 'save':
                return $this->taskCall('save', $args, 'save', 2, null);
            case 'save2new':
                return $this->taskCall('save2new', $args, 'save2new', 2, null);
            case 'save2copy':
                return $this->taskCall('save2copy', $args, 'save2copy', 2, null);
            case 'cancel':
                // Toolbar::cancel() defaults to JTOOLBAR_CLOSE, ToolbarHelper::cancel() to JTOOLBAR_CANCEL
                if ($count > 2) {
                    return null;
                }

                return $this->toolbarCall('cancel', [
                    $args[0] ?? new Arg(new String_('cancel')),
                    $args[1] ?? new Arg(new String_('JTOOLBAR_CANCEL')),
                ]);

            case 'deletelist':
                return $this->createDeleteListCall($args);

            case 'custom':
                return $this->createCustomCall($args);

            case 'divider':
                return $count === 0 ? $this->toolbarCall('divider', []) : null;

            case 'inlinehelp':
                return $count <= 1 ? $this->toolbarCall('inlinehelp', $args) : null;

            case 'help':
                // ToolbarHelper::help() renders nothing when $ref and $override are empty,
                // Toolbar::help() always adds the button: only convert a non-empty literal $ref.
                if ($count < 1 || $count > 4
                    || !$args[0]->value instanceof String_ || $args[0]->value->value === '') {
                    return null;
                }

                return $this->toolbarCall('help', $args);

            case 'link':
                // ToolbarHelper::link($url, $text) → Toolbar::link($text, $url); a custom $name has no equivalent
                return $count === 2 ? $this->toolbarCall('link', [$args[1], $args[0]]) : null;

            case 'media_manager':
                if ($count > 2) {
                    return null;
                }

                return $this->toolbarCall('mediaManager', [$args[0] ?? new Arg(new String_('')), ...\array_slice($args, 1)]);

            case 'preferences':
                // ($component, $height, $width, $alt, $path) → ($component, $text, $path); height/width are unused
                if ($count < 1 || $count > 5) {
                    return null;
                }

                $newArgs = [$args[0]];

                if ($count >= 4) {
                    $newArgs[] = $args[3];
                }

                if ($count === 5) {
                    $newArgs[] = $args[4];
                }

                return $this->toolbarCall('preferences', $newArgs);

            default:
                // title, spacer, preview, jooa11y, back, versions, saveGroup, modal and unknown
                // methods have no faithful Toolbar equivalent.
                return null;
        }
    }

    /**
     * ToolbarHelper::<method>($task = <default>, $alt, [$check]) → $toolbar-><target>($task, $alt)[->listCheck(...)].
     *
     * @param  Arg[]      $args
     * @param  bool|null  $listCheck  Value of the helper's list check when not passed as 3rd argument;
     *                                null = do not chain ->listCheck() unless a 3rd argument is given.
     */
    private function taskCall(string $target, array $args, string $defaultTask, int $maxArgs, ?bool $listCheck): ?Expr
    {
        if (\count($args) > $maxArgs) {
            return null;
        }

        $newArgs = [$args[0] ?? new Arg(new String_($defaultTask))];

        if (isset($args[1])) {
            $newArgs[] = $args[1];
        }

        $call = $this->toolbarCall($target, $newArgs);

        if (isset($args[2])) {
            return $this->listCheck($call, $args[2]->value);
        }

        if ($listCheck === true) {
            return $this->listCheck($call, new ConstFetch(new Name('true')));
        }

        return $call;
    }

    /**
     * ToolbarHelper::deleteList($msg = '', $task = 'remove', $alt = 'JTOOLBAR_DELETE').
     *
     * Without a message the helper adds a plain standard button (no confirm dialog); with a
     * message it adds a confirm button. Non-literal messages are skipped (branch unknown).
     *
     * @param  Arg[]  $args
     */
    private function createDeleteListCall(array $args): ?Expr
    {
        if (\count($args) > 3) {
            return null;
        }

        $message = $args[0]->value ?? new String_('');

        if (!$message instanceof String_) {
            return null;
        }

        $task = $args[1] ?? new Arg(new String_('remove'));

        if ($message->value === '') {
            $text = $args[2] ?? new Arg(new String_('JTOOLBAR_DELETE'));
            $call = $this->toolbarCall('standardButton', [new Arg(new String_('delete')), $text, $task]);
        } else {
            $call = new MethodCall(
                $this->toolbarCall('delete', isset($args[2]) ? [$task, $args[2]] : [$task]),
                'message',
                [$args[0]]
            );
        }

        return $this->listCheck($call, new ConstFetch(new Name('true')));
    }

    /**
     * ToolbarHelper::custom($task, $icon, $iconOver, $alt, $listSelect = true, $formId = null)
     * → $toolbar->standardButton($icon, $alt, $task)->listCheck($listSelect)[->form($formId)].
     *
     * Only converted when $icon is a string literal (the helper strips a file extension from it).
     *
     * @param  Arg[]  $args
     */
    private function createCustomCall(array $args): ?Expr
    {
        $count = \count($args);

        if ($count < 2 || $count > 6 || !$args[1]->value instanceof String_) {
            return null;
        }

        $icon = (string) preg_replace('#\.[^.]*$#', '', $args[1]->value->value);

        $call = $this->toolbarCall('standardButton', [
            new Arg(new String_($icon)),
            $args[3] ?? new Arg(new String_('')),
            $args[0],
        ]);

        $call = $this->listCheck($call, ($args[4] ?? null)?->value ?? new ConstFetch(new Name('true')));

        if (isset($args[5]) && !($args[5]->value instanceof ConstFetch && $this->isName($args[5]->value, 'null'))) {
            $call = new MethodCall($call, 'form', [$args[5]]);
        }

        return $call;
    }

    /**
     * @param  Arg[]  $args
     */
    private function toolbarCall(string $method, array $args): MethodCall
    {
        return new MethodCall(new Variable('toolbar'), $method, $args);
    }

    private function listCheck(Expr $call, Expr $value): MethodCall
    {
        return new MethodCall($call, 'listCheck', [new Arg($value)]);
    }

    /**
     * Find the index of the first top-level statement that contains a ToolbarHelper call.
     */
    private function findFirstToolbarCallStatementIndex(array $stmts): ?int
    {
        foreach ($stmts as $idx => $stmt) {
            $found = false;

            $this->traverseNodesWithCallable([$stmt], function (Node $subNode) use (&$found): ?Node {
                if ($this->isToolbarHelperCall($subNode)) {
                    $found = true;
                }

                return null;
            });

            if ($found) {
                return $idx;
            }
        }

        return null;
    }

    /**
     * Check whether $toolbar is assigned by a top-level statement before the given statement index.
     *
     * @param  Node\Stmt[]  $stmts
     */
    private function isToolbarVariableDefinedBefore(array $stmts, int $firstIdx): bool
    {
        foreach (\array_slice($stmts, 0, $firstIdx) as $stmt) {
            if ($stmt instanceof Expression
                && $stmt->expr instanceof Assign
                && $stmt->expr->var instanceof Variable
                && $this->isName($stmt->expr->var, 'toolbar')) {
                return true;
            }
        }

        return false;
    }
}
