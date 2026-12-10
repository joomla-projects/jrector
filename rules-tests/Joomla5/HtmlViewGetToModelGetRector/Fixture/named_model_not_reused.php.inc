<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $model    = $this->getModel('Category');
        $category = $model->getCategory();
        $items    = $this->get('Items');
        $children = $this->get('Children', 'Category');
    }
}
-----
<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        /** @var \Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\Model\ArticlesModel $defaultModel */
        $defaultModel = $this->getModel();
        $model    = $this->getModel('Category');
        $category = $model->getCategory();
        $items    = $defaultModel->getItems();
        $children = $this->get('Children', 'Category');
    }
}
