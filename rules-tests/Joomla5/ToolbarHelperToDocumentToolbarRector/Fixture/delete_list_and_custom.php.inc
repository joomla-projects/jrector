<?php

use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::deleteList();
        ToolbarHelper::deleteList('', 'articles.delete', 'JTOOLBAR_EMPTY_TRASH');
        ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'articles.delete');
        ToolbarHelper::custom('articles.featured', 'featured.png', 'featured_f2.png', 'JFEATURE');
        ToolbarHelper::custom('articles.batch', 'batch', '', 'JTOOLBAR_BATCH', false, 'adminForm');
    }
}
-----
<?php

use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->standardButton('delete', 'JTOOLBAR_DELETE', 'remove')->listCheck(true);
        $toolbar->standardButton('delete', 'JTOOLBAR_EMPTY_TRASH', 'articles.delete')->listCheck(true);
        $toolbar->delete('articles.delete')->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
        $toolbar->standardButton('featured', 'JFEATURE', 'articles.featured')->listCheck(true);
        $toolbar->standardButton('batch', 'JTOOLBAR_BATCH', 'articles.batch')->listCheck(false)->form('adminForm');
    }
}
