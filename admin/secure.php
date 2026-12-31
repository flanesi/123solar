<?php
/**
 * /srv/http/123solar/admin/secure.php
 *
 * @package default
 */


define('checkaccess', TRUE);
include '../config/config_main.php';
include '../scripts/adminlang.php';
include 'layout.php';

if (!isset($_SERVER["PHP_AUTH_USER"])) {
	$ip = is_private($_SERVER['REMOTE_ADDR']);
	if (!$ip) {
		header("Location: ../");
		exit;
	}
}
?>
