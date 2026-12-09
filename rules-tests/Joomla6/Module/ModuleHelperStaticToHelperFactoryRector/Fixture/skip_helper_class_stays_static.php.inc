<?php

namespace Acme\Module\Foo\Site\Helper;

// Helper methods stay static: Rector cannot see every static call site (tmpl/ files, other
// classes, other extensions), and a de-static'ed method called statically is a fatal error.
// Dispatchers call them through the HelperFactory instance, which is legal for static methods.
class FooHelper
{
    public static function getItems($params)
    {
        return self::filter([]);
    }

    public static function filter(array $items)
    {
        return $items;
    }
}
