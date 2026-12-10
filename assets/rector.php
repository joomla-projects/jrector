<?php

declare(strict_types=1);

use Joomla\Rector\Extension\ExtensionTemplateFactory;
use Joomla\Rector\FileSystem\AddedFileCollectorService;
use Joomla\Rector\Joomla3\MVC\ComponentRouterNamespaceRector;
use Joomla\Rector\Joomla3\MVC\ComponentServiceProviderRector;
use Joomla\Rector\Joomla3\MVC\Config\JoomlaLegacyPrefixToNamespace;
use Joomla\Rector\Joomla3\MVC\FileRenameCollectorService;
use Joomla\Rector\Joomla3\MVC\FormFieldsRector;
use Joomla\Rector\Joomla3\MVC\FormRulesRector;
use Joomla\Rector\Joomla3\MVC\HelpersToJ4Rector;
use Joomla\Rector\Joomla3\MVC\HtmlHelpersRector;
use Joomla\Rector\Joomla3\MVC\HtmlViewToBaseHtmlViewRector;
use Joomla\Rector\Joomla3\MVC\JoomlaPostRefactoringClassRenameRector;
use Joomla\Rector\Joomla3\MVC\LegacyMVCToJ4Rector;
use Joomla\Rector\Joomla3\MVC\RenamedClassHandlerService;
use Joomla\Rector\Joomla3\MVC\ViewsTmplMoveRector;
use Joomla\Rector\Joomla3\ViewAssignRefToPropertyRector;
use Joomla\Rector\Joomla4\JimportRector;
use Joomla\Rector\Joomla5\ApplicationInputPropertyRector;
use Joomla\Rector\Joomla5\CurrentUserInterfaceGetUserRector;
use Joomla\Rector\Joomla5\GetDboToGetDatabaseRector;
use Joomla\Rector\Joomla5\HtmlViewGetToModelGetRector;
use Joomla\Rector\Joomla5\LegacyPropertyManagementGetSetRector;
use Joomla\Rector\Joomla5\PluginPropertyToGetterRector;
use Joomla\Rector\Joomla5\PluginSubscriberInterfaceRector;
use Joomla\Rector\Joomla5\TableGetInstanceRector;
use Joomla\Rector\Joomla5\ToolbarHelperToDocumentToolbarRector;
use Joomla\Rector\Joomla5\ViewThisTypehintRector;
use Joomla\Rector\Joomla6\CmsObjectReturnTypeRector;
use Joomla\Rector\Joomla6\HtmlViewExceptionHandlingRector;
use Joomla\Rector\Joomla6\JpathPlatformToJexecRector;
use Joomla\Rector\Joomla6\Module\DispatcherGetLayoutDataRector;
use Joomla\Rector\Joomla6\Module\LegacyModuleToJ6Rector;
use Joomla\Rector\Joomla6\Module\ModuleHelperStaticToHelperFactoryRector;
use Joomla\Rector\Joomla6\Module\ModuleTmplTypehintRector;
use Joomla\Rector\Joomla6\Plugin\AllowLegacyListenersRector;
use Joomla\Rector\Joomla6\Plugin\EventArgumentsToTypedEventRector;
use Joomla\Rector\Joomla6\Plugin\HandlerReturnToEventResultRector;
use Joomla\Rector\Joomla6\Plugin\LegacyHandlerSignatureRector;
use Joomla\Rector\Joomla6\Plugin\PluginServiceProviderRector;
use Joomla\Rector\Joomla6\SetErrorToExceptionRector;
use Joomla\Rector\Joomla6\Template\CountModulesRector;
use Joomla\Rector\Joomla6\Template\DocumentAssetsToWebAssetManagerRector;
use Joomla\Rector\Joomla6\Template\FactoryGetDocumentRector;
use Joomla\Rector\Joomla6\Template\TemplateThisTypehintRector;
use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;

/**
 * Example configuration containing every rule of this repository, grouped by Joomla version and
 * extension type. Each rule has a one-line description of what it does.
 *
 * Every Joomla version is enabled through its set, followed by a commented-out list of the rules
 * that set contains. Do not run all of these at once. Comment out the sets, enable one rule, run
 * Rector, review the diff, commit — then move on to the next rule. See docs/index.md.
 *
 * Once your code base is migrated and clean, the ready-made sets in Joomla\Rector\Set\JoomlaSetList
 * are the convenient way to keep it that way in CI. They are for the second pass, not the first.
 */
return static function (RectorConfig $rectorConfig): void {
    // Paths to refactor — adjust to match your project structure.
    $rectorConfig->paths([__DIR__ . '/src']);

    // Provide Joomla core classes for type inference (read-only; never written to).
    $rectorConfig->autoloadPaths([
        __DIR__ . '/joomla',
    ]);

    /**
     * Start refactoring rules
     */

    // Basic refactorings
    $rectorConfig->sets([
        // Auto-refactor code to at least PHP 8.1 (minimum Joomla 6 version)
        LevelSetList::UP_TO_PHP_81,

        // Use early returns in if-blocks (code quality)
        SetList::EARLY_RETURN,
    ]);

    /**
     * Refactoring rules to optimize code to Joomla 3.10
     */
    $rectorConfig->sets([
        __DIR__ . '/vendor/joomla-projects/jrector/config/sets/joomla3.php',
    ]);

    // The set above contains these rules. To run one of them alone:
    // // Replaces $this->assignRef('key', $value) with $this->key = $value in JView subclasses.
    // $rectorConfig->rule(ViewAssignRefToPropertyRector::class);

    /**
     * Refactoring rules for Joomla 4
     */
    $rectorConfig->sets([
        __DIR__ . '/vendor/joomla-projects/jrector/config/sets/joomla4.php',
    ]);

    // The set above contains this rule and the Joomla 4 class renames of joomla-projects/typehints.
    // To run the rule alone:
    // // Removes jimport('joomla.*') calls that are no longer needed in Joomla 4.
    // $rectorConfig->rule(JimportRector::class);

    /**
     * ---------------------------------------------------------------------------------------
     * Convert component from Joomla 3 to Joomla 4 — DISABLED BY DEFAULT
     * ---------------------------------------------------------------------------------------
     *
     * The rules below convert a Joomla 3 component to the namespaced Joomla 4 structure. Unlike
     * every rule above, they do not only rewrite code: they move and create files, and they need
     * a namespace mapping that is specific to your component. Run them once, deliberately, on a
     * clean working tree — never together with the rules above.
     *
     * Read docs/mvc.md before enabling this block.
     */

    // // Disable parallel processing so RenamedClassHandlerService and FileRenameCollectorService
    // // are only instantiated once and their __destruct() writes are not overwritten by other workers.
    // $rectorConfig->disableParallel();
    //
    // // Services required by the Joomla 3 MVC migration rules.
    // $rectorConfig->singleton(RenamedClassHandlerService::class, static function () {
    //     return new RenamedClassHandlerService(__DIR__);
    // });
    //
    // $rectorConfig->singleton(FileRenameCollectorService::class);
    //
    // // Namespace mapping — adjust the prefix and target namespace to your component.
    // // Add one entry per distinct casing of the legacy prefix (Joomla 3 is case-insensitive).
    // $joomlaNamespaceMaps = [
    //     new JoomlaLegacyPrefixToNamespace('Helloworld', 'Acme\HelloWorld', []),
    // ];
    //
    // // Converts legacy Joomla 3 Helper class names into Joomla 4 namespaced ones.
    // $rectorConfig->ruleWithConfiguration(HelpersToJ4Rector::class, $joomlaNamespaceMaps);
    // // Converts legacy Joomla 3 HTML Helper class names into Joomla 4 namespaced ones.
    // $rectorConfig->ruleWithConfiguration(HtmlHelpersRector::class, $joomlaNamespaceMaps);
    // // Converts legacy Joomla 3 JFormField class names into Joomla 4 namespaced ones.
    // $rectorConfig->ruleWithConfiguration(FormFieldsRector::class, $joomlaNamespaceMaps);
    // // Converts legacy Joomla 3 form rule class names into Joomla 4 namespaced ones.
    // $rectorConfig->ruleWithConfiguration(FormRulesRector::class, $joomlaNamespaceMaps);
    // // Converts models, views, controllers and tables into their namespaced variants.
    // $rectorConfig->ruleWithConfiguration(LegacyMVCToJ4Rector::class, $joomlaNamespaceMaps);
    // // Registers view layouts so they are moved from views/<view>/tmpl/ to tmpl/<view>/.
    // $rectorConfig->rule(ViewsTmplMoveRector::class);
    // // Imports Joomla\CMS\MVC\View\HtmlView as BaseHtmlView to avoid a name collision later.
    // $rectorConfig->rule(HtmlViewToBaseHtmlViewRector::class);
    // // Namespaces the component router and moves it to src/Service/Router.php.
    // $rectorConfig->ruleWithConfiguration(ComponentRouterNamespaceRector::class, $joomlaNamespaceMaps);
    //
    // // Creates services/provider.php and src/Extension/<Name>Component.php. Needs the
    // // AddedFileCollectorService, which actually writes the generated files.
    // $rectorConfig->singleton(AddedFileCollectorService::class);
    // $rectorConfig->singleton(ExtensionTemplateFactory::class);
    // $rectorConfig->ruleWithConfiguration(ComponentServiceProviderRector::class, $joomlaNamespaceMaps);
    //
    // // Second run, AFTER executing the generated rename.php: disable the rules above (keep the
    // // services) and enable only this one. Renames the legacy classes recorded in _classmap.json
    // // everywhere, including the PHPDoc blocks the rules above leave untouched.
    // $rectorConfig->rule(JoomlaPostRefactoringClassRenameRector::class);

    /**
     * ---------------------------------------------------------------------------------------
     */

    /**
     * Refactoring rules for Joomla 5
     */
    $rectorConfig->sets([
        __DIR__ . '/vendor/joomla-projects/jrector/config/sets/joomla5.php',
    ]);

    // The set above contains these rules and the Joomla 5 class renames of joomla-projects/typehints.
    // To run one of the rules alone:
    // // Replaces $app->input with $app->getInput() where $app comes from getApplication().
    // $rectorConfig->rule(ApplicationInputPropertyRector::class);
    // // Replaces Factory::getUser() with $this->getCurrentUser() in CurrentUserInterface classes.
    // $rectorConfig->rule(CurrentUserInterfaceGetUserRector::class);
    // // Replaces getDbo() calls with getDatabase() in classes using the DatabaseAwareTrait.
    // $rectorConfig->rule(GetDboToGetDatabaseRector::class);
    // // Replaces $this->get('Items') with $model->getItems() in HtmlView classes and adds @var.
    // $rectorConfig->rule(HtmlViewGetToModelGetRector::class);
    // // Replaces $this->get()/set() with direct property access in LegacyPropertyManagementTrait users.
    // $rectorConfig->rule(LegacyPropertyManagementGetSetRector::class);
    // // Replaces Table::getInstance() with direct class instantiation.
    // $rectorConfig->rule(TableGetInstanceRector::class);
    // // Replaces ToolbarHelper::x() static calls with $toolbar->x() in DocumentAwareInterface classes.
    // $rectorConfig->rule(ToolbarHelperToDocumentToolbarRector::class);
    // // Adds a /** @var ViewClass $this */ doc comment to view template files in tmpl directories.
    // $rectorConfig->rule(ViewThisTypehintRector::class);
    // // Replaces $this->app / $this->db with getApplication() / getDatabase() in CMSPlugin subclasses.
    // $rectorConfig->rule(PluginPropertyToGetterRector::class);
    // // Adds SubscriberInterface and getSubscribedEvents() to CMSPlugin subclasses whose handlers
    // // already take an event object (see the Joomla 6 plugin rules below).
    // $rectorConfig->rule(PluginSubscriberInterfaceRector::class);

    // To resolve component-specific table classes, register TableGetInstanceRector with its
    // component namespace instead of the plain rule() call in the above set:
    // $rectorConfig->ruleWithConfiguration(TableGetInstanceRector::class, [
    //     TableGetInstanceRector::COMPONENT_NAMESPACE => 'Acme\\Component\\Example',
    // ]);

    /**
     * Refactoring rules for Joomla 6
     */
    $rectorConfig->sets([
        __DIR__ . '/vendor/joomla-projects/jrector/config/sets/joomla6.php',
    ]);

    // The set above contains these rules and the Joomla 6 class renames of joomla-projects/typehints.
    // To run one of the rules alone:
    // // Replaces CMSObject with stdClass in return type hints and @return PHPDoc tags.
    // $rectorConfig->rule(CmsObjectReturnTypeRector::class);
    // // Adds $model->setUseException(true) after $this->getModel() and removes getErrors() if-blocks.
    // $rectorConfig->rule(HtmlViewExceptionHandlingRector::class);
    // // Replaces $this->setError('msg') followed by return false with throw new \Exception('msg').
    // $rectorConfig->rule(SetErrorToExceptionRector::class);
    // // Replaces the JPATH_PLATFORM direct access guard with _JEXEC.
    // $rectorConfig->rule(JpathPlatformToJexecRector::class);
    //
    // // Plugins (config/sets/joomla6-plugins.php), in this order:
    // // Converts a legacy handler signature to the typed event object signature.
    // $rectorConfig->rule(LegacyHandlerSignatureRector::class);
    // // Replaces positional and named event argument access with the typed getters of the event class.
    // $rectorConfig->rule(EventArgumentsToTypedEventRector::class);
    // // Writes a handler return value into the event result instead of returning it.
    // $rectorConfig->rule(HandlerReturnToEventResultRector::class);
    // // Removes the deprecated $allowLegacyListeners property from subscriber plugins.
    // $rectorConfig->rule(AllowLegacyListenersRector::class);
    //
    // // Modules (config/sets/joomla6-modules.php):
    // // Converts a hand written module dispatch() method into getLayoutData().
    // $rectorConfig->rule(DispatcherGetLayoutDataRector::class);
    // // Replaces static module helper calls with the HelperFactory and de-statics the helper.
    // $rectorConfig->rule(ModuleHelperStaticToHelperFactoryRector::class);
    // // Adds @var annotations for the standard layout variables to module template files.
    // $rectorConfig->rule(ModuleTmplTypehintRector::class);
    //
    // // Templates (config/sets/joomla6-templates.php):
    // // Splits countModules() condition strings into individual calls.
    // $rectorConfig->rule(CountModulesRector::class);
    // // Replaces direct document asset calls with the WebAssetManager.
    // $rectorConfig->rule(DocumentAssetsToWebAssetManagerRector::class);
    // // Replaces Factory::getDocument() with the getter that fits the context.
    // $rectorConfig->rule(FactoryGetDocumentRector::class);
    // // Adds the @var $this annotation to Joomla template files.
    // $rectorConfig->rule(TemplateThisTypehintRector::class);

    // Also flag other JPATH_PLATFORM usages (path expressions) with a TODO comment:
    // $rectorConfig->ruleWithConfiguration(JpathPlatformToJexecRector::class, [
    //     JpathPlatformToJexecRector::MARK_OTHER_USAGES => true,
    // ]);

    // Plugins
    // // The built-in event maps only cover the Joomla core events. If your extension defines its
    // // own events, register the rules with them instead of the plain rule() calls of the set.
    // // LegacyHandlerSignatureRector needs both maps: without the event name map the handler of
    // // a custom event is never resolved to its event class.
    // $rectorConfig->ruleWithConfiguration(LegacyHandlerSignatureRector::class, [
    //     LegacyHandlerSignatureRector::EVENT_ARGUMENT_MAP => [
    //         \Acme\Event\MyCustomEvent::class => ['context', 'item'],
    //     ],
    //     LegacyHandlerSignatureRector::EVENT_NAME_MAP => [
    //         'onAcmeSomething' => \Acme\Event\MyCustomEvent::class,
    //     ],
    // ]);
    // $rectorConfig->ruleWithConfiguration(EventArgumentsToTypedEventRector::class, [
    //     EventArgumentsToTypedEventRector::EVENT_ARGUMENT_MAP => [
    //         \Acme\Event\MyCustomEvent::class => ['context', 'item'],
    //     ],
    // ]);

    // // AllowLegacyListenersRector removes the deprecated property by default. To keep it and only
    // // force it to false instead:
    // $rectorConfig->ruleWithConfiguration(AllowLegacyListenersRector::class, [
    //     AllowLegacyListenersRector::MODE => AllowLegacyListenersRector::MODE_SET_FALSE,
    // ]);

    // Modules
    // Extra layout variables your module passes to its templates:
    // $rectorConfig->ruleWithConfiguration(ModuleTmplTypehintRector::class, [
    //     ModuleTmplTypehintRector::EXTRA_VARIABLES => ['items' => '\\stdClass[]'],
    // ]);

    // Templates
    // The generated calls keep the old default counting. Pass true as the second argument
    // instead, i.e. count only modules that actually render content:
    // $rectorConfig->ruleWithConfiguration(CountModulesRector::class, [
    //     CountModulesRector::WITH_CONTENT_ONLY => true,
    // ]);

    // Prefix every derived web asset name, e.g. with your vendor:
    // $rectorConfig->ruleWithConfiguration(DocumentAssetsToWebAssetManagerRector::class, [
    //    DocumentAssetsToWebAssetManagerRector::ASSET_NAME_PREFIX => 'acme.',
    // ]);


    /**
     * ---------------------------------------------------------------------------------------
     * Structural plugin and module rules — DISABLED BY DEFAULT
     * ---------------------------------------------------------------------------------------
     *
     * These move and create files, exactly like the Joomla3\MVC block further up. They need
     * a vendor namespace, which is never guessed, and the services that write the results:
     * FileRenameCollectorService produces rename.php, AddedFileCollectorService creates the
     * generated services/provider.php files.
     *
     * Run them once, deliberately, on a clean working tree, then execute the generated
     * rename.php. Read docs/rules.md before enabling this block.
     */

    // $rectorConfig->disableParallel();
    // $rectorConfig->singleton(FileRenameCollectorService::class);
    // $rectorConfig->singleton(AddedFileCollectorService::class);
    // $rectorConfig->singleton(ExtensionTemplateFactory::class);
    //
    // // Converts a legacy module to the namespaced structure with a service provider.
    // $rectorConfig->ruleWithConfiguration(LegacyModuleToJ6Rector::class, [
    //     LegacyModuleToJ6Rector::VENDOR_NAMESPACE => 'Acme',
    // ]);
    //
    // // Converts a legacy single file plugin to the namespaced structure with a provider.
    // $rectorConfig->ruleWithConfiguration(PluginServiceProviderRector::class, [
    //     PluginServiceProviderRector::VENDOR_NAMESPACE => 'Acme',
    // ]);

    /**
     * ---------------------------------------------------------------------------------------
     */

    // Shorten FQCNs to short names and insert use statements.
    // CAUTION: classes with the same short name in your code and in the Joomla core
    // (e.g. HtmlView) will cause fatal conflicts — resolve all ambiguities first.
    $rectorConfig->importNames();
    $rectorConfig->importShortClasses(false);

    /**
     * End refactoring rules
     */
};
