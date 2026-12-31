<?php
/**
 * /srv/http/123solar/admin/updater.php
 *
 * @package default
 */


session_start();
$CURDIR = $_SESSION['CURDIR']; // /srv/http/123solar
$SRVDIR = $_SESSION['SRVDIR']; // /srv/http

if (empty($CURDIR) || !is_string($CURDIR) || empty($SRVDIR) || !is_string($SRVDIR) || basename(__DIR__) != '_INSTALL') {
	die('ERROR');
}
set_time_limit(600);
$time_start = microtime(true);
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>123solar Updater</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { margin: 0; background: #f5f6f3; color: #17231d; font: 16px/1.5 system-ui, sans-serif; }
header { background: #17342b; color: #fff; padding: 16px 24px; font-weight: 600; }
main { padding: 24px; max-width: 760px; overflow-wrap: anywhere; }
kbd { background: #fff; border: 1px solid #a9b7ad; border-radius: 4px; font-size: .85em; padding: 1px 5px; }
input { font: inherit; background: #17342b; color: #fff; border: 0; border-radius: 6px; padding: 9px 18px; cursor: pointer; }
</style>
</head>
<body>
<header>123Solar</header>
<main>
<?php
$error       = false;
$log         = '';
$destination = 'temp.tar.gz';

include "$CURDIR/scripts/version.php";
$json   = file_get_contents($UPDATEURL);
$data   = json_decode($json, true);
$lastv  = $data['LASTVERSION'];
$source = $data['LINK'];
$md5    = $data['md5'];

define('checkaccess', TRUE);
include "$CURDIR/config/config_main.php";
include "$CURDIR/scripts/adminlang.php";
tr(''); // read the texts now, this installation will be moved
date_default_timezone_set($DTZ);


/**
 *
 * @param unknown $source
 * @param unknown $dest
 * @param unknown $permissions
 * @return unknown
 */
function xcopy($source, $dest, $permissions) {
	if (is_link($source)) { // Check for symlinks
		return symlink(readlink($source), $dest);
	}
	if (is_file($source)) { // Simple copy for a file
		return copy($source, $dest);
	}
	if (!is_dir($dest)) { // Make destination directory
		mkdir($dest, 0755);
	}
	$dir = dir($source); // Loop through the folder
	while (false !== $entry = $dir->read()) { // Skip pointers
		if ($entry == '.' || $entry == '..') {
			continue;
		}
		xcopy("$source/$entry", "$dest/$entry", $permissions); // Deep copy directories
	}
	$dir->close();
	return true;
}


// Check free space
$bytes     = disk_free_space(".");
$si_prefix = array(
	'B',
	'KB',
	'MB',
	'GB',
	'TB',
	'EB',
	'ZB',
	'YB'
);
$base      = 1024;
$class     = min((int) log($bytes, $base), count($si_prefix) - 1);
if ($bytes < 32000000) {
	$error = true;
	$log .= "ERROR: You should have at least 32 MB left on your disk<br>";
} else {
	$log .= "OK: Checked free space of at least 32 MB<br>";
}

if ($CURDIR == $SRVDIR) {
	$error = true;
	$log .= "ERROR: 123solar should not be installed as websever's root directory<br>";
}

if (!$error) { // download
	$fp = fopen("$destination", 'w+');
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, "$source");
	curl_setopt($ch, CURLOPT_BUFFERSIZE,128);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_NOPROGRESS, false);
	curl_setopt($ch, CURLOPT_HEADER, 0);
	curl_setopt($ch, CURLOPT_FILE, $fp);
	curl_exec($ch);

	if (curl_getinfo($ch, CURLINFO_HTTP_CODE) != 200) {
		$error = true;
		$log .= "ERROR: Downloading<br>";
	} else {
		$log .= "OK: Downloading<br>";
	}
	curl_close($ch);
	fclose($fp);
}

if (!$error) {
	if (empty($md5) || md5_file($destination) !== $md5) {
		$error = true;
		$log .= "ERROR: md5sum<br>";
	} else {
		$log .= "OK: md5sum checked<br>";
	}
}

if (!$error) {
	exec("tar -xzvf $destination -C $SRVDIR/_INSTALL/", $output, $return); // Return will return non-zero upon an error
	if ($return) {
		$error = true;
		$log .= "ERROR: Extracting<br>";
	} else {
		$log .= "OK: Extracting<br>";
	}
}

if (!$error) {
	if (!xcopy("$CURDIR/data/", "$SRVDIR/_INSTALL/123solar/data/", 0644)) {
		$error = true;
		$log .= "ERROR: Failed to import data<br>";
	} else {
		$log .= "OK: Imported data<br>";
	}
	if (!xcopy("$CURDIR/config/", "$SRVDIR/_INSTALL/123solar/config/", 0644)) {
		$error = true;
		$log .= "ERROR: Failed to import config<br>";
	} else {
		$log .= "OK: Imported config<br>";
	}
}

// Import user styles: those that the new release does not ship
$stylist = $error ? array() : scandir("$SRVDIR/_INSTALL/123solar/styles/");

if (!$error) {
    $styldir = scandir("$CURDIR/styles/");
    $cnt     = count($styldir);
    for ($i = 0; $i < $cnt; $i++) {
        if (is_dir("$CURDIR/styles/$styldir[$i]/") && !in_array($styldir[$i], array('.','..')) && !in_array($styldir[$i], $stylist)) {
            if (!xcopy("$CURDIR/styles/$styldir[$i]/", "$SRVDIR/_INSTALL/123solar/styles/$styldir[$i]/", 0644)) {
                $error = true;
                $log .= "ERROR: Failed to import styles $styldir[$i]<br>";
            } else {
                $log .= "OK: Imported user style $styldir[$i]<br>";
            }
        }
    }
}

// Import user protocols
// Anything under scripts/protocols/ that the new release does not ship is a
// user protocol: it would otherwise be lost, and a missing protocol is not
// reported anywhere, since including a file that no longer exists is only a
// PHP warning. Derived from the extracted release instead of a hardcoded
// list, so it needs no upkeep when protocols are added or removed.
if (!$error) {
	$stockproto = scandir("$SRVDIR/_INSTALL/123solar/scripts/protocols/");
	$protodir   = scandir("$CURDIR/scripts/protocols/");
	$cnt        = count($protodir);
	for ($i = 0; $i < $cnt; $i++) {
		if (in_array($protodir[$i], array('.', '..')) || in_array($protodir[$i], $stockproto)) {
			continue;
		}
		if (!xcopy("$CURDIR/scripts/protocols/$protodir[$i]", "$SRVDIR/_INSTALL/123solar/scripts/protocols/$protodir[$i]", 0644)) {
			$error = true;
			$log .= "ERROR: Failed to import protocol $protodir[$i]<br>";
		} else {
			$log .= "OK: Imported user protocol $protodir[$i]<br>";
		}
	}
}

if (!$error) {
	if (file_exists("$CURDIR/scripts/123solar.pid")) {
		$pid     = (int) file_get_contents("$CURDIR/scripts/123solar.pid");
		$command = exec("kill -9 $pid > /dev/null 2>&1 &");
		unlink("$CURDIR/scripts/123solar.pid");
	}
	if (file_exists("$CURDIR/scripts/123solar.svc")) { // Run as a service
		// If stopped from the admin, it is waiting in the directory about to be removed
		$pid     = (int) file_get_contents("$CURDIR/scripts/123solar.svc");
		$args    = exec("ps -p $pid -o args=");
		if (strpos($args, '123solar.php') !== false) { // not a reused pid
			$command = exec("kill -9 $pid > /dev/null 2>&1 &");
		}
		copy("$CURDIR/scripts/123solar.svc", "$SRVDIR/_INSTALL/123solar/scripts/123solar.svc");
	}
}

if (!$error) { // Renaming
	$d = date('Ymd');
	exec("mv $CURDIR/ $CURDIR" . "$d/", $output, $return); // Return will return non-zero upon an error
	if ($return) {
		$error = true;
		$log .= "ERROR: mv $CURDIR/ $CURDIR.$d/<br>";
	} else {
		$log .= "OK: mv $CURDIR/ $CURDIR.$d/<br>";
	}
}

if (!$error) { // Installing new
	exec("mv $SRVDIR/_INSTALL/123solar/ $CURDIR/", $output, $return);
	if ($return) {
		$error = true;
		$log .= "ERROR: mv $SRVDIR/_INSTALL/123solar/ $CURDIR/<br>";
	} else {
		$log .= "OK: mv $SRVDIR/_INSTALL/123solar/ $CURDIR/<br>";
	}
}

if (!$error) { // Log the update so that a later anomaly can be matched with it
	// Written here, once the new installation is in place, so the line lands
	// in the events of the running install; data/ was imported earlier, so
	// the previous history is already there. logevents() is not used: it
	// lives in scripts/loadcfg.php and builds its path from __FILE__, which
	// no longer resolves now that the old installation has been renamed.
	// The events are kept per inverter and info.php shows one at a time, so
	// an update, which concerns them all, goes in each of them.
	$now = date($DATEFORMAT . ' H:i:s');
	for ($i = 1; $i <= $NUMINV; $i++) {
		$eventsfile = "$CURDIR/data/invt$i/infos/events.txt";
		if (!is_file($eventsfile)) {
			continue;
		}
		if (file_put_contents($eventsfile, "$now\tUpdated to $lastv\n\n" . @file_get_contents($eventsfile)) === false) {
			$log .= "ERROR: Failed to log the update in the events of invt$i<br>";
		} else {
			$log .= "OK: Logged the update in the events of invt$i<br>";
		}
	}
}

if (file_exists($destination)) {
	if (!unlink("$destination")) {
		$log .= "ERROR: Can't remove $destination<br>";
	} else {
		$log .= "OK: Removed $destination<br>";
	}
}

// Sync
exec("sync", $output, $return);

if (!$error) { // Compressing older in background
	$d   = date('Ymd');
	$rnd = rand();
	shell_exec("tar -czPf $SRVDIR/_INSTALL/123s_backup_" . $d . '_' . $rnd . ".tar.gz $CURDIR" . "$d/ --remove-files 2>/dev/null >/dev/null &");
}

if (!$error) {
	echo "<br>
<font color='#228B22'><b>" . tr('Update completed.') . "</b></font>
<br><br>$SRVDIR/_INSTALL/123s_backup_" . $d . '_' . $rnd . ".tar.gz " . tr('is being created. For security reason, move it away from your webserver directory !') . "
<br><br>" . tr('If you have graphical issue, force the refresh of your browser cache') . " ( <kbd>Ctrl</kbd> + <kbd>Shift</kbd> + <kbd>R</kbd> )
<br><br>" . tr('Please, take also this occasion to update your system.');
} else {
	$time_end       = microtime(true);
	$execution_time = (float) $time_end - $time_start;
	echo "<br><font color='#8B0000'><b>" . tr('The update didn\'t complete as expected !') . "</b></font>
<br><br>$log
<br>CURDIR: $CURDIR
<br>SRVDIR: $SRVDIR
<br>" . tr('Total Execution Time: {1} secs', $execution_time) . "
";
}

session_destroy();
$trimmed = str_replace($SRVDIR, '', $CURDIR);
echo "<br><br><INPUT TYPE='button' onClick=\"location.href='..$trimmed/admin/'\" value='" . tr('Go back to admin') . "'>";
?>
</main>
</body>
</html>
<?php
unlink(__FILE__);
?>
