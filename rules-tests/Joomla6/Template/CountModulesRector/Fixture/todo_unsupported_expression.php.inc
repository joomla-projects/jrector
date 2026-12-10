<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

class TemplateUnsupported extends \Joomla\CMS\Document\HtmlDocument
{
    public function render($cache = false, $params = [])
    {
        // Mixed operators — the intended precedence is not recoverable.
        $c = $this->countModules('a and b or c');

        // Parentheses carry a precedence the rule must not guess at.
        if ($this->countModules('(a and b) or c')) {
            echo 'x';
        } elseif ($this->countModules('a - b + c')) {
            echo 'y';
        }

        // A chained comparison is not valid PHP.
        $d = $this->countModules('a < b < c');

        // TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position
        $e = $this->countModules('a or b and c');

        return [$c, $d, $e];
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

class TemplateUnsupported extends \Joomla\CMS\Document\HtmlDocument
{
    public function render($cache = false, $params = [])
    {
        // Mixed operators — the intended precedence is not recoverable.
        // TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position
        $c = $this->countModules('a and b or c');

        // Parentheses carry a precedence the rule must not guess at.
        // TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position
        if ($this->countModules('(a and b) or c')) {
            echo 'x';
        } elseif ($this->countModules('a - b + c')) {
            echo 'y';
        }

        // A chained comparison is not valid PHP.
        // TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position
        $d = $this->countModules('a < b < c');

        // TODO jrector: countModules() no longer evaluates expressions in Joomla 6 — split this into one call per position
        $e = $this->countModules('a or b and c');

        return [$c, $d, $e];
    }
}

?>
