<?php
/**
 * Render template for the page-list block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Page list HTML is generated internally.
echo \FlagshipSEO\Blocks\PageList::html();
