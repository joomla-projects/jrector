<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;

class PlgContentPriority extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'    => ['handlePrepare', Priority::HIGH],
            'onContentAfterTitle' => ['handleTitle'],
        ];
    }

    public function handlePrepare($context, $article)
    {
        $article->text .= $context;
    }

    public function handleTitle($context, $article)
    {
        $article->title .= $context;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;

class PlgContentPriority extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'    => ['handlePrepare', Priority::HIGH],
            'onContentAfterTitle' => ['handleTitle'],
        ];
    }

    public function handlePrepare(\Joomla\CMS\Event\Content\ContentPrepareEvent $event): void
    {
        $context = $event->getContext();
        $article = $event->getItem();
        $article->text .= $context;
    }

    public function handleTitle(\Joomla\CMS\Event\Content\AfterTitleEvent $event): void
    {
        $context = $event->getContext();
        $article = $event->getItem();
        $article->title .= $context;
    }
}

?>
