<?php

namespace Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\Fixture;

defined('JPATH_PLATFORM') or exit;
defined('JPATH_PLATFORM') or die('Restricted access');

if (!\defined('JPATH_PLATFORM')) {
    exit;
}

if (!defined('JPATH_PLATFORM')) {
    return;
}

if (!defined('JPATH_PLATFORM')) die;

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\Fixture;

defined('_JEXEC') or exit;
defined('_JEXEC') or die('Restricted access');

if (!\defined('_JEXEC')) {
    exit;
}

if (!defined('_JEXEC')) {
    return;
}

if (!defined('_JEXEC')) die;

?>
