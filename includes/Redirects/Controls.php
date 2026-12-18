<?php
/**
 * Redirect rule administration using the shared Settings API group.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Redirects;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Settings;

/** Each form submits one operation, even on sites with many rules. */
final class Controls {
	/**
	 * Render the Redirects tab.
	 *
	 * @param array $rules   Current rules.
	 * @param bool  $enabled Module state.
	 * @param bool  $missing Show the missing page workflow.
	 */
	public static function render( array $rules, bool $enabled, bool $missing = false ): void {
		echo '<h2>' . esc_html( Copy::text( $missing ? 'redirects.missing' : 'redirects.add' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( $missing ? 'redirects.missing-intro' : 'redirects.intro' ) ) . '</p>';
		if ( ! $enabled ) {
			echo '<p>' . esc_html( Copy::text( 'ui.inactive' ) ) . '</p>';
		}
		if ( $missing ) {
			echo '<p>' . esc_html( Copy::text( 'redirects.missing-help' ) ) . '</p>';
			self::form();
			echo '<a href="' . esc_url( Navigation::url( 'redirects', 'links' ) ) . '">' . esc_html( Copy::text( 'redirects.saved' ) ) . '</a>';
			return;
		}
		echo '<p>' . esc_html( Copy::text( 'redirects.site' ) . ' ' . home_url( '/' ) ) . '</p>';
		?>
		<?php self::form(); ?>
		<h2><?php echo esc_html( Copy::text( 'redirects.saved' ) ); ?></h2>
		<?php if ( ! $rules ) : ?>
			<p><?php echo esc_html( Copy::text( 'redirects.empty' ) ); ?></p>
		<?php else : ?>
			<p><?php echo esc_html( Copy::text( 'redirects.edit' ) ); ?></p>
			<?php foreach ( self::page( $rules ) as $rule ) : ?>
				<details class="card" style="max-width: 100%; overflow-wrap: anywhere">
					<summary style="cursor: pointer">
						<strong><?php echo esc_html( $rule['enabled'] ? Copy::text( 'redirects.active' ) : Copy::text( 'redirects.paused' ) ); ?></strong>
						<code><?php echo esc_html( $rule['source'] ); ?></code>
						<?php echo esc_html( self::codes()[ $rule['code'] ] ); ?>
						<code><?php echo esc_html( $rule['target'] ); ?></code>
					</summary>
					<?php self::form( $rule ); ?>
					<details>
						<summary style="cursor: pointer"><?php echo esc_html( Copy::text( 'redirects.delete' ) ); ?></summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
							<?php self::identity( $rule ); ?>
							<button class="button" name="<?php echo esc_attr( Settings::OPTION . '[redirect_change][operation]' ); ?>" value="delete"><?php echo esc_html( Copy::text( 'redirects.confirm' ) ); ?></button>
						</form>
					</details>
				</details>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * Read-only navigation. Every modification uses the separate Settings API nonce.
	 *
	 * @param array $rules Saved rules.
	 */
	private static function page( array $rules ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only search and pagination.
		$search = isset( $_GET['mrqseo_search'] ) && is_string( $_GET['mrqseo_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mrqseo_search'] ) ) : '';
		$code   = isset( $_GET['mrqseo_code'] ) ? absint( $_GET['mrqseo_code'] ) : 0;
		$page   = isset( $_GET['mrqseo_page'] ) ? absint( $_GET['mrqseo_page'] ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$code  = in_array( $code, Rules::CODES, true ) ? $code : 0;
		$rules = array_filter( $rules, static fn( $row ) => ( ! $code || $code === $row['code'] ) && ( '' === $search || false !== stripos( $row['source'] . ' ' . $row['target'], $search ) ) );
		$total = (int) ceil( count( $rules ) / 20 );
		$page  = max( 1, min( $total, $page ) );
		?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( 'flagship-seo-' . \FlagshipSEO\UX\Navigation::screen() ); ?>">
			<input type="hidden" name="tab" value="redirects">
			<?php
			Field::render(
				'redirects.filter',
				'text',
				array(
					'name'  => 'mrqseo_search',
					'value' => $search,
				)
			);
			Field::render(
				'redirects.response',
				'select',
				array(
					'name'    => 'mrqseo_code',
					'value'   => $code,
					'choices' => array( Copy::text( 'redirects.all' ) ) + self::codes(),
				)
			);
			?>
			<button class="button"><?php echo esc_html( Copy::text( 'redirects.search' ) ); ?></button>
			<?php if ( $page > 1 ) : ?>
				<button class="button" name="mrqseo_page" value="<?php echo (int) $page - 1; ?>"><?php echo esc_html( Copy::text( 'ui.previous' ) ); ?></button>
			<?php endif; ?>
			<?php if ( $total ) : ?>
				<?php
				/* translators: 1: Current page, 2: Page count. */
				printf( esc_html( Copy::text( 'redirects.pages' ) ), (int) $page, (int) $total );
				?>
			<?php else : ?>
				<?php echo esc_html( Copy::text( 'redirects.none' ) ); ?>
			<?php endif; ?>
			<?php if ( $page < $total ) : ?>
				<button class="button" name="mrqseo_page" value="<?php echo (int) $page + 1; ?>"><?php echo esc_html( Copy::text( 'ui.next' ) ); ?></button>
			<?php endif; ?>
		</form>
		<?php
		return array_slice( $rules, ( $page - 1 ) * 20, 20 );
	}

	/**
	 * Use the shared option group and avoid repeating nonce input IDs.
	 *
	 * @param array $rule Original row or empty for a new rule.
	 */
	private static function identity( array $rule ): void {
		$prefix = Settings::OPTION . '[redirect_change]';
		?>
		<input type="hidden" name="option_page" value="<?php echo esc_attr( Settings::OPTION ); ?>">
		<input type="hidden" name="action" value="update">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( Settings::OPTION . '-options' ) ); ?>">
		<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url( \FlagshipSEO\UX\Navigation::url( 'redirects', \FlagshipSEO\UX\Navigation::screen() ) ); ?>">
		<?php if ( $rule ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $prefix . '[original]' ); ?>" value="<?php echo esc_attr( $rule['source'] ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $prefix . '[revision]' ); ?>" value="<?php echo esc_attr( Rules::revision( $rule ) ); ?>">
		<?php endif; ?>
		<?php
	}

	/**
	 * Add or update a rule.
	 *
	 * @param array $rule Saved rule.
	 */
	private static function form( array $rule = array() ): void {
		$prefix  = Settings::OPTION . '[redirect_change]';
		$choices = self::codes();
		if ( ! Mode::advanced() ) {
			foreach ( array( 307, 308 ) as $code ) {
				if ( ( $rule['code'] ?? null ) !== $code ) {
					unset( $choices[ $code ] );
				}
			}
		}
		?>
		<form class="mrqseo-options" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php
			self::identity( $rule );
			foreach ( array(
				'source'  => 'text',
				'target'  => 'text',
				'code'    => 'select',
				'enabled' => 'checkbox',
			) as $field => $type ) {
				Field::render(
					'redirects.' . $field,
					$type,
					array(
						'name'      => $prefix . '[' . $field . ']',
						'value'     => $rule[ $field ] ?? null,
						'required'  => 'source' === $field,
						'maxlength' => 2048,
						'choices'   => $choices,
					)
				);
			}
			?>
			<p><button class="button button-primary" name="<?php echo esc_attr( $prefix . '[operation]' ); ?>" value="<?php echo $rule ? 'update' : 'add'; ?>"><?php echo esc_html( $rule ? Copy::text( 'redirects.save' ) : Copy::text( 'redirects.create' ) ); ?></button></p>
		</form>
		<?php
	}

	/** Show response numbers only in the advanced view. */
	private static function codes(): array {
		$codes = array();
		foreach ( Rules::CODES as $code ) {
			$codes[ $code ] = Copy::text( 'redirects.' . $code . ( Mode::advanced() ? '-advanced' : '' ) );
		}
		return $codes;
	}
}
