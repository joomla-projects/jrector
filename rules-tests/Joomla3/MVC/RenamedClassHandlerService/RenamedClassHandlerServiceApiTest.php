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
 * Classes renamed into the Api application section must be recorded, like Site and Administrator.
 *
 * @since  1.0.0
 */
final class RenamedClassHandlerServiceApiTest extends TestCase
{
    private string $workingDirectory = '';

    protected function setUp(): void
    {
        $this->workingDirectory = sys_get_temp_dir() . '/jrector-classmap-api-' . uniqid('', true);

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

    public function testRecordsApiClasses(): void
    {
        $handler = new Handler($this->workingDirectory);
        $handler->addEntry(
            'ExampleControllerItems',
            'Acme\\Component\\Example\\Api\\Controller\\ItemsController',
            'Acme\\Component\\Example'
        );

        $this->assertSame(
            ['ExampleControllerItems' => 'Acme\\Component\\Example\\Api\\Controller\\ItemsController'],
            $handler->getOldToNewMap('api')
        );
        $this->assertSame([], $handler->getOldToNewMap('site'));
        $this->assertSame([], $handler->getOldToNewMap('admin'));

        unset($handler);

        // The api side survives saving and loading the class map file.
        $reloaded = new Handler($this->workingDirectory);

        $this->assertSame(
            ['ExampleControllerItems' => 'Acme\\Component\\Example\\Api\\Controller\\ItemsController'],
            $reloaded->getOldToNewMap('api')
        );

        unset($reloaded);
    }

    public function testOmitsAnEmptyApiSideFromTheClassMapFile(): void
    {
        $handler = new Handler($this->workingDirectory);
        $handler->addEntry('ExampleModelItem', 'Acme\\Component\\Example\\Site\\Model\\ItemModel', 'Acme\\Component\\Example');
        unset($handler);

        $this->assertSame(
            ['site' => ['ExampleModelItem' => 'Acme\\Component\\Example\\Site\\Model\\ItemModel'], 'admin' => []],
            json_decode((string) file_get_contents($this->workingDirectory . '/_classmap.json'), true)
        );
    }
}
