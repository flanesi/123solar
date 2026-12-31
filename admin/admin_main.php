<?php
/**
 * /srv/http/123solar/admin/admin_main.php
 *
 * @package default
 */


include 'secure.php';
admintop('admin_main', tr('Main configuration'));
echo "
<div align=center><br><form action='admin_main2.php' method='post'>
<fieldset style='width:80%;'>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td><label>" . tr('Number of inverter(s)') . "</label> <input type='number' name='NUMINV2' value='$NUMINV' min='1' max='64' style='width:40px'></td>
<td><label>" . tr('Linux distro') . "</label> <select name='DISTRO2'>
";

$dir    = '../scripts/distros/';
$output = glob("$dir*.php");
sort($output);
$cnt = count($output);

for ($i = 0; $i < $cnt; $i++) {
	$output[$i] = str_replace("$dir", '', "$output[$i]");
	$option     = substr($output[$i], 0, -4);
	if ($DISTRO == $option) {
		echo "<option SELECTED>";
	} else {
		echo "<option>";
	}
	echo "$option</option>";
}
echo "
</select>
</td>
<td><label>" . tr('Debug') . "</label> <select name='DEBUG2' title='" . tr('Dont leave this option permanently.') . "'>";
if ($DEBUG) {
	echo "<option SELECTED value='true'>" . tr('Yes') . "</option><option value='false'>" . tr('No') . "</option>";
} else {
	echo "<option value='true'>" . tr('Yes') . "</option><option SELECTED value='false'>" . tr('No') . "</option>";
}
echo "
</select>
</td>
</tr>
</table>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td colspan=2><b>" . tr('Localization :') . " </b></td></tr>
<tr><td><label>" . tr('Longitude') . "</label> <input type='number' id='longval' step='any' name='LONGITUDE2' value='$LONGITUDE' maxlength=6 style='width:70px'></td><td><label>" . tr('Latitude') . "</label> <input type='number' id='latval' step='any' name='LATITUDE2' value='$LATITUDE' maxlength=6 style='width:70px'> <a href=\"https://epsg.io/map#x=$LONGITUDE&y=$LATITUDE&z=12&layer=streets\" target='_blank'><img src='../images/link.png' width='16' height='16' border='0'></a></td>
<td><label>" . tr('Date format') . "</label> <input type='text' name='DATEFORMAT2' value='$DATEFORMAT' size=4 title='" . tr('For events log and messages. It must be a in valid php format') . "'>
</td></tr>
<tr><td><label>" . tr('TimeZone') . "</label> <select name='DTZ2'>";
$timezone_identifiers = DateTimeZone::listIdentifiers();
$cnt                  = count($timezone_identifiers);
for ($i = 0; $i < $cnt; $i++) {
	if ($DTZ == $timezone_identifiers[$i]) {
		echo "<option SELECTED>";
	} else {
		echo "<option>";
	}
	echo "$timezone_identifiers[$i]</option>";
}
echo "</select>
</td><td><label>" . tr('Decimal mark') . "</label> <select name='DPOINT2'>";
if ($DPOINT == ',') {
	echo "<option value='.'>" . tr('dot') . "</option>";
	echo "<option value=',' SELECTED>" . tr('comma') . "</option>";
} else {
	echo "<option value='.' SELECTED>" . tr('dot') . "</option>";
	echo "<option value=','>" . tr('comma') . "</option>";
}
echo "</select>
</td><td><label>" . tr('Thousands separator') . "</label> <select name='THSEP2'>";
$THlist = array(
	"",
	".",
	",",
	" "
);
$cnt    = count($THlist);
for ($i = 0; $i < $cnt; $i++) {
	if ($THSEP == $THlist[$i]) {
		echo "<option SELECTED ";
	} else {
		echo "<option ";
	}
	if ($THlist[$i] == "") {
		echo "value=''>" . tr('null') . "</option>";
	} elseif ($THlist[$i] == " ") {
		echo "value=' '>" . tr('space') . "</option>";
	} else {
		echo "value='$THlist[$i]'>$THlist[$i]</option>";
	}
}

echo "</select>
</td></tr>
<tr><td colspan=2><b>" . tr('Web pages :') . " </b></td></tr>
<tr><td><label>" . tr('Title') . "</label> <input type='text' name='TITLE2' value=\"$TITLE\" size=50></td>
<td><label>" . tr('Subtitle') . "</label> <input type='text' name='SUBTITLE2' value=\"$SUBTITLE\" size=50></td>
</tr>
<tr><td><label>" . tr('Style') . "</label> <select name='STYLEx'>
";
$output = scandir('../styles/');
sort($output);
$cnt=count($output);
$j=0;
for ($i=0;$i<$cnt;$i++) {
	if (is_dir('../styles/'.$output[$i]) && $output[$i]!='.' && $output[$i]!='..') {
		$style[$j]=$output[$i];
		$j++;
	}
}
sort($style);
$cnt=count($style);
for ($i = 0; $i < $cnt; $i++) {
	if ($STYLE==$style[$i]) {
		echo "<option selected>";
	} else {
		echo "<option>";
	}
	echo "$style[$i]</option>";
}
echo "
</select>
</td>
<td><label>" . tr('Language') . "</label> <select name='LANGx'>
";
$dir    = '../languages/';
$output = glob("$dir*.php");
sort($output);
$cnt = count($output);
for ($i = 0; $i < $cnt; $i++) {
	$output[$i] = str_replace("$dir", '', "$output[$i]");
	$option     = substr($output[$i], 0, -4);
	if ($LANG == $option) {
		echo "<option SELECTED>";
	} else {
		echo "<option>";
	}
	echo "$option</option>";
}
echo "
</select>
</td></tr>
<tr><td colspan=2><b>" . tr('Daily cleanup :') . " </b></td></tr>
<tr><td><label>" . tr('Keep') . "</label> <input type='number' name='KEEPDDAYS2' value='$KEEPDDAYS' maxlength='4' min='0' style='width:60px' title='" . tr('0 is unlimited') . "'> " . tr('fully detailed days') . "</td>
<td><label>" . tr('Maintain logs size to') . "</label> <input type='number' name='AMOUNTLOG2' value='$AMOUNTLOG' maxlength='4' min='1000' max='50000' style='width:60px'> " . tr('lines') . "</td></tr>
</table>
</fieldset>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='admin.php'\" value='" . tr('Back') . "'>&nbsp;<input type='submit' value='" . tr('Save main cfg.') . "'></div>
</form>";
adminbottom();
?>
