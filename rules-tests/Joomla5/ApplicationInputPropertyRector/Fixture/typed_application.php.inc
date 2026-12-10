<?php

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Application\SiteApplication;

class PlgSystemTypedApp extends \Joomla\CMS\Plugin\CMSPlugin
{
    /**
     * @var CMSApplication
     */
    protected $app;

    public function onAfterRoute(): void
    {
        $option = $this->app->input->getCmd('option');
    }

    public function handle(SiteApplication $site): void
    {
        $id = $site->input->getInt('id');
    }
}
-----
<?php

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Application\SiteApplication;

class PlgSystemTypedApp extends \Joomla\CMS\Plugin\CMSPlugin
{
    /**
     * @var CMSApplication
     */
    protected $app;

    public function onAfterRoute(): void
    {
        $option = $this->app->getInput()->getCmd('option');
    }

    public function handle(SiteApplication $site): void
    {
        $id = $site->getInput()->getInt('id');
    }
}
