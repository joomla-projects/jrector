<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(): void
    {
        $table = Table::getInstance('Content');
    }
}
-----
<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(): void
    {
        $table = new \Joomla\CMS\Table\Content(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
    }
}
