<?php
/**
 * WordPress core modifications (routing, wp-tidy bootstrap).
 *
 * @package CodeSoup\Pumpkin\WpMods
 */

defined( 'ABSPATH' ) || die;

require_once __DIR__ . '/class-template-router.php';
require_once __DIR__ . '/class-wp-tidy-bootstrap.php';

\CodeSoup\Pumpkin\WpMods\Template_Router::init();
\CodeSoup\Pumpkin\WpMods\Wp_Tidy_Bootstrap::init();