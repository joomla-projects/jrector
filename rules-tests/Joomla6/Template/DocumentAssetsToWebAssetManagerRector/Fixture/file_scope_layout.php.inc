<?php

// A layout file: $this is the HtmlView, not the document.
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('script', 'media/com_example/js/list.js');
?>
<div class="list"></div>

?>
-----
<?php

// A layout file: $this is the HtmlView, not the document.
use Joomla\CMS\HTML\HTMLHelper;
$wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();

$wa->registerAndUseScript('com_example.list', 'media/com_example/js/list.js');
?>
<div class="list"></div>

?>
