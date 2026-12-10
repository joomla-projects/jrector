<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Set
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

use Joomla\Rector\Joomla6\Plugin\AllowLegacyListenersRector;
use Joomla\Rector\Joomla6\Plugin\EventArgumentsToTypedEventRector;
use Joomla\Rector\Joomla6\Plugin\HandlerReturnToEventResultRector;
use Joomla\Rector\Joomla6\Plugin\LegacyHandlerSignatureRector;
use Joomla\Rector\Joomla6\Plugin\PluginServiceProviderRector;
use Rector\Config\RectorConfig;

/**
 * Joomla 6 rules that only concern plugins.
 *
 * The order below is the order these rules should run in:
 *
 *   1. LegacyHandlerSignatureRector    — gives the handlers an event parameter.
 *   2. EventArgumentsToTypedEventRector— rewrites argument access inside the handlers.
 *   3. HandlerReturnToEventResultRector— moves return values into the event result.
 *   4. AllowLegacyListenersRector      — drops the then dead legacy listener property.
 *
 * Steps 1 and 2 depend on each other: the argument rule only touches handlers that already have
 * a typed event parameter, which is exactly what the signature rule produces.
 *
 * PluginSubscriberInterfaceRector (Joomla 5 set) is not part of this set. It only converts a plugin
 * to SubscriberInterface once all of its handlers take an event object, i.e. after the rules above
 * have run. Run it in the same Rector run (JOOMLA_6 together with JOOMLA_5, or UP_TO_JOOMLA_6):
 * Rector re-runs all rules on a changed file until it is stable, so a legacy plugin is converted
 * completely in one go.
 *
 * The built-in maps only cover the core events. If your extension defines its own events, register
 * the rules separately instead:
 *   - LegacyHandlerSignatureRector with `event_name_map` (event name => event class) AND
 *     `event_argument_map` (event class => argument names). Without the name map the handler of
 *     a custom event is never resolved to its event class and stays untouched.
 *   - EventArgumentsToTypedEventRector and HandlerReturnToEventResultRector with the same
 *     `event_argument_map`.
 */
return static function (RectorConfig $rectorConfig): void {
    // Converts a legacy handler signature to the typed event object signature.
    $rectorConfig->rule(LegacyHandlerSignatureRector::class);
    // Replaces positional and named event argument access with the typed getters of the event class.
    $rectorConfig->rule(EventArgumentsToTypedEventRector::class);
    // Writes a handler return value into the event result instead of returning it.
    $rectorConfig->rule(HandlerReturnToEventResultRector::class);
    // Removes the deprecated $allowLegacyListeners property from subscriber plugins.
    $rectorConfig->rule(AllowLegacyListenersRector::class);

    // Structural: needs a vendor namespace, so it is registered by the user, not here.
    // $rectorConfig->ruleWithConfiguration(PluginServiceProviderRector::class, [
    //     PluginServiceProviderRector::VENDOR_NAMESPACE => "Acme",
    // ]);
};
