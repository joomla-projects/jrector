<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Set
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Set;

use Composer\InstalledVersions;

/**
 * Locates the Rector sets shipped by the joomla-projects/typehints package.
 *
 * @since  1.0.0
 */
final class TypehintsSet
{
    private const PACKAGE = 'joomla-projects/typehints';

    /**
     * Returns the absolute path of a set file of joomla-projects/typehints, e.g. `joomla_4_0`.
     *
     * The package is looked up through Composer first. Without Composer's runtime API the path is
     * derived from the location of jrector: next to it when jrector is installed as a dependency
     * (vendor/joomla-projects/jrector), or in jrector's own vendor folder in a development checkout.
     *
     * @throws \RuntimeException When the package or the set file cannot be found.
     */
    public static function path(string $set): string
    {
        $file = '/rector/' . $set . '.php';

        foreach (self::candidateRoots() as $root) {
            if (is_file($root . $file)) {
                return $root . $file;
            }
        }

        throw new \RuntimeException(\sprintf(
            'Could not find the Rector set "%s" of the "%s" package. It is a dependency of joomla-projects/jrector,'
            . ' run "composer install" (or "composer require --dev %s") in your project.',
            $set,
            self::PACKAGE,
            self::PACKAGE
        ));
    }

    /**
     * @return list<string>
     */
    private static function candidateRoots(): array
    {
        $roots = [];

        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled(self::PACKAGE)) {
            $installPath = InstalledVersions::getInstallPath(self::PACKAGE);

            if ($installPath !== null) {
                $roots[] = $installPath;
            }
        }

        $jrectorRoot = \dirname(__DIR__, 2);

        // Development checkout of jrector: its own vendor folder.
        $roots[] = $jrectorRoot . '/vendor/' . self::PACKAGE;

        // jrector installed as a dependency: vendor/joomla-projects/jrector, typehints is its sibling.
        // Only accept the sibling inside a vendor/joomla-projects folder, so that a checkout which
        // merely happens to sit next to an unrelated "typehints" folder does not pick that up.
        if (basename(\dirname($jrectorRoot)) === 'joomla-projects') {
            $roots[] = \dirname($jrectorRoot) . '/typehints';
        }

        return $roots;
    }
}
