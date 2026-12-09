<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgUserEventVariable extends CMSPlugin
{
    /**
     * @param   array  $user     The user.
     * @param   array  $options  The options.
     */
    public function onUserLogin($user, $options = [])
    {
        $event = 'login';
        $this->log($event, $user, $options);
    }

    public function onContentPrepare($event, $article)
    {
        $eventObject = 'taken';
        $article->text .= $event . $eventObject;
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

class PlgUserEventVariable extends CMSPlugin
{
    /**
     * @param   \Joomla\CMS\Event\User\LoginEvent  $eventObject  The event.
     */
    public function onUserLogin(\Joomla\CMS\Event\User\LoginEvent $eventObject): void
    {
        $user = $eventObject->getAuthenticationResponse();
        $options = $eventObject->getOptions();
        $event = 'login';
        $this->log($event, $user, $options);
    }

    public function onContentPrepare(\Joomla\CMS\Event\Content\ContentPrepareEvent $eventObject2): void
    {
        $event = $eventObject2->getContext();
        $article = $eventObject2->getItem();
        $eventObject = 'taken';
        $article->text .= $event . $eventObject;
    }

    private function log(...$values)
    {
    }
}

?>
