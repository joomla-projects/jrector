<?php
/**
 * Not a fixture: marks views/report as a JSON-only view, so that references to ExampleViewReport from other files
 * (see controllers/report.php.inc) resolve to the JsonView class.
 */
class ExampleViewReport extends \Joomla\CMS\MVC\View\JsonView
{
}
