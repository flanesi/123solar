<?php
/**
 * /srv/http/123solar/ui/dashboard.php
 *
 * This page is now part of index.php: old links and bookmarks keep working.
 * The browser keeps the period after #.
 *
 * @package default
 */

$q = array();
if (isset($_GET['inv']) && ctype_digit($_GET['inv'])) {
	$q['inv'] = $_GET['inv'];
}

header('Location: index.php' . ($q ? '?' . http_build_query($q) : ''));
?>
