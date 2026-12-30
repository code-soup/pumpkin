<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\WpMods;

defined( 'ABSPATH' ) || die;

/**
 * Boots code-soup/wp-tidy and maps legacy Pumpkin filters to wp_tidy_config.
 */
final class Wp_Tidy_Bootstrap {

	public static function init(): void {
		if ( ! class_exists( \CodeSoup\Wp_Tidy\Plugin::class ) ) {
			return;
		}

		add_filter( 'wp_tidy_config', [ self::class, 'filter_config' ], 10 );
		\CodeSoup\Wp_Tidy\Plugin::init();
	}

	/**
	 * @param array<string, mixed> $config
	 * @return array<string, mixed>
	 */
	public static function filter_config( array $config ): array {
		if ( ! isset( $config['modules'] ) || ! is_array( $config['modules'] ) ) {
			return $config;
		}

		$security_on = (bool) apply_filters( 'pumpkin_security_enabled', true );
		if ( ! $security_on ) {
			foreach ( array_keys( $config['modules'] ) as $module_key ) {
				if ( is_string( $module_key ) && str_starts_with( $module_key, 'security.' ) ) {
					$config['modules'][ $module_key ] = false;
				}
			}
		} elseif ( isset( $config['security'] ) && is_array( $config['security'] ) ) {
			$config['security']['login_error_message'] = __( 'Invalid credentials.', 'pumpkin' );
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
}