<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

// $this inside anonymous classes and static closures is not the trait-using object.
class NestedScopesModel
{
    use LegacyPropertyManagementTrait;

    public function display(): void
    {
        $helper = new class {
            public function run(): void
            {
                $title = $this->get('title', '');
                $this->set('title', 'x');
            }
        };

        $static = static function () {
            return $this->get('title');
        };

        $staticArrow = static fn () => $this->get('title');

        $bound = function () {
            $this->set('title', 'x');

            return $this->get('title');
        };

        $arrow = fn () => $this->get('title');
    }
}
-----
<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

// $this inside anonymous classes and static closures is not the trait-using object.
class NestedScopesModel
{
    use LegacyPropertyManagementTrait;

    public function display(): void
    {
        $helper = new class {
            public function run(): void
            {
                $title = $this->get('title', '');
                $this->set('title', 'x');
            }
        };

        $static = static function () {
            return $this->get('title');
        };

        $staticArrow = static fn () => $this->get('title');

        $bound = function () {
            $this->title = 'x';

            return $this->title ?? null;
        };

        $arrow = fn () => $this->title ?? null;
    }
}
