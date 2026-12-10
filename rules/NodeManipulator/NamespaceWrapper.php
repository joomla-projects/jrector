<?php

/**
 * @package     Joomla.Rector
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\NodeManipulator;

use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Moves the statements of a global-scope file into a namespace without changing what the code refers to.
 *
 * Wrapping global code in `namespace Foo;` changes how names resolve: an unqualified class name such as
 * `JFactory` or `Exception` would suddenly mean `Foo\JFactory` / `Foo\Exception`. This helper therefore
 *
 * - fully qualifies every class name that resolved to the global namespace (`\JFactory`, `\Exception`);
 *   names imported with `use` keep working inside the namespace and are left alone, and unqualified
 *   function and constant names fall back to the global namespace at runtime, so they are left alone too.
 *   Classes declared in the file itself move into the namespace with it, so names referring to them stay
 *   unqualified;
 * - keeps leading `declare(...)` statements (e.g. `declare(strict_types=1);`) in front of the namespace,
 *   where PHP requires them to be.
 *
 * @since  1.0.0
 */
final class NamespaceWrapper
{
    /**
     * Attribute marking unqualified function / constant names which must not be qualified.
     */
    private const SKIP_ATTRIBUTE = 'jrectorNamespaceWrapperSkip';

    /**
     * Does the list of top level statements already declare a namespace?
     *
     * @param   Stmt[]  $stmts
     */
    public static function hasNamespace(array $stmts): bool
    {
        foreach ($stmts as $stmt) {
            if ($stmt instanceof Namespace_) {
                return true;
            }
        }

        return false;
    }

    /**
     * Wraps global-scope top level statements in a namespace.
     *
     * @param   Stmt[]  $stmts      The top level statements of a file without a namespace.
     * @param   string  $namespace  The namespace to put them in.
     *
     * @return  Stmt[]  The new top level statements: leading declare statements followed by the namespace.
     */
    public static function wrap(array $stmts, string $namespace): array
    {
        $stmts    = array_values(self::qualifyGlobalClassNames($stmts));
        $declares = [];

        while ($stmts !== [] && $stmts[0] instanceof Declare_ && $stmts[0]->stmts === null) {
            $declares[] = array_shift($stmts);
        }

        return [...$declares, new Namespace_(new Name(trim($namespace, '\\')), $stmts)];
    }

    /**
     * Replaces class names resolving to the global namespace with their fully qualified form.
     *
     * @param   Stmt[]  $stmts
     *
     * @return  Stmt[]
     */
    private static function qualifyGlobalClassNames(array $stmts): array
    {
        // Classes, interfaces, traits and enums declared in the file move into the namespace as well
        $localClassNames = [];

        foreach ((new NodeFinder())->findInstanceOf($stmts, ClassLike::class) as $classLike) {
            if ($classLike->name !== null) {
                $localClassNames[$classLike->name->toLowerString()] = true;
            }
        }

        $visitor = new class (self::SKIP_ATTRIBUTE, $localClassNames) extends NodeVisitorAbstract {
            private const DROPPED_ATTRIBUTES = [
                'origNode', 'originalName', 'startTokenPos', 'endTokenPos', 'startFilePos', 'endFilePos',
            ];

            /**
             * @param   array<string, true>  $localClassNames  Lowercase names of the classes declared in the file
             */
            public function __construct(private readonly string $skipAttribute, private readonly array $localClassNames)
            {
            }

            public function enterNode(Node $node): ?Node
            {
                // Unqualified functions and constants fall back to the global namespace.
                if (($node instanceof FuncCall || $node instanceof ConstFetch)
                    && $node->name instanceof Name
                    && $this->writtenName($node->name)->isUnqualified()) {
                    $node->name->setAttribute($this->skipAttribute, true);

                    return null;
                }

                if (!$node instanceof Name || $node->getAttribute($this->skipAttribute) === true) {
                    return null;
                }

                $writtenName = $this->writtenName($node);

                if ($writtenName->isFullyQualified() || $writtenName->isSpecialClassName()
                    || ($writtenName->isUnqualified() && isset($this->localClassNames[$writtenName->toLowerString()]))) {
                    return null;
                }

                // Rector replaces statically resolvable names with FullyQualified nodes, a plain NameResolver
                // only adds an attribute. Names imported with `use` resolve to something else than what is
                // written; they keep working inside the namespace, as the `use` statement moves with them.
                $resolvedName = $node instanceof FullyQualified ? $node : $node->getAttribute('resolvedName');

                if (!$resolvedName instanceof Name || $resolvedName->toString() !== $writtenName->toString()) {
                    return null;
                }

                // A brand-new node: the printer prints it anew, i.e. with its leading backslash, and other rules
                // (e.g. the class renames of the Joomla 4 set) still process it. Rector skips nodes that look like
                // re-printed original nodes, so neither the original node nor the token positions are carried over.
                $attributes = array_diff_key($node->getAttributes(), array_flip(self::DROPPED_ATTRIBUTES));

                return new FullyQualified($writtenName->toString(), $attributes);
            }

            /**
             * The name as it is written in the source code.
             */
            private function writtenName(Name $name): Name
            {
                $originalName = $name->getAttribute('originalName');

                return $originalName instanceof Name ? $originalName : $name;
            }
        };

        return (new NodeTraverser($visitor))->traverse($stmts);
    }
}
