<?php
/**
 * /srv/http/123solar/admin/admin_pvo.php
 *
 * @package default
 */


include 'secure.php';
include '../config/config_pvoutput.php';
admintop('admin_pvo', tr('PVoutput configuration'));
echo "
<br>
<div align=center><form action='admin_pvo2.php' method='post'>
<fieldset style='width:90%;'>
<table border='0' cellspacing='5' cellpadding='0' width='100%' align='center'>
<tr><td><label>" . tr('Number of PVoutput system(s)') . "</label><div class=campo> <input type='number' name='NUMPVO2' value='$NUMPVO' min='0' max='$NUMINV' style='width:40px'></div></td></tr>
</table>
";
if ($NUMPVO > 0) {
	echo "
<hr>
<div class='scorre'><table class='tabella'>
<tr><td>" . tr('Sys. ID') . "</td><td>" . tr('API key') . "</td><td>" . tr('Consumption') . "</td><td>" . tr('Temperature') . "</td><td>" . tr('Extended data') . "</td><td>" . tr('Inverter(s)') . "</td></tr>";

	for ($i = 1; $i <= $NUMPVO; $i++) {
		echo "
<tr><td><input type='text' size=3 name='SYSID2$i' value='${'SYSID' . $i}'></td>";
		echo "
<td><input type='text' size=42 name='APIKEY2$i' value=\"${'APIKEY' . $i}\" title='" . tr('See in the PVoutput API settings') . "'></td>
<td><select name='PVOC2$i' title='" . tr('Feed PVoutput with consumption') . "'>";
		$dir = '../config/pvoutput/consumption/';
		if (${'PVOC' . $i} == 'no') {
			echo "<option value='no' SELECTED>";
		} else {
			echo "<option value='no'>";
		}
		echo tr('no') . "</option>";

		$output = glob("$dir*.php");
		sort($output);
		$cnt = count($output);

		for ($j = 0; $j < $cnt; $j++) {
			$output[$j] = str_replace("$dir", '', "$output[$j]");
			$option     = substr_replace($output[$j], "", -4);
			if (${'PVOC' . $i} == $option) {
				echo '<option SELECTED>';
			} else {
				echo '<option>';
			}
			echo "$option</option>";
		}
		echo "
</select>
</td>
<td><select name='PVOT2$i' title='" . tr('Choose temperature') . "'>";
		$dir    = '../config/pvoutput/temperature/';
		$output = glob("$dir*.php");
		sort($output);
		$cnt = count($output);

		for ($j = 0; $j < $cnt; $j++) {
			$output[$j] = str_replace("$dir", '', "$output[$j]");
			$option     = substr_replace($output[$j], "", -4);
			if (${'PVOT' . $i} == $option) {
				echo "<option SELECTED>";
			} else {
				echo "<option>";
			}
			echo "$option</option>";
		}
		echo "
</select>
</td>
<td>";
		if (${'PVOEXT' . $i}) {
			echo "<input type='checkbox' name='PVOEXT2$i' value='true' checked>";
		} else {
			echo "<input type='checkbox' name='PVOEXT2$i' value='false'>";
		}
		echo "
</td>
<td>";

		for ($j = 1; $j <= $NUMINV; $j++) {
			if (${'PVOUTPUT' . $i . $j}) {
				echo "<input type='checkbox' name='PVOUTPUT2$i$j' value='true' checked>$j";
			} else {
				echo "<input type='checkbox' name='PVOUTPUT2$i$j' value='false'>$j";
			}
		}
		echo "
</td></tr>
";
	}
	echo "
</table></div>";
}
echo "
</fieldset>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='admin.php'\" value='" . tr('Back') . "'>&nbsp;<input type='submit' value='" . tr('Save PVoutput cfg.') . "'></div>
</form>
";
adminbottom();
?>
