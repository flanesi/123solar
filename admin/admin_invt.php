<?php
/**
 * /srv/http/123solar/admin/admin_invt.php
 *
 * @package default
 */


include 'secure.php';
admintop('admin_invt', tr('Inverter(s) configuration'));
?>
<script>
    function recalculateSum()
    {
    var num1 = parseInt(document.getElementById("Num1").value);
    var num2 = parseInt(document.getElementById("Num2").value);
	var num3 = parseInt(document.getElementById("Num3").value);
	var num4 = parseInt(document.getElementById("Num4").value);
	var num5 = parseInt(document.getElementById("Num5").value);
    var num6 = parseInt(document.getElementById("Num6").value);
	var num7 = parseInt(document.getElementById("Num7").value);
	var num8 = parseInt(document.getElementById("Num8").value);
	var num9 = parseInt(document.getElementById("Num9").value);
    var num10 = parseInt(document.getElementById("Num10").value);
	var num11 = parseInt(document.getElementById("Num11").value);
	var num12 = parseInt(document.getElementById("Num12").value);
    document.getElementById("Sum").innerHTML = num1 + num2 + num3+ num4+ num5+ num6+ num7+ num8+ num9+ num10+ num11+ num12;
    }
</script>
<?php
if (!empty($_POST['invt_num']) && is_numeric($_POST['invt_num'])) {
	$invt_num = $_POST['invt_num'];
} else {
	if (!empty($_GET['invt_num']) && is_numeric($_GET['invt_num'])) {
		$invt_num = ($_GET['invt_num']);
	} else {
		$invt_num = 1;
	}
}

// Allow fields
$portlist   = array(
	'aurora',
	'fronius-fslurp',
	'sdm120c',
	'jfyspot'
);
$adresslist = array(
	'aurora',
	'485solar-get',
	'SBFspot',
	'rklogger',
	'fronius-fslurp',
	'sdm120c',
	'sdm120c-pool',
	'fronius',
	'kaco',
	'piko',
	'solarlog',
	'abbuno',
	'sma-speedwire',
	'solarman'
);

if ($NUMINV > 1) { //multi
	echo "
<form method='POST' action='admin_invt.php'>
  <div class='quale'><label>" . tr('Select an inverter') . "</label> <select name='invt_num' onchange='this.form.submit()'>
";
	for ($i = 1; $i <= $NUMINV; $i++) {
		include "../config/config_invt" . $i . ".php";
		if ($invt_num == $i) {
			echo "<option value='$i' SELECTED>";
		} else {
			echo "<option value='$i'>";
		}
		echo "$i (${'INVNAME'.$i})</option>";
	}
	echo "
</select></div>
</form>";
} else {
	echo '<br>';
} // multi
if (file_exists('../config/config_invt' . $invt_num . '.php')) {
	include "../config/config_invt" . $invt_num . ".php";
} else {
	include '../config/config_invt1.php';
	${'INVNAME' . $invt_num}        = $invt_num;
	${'PLANT_POWER' . $invt_num}    = $PLANT_POWER1;
	${'PHASE' . $invt_num}          = $PHASE1;
	${'CORRECTFACTOR' . $invt_num}  = 1;
	${'KWHTOFFSET' . $invt_num}     = 0;
	${'PASSO' . $invt_num}          = $PASSO1;
	${'SR' . $invt_num}             = 'no';
	${'PORT' . $invt_num}           = $PORT1;
	${'PROTOCOL' . $invt_num}       = $PROTOCOL1;
	${'ADR' . $invt_num}            = 0;
	${'COMOPTION' . $invt_num}      = '';
	${'SYNC' . $invt_num}           = false;
	${'SKIPMONITORING' . $invt_num} = false;
	${'LOGCOM' . $invt_num}         = false;
	${'YMAX' . $invt_num}           = $YMAX1;
	${'YINTERVAL' . $invt_num}      = $YINTERVAL1;
	${'PANELS1' . $invt_num}        = $PANELS11;
	${'PANELS2' . $invt_num}        = $PANELS21;
	${'ARRAY1_POWER' . $invt_num}   = $ARRAY1_POWER1;
	${'ARRAY2_POWER' . $invt_num}   = $ARRAY2_POWER1;
	${'ARRAY3_POWER' . $invt_num}   = $ARRAY3_POWER1;
	${'ARRAY4_POWER' . $invt_num}   = $ARRAY4_POWER1;
	${'EXPECT1_' . $invt_num}       = $EXPECT1_1;
	${'EXPECT2_' . $invt_num}       = $EXPECT2_1;
	${'EXPECT3_' . $invt_num}       = $EXPECT3_1;
	${'EXPECT4_' . $invt_num}       = $EXPECT4_1;
	${'EXPECT5_' . $invt_num}       = $EXPECT5_1;
	${'EXPECT6_' . $invt_num}       = $EXPECT6_1;
	${'EXPECT7_' . $invt_num}       = $EXPECT7_1;
	${'EXPECT8_' . $invt_num}       = $EXPECT8_1;
	${'EXPECT9_' . $invt_num}       = $EXPECT9_1;
	${'EXPECT10_' . $invt_num}      = $EXPECT10_1;
	${'EXPECT11_' . $invt_num}      = $EXPECT11_1;
	${'EXPECT12_' . $invt_num}      = $EXPECT12_1;
	${'EMAIL' . $invt_num}          = $EMAIL1;
	${'AWPOOLING' . $invt_num}      = $AWPOOLING1;
	${'DIGESTMAIL' . $invt_num}     = $DIGESTMAIL1;
	${'FILTER' . $invt_num}         = $FILTER1;
	${'MAILW' . $invt_num}          = $MAILW1;
	${'SENDALARMS' . $invt_num}     = $SENDALARMS1;
	${'SENDMSGS' . $invt_num}       = $SENDMSGS1;
	${'NORESPM' . $invt_num}        = $NORESPM1;
	${'LOGMAW' . $invt_num}         = $LOGMAW1;
	${'VGRIDUT' . $invt_num}        = $VGRIDUT1;
	${'VGRIDT' . $invt_num}         = $VGRIDT1;
	${'RISOT' . $invt_num}          = $RISOT1;
	${'ILEAKT' . $invt_num}         = $ILEAKT1;
	${'RPITOK' . $invt_num}         = $RPITOK1;
	${'POUKEY' . $invt_num}         = $POUKEY1;
}
if (!isset(${'KWHTOFFSET' . $invt_num})) { // Configuration saved before 2.0.0
	${'KWHTOFFSET' . $invt_num} = 0;
}
echo "
<div align=center><form action='admin_invt2.php' method='post'>
<fieldset style='width:90%;'>
<legend><b>" . tr('Inverter #{1}', $invt_num) . " </b></legend>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td><label>" . tr('Short description name') . "</label><div class=campo> <input type='text' name='INVNAMEx' value=\"${'INVNAME'.$invt_num}\" size=10></div></td></tr>
<tr><td colspan=5><b>" . tr('Specs :') . " </b></td></tr>
<tr>
<td><label>" . tr('Plant Power') . "</label><div class=campo> <input type='number' name='PLANT_POWERx' value='${'PLANT_POWER'.$invt_num}' min=0 style='width:60px'> Wp</div></td>
<td><label>" . tr('phase') . "</label><div class=campo> <select name='PHASEx' title='" . tr('Single/Three phased') . "'>";
if ("{${'PHASE' . $invt_num}}") {
	echo "<option value=''>" . tr('Single') . "</option><option SELECTED value='true'>" . tr('Three') . "</option>";
} else {
	echo "<option SELECTED value=''>" . tr('Single') . "</option><option value='true'>" . tr('Three') . "</option>";
}
echo "
</select>
</div></td>
<td><label>" . tr('Correction factor') . "</label><div class=campo> <input type='text' name='CORRECTFACTORx' value='${'CORRECTFACTOR'.$invt_num}' size=3 min='0' max='2' style='width:60px' title='" . tr('If your inverter production is not equal with another calibrated counter, you may adjust this parameter (If your inverter is 2% too optimist set it to 0.98)') . "'>
</div></td>
<td>
<label>" . tr('Pass-over value') . "</label><div class=campo> <input type='number' name='PASSOx' value='${'PASSO'.$invt_num}' size=3 min=0 style='width:80px' title='" . tr('Up to where your counter can count until it return to zero') . "'> kWh</div></td>
<td><label>" . tr('Counter offset') . "</label><div class=campo> <input type='text' name='KWHTOFFSETx' value='${'KWHTOFFSET'.$invt_num}' size=3 style='width:80px' title='" . tr('Added to the total counter of the inverter. After replacing an inverter, set it to the last total of the old one minus the first total of the new one') . "'> kWh
</div></td>
<td>
<label>" . tr('Sensor') . "</label><div class=campo> <select name='SRx' title='" . tr('Solar radiation sensor') . "'>";
$dir = '../config/sensor/';

if ("{${'SR' . $invt_num}}" == 'no') {
	echo "<option value='no' SELECTED>";
} else {
	echo "<option value='no'>";
}
echo tr('no') . '</option>';

$output = glob("$dir*.php");
sort($output);
$cnt = count($output);

for ($i = 0; $i < $cnt; $i++) {
	$output[$i] = str_replace("$dir", '', "$output[$i]");
	$option     = substr_replace($output[$i], "", -4);
	if ("{${'SR' . $invt_num}}" == $option) {
		echo "<option SELECTED>";
	} else {
		echo "<option>";
	}
	echo "$option</option>";
}
echo "
</select>
</div></td>
</tr>
</table>
<hr>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=5><b>" . tr('Protocol :') . " </b></td></tr>
<tr>
<td><label>" . tr('Port') . "</label><div class=campo> <input type='text' name='PORTx' size=10";
if (!in_array("{${'PROTOCOL' . $invt_num}}", $portlist)) {
	echo " value='' disabled";
}
echo " value=\"${'PORT'.$invt_num}\"></div></td>
<td>
<label>" . tr('Protocol') . "</label><div class=campo> <select name='PROTOCOLx' onchange='this.form.submit()'>";

$dir    = '../scripts/protocols/';
$output = glob("$dir*.php");
sort($output);
$cnt = count($output);

for ($i = 0; $i < $cnt; $i++) {
	$output[$i] = str_replace("$dir", '', "$output[$i]");
	$option     = substr_replace($output[$i], "", -4);
	if (!preg_match("/_checks/", $option) && !preg_match("/_startup/", $option)) {
		if ("{${'PROTOCOL' . $invt_num}}" == $option) {
			echo '<option SELECTED>';
		} else {
			echo '<option>';
		}
		echo "$option</option>";
	}
}
echo "
</select>
</div></td><td>";
if ("{${'PROTOCOL' . $invt_num}}" == '485solar-get' || "{${'PROTOCOL' . $invt_num}}" == 'SBFspot') {
	echo '<label>' . tr('SMA inverter num. 0-9') . '</label><div class=campo> ';
} else {
	echo '<label>' . tr('RS485 | IP adress') . '</label><div class=campo> ';
}
echo "
<input type='text' name='ADRx' value='${'ADR'.$invt_num}' style='width:80px' title='" . tr('RS485 adress or IP') . "'";
if (!in_array("{${'PROTOCOL' . $invt_num}}", $adresslist)) {
	echo " value='' disabled";
}
echo ">
</div></td>
<td><label>" . tr('Communication options') . "</label><div class=campo> <input type='text' name='COMOPTIONx' value=\"${'COMOPTION'.$invt_num}\" size=10  title='" . tr('Not available for all protocols : If you got com. errors, please read the manual for more details') . "'></div></td>
</tr><tr>
<td>
<label>" . tr('Sync. inverter time daily') . "</label><div class=campo> <select name='SYNCx' title='" . tr('If available') . "'>";
if ("{${'SYNC' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td>
<label>" . tr('Log com. errors') . "</label><div class=campo> <select name='LOGCOMx' title='" . tr('It will log communication errors in event') . "'>";
if ("{${'LOGCOM' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td>
<label>" . tr('Skip monitoring') . "</label><div class=campo> <select name='SKIPMONITORINGx' title='" . tr('If inverter is down for maintenance') . "'>";
if ($NUMINV > 1) {
	if ("{${'SKIPMONITORING' . $invt_num}}") {
		echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
	} else {
		echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
	}
} else {
	echo "<option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td><button type='submit' name='bntsubmit' value='Test communication' ";
if (file_exists('../scripts/123solar.pid')) {
	echo "onclick=\"if(!confirm('" . trjs('123Solar will be stopped for this test, continue ?') . "')){return false;}\"";
}
echo ">" . tr('Test communication') . "</button>
</td>
</tr>
</table>
<hr>
<table border='0' cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=3><b>" . tr('Front page :') . " </b></td></tr>
<tr><td><label>" . tr('yAxis Maximum') . "</label><div class=campo> <input type='number' name='YMAXx' value='${'YMAX'.$invt_num}' min=500 style='width:60px'> W</div></td>
<td><label>" . tr('yAxis Tick interval') . "</label><div class=campo> <input type='number' name='YINTERVALx' value='${'YINTERVAL'.$invt_num}' min=200 style='width:60px'> W</div></td>
</tr>
</table>
<hr>
<table border='0' cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=2><b>" . tr('Info details :') . "</b></td></tr>
<tr><td class='largo'><input type='text' name='PANELS1x' value=\"${'PANELS1'.$invt_num}\" size=60></td><td class='largo'><input type='text' name='PANELS2x' value=\"${'PANELS2'.$invt_num}\" size=60></td></tr>
</table>
<hr>
<table border='0' cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=2><b>" . tr('Dashboard :') . " </b></td></tr>
<tr>
<td><label>" . tr('Array {1} DC Power', 1) . "</label><div class=campo> <input type='number' name='ARRAY1_POWERx' value='${'ARRAY1_POWER'.$invt_num}' min=0 style='width:60px' title='" . tr('Leave empty to disable.') . "'> Wp</div></td>
<td><label>" . tr('Array {1} DC Power', 2) . "</label><div class=campo> <input type='number' name='ARRAY2_POWERx' value='${'ARRAY2_POWER'.$invt_num}' min=0 style='width:60px' title='" . tr('Leave empty to disable.') . "'> Wp</div></td>
<td><label>" . tr('Array {1} DC Power', 3) . "</label><div class=campo> <input type='number' name='ARRAY3_POWERx' value='${'ARRAY3_POWER'.$invt_num}' min=0 style='width:60px' title='" . tr('Leave empty to disable.') . "'> Wp</div></td>
<td><label>" . tr('Array {1} DC Power', 4) . "</label><div class=campo> <input type='number' name='ARRAY4_POWERx' value='${'ARRAY4_POWER'.$invt_num}' min=0 style='width:60px' title='" . tr('Leave empty to disable.') . "'> Wp</div></td>
</tr>
</table>
<hr>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=2><b>" . tr('Expected annual production :') . " </b> (<span id='Sum'>--</span>kWh) </td></tr>
<tr><td><label>" . tr('Jan.') . "</label><div class=campo> <input type='number' id='Num1' step='any' name='EXPECTJANx' value=\"${'EXPECT1_'.$invt_num}\" style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Feb.') . "</label><div class=campo> <input type='number' id='Num2' step='any' name='EXPECTFEBx' value='${'EXPECT2_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Mar.') . "</label><div class=campo> <input type='number' id='Num3' step='any' name='EXPECTMARx' value='${'EXPECT3_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Apr.') . "</label><div class=campo> <input type='number' id='Num4' step='any' name='EXPECTAPRx' value='${'EXPECT4_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('May') . "</label><div class=campo> <input type='number' id='Num5' step='any' name='EXPECTMAYx' value='${'EXPECT5_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Jun.') . "</label><div class=campo> <input type='number' id='Num6' step='any' name='EXPECTJUNx' value='${'EXPECT6_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Jul.') . "</label><div class=campo> <input type='number' id='Num7' step='any' name='EXPECTJUIx' value='${'EXPECT7_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Aug.') . "</label><div class=campo> <input type='number' id='Num8' step='any' name='EXPECTAUGx' value='${'EXPECT8_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Sep.') . "</label><div class=campo> <input type='number' id='Num9' step='any' name='EXPECTSEPx' value='${'EXPECT9_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Oct.') . "</label><div class=campo> <input type='number' id='Num10' step='any' name='EXPECTOCTx' value='${'EXPECT10_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Nov.') . "</label><div class=campo> <input type='number' id='Num11' step='any' name='EXPECTNOVx' value='${'EXPECT11_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td>
<td><label>" . tr('Dec.') . "</label><div class=campo> <input type='number' id='Num12' step='any' name='EXPECTDECx' value='${'EXPECT12_'.$invt_num}' style='width:60px' onchange=\"recalculateSum();\"/> kWh</div></td></tr>
</table>
<hr>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=2><b>" . tr('Monthly  report :') . " </b></td></tr>
<tr><td class='largo'><label>" . tr('Email') . "</label><div class=campo> <input type='email' name='EMAILx' value=\"${'EMAIL'.$invt_num}\" title='" . tr('You need to configure a SMTP client for PHP. Leave empty to disable.') . "'> <button type='submit' name='bntsubmit' value='Test mail'>" . tr('Test mail') . "</button></div></td>
</tr>
</table>
<hr>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=4><b>" . tr('Checks & Instant notification :') . " </b></td></tr>
<tr>
<td><label>" . tr('Check each') . "</label><div class=campo> <input type='number' name='AWPOOLINGx' value='${'AWPOOLING'.$invt_num}' style='width:40px' min=1 max=10>
" . tr('minute(s)') . "
</div></td>
<td><label>" . tr('Digest messages') . "</label><div class=campo> <input type='number' name='DIGESTMAILx' value='${'DIGESTMAIL'.$invt_num}' style='width:60px' min=0 max=60 title='" . tr('The first alarm/warning will be send when detected, the following ones will be grouped. Set to 0 to send them all when detected') . "'>
" . tr('minute(s)') . "</div></td>
<td><label>" . tr('Notification filter') . "</label><div class=campo> <input type='text' name='FILTERx' value=\"${'FILTER'.$invt_num}\" title='" . tr('If you wish to filter some messages, put words seperated by a comma.') . "'></div></td>
<td>
<label>" . tr('Receive an email') . "</label><div class=campo> <select name='MAILWx' title=''>";
if ("{${'MAILW' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
</tr>
<tr><td><label>" . tr('Check inverter alarms') . "</label><div class=campo> <select name='SENDALARMSx' title='" . tr('If available') . "'>";
if ("{${'SENDALARMS' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td><label>" . tr('Check inverter messages') . "</label><div class=campo> <select name='SENDMSGSx' title='" . tr('If available') . "'>";
if ("{${'SENDMSGS' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td>
<label>" . tr('Warn connection lost') . "</label><div class=campo> <select name='NORESPMx' title='" . tr('Check if the connection have been lost for more than 60 sec.') . "'>";
if ("{${'NORESPM' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
<td>
<label>" . tr('Log all measures') . "</label><div class=campo> <select name='LOGMAWx' title='" . tr('Will log all measures even if they are between tolerances, as well as all alarms/warnings messages') . "'>";
if ("{${'LOGMAW' . $invt_num}}") {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value=''>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value=''>" . tr('No') . "</option>";
}
echo "
</select>
</div></td>
</tr>
<tr>
<td><label>" . tr('Grid tension range') . "</label><div class=campo> < <input type='number' step='any' name='VGRIDUTx' value='${'VGRIDUT'.$invt_num}' style='width:60px' min=80 max=380></div></td>
<td><label>&nbsp;</label><div class=campo> > <input type='number' step='any' name='VGRIDTx' value='${'VGRIDT'.$invt_num}' style='width:60px' min=110 max=380> V</div></td>
<td><label>" . tr('Resistance insulation threshold') . "</label><div class=campo> < <input type='number' step='any' name='RISOTx' value='${'RISOT'.$invt_num}' style='width:60px' min=1 max=20 title='" . tr('If available') . "'> MOhm</div></td>
<td><label>" . tr('Current leak threshold') . "</label><div class=campo> > <input type='number' step='any' name='ILEAKTx' value='${'ILEAKT'.$invt_num}' style='width:60px' min=0.1 max=500 title='" . tr('If available') . "'> mA</div></td>
</tr>
<tr>
<td colspan=2><b>Pushover</b> <a href='https://pushover.net/' target='_blank'><img src='../images/link.png' width='16' height='16' border='0'></a></td>
<td><label>" . tr('API key') . "</label><div class=campo> <input type='text' size=42 name='POAKEYx' value='${'POAKEY'.$invt_num}' title='" . tr('Leave empty to disable.') . "'></div></td>
<td><label>" . tr('User key') . "</label><div class=campo> <input type='text' size=42 name='POUKEYx' value='${'POUKEY'.$invt_num}' title='" . tr('Leave empty to disable.') . "'></div></td> <td><button type='submit' name='bntsubmit' value='Test Pushover'>" . tr('Test Pushover') . "</button></td>
</tr><tr>
<td colspan=2><b>Telegram</b> <a href='https://telegram.me/botfather' target='_blank'><img src='../images/link.png' width='16' height='16' border='0'></a></td>
<td><label>" . tr('Bot token') . "</label><div class=campo> <input type='text' size=42 name='TLGRTOKx' value='${'TLGRTOK'.$invt_num}' title='" . tr('Leave empty to disable.') . "'></div></td>
<td><label>" . tr('Chat ID') . "</label><div class=campo> <input type='number' size=42 name='TLGRCIDx' value='${'TLGRCID'.$invt_num}' title='" . tr('Leave empty to disable.') . "'></div></td>
<td><button type='submit' name='bntsubmit' value='Test Telegram'>" . tr('Test Telegram') . "</button></td>
</tr>
</table>
</fieldset>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='admin.php'\" value='" . tr('Back') . "'>&nbsp;<input type='submit' value='" . tr('Save inverter cfg.') . "'></div>
<input type='hidden' name='invt_numx' value='$invt_num'>
</form>
";
echo '<script>recalculateSum();</script>';
adminbottom();
?>
