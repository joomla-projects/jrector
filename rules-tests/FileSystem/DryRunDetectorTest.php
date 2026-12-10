<?php

/**
 * @package     Joomla.Rector
 * @subpackage  FileSystem
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Tests\FileSystem;

use Joomla\Rector\FileSystem\DryRunDetector;
use PHPUnit\Framework\TestCase;

/**
 * @since  1.0.0
 */
final class DryRunDetectorTest extends TestCase
{
    public function testDetectsTheLongOption(): void
    {
        $this->assertTrue(DryRunDetector::isDryRun(['vendor/bin/rector', 'process', '--dry-run']));
    }

    public function testDetectsTheShortOption(): void
    {
        $this->assertTrue(DryRunDetector::isDryRun(['vendor/bin/rector', '-n']));
    }

    public function testARegularRunIsNotADryRun(): void
    {
        $this->assertFalse(DryRunDetector::isDryRun(['vendor/bin/rector', 'process', '--clear-cache']));
    }
}
