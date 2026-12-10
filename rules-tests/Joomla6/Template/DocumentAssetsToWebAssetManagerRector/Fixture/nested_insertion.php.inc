<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

use Joomla\CMS\Factory;

class NestedInsertion
{
    public function render($x): void
    {
        if ($x) {
            $doc = Factory::getDocument();
            $doc->addScript('media/com_example/js/a.js');
        }
    }

    public function both($x): void
    {
        // $doc is not defined before the if, so the application document is used.
        if ($x) {
            $doc = Factory::getDocument();
            $doc->addScript('media/com_example/js/a.js');
        } else {
            $doc = Factory::getDocument();
            $doc->addStyleSheet('media/com_example/css/b.css');
        }
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

use Joomla\CMS\Factory;

class NestedInsertion
{
    public function render($x): void
    {
        if ($x) {
            $doc = Factory::getDocument();
            $wa = $doc->getWebAssetManager();
            $wa->registerAndUseScript('com_example.a', 'media/com_example/js/a.js');
        }
    }

    public function both($x): void
    {
        $wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
        // $doc is not defined before the if, so the application document is used.
        if ($x) {
            $doc = Factory::getDocument();
            $wa->registerAndUseScript('com_example.a', 'media/com_example/js/a.js');
        } else {
            $doc = Factory::getDocument();
            $wa->registerAndUseStyle('com_example.b', 'media/com_example/css/b.css');
        }
    }
}

?>
