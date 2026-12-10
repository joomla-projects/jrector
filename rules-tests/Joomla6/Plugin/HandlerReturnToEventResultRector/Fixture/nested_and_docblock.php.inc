<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentNested extends CMSPlugin
{
    /**
     * Validates the item.
     *
     * @param   BeforeSaveEvent  $event  The event.
     *
     * @return  boolean
     */
    public function onContentBeforeSave(BeforeSaveEvent $event): bool
    {
        foreach ($event->getItem()->tags as $tag) {
            if ($tag === 'blocked') {
                return false;
            }
        }

        // check() has no return type, so the value may be null and is only added when it is not.
        return $this->check($event->getContext());
    }

    private function check(string $context)
    {
        return $context !== '';
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentNested extends CMSPlugin
{
    /**
     * Validates the item.
     *
     * @param   BeforeSaveEvent  $event  The event.
     *
     * @return void
     */
    public function onContentBeforeSave(BeforeSaveEvent $event): void
    {
        foreach ($event->getItem()->tags as $tag) {
            if ($tag === 'blocked') {
                $event->addResult(false);
                return;
            }
        }
        // check() has no return type, so the value may be null and is only added when it is not.
        $eventResult = $this->check($event->getContext());
        if ($eventResult !== null) {
            $event->addResult($eventResult);
        }
    }

    private function check(string $context)
    {
        return $context !== '';
    }
}

?>
