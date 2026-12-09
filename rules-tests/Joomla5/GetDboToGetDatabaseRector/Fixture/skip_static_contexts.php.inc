<?php

use Joomla\CMS\Factory;

class GetDboStaticContextsModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public static function getStaticItems(): array
    {
        $db = Factory::getDbo();

        return $db->loadObjectList();
    }

    public function getItems(): array
    {
        $loader = static function () {
            return Factory::getDbo();
        };
        $arrow = static fn () => Factory::getDbo();
        $helper = new class {
            public function db()
            {
                return Factory::getDbo();
            }
        };
        $bound = function () {
            return Factory::getDbo();
        };

        return Factory::getDbo()->loadObjectList();
    }
}
-----
<?php

use Joomla\CMS\Factory;

class GetDboStaticContextsModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public static function getStaticItems(): array
    {
        $db = Factory::getDbo();

        return $db->loadObjectList();
    }

    public function getItems(): array
    {
        $loader = static function () {
            return Factory::getDbo();
        };
        $arrow = static fn () => Factory::getDbo();
        $helper = new class {
            public function db()
            {
                return Factory::getDbo();
            }
        };
        $bound = function () {
            return $this->getDatabase();
        };

        return $this->getDatabase()->loadObjectList();
    }
}
