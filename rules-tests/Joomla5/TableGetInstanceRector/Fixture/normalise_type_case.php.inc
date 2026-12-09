<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(): void
    {
        // Table::getInstance() upper-cases the first letter; the class name must use the declared casing.
        $content = Table::getInstance('content');
        $menuType = Table::getInstance('menutype');
        $viewLevel = Table::getInstance('viewlevel', 'JTable');
    }
}
-----
<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(): void
    {
        // Table::getInstance() upper-cases the first letter; the class name must use the declared casing.
        $content = new \Joomla\CMS\Table\Content(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $menuType = new \Joomla\CMS\Table\MenuType(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $viewLevel = new \Joomla\CMS\Table\ViewLevel(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
    }
}
