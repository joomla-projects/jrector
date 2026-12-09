<?php

use Joomla\CMS\MVC\View\HtmlView;

// AbstractView overrides get() to call the model, so get() must not be converted.
// set() still comes from LegacyPropertyManagementTrait and is converted.
class ExampleViewArticles extends HtmlView
{
    public function display($tpl = null): void
    {
        $items = $this->get('Items');
        $state = $this->get('State', 'Category');
        $this->set('items', $items);
    }
}
-----
<?php

use Joomla\CMS\MVC\View\HtmlView;

// AbstractView overrides get() to call the model, so get() must not be converted.
// set() still comes from LegacyPropertyManagementTrait and is converted.
class ExampleViewArticles extends HtmlView
{
    public function display($tpl = null): void
    {
        $items = $this->get('Items');
        $state = $this->get('State', 'Category');
        $this->items = $items;
    }
}
