<?php

use Joomla\CMS\Factory;

class MyChainedController extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function execute(string $task): void
    {
        $name  = Factory::getApplication()->input->get('name', '', 'string');
        $id    = JFactory::getApplication()->input->getInt('id');
        $view  = \Joomla\CMS\Factory::getApplication()->input->getCmd('view');
        $input = $this->getApplication()->input;
    }
}
-----
<?php

use Joomla\CMS\Factory;

class MyChainedController extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function execute(string $task): void
    {
        $name  = Factory::getApplication()->getInput()->get('name', '', 'string');
        $id    = JFactory::getApplication()->getInput()->getInt('id');
        $view  = \Joomla\CMS\Factory::getApplication()->getInput()->getCmd('view');
        $input = $this->getApplication()->getInput();
    }
}
