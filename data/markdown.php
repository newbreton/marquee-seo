<?php
/**
 * HTML token handling for public Markdown copies.
 *
 * @package FlagshipSEO
 */

return array(
	'atomic' => array( 'SCRIPT', 'STYLE', 'TEXTAREA', 'TITLE', 'IFRAME', 'NOEMBED', 'NOFRAMES', 'XMP', 'EMBED' ),
	'skip'   => array( 'NOSCRIPT', 'TEMPLATE', 'NAV', 'FOOTER', 'HEADER', 'ASIDE', 'FORM', 'BUTTON', 'SELECT', 'SVG', 'OBJECT', 'CANVAS', 'VIDEO', 'AUDIO', 'MAP' ),
	'void'   => array( 'AREA', 'BASE', 'BR', 'COL', 'HR', 'IMG', 'INPUT', 'LINK', 'META', 'PARAM', 'SOURCE', 'TRACK', 'WBR' ),
	'roles'  => array( 'banner', 'navigation', 'contentinfo', 'complementary', 'search' ),
);
