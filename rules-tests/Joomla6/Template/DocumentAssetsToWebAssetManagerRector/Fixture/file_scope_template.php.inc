<?php

// A template index.php: $this is the document.
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('stylesheet', 'media/templates/site/foo/css/template.css');
?>
<!DOCTYPE html>
<html>
<head><jdoc:include type="metas" /></head>
</html>

?>
-----
<?php

// A template index.php: $this is the document.
use Joomla\CMS\HTML\HTMLHelper;
$wa = $this->getWebAssetManager();

$wa->registerAndUseStyle('foo.template', 'media/templates/site/foo/css/template.css');
?>
<!DOCTYPE html>
<html>
<head><jdoc:include type="metas" /></head>
</html>

?>
