# Joomla 5 rules

Rules that bring code up to Joomla 5.

Back to the [rule index](../rules.md).

- [ApplicationInputPropertyRector](#applicationinputpropertyrector)
- [CurrentUserInterfaceGetUserRector](#currentuserinterfacegetuserrector)
- [GetDboToGetDatabaseRector](#getdbotogetdatabaserector)
- [HtmlViewGetToModelGetRector](#htmlviewgettomodelgetrector)
- [LegacyPropertyManagementGetSetRector](#legacypropertymanagementgetsetrector)
- [PluginPropertyToGetterRector](#pluginpropertytogetterrector)
- [PluginSubscriberInterfaceRector](#pluginsubscriberinterfacerector)
- [TableGetInstanceRector](#tablegetinstancerector)
- [ToolbarHelperToDocumentToolbarRector](#toolbarhelpertodocumenttoolbarrector)
- [ViewThisTypehintRector](#viewthistypehintrector)

---

## ApplicationInputPropertyRector

**Class:** `Joomla\Rector\Joomla5\ApplicationInputPropertyRector`

Replaces `->input` with `->getInput()` on application objects, i.e. on:

- a direct call to one of `Factory::getApplication()`, `JFactory::getApplication()`, `\Joomla\CMS\Factory::getApplication()` or `$this->getApplication()` (e.g. `Factory::getApplication()->input->get('id')`)
- a variable assigned from one of these calls in the same method or function body
- any expression whose resolved type is a Joomla application class or interface (`CMSApplicationInterface`, `CMSApplication`, `SiteApplication`, `AdministratorApplication`, `WebApplicationInterface`, the legacy `JApplication*` aliases, …), e.g. `$this->app` when the property is typed or documented as `CMSApplication`

Variable tracking is scoped per method or function body, so the variable name (`$app`, `$application`, etc.) can be anything.

In Joomla 4 and earlier the `$input` property was publicly accessible on application objects. Joomla 5 formalises access through the `getInput()` method. Direct property access still works due to backward compatibility, but using the method is the current best practice and required for forward compatibility.

### Before / After

`Factory::getApplication()` and `JFactory::getApplication()`:

```php
// Before
class MyController extends BaseController
{
    public function execute(string $task): void
    {
        $app   = Factory::getApplication();
        $name  = $app->input->get('name', '', 'string');
        $input = $app->input;
    }

    public function save(): void
    {
        $app  = JFactory::getApplication();
        $data = $app->input->getArray();
    }
}
```

```php
// After
class MyController extends BaseController
{
    public function execute(string $task): void
    {
        $app   = Factory::getApplication();
        $name  = $app->getInput()->get('name', '', 'string');
        $input = $app->getInput();
    }

    public function save(): void
    {
        $app  = JFactory::getApplication();
        $data = $app->getInput()->getArray();
    }
}
```

`$this->getApplication()` (common in controllers, modules, and plugins):

```php
// Before
class MyPlugin extends CMSPlugin
{
    public function onContentPrepare(): void
    {
        $app   = $this->getApplication();
        $name  = $app->input->get('name', '', 'string');
        $input = $app->input;
    }
}
```

```php
// After
class MyPlugin extends CMSPlugin
{
    public function onContentPrepare(): void
    {
        $app   = $this->getApplication();
        $name  = $app->getInput()->get('name', '', 'string');
        $input = $app->getInput();
    }
}
```

Chained access is handled correctly — `$app->input->get(...)` becomes `$app->getInput()->get(...)`.

### What is NOT changed

- `->input` on expressions that are neither a recognised `getApplication()` call, nor a variable assigned from one in the same method or function body, nor typed as an application (e.g. `$this->input` in controllers and models, or an untyped `$this->app`).
- Write accesses, because a method call cannot be written to: assignment targets (including `list()`/`[]` destructuring and `foreach` targets), reference assignments, `++`/`--`, `isset()`, `unset()` and by-reference arguments. E.g. `isset($app->input)` and `$app->input = $input` stay as they are.

### Configuration

The rule requires no configuration parameters.

```php
// rector.php
use Joomla\Rector\Joomla5\ApplicationInputPropertyRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(ApplicationInputPropertyRector::class);
};
```

---

## CurrentUserInterfaceGetUserRector

**Class:** `Joomla\Rector\Joomla5\CurrentUserInterfaceGetUserRector`

Replaces `Factory::getUser()` and `JFactory::getUser()` calls with `$this->getCurrentUser()` in classes that implement `\Joomla\CMS\User\CurrentUserInterface` — either directly in the `implements` list or through inheritance from a Joomla core class such as `BaseDatabaseModel` or `BaseController`.

The rule checks for direct implementation first (AST-only, no reflection). For inherited implementations it falls back to PHPStan's `ReflectionProvider`, which requires the Joomla class hierarchy to be available via `autoloadPaths()`.

### Before / After

```php
// Before — direct implementation
class ExampleController implements \Joomla\CMS\User\CurrentUserInterface
{
    public function isAllowed(): bool
    {
        $user = Factory::getUser();
        return $user->authorise('core.edit', 'com_example');
    }
}
```

```php
// After
class ExampleController implements \Joomla\CMS\User\CurrentUserInterface
{
    public function isAllowed(): bool
    {
        $user = $this->getCurrentUser();
        return $user->authorise('core.edit', 'com_example');
    }
}
```

Both `Factory::getUser()` and `JFactory::getUser()` (including the FQN `\Joomla\CMS\Factory::getUser()`) are replaced. Calls with arguments are left untouched.

Inherited implementation is also detected when the Joomla sources are available:

```php
// Before — inherits CurrentUserInterface from BaseDatabaseModel
class ExampleModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function isAllowed(): bool
    {
        $user1 = Factory::getUser();
        $user2 = JFactory::getUser();
        return $user1->authorise('core.edit', 'com_example');
    }
}
```

```php
// After
class ExampleModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function isAllowed(): bool
    {
        $user1 = $this->getCurrentUser();
        $user2 = $this->getCurrentUser();
        return $user1->authorise('core.edit', 'com_example');
    }
}
```

### Configuration

The rule requires no configuration parameters. To enable detection through inherited implementations, point `autoloadPaths()` to the Joomla source or to the generated stubs:

```php
// rector.php
use Joomla\Rector\Joomla5\CurrentUserInterfaceGetUserRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(CurrentUserInterfaceGetUserRector::class);

    // Required for detection through inheritance
    $rectorConfig->autoloadPaths([
        __DIR__ . '/stubs/src',
        __DIR__ . '/stubs/vendor/joomla',
    ]);
};
```

---

## GetDboToGetDatabaseRector

**Class:** `Joomla\Rector\Joomla5\GetDboToGetDatabaseRector`

Replaces deprecated `getDbo()` calls with `getDatabase()` in classes that use `\Joomla\Database\DatabaseAwareTrait` — either directly or through a parent class such as `BaseDatabaseModel`. All three call forms are rewritten:

| Before | After |
|---|---|
| `$this->getDbo()` | `$this->getDatabase()` |
| `Factory::getDbo()` | `$this->getDatabase()` |
| `JFactory::getDbo()` | `$this->getDatabase()` |

Calls are left untouched where `$this->getDatabase()` would be invalid or fail: static methods, `static` closures and arrow functions, nested functions, anonymous classes (where `$this` is a different object), and constructors (the database is not injected yet at that point, e.g. `parent::__construct('#__example', 'id', Factory::getDbo())` in a `Table` subclass).

The rule uses PHPStan's `ReflectionProvider` with `getTraits(true)` to detect trait usage across the full inheritance chain, so the Joomla class hierarchy must be available via `autoloadPaths()`.

### Before / After

```php
// Before
class ExampleModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function getItems(): array
    {
        $db1 = $this->getDbo();
        $db2 = Factory::getDbo();

        return $db1->loadObjectList();
    }
}
```

```php
// After
class ExampleModel extends \Joomla\CMS\MVC\Model\BaseDatabaseModel
{
    public function getItems(): array
    {
        $db1 = $this->getDatabase();
        $db2 = $this->getDatabase();

        return $db1->loadObjectList();
    }
}
```

### Configuration

The rule requires no configuration parameters. `autoloadPaths()` is required to detect trait usage through parent classes:

```php
// rector.php
use Joomla\Rector\Joomla5\GetDboToGetDatabaseRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(GetDboToGetDatabaseRector::class);

    $rectorConfig->autoloadPaths([
        __DIR__ . '/stubs/src',
        __DIR__ . '/stubs/vendor/joomla',
    ]);
};
```

---

## HtmlViewGetToModelGetRector

**Class:** `Joomla\Rector\Joomla5\HtmlViewGetToModelGetRector`

Replaces `$this->get('Foo')` calls inside Joomla `HtmlView` classes with the equivalent direct model getter `$model->getFoo()`. If the method does not already have a `$model` variable, the rule prepends `$model = $this->getModel()` once at the top of the method.

When the class follows the Joomla 4 MVC namespace convention (`...\View\<Name>\HtmlView`), the rule additionally adds a `/** @var \...\Model\<Name>Model $model */` typehint comment above the `$model = $this->getModel()` line. The model FQN is derived automatically by replacing `\View\` with `\Model\`, removing the `\HtmlView` class name, and appending `Model`.

The rule only applies to classes whose short name is exactly `HtmlView`. Other classes that happen to call `$this->get()` are left untouched.

### Before / After

With namespace (comment is generated automatically):

```php
// Before
namespace Acme\Component\Example\Site\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $items      = $this->get('Items');
        $pagination = $this->get('Pagination');
    }
}
```

```php
// After
namespace Acme\Component\Example\Site\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        /** @var \Acme\Component\Example\Site\Model\ArticlesModel $model */
        $model      = $this->getModel();
        $items      = $model->getItems();
        $pagination = $model->getPagination();
    }
}
```

When `$model = $this->getModel()` is already present in the method, only the comment is added and the `$this->get()` calls are replaced — no duplicate assignment:

```php
// Before
namespace Acme\Component\Example\Site\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();
        $items = $this->get('Items');
    }
}
```

```php
// After
namespace Acme\Component\Example\Site\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        /** @var \Acme\Component\Example\Site\Model\ArticlesModel $model */
        $model = $this->getModel();
        $items = $model->getItems();
    }
}
```

Without namespace the `@var` comment is omitted (model FQN cannot be derived).

### Configuration

The rule requires no configuration parameters.

```php
// rector.php
use Joomla\Rector\Joomla5\HtmlViewGetToModelGetRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(HtmlViewGetToModelGetRector::class);
};
```

---

## LegacyPropertyManagementGetSetRector

**Class:** `Joomla\Rector\Joomla5\LegacyPropertyManagementGetSetRector`

Replaces `$this->get('key', $default)` and `$this->set('key', $value)` calls with direct property access in classes that use `\Joomla\CMS\Object\LegacyPropertyManagementTrait`.

The `LegacyPropertyManagementTrait` provided `get()` / `set()` accessors as a compatibility layer for the old `CMSObject` property API. In modern Joomla code the properties are accessed directly, which is clearer and more performant.

| Before | After |
|---|---|
| `$this->get('key', $default)` | `$this->key ?? $default` |
| `$this->get('key')` | `$this->key ?? null` |
| `$this->set('key', $value)` | `$this->key = $value` |
| `$this->get('list.limit')` | `$this->{'list.limit'} ?? null` |

The rule applies to any class that uses `LegacyPropertyManagementTrait` directly or inherits it from a parent class. Direct trait usage is detected from the AST; inherited usage is resolved via PHPStan's `ReflectionProvider`, which requires `autoloadPaths()`.

### Before / After

Class with direct trait use:

```php
// Before
use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class ExampleView
{
    use LegacyPropertyManagementTrait;

    public function display(): void
    {
        $title  = $this->get('title', '');
        $limit  = $this->get('limit', $this->getDefaultLimit());
        $active = $this->get('active');

        $this->set('active', true);
        $this->set('title', 'New Title');
    }
}
```

```php
// After
use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class ExampleView
{
    use LegacyPropertyManagementTrait;

    public function display(): void
    {
        $title  = $this->title ?? '';
        $limit  = $this->limit ?? $this->getDefaultLimit();
        $active = $this->active ?? null;

        $this->active = true;
        $this->title = 'New Title';
    }
}
```

The default value for `->get()` is passed through unchanged — variables, method calls, and array literals are all preserved.

### What is NOT changed

- Calls where the first argument is not a string literal (dynamic keys cannot be safely converted to a property access).
- `$this->set('key')` calls with only one argument are left untouched (no value to assign).
- Classes that do not use `LegacyPropertyManagementTrait` (directly or via inheritance) are skipped entirely.
- `get()` / `set()` calls when the class or a parent overrides that method instead of using the trait's implementation. In particular `AbstractView` overrides `get()` to proxy to the model, so `$this->get('Items')` in views is left alone (see `HtmlViewGetToModelGetRector`); `set()` in views is still converted.
- `$this->set()` calls whose return value is used (e.g. `$old = $this->set('foo', 1)`): the trait's `set()` returns the previous value, which an assignment would not.
- Calls inside nested anonymous classes and `static` closures / arrow functions, where `$this` is not the trait-using object.
- Only `$this->get()` / `$this->set()` are handled. Calls on other objects (`$model->get(...)`) require type inference and are out of scope.

### Configuration

The rule requires no configuration parameters. `autoloadPaths()` is required when the trait is inherited through parent classes:

```php
// rector.php
use Joomla\Rector\Joomla5\LegacyPropertyManagementGetSetRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(LegacyPropertyManagementGetSetRector::class);

    // Required for detection through inheritance
    $rectorConfig->autoloadPaths([
        __DIR__ . '/stubs/src',
        __DIR__ . '/stubs/vendor/joomla',
    ]);
};
```

---

## PluginPropertyToGetterRector

**Class:** `Joomla\Rector\Joomla5\PluginPropertyToGetterRector`

In classes that directly or indirectly extend `Joomla\CMS\Plugin\CMSPlugin`:

- Replaces every `$this->app` access with `$this->getApplication()` when the class has a `$app` property.
- Replaces every `$this->db` access with `$this->getDatabase()` when the class has a `$db` property.

Property detection first checks the class's own declarations (AST). For direct `CMSPlugin` subclasses the check short-circuits to `true` immediately because `CMSPlugin` always declares both `$app` and `$db`. For indirect subclasses PHPStan's `ReflectionProvider` walks the full parent chain, which requires `autoloadPaths()`.

### Before / After

```php
// Before
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(): void
    {
        $app   = $this->app;
        $this->app->enqueueMessage('test');

        $query = $this->db->getQuery(true);
        $this->db->setQuery($query);
    }
}
```

```php
// After
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(): void
    {
        $app   = $this->getApplication();
        $this->getApplication()->enqueueMessage('test');

        $query = $this->getDatabase()->getQuery(true);
        $this->getDatabase()->setQuery($query);
    }
}
```

Both `$this->app` and `$this->db` in chained calls are handled — `$this->app->enqueueMessage(...)` becomes `$this->getApplication()->enqueueMessage(...)`.

### What is NOT changed

- Classes that do not extend `CMSPlugin` (directly or indirectly) are skipped entirely.
- If the class has neither a `$app` nor a `$db` property (own or inherited), nothing is changed.

### Configuration

The rule requires no configuration parameters. `autoloadPaths()` is required when the plugin inherits through a custom intermediate class:

```php
// rector.php
use Joomla\Rector\Joomla5\PluginPropertyToGetterRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(PluginPropertyToGetterRector::class);

    $rectorConfig->autoloadPaths([
        __DIR__ . '/joomla',
    ]);
};
```

---

## PluginSubscriberInterfaceRector

**Class:** `Joomla\Rector\Joomla5\PluginSubscriberInterfaceRector`

Adds `Joomla\Event\SubscriberInterface` to the `implements` list of plugin classes and inserts a generated `getSubscribedEvents()` method when all of the following are true:

1. The class directly or indirectly extends `Joomla\CMS\Plugin\CMSPlugin`.
2. The class does not yet implement `Joomla\Event\SubscriberInterface` (neither directly nor through inheritance).
3. Every event handler already has the event object signature (see below).

Plugins without `SubscriberInterface` still work in Joomla 5 and 6: `CMSPlugin::registerListeners()` registers every public method whose name starts with `on` as a listener, and wraps handlers with the old signature in the legacy listener layer, which unpacks the event arguments and collects the return value. This layer is deprecated since Joomla 5.4 and will be removed in Joomla 7.0, so plugins should implement `SubscriberInterface`.

Once a plugin implements `SubscriberInterface`, the legacy layer is no longer used: each handler is called with the event object as its only argument, and its return value is ignored. Adding the interface to a plugin with a handler like `onContentPrepare($context, &$article, $params, $page)` would therefore break it. The rule only converts a class when every handler is already safe to call that way:

- exactly one parameter, typed (non-nullable) with an event class — a class implementing `Joomla\Event\EventInterface`, or one of the core event classes known to the Joomla 6 event map; or
- no parameter and no return value (a `void` return type, or no `return <value>` in the body).

The generated `getSubscribedEvents()` method returns one entry per handler, using the method name as both the event name (key) and the handler name (value). Handlers are found with the same condition the core uses — public methods whose name starts with `on` — so public helper methods are not subscribed. Handlers inherited from an intermediate base plugin class or pulled in through a trait are included, and must have the event signature as well. Methods declared in `CMSPlugin` itself are ignored.

Direct extension of `CMSPlugin` is detected via the AST (no reflection needed). For classes that extend a custom intermediate plugin class, PHPStan's `ReflectionProvider` walks the full parent chain and therefore requires `autoloadPaths()`.

### Relationship with the Joomla 6 plugin set

Converting legacy handler signatures is the job of the [Joomla 6 plugin set](joomla6.md) (`JoomlaSetList::JOOMLA_6_PLUGINS`): `LegacyHandlerSignatureRector` gives handlers an event parameter, `EventArgumentsToTypedEventRector` rewrites argument access, and `HandlerReturnToEventResultRector` moves return values into the event result. Run that set together with this rule: Rector re-runs all rules on a changed file until nothing changes any more, so this rule picks the plugin up as soon as its handlers have been converted. Handlers those rules cannot convert (unknown events, reassigned reference parameters, …) keep the class on the legacy layer until they are converted by hand.

### Before / After

```php
// Before
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin
{
    public function onContentPrepare(ContentPrepareEvent $event): void {}
    public function onAfterInitialise(): void {}
    public function helper(): string { return ''; }
}
```

```php
// After
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;

class PlgContentExample extends CMSPlugin implements \Joomla\Event\SubscriberInterface
{
    public function onContentPrepare(ContentPrepareEvent $event): void {}
    public function onAfterInitialise(): void {}
    public function helper(): string { return ''; }

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare', 'onAfterInitialise' => 'onAfterInitialise'];
    }
}
```

### What is NOT changed

- Classes that already implement `Joomla\Event\SubscriberInterface` (directly or via inheritance) are skipped.
- Classes that do not extend `CMSPlugin` (directly or indirectly) are skipped.
- Classes with at least one handler — declared, inherited or from a trait — that still has the legacy signature: several or untyped parameters, a nullable event parameter, or no parameter but a return value. Such a plugin keeps working through the legacy layer until Joomla 7.0; convert its handlers with the Joomla 6 plugin set first.
- Classes with an intermediate base class or a trait that PHPStan cannot reflect.
- Public methods that do not start with `on` are not included in `getSubscribedEvents()`.

### Manual follow-up

- Plugins skipped because of legacy handlers: run the Joomla 6 plugin set, or convert the remaining handlers by hand, and run this rule again.
- A handler with an event parameter that also returns a value already lost that value before the conversion; `HandlerReturnToEventResultRector` moves it into the event result.

### Configuration

The rule requires no configuration parameters. `autoloadPaths()` is required when plugin classes inherit through custom intermediate classes:

```php
// rector.php
use Joomla\Rector\Joomla5\PluginSubscriberInterfaceRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(PluginSubscriberInterfaceRector::class);

    $rectorConfig->autoloadPaths([
        __DIR__ . '/joomla',
    ]);
};
```

---

## TableGetInstanceRector

**Class:** `Joomla\Rector\Joomla5\TableGetInstanceRector`

Replaces `Table::getInstance($type)` static calls with direct class instantiation. In Joomla 5, `Table::getInstance()` is deprecated in favour of injecting a `$db` instance and calling `new TableClass($db)` directly.

The replacement class FQN is resolved as follows:

1. If `component_namespace` is configured and the component-specific table class `<component_namespace>\Administrator\Table\<Type>Table` can be found (via PHPStan's `ReflectionProvider` — requires `autoloadPaths()`), that class is used.
2. Otherwise the rule falls back to the core namespace `\Joomla\CMS\Table\<Type>`.

Only assignment expressions of the form `$var = Table::getInstance('Type')` are handled. Non-assignment contexts (return statements, conditions, chained calls) are left untouched. If the optional second argument (the legacy class prefix) is present, it must be `'JTable'` — any other prefix cannot be reliably resolved and is therefore skipped.

### Before / After

Core Joomla table (no component namespace configured or class not found):

```php
// Before
use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(): void
    {
        $table = Table::getInstance('Content');
    }
}
```

```php
// After
use Joomla\CMS\Table\Table;

class MyModel
{
    public function getContentTable(): void
    {
        $db = \Joomla\CMS\Factory::getDbo();
        $table = new \Joomla\CMS\Table\Content($db);
    }
}
```

Component-specific table (when `component_namespace` is set and the class exists):

```php
// Before
$table = \Joomla\CMS\Table\Table::getInstance('Article');
```

```php
// After (with component_namespace = 'Acme\Component\Example' and ArticleTable exists)
$db = \Joomla\CMS\Factory::getDbo();
$table = new \Acme\Component\Example\Administrator\Table\ArticleTable($db);
```

The `JTable` default prefix is also accepted:

```php
// Before
$table = Table::getInstance('User', 'JTable');
```

```php
// After
$db = \Joomla\CMS\Factory::getDbo();
$table = new \Joomla\CMS\Table\User($db);
```

### What is NOT changed

- Calls where the type argument is not a string literal (dynamic types cannot be resolved).
- Calls with a non-`JTable` second argument (custom prefix — class name cannot be reliably derived).
- Non-assignment contexts (`return Table::getInstance(...)`, conditions, method-chain bases).

### Configuration

The rule accepts an optional `component_namespace` parameter. Without it the rule always uses the core `\Joomla\CMS\Table\<Type>` fallback.

```php
// rector.php
use Joomla\Rector\Joomla5\TableGetInstanceRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    // Without component namespace — always uses \Joomla\CMS\Table\<Type>
    $rectorConfig->rule(TableGetInstanceRector::class);
};
```

With a component namespace (requires `autoloadPaths()` so that `ReflectionProvider` can resolve the table class):

```php
// rector.php
use Joomla\Rector\Joomla5\TableGetInstanceRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(TableGetInstanceRector::class, [
        TableGetInstanceRector::COMPONENT_NAMESPACE => 'Acme\\Component\\Example',
    ]);

    $rectorConfig->autoloadPaths([
        __DIR__ . '/src',
    ]);
};
```

---

## ToolbarHelperToDocumentToolbarRector

**Class:** `Joomla\Rector\Joomla5\ToolbarHelperToDocumentToolbarRector`

Replaces static `ToolbarHelper::<method>()` calls with instance calls on a `$toolbar` variable obtained from `$this->getDocument()->getToolbar()`. This is required in Joomla 5, where the `ToolbarHelper` static API is deprecated in favour of the object-oriented `Toolbar` instance exposed through `DocumentAwareInterface`.

The rule applies to any class that implements `\Joomla\CMS\Document\DocumentAwareInterface`, either directly or through a parent class. Direct implementation is detected via the AST; indirect implementation is resolved via PHPStan's `ReflectionProvider`, which requires `autoloadPaths()`.

For each qualifying method:

1. `$toolbar = $this->getDocument()->getToolbar()` is inserted once, immediately before the first converted `ToolbarHelper` call in the method body.
2. Each convertible `ToolbarHelper::<method>(args...)` call is replaced with the equivalent `Toolbar` call (see the mapping below).
3. If `$toolbar` is already assigned by a statement *before* the first converted call, step 1 is skipped (no duplicate assignment). An assignment that only appears later does not count.

Many `ToolbarHelper` methods have no method of the same name on `Toolbar` (e.g. `editList()`, `deleteList()`), and the `Toolbar` methods require a `$task` argument, so every method is mapped explicitly, mirroring what the static helper does internally (Joomla 5.4 / 6.x):

| `ToolbarHelper::` | `$toolbar->` |
|---|---|
| `addNew($task = 'add', $alt, $check)` | `addNew($task, $alt)` (+ `->listCheck($check)` if passed) |
| `publish()`, `unpublish()` | same method, default task made explicit (+ `->listCheck($check)` if passed) |
| `publishList()`, `unpublishList()`, `archiveList()`, `unarchiveList()` | `publish()`, `unpublish()`, `archive()`, `unarchive()` `->listCheck(true)` |
| `editList()`, `editHtml()`, `editCss()`, `makeDefault()`, `assign()` | `edit()`, `editHtml()`, `editCss()`, `makeDefault()`, `assign()` `->listCheck(true)` |
| `trash($task = 'remove', $alt, $check = true)` | `trash($task, $alt)->listCheck($check)` |
| `checkin($task = 'checkin', $alt, $check)` | `checkin($task, $alt)` (+ `->listCheck($check)` if passed) |
| `apply()`, `save()`, `save2new()`, `save2copy()` | same method, default task made explicit |
| `cancel($task = 'cancel', $alt = 'JTOOLBAR_CANCEL')` | `cancel($task, $alt)` |
| `deleteList('', $task = 'remove', $alt)` | `standardButton('delete', $alt, $task)->listCheck(true)` (no confirm dialog, as before) |
| `deleteList('MSG', $task, $alt)` | `delete($task, $alt)->message('MSG')->listCheck(true)` |
| `custom($task, 'icon.png', $iconOver, $alt, $list = true, $formId)` | `standardButton('icon', $alt, $task)->listCheck($list)` (+ `->form($formId)`) |
| `divider()`, `inlinehelp()`, `help('ref', ...)` | same method |
| `link($url, $text)` | `link($text, $url)` |
| `media_manager($dir, $alt)` | `mediaManager($dir, $alt)` |
| `preferences($component, $height, $width, $alt, $path)` | `preferences($component, $alt, $path)` |

Calls are left untouched when no faithful equivalent exists: `title()`, `spacer()`, `back()`, `preview()`, `jooa11y()`, `versions()`, `saveGroup()`, `modal()`, `link()` with a custom `$name`, `help()` without a non-empty literal `$ref`, `deleteList()` with a non-literal message, `custom()` with a non-literal icon, and any call using named or unpacked arguments.

Both the short name (`ToolbarHelper`) and the fully-qualified name (`\Joomla\CMS\Toolbar\ToolbarHelper`) are recognised.

### Before / After

Basic replacement:

```php
// Before
use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::addNew('article.add');
        ToolbarHelper::editList('article.edit');
        ToolbarHelper::deleteList('', 'article.delete');
    }
}
```

```php
// After
use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->addNew('article.add');
        $toolbar->edit('article.edit')->listCheck(true);
        $toolbar->standardButton('delete', 'JTOOLBAR_DELETE', 'article.delete')->listCheck(true);
    }
}
```

`ToolbarHelper::title()` is left in place; the `$toolbar` assignment is inserted only before the first non-title call:

```php
// Before
public function addToolbar(): void
{
    ToolbarHelper::title('Articles', 'article');
    ToolbarHelper::addNew('article.add');
}
```

```php
// After
public function addToolbar(): void
{
    ToolbarHelper::title('Articles', 'article');
    $toolbar = $this->getDocument()->getToolbar();
    $toolbar->addNew('article.add');
}
```

When `$toolbar` is already assigned before the first converted call, only the calls are replaced:

```php
// Before
public function addToolbar(): void
{
    $toolbar = $this->getDocument()->getToolbar();
    ToolbarHelper::addNew('article.add');
}
```

```php
// After
public function addToolbar(): void
{
    $toolbar = $this->getDocument()->getToolbar();
    $toolbar->addNew('article.add');
}
```

### What is NOT changed

- `ToolbarHelper::title()` and the other unmappable calls listed above — left as static calls.
- Classes that do not implement `DocumentAwareInterface` (directly or indirectly) are skipped entirely.

### Configuration

The rule requires no configuration parameters. `autoloadPaths()` is required to detect `DocumentAwareInterface` implementation through parent classes:

```php
// rector.php
use Joomla\Rector\Joomla5\ToolbarHelperToDocumentToolbarRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(ToolbarHelperToDocumentToolbarRector::class);

    // Required for detection through inheritance
    $rectorConfig->autoloadPaths([
        __DIR__ . '/stubs/src',
        __DIR__ . '/stubs/vendor/joomla',
    ]);
};
```

---

## ViewThisTypehintRector

**Class:** `Joomla\Rector\Joomla5\ViewThisTypehintRector`

Adds a `/** @var FullyQualifiedViewClass $this */` doc comment to Joomla view template files located inside `tmpl/<viewname>/` directories. This gives IDEs and static analysis tools accurate type information for `$this` inside layout files, which are included at runtime from an `HtmlView` context.

### How it works

1. The rule scans every PHP file whose path matches `tmpl/<viewname>/<template>.php`.
2. It locates the corresponding view class at `src/View/<viewname>/HtmlView.php` relative to the component root (the directory that contains the `tmpl/` folder).
3. It reads the `namespace` and `class` declarations from that file to build the fully-qualified class name.
4. It inserts the `@var` annotation into the first PHP statement's leading comments, unless the annotation is already present. If that statement already carries a file-header docblock (one containing `@package`, `@copyright`, or `@license`), the annotation is placed after the header; otherwise it is placed before all other comments.

### Before / After

Given the following component structure:

```
src/
  View/
    Articles/
      HtmlView.php   ← namespace Acme\Component\Example\Site\View\Articles; class HtmlView
tmpl/
  articles/
    default.php
```

Template without a file-header docblock — annotation is prepended:

```php
// Before: tmpl/articles/default.php
<?php
defined('_JEXEC') or die;
$items = $this->items;
```

```php
// After: tmpl/articles/default.php
<?php
/** @var \Acme\Component\Example\Site\View\Articles\HtmlView $this */
defined('_JEXEC') or die;
$items = $this->items;
```

Template with a file-header docblock — annotation is inserted after it:

```php
// Before: tmpl/articles/default.php
<?php
/**
 * @package     Acme.Example
 * @subpackage  Site
 *
 * @copyright   (C) 2024 Acme, Inc.
 * @license     GNU General Public License version 2 or later
 */
defined('_JEXEC') or die;
$items = $this->items;
```

```php
// After: tmpl/articles/default.php
<?php
/**
 * @package     Acme.Example
 * @subpackage  Site
 *
 * @copyright   (C) 2024 Acme, Inc.
 * @license     GNU General Public License version 2 or later
 */
/** @var \Acme\Component\Example\Site\View\Articles\HtmlView $this */
defined('_JEXEC') or die;
$items = $this->items;
```

### Configuration

The rule requires no configuration parameters.

```php
// rector.php
use Joomla\Rector\Joomla5\ViewThisTypehintRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->rule(ViewThisTypehintRector::class);
};
```
