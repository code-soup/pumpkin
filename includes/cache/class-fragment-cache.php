<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\Cache;

defined( 'ABSPATH' ) || die;

/**
 * Object-cache backed HTML fragment storage for theme partials.
 */
final class Fragment_Cache {

	private const DEFAULT_EXPIRATION = WEEK_IN_SECONDS;

	public function should_bypass(): bool {
		if ( ! apply_filters( 'pumpkin_fragment_cache_enabled', true ) ) {
			return true;
		}

		if ( apply_filters( 'pumpkin_fragment_cache_bypass', false ) ) {
			return true;
		}

		if ( is_user_logged_in() || is_admin() ) {
			return true;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return true;
		}

		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return true;
		}

		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return true;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}

		if ( is_preview() ) {
			return true;
		}

		return false;
	}

	/**
	 * @param array<string, mixed> $parts
	 */
	public function build_key( string $name, array $parts = [] ): string {
		$parts['fragment'] = $name;
		ksort( $parts );

		$prefix = (string) apply_filters( 'pumpkin_fragment_cache_key_prefix', 'pk_fr_' );

		$encoded = wp_json_encode( $parts );

		return $prefix . md5( false !== $encoded ? $encoded : $name );
	}

	public function get( string $key ) {
		$group = (string) apply_filters( 'pumpkin_fragment_cache_group', 'pumpkin_fragments' );
		$cached = wp_cache_get( $key, $group );

		if ( false === $cached || ! is_string( $cached ) ) {
			return false;
		}

		return $cached;
	}

	public function set( string $key, string $html, ?int $expiration = null ): bool {
		if ( '' === $html ) {
			return false;
		}

		if ( null === $expiration ) {
			$expiration = (int) apply_filters(
				'pumpkin_fragment_cache_expiration',
				self::DEFAULT_EXPIRATION,
				$key
			);
		}

		if ( $expiration < 1 ) {
			$expiration = self::DEFAULT_EXPIRATION;
		}

		$group = (string) apply_filters( 'pumpkin_fragment_cache_group', 'pumpkin_fragments' );

		return wp_cache_set( $key, $html, $group, $expiration );
	}

	public function delete( string $key ): bool {
		$group = (string) apply_filters( 'pumpkin_fragment_cache_group', 'pumpkin_fragments' );

		return wp_cache_delete( $key, $group );
	}

	public function render( string $key, callable $callback, ?int $expiration = null ): void {
		if ( $this->should_bypass() ) {
			$callback();
			return;
		}

		$cached = $this->get( $key );

		if ( false !== $cached ) {
			$this->log( 'HIT', $key );
			echo $cached; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		$this->log( 'MISS', $key );

		ob_start();

		try {
			$callback();
		} catch ( \Throwable $e ) {
			ob_end_clean();
			throw $e;
		}

		$html = ob_get_clean();

		if ( ! is_string( $html ) ) {
			return;
		}

		$this->set( $key, $html, $expiration );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private function log( string $status, string $key ): void {
		if ( ! (bool) apply_filters(
			'pumpkin_fragment_cache_log',
			defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG
		) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf( '[pumpkin_fragment_cache] %s %s', $status, $key ) );
	}
}