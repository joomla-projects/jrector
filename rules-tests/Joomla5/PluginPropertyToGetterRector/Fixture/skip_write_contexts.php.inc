<?php

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;

class PlgSystemWriteContexts extends CMSPlugin
{
    use DatabaseAwareTrait;

    protected $app;

    protected $db;

    public function onAfterInitialise(): void
    {
        $this->app = \Joomla\CMS\Factory::getApplication();
        $this->db ??= \Joomla\CMS\Factory::getDbo();
        $this->db .= '';
        $ref = &$this->db;
        $this->app = &$ref;
        [$this->app, $other] = [1, 2];
        list('db' => $this->db, 'nested' => [$this->app]) = ['db' => 1, 'nested' => [2]];
        foreach ([] as $this->db => $this->app) {
        }
        $this->app++;
        --$this->db;
        settype($this->db, 'array');

        if (isset($this->app, $this->db)) {
            unset($this->db, $this->app);
        }

        if (empty($this->app)) {
            return;
        }

        $this->app->input = null;
        $query = $this->db->getQuery(true);
    }
}
-----
<?php

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;

class PlgSystemWriteContexts extends CMSPlugin
{
    use DatabaseAwareTrait;

    protected $app;

    protected $db;

    public function onAfterInitialise(): void
    {
        $this->app = \Joomla\CMS\Factory::getApplication();
        $this->db ??= \Joomla\CMS\Factory::getDbo();
        $this->db .= '';
        $ref = &$this->db;
        $this->app = &$ref;
        [$this->app, $other] = [1, 2];
        list('db' => $this->db, 'nested' => [$this->app]) = ['db' => 1, 'nested' => [2]];
        foreach ([] as $this->db => $this->app) {
        }
        $this->app++;
        --$this->db;
        settype($this->db, 'array');

        if (isset($this->app, $this->db)) {
            unset($this->db, $this->app);
        }

        if (empty($this->getApplication())) {
            return;
        }

        $this->getApplication()->input = null;
        $query = $this->getDatabase()->getQuery(true);
    }
}
