<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $limit = $this->get('list.limit');
        $items = $this->get('Items');
    }

    public function other()
    {
        $limit = $this->get('list.limit');
        $state = $this->get('');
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
        $limit = $this->get('list.limit');
        $items = $model->getItems();
    }

    public function other()
    {
        $limit = $this->get('list.limit');
        $state = $this->get('');
    }
}
