<?php

// Class does not implement DocumentAwareInterface — nothing should change.
class ExampleViewWithoutInterface
{
    public function addToolbar(): void
    {
        ToolbarHelper::addNew('article.add');
        ToolbarHelper::editList('article.edit');
    }
}
