<?php

use Joomla\CMS\Factory;

class CurrentUserConstructorModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    private $user;

    public function __construct($config = [])
    {
        parent::__construct($config);

        $this->user = Factory::getUser();
    }

    public function isAllowed(): bool
    {
        return Factory::getUser()->authorise('core.edit', 'com_example');
    }
}
-----
<?php

use Joomla\CMS\Factory;

class CurrentUserConstructorModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    private $user;

    public function __construct($config = [])
    {
        parent::__construct($config);

        $this->user = Factory::getUser();
    }

    public function isAllowed(): bool
    {
        return $this->getCurrentUser()->authorise('core.edit', 'com_example');
    }
}
