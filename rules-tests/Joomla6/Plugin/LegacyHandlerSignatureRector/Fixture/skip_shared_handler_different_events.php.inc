<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

class PlgContentSharedDifferent extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentAfterSave'   => 'handleChange',
            'onContentAfterDelete' => 'handleChange',
            'onContentPrepare'     => 'handleUnknown',
            'onSomethingMadeUp'    => 'handleUnknown',
        ];
    }

    // AfterSaveEvent and AfterDeleteEvent only share ModelEvent, which has no argument list.
    public function handleChange($context, $item)
    {
        $this->clear($context, $item);
    }

    // One of the subscribed events cannot be resolved.
    public function handleUnknown($context, $item)
    {
        $this->clear($context, $item);
    }

    private function clear($context, $item)
    {
    }
}
