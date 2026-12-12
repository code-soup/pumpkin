<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\WpMods;

use CodeSoup\Pumpkin\Utils\TemplateUtilities;

defined( 'ABSPATH' ) || die;

/**
 * Maps page-template meta to folder-based index.php files (folder-based routing).
 */
final class Template_Router {
	use TemplateUtilities;

	private const TEMPLATE_BASE = '/templates/post-type';

	private const INDEX_FILE = 'index.php';

	private const SINGLE_FALLBACK = 'single';

	public static function init(): void {
		$router = new self();

		add_filter( 'page_template', [ $router, 'filter_page_template' ], 10, 2 );
		add_filter( 'single_template', [ $router, 'filter_single_template' ], 10, 2 );
		add_filter( 'taxonomy_template', [ $router, 'filter_taxonomy_template' ], 10, 2 );
		add_filter( '404_template', [ $router, 'filter_404_template' ], 10, 2 );
	}

	/**
	 * @param string $template_path WordPress template path.
	 * @param string $type          Template type.
	 */
	public function filter_page_template( $template_path, $type ) {
		$slug = $this->resolve_template_slug();
		if ( '' === $slug ) {
			return $template_path;
		}

		$resolved = $this->resolve_folder_index( 'page', $slug );

		return $resolved ?? $template_path;
	}

	/**
	 * @param string $template_path WordPress template path.
	 * @param string $type          Template type.
	 */
	public function filter_single_template( $template_path, $type ) {
		if ( ! is_singular() ) {
			return $template_path;
		}

		$post = get_queried_object();
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return $template_path;
		}

		$post_type = sanitize_key( $post->post_type );
		if ( ! $this->is_post_type_enabled( $post_type ) ) {
			return $template_path;
		}

		$slug = $this->resolve_template_slug();
		if ( '' === $slug ) {
			$slug = self::SINGLE_FALLBACK;
		}

		$resolved = $this->resolve_folder_index( $post_type, $slug );
		if ( null !== $resolved ) {
			return $resolved;
		}

		if ( self::SINGLE_FALLBACK === $slug ) {
			return $template_path;
		}

		return $this->resolve_folder_index( $post_type, self::SINGLE_FALLBACK ) ?? $template_path;
	}

	/**
	 * @param string $template_path WordPress template path.
	 * @param string $type          Template type.
	 */
	public function filter_taxonomy_template( $template_path, $type ) {
		if ( ! is_tax() && ! is_category() && ! is_tag() ) {
			return $template_path;
		}

		$term = get_queried_object();
		if ( ! is_a( $term, 'WP_Term' ) ) {
			return $template_path;
		}

		$taxonomy_slug = sanitize_title( str_replace( '_', '-', $term->taxonomy ) );
		$path          = $this->join_paths(
			$this->get_theme_directory(),
			'templates/taxonomy',
			$taxonomy_slug,
			self::INDEX_FILE
		);

		return $this->template_exists( $path ) ? $path : $template_path;
	}

	/**
	 * @param string $template_path WordPress template path.
	 * @param string $type          Template type.
	 */
	public function filter_404_template( $template_path, $type ) {
		$resolved = $this->resolve_folder_index( 'page', '404' );

		return $resolved ?? $template_path;
	}

	private function resolve_template_slug(): string {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return '';
		}

		$page_template = (string) get_post_meta( $post_id, '_wp_page_template', true );
		if ( '' === $page_template || 'default' === $page_template ) {
			return '';
		}

		$page_template = basename( $page_template );
		$page_template = str_replace( [ 'template-', '.php' ], '', $page_template );

		return sanitize_title( $page_template );
	}

	private function resolve_folder_index( string $post_type, string $template_slug ): ?string {
		$post_type     = sanitize_key( $post_type );
		$template_slug = sanitize_title( $template_slug );

		if ( '' === $template_slug ) {
			return null;
		}

		$path = $this->join_paths(
			$this->get_theme_directory(),
			self::TEMPLATE_BASE,
			$post_type,
			$template_slug,
			self::INDEX_FILE
		);

		return $this->template_exists( $path ) ? $path : null;
	}

	/**
	 * @return list<string>
	 */
	private function enabled_post_types(): array {
		$defaults = [ 'page', 'post' ];

		$types = apply_filters( 'pumpkin_template_router_post_types', $defaults );

		return is_array( $types ) ? array_map( 'sanitize_key', $types ) : $defaults;
	}

	private function is_post_type_enabled( string $post_type ): bool {
		return in_array( $post_type, $this->enabled_post_types(), true );
	}
}