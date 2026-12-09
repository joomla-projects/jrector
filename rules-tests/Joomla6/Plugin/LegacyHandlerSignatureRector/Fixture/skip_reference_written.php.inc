<?php

namespace Joomla\Rector\Tests\Joomla6\Plugin\LegacyHandlerSignatureRector\Fixture;

use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentReferenceWritten extends CMSPlugin
{
    public function onContentPrepare($context, &$article)
    {
        $article .= 'appended';
    }

    public function onContentAfterTitle($context, &$article)
    {
        [$article] = ['replaced'];
    }

    public function onContentAfterDisplay($context, &$article)
    {
        $article++;
    }

    public function onContentBeforeDisplay($context, &$article)
    {
        foreach ([1, 2] as $article) {
        }
    }

    public function onContentBeforeSave($context, &$article)
    {
        $callback = function () use (&$article) {
            $article = 'replaced';
        };
    }

    public function onContentAfterSave($context, &$article)
    {
        preg_match('/x/', $context, $article);
    }

    public function onContentBeforeDelete($context, &$article)
    {
        $this->replace($article);
    }

    public function onContentAfterDelete($context, &$article)
    {
        unset($article);
    }

    private function replace(&$value)
    {
        $value = null;
    }
}
