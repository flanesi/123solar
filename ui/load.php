<?php
/**
 * /srv/http/123solar/ui/load.php
 *
 * Modern interface: configuration and texts, for its pages and for data.php.
 *
 * @package default
 */


if (basename($_SERVER['SCRIPT_FILENAME']) == 'load.php') {
	die('Direct access not permitted');
}
if (!defined('checkaccess')) {
	define('checkaccess', TRUE);
}
$ROOT = dirname(__DIR__);
include "$ROOT/config/config_main.php";
date_default_timezone_set($DTZ);
for ($i = 1; $i <= $NUMINV; $i++) {
	include "$ROOT/config/config_invt$i.php";
}

// Settings of this interface, all optional: admin/admin_ui.php writes them
$UIDEFAULT = 'modern';
$UIMETERN  = '';
$UIHOME    = '';
if (is_file("$ROOT/config/config_ui.php")) {
	include "$ROOT/config/config_ui.php";
}

// Texts: English, then the chosen language over it. What is missing stays in English
$TXT = include "$ROOT/languages/ui/English.php";
if ($LANG != 'English' && preg_match('/^[\p{L}_-]+$/u', $LANG) && is_file("$ROOT/languages/ui/$LANG.php")) {
	$TXT = array_merge($TXT, include "$ROOT/languages/ui/$LANG.php");
}


/**
 * Text ready for the page
 *
 * @param unknown $key
 * @return unknown
 */
function t($key) {
	global $TXT;
	return htmlspecialchars($TXT[$key], ENT_QUOTES, 'UTF-8');
}


/**
 * The admin saves some values already escaped for HTML
 *
 * @param unknown $text
 * @return unknown
 */
function plain($text) {
	return trim(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
}


/**
 * Strings of an inverter: those with a power in the configuration. If there are
 * none, those that the inverter reports in its last record
 *
 * @param unknown $invt
 * @return unknown
 */
function strings($invt) {
	global $ROOT;
	$list = array();
	for ($i = 1; $i <= 4; $i++) {
		$power = (float) $GLOBALS['ARRAY' . $i . '_POWER' . $invt];
		if ($power > 0) {
			$list[] = array('i' => $i, 'kwp' => $power / 1000);
		}
	}
	if (!$list) {
		$files = glob("$ROOT/data/invt$invt/csv/*.csv");
		$lines = $files ? file(end($files)) : array();
		$last  = count($lines) > 1 ? explode(',', end($lines)) : array();
		for ($i = 1; $i <= 4; $i++) {
			if (isset($last[$i * 3]) && trim($last[$i * 3]) !== '') {
				$list[] = array('i' => $i, 'kwp' => null);
			}
		}
	}
	foreach ($list as $k => $string) {
		$list[$k]['about'] = $string['i'] < 3 && count($list) > 1 ? plain($GLOBALS['PANELS' . $string['i'] . $invt]) : '';
	}
	return $list;
}


/**
 * What the scripts have to know about an inverter
 *
 * @param unknown $invt
 * @return unknown
 */
function inverter($invt) {
	$strings = strings($invt);
	$kwp     = array_sum(array_column($strings, 'kwp'));
	if ($kwp <= 0) {
		$kwp = max(1, (float) $GLOBALS['PLANT_POWER' . $invt]) / 1000;
	}
	$history = array();
	if (!empty($GLOBALS['UIHISTORY' . $invt])) { // date => Wp
		foreach ($GLOBALS['UIHISTORY' . $invt] as $date => $power) {
			$history[] = array('from' => $date, 'kwp' => $power / 1000);
		}
		$history[0]['from'] = '1970-01-01'; // also valid for what comes before
		$kwp                = end($history)['kwp'];
	} else {
		$history[] = array('from' => '1970-01-01', 'kwp' => $kwp);
	}
	$expected = array();
	for ($m = 1; $m <= 12; $m++) {
		$expected[] = (float) $GLOBALS['EXPECT' . $m . '_' . $invt];
	}
	$name = plain($GLOBALS['INVNAME' . $invt]);
	return array(
		'n' => $invt,
		'name' => $name === '' ? "#$invt" : $name,
		'power' => max(1, (float) $GLOBALS['PLANT_POWER' . $invt]),
		'phases' => $GLOBALS['PHASE' . $invt] ? 3 : 1,
		'strings' => $strings,
		'history' => $history,
		'expected' => $expected,
		'expectedKwp' => empty($GLOBALS['UIEXPKWP' . $invt]) ? $kwp : (float) $GLOBALS['UIEXPKWP' . $invt] / 1000,
		'vmin' => (float) $GLOBALS['VGRIDUT' . $invt],
		'vmax' => (float) $GLOBALS['VGRIDT' . $invt]
	);
}


// The inverter to show, 0 is all of them
$INV = isset($_GET['inv']) && is_string($_GET['inv']) && ctype_digit($_GET['inv']) ? (int) $_GET['inv'] : 0;
if ($INV > $NUMINV) {
	$INV = 0;
}
if ($NUMINV == 1) {
	$INV = 1;
}
?>
