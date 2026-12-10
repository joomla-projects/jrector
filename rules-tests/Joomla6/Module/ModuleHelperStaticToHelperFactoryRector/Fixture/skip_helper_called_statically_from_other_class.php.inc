<?php

namespace Acme\Module\Foo\Site\Helper {
    class FooHelper
    {
        public static function getItems($params)
        {
            return [];
        }
    }
}

namespace Acme\Module\Foo\Site\Service {
    use Acme\Module\Foo\Site\Helper\FooHelper;

    // A non-dispatcher caller keeps its static call, so the helper method must stay static.
    class SomeService
    {
        public function run()
        {
            return FooHelper::getItems([]);
        }
    }
}
