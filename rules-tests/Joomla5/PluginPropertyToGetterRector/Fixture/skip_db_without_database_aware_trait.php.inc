<?php

use Joomla\CMS\Plugin\CMSPlugin;

// CMSPlugin has no getDatabase(): without DatabaseAwareTrait, $this->db must stay untouched.
class PlgContentNoDbTrait extends CMSPlugin
{
    protected $app;

    protected $db;

    public function onContentPrepare(): void
    {
        $this->app->enqueueMessage('test');
        $query = $this->db->getQuery(true);
    }
}
-----
<?php

use Joomla\CMS\Plugin\CMSPlugin;

// CMSPlugin has no getDatabase(): without DatabaseAwareTrait, $this->db must stay untouched.
class PlgContentNoDbTrait extends CMSPlugin
{
    protected $app;

    protected $db;

    public function onContentPrepare(): void
    {
        $this->getApplication()->enqueueMessage('test');
        $query = $this->db->getQuery(true);
    }
}
