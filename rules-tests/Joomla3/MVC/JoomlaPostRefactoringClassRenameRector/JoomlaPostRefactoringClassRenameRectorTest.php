<?php

/**
 * Joomla 3 Component Upgrade Rectors
 *
 * @copyright  2022 Nicholas K. Dionysopoulos
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Tests\Joomla3\MVC\JoomlaPostRefactoringClassRenameRector;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

/**
 * Unit Tests for the JoomlaPostRefactoringClassRenameRector rule.
 *
 * Runs in a separate process: Rector shares one container between all test classes, and the
 * RenamedClassHandlerService created by an earlier MVC test (with a different _classmap.json
 * directory) can otherwise end up in this rule, depending on the order the tests run in.
 *
 * @since  1.0.0
 */
#[RunTestsInSeparateProcesses]
final class JoomlaPostRefactoringClassRenameRectorTest extends AbstractRectorTestCase
{
    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config/configured_rule.php';
    }

    /**
     * @return \Iterator<array<int, string>>
     */
    public static function provideData(): \Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/Fixture');
    }

    #[DataProvider('provideData')]
    public function testRefactorNamespace(string $fixtureFilePath): void
    {
        $this->doTestFile($fixtureFilePath);
    }
}
