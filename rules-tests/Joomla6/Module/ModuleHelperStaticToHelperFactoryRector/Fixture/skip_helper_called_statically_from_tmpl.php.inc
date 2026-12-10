<?php

// tmpl/default.php style: layout code keeps calling the helper statically.

use Acme\Module\Foo\Site\Helper\FooHelper;

$items = FooHelper::getItems($params);

foreach ($items as $item) {
    echo $item;
}
