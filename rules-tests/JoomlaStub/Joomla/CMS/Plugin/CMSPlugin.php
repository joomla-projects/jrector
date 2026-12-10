<?php

/**
 * Minimal stub of the Joomla CMS plugin base class, so the reflection path of the rule can be
 * tested without requiring a real Joomla installation.
 */

declare(strict_types=1);

namespace Joomla\CMS\Plugin;

abstract class CMSPlugin
{
    protected $allowLegacyListeners = true;

    /**
     * Like the real class (J4.2+), CMSPlugin has no $app or $db property: the application is kept
     * privately and only exposed through getApplication(), which returns null unless setApplication()
     * was called. There is no getDatabase(); that comes from Joomla\Database\DatabaseAwareTrait.
     */
    private $application;

    protected function getApplication(): ?object
    {
        return $this->application;
    }

    public function setApplication(object $application): void
    {
        $this->application = $application;
    }
}
