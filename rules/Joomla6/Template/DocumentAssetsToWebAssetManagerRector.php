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

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Finally_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\InlineHTML;
use PhpParser\NodeVisitor;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Moves direct CSS/JS registration from the document onto the WebAssetManager.
 *
 * The WebAssetManager is the intended way to manage assets with dependencies, versioning and
 * attributes. The old calls bypass the asset registry completely, so ordering and deduplication
 * cannot be controlled.
 *
 * Verified against Joomla 6.1.1:
 *
 *   - `libraries/src/Document/Document.php` marks `addScript()`, `addScriptDeclaration()`,
 *     `addStyleSheet()` and `addStyleDeclaration()` as `@deprecated 4.3 will be removed in 7.0`.
 *     `addScriptOptions()` carries no deprecation and is therefore left alone.
 *   - `libraries/src/WebAsset/WebAssetManager.php` resolves `registerAndUseStyle()`,
 *     `registerAndUseScript()`, `addInlineStyle()` and `addInlineScript()` through `__call()`,
 *     onto `registerAsset(string $type, $asset, string $uri = '', array $options = [], ...)`
 *     and `addInline(string $type, $content, ...)`. Hence the argument order
 *     `registerAndUseStyle($name, $uri)`.
 *
 * @since  1.0.0
 * @see    \Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\DocumentAssetsToWebAssetManagerRectorTest
 */
final class DocumentAssetsToWebAssetManagerRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * Configuration key for a prefix put in front of every derived asset name.
     */
    public const ASSET_NAME_PREFIX = 'asset_name_prefix';

    private const DOCUMENT_TYPE = 'Joomla\\CMS\\Document\\Document';

    private const WA_VARIABLE = 'wa';

    /**
     * Document method => WebAssetManager method, for the calls that take a URL.
     *
     * @var array<string, string>
     */
    private const REGISTER_METHODS = [
        'addStyleSheet' => 'registerAndUseStyle',
        'addScript'     => 'registerAndUseScript',
    ];

    /**
     * Document method => WebAssetManager method, for the calls that take inline content.
     *
     * @var array<string, string>
     */
    private const INLINE_METHODS = [
        'addStyleDeclaration'  => 'addInlineStyle',
        'addScriptDeclaration' => 'addInlineScript',
    ];

    /**
     * HTMLHelper key => WebAssetManager method.
     *
     * @var array<string, string>
     */
    private const HTML_HELPER_METHODS = [
        'stylesheet' => 'registerAndUseStyle',
        'script'     => 'registerAndUseScript',
    ];

    /**
     * Default `type` of Document::addScriptDeclaration() / addStyleDeclaration().
     *
     * @var array<string, string>
     */
    private const INLINE_DEFAULT_TYPES = [
        'addStyleDeclaration'  => 'text/css',
        'addScriptDeclaration' => 'text/javascript',
    ];

    private string $assetNamePrefix = '';

    /**
     * The class whose methods are processed, null at file scope.
     */
    private ?Class_ $currentClass = null;

    /**
     * The method that is processed, null at file scope.
     */
    private ?ClassMethod $currentMethod = null;

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $prefix = $configuration[self::ASSET_NAME_PREFIX] ?? '';

        if (\is_string($prefix)) {
            $this->assetNamePrefix = $prefix;
        }
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace direct document asset calls with the WebAssetManager',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
$doc = $this->getDocument();
$doc->addStyleSheet('media/templates/site/foo/css/template.css');
$doc->addScriptDeclaration('console.log("hi");');
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
$doc = $this->getDocument();
$wa = $doc->getWebAssetManager();
$wa->registerAndUseStyle('foo.template', 'media/templates/site/foo/css/template.css');
$wa->addInlineScript('console.log("hi");');
CODE_SAMPLE,
                    [self::ASSET_NAME_PREFIX => '']
                ),
            ]
        );
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Class_::class, FileNode::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Class_) {
            if ($node->isAnonymous()) {
                return null;
            }

            $hasChanged = false;

            $this->currentClass = $node;

            foreach ($node->getMethods() as $method) {
                $this->currentMethod = $method;

                if ($method->stmts !== null && $this->refactorScope($method->stmts, false, $this->getParameterNames($method))) {
                    $method->stmts = $this->pendingStmts;
                    $hasChanged    = true;
                }
            }

            $this->currentClass  = null;
            $this->currentMethod = null;

            return $hasChanged ? $node : null;
        }

        /** @var FileNode $node */
        $this->currentClass  = null;
        $this->currentMethod = null;

        if (!$this->refactorScope($node->stmts, true, [])) {
            return null;
        }

        $node->stmts = $this->pendingStmts;

        return $node;
    }

    // -------------------------------------------------------------------------

    /**
     * Holds the rewritten statement list of the scope that was processed last.
     *
     * @var Stmt[]
     */
    private array $pendingStmts = [];

    /**
     * Rewrites one scope — a method body or the top level of a file.
     *
     * @param Stmt[]   $stmts
     * @param string[] $definedVariables Variables that are defined on entering the scope
     */
    private function refactorScope(array $stmts, bool $isFileScope, array $definedVariables): bool
    {
        $documentVariables = $this->collectDocumentVariables($stmts);
        $waSource          = null;
        $hasChanged        = false;

        $callback = function (Node $node) use ($documentVariables, $isFileScope, &$waSource, &$hasChanged) {
            // Nested classes and functions have their own scope.
            if ($node instanceof Class_ || $node instanceof Node\FunctionLike) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            $replacement = $this->refactorCall($node, $documentVariables, $isFileScope, $waSource);

            if ($replacement === null) {
                return null;
            }

            $hasChanged = true;

            return $replacement;
        };

        $this->traverseNodesWithCallable($stmts, $callback);

        if (!$hasChanged) {
            return false;
        }

        // The manager is fetched once per scope, right before the first statement using it.
        if ($waSource !== null) {
            $this->insertWaAssignment($stmts, $waSource, $definedVariables);
        }

        $this->pendingStmts = $stmts;

        return true;
    }

    /**
     * Rewrites a single call, remembering how the WebAssetManager has to be obtained.
     */
    private function refactorCall(Node $node, array $documentVariables, bool $isFileScope, ?Expr &$waSource): ?Expr
    {
        if ($node instanceof MethodCall) {
            return $this->refactorDocumentCall($node, $documentVariables, $isFileScope, $waSource);
        }

        if ($node instanceof StaticCall) {
            return $this->refactorHtmlHelperCall($node, $documentVariables, $isFileScope, $waSource);
        }

        return null;
    }

    /**
     * @param string[] $documentVariables
     */
    private function refactorDocumentCall(MethodCall $call, array $documentVariables, bool $isFileScope, ?Expr &$waSource): ?Expr
    {
        if (!$call->name instanceof Node\Identifier) {
            return null;
        }

        $methodName = $call->name->toString();

        $isRegister = isset(self::REGISTER_METHODS[$methodName]);
        $isInline   = isset(self::INLINE_METHODS[$methodName]);

        // addScriptOptions() is not deprecated and stays as it is.
        if (!$isRegister && !$isInline) {
            return null;
        }

        if (!$this->isDocumentReceiver($call->var, $documentVariables, $isFileScope)) {
            return null;
        }

        $args = $this->getPlainArgs($call);

        if ($args === null || $args === []) {
            return null;
        }

        $firstArg = $args[0];

        if ($isInline) {
            // addScriptDeclaration($content, $type): the type becomes the `type` attribute.
            if (\count($args) > 2) {
                return null;
            }

            $newArgs = [$firstArg];

            if (isset($args[1]) && !$this->isStringValue($args[1]->value, self::INLINE_DEFAULT_TYPES[$methodName])) {
                $newArgs[] = new Arg(new Array_());
                $newArgs[] = new Arg(new Array_([new ArrayItem($args[1]->value, new String_('type'))]));
            }

            $waSource ??= $this->buildWaSource($call->var, $isFileScope);

            return new MethodCall(
                new Variable(self::WA_VARIABLE),
                self::INLINE_METHODS[$methodName],
                $newArgs
            );
        }

        // A generated name from a dynamic path is not reliable.
        if (!$firstArg->value instanceof String_) {
            return null;
        }

        // addScript($url, $options, $attribs) maps onto registerAndUseScript($name, $url, $options, $attribs).
        // Both arrays have the same meaning there; anything that is not an array (e.g. the
        // Joomla 3 signature addScript($url, $type, $defer, $async)) is left alone.
        if (\count($args) > 3) {
            return null;
        }

        foreach (\array_slice($args, 1) as $arg) {
            if (!$arg->value instanceof Array_ && !$this->getType($arg->value)->isArray()->yes()) {
                return null;
            }
        }

        $waSource ??= $this->buildWaSource($call->var, $isFileScope);

        return new MethodCall(
            new Variable(self::WA_VARIABLE),
            self::REGISTER_METHODS[$methodName],
            [
                new Arg(new String_($this->deriveAssetName($firstArg->value->value))),
                ...$args,
            ]
        );
    }

    /**
     * Positional arguments of a call, or null when it uses named or unpacked arguments.
     *
     * @return Arg[]|null
     */
    private function getPlainArgs(MethodCall $call): ?array
    {
        $args = [];

        foreach ($call->args as $arg) {
            if (!$arg instanceof Arg || $arg->name !== null || $arg->unpack) {
                return null;
            }

            $args[] = $arg;
        }

        return $args;
    }

    private function isStringValue(Expr $expr, string $value): bool
    {
        return $expr instanceof String_ && strtolower($expr->value) === $value;
    }

    /**
     * @param string[] $documentVariables
     */
    private function refactorHtmlHelperCall(StaticCall $call, array $documentVariables, bool $isFileScope, ?Expr &$waSource): ?Expr
    {
        if (!$call->class instanceof Node\Name || $call->class->getLast() !== 'HTMLHelper') {
            return null;
        }

        if (!$this->isName($call->name, '_')) {
            return null;
        }

        $typeArg = $call->args[0] ?? null;

        if (!$typeArg instanceof Arg || !$typeArg->value instanceof String_) {
            return null;
        }

        $key = strtolower($typeArg->value->value);

        // behavior.* and bootstrap.* need useScript() with the correct core asset names and a
        // mapping table of their own — deliberately out of scope.
        if (!isset(self::HTML_HELPER_METHODS[$key])) {
            return null;
        }

        // Only the plain two-argument form is converted. Unlike the Document options, the
        // HTMLHelper options (`relative`, `pathOnly`, `detectBrowser`, ...) control path
        // resolution and have no WebAssetManager counterpart, so passing them through would be
        // a guess.
        if (\count($call->args) !== 2) {
            return null;
        }

        $fileArg = $call->args[1];

        if (!$fileArg instanceof Arg || $fileArg->name !== null || $fileArg->unpack || !$fileArg->value instanceof String_) {
            return null;
        }

        $waSource ??= $this->buildWaSourceWithoutReceiver($documentVariables, $isFileScope);

        return new MethodCall(
            new Variable(self::WA_VARIABLE),
            self::HTML_HELPER_METHODS[$key],
            [
                new Arg(new String_($this->deriveAssetName($fileArg->value->value))),
                $fileArg,
            ]
        );
    }

    // -------------------------------------------------------------------------
    // Asset names
    // -------------------------------------------------------------------------

    /**
     * Derives the asset name from the file path.
     *
     * `media/templates/site/foo/css/template.css` becomes `foo.template`, and anything that does
     * not match a known layout falls back to the file name without extension. Everything is
     * lower cased and reduced to `[a-z0-9._-]`.
     */
    private function deriveAssetName(string $path): string
    {
        $normalised = str_replace('\\', '/', $path);

        // Drop a query string or fragment before looking at the file name.
        $normalised = (string) preg_split('/[?#]/', $normalised)[0];

        $fileName = $this->sanitise(pathinfo($normalised, \PATHINFO_FILENAME));

        $extensionName = null;

        if (preg_match('#(?:^|/)media/templates/[^/]+/([^/]+)/#', $normalised, $matches) === 1) {
            $extensionName = $matches[1];
        } elseif (preg_match('#(?:^|/)templates/([^/]+)/#', $normalised, $matches) === 1) {
            $extensionName = $matches[1];
        } elseif (preg_match('#(?:^|/)media/([^/]+)/#', $normalised, $matches) === 1) {
            $extensionName = $matches[1];
        }

        $name = $extensionName === null
            ? $fileName
            : $this->sanitise($extensionName) . '.' . $fileName;

        return $this->assetNamePrefix . $name;
    }

    private function sanitise(string $value): string
    {
        $value = strtolower($value);

        return (string) preg_replace('/[^a-z0-9._-]+/', '-', $value);
    }

    // -------------------------------------------------------------------------
    // Scope analysis
    // -------------------------------------------------------------------------

    /**
     * Collects variables that hold a document, e.g. `$doc = $this->getDocument();`.
     *
     * @param Stmt[] $stmts
     *
     * @return string[]
     */
    private function collectDocumentVariables(array $stmts): array
    {
        $variableNames = [];

        $this->traverseNodesWithCallable($stmts, function (Node $node) use (&$variableNames): ?Node {
            if (!$node instanceof Assign || !$node->var instanceof Variable || !\is_string($node->var->name)) {
                return null;
            }

            $expr = $node->expr;

            $isGetDocument = ($expr instanceof MethodCall || $expr instanceof StaticCall)
                && $expr->name instanceof Node\Identifier
                && $expr->name->toString() === 'getDocument';

            if ($isGetDocument) {
                $variableNames[] = $node->var->name;
            }

            return null;
        });

        return $variableNames;
    }

    /**
     * @param string[] $documentVariables
     */
    private function isDocumentReceiver(Expr $receiver, array $documentVariables, bool $isFileScope): bool
    {
        if ($receiver instanceof Variable && \is_string($receiver->name)) {
            // In a template file `$this` is the document itself.
            if ($receiver->name === 'this') {
                return $isFileScope || $this->resolvesToDocument($receiver);
            }

            if (\in_array($receiver->name, $documentVariables, true)) {
                return true;
            }
        }

        return $this->resolvesToDocument($receiver);
    }

    private function resolvesToDocument(Expr $expr): bool
    {
        $classNames = $this->getType($expr)->getObjectClassNames();

        if ($classNames === []) {
            return false;
        }

        $documentType = new ObjectType(self::DOCUMENT_TYPE);

        foreach ($classNames as $className) {
            if ($documentType->isSuperTypeOf(new ObjectType($className))->yes()) {
                return true;
            }
        }

        return false;
    }

    private function buildWaSource(Expr $receiver, bool $isFileScope): Expr
    {
        // A template file: $this is the document, so it offers getWebAssetManager() directly.
        if ($isFileScope && $receiver instanceof Variable && $receiver->name === 'this') {
            return new MethodCall(new Variable('this'), 'getWebAssetManager');
        }

        return new MethodCall($receiver, 'getWebAssetManager');
    }

    /**
     * Source of the manager when the call itself has no document receiver (HTMLHelper::_()).
     *
     * @param string[] $documentVariables
     */
    private function buildWaSourceWithoutReceiver(array $documentVariables, bool $isFileScope): Expr
    {
        if ($documentVariables !== []) {
            return new MethodCall(new Variable($documentVariables[0]), 'getWebAssetManager');
        }

        // In a template's index.php (or error.php, component.php, ...) $this is the document.
        if ($isFileScope && $this->isTemplateFile()) {
            return new MethodCall(new Variable('this'), 'getWebAssetManager');
        }

        if ($this->currentMethod instanceof ClassMethod && !$this->currentMethod->isStatic() && $this->classHasGetDocument()) {
            return new MethodCall(
                new MethodCall(new Variable('this'), 'getDocument'),
                'getWebAssetManager'
            );
        }

        return $this->buildApplicationWaSource();
    }

    /**
     * `\Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager()` works everywhere.
     */
    private function buildApplicationWaSource(): Expr
    {
        return new MethodCall(
            new MethodCall(
                new StaticCall(new FullyQualified('Joomla\\CMS\\Factory'), 'getApplication'),
                'getDocument'
            ),
            'getWebAssetManager'
        );
    }

    private function isTemplateFile(): bool
    {
        $path = str_replace('\\', '/', $this->getFile()->getFilePath());

        if (preg_match('#(?:^|/)templates/[^/]+/(?:index|component|error|offline)\.php$#i', $path) === 1) {
            return true;
        }

        // A template's index.php renders the document through <jdoc:include ... />.
        $isTemplate = false;

        $this->traverseNodesWithCallable($this->getFile()->getNewStmts(), static function (Node $node) use (&$isTemplate): ?Node {
            if ($node instanceof InlineHTML && stripos($node->value, '<jdoc:include') !== false) {
                $isTemplate = true;
            }

            return null;
        });

        return $isTemplate;
    }

    private function classHasGetDocument(): bool
    {
        if (!$this->currentClass instanceof Class_) {
            return false;
        }

        if ($this->currentClass->getMethod('getDocument') !== null) {
            return true;
        }

        $className = $this->getName($this->currentClass);

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        return $this->reflectionProvider->getClass($className)->hasMethod('getDocument');
    }

    /**
     * @return string[]
     */
    private function getParameterNames(ClassMethod $method): array
    {
        $names = [];

        foreach ($method->params as $param) {
            if ($param->var instanceof Variable && \is_string($param->var->name)) {
                $names[] = $param->var->name;
            }
        }

        return $names;
    }

    // -------------------------------------------------------------------------
    // Inserting $wa
    // -------------------------------------------------------------------------

    /**
     * Inserts `$wa = <source>;` into the innermost statement list that contains every use of
     * `$wa`, right before the first statement using it. An assignment of `$wa` that precedes
     * every use is reused. When the variables of the source are not defined at that point, the
     * application document is used instead.
     *
     * @param Stmt[]   $stmts
     * @param string[] $definedVariables
     */
    private function insertWaAssignment(array &$stmts, Expr $waSource, array $definedVariables): void
    {
        if (\in_array(self::WA_VARIABLE, $definedVariables, true)) {
            return;
        }

        $usingIndexes = [];

        foreach ($stmts as $index => $stmt) {
            if ($this->usesWa($stmt)) {
                $usingIndexes[] = $index;
            }
        }

        if ($usingIndexes === []) {
            return;
        }

        $first = $usingIndexes[0];

        if ($this->isWaAssignment($stmts[$first])) {
            return;
        }

        $definedVariables = [...$definedVariables, ...$this->collectAssignedVariables(\array_slice($stmts, 0, $first))];

        // All uses sit in one nested statement list, e.g. the body of an if: go there.
        if (\count($usingIndexes) === 1) {
            $owner = $this->findSingleUsingStmtsOwner($stmts[$first]);

            if ($owner !== null && \is_array($owner->stmts)) {
                $this->insertWaAssignment(
                    $owner->stmts,
                    $waSource,
                    [...$definedVariables, ...$this->collectOwnerVariables($owner)]
                );

                return;
            }
        }

        if (array_diff($this->collectUsedVariables($waSource), $definedVariables) !== []) {
            $waSource = $this->buildApplicationWaSource();
        }

        array_splice($stmts, $first, 0, [new Expression(new Assign(new Variable(self::WA_VARIABLE), $waSource))]);
    }

    /**
     * The node owning the only nested statement list of $stmt that uses `$wa`, or null when
     * `$wa` is used directly by $stmt or in more than one nested list.
     */
    private function findSingleUsingStmtsOwner(Stmt $stmt): ?Node
    {
        $owners = [];
        $direct = false;

        $this->collectUsingStmtsOwners($stmt, $owners, $direct);

        if ($direct || \count($owners) !== 1) {
            return null;
        }

        return $owners[0];
    }

    /**
     * @param Node[] $owners
     */
    private function collectUsingStmtsOwners(Node $node, array &$owners, bool &$direct): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            $value = $node->{$name};

            if ($name === 'stmts' && \is_array($value)) {
                if ($this->usesWa($value)) {
                    $owners[] = $node;
                }

                continue;
            }

            foreach (\is_array($value) ? $value : [$value] as $child) {
                if (!$child instanceof Node) {
                    continue;
                }

                if (
                    $child instanceof ElseIf_ || $child instanceof Else_ || $child instanceof Catch_
                    || $child instanceof Finally_ || $child instanceof Case_
                ) {
                    $this->collectUsingStmtsOwners($child, $owners, $direct);
                } elseif ($this->usesWa($child)) {
                    $direct = true;
                }
            }
        }
    }

    /**
     * Variables a statement list owner defines for its body: foreach variables, a caught
     * exception, assignments in a condition.
     *
     * @return string[]
     */
    private function collectOwnerVariables(Node $owner): array
    {
        $names = [];

        if ($owner instanceof Foreach_) {
            $names = [...$this->collectUsedVariables($owner->valueVar)];

            if ($owner->keyVar instanceof Expr) {
                $names = [...$names, ...$this->collectUsedVariables($owner->keyVar)];
            }
        }

        if ($owner instanceof Catch_ && $owner->var instanceof Variable && \is_string($owner->var->name)) {
            $names[] = $owner->var->name;
        }

        foreach ($owner->getSubNodeNames() as $name) {
            if ($owner->{$name} instanceof Expr) {
                $names = [...$names, ...$this->collectAssignedVariables([$owner->{$name}])];
            }
        }

        return $names;
    }

    /**
     * Variables assigned by the given expression statements (only unconditional assignments).
     *
     * @param array<Stmt|Expr> $nodes
     *
     * @return string[]
     */
    private function collectAssignedVariables(array $nodes): array
    {
        $names = [];

        foreach ($nodes as $node) {
            if ($node instanceof Stmt && !$node instanceof Expression) {
                continue;
            }

            $this->traverseNodesWithCallable($node, static function (Node $inner) use (&$names) {
                if ($inner instanceof Class_ || $inner instanceof Node\FunctionLike) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                if (
                    ($inner instanceof Assign || $inner instanceof AssignRef)
                    && $inner->var instanceof Variable
                    && \is_string($inner->var->name)
                ) {
                    $names[] = $inner->var->name;
                }

                return null;
            });
        }

        return $names;
    }

    /**
     * Variables (other than $this) an expression reads.
     *
     * @return string[]
     */
    private function collectUsedVariables(Expr $expr): array
    {
        $names = [];

        $this->traverseNodesWithCallable($expr, static function (Node $node) use (&$names): ?Node {
            if ($node instanceof Variable && \is_string($node->name) && $node->name !== 'this') {
                $names[] = $node->name;
            }

            return null;
        });

        return $names;
    }

    private function isWaAssignment(Stmt $stmt): bool
    {
        return $stmt instanceof Expression
            && $stmt->expr instanceof Assign
            && $stmt->expr->var instanceof Variable
            && $stmt->expr->var->name === self::WA_VARIABLE;
    }

    /**
     * @param Node|Node[] $nodes
     */
    private function usesWa(Node|array $nodes): bool
    {
        $usesWa = false;

        $this->traverseNodesWithCallable($nodes, static function (Node $node) use (&$usesWa) {
            // Nested classes and functions have their own scope.
            if ($node instanceof Class_ || $node instanceof Node\FunctionLike) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }

            if ($node instanceof Variable && $node->name === self::WA_VARIABLE) {
                $usesWa = true;
            }

            return null;
        });

        return $usesWa;
    }
}
