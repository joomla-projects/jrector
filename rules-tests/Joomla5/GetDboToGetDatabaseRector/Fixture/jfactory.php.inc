<?php

class GetDboJFactoryModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function getItems(): array
    {
        $db1 = JFactory::getDbo();
        $db2 = \JFactory::getDbo();

        return $db1->loadObjectList();
    }
}
-----
<?php

class GetDboJFactoryModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function getItems(): array
    {
        $db1 = $this->getDatabase();
        $db2 = $this->getDatabase();

        return $db1->loadObjectList();
    }
}
