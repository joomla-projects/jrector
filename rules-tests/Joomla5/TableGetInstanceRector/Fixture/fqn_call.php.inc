<?php

class MyModel
{
    public function getContentTable(): void
    {
        $contentTable = \Joomla\CMS\Table\Table::getInstance('Content');
    }
}
-----
<?php

class MyModel
{
    public function getContentTable(): void
    {
        $contentTable = new \Joomla\CMS\Table\Content(\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
    }
}
