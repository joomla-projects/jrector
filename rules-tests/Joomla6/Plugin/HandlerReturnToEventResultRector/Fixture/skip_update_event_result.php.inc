<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgSystemAjaxDone extends CMSPlugin
{
    // Idempotence: already reports through updateEventResult(), so it is not wrapped again.
    public function onAjaxExample(AjaxEvent $event)
    {
        $event->updateEventResult('done');

        return true;
    }
}
