<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

class OptionsAndAttributes
{
    public function render(array $attribs): void
    {
        $doc = $this->getDocument();
        $doc->addScript('media/com_example/js/a.js', [], ['type' => 'module', 'defer' => true]);
        $doc->addStyleSheet('media/com_example/css/a.css', ['version' => 'auto']);
        $doc->addScript('media/com_example/js/b.js', ['version' => 'auto'], $attribs);
        $doc->addScriptDeclaration('import x from "y";', 'module');
        $doc->addScriptDeclaration('console.log(1);', 'text/javascript');
        $doc->addStyleDeclaration('body { color: red; }', 'text/css');

        // The Joomla 3 signature addScript($url, $type, $defer, $async) is left alone.
        $doc->addScript('media/com_example/js/c.js', 'text/javascript', true);
    }

    public function getDocument()
    {
        return null;
    }
}

?>
-----
<?php

namespace Joomla\Rector\Tests\Joomla6\Template\DocumentAssetsToWebAssetManagerRector\Fixture;

class OptionsAndAttributes
{
    public function render(array $attribs): void
    {
        $doc = $this->getDocument();
        $wa = $doc->getWebAssetManager();
        $wa->registerAndUseScript('com_example.a', 'media/com_example/js/a.js', [], ['type' => 'module', 'defer' => true]);
        $wa->registerAndUseStyle('com_example.a', 'media/com_example/css/a.css', ['version' => 'auto']);
        $wa->registerAndUseScript('com_example.b', 'media/com_example/js/b.js', ['version' => 'auto'], $attribs);
        $wa->addInlineScript('import x from "y";', [], ['type' => 'module']);
        $wa->addInlineScript('console.log(1);');
        $wa->addInlineStyle('body { color: red; }');

        // The Joomla 3 signature addScript($url, $type, $defer, $async) is left alone.
        $doc->addScript('media/com_example/js/c.js', 'text/javascript', true);
    }

    public function getDocument()
    {
        return null;
    }
}

?>
