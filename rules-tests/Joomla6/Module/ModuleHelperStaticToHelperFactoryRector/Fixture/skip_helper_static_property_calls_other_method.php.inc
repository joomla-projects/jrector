<?php

namespace Acme\Module\Foo\Site\Helper;

// getItems() reads self::$cache and has to stay static, so its self::filter() call must not
// become $this->filter() ("Using $this when not in object context").
class CacheHelper
{
    protected static $cache = [];

    public static function getItems($params)
    {
        return self::filter(self::$cache);
    }

    public static function filter(array $items)
    {
        return $items;
    }
}
