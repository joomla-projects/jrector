<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

class AssignedAfterUse
{
    public function render(): void
    {
        $doc = $this->getDocument();
        $doc->addScript('media/com_example/js/a.js');

        $wa = $doc->getWebAssetManager();
        $wa->useScript('core');
    }

    public function getDocument()
    {
        return null;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

class AssignedAfterUse
{
    public function render(): void
    {
        $doc = $this->getDocument();
        $wa = $doc->getWebAssetManager();
        $wa->registerAndUseScript('com_example.a', 'media/com_example/js/a.js');

        $wa = $doc->getWebAssetManager();
        $wa->useScript('core');
    }

    public function getDocument()
    {
        return null;
    }
}

?>
