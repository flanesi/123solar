<?php
/**
 * /srv/http/123solar/scripts/strings.php
 *
 * Energy of each string. The inverters only count the total, here it is worked
 * out from the DC power of the strings, recorded every 5 minutes in
 * data/invtX/csv/. The result is before the losses of the inverter: use it to
 * share out the energy counted by the inverter.
 *
 * data/invtX/production/stringsYYYY.csv keeps it: date,kWh of string 1,2,3,4
 * (empty if the inverter does not give the power of that string). The logger
 * writes it every morning, so it also stays when the detailed days are purged.
 *
 * @package default
 */


/**
 * Energy of the strings in a day
 *
 * @param string  $file data/invtX/csv/YYYYMMDD.csv
 * @return array kWh of the 4 strings, null for those without power
 */
function stringsday($file) {
	$sum    = array(null, null, null, null);
	$before = array(null, null, null, null);
	$handle = is_file($file) ? fopen($file, 'r') : false;
	if (!$handle) {
		return $sum;
	}
	while (($line = fgets($handle, 1000)) !== false) {
		$line = explode(',', $line);
		if (count($line) < 28 || !preg_match('/^(\d\d):(\d\d):(\d\d)$/', $line[0], $m)) { // header, or cut line
			continue;
		}
		$time = $m[1] * 3600 + $m[2] * 60 + $m[3];
		for ($i = 0; $i < 4; $i++) {
			$power = trim($line[$i * 3 + 3]);
			if (!is_numeric($power)) {
				continue;
			}
			$power = max(0, (float) $power);
			if ($before[$i] === null) {
				$sum[$i] = 0;
			} else {
				$secs = $time - $before[$i][0];
				if ($secs > 0 && $secs <= 1800) { // nothing is known of a longer hole
					$sum[$i] += ($power + $before[$i][1]) / 2 * $secs / 3600000;
				}
			}
			$before[$i] = array($time, $power);
		}
	}
	fclose($handle);
	return $sum;
}


/**
 * Energy of the strings in a day, as the modern interface shows it: adjusted so that
 * their sum is the energy counted by the inverter
 *
 * @param string  $file   data/invtX/csv/YYYYMMDD.csv
 * @param float   $passo  pass-over value of the counter
 * @param float   $factor correction factor
 * @return array kWh of the 4 strings, null if it is not known
 */
function stringsadjusted($file, $passo, $factor) {
	$sum   = stringsday($file);
	$total = 0;
	$prev  = null;
	foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : array() as $line) {
		$line = explode(',', $line);
		$kwht = isset($line[27]) ? trim($line[27]) : '';
		if (!is_numeric($kwht)) {
			continue;
		}
		if ($prev !== null) {
			$total += $kwht - $prev + ($kwht < $prev && $prev > $passo / 2 ? $passo : 0);
		}
		$prev = (float) $kwht;
	}
	$dc = array_sum($sum);
	foreach ($sum as $i => $kwh) {
		if ($kwh !== null) {
			$sum[$i] = $dc > 0 ? round($kwh / $dc * $total * $factor, 3) : ($total > 0 ? null : 0);
		}
	}
	return $sum;
}


/**
 * Read the days already worked out
 *
 * @param string  $file
 * @return array YYYYMMDD => kWh of the 4 strings
 */
function stringsread($file) {
	$days = array();
	foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : array() as $line) {
		$line = explode(',', trim($line));
		if (count($line) == 5 && preg_match('/^\d{8}$/', $line[0])) {
			$date        = array_shift($line);
			$days[$date] = array_map(function ($kwh) {
					return is_numeric($kwh) ? (float) $kwh : null;
				}, $line);
		}
	}
	return $days;
}


/**
 * A line to write
 *
 * @param string  $date YYYYMMDD
 * @param array   $sum
 * @return string
 */
function stringsline($date, $sum) {
	foreach ($sum as $i => $kwh) {
		$sum[$i] = $kwh === null ? '' : round($kwh, 3);
	}
	return $date . ',' . implode(',', $sum) . "\r\n";
}


/**
 * Keep the finished days that are not yet kept, from the oldest. Not all of them
 * at once, to not hold the logger: the others follow on the next mornings
 *
 * @param string  $invtdir data/invtX
 * @param int     $max     days
 */
function stringssave($invtdir, $max = 60) {
	$kept = array();
	foreach (glob("$invtdir/csv/*.csv") as $file) {
		$date = basename($file, '.csv');
		$year = substr($date, 0, 4);
		if (!preg_match('/^\d{8}$/', $date) || $date >= date('Ymd')) {
			continue;
		}
		$out = "$invtdir/production/strings$year.csv";
		if (!isset($kept[$year])) {
			$kept[$year] = stringsread($out);
		}
		if (!isset($kept[$year][$date])) {
			if ($max-- <= 0) {
				break;
			}
			file_put_contents($out, stringsline($date, stringsday($file)), FILE_APPEND);
		}
	}
}


?>
