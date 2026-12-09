<?php

use Joomla\CMS\Event\Application\AfterRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;

abstract class PlgSystemInheritedHandlersBase extends CMSPlugin
{
    public function onAfterRoute(AfterRouteEvent $event): void
    {
    }

    protected function onlyInternal(): void
    {
    }
}

class PlgSystemInheritedHandlers extends PlgSystemInheritedHandlersBase
{
    public function onAfterInitialise(): void
    {
    }
}
-----
<?php

use Joomla\CMS\Event\Application\AfterRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;

abstract class PlgSystemInheritedHandlersBase extends CMSPlugin implements \Joomla\Event\SubscriberInterface
{
    public function onAfterRoute(AfterRouteEvent $event): void
    {
    }

    protected function onlyInternal(): void
    {
    }
    public static function getSubscribedEvents(): array
    {
        return ['onAfterRoute' => 'onAfterRoute'];
    }
}

class PlgSystemInheritedHandlers extends PlgSystemInheritedHandlersBase implements \Joomla\Event\SubscriberInterface
{
    public function onAfterInitialise(): void
    {
    }
    public static function getSubscribedEvents(): array
    {
        return ['onAfterInitialise' => 'onAfterInitialise', 'onAfterRoute' => 'onAfterRoute'];
    }
}
