<?php
/**
 * Auto-link defaults, limits and skipped HTML elements.
 *
 * @package FlagshipSEO
 */

return array(
	'defaults'      => array(
		'page-limit'   => 5,
		'phrase-limit' => 1,
	),
	'limits'        => array(
		'page-limit'   => array( 1, 50 ),
		'phrase-limit' => array( 1, 20 ),
	),
	'phrase_length' => 120,
	'skip'          => array( 'A', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'CODE', 'PRE', 'SCRIPT', 'STYLE', 'NOSCRIPT', 'TEXTAREA', 'BUTTON' ),
	'void'          => array( 'AREA', 'BASE', 'BR', 'COL', 'EMBED', 'HR', 'IMG', 'INPUT', 'LINK', 'META', 'PARAM', 'SOURCE', 'TRACK', 'WBR' ),
);
