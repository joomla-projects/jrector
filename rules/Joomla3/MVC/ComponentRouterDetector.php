<?php

/**
 * Joomla 3 Component Upgrade Rectors
 *
 * @copyright  2026 Open Source Matters, Inc.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Joomla3\MVC;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\ParserFactory;

/**
 * Tells whether a component has a class based site router.
 *
 * Shared by ComponentRouterNamespaceRector, which only converts a router.php that declares a
 * class, and ComponentServiceProviderRector, which may only wire up the RouterFactory when such
 * a router ends up in `<Namespace>\Site\Service\Router` — Joomla's RouterFactory throws
 * "No router available for this application." otherwise.
 *
 * @since  1.0.0
 */
final class ComponentRouterDetector
{
    /**
     * Folder names that hold the site side of a component.
     *
     * @var string[]
     */
    public const SITE_FOLDERS = ['site', 'frontend', 'components'];

    /**
     * Returns the router class of a legacy router.php, or null when the file is namespaced
     * already or only holds the legacy routing functions.
     *
     * @param   Node[]  $stmts  Top level statements of the router file.
     *
     * @return  Class_|null
     * @since   1.0.0
     */
    public static function findRouterClass(array $stmts): ?Class_
    {
        foreach ($stmts as $stmt) {
            if ($stmt instanceof Namespace_) {
                return null;
            }

            if ($stmt instanceof Class_ && $stmt->name instanceof Identifier) {
                return $stmt;
            }
        }

        return null;
    }

    /**
     * Whether the component in $projectRoot has, or will have after the Rector run, a class
     * based router at site/src/Service/Router.php.
     *
     * @param   string  $projectRoot  Component root folder, e.g. /path/to/com_example.
     *
     * @return  bool
     * @since   1.0.0
     */
    public static function hasClassRouter(string $projectRoot): bool
    {
        $projectRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $siteRoots   = [];

        foreach (self::SITE_FOLDERS as $folder) {
            $siteRoots[] = $projectRoot . '/' . $folder;
        }

        // A component laid out as administrator/components/com_example has its site side in
        // components/com_example of the same installation.
        if (preg_match('#^(.*)/administrator/components/(com_[^/]+)$#i', $projectRoot, $matches) === 1) {
            $siteRoots[] = $matches[1] . '/components/' . $matches[2];
        }

        foreach ($siteRoots as $siteRoot) {
            // Converted already.
            if (is_file($siteRoot . '/src/Service/Router.php')) {
                return true;
            }

            if (is_file($siteRoot . '/router.php') && self::fileHasRouterClass($siteRoot . '/router.php')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a legacy router.php declares a router class ComponentRouterNamespaceRector converts.
     */
    private static function fileHasRouterClass(string $filePath): bool
    {
        $code = file_get_contents($filePath);

        if ($code === false) {
            return false;
        }

        try {
            $stmts = (new ParserFactory())->createForHostVersion()->parse($code);
        } catch (Error) {
            return false;
        }

        return $stmts !== null && self::findRouterClass($stmts) instanceof Class_;
    }
}
