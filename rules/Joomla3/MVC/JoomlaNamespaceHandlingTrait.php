<?php

/**
 * Joomla 3 Component Upgrade Rectors
 *
 * @copyright  2026 Nicholas K. Dionysopoulos
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Rector\Joomla3\MVC;

/**
 * Common code for Joomla-specific Rector rules
 *
 * @since  1.0.0
 */
trait JoomlaNamespaceHandlingTrait
{
    /**
     * Try to guess the absolute filesystem path where the current side of the component is stored.
     *
     * @return  string|null  Null if we fail to divine this information.
     * @since   1.0.0
     */
    protected function divineExtensionRootFolder(): ?string
    {
        $path     = str_replace('\\', '/', $this->getFile()->getFilePath());
        $pathBits = explode('/', $path);

        while (!empty($pathBits)) {
            $lastPart = array_pop($pathBits);

            if ($lastPart === null) {
                return null;
            }

            $isComponent = substr($lastPart, 0, 4) === 'com_';

            if ($isComponent || \in_array($lastPart, JoomlaConstants::ACCEPTABLE_CONTAINMENT_FOLDERS)) {
                $pathBits[] = $lastPart;

                break;
            }
        }

        if (empty($pathBits)) {
            return null;
        }

        return implode('/', $pathBits);
    }

    /**
     * Figure out which application side (admin, side or api) this file corresponds to.
     *
     * @return  string  One of 'Administrator', 'Site', 'Api'
     * @since   1.0.0
     */
    protected function getApplicationSide(): string
    {
        /**
         * I need to find the parent folder of my file to see if it's one of admin, administrator, backend, site,
         * frontend, api and decide which namespace suffix to add.
         */
        // The full path to the current file, normalised as a UNIX path
        $fullPath = str_replace('\\', '/', $this->getFile()->getFilePath());
        // Explode the path to an array
        $pathBits = explode('/', $fullPath);
        // This is the filename
        array_pop($pathBits);
        // Remove the immediate folder we are in, I can infer it from the classname, duh
        $temp = array_pop($pathBits);
        // But, wait! What if it's the legacy display controller?! In this case I need to put that last folder back!
        if (\in_array($temp, JoomlaConstants::ACCEPTABLE_CONTAINMENT_FOLDERS) || substr($temp, 0, 4) === 'com_') {
            $pathBits[] = $temp;
        }
        $isTmpl = $temp === 'tmpl';
        // Get the parent folder
        $parentFolder = array_pop($pathBits);

        // If the parent folder starts with com_ I will get its grandparent instead
        if (substr($parentFolder, 0, 4) === 'com_') {
            $parentFolder = array_pop($pathBits);
            $parentFolder = array_pop($pathBits);
        }

        switch (strtolower(trim($parentFolder ?: ''))) {
            case 'admin':
            case 'administrator':
            case 'backend':
                return 'Administrator';

            case 'site':
            case 'frontend':
                return 'Site';

            case 'api':
                return 'Api';
        }

        // I have no idea where I am. Okay, let's start going back until I find something that makes sense.
        $pathBits = explode('/', $fullPath);

        while (!empty($pathBits)) {
            $lastFolder = array_pop($pathBits);

            if (!\in_array($lastFolder, JoomlaConstants::ACCEPTABLE_CONTAINMENT_FOLDERS)) {
                continue;
            }

            switch (strtolower(trim($lastFolder ?: ''))) {
                case 'admin':
                case 'administrator':
                case 'backend':
                    return 'Administrator';

                case 'site':
                case 'frontend':
                    return 'Site';

                case 'api':
                    return 'Api';
            }
        }

        return 'Site';
    }

    /**
     * Convert a legacy Joomla 3 class name to its Joomla 4 namespaced equivalent.
     *
     * @param   string  $legacyClassName  The legacy class name, e.g. ExampleControllerFoobar
     * @param   string  $componentPrefix  The common prefix of the legacy Joomla 3 classes, e.g. Example for
     *                                    com_example
     * @param   string  $newNamespace     The common namespace prefix for the Joomla 4 component
     * @param   bool    $isNewFile        Is this a file without a namespace already defined?
     *
     * @return  string  The FQN of the namespaced Joomla 4 class e.g.
     *                  \Acme\Example\Administrator\Controller\ExampleController
     * @since   1.0.0
     */
    protected function legacyClassNameToNamespaced(string $legacyClassName, string $componentPrefix, string $newNamespace, bool $isNewFile = false): string
    {
        $applicationSide = $this->getApplicationSide();

        // Controller, Model and Table are pretty straightforward
        $legacySuffixes = ['Controller', 'Model', 'Table', 'Helper'];

        /**
         * Special case: JHtml prefix
         *
         * HTML helper static classes become non-static HTML helper services, renamed and moved accordingly.
         */
        if (strtoupper(substr($legacyClassName, 0, 5)) === 'JHTML') {
            $fqn = trim($newNamespace, '\\')
                . '\\' . $applicationSide
                . '\\Service\\Html\\'
                . ucfirst(strtolower(substr($legacyClassName, 5)));

            return $fqn;
        }
        /**
         * Special case: JFormRule prefix
         *
         * Form rule classes are renamed and moved accordingly.
         */ elseif (strtoupper(substr($legacyClassName, 0, 9)) === 'JFORMRULE') {
            $fqn = trim($newNamespace, '\\')
                . '\\' . $applicationSide
                . '\\Rule\\'
                . ucfirst(strtolower(substr($legacyClassName, 9))) . 'Rule';

            return $fqn;
        }
        /**
         * Special case: JFormField prefix
         *
         * Form field type classes are renamed and moved accordingly.
         */ elseif (strtoupper(substr($legacyClassName, 0, 10)) === 'JFORMFIELD') {
            $bareName  = strtolower(substr($legacyClassName, 10));
            $bareName  = str_replace('_', '\\', $bareName);
            $bareParts = explode('\\', $bareName);
            $bareParts = array_map('ucfirst', $bareParts);
            $bareName  = implode('\\', $bareParts);
            $fqn       = trim($newNamespace, '\\')
                . '\\' . $applicationSide
                . '\\Field\\'
                . $bareName . 'Field';

            return $fqn;
        }

        foreach ($legacySuffixes as $legacySuffix) {
            $fullLegacyPrefix = $componentPrefix . $legacySuffix;

            if ($legacyClassName === $fullLegacyPrefix) {
                if (!\in_array($legacySuffix, ['Controller', 'Helper'])) {
                    return $legacyClassName;
                }

                // If the file already has a namespace go away. We have already refactored it.
                if (!$isNewFile) {
                    return $legacyClassName;
                }

                switch ($legacySuffix) {
                    case 'Controller':
                        $legacyClassName = $fullLegacyPrefix . 'Display';
                        break;

                    case 'Helper':
                        $legacyClassName = $fullLegacyPrefix . $componentPrefix;
                        break;
                }
            }
            /**
             * Special handling for regular Helper classes.
             *
             * Naming pattern for com_example: ExampleSomethingHelper
             */ elseif ($legacySuffix === 'Helper' && substr($legacyClassName, -6) === 'Helper') {
                // Rewrite ExampleSomethingHelper to ExampleHelperSomething for our code below to work.
                $plain           = substr($legacyClassName, \strlen($componentPrefix));
                $plain           = substr($plain, 0, -\strlen($legacySuffix));
                $legacyClassName = $componentPrefix . $legacySuffix . $plain;
            }

            if (strpos($legacyClassName, $fullLegacyPrefix) !== 0) {
                continue;
            }

            // Convert FooModelBar => BarModel
            $bareName = ucfirst(strtolower(substr($legacyClassName, \strlen($fullLegacyPrefix)))) . $legacySuffix;

            $fqn = trim($newNamespace, '\\')
                . '\\' . $applicationSide
                . '\\' . $legacySuffix
                . '\\' . $bareName;

            return $fqn;
        }

        /**
         * Special handling for View classes
         */
        $fullLegacyPrefix = $componentPrefix . 'View';

        if (strpos($legacyClassName, $fullLegacyPrefix) !== 0) {
            return $legacyClassName;
        }

        $viewName      = ucfirst(strtolower(substr($legacyClassName, \strlen($fullLegacyPrefix))));
        $leafClassName = $this->divineViewLeafClassName($viewName);

        // FooViewBar => Bar\HtmlView
        $bareName = $viewName . '\\' . $leafClassName;
        $fqn      = trim($newNamespace, '\\')
            . '\\' . $applicationSide
            . '\\View'
            . '\\' . $bareName;

        return $fqn;
    }

    /**
     * Work out the Joomla 4 leaf class name (HtmlView, JsonView, …) of a legacy Joomla 3 view class.
     *
     * Joomla 3 view class names do not encode the view format: ExampleViewBar is declared in
     * views/bar/view.html.php as well as in views/bar/view.json.php. The format is only known from the file
     * which declares the class.
     *
     * - If the current file is that declaring file (views/bar/view.<format>.php) its format is used.
     * - Otherwise, e.g. a controller referencing the view class, the declaring file is looked up in the
     *   views/bar folder of the current application side. If exactly one view.<format>.php file exists there,
     *   its format is used.
     * - In every other case (no declaring file found, or several formats incl. view.html.php) it defaults to
     *   HtmlView. The name of the current file is never used for a view class declared elsewhere.
     *
     * @param   string  $viewName  The view name, e.g. Bar for ExampleViewBar
     *
     * @return  string  The leaf class name, e.g. HtmlView
     * @since   1.0.0
     */
    protected function divineViewLeafClassName(string $viewName): string
    {
        $viewFilePattern = '/^view\.([a-z0-9_]+)\.php$/i';

        // The full path to the current file, normalised as a UNIX path
        $fullPath = str_replace('\\', '/', $this->getFile()->getFilePath());
        $pathBits = explode('/', $fullPath);
        $filename = array_pop($pathBits);
        $folder   = array_pop($pathBits) ?? '';

        // Is the current file the view.<format>.php file declaring this very view class?
        if (strtolower($folder) === strtolower($viewName) && preg_match($viewFilePattern, $filename, $matches)) {
            return ucfirst(strtolower($matches[1])) . 'View';
        }

        // Look for the declaring file(s) in the views folder of the current application side.
        $formats  = [];
        $sideRoot = $this->divineExtensionRootFolder();
        $viewsDir = $sideRoot === null ? null : $sideRoot . '/views';

        if ($viewsDir !== null && is_dir($viewsDir)) {
            foreach (scandir($viewsDir) ?: [] as $viewFolder) {
                if (strtolower($viewFolder) !== strtolower($viewName) || !is_dir($viewsDir . '/' . $viewFolder)) {
                    continue;
                }

                foreach (scandir($viewsDir . '/' . $viewFolder) ?: [] as $viewFile) {
                    if (preg_match($viewFilePattern, $viewFile, $matches)) {
                        $formats[] = strtolower($matches[1]);
                    }
                }
            }
        }

        if (\count($formats) === 1) {
            return ucfirst($formats[0]) . 'View';
        }

        // Default: the HTML view
        return 'HtmlView';
    }

    /**
     * Tries to find the component root folder (one level above the side root).
     *
     * For a file in /path/to/com_example/admin/controllers/foo.php the side root
     * is /path/to/com_example/admin and the project root is /path/to/com_example.
     * When the file already lives directly inside the component folder the side
     * root IS the project root.
     *
     * @return  string|null  Null if we cannot determine the project root.
     * @since   1.0.0
     */
    protected function divineProjectRootFolder(): ?string
    {
        $sideRoot = $this->divineExtensionRootFolder();

        if ($sideRoot === null) {
            return null;
        }

        $parts    = explode('/', $sideRoot);
        $lastPart = end($parts);

        // If the deepest segment is a containment folder (admin, site, …) go one level up.
        if (\in_array($lastPart, JoomlaConstants::ACCEPTABLE_CONTAINMENT_FOLDERS)) {
            array_pop($parts);

            return implode('/', $parts) ?: '/';
        }

        return $sideRoot;
    }

    /**
     * Records a pending file rename in the FileRenameCollectorService so that a
     * standalone rename.php script can be written to the project root at the end
     * of the Rector run.
     *
     * @param   string  $newNamespacePrefix  The common namespace prefix for the component.
     * @param   string  $fqn                 The FQN of the class whose file is being moved.
     *
     * @return  void
     * @since   1.0.0
     */
    protected function moveFile(string $newNamespacePrefix, string $fqn): void
    {
        $thisSideRoot = $this->divineExtensionRootFolder();

        if ($thisSideRoot === null) {
            return;
        }

        // Remove the common namespace prefix
        $newNamespacePrefix = trim($newNamespacePrefix, '\\');
        $fqn                = trim($fqn, '\\');

        if (strpos($fqn, $newNamespacePrefix) !== 0) {
            return;
        }

        /**
         * Convert e.g. \Acme\Example\Administrator\Controller\ExampleController to
         * /path/to/component/admin/src/Controller/ExampleController.php
         */
        $relativeName = trim(substr($fqn, \strlen($newNamespacePrefix)), '\\');
        $fqnParts     = explode('\\', $relativeName);
        array_shift($fqnParts);
        $newPath = $thisSideRoot . '/' . 'src' . '/' . implode('/', $fqnParts) . '.php';

        $currentPath = str_replace('\\', '/', $this->getFile()->getFilePath());

        if ($currentPath === $newPath) {
            return;
        }

        $projectRoot = $this->divineProjectRootFolder();

        if ($projectRoot === null) {
            return;
        }

        $this->fileRenameCollectorService->addRename($projectRoot, $currentPath, $newPath);
    }
}
