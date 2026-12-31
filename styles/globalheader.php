<?php
/**
 * /srv/http/123solar/styles/globalheader.php
 *
 * @package default
 */


if (!defined('checkaccess')) {
	define('checkaccess', TRUE);
}
include 'config/config_main.php';
include 'scripts/links.php';
date_default_timezone_set($DTZ);
include 'languages/' . $LANG . '.php';

echo '<!DOCTYPE html>
';
if ($DPOINT=='.') {
	echo "<html lang='en-150'>";
} else {
	echo '<html>';
}
echo "
<head>
<meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
<title>$TITLE</title>
<META NAME='ROBOTS' CONTENT='NOINDEX, NOFOLLOW'>
<link rel='icon' type='image/x-icon' href='images/favicon.ico'>
<link rel='icon' type='image/png' href='images/favicon-32x32.png' sizes='32x32'>
<link rel='icon' type='image/png' href='images/favicon-16x16.png' sizes='16x16'>
<script src='$JSjquery'></script>
<script src='$JSjqui'></script>
<link rel='stylesheet' href='$JSjquit' type='text/css'>
<script type='text/javascript' src='$HC'></script>
<script type='text/javascript' src='$HCmore'></script>
<script type='text/javascript' src='$HCdd'></script>
<script type='text/javascript' src='$HCexp'></script>
<script type='text/javascript' src='$HCann'></script>
";
// Optional per-style <head> additions: a viewport meta tag, web fonts, a
// CSS framework... Included before the style's own sheet, so that the
// style keeps the last word on anything loaded here. A style that does
// not ship this file is unaffected.
if (is_file("styles/$STYLE/head.php")) {
	include "styles/$STYLE/head.php";
}
echo "<link rel='stylesheet' href='styles/$STYLE/css/style.css' type='text/css'>
";
include 'styles/yourheader.php';
echo '</head>';
if ($DEBUG) {
	echo "(Debug mode shouldn't be left permanently)";
}
// Way back to the modern interface, whatever the style
$uitxt = include 'languages/ui/English.php';
if (is_file("languages/ui/$LANG.php")) {
	$uitxt = array_merge($uitxt, include "languages/ui/$LANG.php");
}
echo "<a href='index.php?ui=modern' style='position:fixed;right:10px;bottom:10px;z-index:9;padding:8px 14px;border-radius:6px;background:#17342b;color:#fff;font:14px sans-serif;text-decoration:none'>" . htmlspecialchars($uitxt['modern'], ENT_QUOTES, 'UTF-8') . '</a>';
include "styles/$STYLE/header.php";
?>
