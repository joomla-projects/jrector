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
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;

/**
 * Shared code for the rules namespacing a component's legacy JFormField / JFormRule classes.
 *
 * Only the component's own classes may be namespaced into the component. Core Joomla classes (JFormFieldList,
 * JFormRuleEmail, …) are mapped to their Joomla 4 counterparts by the class rename set of joomla-projects/typehints,
 * and classes of other extensions (e.g. JFormFieldModal_Article) are left alone.
 *
 * @since  1.0.0
 */
trait LegacyFormClassTrait
{
    /**
     * Lower case legacy form field / rule class names declared by a component, keyed by the component root folder.
     *
     * @since 1.0.0
     * @var   array<string, array<string, true>>
     */
    private array $componentFormClasses = [];

    /**
     * Process a Name or Identifier node of a legacy JFormField / JFormRule class.
     *
     * @param   Name|Identifier  $node          The node to possibly refactor
     * @param   bool             $isNewFile     Is this a file without a namespace already defined?
     * @param   string           $legacyPrefix  JFormField or JFormRule
     * @param   string           $folder        The folder name the class files live in: fields or rules
     *
     * @return  Identifier|Name|null  The refactored node; NULL if no refactoring was necessary / possible.
     * @since   1.0.0
     */
    protected function processLegacyFormClass($node, bool $isNewFile, string $legacyPrefix, string $folder): ?Node
    {
        // no name → skip
        if ($node->toString() === '') {
            return null;
        }

        $nodeName = $this->getName($node);

        if ($nodeName === null || !str_starts_with($nodeName, $legacyPrefix)) {
            return null;
        }

        $legacyPrefixToNamespace = $this->resolveLegacyFormClassMapping();

        if ($legacyPrefixToNamespace === null) {
            return null;
        }

        if (!$this->isComponentFormClass($node, $nodeName, $legacyPrefix, $folder)) {
            /**
             * Not ours. The file is about to be put into a namespace, so an unqualified reference must become fully
             * qualified to keep pointing at the same (global) class.
             */
            $originalName = $node->getAttribute('originalName');

            if ($isNewFile && $node instanceof Name && !($originalName instanceof Name ? $originalName : $node) instanceof FullyQualified) {
                return new FullyQualified($nodeName);
            }

            return null;
        }

        $prefix          = substr($nodeName, 0, 5);
        $excludedClasses = $legacyPrefixToNamespace->getExcludedClasses();

        if ($excludedClasses !== [] && \in_array($nodeName, $excludedClasses, true)) {
            return null;
        }

        if ($node instanceof Name) {
            return $this->processName($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
        }

        return $this->processIdentifier($node, $prefix, $legacyPrefixToNamespace->getNewNamespace(), $isNewFile);
    }

    /**
     * Picks the configured namespace mapping belonging to the component of the current file.
     *
     * With a single mapping that one is used. With several, the mapping whose legacy prefix or last namespace segment
     * matches the component folder name (com_example → Example) is used; NULL if there is no unambiguous match.
     *
     * @return  JoomlaLegacyPrefixToNamespace|null
     * @since   1.0.0
     */
    private function resolveLegacyFormClassMapping(): ?JoomlaLegacyPrefixToNamespace
    {
        if (\count($this->legacyPrefixesToNamespaces) === 1) {
            return $this->legacyPrefixesToNamespaces[array_key_first($this->legacyPrefixesToNamespaces)];
        }

        $projectRoot = $this->divineProjectRootFolder();

        if ($projectRoot === null) {
            return null;
        }

        $bareName = preg_replace('/^com_/i', '', basename($projectRoot)) ?? basename($projectRoot);
        $matches  = [];

        foreach ($this->legacyPrefixesToNamespaces as $map) {
            $namespaceParts = explode('\\', trim($map->getNewNamespace(), '\\'));
            $lastSegment    = end($namespaceParts);

            if (
                strcasecmp($map->getNamespacePrefix(), $bareName) === 0
                || (\is_string($lastSegment) && strcasecmp($lastSegment, $bareName) === 0)
            ) {
                $matches[$map->getNewNamespace()] = $map;
            }
        }

        return \count($matches) === 1 ? reset($matches) : null;
    }

    /**
     * Is this legacy form field / rule class one of the component's own classes?
     *
     * Core Joomla classes never are. The class declared in the file being processed always is. Any other class is
     * the component's own if the component declares it, or has a file at the place Joomla 3 loads it from
     * (fields/modal/article.php for JFormFieldModal_Article). The latter still holds once the declaring file has been
     * refactored, since files are only moved by the rename script after the Rector run.
     *
     * @since   1.0.0
     */
    private function isComponentFormClass(Node $node, string $nodeName, string $legacyPrefix, string $folder): bool
    {
        $lowerName = strtolower($nodeName);

        if (\in_array($lowerName, array_map('strtolower', self::getCoreLegacyFormClasses()), true)) {
            return false;
        }

        // Only a class declaration reaches us as an Identifier.
        if ($node instanceof Identifier) {
            return true;
        }

        if (\in_array($lowerName, $this->findDeclaredFormClasses($this->getFile()->getFileContent()), true)) {
            return true;
        }

        return isset($this->getComponentFormClasses($legacyPrefix, $folder)[$lowerName]);
    }

    /**
     * Get the lower case legacy form field / rule class names the current component declares.
     *
     * @return  array<string, true>
     * @since   1.0.0
     */
    private function getComponentFormClasses(string $legacyPrefix, string $folder): array
    {
        $filePath = str_replace('\\', '/', $this->getFile()->getFilePath());
        $root     = $this->divineProjectRootFolder();

        if ($root === null) {
            $modelsPos = strpos($filePath, '/models/');
            $root      = $modelsPos === false ? \dirname($filePath) : substr($filePath, 0, $modelsPos);
        }

        $cacheKey = $root . '|' . $legacyPrefix;

        if (isset($this->componentFormClasses[$cacheKey])) {
            return $this->componentFormClasses[$cacheKey];
        }

        $classes = [];

        if (is_dir($root)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveCallbackFilterIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                    static fn (\SplFileInfo $file): bool => $file->isDir()
                        ? !\in_array($file->getFilename(), ['vendor', 'node_modules', '.git'], true)
                        : strtolower($file->getExtension()) === 'php'
                )
            );

            /** @var \SplFileInfo $file */
            foreach ($iterator as $file) {
                $path = str_replace('\\', '/', $file->getPathname());

                // The class Joomla 3 would load from this file, e.g. fields/modal/article.php → JFormFieldModal_Article
                $folderPos = strrpos($path, '/' . $folder . '/');

                if ($folderPos !== false) {
                    $relative = substr($path, $folderPos + \strlen($folder) + 2, -4);

                    $classes[strtolower($legacyPrefix . str_replace('/', '_', $relative))] = true;
                }

                $contents = @file_get_contents($path);

                foreach ($this->findDeclaredFormClasses($contents === false ? '' : $contents) as $declaredClass) {
                    $classes[$declaredClass] = true;
                }
            }
        }

        return $this->componentFormClasses[$cacheKey] = $classes;
    }

    /**
     * Get the lower case names of the legacy form field / rule classes declared in a piece of PHP code.
     *
     * @return  string[]
     * @since   1.0.0
     */
    private function findDeclaredFormClasses(string $contents): array
    {
        if (!preg_match_all('/\bclass\s+(JForm(?:Field|Rule)\w+)/i', $contents, $matches)) {
            return [];
        }

        return array_map('strtolower', $matches[1]);
    }

    /**
     * The legacy Joomla 3 core form field and rule classes, see joomla-projects/typehints.
     *
     * @return  string[]
     * @since   1.0.0
     */
    private static function getCoreLegacyFormClasses(): array
    {
        return [
            'JFormField', 'JFormFieldAccessLevel', 'JFormFieldAliastag', 'JFormFieldAuthor', 'JFormFieldCacheHandler',
            'JFormFieldCalendar', 'JFormFieldCaptcha', 'JFormFieldCategory', 'JFormFieldCheckbox',
            'JFormFieldCheckboxes', 'JFormFieldChromeStyle', 'JFormFieldColor', 'JFormFieldCombo',
            'JFormFieldComponentlayout', 'JFormFieldComponents', 'JFormFieldContenthistory',
            'JFormFieldContentlanguage', 'JFormFieldContenttype', 'JFormFieldDatabaseConnection', 'JFormFieldEditor',
            'JFormFieldEMail', 'JFormFieldFile', 'JFormFieldFileList', 'JFormFieldFolderList',
            'JFormFieldFrontend_Language', 'JFormFieldGroupedList', 'JFormFieldHeadertag', 'JFormFieldHelpsite',
            'JFormFieldHidden', 'JFormFieldImageList', 'JFormFieldInteger', 'JFormFieldLanguage',
            'JFormFieldLastvisitDateRange', 'JFormFieldLimitbox', 'JFormFieldList', 'JFormFieldMedia', 'JFormFieldMenu',
            'JFormFieldMenuitem', 'JFormFieldMeter', 'JFormFieldModulelayout', 'JFormFieldModuleOrder',
            'JFormFieldModulePosition', 'JFormFieldModuletag', 'JFormFieldNote', 'JFormFieldNumber',
            'JFormFieldOrdering', 'JFormFieldPassword', 'JFormFieldPlugins', 'JFormFieldPlugin_Status',
            'JFormFieldPredefinedList', 'JFormFieldRadio', 'JFormFieldRange', 'JFormFieldRedirect_Status',
            'JFormFieldRegistrationDateRange', 'JFormFieldRules', 'JFormFieldSessionHandler', 'JFormFieldSpacer',
            'JFormFieldSQL', 'JFormFieldStatus', 'JFormFieldSubform', 'JFormFieldTag', 'JFormFieldTel',
            'JFormFieldTemplatestyle', 'JFormFieldText', 'JFormFieldTextarea', 'JFormFieldTimezone', 'JFormFieldUrl',
            'JFormFieldUser', 'JFormFieldUserActive', 'JFormFieldUserGroupList', 'JFormFieldUserState',
            'JFormRule', 'JFormRuleBoolean', 'JFormRuleCalendar', 'JFormRuleCaptcha', 'JFormRuleColor',
            'JFormRuleEmail', 'JFormRuleEquals', 'JFormRuleNotequals', 'JFormRuleNumber', 'JFormRuleOptions',
            'JFormRulePassword', 'JFormRuleRules', 'JFormRuleTel', 'JFormRuleUrl', 'JFormRuleUsername',
        ];
    }
}
