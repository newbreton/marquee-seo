<?php
/**
 * Render template for the breadcrumbs block.
 *
 * @package FlagshipSEO
 */

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Breadcrumbs HTML is generated internally.
echo \FlagshipSEO\Blocks\Breadcrumbs::html();
