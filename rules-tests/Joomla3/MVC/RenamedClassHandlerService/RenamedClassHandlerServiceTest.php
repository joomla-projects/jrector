<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla3
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Tests\Joomla3\MVC\RenamedClassHandlerService;

use Joomla\Rector\Joomla3\MVC\RenamedClassHandlerService as Handler;
use PHPUnit\Framework\TestCase;

/**
 * @since  1.0.0
 */
final class RenamedClassHandlerServiceTest extends TestCase
{
    private string $workingDirectory = '';

    protected function setUp(): void
    {
        $this->workingDirectory = sys_get_temp_dir() . '/jrector-classmap-' . uniqid('', true);

        mkdir($this->workingDirectory, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_file($this->workingDirectory . '/_classmap.json')) {
            unlink($this->workingDirectory . '/_classmap.json');
        }

        if (is_dir($this->workingDirectory)) {
            rmdir($this->workingDirectory);
        }
    }

    public function testWritesTheClassMap(): void
    {
        $handler = new Handler($this->workingDirectory, false);
        $handler->addEntry('ExampleModelItem', 'Acme\\Component\\Example\\Site\\Model\\ItemModel', 'Acme\\Component\\Example');
        unset($handler);

        $filePath = $this->workingDirectory . '/_classmap.json';

        $this->assertFileExists($filePath);
        $this->assertSame(
            ['site' => ['ExampleModelItem' => 'Acme\\Component\\Example\\Site\\Model\\ItemModel'], 'admin' => []],
            json_decode((string) file_get_contents($filePath), true)
        );
    }

    public function testWritesNoClassMapDuringADryRun(): void
    {
        $handler = new Handler($this->workingDirectory, true);
        $handler->addEntry('ExampleModelItem', 'Acme\\Component\\Example\\Site\\Model\\ItemModel', 'Acme\\Component\\Example');

        $filePath = str_replace('\\', '/', $this->workingDirectory . '/_classmap.json');

        $this->expectOutputString("[jrector] would write {$filePath} (1 classes)\n");

        unset($handler);

        $this->assertFileDoesNotExist(
            $this->workingDirectory . '/_classmap.json',
            'A --dry-run is a preview and must not touch the disk.'
        );
    }

    public function testLeavesAnExistingClassMapUntouchedDuringADryRun(): void
    {
        $filePath = $this->workingDirectory . '/_classmap.json';
        $original = json_encode(['site' => ['OldClass' => 'Acme\\Component\\Example\\Site\\Old'], 'admin' => []]);
        file_put_contents($filePath, $original);

        $handler = new Handler($this->workingDirectory, true);
        $handler->addEntry('ExampleModelItem', 'Acme\\Component\\Example\\Site\\Model\\ItemModel', 'Acme\\Component\\Example');

        $this->assertSame(
            'Acme\\Component\\Example\\Site\\Old',
            $handler->getOldToNewMap('site')['OldClass'] ?? null,
            'The existing map is still read during a dry run.'
        );

        $this->expectOutputRegex('/would write .*_classmap\.json \(2 classes\)/');

        unset($handler);

        $this->assertSame($original, file_get_contents($filePath));
    }
}
