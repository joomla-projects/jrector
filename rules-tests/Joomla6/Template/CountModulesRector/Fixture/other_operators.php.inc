<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

class TemplateOtherOperators extends \Joomla\CMS\Document\HtmlDocument
{
    public function render($cache = false, $params = [])
    {
        if ($this->countModules('sidebar-left xor sidebar-right')) {
            echo 'exactly one';
        }

        $one = $this->countModules('a xor b');

        $diff = $this->countModules('top-a - top-b');
        $product = $this->countModules('a * b');
        $ratio = $this->countModules('a / b');

        $eq = $this->countModules('a == b');
        $ne = $this->countModules('a != b');
        $ne2 = $this->countModules('a <> b');
        $lt = $this->countModules('a < b');
        $gt = $this->countModules('a > b');
        $le = $this->countModules('a <= b');
        $ge = $this->countModules('a >= b');

        return [$one, $diff, $product, $ratio, $eq, $ne, $ne2, $lt, $gt, $le, $ge];
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\CountModulesRector\Fixture;

class TemplateOtherOperators extends \Joomla\CMS\Document\HtmlDocument
{
    public function render($cache = false, $params = [])
    {
        if ($this->countModules('sidebar-left') xor $this->countModules('sidebar-right')) {
            echo 'exactly one';
        }

        $one = ($this->countModules('a') xor $this->countModules('b'));

        $diff = $this->countModules('top-a') - $this->countModules('top-b');
        $product = $this->countModules('a') * $this->countModules('b');
        $ratio = $this->countModules('a') / $this->countModules('b');

        $eq = $this->countModules('a') == $this->countModules('b');
        $ne = $this->countModules('a') != $this->countModules('b');
        $ne2 = $this->countModules('a') != $this->countModules('b');
        $lt = $this->countModules('a') < $this->countModules('b');
        $gt = $this->countModules('a') > $this->countModules('b');
        $le = $this->countModules('a') <= $this->countModules('b');
        $ge = $this->countModules('a') >= $this->countModules('b');

        return [$one, $diff, $product, $ratio, $eq, $ne, $ne2, $lt, $gt, $le, $ge];
    }
}

?>
