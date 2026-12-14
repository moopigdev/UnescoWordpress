<?php
/**
 * Shared Heritage theme bootstrap.
 *
 * Keep this file a loader only. Theme setup and asset loading live in inc/.
 * Content structure (CPT / meta / REST) lives in the sharedheritage-core mu-plugin.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

define( 'SH_THEME_DIR', get_template_directory() );
define( 'SH_THEME_URI', get_template_directory_uri() );

require_once SH_THEME_DIR . '/inc/setup.php';
require_once SH_THEME_DIR . '/inc/enqueue.php';
require_once SH_THEME_DIR . '/inc/fonts.php';
require_once SH_THEME_DIR . '/inc/template-tags.php';
require_once SH_THEME_DIR . '/inc/pages-1124.php'; // D68 pages (pages1124).
require_once SH_THEME_DIR . '/inc/pages-sh55.php'; // D74/D76 page 5.5 Understanding Shared Histories (sh55p).
require_once SH_THEME_DIR . '/inc/pages-events.php'; // D83 Events and Activities (events).
