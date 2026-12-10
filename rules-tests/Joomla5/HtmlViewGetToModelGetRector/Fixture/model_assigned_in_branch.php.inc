<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        if ($tpl === 'edit') {
            $model = $this->getModel();
            $model->checkout();
        }

        $items = $this->get('Items');
    }

    public function other($tpl = null)
    {
        if ($tpl === 'edit') {
            $model = $this->getModel('Form');
        }

        $items = $this->get('Items');
    }
}
-----
<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        /** @var \Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\Model\ArticlesModel $model */
        $model = $this->getModel();
        if ($tpl === 'edit') {
            $model = $this->getModel();
            $model->checkout();
        }

        $items = $model->getItems();
    }

    public function other($tpl = null)
    {
        /** @var \Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\Model\ArticlesModel $defaultModel */
        $defaultModel = $this->getModel();
        if ($tpl === 'edit') {
            $model = $this->getModel('Form');
        }

        $items = $defaultModel->getItems();
    }
}
