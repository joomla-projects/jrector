<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(\Joomla\Database\DatabaseInterface $externalDb): void
    {
        $content = Table::getInstance('Content', 'JTable', ['dbo' => $externalDb]);
        $user = Table::getInstance('User', 'JTable', ['ignore_request' => true]);
        $menu = Table::getInstance('Menu', 'JTable', []);
    }
}
-----
<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(\Joomla\Database\DatabaseInterface $externalDb): void
    {
        $content = new \Joomla\CMS\Table\Content($externalDb);
        $user = new \Joomla\CMS\Table\User(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $menu = new \Joomla\CMS\Table\Menu(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
    }
}
