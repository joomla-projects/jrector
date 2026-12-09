<?php

use Joomla\CMS\Plugin\CMSPlugin;

abstract class PlgContentSkipInheritedLegacyBase extends CMSPlugin
{
    public function onContentPrepare($context, &$article, $params, $page = 0)
    {
    }
}

// The inherited legacy handler would break, so neither class is converted.
class PlgContentSkipInheritedLegacy extends PlgContentSkipInheritedLegacyBase
{
    public function onAfterInitialise(): void
    {
    }
}
