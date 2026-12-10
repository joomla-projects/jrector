<?php

/**
 * Minimal stub, so the rules can be tested without requiring a real Joomla installation.
 */

declare(strict_types=1);

namespace Joomla\CMS\MVC\View;

use Joomla\CMS\Document\DocumentAwareInterface;
use Joomla\CMS\Object\LegacyPropertyManagementTrait;

abstract class AbstractView implements DocumentAwareInterface
{
    use LegacyPropertyManagementTrait {
        get as private legacyGet;
    }

    /**
     * @var  \Joomla\CMS\Document\Document
     */
    public $document;

    /**
     * Like the real AbstractView, get() is overridden to proxy to the model.
     */
    public function get($property, $default = null)
    {
        return null;
    }

    public function setDocument($document)
    {
    }

    public function getModel($name = null)
    {
        return null;
    }
}
