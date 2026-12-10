<?php

use Joomla\CMS\Document\DocumentAwareInterface;
use Joomla\CMS\Toolbar\Toolbar;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::addNew('article.add');
        $toolbar = Toolbar::getInstance('toolbar');
        ToolbarHelper::editList('article.edit');
    }
}
-----
<?php

use Joomla\CMS\Document\DocumentAwareInterface;
use Joomla\CMS\Toolbar\Toolbar;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->addNew('article.add');
        $toolbar = Toolbar::getInstance('toolbar');
        $toolbar->edit('article.edit')->listCheck(true);
    }
}
