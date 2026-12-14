<?php
/**
 * Refresh step 2026-12-15-events (task events · D83): the Events and Activities calendar page.
 *  - creates the page `/events-and-activities/` (adopts one that already has that path) and fills its EMPTY text fields
 *    (intro · button / label texts, D10) from content/seed/events-1215.json `page`;
 *  - creates the starting event categories (seed `categories`: Exhibition · Workshop · Talk · Tour) — a category that exists
 *    (same slug or same name, e.g. one an admin made) is left alone;
 *  - menu "Primary" › "Events and Activities": link `#` (the importer's) → the new page, ONLY while it is still `#`
 *    (an admin's link = kept_admin, reported, never changed);
 *  - flushes the rewrite rules once (new URL /event/<slug>/).
 * Works with SH_IMPORT_ONLY=refresh and on a fresh import (runs at the end of both) · idempotent · creates NO event: the sample
 * events (the sample list of the seed) are local-preview only — scripts/dev/events-sample.php, never part of the deploy bundle.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_events_1215(): array {
	return array(
		'2026-12-15-events' => 'D83: creates page /events-and-activities/ (+ its empty text fields from seed events-1215.json) · the 4 starting event categories (existing ones untouched) · menu Primary "Events and Activities" `#` → the page only while it is still `#` (else kept_admin) · flushes rewrite rules · creates no event',
	);
}

// The function below needs WordPress (never called by bundle-files.php).

/**
 * Menu item "Events and Activities" of the Primary menu: `#` → the page. Returns true when the menu is as wanted (changed now,
 * already pointing at the page, or an admin's link — kept).
 *
 * @param int $page Page id.
 */
function sh_import_events_menu_1215( int $page ): bool {
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$menu      = is_array( $locations ) && ! empty( $locations['primary'] ) ? wp_get_nav_menu_object( (int) $locations['primary'] ) : false;
	$menu      = $menu ? $menu : wp_get_nav_menu_object( 'Primary' );
	if ( ! $menu ) {
		sh_imp_keep( 'menu Primary: not on the site (Events and Activities link not set)' );
		return true;
	}
	$found = null;
	foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $it ) {
		if ( 0 === strcasecmp( trim( wp_strip_all_tags( (string) get_post_field( 'post_title', (int) $it->ID, 'raw' ) ) ), 'Events and Activities' ) ) {
			$found = $it;
			break;
		}
	}
	if ( null === $found ) {
		sh_imp_keep( 'menu Primary: no item "Events and Activities" (renamed / removed in admin · not added back)' );
		return true;
	}
	if ( 'post_type' === $found->type && 'page' === $found->object && (int) $found->object_id === $page ) {
		return true; // Done before.
	}
	if ( 'custom' !== $found->type || '#' !== trim( (string) $found->url ) ) {
		sh_imp_keep( 'menu Primary "Events and Activities": link set on the site (' . ( 'custom' === $found->type ? (string) $found->url : $found->type . ' ' . $found->object_id ) . ' · the new page ' . $page . ' not applied)' );
		return true;
	}
	$res = wp_update_nav_menu_item(
		$menu->term_id,
		(int) $found->ID,
		array(
			'menu-item-type'        => 'post_type',
			'menu-item-object'      => 'page',
			'menu-item-object-id'   => $page,
			'menu-item-url'         => '',
			'menu-item-title'       => wp_slash( (string) get_post_field( 'post_title', (int) $found->ID, 'raw' ) ),
			'menu-item-status'      => 'publish',
			'menu-item-position'    => (int) get_post_field( 'menu_order', (int) $found->ID, 'raw' ),
			'menu-item-parent-id'   => (int) $found->menu_item_parent,
			'menu-item-classes'     => implode( ' ', array_map( 'sanitize_html_class', (array) $found->classes ) ),
			'menu-item-xfn'         => (string) $found->xfn,
			'menu-item-target'      => (string) $found->target,
			'menu-item-attr-title'  => wp_slash( (string) $found->attr_title ),
			'menu-item-description' => wp_slash( (string) $found->description ),
		)
	);
	if ( is_wp_error( $res ) ) {
		throw new RuntimeException( 'menu item Events and Activities: ' . $res->get_error_message() );
	}
	sh_imp_count( 'updated', 'events_menu_link' );
	return true;
}

/**
 * Run the step. Returns false while the seed is missing (a warning is recorded) → tried again next time.
 *
 * @param string $step Step id.
 */
function sh_import_refresh_events_1215( string $step ): bool {
	if ( '2026-12-15-events' !== $step ) {
		return true;
	}
	$cfg = sh_imp_config();
	if ( ! post_type_exists( 'event' ) || ! taxonomy_exists( 'event_category' ) ) {
		throw new RuntimeException( 'events: CPT event / taxonomy event_category are not registered (mu-plugin inc/events.php)' );
	}
	$file = $cfg['content'] . '/seed/events-1215.json';
	if ( ! is_readable( $file ) ) {
		sh_imp_warn( 'events: seed events-1215.json is missing — step tried again next import' );
		return false;
	}
	$seed = sh_imp_json( $file );
	$page = (array) ( $seed['page'] ?? array() );
	$slug = SH_EV_PAGE_SLUG;
	$ikey = 'page:events-and-activities';

	// The page (a page made by hand with this path is adopted, its own text stays).
	$old = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $old instanceof WP_Post && ! sh_imp_find_post( 'page', $ikey ) ) {
		update_post_meta( $old->ID, '_sh_import_key', $ikey );
	}
	list( $id ) = sh_imp_post(
		'page',
		$ikey,
		array(
			'post_type'  => 'page',
			'post_title' => (string) ( $page['title'] ?? 'Events and Activities' ),
			'post_name'  => $slug,
		)
	);
	$post = get_post( $id );
	if ( $post instanceof WP_Post && $post->post_name !== $slug ) {
		sh_imp_warn( 'events: page got the path "' . $post->post_name . '" instead of "' . $slug . '"' );
	}
	$meta = array( 'sh_evp_intro' => isset( $page['intro'] ) ? trim( (string) $page['intro'] ) : '' );
	foreach ( array_keys( sh_ev_label_defs() ) as $key ) {
		$meta[ 'sh_evp_label_' . $key ] = isset( $page['labels'][ $key ] ) ? trim( (string) $page['labels'][ $key ] ) : '';
	}
	sh_imp_fill_empty( 'post', $id, $meta, 'events_page' );

	// Starting categories: a slug or a name that exists (admin's own) = left alone.
	foreach ( (array) ( $seed['categories'] ?? array() ) as $c ) {
		$cslug = sanitize_title( (string) ( $c['slug'] ?? '' ) );
		$cname = trim( (string) ( $c['name'] ?? '' ) );
		if ( '' === $cslug || '' === $cname ) {
			continue;
		}
		if ( get_term_by( 'slug', $cslug, 'event_category' ) || get_term_by( 'name', $cname, 'event_category' ) ) {
			sh_imp_count( 'skipped', 'event_category' );
			continue;
		}
		sh_imp_term( 'event_category', $cslug, $cname );
	}

	$ok = sh_import_events_menu_1215( $id );
	flush_rewrite_rules( false );
	return $ok;
}
