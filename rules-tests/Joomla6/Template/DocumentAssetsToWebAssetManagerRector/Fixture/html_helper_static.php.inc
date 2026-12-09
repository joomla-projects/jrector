<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

use Joomla\CMS\HTML\HTMLHelper;

class StaticHelper
{
    // $this is not available in a static method, even though the class has getDocument().
    public static function load(): void
    {
        HTMLHelper::_('stylesheet', 'media/com_example/css/admin.css');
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

use Joomla\CMS\HTML\HTMLHelper;

class StaticHelper
{
    // $this is not available in a static method, even though the class has getDocument().
    public static function load(): void
    {
        $wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_example.admin', 'media/com_example/css/admin.css');
    }

    public function getDocument()
    {
        return null;
    }
}

?>
