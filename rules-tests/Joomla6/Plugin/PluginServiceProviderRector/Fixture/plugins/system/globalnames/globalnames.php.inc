<?php

declare(strict_types=1);

use Joomla\CMS\Factory;

defined("_JEXEC") or die;

class PlgSystemGlobalnames extends JPlugin
{
    public function build(&$query)
    {
        try {
            $app  = JFactory::getApplication();
            $db   = Factory::getDbo();
            $obj  = new stdClass();
            $size = strlen(JPATH_SITE) + PHP_INT_SIZE;
        } catch (Exception $e) {
            return [JText::_("ERR"), JRoute::class, $e instanceof RuntimeException, namespace\helper()];
        }

        return [];
    }

    protected function params(JRegistry $params): ?JUser
    {
        return null;
    }
}
-----
<?php

declare(strict_types=1);
namespace Acme\Plugin\System\Globalnames\Extension;

use Joomla\CMS\Factory;
defined("_JEXEC") or die;
class Globalnames extends \JPlugin
{
    public function build(&$query)
    {
        try {
            $app  = \JFactory::getApplication();
            $db   = Factory::getDbo();
            $obj  = new \stdClass();
            $size = strlen(JPATH_SITE) + PHP_INT_SIZE;
        } catch (\Exception $e) {
            return [\JText::_("ERR"), \JRoute::class, $e instanceof \RuntimeException, \helper()];
        }

        return [];
    }

    protected function params(\JRegistry $params): ?\JUser
    {
        return null;
    }
}
