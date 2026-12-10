<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\User\BeforeSaveEvent as UserBeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReassignedEvent extends CMSPlugin
{
    // $event no longer holds the event object at the return.
    public function onContentBeforeSave(BeforeSaveEvent $event)
    {
        $event = 'save';

        return true;
    }

    // Rebound by a foreach loop.
    public function onUserBeforeSave(UserBeforeSaveEvent $event)
    {
        foreach ($this->events as $event) {
            $this->log($event);
        }

        return true;
    }
}
