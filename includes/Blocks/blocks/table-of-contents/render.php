<?php
/**
 * Render template for the table-of-contents block.
 *
 * @package FlagshipSEO
 */

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Marker is generated internally.
echo \FlagshipSEO\Blocks\Toc::placeholder( (string) ( $attributes['heading'] ?? '' ) );
