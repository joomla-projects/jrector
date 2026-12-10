<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

// The trait's set() returns the previous value — only standalone set() calls are converted.
class ExampleModel
{
    use LegacyPropertyManagementTrait;

    public function swap(): mixed
    {
        $old = $this->set('foo', 1);
        $this->set('bar', $this->set('baz', 2));

        return $this->set('qux', 3);
    }
}
-----
<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

// The trait's set() returns the previous value — only standalone set() calls are converted.
class ExampleModel
{
    use LegacyPropertyManagementTrait;

    public function swap(): mixed
    {
        $old = $this->set('foo', 1);
        $this->bar = $this->set('baz', 2);

        return $this->set('qux', 3);
    }
}
