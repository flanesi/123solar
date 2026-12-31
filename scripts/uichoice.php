<?php
/**
 * /srv/http/123solar/scripts/uichoice.php
 *
 * Called first by index.php: opens the modern interface (ui/) or stays on the
 * classic one. The admin sets the default; ?ui=classic or ?ui=modern changes it
 * for this browser.
 *
 * @package default
 */


if (!isset($_SERVER['REMOTE_ADDR'])) {
	die('Direct access not permitted');
}
$uichoice = null;
if (isset($_GET['ui']) && in_array($_GET['ui'], array('classic', 'modern'), true)) {
	$uichoice = $_GET['ui'];
	setcookie('123solar_ui', $uichoice, array('expires' => time() + 31536000, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/', 'samesite' => 'Lax'));
} elseif (empty($_GET)) { // the links of the classic pages have parameters
	$uichoice = (function () {
		define('checkaccess', TRUE);
		include 'config/memory.php';
		if (!file_exists($MEMORY)) { // not configured yet: index.php opens the admin
			return 'classic';
		}
		if (isset($_COOKIE['123solar_ui'])) {
			return $_COOKIE['123solar_ui'] == 'classic' ? 'classic' : 'modern';
		}
		$UIDEFAULT = 'modern';
		if (is_file('config/config_ui.php')) {
			include 'config/config_ui.php';
		}
		return $UIDEFAULT;
	})();
}
if ($uichoice == 'modern') {
	header('Location: ui/');
	exit;
}
?>
