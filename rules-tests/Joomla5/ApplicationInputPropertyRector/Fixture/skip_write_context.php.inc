<?php

use Joomla\CMS\Factory;

class MyWriteController extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function execute(string $task): void
    {
        $app = Factory::getApplication();

        if (isset($app->input)) {
            $app->input = new \Joomla\Input\Input();
        }

        unset($app->input);
        $ref = &$app->input;
        [$app->input, $other] = [null, null];
        list($app->input) = [null];

        foreach ([] as $app->input) {
        }

        isset(Factory::getApplication()->input);
        Factory::getApplication()->input = null;

        $id = $app->input->getInt('id');
    }
}
-----
<?php

use Joomla\CMS\Factory;

class MyWriteController extends \Joomla\CMS\MVC\Controller\BaseController
{
    public function execute(string $task): void
    {
        $app = Factory::getApplication();

        if (isset($app->input)) {
            $app->input = new \Joomla\Input\Input();
        }

        unset($app->input);
        $ref = &$app->input;
        [$app->input, $other] = [null, null];
        list($app->input) = [null];

        foreach ([] as $app->input) {
        }

        isset(Factory::getApplication()->input);
        Factory::getApplication()->input = null;

        $id = $app->getInput()->getInt('id');
    }
}
