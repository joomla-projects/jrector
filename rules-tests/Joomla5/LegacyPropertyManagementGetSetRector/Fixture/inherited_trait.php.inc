<?php

namespace Example\Inherited;

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class BaseModel
{
    use LegacyPropertyManagementTrait;
}

class ChildModel extends BaseModel
{
    public function display(): void
    {
        $title = $this->get('title', '');
        $this->set('title', 'x');
    }
}
-----
<?php

namespace Example\Inherited;

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class BaseModel
{
    use LegacyPropertyManagementTrait;
}

class ChildModel extends BaseModel
{
    public function display(): void
    {
        $title = $this->title ?? '';
        $this->title = 'x';
    }
}
