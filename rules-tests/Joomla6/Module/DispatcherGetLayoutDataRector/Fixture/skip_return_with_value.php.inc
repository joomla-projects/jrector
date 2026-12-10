<?php

namespace Acme\Module\Foo\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\ModuleHelper;

class Dispatcher extends AbstractModuleDispatcher
{
    public function dispatch()
    {
        $params = $this->module->params;

        if (!$params->get('enabled')) {
            return $this->renderFallback();
        }

        require ModuleHelper::getLayoutPath('mod_foo', $params->get('layout', 'default'));
    }
}

?>
