<?php
/**
 * /srv/http/123solar/admin/layout.php
 *
 * Start and end of the administration pages, with the look of the modern
 * interface: ui/css/style.css has the colors and the bar at the top, css/admin.css the rest
 *
 * @package default
 */


/**
 * Everything up to the content
 *
 * @param string  $page  the entry of the menu this page belongs to
 * @param string  $title
 * @param boolean $menu  false before the login is defined
 */
function admintop($page, $title, $menu = true) {
	global $TITLE;
	$pages = array(
		'admin' => tr('Status'),
		'admin_main' => tr('General'),
		'admin_invt' => tr('Inverter(s)'),
		'admin_ui' => tr('Web interface'),
		'admin_pvo' => 'PVoutput',
		'help' => tr('Help and debugger'),
		'update' => tr('Updates')
	);
	$link = function ($name, $text) use ($page) {
		return "<a href='$name.php'" . ($name == $page ? " class='attiva' aria-current='page'" : '') . ">$text</a>\n";
	};
	header('Content-type: text/html; charset=utf-8');
	echo "<!DOCTYPE html>
<html>
<head>
<meta charset='utf-8'>
<meta name='viewport' content='width=device-width, initial-scale=1, viewport-fit=cover'>
<meta name='robots' content='noindex, nofollow'>
<meta name='theme-color' content='#f6f7f4'>
<title>" . tr('123Solar Administration') . "</title>
<link rel='icon' href='../images/favicon.ico'>
<link rel='stylesheet' href='../ui/css/style.css?v=" . filemtime(__DIR__ . '/../ui/css/style.css') . "'>
<link rel='stylesheet' href='css/admin.css?v=" . filemtime(__DIR__ . '/css/admin.css') . "'>
</head>
<body>
<header class='cima'><div class='cima-dentro'><div class='marca'><strong>$TITLE</strong><span>" . tr('Administration') . "</span></div><a class='torna' href='../'>" . tr('Show the plant') . "</a></div>\n";
	if ($menu) {
		echo "<nav class='sezioni-admin' aria-label='" . tr('Administration') . "'><div>\n";
		foreach ($pages as $name => $text) {
			echo $link($name, $text);
		}
		echo "</div></nav>\n";
	}
	echo "</header>
<main class='admin'>
<h1>$title</h1>
";
}


/**
 * What follows the content
 */
function adminbottom() {
	echo "
</main>
<script>
(function () { // On small screens the entries scroll sideways: the current one stays in sight
	var a = document.querySelector('.sezioni-admin .attiva');
	if (a) { a.parentNode.parentNode.scrollLeft = a.offsetLeft - 40; }
})();
</script>
</body>
</html>
";
}


/**
 *
 * If the address is of the local network
 *
 * @param string  $ip
 * @return boolean
 */
function is_private($ip) {
	$pri_addrs = array (
		'10.0.0.0|10.255.255.255', // single class A network
		'172.16.0.0|172.31.255.255', // 16 contiguous class B network
		'192.168.0.0|192.168.255.255', // 256 contiguous class C network
		'169.254.0.0|169.254.255.255', // Link-local address also refered to as Automatic Private IP Addressing
		'127.0.0.0|127.255.255.255' // localhost
	);
	$long_ip = ip2long($ip);
	if ($long_ip != -1) {
		foreach ($pri_addrs as $pri_addr) {
			list ($start, $end) = explode('|', $pri_addr);
			if ($long_ip >= ip2long($start) && $long_ip <= ip2long($end)) {
				return true;
			}
		}
	}
	return false;
}


?>
