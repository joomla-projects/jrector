<?php

// getErrors() blocks with else/elseif branches must be kept, otherwise those branches would be lost.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();

        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        } else {
            $this->items = $model->getItems();
        }

        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        } elseif ($this->items === []) {
            $this->setLayout('emptystate');
        }
    }
}
-----
<?php

// getErrors() blocks with else/elseif branches must be kept, otherwise those branches would be lost.
class ExampleHtmlView extends \Joomla\CMS\MVC\View\HtmlView
{
    public function display($tpl = null)
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        } else {
            $this->items = $model->getItems();
        }

        if (count($errors = $model->getErrors())) {
            throw new \Exception(implode("\n", $errors));
        } elseif ($this->items === []) {
            $this->setLayout('emptystate');
        }
    }
}
