<?php
/**
 * /srv/http/123solar/ui/data.php
 *
 * Modern interface: what the programs/ directory does not give.
 * ?get=day&inv=1&date=20260810	every measure of a day, only those that the inverter records
 * ?get=strings&inv=1&year=2026	kWh of the strings in each day, see scripts/strings.php
 * ?get=info&inv=1		plant, inverter, software and events
 *
 * @package default
 */


include __DIR__ . '/load.php';
$get = isset($_GET['get']) ? $_GET['get'] : '';
$ret = null;
$INV = max(1, $INV);


/**
 * Events, from the last: array(day, hour, text). $start of the lines is written as
 * "#1 date hour", with the date format of the configuration; an event can have many lines
 *
 * @param unknown $file
 * @param unknown $format
 * @return unknown
 */
function events($file, $format) {
	$list = array();
	if (!is_file($file)) {
		return $list;
	}
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
		$date = false;
		if (preg_match('/^(?:#\S+\s+)?(.{4,24}?)\s+(\d\d:\d\d):\d\d\b\s*(.*)$/', $line, $m)) {
			$date = DateTime::createFromFormat("!$format", $m[1], new DateTimeZone('UTC'));
		}
		if ($date) {
			$list[] = array($date->getTimestamp() * 1000, $m[2], trim($m[3]));
		} elseif ($list) {
			$list[count($list) - 1][2] = trim($list[count($list) - 1][2] . "\n" . trim($line));
		}
	}
	return $list;
}


if ($get == 'day') {
	$date = isset($_GET['date']) && is_string($_GET['date']) && preg_match('/^\d{8}$/D', $_GET['date']) ? $_GET['date'] : '';
	$file = "$ROOT/data/invt$INV/csv/$date.csv";
	$ret  = array('t' => array(), 'cols' => new stdClass());
	if ($date != '' && is_file($file) && $handle = fopen($file, 'r')) {
		$names = array('I1V', 'I1A', 'I1P', 'I2V', 'I2A', 'I2P', 'I3V', 'I3A', 'I3P', 'I4V', 'I4A', 'I4P', 'G1V', 'G1A', 'G1P', 'G2V', 'G2A', 'G2P', 'G3V', 'G3A', 'G3P', 'FRQ', 'EFF', 'INVT', 'BOOT', 'SR', 'KWHT');
		$cols  = array();
		$used  = array();
		while (($line = fgetcsv($handle, 1000, ',', '"', '')) !== false) {
			if (count($line) < 28 || !preg_match('/^(\d\d):(\d\d):(\d\d)$/', $line[0], $m)) { // header, or cut line
				continue;
			}
			$ret['t'][] = round($m[1] * 60 + $m[2] + $m[3] / 60, 2); // minutes
			foreach ($names as $k => $name) {
				$value         = trim($line[$k + 1]);
				$cols[$name][] = is_numeric($value) ? round((float) $value, 3) : null;
				if (is_numeric($value)) {
					$used[$name] = true;
				}
			}
		}
		fclose($handle);
		if ($used) {
			$ret['cols'] = array_intersect_key($cols, $used);
		}
	}
	$ret['factor'] = (float) ${'CORRECTFACTOR' . $INV};
	$ret['passo']  = (float) ${'PASSO' . $INV};
}

if ($get == 'strings') {
	include "$ROOT/config/memory.php";
	include "$ROOT/scripts/strings.php";
	$year  = isset($_GET['year']) && is_string($_GET['year']) && preg_match('/^\d{4}$/D', $_GET['year']) ? $_GET['year'] : date('Y');
	$days  = stringsread("$ROOT/data/invt$INV/production/strings$year.csv");
	$cache = "$TMPFS/123s_strings_" . md5($ROOT) . "_{$INV}_$year.csv"; // what the logger has not kept yet
	$days += stringsread($cache);
	$start = microtime(true);
	$new   = '';
	$more  = false;
	foreach (glob("$ROOT/data/invt$INV/csv/$year*.csv") as $file) {
		$date = basename($file, '.csv');
		if (isset($days[$date]) || !preg_match('/^\d{8}$/', $date)) {
			continue;
		}
		if (microtime(true) - $start > 3) { // a small computer needs time: the page asks again
			$more = true;
			break;
		}
		$days[$date] = stringsday($file);
		if ($date < date('Ymd')) {
			$new .= stringsline($date, $days[$date]);
		}
	}
	if ($new != '') {
		@file_put_contents($cache, $new, FILE_APPEND | LOCK_EX);
	}
	$ret = array('days' => (object) $days, 'more' => $more);
}

if ($get == 'info') {
	include "$ROOT/config/memory.php";
	include "$ROOT/config/config_pvoutput.php";
	$live = is_file($LIVEMEMORY) ? json_decode(file_get_contents($LIVEMEMORY), true) : array();
	$file = "$ROOT/data/invt$INV/infos/infos.txt";
	$pvo  = array();
	for ($i = 1; $i <= $NUMPVO; $i++) {
		if (!empty(${'PVOUTPUT' . $i . $INV})) {
			$pvo[] = ${'SYSID' . $i};
		}
	}
	$ret = array(
		'panels' => array(plain(${'PANELS1' . $INV}), plain(${'PANELS2' . $INV})),
		'position' => array((float) $LATITUDE, (float) $LONGITUDE),
		'infos' => is_file($file) ? file_get_contents($file) : '',
		'updated' => is_file($file) ? date('Y-m-d H:i', filemtime($file)) : null,
		'total' => isset($live["KWHT$INV"]) ? $live["KWHT$INV"] * ${'CORRECTFACTOR' . $INV} : null,
		'os' => php_uname('s') . ' ' . php_uname('r'),
		'php' => PHP_VERSION,
		'pvoutput' => $pvo,
		'events' => events("$ROOT/data/invt$INV/infos/events.txt", $DATEFORMAT)
	);
}

header('Content-type: application/json');
header('Cache-Control: no-store');
echo json_encode($ret, JSON_INVALID_UTF8_SUBSTITUTE);
?>
