<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

class PlgContentSharedHandler extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave' => 'handleSave',
            'onContentAfterSave'  => 'handleSave',
            'onUserLogin'         => 'onContentPrepare',
        ];
    }

    // Both events extend Model\SaveEvent, which has the same arguments.
    public function handleSave($context, $item, $isNew)
    {
        $this->log($context, $item, $isNew);
    }

    // Subscribed to onUserLogin only, despite its name.
    public function onContentPrepare($user, $options)
    {
        $this->log($user, $options);
    }

    private function log(...$values)
    {
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

class PlgContentSharedHandler extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave' => 'handleSave',
            'onContentAfterSave'  => 'handleSave',
            'onUserLogin'         => 'onContentPrepare',
        ];
    }

    // Both events extend Model\SaveEvent, which has the same arguments.
    public function handleSave(\Joomla\CMS\Event\Model\SaveEvent $event): void
    {
        $context = $event->getContext();
        $item = $event->getItem();
        $isNew = $event->getIsNew();
        $this->log($context, $item, $isNew);
    }

    // Subscribed to onUserLogin only, despite its name.
    public function onContentPrepare(\Joomla\CMS\Event\User\LoginEvent $event): void
    {
        $user = $event->getAuthenticationResponse();
        $options = $event->getOptions();
        $this->log($user, $options);
    }

    private function log(...$values)
    {
    }
}

?>
