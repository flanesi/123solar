<?php
/**
 * /srv/http/123solar/admin/admin.php
 *
 * @package default
 */


include 'secure.php';
include '../config/config_main.php';
include '../scripts/distros/' . $DISTRO . '.php';
include '../config/memory.php';
include '../scripts/version.php';
include '../scripts/links.php';
$url = $UPDATEURL;

admintop('admin', '123Solar');
echo "<script src='$JSjquery'></script>
<script src='../js/version.js'></script>";
?>
<script type='text/javascript'>
$(document).ready(function()
{
var vers='<?php
echo $VERSION;
?>';

$.ajax({
    url : '<?php
echo $url;
?>',
    dataType: 'json',
    type: 'GET',
    success: function(response){
	json =eval(response);
	lastvers =json['LASTVERSION'];

	if (isNewerVersion(lastvers, vers)) {
	document.getElementById('status').src = '../images/24/sign-warning.png';
	document.getElementById('msg').innerHTML = '<a href=\'update.php\'><?php echo tr('Update'); ?></a>';
	} else {
	document.getElementById('status').src = '../images/24/sign-check.png';
	document.getElementById('msg').innerHTML = '';
	}
    },
    error: function(){
	document.getElementById('status').src = '../images/24/sign-question.png';
        document.getElementById('msg').innerHTML = '';
    },
    timeout: 3000
});

})
</script>
<div id='messageSpan'></div>
<?php
$err_cfg = false;
$err_txt = '';
if ($cfgver < $CFGmain) {
	$err_txt .= " config_main";
	$err_cfg = true;
}
for ($i = 1; $i <= $NUMINV; $i++) {
	include "../config/config_invt" . $i . ".php";
	if ($cfgver < $CFGinvt) {
		$err_txt .= " config_invt$i";
		$err_cfg = true;
	}
}
include '../config/config_pvoutput.php';
if ($cfgver < $CFGpvo ) {
	$err_txt .= " config_pvoutput";
	$err_cfg = true;
}

date_default_timezone_set($DTZ);

if (!empty($_GET['startstop'])) {
	$startstop = $_GET['startstop'];
} else {
	$startstop = null;
}
$PIDd = 'stop';
if (file_exists('../scripts/123solar.pid')) {
	$PIDd = date("$DATEFORMAT H:i:s", filemtime('../scripts/123solar.pid'));
	$PID = (int) file_get_contents('../scripts/123solar.pid');
	exec("$PSCMD | grep $PID | grep 123solar.php", $ret);
	if (!isset($ret[1])) {
		$PID = null;
		unlink('../scripts/123solar.pid');
	}
} else {
	$PID = null;
}

$SERVICE  = file_exists('../scripts/123solar.svc'); // 123solar.php --service
$stopfile = '../data/123solar.stop';

if ($startstop == 'start' || $startstop == 'stop') {
	$now = date($DATEFORMAT . ' H:i:s');
	if ($startstop == 'start' && is_null($PID) && $SERVICE) { // it is waiting, or about to be restarted
		if (file_exists($stopfile)) {
			unlink($stopfile);
		}
	} elseif ($startstop == 'start' && is_null($PID)) {
		if ($DEBUG) {
			$myFile     = '../data/123solar.err';
			$command    = 'php ../scripts/123solar.php' . ' >> ../data/123solar.err 2>&1 & echo $!; ';
			$PID        = exec($command);
			$stringData = "#* $now\tStarting 123Solar debug ($PID)\n\n";
			if (!file_put_contents('../scripts/123solar.pid', $PID)) {
				$stringData .= "\n\nCan't write scripts/123solar.pid, you might need to restart php\n\n";
				exec('pkill -f 123solar.php');
			}
			file_put_contents($myFile, $stringData, FILE_APPEND);
		} else {
			$command = 'php ../scripts/123solar.php' . ' > /dev/null 2>&1 & echo $!;';
			$PID     = exec($command);
			file_put_contents('../scripts/123solar.pid', $PID);
		}
		for ($i = 1; $i <= $NUMINV; $i++) {
			if ($DEBUG) {
				$stringData = "#* $now\tStarting 123Solar debug ($PID)\n\n";
			} else {
				$stringData = "#* $now\tStarting 123Solar ($PID)\n\n";
			}
			if (${'SKIPMONITORING' . $i}) {
				$stringData .= "#$i $now\tInverter down for maintenance\n\n";
			}
			$INVTDIR = "../data/invt$i/";
			$stringData .= file_get_contents($INVTDIR . 'infos/events.txt');
			file_put_contents($INVTDIR . 'infos/events.txt', $stringData);
		}
	}
	if ($startstop == 'stop') {
		if (!is_null($PID)) {
			if ($SERVICE) {
				touch($stopfile); // before the kill, as it will be restarted
			}
			$command = exec("kill $PID > /dev/null 2>&1 &");
			unlink('../scripts/123solar.pid');
			if ($DEBUG) {
				$stringData = "#* $now\tStopping 123Solar debug ($PID)\n\n";
				$myFile     = '../data/123solar.err';
				file_put_contents($myFile, $stringData, FILE_APPEND);
			}
			for ($i = 1; $i <= $NUMINV; $i++) {
				$stringData = "#* $now\tStopping 123Solar ($PID)\n\n";
				$INVTDIR    = "../data/invt$i/";
				$stringData .= file_get_contents($INVTDIR . 'infos/events.txt');
				file_put_contents($INVTDIR . 'infos/events.txt', $stringData);
			}
		}
		$PID = null;
		unlink($LIVEMEMORY);
		$data               = file_get_contents($MEMORY);
		$memarray           = json_decode($data, true);
		$memarray['status'] = '123Solar stopped';
		$data               = json_encode($memarray);
		file_put_contents($MEMORY, $data);
	}
	echo "
<script type='text/javascript'>
  document.getElementById('messageSpan').innerHTML = \"" . trjs('...Please wait...') . "<br><img src=\'../images/loading.gif\'>\";
  setTimeout(function () {
    window.location.href = 'admin.php?startstop=done';
  }, 1000);
</script>
";
}
echo "
";

if ($startstop != 'start' && $startstop != 'stop') {
	echo "<form action='admin.php' method='GET'>";
	if (is_null($PID)) {
		echo "<p class='stato' data-tipo='avviso'><i></i>" . tr('123Solar is stopped') . "</p>
		<button type='submit' name='startstop' value='start' class='primario'>" . tr('Start') . "</button>";
		if ($SERVICE && !file_exists($stopfile)) {
			echo "<br>" . tr('Waiting for the service manager to start 123Solar. If you don\'t run it as a service anymore, delete scripts/123solar.svc');
		}
	} else {
		echo "<p class='stato' data-tipo='ok'><i></i>" . tr('123s run as pid {1} since {2}', $PID, $PIDd) . "</p>
		<button type='submit' name='startstop' value='stop' onclick=\"return confirm('" . trjs('Stop 123Solar ?') . "')\">" . tr('Stop') . "</button>";
	}
	if ($err_cfg) {
		echo "<br><img src='../images/24/sign-error.png' width='24' height='24' border='0'> " . tr('Your config need to be updated ! Please, check and save : {1} file(s)', $err_txt);
	}
	echo "</form>
<ul class='elenco'>
<li><a href='admin_main.php'>" . tr('Main configuration') . "</a></li>
<li><a href='admin_invt.php'>" . tr('Inverter(s) configuration') . "</a></li>
<li><a href='admin_ui.php'>" . tr('Web interface configuration') . "</a></li>
<li><a href='admin_pvo.php'>" . tr('PVoutput configuration') . "</a></li>
<li><a href='help.php'>" . tr('Help and debugger') . "</a></li>
</ul>
<p class='versione'><img src='../images/24/sign-sync.png' id='status' width=24 height=24 alt=''> <a href='update.php'>$VERSION</a> <span id='msg'></span></p>
<p class='tenue'><a href='kiva.html'>" . tr('123solar is free !') . "</a></p>
";
}
adminbottom();
?>
