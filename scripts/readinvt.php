<?php
/**
 * /srv/http/123solar/scripts/readinvt.php
 *
 * Read the inverter, then add the counter offset of its configuration.
 *
 * @package default
 */


if (!defined('checkaccess')) {
	die('Direct access not permitted');
}
if (!empty(${'KWHTOFFSET' . $invt_num}) && isset($KWHTREAD[$invt_num])) {
	// Some protocols keep the previous $KWHT: give them back their own value
	$KWHT = $KWHTREAD[$invt_num];
}

include 'protocols/' . ${'PROTOCOL' . $invt_num} . '.php'; // Main request com. app.

if (!empty(${'KWHTOFFSET' . $invt_num}) && isset($KWHT) && is_numeric($KWHT)) {
	$KWHTREAD[$invt_num] = $KWHT;
	$KWHT                = (float) $KWHT + ${'KWHTOFFSET' . $invt_num};
}
?>
