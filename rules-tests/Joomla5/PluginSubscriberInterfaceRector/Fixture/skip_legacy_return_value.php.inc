<?php

use Joomla\CMS\Plugin\CMSPlugin;

// The return value would be lost once the plugin is a subscriber.
class PlgUserSkipLegacyReturnValue extends CMSPlugin
{
    public function onUserLogin(): bool
    {
        return true;
    }
}
