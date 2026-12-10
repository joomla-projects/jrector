<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(\Joomla\Database\DatabaseInterface $externalDb): void
    {
        $db = $externalDb;
        $table = Table::getInstance('Content');
        $db->setQuery('SELECT 1');
    }
}
-----
<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(\Joomla\Database\DatabaseInterface $externalDb): void
    {
        $db = $externalDb;
        $table = new \Joomla\CMS\Table\Content(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $db->setQuery('SELECT 1');
    }
}
