<?php

namespace Acme\Component\Example\Site\Model;

use Joomla\CMS\Object\CMSObject as JObject;

class ExampleModel
{
    /**
     * @return JObject
     */
    public function getItem(): JObject
    {
        return new JObject();
    }
}
-----
<?php

namespace Acme\Component\Example\Site\Model;

use Joomla\CMS\Object\CMSObject as JObject;

class ExampleModel
{
    /**
     * @return \stdClass
     */
    public function getItem(): \stdClass
    {
        return new JObject();
    }
}
