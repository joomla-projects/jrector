<?php

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

// CMSPlugin treats a nullable event parameter as a legacy listener.
class PlgContentSkipNullableEvent extends CMSPlugin
{
    public function onContentPrepare(?ContentPrepareEvent $event): void
    {
    }
}
