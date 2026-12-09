<?php

// setUseExceptions(true) is enabled right after createModel() — the getErrors() check can go.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $other = $this->getMVCFactory()->createModel('Foo', 'Site');
        $other->setUseExceptions(true);
        $items = $other->getItems();

        if (count($errors = $other->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }
    }
}
-----
<?php

// setUseExceptions(true) is enabled right after createModel() — the getErrors() check can go.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $other = $this->getMVCFactory()->createModel('Foo', 'Site');
        $other->setUseExceptions(true);
        $items = $other->getItems();
    }
}
