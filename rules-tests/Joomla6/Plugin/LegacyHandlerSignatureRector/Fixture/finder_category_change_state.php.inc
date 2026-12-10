<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgFinderCategoryState extends CMSPlugin
{
    public function onFinderCategoryChangeState($extension, $pks, $value)
    {
        $this->reindex($extension, $pks, $value);
    }

    private function reindex($extension, $pks, $value)
    {
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgFinderCategoryState extends CMSPlugin
{
    public function onFinderCategoryChangeState(\Joomla\CMS\Event\Finder\AfterCategoryChangeStateEvent $event): void
    {
        $extension = $event->getContext();
        $pks = $event->getPks();
        $value = $event->getValue();
        $this->reindex($extension, $pks, $value);
    }

    private function reindex($extension, $pks, $value)
    {
    }
}

?>
