<?php
/**
 * WordPress core modifications (routing, security, optional cleanup).
 *
 * @package CodeSoup\Pumpkin\WpMods
 */

defined( 'ABSPATH' ) || die;

require_once __DIR__ . '/class-template-router.php';
require_once __DIR__ . '/class-security.php';
require_once __DIR__ . '/class-theme-cleanup.php';

\CodeSoup\Pumpkin\WpMods\Template_Router::init();
\CodeSoup\Pumpkin\WpMods\Security::init();

if ( apply_filters( 'pumpkin_enable_theme_cleanup', false ) ) {
	\CodeSoup\Pumpkin\WpMods\Theme_Cleanup::init();
}