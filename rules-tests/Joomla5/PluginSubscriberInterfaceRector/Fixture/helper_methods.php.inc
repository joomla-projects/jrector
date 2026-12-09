<?php

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentHelperMethods extends CMSPlugin
{
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $this->helperThing();
    }

    public function helperThing(): string
    {
        return 'x';
    }

    public static function create(): void
    {
    }
}
-----
<?php

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentHelperMethods extends CMSPlugin implements \Joomla\Event\SubscriberInterface
{
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $this->helperThing();
    }

    public function helperThing(): string
    {
        return 'x';
    }

    public static function create(): void
    {
    }
    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare'];
    }
}
