<?php

use Joomla\CMS\Document\DocumentAwareInterface;

// ToolbarHelper methods without a faithful Toolbar equivalent are left untouched.
class ExampleView implements DocumentAwareInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::spacer();
        ToolbarHelper::back();
        ToolbarHelper::preview('index.php?option=com_example');
        ToolbarHelper::versions('com_example.item', $this->item->id);
        ToolbarHelper::saveGroup([['apply', 'item.apply'], ['save', 'item.save']]);
        ToolbarHelper::modal('collapseModal', 'icon-checkbox-partial', 'JTOOLBAR_BATCH');
        ToolbarHelper::link('index.php', 'TEXT', 'name');
        ToolbarHelper::help('');
        ToolbarHelper::deleteList($message, 'items.delete');
        ToolbarHelper::custom('items.foo', $icon, '', 'FOO');
        ToolbarHelper::addNew(task: 'item.add');
    }
}
