<?php
/**
 * /srv/http/123solar/admin/help.php
 *
 * @package default
 */


include 'secure.php';
include '../config/config_main.php';
include '../scripts/distros/' . $DISTRO . '.php';
include '../scripts/version.php';
include '../config/memory.php';
include '../config/config_invt1.php';
date_default_timezone_set($DTZ);
$nowUTC = strtotime(date("Ymd H:i:s"));
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title><?php echo tr('123Solar Debug'); ?></title>
<META NAME="ROBOTS" CONTENT="NOINDEX, NOFOLLOW">
<link rel="stylesheet" href="../styles/default/css/style.css" type="text/css">
</head>
<body>
<table width="95%" height="80%" border="0" cellspacing="0" cellpadding="0" align="center">
  <tr bgcolor="#FFFFFF" height="64">
  <td class="cadretopleft" width="128"><img src="../styles/default/images/sun12880.png" width="128" height="80" alt="123Solar"></td>
  <td class="cadretop" align="center"><b><?php echo tr('123Solar Debug'); ?></b></td>
  <td class="cadretopright" width="128" align="right"></td>
  </tr>
  <tr bgcolor="#CCCC66">
<td COLSPAN="3" class="cadre" height="10">
&nbsp;
</td></tr>
<tr valign="top">
    <td COLSPAN="3" class="cadrebot" bgcolor="#d3dae2">
<!-- #BeginEditable "mainbox" -->
<?php
$cpu = 0;
$mem = 0;
$PID = '--';
$tag = '--';
if (file_exists('../scripts/123solar.pid')) {
	$PID = (int) file_get_contents('../scripts/123solar.pid');
	$cpu = exec("ps -p $PID -o %cpu | tail -1 | awk '{print $1}'");
	$mem = exec("ps -p $PID -o %mem | tail -1 | awk '{print $1}'");
	$tag = date("$DATEFORMAT H:i:s", filemtime('../scripts/123solar.pid'));
}
echo "
<br>
<table border=1 width='95%' cellspacing=0 cellpadding=5 align='center'>
<tr><td>
<b>$VERSION</b> - " . tr('PID {1} since {2} - Usage : Memory {3}% CPU {4}%', $PID, $tag, $mem, $cpu) . "
</td></tr>
<tr><td><b>tmpfs :</b><br>" . tr('Make sure you only use a tmpfs, a temporary filesystem that resides in memory.') . "
<br>";
$datareturn = null;
$datareturn = exec("df -h |grep $TMPFS | grep 'tmpfs\|shm'");
if ($datareturn) {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0> " . tr('{1} is ok', $TMPFS) . " ";
} else {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0> " . tr('{1} is -NOT- OK', $TMPFS) . " ";
}
$datareturn = file_put_contents($TMPFS. '/test', 'test');
if ($datareturn) {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0> " . tr('ok to write');
	unlink($TMPFS. '/test');
} else {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0> " . tr('-NOT- OK to write');
}
echo "
</td></tr>
<tr><td valign='top'><b>" . tr('Checking PHP :') . "</b><br>
";
echo tr('PHP version:') . " <a href='phpinfo.php'>" . phpversion() . '</a><br>';
$input = '{ "jsontest" : " <br>Json extension loaded" }';
$val   = json_decode($input, true);
if ($val["jsontest"] != "") {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0> " . tr('{1} extension loaded', 'Json') . " ";
} else {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0> " . tr('{1} extension -NOT- loaded', 'Json') . " ";
}
if (!extension_loaded('calendar')) {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0> " . tr('{1} extension -NOT- loaded', 'Calendar') . " ";
} else {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0> " . tr('{1} extension loaded', 'Calendar') . " ";
}
if (!extension_loaded('curl')) {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0> " . tr('{1} extension -NOT- loaded', 'Curl') . " ";
} else {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0> " . tr('{1} extension loaded', 'Curl') . " ";
}
echo "<br><br><b>" . tr('Since PHP 7.4 there is hardening options') . "</b><br>
" . tr('Allow to use your com. devices by setting PrivateDevices=false in php-fpm.service. (e.g. {1})', "'systemctl edit --full php-fpm.service'") . "
<br> " . tr('After change you need to restart php and your webserver (e.g. {1} and {2}) and reboot.', "'systemctl restart php-fpm'", "'systemctl restart nginx'");
$ndday = date($DATEFORMAT . " H:i:s", $nowUTC);
echo "<br><br>" . tr('Your timezone is set to {1} ({2})', $DTZ, $ndday);
if (ini_get('open_basedir')) {
	echo '<br> ' . tr('open_basedir restriction set in php.ini') . ' ' . ini_get('open_basedir');
} else {
	echo '<br> ' . tr('No open_basedir restriction set in php.ini');
}
if (ini_get('sendmail_path')) {
	echo '<br>' . tr('Your sendmail_path is set to') . ' ' . ini_get('sendmail_path');
} else {
	echo '<br>' . tr('Your sendmail_path is NOT set');
}
echo "
</td></tr>
<tr><td valign='top'><b>" . tr('{1} permissions :', '/var/lock') . "</b><br>";
$datareturn = file_put_contents('/var/lock/test', 'test');
$alt = substr(sprintf('%o', fileperms('/var/lock')), -4);
if ($datareturn) {
	echo "<img src='../images/24/sign-check.png' width=24 height=24 border=0 alt='$alt'> " . tr('ok to write');
	unlink('/var/lock/test');
} else {
	echo "<img src='../images/24/sign-error.png' width=24 height=24 border=0 alt='$alt'> " . tr('-NOT- OK to write');
}
$whoami = exec('whoami');
$CURDIR = dirname(dirname(__FILE__));
echo "<br><br>" . tr('Some distros have 755 by default, some application need to write port lock in there.') . "
<br>" . tr('Change permissions to 777 (e.g. {1} and {2}) and reboot.', "'cp /usr/lib/tmpfiles.d/legacy.conf /etc/tmpfiles.d/'", "'nano /etc/tmpfiles.d/legacy.conf'") . "
</td></tr>
<tr><td valign='top'><b>" . tr('Files permissions :') . "</b> <a href='fperms.php'>" . tr('{1} files should be owned by {2} user', $CURDIR, $whoami) . "</a>
</td></tr>
<tr><td valign='top'><b>" . tr('Files checker tool :') . "</b> <a href='fsyntax.php'>fsyntax</a>
</td></tr>
<tr><td valign='top'><b>" . tr('Hardware and communication apps. rights :') . "</b><br>
<br><b>" . tr('Grant the permission to execute your com. apps.') . "</b> " . tr('Locate them with {1} and {2}.', "'whereis mycomapp'", "'chmod a+x /pathto/mycomapp.py'") . "<br>
<br><b>";
$whoami = exec('whoami');
echo tr('Allow the access to the communication ports as {1} user', $whoami) . "</b>. " . tr('{1} currently belong to those groups:', $whoami) . " ";
$datareturn = exec("groups $whoami");
echo "$datareturn
<br>" . tr('The peripherals are usually owned by the uucp or dialout group, check (e.g. {1}), add your user to the group: (e.g. {2})', "'ls -al /dev/ttyUSB0'", "'usermod -a -G uucp $whoami'") . "<br>
</td>
</tr>
<tr><td valign='top'><b>" . tr('Com. app. reliability :') . "</b> <a href='comtester.php'>" . tr('Enhanced com. tester') . "</a></td></tr>
<tr><td><b>" . tr('Checking running softwares :') . "</b><br>
<textarea style='resize: none;background-color: #DCDCDC' cols=100 rows=3>
";
$datareturn = shell_exec("$PSCMD | egrep -i '123solar|aurora|485solar-get|SMAspot|jfyspot|piko|rklogger|sdm120c' | grep -v grep");
echo "$datareturn
</textarea>";
if ($DEBUG) {
	echo "<br><a href='../data/invt1/errors/'>" . tr('Inverters communication errors') . "</a>";
}
echo "
</td></tr>
<tr><td>";
if (!$DEBUG) {
	echo "<img src='../images/24/sign-warning.png' width=24 height=24 border=0> " . tr('The debug mode have to be enable in the main configuration') . "<br>";
}
echo "<b>" . tr('123Solar errors log :') . "</b><br>
<textarea style='resize: none;background-color: #DCDCDC' cols='100' rows='10'>";
if (file_exists('../data/123solar.err')) {
	$lines = file('../data/123solar.err');
	foreach ($lines as $line_num => $line) {
		echo "$line";
	}
}
echo "</textarea>
<br><b>" . tr('PVoutput return log :') . "</b><br>
<textarea style='resize: none;background-color: #DCDCDC' cols='100' rows='7'>";
if (file_exists('../data/pvoutput_return.txt')) {
	$lines = file('../data/pvoutput_return.txt');
	foreach ($lines as $line_num => $line) {
		echo "$line";
	}
}
echo "
</textarea>
</td></tr>
<tr><td>
<b>" . tr('Memory') . " ($MEMORY):</b><br>";
if (file_exists($MEMORY)) {
	$data     = file_get_contents($MEMORY);
	$array   = json_decode($data, true);
	print_r($array);
}
echo "<br>
<b>" . tr('Live memory') . " ($LIVEMEMORY)</b><br>";
if (file_exists($LIVEMEMORY)) {
	$data     = file_get_contents($LIVEMEMORY);
	$array   = json_decode($data, true);
	print_r($array);
}
echo "
<br>
</td></tr>
</table>";
?>
<br>
<div align=center><INPUT TYPE='button' onClick="location.href='admin.php'" value='<?php echo tr('Back'); ?>'></div>
<br>
<br>
<!-- #EndEditable -->
</td>
</tr>
</table>
</body>
</html>
