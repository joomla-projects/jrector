<?php
class JFormFieldOwnchild extends JFormFieldOwnbase
{
    protected $type = 'Ownchild';
}
-----
<?php
namespace Acme\Example\Administrator\Field;

class OwnchildField extends \Acme\Example\Administrator\Field\OwnbaseField
{
    protected $type = 'Ownchild';
}
