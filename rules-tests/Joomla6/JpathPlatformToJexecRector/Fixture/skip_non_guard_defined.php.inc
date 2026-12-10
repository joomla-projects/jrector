<?php

namespace Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\Fixture;

\defined('_JEXEC') or die;

// Not a direct access guard: rewriting the check to _JEXEC would make the condition always true
// and the body would then read the undefined JPATH_PLATFORM constant.
if (defined('JPATH_PLATFORM')) {
    require_once JPATH_PLATFORM . '/src/foo.php';
}

$isPlatform = defined('JPATH_PLATFORM');

// Negated, but the body does more than abort.
if (!defined('JPATH_PLATFORM')) {
    define('JPATH_PLATFORM', __DIR__);
}

// A guard needs a terminating body without else branch.
if (!defined('JPATH_PLATFORM')) {
    die;
} else {
    $foo = 1;
}
