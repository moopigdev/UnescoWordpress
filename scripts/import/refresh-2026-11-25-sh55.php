<?php
/**
 * Refresh steps of task sh55 (D74(1)(10) · D75). Nothing an admin changed is overwritten: a value is replaced only while it is
 * still what the importer wrote (kept_admin in the report otherwise) · old attachments stay.
 *
 *   2026-11-25-d74  D74(10) page /shared-histories/ (5.4): post_title "Shared Histories" → "Learning Cards" (URL unchanged)
 *                   only while the title is still the importer's · D74(1) Zone 5 card 4 (sh_page_card_4_link) → that page only
 *                   while empty (a link set on the site · or "Coming soon" switched on by an admin = kept_admin).
 *                   The Zone 5 History banner is switched to 5.5 by 2026-11-26-sh55 (refresh-2026-11-26-sh55.php).
 *   2026-11-25-d75  D75 object dragon-shaped-mother-of-pearl-inlaid-incense-tray: hero video group (webm · hevc-alpha · alpha flag ·
 *                   poster) → manifest entry drive-1125/dragon/… (object_slug + replaces_key) only while the object's WebM is still
 *                   the importer's attachment of the old file · sh_variant_* (Seashell) never touched.
 * Works with SH_IMPORT_ONLY=refresh and on a fresh import (the pages step / manifest already give the new values → nothing to do).
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it changes (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_sh55(): array {
	return array(
		'2026-11-25-d74' => 'D74: page /shared-histories/ title → "Learning Cards" (only while "Shared Histories") · Zone 5 card 4 → that page (only while empty) · History banner not changed · an admin\'s value stays: kept_admin',
		'2026-11-25-d75' => 'D75: Dragon-shaped incense tray hero video (webm · hevc-alpha · poster) → drive-1125/dragon (only while the importer\'s old file) · Seashell version untouched',
	);
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * Run one step of this file. Returns true when done · false = try again on the next import.
 *
 * @param string               $step     Step id.
 * @param array<string, mixed> $manifest Media manifest.
 */
function sh_import_refresh_sh55( string $step, array $manifest ): bool {
	if ( '2026-11-25-d74' === $step ) {
		return sh_import_sh55_d74();
	}
	if ( '2026-11-25-d75' === $step ) {
		return sh_import_sh55_d75( $manifest );
	}
	return true;
}

/**
 * D74(10) title of the page 5.4 · D74(1) Zone 5 card 4 link.
 */
function sh_import_sh55_d74(): bool {
	$page = sh_import_1124_page( 'shared-histories' );
	if ( ! $page ) {
		sh_imp_count( 'skipped', 'page_not_yet:shared-histories' );
		return false; // pages1124 not imported yet.
	}
	$title = (string) get_post_field( 'post_title', $page, 'raw' );
	if ( 'Shared Histories' === $title ) { // The importer's title (pages1124 before D74(10)).
		$res = wp_update_post( wp_slash( array( 'ID' => $page, 'post_title' => 'Learning Cards' ) ), true );
		if ( is_wp_error( $res ) ) {
			throw new RuntimeException( 'page title: ' . $res->get_error_message() );
		}
		sh_imp_count( 'updated', 'd74_title' );
	} elseif ( 'Learning Cards' !== $title ) {
		sh_imp_keep( "page:shared-histories post_title ('$title' set on the site · 'Learning Cards' not applied)" );
	}

	$zone = get_term_by( 'slug', 'zone-5', 'zone' );
	if ( ! $zone instanceof WP_Term ) {
		return false;
	}
	$cur = absint( get_term_meta( $zone->term_id, 'sh_page_card_4_link', true ) );
	if ( $cur && $cur !== $page ) {
		sh_imp_keep( "zone:5 sh_page_card_4_link (page $cur set on the site · /shared-histories/ $page not applied)" );
	} elseif ( ! $cur ) {
		if ( (bool) get_term_meta( $zone->term_id, 'sh_page_card_4_soon', true ) ) {
			sh_imp_keep( 'zone:5 sh_page_card_4_soon (switched on on the site · card 4 link not applied)' );
		} else {
			sh_imp_meta( 'term', $zone->term_id, array( 'sh_page_card_4_link' => $page ) );
			sh_imp_count( 'updated', 'd74_zone5_card4' );
		}
	}
	return true;
}

/**
 * D75: the Dragon-shaped incense tray hero (object level) → the new manifest entry.
 *
 * @param array<string, mixed> $manifest Media manifest.
 */
function sh_import_sh55_d75( array $manifest ): bool {
	$entry = null;
	foreach ( (array) ( $manifest['files'] ?? array() ) as $e ) {
		if ( is_array( $e ) && str_starts_with( (string) ( $e['key'] ?? '' ), 'drive-1125/dragon/' ) && ! empty( $e['replaces_key'] ) && ! empty( $e['object_slug'] ) && 'object-hero' === ( $e['usage'] ?? '' ) ) {
			$entry = $e;
			break;
		}
	}
	if ( null === $entry ) {
		sh_imp_warn( 'd75: manifest entry drive-1125/dragon/… (object_slug + replaces_key) missing' );
		return false;
	}
	$post = sh_imp_find_post( 'object', 'object:' . $entry['object_slug'] );
	if ( ! $post ) {
		return false; // Object not on this site yet.
	}
	return sh_import_1124_video( $post, 'sh_', $manifest, (string) $entry['replaces_key'], $entry, get_the_title( $post ), 'd75_object_video' );
}
