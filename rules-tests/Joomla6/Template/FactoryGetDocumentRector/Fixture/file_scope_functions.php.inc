<?php

use Joomla\CMS\Factory;

$early = Factory::getDocument();

$app = Factory::getApplication();

$doc = Factory::getDocument();

function renderSomething()
{
    return Factory::getDocument();
}

function renderWithApp()
{
    $application = Factory::getApplication();

    return Factory::getDocument();
}

$without = function () {
    return Factory::getDocument();
};

$with = function () use ($app) {
    return Factory::getDocument();
};

?>
-----
<?php

use Joomla\CMS\Factory;

$early = Factory::getDocument();

$app = Factory::getApplication();

$doc = $app->getDocument();

function renderSomething()
{
    return Factory::getDocument();
}

function renderWithApp()
{
    $application = Factory::getApplication();

    return $application->getDocument();
}

$without = function () {
    return Factory::getDocument();
};

$with = function () use ($app) {
    return $app->getDocument();
};

?>
