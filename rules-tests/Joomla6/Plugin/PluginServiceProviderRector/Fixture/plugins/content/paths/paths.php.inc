<?php

defined('_JEXEC') or die;

require_once __DIR__ . '/helper.php';
include dirname(__FILE__) . '/legacy.php';
require_once dirname(__DIR__) . '/shared/lib.php';
require_once dirname(__FILE__, 2) . '/shared/other.php';

class PlgContentPaths extends \Joomla\CMS\Plugin\CMSPlugin
{
    public const LAYOUTS = __DIR__ . '/tmpl';

    protected $autoloadLanguage = true;

    private $mediaPath = __DIR__ . '/media';

    public function onContentPrepare($context = __DIR__)
    {
        $layout = __DIR__ . '/tmpl/default.php';
        $self   = __FILE__;

        return dirname(__DIR__, 3) . $layout . $self;
    }
}
-----
<?php

namespace Acme\Plugin\Content\Paths\Extension;

defined('_JEXEC') or die;
require_once dirname(__DIR__, 2) . '/helper.php';
include dirname(__DIR__, 2) . '/legacy.php';
require_once dirname(__DIR__, 3) . '/shared/lib.php';
require_once dirname(__DIR__, 3) . '/shared/other.php';
class Paths extends \Joomla\CMS\Plugin\CMSPlugin
{
    public const LAYOUTS = __DIR__ . '/../../tmpl';

    protected $autoloadLanguage = true;

    private $mediaPath = __DIR__ . '/../../media';

    public function onContentPrepare($context = __DIR__)
    {
        $layout = dirname(__DIR__, 2) . '/tmpl/default.php';
        $self   = __FILE__;

        return dirname(__DIR__, 5) . $layout . $self;
    }
}
