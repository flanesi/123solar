<?php
/**
 * /srv/http/123solar/admin/admin_ui.php
 *
 * Settings of the modern interface (ui/), saved in config/config_ui.php
 *
 * @package default
 */


include 'secure.php';
for ($i = 1; $i <= $NUMINV; $i++) {
	include "../config/config_invt$i.php";
}
$UIDEFAULT = 'modern';
$UIMETERN  = '';
$UIHOME    = '';
if (is_file('../config/config_ui.php')) {
	include '../config/config_ui.php';
}


/**
 * Escape for the page
 *
 * @param unknown $text
 * @return unknown
 */
function h($text) {
	return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}


$errors = array();
$saved  = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$UIDEFAULT = isset($_POST['UIDEFAULTx']) && $_POST['UIDEFAULTx'] == 'classic' ? 'classic' : 'modern';
	foreach (array('UIMETERN', 'UIHOME') as $name) {
		$$name = isset($_POST[$name . 'x']) && is_string($_POST[$name . 'x']) ? trim($_POST[$name . 'x']) : '';
		if ($$name != '' && !preg_match('#^(https?://|/)#i', $$name)) {
			$errors[] = 'An address must start with http://, https:// or / : ' . $$name;
		}
	}
	$stringData = "<?php\nif(!defined('checkaccess')){die('Direct access not permitted');}\n// ### WEB INTERFACE\n";
	$stringData .= '$UIDEFAULT=' . var_export($UIDEFAULT, true) . ";\n";
	$stringData .= '$UIMETERN=' . var_export($UIMETERN, true) . ";\n";
	$stringData .= '$UIHOME=' . var_export($UIHOME, true) . ";\n";
	for ($i = 1; $i <= $NUMINV; $i++) {
		$text    = isset($_POST["UIHISTORY$i"]) && is_string($_POST["UIHISTORY$i"]) ? $_POST["UIHISTORY$i"] : '';
		$history = array();
		foreach (preg_split('/\R/', $text) as $line) {
			$line = trim($line);
			if ($line === '') {
				continue;
			}
			if (preg_match('/^(\d{4})-(\d\d)-(\d\d)\s+(\d+)$/', $line, $m) && checkdate($m[2], $m[3], $m[1]) && $m[4] > 0) {
				$history["$m[1]-$m[2]-$m[3]"] = (int) $m[4];
			} else {
				$errors[] = "Inverter #$i, line not correct: $line";
			}
		}
		ksort($history);
		${'UIHISTORY' . $i} = $history;
		${'UIEXPKWP' . $i}  = isset($_POST["UIEXPKWP$i"]) && is_numeric($_POST["UIEXPKWP$i"]) ? max(0, (int) $_POST["UIEXPKWP$i"]) : 0;
		$stringData .= '$UIHISTORY' . $i . '=' . var_export($history, true) . ";\n";
		$stringData .= '$UIEXPKWP' . $i . '=' . ${'UIEXPKWP' . $i} . ";\n";
	}
	$stringData .= "?>\n";
	if (!$errors) {
		if (file_put_contents('../config/config_ui.php', $stringData) === false) {
			$errors[] = "Can't write config/config_ui.php";
		} else {
			$saved = true;
			if (function_exists('opcache_invalidate')) {
				opcache_invalidate(realpath('../config/config_ui.php'), true);
			}
		}
	}
}
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>123Solar Administration</title>
<META NAME="ROBOTS" CONTENT="NOINDEX, NOFOLLOW">
<link rel="stylesheet" href="../styles/default/css/style.css" type="text/css">
</head>
<body>
<table width="95%" height="80%" border="0" cellspacing="0" cellpadding="0" align="center">
  <tr bgcolor="#FFFFFF" height="80">
  <td class="cadretopleft" width="128"><img src="../styles/default/images/sun12880.png" width="128" height="80" alt="123Solar"></td>
  <td class="cadretop" align="center"><b>123Solar Administration</b></td>
  <td class="cadretopright" width="128" align="right"></td>
  </tr>
  <tr bgcolor="#CCCC66">
<td align=right COLSPAN="3" class="cadre" height="10">
&nbsp;
</td></tr>
<tr valign="top">
    <td COLSPAN="3" class="cadrebot" bgcolor="#d3dae2">
<!-- #BeginEditable "mainbox" -->
<br>
<?php
foreach ($errors as $error) {
	echo "<div align=center><font color='#8B0000'><b>" . h($error) . "</b></font></div>";
}
if ($errors) {
	echo "<div align=center><b>Configuration not saved !</b></div><br>";
}
if ($saved) {
	echo "<div align=center><font color='#228B22'><b>Web interface configuration saved</b></font></div><br>";
}
echo "
<div align=center><form action='admin_ui.php' method='post'>
<fieldset style='width:80%;'>
<legend><b>Web interface configuration</b></legend>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td width='35%'>Interface to open first</td><td><select name='UIDEFAULTx'>
<option value='modern'" . ($UIDEFAULT == 'modern' ? ' SELECTED' : '') . ">Modern</option>
<option value='classic'" . ($UIDEFAULT == 'classic' ? ' SELECTED' : '') . ">Classic</option>
</select> <font size='-1'>Every browser remembers its last choice</font></td></tr>
<tr><td>Link to meterN</td><td><input type='text' name='UIMETERNx' value='" . h($UIMETERN) . "' size=40 placeholder='/metern/'> <font size='-1'>Empty: no link in the menu</font></td></tr>
<tr><td>Link to the server home</td><td><input type='text' name='UIHOMEx' value='" . h($UIHOME) . "' size=40 placeholder='/'> <font size='-1'>Empty: no link in the menu</font></td></tr>";
for ($i = 1; $i <= $NUMINV; $i++) {
	$lines = '';
	if (!empty(${'UIHISTORY' . $i})) {
		foreach (${'UIHISTORY' . $i} as $date => $power) {
			$lines .= "$date $power\n";
		}
	}
	if ($errors && isset($_POST["UIHISTORY$i"]) && is_string($_POST["UIHISTORY$i"])) {
		$lines = $_POST["UIHISTORY$i"];
	}
	$exp = empty(${'UIEXPKWP' . $i}) ? '' : ${'UIEXPKWP' . $i};
	echo "
<tr><td colspan=2><br><b>Inverter #$i " . ${'INVNAME' . $i} . "</b></td></tr>
<tr valign=top><td>Power of the panels over time<br><font size='-1'>Only if the plant has been extended. One line for each date:<br>year-month-day power in Wp</font></td>
<td><textarea name='UIHISTORY$i' rows=4 cols=30 placeholder='2014-08-01 3000&#10;2026-07-26 5900'>" . h($lines) . "</textarea></td></tr>
<tr><td>The expected production is for</td><td><input type='number' name='UIEXPKWP$i' value='$exp' min=0 style='width:80px'> Wp <font size='-1'>Empty: the current power</font></td></tr>";
}
echo "
</table>
</fieldset>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='admin.php'\" value='Back'>&nbsp;<input type='submit' value='Save interface cfg.'></div>
</form></div>";
?>
<br>
<br>
          <!-- #EndEditable -->
          </td>
          </tr>
</table>
</body>
</html>
