<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class ExampleModel
{
    use LegacyPropertyManagementTrait;

    public function populate(): void
    {
        $limit = $this->get('list.limit', 20);
        $this->set('list.start', 0);
        $empty = $this->get('');
    }
}
-----
<?php

use Joomla\CMS\Object\LegacyPropertyManagementTrait;

class ExampleModel
{
    use LegacyPropertyManagementTrait;

    public function populate(): void
    {
        $limit = $this->{'list.limit'} ?? 20;
        $this->{'list.start'} = 0;
        $empty = $this->get('');
    }
}
