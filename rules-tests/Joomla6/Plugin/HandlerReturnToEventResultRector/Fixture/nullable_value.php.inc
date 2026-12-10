<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentNullableValue extends CMSPlugin
{
    public function onContentBeforeSave(BeforeSaveEvent $event)
    {
        if ($event->getIsNew()) {
            return $this->validate($event->getContext());
        }

        $result = $this->isAllowed();

        if ($result) {
            return $this->validate('other');
        }

        $flag = $this->maybe();

        return $flag;
    }

    private function validate(string $context): ?bool
    {
        return $context === '' ? null : true;
    }

    private function isAllowed(): bool
    {
        return true;
    }

    private function maybe(): ?bool
    {
        return null;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentNullableValue extends CMSPlugin
{
    public function onContentBeforeSave(BeforeSaveEvent $event): void
    {
        if ($event->getIsNew()) {
            $eventResult = $this->validate($event->getContext());
            if ($eventResult !== null) {
                $event->addResult($eventResult);
            }
            return;
        }

        $result = $this->isAllowed();

        if ($result) {
            $eventResult = $this->validate('other');
            if ($eventResult !== null) {
                $event->addResult($eventResult);
            }
            return;
        }

        $flag = $this->maybe();

        if ($flag !== null) {
            $event->addResult($flag);
        }
    }

    private function validate(string $context): ?bool
    {
        return $context === '' ? null : true;
    }

    private function isAllowed(): bool
    {
        return true;
    }

    private function maybe(): ?bool
    {
        return null;
    }
}

?>
