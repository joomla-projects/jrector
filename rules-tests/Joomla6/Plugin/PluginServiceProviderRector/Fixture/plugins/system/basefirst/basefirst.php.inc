<?php

defined('_JEXEC') or die;

abstract class BasefirstPluginBase extends JPlugin
{
}

class PlgSystemBasefirst extends BasefirstPluginBase
{
}
-----
<?php

namespace Acme\Plugin\System\Basefirst\Extension;

defined('_JEXEC') or die;
abstract class BasefirstPluginBase extends \JPlugin
{
}
class Basefirst extends BasefirstPluginBase
{
}
