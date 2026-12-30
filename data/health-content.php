<?php
/**
 * Plain summaries for checks that can produce warnings.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

$mrqseo_labels = array();
foreach ( require __DIR__ . '/copy/analysis.php' as $mrqseo_id => $mrqseo_check ) {
	if ( isset( $mrqseo_check['summary'] ) ) {
		$mrqseo_labels[ substr( $mrqseo_id, strlen( 'analysis.' ) ) ] = $mrqseo_check['summary'];
	}
}
return $mrqseo_labels;
