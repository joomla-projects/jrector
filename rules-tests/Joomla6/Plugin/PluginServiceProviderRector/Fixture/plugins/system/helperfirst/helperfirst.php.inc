<?php

use Joomla\CMS\Plugin\CMSPlugin;

defined('_JEXEC') or die;

class HelperfirstRegistry extends \ArrayObject
{
}

class PlgSystemHelperfirst extends CMSPlugin
{
    public function onAfterRoute()
    {
    }
}
-----
<?php

namespace Acme\Plugin\System\Helperfirst\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
defined('_JEXEC') or die;
class HelperfirstRegistry extends \ArrayObject
{
}
class Helperfirst extends CMSPlugin
{
    public function onAfterRoute()
    {
    }
}
