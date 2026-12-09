<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView;

// Receivers typed as the base Document: countModules() only exists on HtmlDocument, so the
// call can only ever run against an HtmlDocument.
class DocumentTypedView extends HtmlView
{
    public function display($tpl = null)
    {
        if (Factory::getDocument()->countModules('a and b')) {
            echo 'both';
        }

        $count = $this->document->countModules('left + right');

        return $count;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView;

// Receivers typed as the base Document: countModules() only exists on HtmlDocument, so the
// call can only ever run against an HtmlDocument.
class DocumentTypedView extends HtmlView
{
    public function display($tpl = null)
    {
        if (Factory::getDocument()->countModules('a') && Factory::getDocument()->countModules('b')) {
            echo 'both';
        }

        $count = $this->document->countModules('left') + $this->document->countModules('right');

        return $count;
    }
}

?>
