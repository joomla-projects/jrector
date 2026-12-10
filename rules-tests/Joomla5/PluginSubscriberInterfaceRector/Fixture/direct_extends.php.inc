<?php

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
    }

    public function onUserLogin(\Joomla\Event\EventInterface $event)
    {
        return true;
    }

    public function onAfterInitialise()
    {
        $callback = function () {
            return 1;
        };
    }
}
-----
<?php

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin implements \Joomla\Event\SubscriberInterface
{
    public function onContentPrepare(ContentPrepareEvent $event): void
    {
    }

    public function onUserLogin(\Joomla\Event\EventInterface $event)
    {
        return true;
    }

    public function onAfterInitialise()
    {
        $callback = function () {
            return 1;
        };
    }
    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare', 'onUserLogin' => 'onUserLogin', 'onAfterInitialise' => 'onAfterInitialise'];
    }
}
