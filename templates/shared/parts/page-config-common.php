<?php
/**
 * Shared page chrome defaults (loaded before template-specific page-config.php).
 *
 * @package CodeSoup\Pumpkin
 */

defined( 'ABSPATH' ) || die;

use CodeSoup\Pumpkin\Core\PageConfig;

PageConfig::setConfig( 'SHOW_NAVIGATION', true );
PageConfig::setConfig( 'SHOW_FOOTER', true );
PageConfig::setConfig( 'ENABLE_JQUERY', true );