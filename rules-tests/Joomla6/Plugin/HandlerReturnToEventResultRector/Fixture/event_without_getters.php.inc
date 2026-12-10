<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Event\QuickIcon\GetIconEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgSystemNoGetters extends CMSPlugin
{
    public function onPageCacheIsExcluded(IsExcludedEvent $event)
    {
        return true;
    }

    public function onGetIcons(GetIconEvent $event)
    {
        return [['link' => 'index.php?option=com_example', 'text' => 'Example']];
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Event\QuickIcon\GetIconEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgSystemNoGetters extends CMSPlugin
{
    public function onPageCacheIsExcluded(IsExcludedEvent $event): void
    {
        $event->addResult(true);
    }

    public function onGetIcons(GetIconEvent $event): void
    {
        $event->addResult([['link' => 'index.php?option=com_example', 'text' => 'Example']]);
    }
}

?>
