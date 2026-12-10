<?php

use Joomla\CMS\Document\DocumentAwareInterface;

class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::addNew();
        ToolbarHelper::addNew('article.add', 'JTOOLBAR_NEW', true);
        ToolbarHelper::publish();
        ToolbarHelper::unpublish('articles.unpublish');
        ToolbarHelper::publishList('articles.publish');
        ToolbarHelper::unpublishList('articles.unpublish', 'MY_UNPUBLISH');
        ToolbarHelper::archiveList('articles.archive');
        ToolbarHelper::unarchiveList();
        ToolbarHelper::editList();
        ToolbarHelper::editHtml();
        ToolbarHelper::editCss('templates.css');
        ToolbarHelper::makeDefault('styles.setDefault', 'COM_TEMPLATES_TOOLBAR_SET_HOME');
        ToolbarHelper::assign();
        ToolbarHelper::trash('articles.trash');
        ToolbarHelper::trash('articles.trash', 'JTOOLBAR_TRASH', false);
        ToolbarHelper::checkin('articles.checkin');
        ToolbarHelper::checkin('articles.checkin', 'JTOOLBAR_CHECKIN', false);
        ToolbarHelper::apply();
        ToolbarHelper::save('article.save');
        ToolbarHelper::save2new();
        ToolbarHelper::save2copy('article.save2copy');
        ToolbarHelper::cancel();
        ToolbarHelper::cancel('article.cancel', 'JTOOLBAR_CLOSE');
        ToolbarHelper::divider();
        ToolbarHelper::inlinehelp();
        ToolbarHelper::help('Articles');
        ToolbarHelper::link('index.php?option=com_example', 'COM_EXAMPLE_LINK');
        ToolbarHelper::media_manager('images');
        ToolbarHelper::preferences('com_example');
        ToolbarHelper::preferences('com_example', 550, 875, 'JOPTIONS', 'path');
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
        $toolbar->addNew('add');
        $toolbar->addNew('article.add', 'JTOOLBAR_NEW')->listCheck(true);
        $toolbar->publish('publish');
        $toolbar->unpublish('articles.unpublish');
        $toolbar->publish('articles.publish')->listCheck(true);
        $toolbar->unpublish('articles.unpublish', 'MY_UNPUBLISH')->listCheck(true);
        $toolbar->archive('articles.archive')->listCheck(true);
        $toolbar->unarchive('unarchive')->listCheck(true);
        $toolbar->edit('edit')->listCheck(true);
        $toolbar->editHtml('edit_source')->listCheck(true);
        $toolbar->editCss('templates.css')->listCheck(true);
        $toolbar->makeDefault('styles.setDefault', 'COM_TEMPLATES_TOOLBAR_SET_HOME')->listCheck(true);
        $toolbar->assign('assign')->listCheck(true);
        $toolbar->trash('articles.trash')->listCheck(true);
        $toolbar->trash('articles.trash', 'JTOOLBAR_TRASH')->listCheck(false);
        $toolbar->checkin('articles.checkin');
        $toolbar->checkin('articles.checkin', 'JTOOLBAR_CHECKIN')->listCheck(false);
        $toolbar->apply('apply');
        $toolbar->save('article.save');
        $toolbar->save2new('save2new');
        $toolbar->save2copy('article.save2copy');
        $toolbar->cancel('cancel', 'JTOOLBAR_CANCEL');
        $toolbar->cancel('article.cancel', 'JTOOLBAR_CLOSE');
        $toolbar->divider();
        $toolbar->inlinehelp();
        $toolbar->help('Articles');
        $toolbar->link('COM_EXAMPLE_LINK', 'index.php?option=com_example');
        $toolbar->mediaManager('images');
        $toolbar->preferences('com_example');
        $toolbar->preferences('com_example', 'JOPTIONS', 'path');
    }
}
