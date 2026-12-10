<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReturnNull extends CMSPlugin
{
    public function onContentBeforeSave(BeforeSaveEvent $event)
    {
        if ($event->getContext() !== 'com_content.article') {
            // Not our context.
            return null;
        }

        if ($event->getIsNew()) {
            return false;
        }

        return null;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReturnNull extends CMSPlugin
{
    public function onContentBeforeSave(BeforeSaveEvent $event): void
    {
        if ($event->getContext() !== 'com_content.article') {
            // Not our context.
            return;
        }

        if ($event->getIsNew()) {
            $event->addResult(false);
            return;
        }
    }
}

?>
