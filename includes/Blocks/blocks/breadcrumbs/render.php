<?php
/**
 * Render template for the breadcrumbs block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Breadcrumbs HTML is generated internally.
echo \FlagshipSEO\Blocks\Breadcrumbs::html();
