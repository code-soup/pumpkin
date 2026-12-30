<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\WpMods;

defined( 'ABSPATH' ) || die;

/**
 * Boots code-soup/wp-tidy and maps legacy Pumpkin filters to wp_tidy_config.
 */
final class Wp_Tidy_Bootstrap {

	private const LEGACY_CONFIG_PRIORITY = 1;

	public static function init(): void {
		if ( ! class_exists( \CodeSoup\Wp_Tidy\Plugin::class ) ) {
			add_action( 'admin_notices', [ self::class, 'render_missing_package_notice' ] );
			_doing_it_wrong(
				__METHOD__,
				'The code-soup/wp-tidy package is not installed. Run composer install in the theme directory.',
				'pumpkin'
			);
			return;
		}

		add_filter( 'wp_tidy_config', [ self::class, 'apply_legacy_filters' ], self::LEGACY_CONFIG_PRIORITY );
		add_filter( 'login_errors', [ self::class, 'filter_login_errors' ], 20 );
		\CodeSoup\Wp_Tidy\Plugin::init();
	}

	public static function render_missing_package_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__(
				'Pumpkin requires the code-soup/wp-tidy Composer package. Run composer install in the theme directory.',
				'pumpkin'
			)
		);
	}

	/**
	 * Legacy Pumpkin toggles applied early so later wp_tidy_config callbacks can override.
	 *
	 * @param array<string, mixed> $config
	 * @return array<string, mixed>
	 */
	public static function apply_legacy_filters( array $config ): array {
		if ( ! isset( $config['modules'] ) || ! is_array( $config['modules'] ) ) {
			return $config;
		}

		if ( ! (bool) apply_filters( 'pumpkin_security_enabled', true ) ) {
			foreach ( array_keys( $config['modules'] ) as $module_key ) {
				if ( is_string( $module_key ) && str_starts_with( $module_key, 'security.' ) ) {
					$config['modules'][ $module_key ] = false;
				}
			}
		}

		$cleanup_on = (bool) apply_filters( 'pumpkin_enable_theme_cleanup', false );
		$legacy_cleanup_modules = array(
			'cleanup.disable_emojis',
			'cleanup.dequeue_block_styles',
		);
		foreach ( $legacy_cleanup_modules as $module_key ) {
			if ( array_key_exists( $module_key, $config['modules'] ) ) {
				$config['modules'][ $module_key ] = $cleanup_on;
			}
		}

		return $config;
	}

	public static function filter_login_errors( string $error ): string {
		if ( ! (bool) apply_filters( 'pumpkin_security_enabled', true ) ) {
			return $error;
		}

		return __( 'Invalid credentials.', 'pumpkin' );
	}
}