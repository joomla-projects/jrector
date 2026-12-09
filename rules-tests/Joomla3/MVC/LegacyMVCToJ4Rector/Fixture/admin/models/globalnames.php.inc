<?php

declare(strict_types=1);

use Joomla\CMS\Factory;

defined("_JEXEC") or die;

class ExampleModelGlobalnames extends JModelLegacy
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
namespace Acme\Example\Administrator\Model;

use Joomla\CMS\Factory;
defined("_JEXEC") or die;
class GlobalnamesModel extends \JModelLegacy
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
