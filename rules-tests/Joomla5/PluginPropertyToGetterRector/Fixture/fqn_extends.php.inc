<?php

// No DatabaseAwareTrait: $this->db is left alone, CMSPlugin itself has no getDatabase().
class PlgSystemExample extends \Joomla\CMS\Plugin\CMSPlugin
{
    public function onAfterInitialise(): void
    {
        $lang = $this->app->getLanguage();
        $db   = $this->db;
    }
}
-----
<?php

// No DatabaseAwareTrait: $this->db is left alone, CMSPlugin itself has no getDatabase().
class PlgSystemExample extends \Joomla\CMS\Plugin\CMSPlugin
{
    public function onAfterInitialise(): void
    {
        $lang = $this->getApplication()->getLanguage();
        $db   = $this->db;
    }
}