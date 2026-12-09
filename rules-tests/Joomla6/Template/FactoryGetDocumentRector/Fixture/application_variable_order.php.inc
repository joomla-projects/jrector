<?php

namespace Joomla\Rector\Tests\Joomla6\Template\FactoryGetDocumentRector\Fixture;

use Joomla\CMS\Factory;

class OrderedService
{
    // $app does not exist yet at the call.
    public function before()
    {
        $doc = Factory::getDocument();
        $app = Factory::getApplication();
    }

    // The assignment may not have run.
    public function inBranch($flag)
    {
        if ($flag) {
            $app = Factory::getApplication();
        }

        return Factory::getDocument();
    }

    // Inside the same branch, after the assignment, it is fine.
    public function sameBranch($flag)
    {
        if ($flag) {
            $app = Factory::getApplication();
            $doc = Factory::getDocument();
        }

        $other = Factory::getDocument();
    }

    // An enclosing statement list counts.
    public function enclosing($flag)
    {
        $app = Factory::getApplication();

        if ($flag) {
            $doc = Factory::getDocument();
        }
    }

    // Closures only see $app when it is imported; arrow functions capture it.
    public function closures()
    {
        $app = Factory::getApplication();

        $without = function () {
            return Factory::getDocument();
        };
        $with = function () use ($app) {
            return Factory::getDocument();
        };
        $arrow = fn () => Factory::getDocument();
        $shadowed = fn ($app) => Factory::getDocument();
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\FactoryGetDocumentRector\Fixture;

use Joomla\CMS\Factory;

class OrderedService
{
    // $app does not exist yet at the call.
    public function before()
    {
        $doc = Factory::getDocument();
        $app = Factory::getApplication();
    }

    // The assignment may not have run.
    public function inBranch($flag)
    {
        if ($flag) {
            $app = Factory::getApplication();
        }

        return Factory::getDocument();
    }

    // Inside the same branch, after the assignment, it is fine.
    public function sameBranch($flag)
    {
        if ($flag) {
            $app = Factory::getApplication();
            $doc = $app->getDocument();
        }

        $other = Factory::getDocument();
    }

    // An enclosing statement list counts.
    public function enclosing($flag)
    {
        $app = Factory::getApplication();

        if ($flag) {
            $doc = $app->getDocument();
        }
    }

    // Closures only see $app when it is imported; arrow functions capture it.
    public function closures()
    {
        $app = Factory::getApplication();

        $without = function () {
            return Factory::getDocument();
        };
        $with = function () use ($app) {
            return $app->getDocument();
        };
        $arrow = fn () => $app->getDocument();
        $shadowed = fn ($app) => Factory::getDocument();
    }
}

?>
