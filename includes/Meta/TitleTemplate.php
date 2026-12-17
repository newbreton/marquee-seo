<?php
/**
 * Text-only title template substitution.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Meta;

/** Substitutes placeholders and tidies separators around absent values. */
final class TitleTemplate {

	/**
	 * Expand a title template without recursively interpreting variable values.
	 *
	 * @param string   $template Saved template.
	 * @param callable $resolve  Resolves a variable name to plain text.
	 * @return string Rendered title text.
	 */
	public static function render( string $template, callable $resolve ): string {
		$missing = false;
		$title   = preg_replace_callback(
			'/%([a-z][a-z0-9_:.{}-]*)%/i',
			static function ( array $matches ) use ( $resolve, &$missing ): string {
				$value   = $resolve( $matches[1] );
				$missing = $missing || '' === $value;
				return $value;
			},
			$template
		);
		$title   = trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $title ?? '' ) ?? '' );
		if ( ! $missing ) {
			return $title;
		}

		$title = preg_replace( '/\( *\)|\[ *\]|\{ *\}/u', '', $title ) ?? '';
		$title = trim( preg_replace( '/ +/', ' ', $title ) ?? '' );
		$title = preg_replace( '/(^| )([|:·•–—»«-]+)(?: +[|:·•–—»«-]+)+(?= |$)/u', '$1$2', $title ) ?? '';
		return trim( preg_replace( '/^[|:·•–—»«-]+|[|:·•–—»«-]+$/u', '', $title ) ?? '' );
	}
}
