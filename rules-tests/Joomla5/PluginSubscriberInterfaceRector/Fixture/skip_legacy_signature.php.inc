<?php

use Joomla\CMS\Plugin\CMSPlugin;

// The legacy handler would be called with a single event object once the plugin is a
// subscriber, so the class is left for the Joomla 6 plugin set.
class PlgContentSkipLegacySignature extends CMSPlugin
{
    public function onContentPrepare($context, &$article, $params, $page = 0)
    {
        $article->text = 'x';
    }

    public function onAfterInitialise(\Joomla\CMS\Event\Application\AfterInitialiseEvent $event): void
    {
    }
}
