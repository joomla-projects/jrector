<?php
class JFormFieldCoreparent extends JFormFieldList
{
    protected $type = 'Coreparent';

    public function getInput()
    {
        $sql = new JFormFieldSQL();

        return $sql->getInput();
    }
}
-----
<?php
namespace Acme\Example\Administrator\Field;

class CoreparentField extends \JFormFieldList
{
    protected $type = 'Coreparent';

    public function getInput()
    {
        $sql = new \JFormFieldSQL();

        return $sql->getInput();
    }
}
