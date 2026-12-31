<?php
/**
 * /srv/http/123solar/admin/layout.php
 *
 * Start and end of the administration pages, with the look of the modern
 * interface: ui/css/style.css has the colors and the menu, css/admin.css the rest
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
	$main = array(
		'admin' => tr('Status'),
		'admin_main' => tr('General'),
		'admin_invt' => tr('Inverter(s)')
	);
	$more = array(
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
<meta name='theme-color' content='#17342b'>
<title>" . tr('123Solar Administration') . "</title>
<link rel='icon' href='../images/favicon.ico'>
<link rel='stylesheet' href='../ui/css/style.css?v=" . filemtime(__DIR__ . '/../ui/css/style.css') . "'>
<link rel='stylesheet' href='css/admin.css?v=" . filemtime(__DIR__ . '/css/admin.css') . "'>
</head>
<body>
<nav class='menu'><div class='marca'><strong>$TITLE</strong><span>" . tr('Administration') . "</span></div>\n";
	if ($menu) {
		foreach ($main as $name => $text) {
			echo $link($name, $text);
		}
		echo "<details class='altro' id='altro' open><summary>" . tr('More') . "</summary><div>\n";
		foreach ($more as $name => $text) {
			echo $link($name, $text);
		}
		echo "<span class='stacco'></span>\n<a href='../'>" . tr('Show the plant') . "</a>\n</div></details>\n";
	}
	echo "</nav>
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
(function () { // On small screens the menu is at the bottom, and the last entries are in a list to open
	var altro = document.getElementById('altro'), stretto = matchMedia('(max-width: 860px)');
	if (!altro) { return; }
	function adatta() { altro.open = !stretto.matches; }
	adatta();
	stretto.addEventListener('change', adatta);
	document.addEventListener('click', function (e) { if (stretto.matches && !altro.contains(e.target)) { altro.open = false; } });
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
