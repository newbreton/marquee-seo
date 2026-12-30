<?php
/**
 * Render template for the hide-from-previews block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="mrqseo-hide-from-previews" data-nosnippet>
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inner block HTML.
	echo $content;
	?>
</div>
