<?php

namespace Acme\Example\Administrator\Model;

class UsageModel extends \ExampleModelExample
{
    public function run($item)
    {
        $table = new \ExampleTableFoobar($this->getDatabase());

        if ($item instanceof \ExampleTableExample) {
            return \ExampleModelFoobar::class;
        }

        return \ExampleTableFoobar::getInstance();
    }
}

?>
-----
<?php

namespace Acme\Example\Administrator\Model;

class UsageModel extends \Acme\Example\Administrator\Model\ExampleModel
{
    public function run($item)
    {
        $table = new \Acme\Example\Administrator\Table\FoobarTable($this->getDatabase());

        if ($item instanceof \Acme\Example\Administrator\Table\ExampleTable) {
            return \Acme\Example\Administrator\Model\FoobarModel::class;
        }

        return \Acme\Example\Administrator\Table\FoobarTable::getInstance();
    }
}

?>
