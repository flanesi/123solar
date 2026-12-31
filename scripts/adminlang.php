<?php
/**
 * /srv/http/123solar/scripts/adminlang.php
 *
 * Language of the administration. The pages have the English text, the
 * translations are in languages/admin/ : 'English text' => 'translation'.
 * What is not translated stays in English.
 *
 * @package default
 */


/**
 * Translate a text, for HTML or an HTML attribute. {1}, {2}... are the other
 * parameters : they are put as they are, and may have HTML
 *
 * @param string $text
 * @param mixed  ...$args
 * @return string
 */
function tr($text, ...$args) {
	global $LANG;
	static $texts = array();
	if (!isset($texts[$LANG])) {
		$file         = dirname(__DIR__) . '/languages/admin/' . basename($LANG) . '.php';
		$texts[$LANG] = is_file($file) ? include $file : array();
	}
	$text = htmlspecialchars(isset($texts[$LANG][$text]) ? $texts[$LANG][$text] : $text, ENT_QUOTES, 'UTF-8');
	foreach ($args as $i => $arg) {
		$text = str_replace('{' . ($i + 1) . '}', $arg, $text);
	}
	return $text;
}


/**
 * The same, inside a javascript string : quotes can't end it
 *
 * @param string $text
 * @param mixed  ...$args
 * @return string
 */
function trjs($text, ...$args) {
	return str_replace(array('&#039;', '&quot;', '\\'), array('’', '”', ''), tr($text, ...$args));
}


?>
