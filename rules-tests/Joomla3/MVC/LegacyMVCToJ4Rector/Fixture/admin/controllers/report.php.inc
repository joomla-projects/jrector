<?php
class ExampleControllerReport extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $view = new ExampleViewFoobar();

        if ($view instanceof ExampleViewFoobar) {
            $class = ExampleViewReport::class;
        }

        return new ExampleViewReport();
    }
}

?>
-----
<?php
namespace Acme\Example\Administrator\Controller;

class ReportController extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $view = new \Acme\Example\Administrator\View\Foobar\HtmlView();

        if ($view instanceof \Acme\Example\Administrator\View\Foobar\HtmlView) {
            $class = \Acme\Example\Administrator\View\Report\JsonView::class;
        }

        return new \Acme\Example\Administrator\View\Report\JsonView();
    }
}

?>
