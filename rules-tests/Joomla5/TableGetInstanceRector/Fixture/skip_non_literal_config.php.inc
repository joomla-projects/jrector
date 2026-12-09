<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(array $config, array $extra): void
    {
        // The config (and thus the 'dbo' entry) cannot be evaluated statically — leave unchanged.
        $content = Table::getInstance('Content', 'JTable', $config);
        $user = Table::getInstance('User', 'JTable', [...$extra]);
    }
}
