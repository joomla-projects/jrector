<?php

use Joomla\CMS\Factory;

abstract class GetDboTableBase
{
    use \Joomla\Database\DatabaseAwareTrait;

    public function __construct($table, $key, $db)
    {
        $this->setDatabase($db);
    }
}

class GetDboExampleTable extends GetDboTableBase
{
    public function __construct()
    {
        parent::__construct('#__example', 'id', Factory::getDbo());
    }

    public function check(): bool
    {
        return (bool) Factory::getDbo()->loadResult();
    }
}

class GetDboExampleTableWithVariable extends GetDboTableBase
{
    public function __construct()
    {
        $db = Factory::getDbo();
        parent::__construct('#__example', 'id', $db);
    }
}

class GetDboConstructorModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function __construct($config = [])
    {
        parent::__construct($config);

        $db = Factory::getDbo();
    }
}
-----
<?php

use Joomla\CMS\Factory;

abstract class GetDboTableBase
{
    use \Joomla\Database\DatabaseAwareTrait;

    public function __construct($table, $key, $db)
    {
        $this->setDatabase($db);
    }
}

class GetDboExampleTable extends GetDboTableBase
{
    public function __construct()
    {
        parent::__construct('#__example', 'id', Factory::getDbo());
    }

    public function check(): bool
    {
        return (bool) $this->getDatabase()->loadResult();
    }
}

class GetDboExampleTableWithVariable extends GetDboTableBase
{
    public function __construct()
    {
        $db = Factory::getDbo();
        parent::__construct('#__example', 'id', $db);
    }
}

class GetDboConstructorModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function __construct($config = [])
    {
        parent::__construct($config);

        $db = Factory::getDbo();
    }
}
