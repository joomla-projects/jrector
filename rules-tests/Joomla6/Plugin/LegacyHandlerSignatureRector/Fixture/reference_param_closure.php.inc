<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReferenceClosure extends CMSPlugin
{
    public function onContentPrepare($context, &$article)
    {
        // Assignments inside closures and arrow functions do not touch the parameter.
        $callback = function ($article) {
            $article = 'local';
        };
        $other = fn ($article) => $article = 'local';
        $this->inspect($article);
        $article->text .= $context;
    }

    private function inspect($value)
    {
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReferenceClosure extends CMSPlugin
{
    public function onContentPrepare(\Joomla\CMS\Event\Content\ContentPrepareEvent $event): void
    {
        $context = $event->getContext();
        $article = $event->getItem();
        // Assignments inside closures and arrow functions do not touch the parameter.
        $callback = function ($article) {
            $article = 'local';
        };
        $other = fn ($article) => $article = 'local';
        $this->inspect($article);
        $article->text .= $context;
    }

    private function inspect($value)
    {
    }
}

?>
