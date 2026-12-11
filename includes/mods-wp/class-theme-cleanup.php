<?php
declare( strict_types=1 );

namespace CodeSoup\Pumpkin\WpMods;

defined( 'ABSPATH' ) || die;

/**
 * Optional classic-theme noise reduction (off by default via mods-wp bootstrap filter).
 */
final class Theme_Cleanup {

	public static function init(): void {
		add_action( 'init', [ self::class, 'disable_emojis' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'dequeue_block_styles' ], 100 );
	}

	public static function disable_emojis(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	}

	public static function dequeue_block_styles(): void {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
	}
}