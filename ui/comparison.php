<?php
/**
 * /srv/http/123solar/ui/comparison.php
 *
 * This page is now part of production.php: old links and bookmarks keep working.
 * The browser keeps the period after #.
 *
 * @package default
 */

$q = array();
if (isset($_GET['inv']) && ctype_digit($_GET['inv'])) {
	$q['inv'] = $_GET['inv'];
}
$q['view'] = 'compare';
header('Location: production.php' . ($q ? '?' . http_build_query($q) : ''));
?>
