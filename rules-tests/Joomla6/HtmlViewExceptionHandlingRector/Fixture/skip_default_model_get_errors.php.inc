<?php

// Legacy $this->get() style: the default model never gets exceptions enabled, so the checks must stay.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $this->items = $this->get('Items');

        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors));
        }

        if (count($errors = $this->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }
    }
}
