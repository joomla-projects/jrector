<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function prepare($model)
    {
        $items = $this->get('Items');
        $model->doSomething($items);
    }

    public function loop(array $models)
    {
        foreach ($models as $model) {
            $model->reset();
        }

        $defaultModel = 'taken';
        $items        = $this->get('Items');
    }
}
-----
<?php

namespace Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\View\Articles;

class HtmlView extends BaseHtmlView
{
    public function prepare($model)
    {
        /** @var \Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\Model\ArticlesModel $defaultModel */
        $defaultModel = $this->getModel();
        $items = $defaultModel->getItems();
        $model->doSomething($items);
    }

    public function loop(array $models)
    {
        /** @var \Joomla\Rector\Tests\Joomla5\HtmlViewGetToModelGetRector\Source\Model\ArticlesModel $defaultModel1 */
        $defaultModel1 = $this->getModel();
        foreach ($models as $model) {
            $model->reset();
        }

        $defaultModel = 'taken';
        $items        = $defaultModel1->getItems();
    }
}
