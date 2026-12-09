<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Set
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Tests\Set;

use Composer\InstalledVersions;
use Joomla\Rector\Set\TypehintsSet;
use PHPUnit\Framework\TestCase;

/**
 * @since  1.0.0
 */
final class TypehintsSetTest extends TestCase
{
    public function testResolvesSetOfInstalledPackage(): void
    {
        $expected = realpath((string) InstalledVersions::getInstallPath('joomla-projects/typehints') . '/rector/joomla_4_0.php');

        $this->assertNotFalse($expected);
        $this->assertSame($expected, realpath(TypehintsSet::path('joomla_4_0')));
    }

    public function testUnknownSetThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('joomla-projects/typehints');

        TypehintsSet::path('joomla_0_0');
    }
}
