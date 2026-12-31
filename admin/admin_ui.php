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
			$errors[] = tr('An address must start with http://, https:// or / : {1}', h($$name));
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
				$errors[] = tr('Inverter #{1}, line not correct: {2}', $i, h($line));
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
			$errors[] = tr("Can't open {1} file. Configuration not saved !", 'config/config_ui.php');
		} else {
			$saved = true;
			if (function_exists('opcache_invalidate')) {
				opcache_invalidate(realpath('../config/config_ui.php'), true);
			}
		}
	}
}
admintop('admin_ui', tr('Web interface configuration'));
?>
<br>
<?php
foreach ($errors as $error) {
	echo "<div align=center><font color='#8B0000'><b>" . $error . "</b></font></div>";
}
if ($errors) {
	echo "<div align=center><b>" . tr('Configuration not saved !') . "</b></div><br>";
}
if ($saved) {
	echo "<div align=center><font color='#228B22'><b>" . tr('Web interface configuration saved') . "</b></font></div><br>";
}
echo "
<div align=center><form action='admin_ui.php' method='post'>
<fieldset style='width:80%;'>
<table border=0 cellspacing=5 cellpadding=0 width='100%' align='center'>
<tr><td class='intero'><label>" . tr('Interface to open first') . "</label><div class=campo> <select name='UIDEFAULTx' title='" . tr('What opens at the address of 123Solar. A click in the menu switches to the other interface, and that browser remembers it.') . "'>
<option value='modern'" . ($UIDEFAULT == 'modern' ? ' SELECTED' : '') . ">" . tr('Modern') . "</option>
<option value='classic'" . ($UIDEFAULT == 'classic' ? ' SELECTED' : '') . ">" . tr('Classic') . "</option>
</select> <font size='-1'>" . tr('Every browser remembers its last choice') . "</font></div></td></tr>
<tr><td class='largo'><label>" . tr('Link to meterN') . "</label><div class=campo> <input type='text' name='UIMETERNx' title='" . tr('Adds meterN to the menu of the modern interface. Write the address of your meterN, for example /metern/. It is only a link: no data are exchanged.') . "' value='" . h($UIMETERN) . "' size=40 placeholder='" . tr('e.g. {1}', '/metern/') . "'> <font size='-1'>" . tr('Empty: no link in the menu') . "</font></div></td></tr>
<tr><td class='largo'><label>" . tr('Link to the server home') . "</label><div class=campo> <input type='text' name='UIHOMEx' title='" . tr('Adds to the menu a link to the first page of your web server, for example /') . "' value='" . h($UIHOME) . "' size=40 placeholder='" . tr('e.g. {1}', '/') . "'> <font size='-1'>" . tr('Empty: no link in the menu') . "</font></div></td></tr>";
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
<tr><td colspan=2><b>" . tr('Inverter #{1}', $i) . " " . ${'INVNAME' . $i} . "</b></td></tr>
<tr><td class='largo'><label>" . tr('Power of the panels over time') . "</label><div class=campo> <textarea name='UIHISTORY$i' title='" . tr('The kWh/kWp of each period use the power of that time. First line: when the plant started. Last line: the power of today. The energy of each string is counted from the last date.') . "' rows=4 cols=30 placeholder='" . tr('e.g. {1}', '') . "&#10;2015-01-01 3000&#10;2020-06-15 4500'>" . h($lines) . "</textarea> <font size='-1'>" . tr('Only if the plant has been extended. One line for each date:') . "<br>" . tr('year-month-day power in Wp') . "</font></div></td></tr>
<tr><td class='largo'><label>" . tr('Power used for the expected production') . "</label><div class=campo> <input type='number' name='UIEXPKWP$i' title='" . tr('The kWh you expect in each month are in the Inverter page, and you worked them out for a plant of a certain power: write that power here. Example: 2500 kWh a year expected with 3000 Wp, then the plant is extended to 6000 Wp. Write 3000, and the Comparison page will expect 5000 kWh a year from the extension on. Empty: the expected kWh are already those for the power of today.') . "' value='$exp' min=0 style='width:80px'> Wp <font size='-1'>" . tr('Empty: the current power') . "</font></div></td></tr>";
}
echo "
</table>
</fieldset>
<div align=center><br><INPUT TYPE='button' onClick=\"location.href='admin.php'\" value='" . tr('Back') . "'>&nbsp;<input type='submit' value='" . tr('Save interface cfg.') . "'></div>
</form></div>";
adminbottom();
?>
