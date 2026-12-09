<?php

use Joomla\CMS\Factory;

class CurrentUserStaticContextsModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public static function getStaticUser()
    {
        return Factory::getUser();
    }

    public function getItems(): array
    {
        $loader = static function () {
            return Factory::getUser();
        };
        $arrow = static fn () => Factory::getUser();
        $helper = new class {
            public function user()
            {
                return Factory::getUser();
            }
        };
        $bound = function () {
            return Factory::getUser();
        };
        $boundArrow = fn () => Factory::getUser();

        return [Factory::getUser()];
    }
}
-----
<?php

use Joomla\CMS\Factory;

class CurrentUserStaticContextsModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public static function getStaticUser()
    {
        return Factory::getUser();
    }

    public function getItems(): array
    {
        $loader = static function () {
            return Factory::getUser();
        };
        $arrow = static fn () => Factory::getUser();
        $helper = new class {
            public function user()
            {
                return Factory::getUser();
            }
        };
        $bound = function () {
            return $this->getCurrentUser();
        };
        $boundArrow = fn () => $this->getCurrentUser();

        return [$this->getCurrentUser()];
    }
}
