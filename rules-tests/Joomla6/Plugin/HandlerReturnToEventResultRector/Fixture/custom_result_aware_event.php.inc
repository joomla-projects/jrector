<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Acme\Component\Shop\Event\OrderEvent;
use Acme\Component\Shop\Event\NotifyEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgShopOrder extends CMSPlugin
{
    // Configured with resultAware => true.
    public function onShopOrder(OrderEvent $event)
    {
        return true;
    }

    // Configured without resultAware, so it stays unchanged.
    public function onShopNotify(NotifyEvent $event)
    {
        return true;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\HandlerReturnToEventResultRector\Fixture;

use Acme\Component\Shop\Event\OrderEvent;
use Acme\Component\Shop\Event\NotifyEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgShopOrder extends CMSPlugin
{
    // Configured with resultAware => true.
    public function onShopOrder(OrderEvent $event): void
    {
        $event->addResult(true);
    }

    // Configured without resultAware, so it stays unchanged.
    public function onShopNotify(NotifyEvent $event)
    {
        return true;
    }
}

?>
