<?php
/**
 * /srv/http/123solar/ui/head.php
 *
 * Modern interface: start of every page. Needs $PAGE, and $ONEINV when the page
 * can't show all the inverters together.
 *
 * @package default
 */


include __DIR__ . '/load.php';
include "$ROOT/scripts/version.php";
if (!empty($ONEINV) && $INV == 0) {
	$INV = 1;
}
$inverters = array();
for ($i = 1; $i <= $NUMINV; $i++) {
	$inverters[] = inverter($i);
}
$cfg  = array(
	'title' => plain($TITLE),
	'subtitle' => plain(strip_tags($SUBTITLE)),
	'page' => $PAGE,
	'inverter' => $INV,
	'inverters' => $inverters,
	'decimal' => $DPOINT,
	'thousands' => $THSEP,
	'metern' => $UIMETERN,
	'home' => $UIHOME,
	'version' => str_replace('123Solar ', '', $VERSION),
	'txt' => $TXT
);
$VER  = max(array_map('filemtime', array_merge(glob(__DIR__ . '/css/*'), glob(__DIR__ . '/js/*')))); // the browser reloads what changes
$ICON = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%2317342b'/%3E%3Ccircle cx='16' cy='16' r='8' fill='%23f0a020'/%3E%3C/svg%3E";
// Who opens this interface uses it: from now on the address of 123Solar brings back here, see scripts/uichoice.php
if ((isset($_COOKIE['123solar_ui']) ? $_COOKIE['123solar_ui'] : $UIDEFAULT) == 'classic') {
	setcookie('123solar_ui', 'modern', array('expires' => time() + 31536000, 'path' => rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/') . '/', 'samesite' => 'Lax'));
}
header('Content-type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="<?php echo t('locale'); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#17342b">
<title><?php echo t("page_$PAGE") . ', ' . htmlspecialchars($cfg['title'], ENT_QUOTES, 'UTF-8'); ?></title>
<link rel="icon" href="<?php echo $ICON; ?>">
<link rel="stylesheet" href="css/style.css?v=<?php echo $VER; ?>">
</head>
<body>
<nav class="menu" id="menu" aria-label="<?php echo t('main_menu'); ?>"></nav>
<noscript><?php echo t('no_script'); ?> <a href="../index.php?ui=classic"><?php echo t('classic'); ?></a></noscript>

<main>
