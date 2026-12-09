<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

use Joomla\CMS\HTML\HTMLHelper;

abstract class BaseDocumentView
{
    protected function getDocument()
    {
        return null;
    }
}

// getDocument() is inherited, as in HtmlView.
class HtmlHelperView extends BaseDocumentView
{
    public function display($tpl = null)
    {
        HTMLHelper::_('script', 'media/com_example/js/admin.js');
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

use Joomla\CMS\HTML\HTMLHelper;

abstract class BaseDocumentView
{
    protected function getDocument()
    {
        return null;
    }
}

// getDocument() is inherited, as in HtmlView.
class HtmlHelperView extends BaseDocumentView
{
    public function display($tpl = null)
    {
        $wa = $this->getDocument()->getWebAssetManager();
        $wa->registerAndUseScript('com_example.admin', 'media/com_example/js/admin.js');
    }
}

?>
