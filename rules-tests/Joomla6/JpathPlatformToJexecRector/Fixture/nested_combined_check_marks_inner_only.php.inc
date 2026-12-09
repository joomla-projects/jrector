<?php

namespace Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\Fixture;

// Only the statement whose own condition checks both constants is flagged, not the enclosing if.
if ($legacy) {
    defined('_JEXEC') or defined('JPATH_PLATFORM') or die;
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\JpathPlatformToJexecRector\Fixture;

// Only the statement whose own condition checks both constants is flagged, not the enclosing if.
if ($legacy) {
    // TODO jrector: JPATH_PLATFORM is no longer defined in Joomla 6
    defined('_JEXEC') or defined('JPATH_PLATFORM') or die;
}

?>
