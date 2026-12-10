<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

// The class overrides get() and set() itself — nothing should change.
class OverridingGetSetModel
{
    use LegacyPropertyManagementTrait {
        get as private legacyGet;
        set as private legacySet;
    }

    public function get($property, $default = null)
    {
        return $this->legacyGet(strtolower($property), $default);
    }

    public function set($property, $value = null)
    {
        return $this->legacySet(strtolower($property), $value);
    }

    public function display(): void
    {
        $title = $this->get('Title', '');
        $this->set('Title', 'x');
    }
}

class OverridingGetSetChildModel extends OverridingGetSetModel
{
    public function display(): void
    {
        $title = $this->get('Title', '');
        $this->set('Title', 'x');
    }
}
