<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $items    = $this->get('Items');
        $loader   = function () {
            return $this->get('Pagination');
        };
        $lazy     = fn () => $this->get('Total');
        $renderer = new class () {
            public function render()
            {
                return $this->get('Form');
            }
        };
    }

    public function onlyInClosure()
    {
        $loader = function () {
            return $this->get('Items');
        };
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
        $items    = $model->getItems();
        $loader   = function () {
            return $this->get('Pagination');
        };
        $lazy     = fn () => $model->getTotal();
        $renderer = new class () {
            public function render()
            {
                return $this->get('Form');
            }
        };
    }

    public function onlyInClosure()
    {
        $loader = function () {
            return $this->get('Items');
        };
    }
}
