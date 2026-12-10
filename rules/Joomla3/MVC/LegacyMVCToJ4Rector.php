<?php

/**
 * Joomla 3 Component Upgrade Rectors
 *
 * @copyright  2026 Nicholas K. Dionysopoulos
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

declare (strict_types=1);

namespace Joomla\Rector\Joomla3\MVC;

use Joomla\Rector\Joomla3\MVC\Config\JoomlaLegacyPrefixToNamespace;
use Joomla\Rector\NodeManipulator\NamespaceWrapper;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Exception\ShouldNotHappenException;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Webmozart\Assert\Assert;

/**
 * A Rector rule to namespace legacy Joomla 3 MVC classes into Joomla 4+ MVC namespaced classes
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla3\MVC\LegacyMVCToJ4Rector\LegacyToNamespacedRectorTest
 */
class LegacyMVCToJ4Rector extends AbstractRector implements ConfigurableRectorInterface
{
    use JoomlaNamespaceHandlingTrait;

    /**
     * The configuration mapping legacy class prefixes to Joomla 4 namespaces.
     *
     * @since 1.0.0
     * @var   JoomlaLegacyPrefixToNamespace[]
     */
    protected $legacyPrefixesToNamespaces = [];

    /**
     * The new namespace being applied to the current class file being refactored.
     *
     * @since 1.0.0
     * @var   null|string
     */
    protected $newNamespace = null;

    /**
     * Files already reported as declaring more than one convertible class, keyed by path.
     *
     * @since 1.0.0
     * @var   array<string, true>
     */
    private static array $warnedFiles = [];

    /**
     * Public constructor.
     *
     * @param   RenamedClassHandlerService  $renamedClassHandlerService
     * @param   FileRenameCollectorService  $fileRenameCollectorService
     *
     * @since   1.0.0
     */
    public function __construct(
        private readonly RenamedClassHandlerService $renamedClassHandlerService,
        protected readonly FileRenameCollectorService $fileRenameCollectorService
    ) {
    }

    /**
     * Configuration handler. Called internally by Rector.
     *
     * @param   JoomlaLegacyPrefixToNamespace[]  $configuration
     *
     * @since   1.0.0
     */
    public function configure(array $configuration): void
    {
        Assert::allIsAOf($configuration, JoomlaLegacyPrefixToNamespace::class);
        $this->legacyPrefixesToNamespaces = $configuration;
    }

    /**
     * Tell Rector which AST node types we can handle with this rule.
     *
     * @return  array<class-string<Node>>
     * @since   1.0.0
     */
    public function getNodeTypes(): array
    {
        return [
            FileNode::class, Namespace_::class,
        ];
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
        return new RuleDefinition('Convert legacy Joomla 3 MVC class names into Joomla 4 namespaced ones.', [
            new CodeSample(
                <<<'CODE_SAMPLE'
/** @var FooModelBar $someModel */
$model = new FooModelBar;
CODE_SAMPLE
                ,
                <<<'CODE_SAMPLE'
/** @var \Acme\Foo\BarModel $someModel */
$model = new BarModel;
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * Performs the refactoring on the supported nodes.
     *
     * @param   FileNode|Namespace_  $node
     *
     * @since   1.0.0
     */
    public function refactor(Node $node): ?Node
    {
        $this->newNamespace = null;

        if ($node instanceof FileNode) {
            // An already namespaced file is refactored through its Namespace_ node instead.
            if (NamespaceWrapper::hasNamespace($node->stmts)) {
                return null;
            }

            $changedStmts = $this->refactorStmts($node->stmts, true);

            if ($changedStmts === null) {
                return null;
            }

            $node->stmts = $changedStmts;

            // Add a new namespace?
            if ($this->newNamespace !== null) {
                $node->stmts = NamespaceWrapper::wrap($changedStmts, $this->newNamespace);
            }

            return $node;
        }

        if ($node instanceof Namespace_) {
            return $this->refactorNamespace($node);
        }

        return null;
    }

    /**
     * Processes an Identifier node that is a class declaration name
     *
     * @param   Identifier  $identifier          The node to process
     * @param   string      $prefix              The legacy Joomla 3 prefix, e.g. Example
     * @param   string      $newNamespacePrefix  The Joomla 4 common namespace prefix e.g. \Acme\Example
     * @param   bool        $isNewFile           Is this a file without a namespace already defined?
     *
     * @return  Identifier|null  The refactored identifier; null if no refactoring is necessary / possible
     * @throws  ShouldNotHappenException  A file had two classes in it yielding different namespaces. Don't do that!
     * @since   1.0.0
     */
    protected function processIdentifier(Identifier $identifier, string $prefix, string $newNamespacePrefix, bool $isNewFile = false): ?Identifier
    {
        $name = $this->getName($identifier);

        if ($name === null) {
            return null;
        }

        $newNamespace    = '';
        $lastNewNamePart = $name;
        $fqn             = $this->legacyClassNameToNamespaced($name, $prefix, $newNamespacePrefix, $isNewFile);

        if ($fqn === $name) {
            return $identifier;
        }

        $this->renamedClassHandlerService->addEntry($name, $fqn, $newNamespacePrefix);

        $bits = explode('\\', $fqn);

        if (\count($bits) > 1) {
            $lastNewNamePart = array_pop($bits);
            $newNamespace    = implode('\\', $bits);
        }

        if ($this->newNamespace !== null && $this->newNamespace !== $newNamespace) {
            throw new ShouldNotHappenException('There cannot be 2 different namespaces in one file');
        }

        $this->newNamespace = $newNamespace;
        $identifier->name   = $lastNewNamePart;

        $this->moveFile($newNamespacePrefix, $fqn);

        return $identifier;
    }

    /**
     * Process a Name node
     *
     * @param   Name    $name                The node to refactor
     * @param   string  $prefix              The legacy Joomla 3 prefix, e.g. Example
     * @param   string  $newNamespacePrefix  The Joomla 4 common namespace prefix e.g. \Acme\Example
     * @param   bool    $isNewFile           Is this a file without a namespace already defined?
     *
     * @return  Name  The refactored Node. Original node if nothing was refactored.
     * @since   1.0.0
     */
    protected function processName(Name $name, string $prefix, string $newNamespace, bool $isNewFile = false): Name
    {
        // The class name
        $legacyClassName = $this->getName($name);

        $fqn = $this->legacyClassNameToNamespaced($legacyClassName, $prefix, $newNamespace, $isNewFile);

        if ($fqn === $legacyClassName) {
            return $name;
        }

        $name->name = $fqn;

        return $name;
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

        $legacyPrefixToNamespace = $this->findLegacyPrefixToNamespace($nodeName);

        if ($legacyPrefixToNamespace === null) {
            return null;
        }

        $prefix = $legacyPrefixToNamespace->getNamespacePrefix();

        if ($node instanceof Name) {
            return $this->processName($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
        }

        return $this->processIdentifier($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
    }

    /**
     * Find the configuration entry responsible for a legacy class name.
     *
     * @param   string  $className  The legacy class name, e.g. ExampleModelFoo
     *
     * @return  JoomlaLegacyPrefixToNamespace|null  NULL if the class is not a supported legacy MVC class, or is excluded.
     * @since   1.0.0
     */
    private function findLegacyPrefixToNamespace(string $className): ?JoomlaLegacyPrefixToNamespace
    {
        foreach ($this->legacyPrefixesToNamespaces as $legacyPrefixToNamespace) {
            $prefix    = $legacyPrefixToNamespace->getNamespacePrefix();
            $supported = [
                $prefix . 'Controller',
                $prefix . 'Model',
                $prefix . 'View',
                $prefix . 'Table',
            ];

            $matchesSupported = false;

            foreach ($supported as $supportedPrefix) {
                if (str_starts_with($className, $supportedPrefix)) {
                    $matchesSupported = true;
                    break;
                }
            }

            if (!$matchesSupported) {
                continue;
            }

            $excludedClasses = $legacyPrefixToNamespace->getExcludedClasses();

            if ($excludedClasses !== [] && \in_array($className, $excludedClasses, true)) {
                return null;
            }

            return $legacyPrefixToNamespace;
        }

        return null;
    }

    /**
     * Get the names of the class declarations in the statements which this rule would convert.
     *
     * @param   array  $stmts      The statements to search
     * @param   bool   $isNewFile  Is this a file without a namespace?
     *
     * @return  string[]
     * @since   1.0.0
     */
    private function getConvertibleClassNames(array $stmts, bool $isNewFile): array
    {
        $classNames = [];

        foreach ((new NodeFinder())->findInstanceOf($stmts, Class_::class) as $class) {
            if (!$class->name instanceof Identifier) {
                continue;
            }

            $className               = $class->name->toString();
            $legacyPrefixToNamespace = $this->findLegacyPrefixToNamespace($className);

            if ($legacyPrefixToNamespace === null) {
                continue;
            }

            $fqn = $this->legacyClassNameToNamespaced(
                $className,
                $legacyPrefixToNamespace->getNamespacePrefix(),
                $legacyPrefixToNamespace->getNewNamespace(),
                $isNewFile
            );

            if ($fqn !== $className) {
                $classNames[] = $className;
            }
        }

        return $classNames;
    }

    /**
     * Refactor a namespace node
     *
     * @param   Namespace_  $namespace  The node to possibly refactor
     *
     * @return  Namespace_|null  The refactored node; NULL if nothing is refactored
     * @since   1.0.0
     */
    protected function refactorNamespace(Namespace_ $namespace): ?Namespace_
    {
        $changedStmts = $this->refactorStmts($namespace->stmts);

        if ($changedStmts === null) {
            return null;
        }

        return $namespace;
    }

    /**
     * Refactor an array of statement nodes
     *
     * @param   array  $stmts      The array of nodes to possibly refactor
     * @param   bool   $isNewFile  Is this a file without a namespace?
     *
     * @return  array|null  The array of refactored statements. NULL if was nothing to refactor.
     * @since   1.0.0
     */
    protected function refactorStmts(array $stmts, bool $isNewFile = false): ?array
    {
        /**
         * The converted file is moved to the PSR-4 location of its class, so it can only hold one class. Leave files
         * declaring several convertible classes alone; the user has to split them first.
         */
        $classNames = $this->getConvertibleClassNames($stmts, $isNewFile);

        if (\count($classNames) > 1) {
            $this->warnMultipleClasses($classNames);

            return null;
        }

        $hasChanged = \false;

        $this->traverseNodesWithCallable($stmts, function (Node $node) use (&$hasChanged, $isNewFile): ?Node {
            // Process Name nodes (type hints, extends, new expressions, etc.)
            if ($node instanceof Name) {
                $changedNode = $this->processNameOrIdentifier($node, $isNewFile);

                if ($changedNode instanceof Node) {
                    $hasChanged = \true;

                    return $changedNode;
                }

                return null;
            }

            // Process class declaration names directly from the Class_ node
            if ($node instanceof Class_ && $node->name instanceof Identifier) {
                $changedIdentifier = $this->processNameOrIdentifier($node->name, $isNewFile);

                if ($changedIdentifier instanceof Identifier) {
                    $node->name = $changedIdentifier;
                    $hasChanged = \true;

                    return $node;
                }
            }

            return null;
        });

        if ($hasChanged) {
            return $stmts;
        }

        return null;
    }

    /**
     * Tell the user that a file was skipped because it declares more than one convertible class.
     *
     * @param   string[]  $classNames  The convertible classes declared in the file
     *
     * @return  void
     * @since   1.0.0
     */
    private function warnMultipleClasses(array $classNames): void
    {
        $filePath = str_replace('\\', '/', $this->getFile()->getFilePath());

        // A file is seen by every rule of this family, and twice when namespaced (FileNode and Namespace_). Warn once.
        if (isset(self::$warnedFiles[$filePath])) {
            return;
        }

        self::$warnedFiles[$filePath] = true;

        fwrite(\STDERR, \sprintf(
            "[jrector] skipped %s: it declares more than one legacy MVC class (%s). Move each class into its own file and run again.\n",
            $filePath,
            implode(', ', $classNames)
        ));
    }
}
