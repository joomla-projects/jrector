<?php

// $other comes from createModel() and never gets exceptions enabled — its getErrors() check must stay.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();

        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }

        $other = $this->getMVCFactory()->createModel('Foo', 'Site');

        if (count($errors = $other->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }

        $items = $other->getItems();
    }
}
-----
<?php

// $other comes from createModel() and never gets exceptions enabled — its getErrors() check must stay.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();

        $model->setUseExceptions(true);

        $other = $this->getMVCFactory()->createModel('Foo', 'Site');

        if (count($errors = $other->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        }

        $items = $other->getItems();
    }
}
