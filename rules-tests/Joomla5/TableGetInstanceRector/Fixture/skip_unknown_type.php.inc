<?php

use Joomla\CMS\Table\Table;

class MyModel
{
    public function getTables(): void
    {
        // Not a core table class (legacy JTable<Type> from an include path) — leave unchanged.
        $article = Table::getInstance('Article');
        // Nested / Table are no concrete table classes for a single database table — leave unchanged.
        $nested = Table::getInstance('Nested');
        $table = Table::getInstance('Table');
    }
}
