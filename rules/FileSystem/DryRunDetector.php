<?php

/**
 * @package     Joomla.Rector
 * @subpackage  FileSystem
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\FileSystem;

/**
 * Tells the services that write files on shutdown whether Rector runs in preview mode.
 *
 * Shared by AddedFileCollectorService, FileRenameCollectorService and
 * RenamedClassHandlerService, so a --dry-run never touches the disk.
 *
 * @since  1.0.0
 */
final class DryRunDetector
{
    /**
     * Whether Rector runs in preview mode.
     *
     * The dry run flag is a console option that Rector reads straight off the input and turns
     * into its Configuration value object; it never reaches SimpleParameterProvider, and that
     * object is built per run and is not available to a shared service. Reading the command
     * line is therefore the only reliable way to see it from here. Rector mirrors the option
     * onto the command line of its parallel workers, so it is seen there as well.
     *
     * @param   array|null  $arguments  The command line to inspect; null reads $_SERVER['argv'].
     *
     * @return  bool
     * @since   1.0.0
     */
    public static function isDryRun(?array $arguments = null): bool
    {
        $arguments ??= $_SERVER['argv'] ?? [];

        if (!\is_array($arguments)) {
            return false;
        }

        foreach ($arguments as $argument) {
            // Option::DRY_RUN and Option::DRY_RUN_SHORT, as registered by Rector itself.
            if ($argument === '--dry-run' || $argument === '-n') {
                return true;
            }
        }

        return false;
    }
}
