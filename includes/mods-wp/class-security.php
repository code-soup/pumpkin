<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\WpMods;

defined( 'ABSPATH' ) || die;

/**
 * Generic hardening (author enumeration, public user REST endpoints).
 */
final class Security {

	public static function init(): void {
		if ( ! apply_filters( 'pumpkin_security_enabled', true ) ) {
			return;
		}

		$instance = new self();
		$instance->register_hooks();
	}

	private function register_hooks(): void {
		add_action( 'template_redirect', [ $this, 'block_author_enumeration' ] );
		add_filter( 'rest_endpoints', [ $this, 'remove_user_rest_endpoints' ] );
		add_filter( 'login_errors', [ $this, 'sanitize_login_errors' ] );
	}

	public function block_author_enumeration(): void {
		if ( is_author() && ! is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * @param array<string, mixed> $endpoints REST routes.
	 * @return array<string, mixed>
	 */
	public function remove_user_rest_endpoints( array $endpoints ): array {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}

		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );

		return $endpoints;
	}

	public function sanitize_login_errors( string $error ): string {
		return __( 'Invalid credentials.', 'pumpkin' );
	}
}