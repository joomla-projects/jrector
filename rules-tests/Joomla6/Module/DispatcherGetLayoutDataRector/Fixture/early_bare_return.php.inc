<?php

namespace Acme\Module\Foo\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\ModuleHelper;

class Dispatcher extends AbstractModuleDispatcher
{
    public function dispatch()
    {
        $params = $this->module->params;
        $list   = $this->getList($params);

        if (empty($list)) {
            return;
        }

        require ModuleHelper::getLayoutPath('mod_foo', $params->get('layout', 'default'));
    }
}

?>
-----
<?php

namespace Acme\Module\Foo\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\ModuleHelper;

class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array|false
    {
        // TODO jrector: move every local variable the layout uses into $data, e.g. $data['items'] = $items;
        $data = parent::getLayoutData();
        $params = $this->module->params;
        $list   = $this->getList($params);

        if (empty($list)) {
            return false;
        }

        return $data;
    }
}

?>
