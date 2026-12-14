<?php
/**
 * Plugin Name: Shared Heritage — core (content model)
 * Description: CPT / taxonomies / fields of the Shared Heritage site. Contract: docs/CONTENT-MODEL.md (1:1). Fields are edited with ACF (free) and registered as WP meta so they work, and show in REST, without ACF too.
 * Version:     1.0.0
 * Author:      Shared Heritage
 * Text Domain: sharedheritage
 *
 * mu-plugins only auto-load top-level files: this file loads sharedheritage-core/.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

define( 'SH_CORE_VERSION', '1.1.0' ); // 1.1.0 (D83): new CPT `event` → rewrite rules flushed once on the first request after deploy.
define( 'SH_CORE_DIR', __DIR__ . '/sharedheritage-core' );

require_once SH_CORE_DIR . '/inc/post-types.php';
require_once SH_CORE_DIR . '/inc/fields.php';
require_once SH_CORE_DIR . '/inc/register.php';
require_once SH_CORE_DIR . '/inc/settings.php';
require_once SH_CORE_DIR . '/inc/api.php';
require_once SH_CORE_DIR . '/inc/slides.php';
require_once SH_CORE_DIR . '/inc/pages-1124.php'; // D68 pages (pages1124).
require_once SH_CORE_DIR . '/inc/pages-1125-sh55-fields.php'; // D74 page 5.5 field lists (sh55).
require_once SH_CORE_DIR . '/inc/pages-1125-sh55.php'; // D74 page 5.5 (sh55): sh_th_* fields.
require_once SH_CORE_DIR . '/inc/counter.php'; // D77 visitor counter (counter).
require_once SH_CORE_DIR . '/inc/events.php'; // D83 Events and Activities: CPT event · taxonomy event_category · fields (events).
require_once SH_CORE_DIR . '/inc/events-admin.php'; // D83 admin validation · list columns.
require_once SH_CORE_DIR . '/inc/events-guard.php'; // D83(6) required fields: an incomplete event cannot stay published.
require_once SH_CORE_DIR . '/inc/events-query.php'; // D83 read API (month query · request parser · labels).
require_once SH_CORE_DIR . '/inc/events-cache.php'; // D83 LiteSpeed purge + TTL to midnight.
