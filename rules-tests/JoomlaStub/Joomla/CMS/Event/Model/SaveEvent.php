<?php

/**
 * Minimal stub of the Joomla model event hierarchy, so the common event class of a handler that
 * is subscribed to several events can be resolved through reflection in the tests.
 */

declare(strict_types=1);

namespace Joomla\CMS\Event\Model;

abstract class SaveEvent extends ModelEvent
{
}
