<?php
/**
 * ACF integration entry (classes autoload via Composer classmap).
 *
 * Core bootstrap calls {@see \CodeSoup\Pumpkin\ACF\Setup::init()}.
 *
 * @package CodeSoup\Pumpkin\ACF
 */

defined( 'ABSPATH' ) || die;

add_action(
	'admin_notices',
	static function (): void {
		if ( function_exists( 'get_field' ) ) {
			return;
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__(
				'Pumpkin requires Advanced Custom Fields PRO. Run composer install in the theme directory.',
				'pumpkin'
			)
		);
	}
);