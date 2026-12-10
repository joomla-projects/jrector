<?php

namespace Joomla\Rector\Tests\Joomla5\PluginPropertyToGetterRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;

abstract class BaseDbAwarePlugin extends CMSPlugin
{
    use DatabaseAwareTrait;

    protected $db;
}

class PlgContentInheritedDbTrait extends BaseDbAwarePlugin
{
    public function onContentPrepare(): void
    {
        $query = $this->db->getQuery(true);
    }
}
-----
<?php

namespace Joomla\Rector\Tests\Joomla5\PluginPropertyToGetterRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;

abstract class BaseDbAwarePlugin extends CMSPlugin
{
    use DatabaseAwareTrait;

    protected $db;
}

class PlgContentInheritedDbTrait extends BaseDbAwarePlugin
{
    public function onContentPrepare(): void
    {
        $query = $this->getDatabase()->getQuery(true);
    }
}
