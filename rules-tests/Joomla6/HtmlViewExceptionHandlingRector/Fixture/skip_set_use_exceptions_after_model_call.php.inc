<?php

// setUseExceptions(true) comes after the first model call — errors from getItems() would be swallowed, keep the check.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $other = $this->getMVCFactory()->createModel('Foo', 'Site');
        $items = $other->getItems();
        $other->setUseExceptions(true);

        if (count($errors = $other->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }
    }
}
