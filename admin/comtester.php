<?php
/**
 * /srv/http/123solar/admin/comtester.php
 *
 * @package default
 */

include 'secure.php';
admintop('help', tr('Enhanced com. tester'));
include 'whitelistprotocols.php';
include 'checkcom.php';
date_default_timezone_set($DTZ);

if (!empty($_POST['invtnum']) && is_numeric($_POST['invtnum'])) {
	$invtnum = $_POST['invtnum'];
} else {
	$invtnum = 1;
}
include "../config/config_invt$invtnum.php";

if (!empty($_POST['PROTOCOLx']) && is_string($_POST['PROTOCOLx']) && in_array($_POST['PROTOCOLx'], $whiteprotocols, true)) {
	$PROTOCOLx = $_POST['PROTOCOLx'];
} else {
	$PROTOCOLx = ${'PROTOCOL'.$invtnum};
}
if (!empty($_POST['PHASEx']) && in_array($_POST['PHASEx'], array('true', 'false'), true)) {
	$PHASEx = $_POST['PHASEx'];
} else {
	$PHASEx = "${'PHASE'.$invtnum}";
}
if (!empty($_POST['PORTx']) && is_string($_POST['PORTx'])) {
	$PORTx = $_POST['PORTx'];
} else {
	$PORTx =  ${'PORT'.$invtnum};
}
if (!empty($_POST['COMOPTIONx']) && is_string($_POST['COMOPTIONx'])) {
	$COMOPTIONx = $_POST['COMOPTIONx'];
} else {
	$COMOPTIONx =  ${'COMOPTION'.$invtnum};
}
if (!empty($_POST['ADRx']) && is_string($_POST['ADRx'])) {
	$ADRx = $_POST['ADRx'];
} else {
	$ADRx =  ${'ADR'.$invtnum};
}
if (!empty($_POST['bntsubmit'])) {
	$bntsubmit = $_POST['bntsubmit'];
} else {
	$bntsubmit = null;
}
if (!checkcom($PORTx) || !checkcom($ADRx) || !checkcom($COMOPTIONx)) {
	echo "<br><div align=center><font color='#8B0000'><b>" . tr('Port, address or communication options not accepted !') . "</b></font><br>
<br>" . tr('These characters can\'t be used :') . " | &amp; ; &lt; &gt; ( ) \$ ` \\ \" '<br></div>";
	$PORTx      = ${'PORT'.$invtnum};
	$ADRx       = ${'ADR'.$invtnum};
	$COMOPTIONx = ${'COMOPTION'.$invtnum};
	$bntsubmit  = null;
}

echo "<br>
<p class='tenue'>" . tr('Test your com app reliability hence you can adjust the parameters') . "</p>
<form method='POST' action='comtester.php' class='quale'><select name='invtnum' onchange='this.form.submit()'>";
for ($i = 1; $i <= $NUMINV; $i++) {
	include "../config/config_invt$i.php";
	if ($invtnum == $i) {
		echo "<option SELECTED value=$i>";
	} else {
		echo "<option value=$i>";
	}
	echo tr('Inverter #{1}', $i) . "</option>";
}
echo '</select>';

echo " <b> " . tr('{1} protocol', ${'PROTOCOL' . $invtnum}) . "</b></form>
<form method='POST' action='comtester.php'>
<table>
<tr><td><label>" . tr('phase') . "</label><div class=campo> <select name='PHASEx'>";
if ($PHASEx == 'true') {
	echo "<option value='false'>" . tr('Single') . "</option><option SELECTED value='true'>" . tr('Three') . "</option>";
} else {
	echo "<option SELECTED value='false'>" . tr('Single') . "</option><option value='true'>" . tr('Three') . "</option>";
}
echo "
</select></div></td>
<td><label>" . tr('Port') . "</label><div class=campo> <input type='text' name='PORTx' size=10 value=\"$PORTx\"></div></td>
<td><label>" . tr('RS485 | IP adress') . "</label><div class=campo> <input type='text' name='ADRx' value=\"$ADRx\" style='width:80px'></div></td>
<td><label>" . tr('Communication options') . "</label><div class=campo> <input type='text' name='COMOPTIONx' value=\"$COMOPTIONx\" size=10></div></td>
</tr></table>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='help.php'\" value='" . tr('Back') . "'>&nbsp;<button type='submit' name='bntsubmit' value='Test communication' ";
if (file_exists('../scripts/123solar.pid')) {
	echo "onclick=\"if(!confirm('" . trjs('123Solar will be stopped for this test, continue ?') . "')){return false;}\"";
}
echo '>' . tr('Test communication') . '</button></div>
</form>
<br>';
if ($bntsubmit == 'Test communication') {
	if (file_exists('../scripts/123solar.pid')) {
		$pid     = (int) file_get_contents('../scripts/123solar.pid');
		if (file_exists('../scripts/123solar.svc')) {
			touch('../data/123solar.stop'); // or the service would be restarted
		}
		$command = exec("kill -9 $pid > /dev/null 2>&1 &");
		unlink('../scripts/123solar.pid');
		usleep(500000);
	}
	$try       = 10;
	$timemax   = 0;
	$timemin   = 10000000;
	$errcnt    = 0;

	$invt_num = 0;
	$PROTOCOL0  = ${'PROTOCOL' . $invtnum};
	if ($PHASEx == 'false') {
		$PHASE0 = false;
	} else {
		$PHASE0 = true;
	}
	$PORT0      = "$PORTx";
	$ADR0       = "$ADRx";
	$COMOPTION0 = "$COMOPTIONx";
	$DEBUG      = false;

	for ($i = 1; $i <= $try; $i++) {
		$start = microtime(true);
		$ret = include "../scripts/protocols/$PROTOCOLx.php";
		if ($ret && $RET == 'OK') {
			$time_elapsed_secs = microtime(true) - $start;
			if ($time_elapsed_secs > $timemax) {
				$timemax = $time_elapsed_secs;
			}
			if ($time_elapsed_secs < $timemin) {
				$timemin = $time_elapsed_secs;
			}
			$stamp = round(($time_elapsed_secs*1000), 2);
			echo "<font color='#888'>$i : $CMD_RETURN $stamp (ms)</font><br>";
		} else {
			$errcnt++;
			echo "<font color='#8B0000'>$i : $CMD_RETURN " . tr('ERROR !') . "</font><br>";
		}

	}

	$timemin = round(($timemin*1000), 2);
	$timemax = round(($timemax*1000), 2);
	$stamp = date('d/m/Y H:i:s');

	if ($errcnt != $try) {
		echo "<br><b>$stamp : $CMD_POOLING <br>" . tr('Result : best {1} ms - worst {2} ms - {3} error(s)', $timemin, $timemax, $errcnt) . "</b>";
	} else {
		echo "<br><font color='#8B0000'>" . tr('Errors while testing : {1}', $CMD_POOLING) . "</font>";
	}
}
adminbottom();
?>
