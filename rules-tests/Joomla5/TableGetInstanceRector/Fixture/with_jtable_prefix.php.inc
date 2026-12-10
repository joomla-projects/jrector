<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getUserTable(): void
    {
        $table = Table::getInstance('User', 'JTable');
    }
}
-----
<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getUserTable(): void
    {
        $table = new \Joomla\CMS\Table\User(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
    }
}
