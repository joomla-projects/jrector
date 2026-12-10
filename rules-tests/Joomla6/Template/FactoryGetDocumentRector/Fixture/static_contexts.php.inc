<?php

namespace Joomla\Rector\Tests\Joomla6\Template\FactoryGetDocumentRector\Fixture;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgSystemStaticContexts extends CMSPlugin
{
    // No $this in a static method: left alone.
    public static function helper()
    {
        return Factory::getDocument();
    }

    // A local $app is still usable in a static method.
    public static function helperWithApp()
    {
        $app = Factory::getApplication();

        return Factory::getDocument();
    }

    public function onAfterRender(): void
    {
        // No $this in static closures and static arrow functions.
        $closure = static function () {
            return Factory::getDocument();
        };
        $arrow = static fn () => Factory::getDocument();

        // $this is bound in non-static closures.
        $bound = function () {
            return Factory::getDocument();
        };

        // $this would be the anonymous class.
        $object = new class {
            public function run()
            {
                return Factory::getDocument();
            }
        };
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\FactoryGetDocumentRector\Fixture;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgSystemStaticContexts extends CMSPlugin
{
    // No $this in a static method: left alone.
    public static function helper()
    {
        return Factory::getDocument();
    }

    // A local $app is still usable in a static method.
    public static function helperWithApp()
    {
        $app = Factory::getApplication();

        return $app->getDocument();
    }

    public function onAfterRender(): void
    {
        // No $this in static closures and static arrow functions.
        $closure = static function () {
            return Factory::getDocument();
        };
        $arrow = static fn () => Factory::getDocument();

        // $this is bound in non-static closures.
        $bound = function () {
            return $this->getApplication()->getDocument();
        };

        // $this would be the anonymous class.
        $object = new class {
            public function run()
            {
                return Factory::getDocument();
            }
        };
    }
}

?>
