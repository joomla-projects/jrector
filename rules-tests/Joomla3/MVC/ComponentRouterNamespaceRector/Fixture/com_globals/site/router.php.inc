<?php

declare(strict_types=1);

use Joomla\CMS\Factory;

defined("_JEXEC") or die;

interface GlobalsRouterRules
{
}

class GlobalsRouter extends JComponentRouterBase implements GlobalsRouterRules
{
    public function build(&$query)
    {
        try {
            $app  = JFactory::getApplication();
            $db   = Factory::getDbo();
            $obj  = new stdClass();
            $size = strlen(JPATH_SITE) + PHP_INT_SIZE;
        } catch (Exception $e) {
            return [JText::_("ERR"), JRoute::class, $e instanceof RuntimeException, namespace\helper(), GlobalsRouterRules::class];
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
namespace Acme\Example\Site\Service;

use Joomla\CMS\Factory;
defined("_JEXEC") or die;
interface GlobalsRouterRules
{
}
class Router extends \JComponentRouterBase implements GlobalsRouterRules
{
    public function build(&$query)
    {
        try {
            $app  = \JFactory::getApplication();
            $db   = Factory::getDbo();
            $obj  = new \stdClass();
            $size = strlen(JPATH_SITE) + PHP_INT_SIZE;
        } catch (\Exception $e) {
            return [\JText::_("ERR"), \JRoute::class, $e instanceof \RuntimeException, \helper(), GlobalsRouterRules::class];
        }

        return [];
    }

    protected function params(\JRegistry $params): ?\JUser
    {
        return null;
    }
}
