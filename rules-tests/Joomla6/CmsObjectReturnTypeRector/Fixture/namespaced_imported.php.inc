<?php

namespace Acme\Component\Example\Site\Model;

use Joomla\CMS\Object\CMSObject;

class ExampleModel
{
    /**
     * @var CMSObject
     */
    protected ?CMSObject $item = null;

    /**
     * @return CMSObject|null The item.
     */
    public function getItem(): ?CMSObject
    {
        return $this->item;
    }
}
-----
<?php

namespace Acme\Component\Example\Site\Model;

use Joomla\CMS\Object\CMSObject;

class ExampleModel
{
    /**
     * @var \stdClass
     */
    protected ?\stdClass $item = null;

    /**
     * @return \stdClass|null The item.
     */
    public function getItem(): ?\stdClass
    {
        return $this->item;
    }
}
