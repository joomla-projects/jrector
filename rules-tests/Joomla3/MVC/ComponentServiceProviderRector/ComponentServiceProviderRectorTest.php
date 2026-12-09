<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Joomla3
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Rector\Tests\Joomla3\MVC\ComponentServiceProviderRector;

use Joomla\Rector\FileSystem\AddedFileCollectorService;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

/**
 * @since  1.0.0
 */
final class ComponentServiceProviderRectorTest extends AbstractRectorTestCase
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
    public function testRefactor(string $fixtureFilePath): void
    {
        $this->doTestFile($fixtureFilePath);
    }

    /**
     * Joomla's RouterFactory throws "No router available for this application." when
     * <Namespace>\Site\Service\Router is missing, so the router services may only be generated
     * for a component whose router.php declares a class.
     *
     * @return \Iterator<string, array{string, bool}>
     */
    public static function provideRouterCases(): \Iterator
    {
        yield 'no router.php' => ['com_example', false];
        yield 'function based router.php' => ['com_funcrouter', false];
        yield 'class based router.php' => ['com_classrouter', true];
    }

    #[DataProvider('provideRouterCases')]
    public function testRouterServicesOnlyForClassRouter(string $component, bool $expectRouter): void
    {
        $adminRoot = str_replace('\\', '/', __DIR__) . '/Fixture/' . $component . '/admin';

        $this->doTestFile($adminRoot . '/controller.php.inc');

        $addedFiles = $this->make(AddedFileCollectorService::class)->getAddedFiles();

        $this->assertArrayHasKey($adminRoot . '/services/provider.php', $addedFiles);
        $this->assertArrayHasKey($adminRoot . '/src/Extension/ExampleComponent.php', $addedFiles);

        $provider  = $addedFiles[$adminRoot . '/services/provider.php']->getContent();
        $extension = $addedFiles[$adminRoot . '/src/Extension/ExampleComponent.php']->getContent();

        $this->assertSame($expectRouter, str_contains($provider, 'new RouterFactory('));
        $this->assertSame($expectRouter, str_contains($provider, '->setRouterFactory('));
        $this->assertSame($expectRouter, str_contains($extension, 'implements RouterServiceInterface'));
        $this->assertSame($expectRouter, str_contains($extension, 'use RouterServiceTrait;'));
    }
}
