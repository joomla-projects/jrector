<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

class TemplateSkips extends \Joomla\CMS\Document\HtmlDocument
{
    public function render($cache = false, $params = [])
    {
        // Idempotence: a plain position name is already the supported form.
        $a = $this->countModules('sidebar-right');
        $b = $this->countModules('sidebar-right', true);

        // A hyphen inside a position name is not the J3 `-` operator, which needs spaces.
        $c = $this->countModules('top-a');

        // A non-literal argument cannot be parsed.
        $position = 'a and b';
        $e = $this->countModules($position);

        return [$a, $b, $c, $e];
    }
}
