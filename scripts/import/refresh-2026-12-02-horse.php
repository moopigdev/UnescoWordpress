<?php
/**
 * Refresh step 2026-12-02-horse (task horse4 · D82): Zone 4 Horse timeline gets a new slide 5 "Traditional maritime boxes in
 * horse design" (object traditional-maritime-boxes-in-horse-design · Figma Horse 5) between Liturgical Pulpit Covers (4) and
 * Nang Talung (now 6) · Cake Molds (now 7). A fresh import already makes all 7 (sh_slide_import_key keeps the old keys of Nang
 * Talung `timeline:horse:5` / Cake Molds `:6`) → the step finds nothing to do there. On a site imported before:
 *  - order  Nang Talung 5→6 · Cake Molds 6→7: sh_card_order and menu_order each moved only while it is still the importer's old
 *           value (an admin's order = kept_admin, never overwritten) · a slide that is not on the site is skipped.
 *  - create the new slide (timeline_item key timeline:horse:traditional-maritime-boxes-in-horse-design) with its card image + the 3 steps
 *           (sh_import_slide_item — the same code as the other slides, D62–D64); an existing one only gets its EMPTY fields filled.
 *  - nothing is deleted · other trails / the elephant timeline / the Reflection are not touched.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_horse_1202(): array {
	return array(
		'2026-12-02-horse' => 'D82: Zone 4 Horse slide 5 "Traditional maritime boxes in horse design" created (card image + 3 steps · like the other slides) · Nang Talung 5→6 and Cake Molds 6→7 only while their order is still the importer\'s (else kept_admin) · nothing deleted',
	);
}

/**
 * Run the step. Returns false while the trail / a file is missing (a warning is recorded) → tried again next time.
 *
 * @param string               $step Step id.
 * @param array<string, mixed> $seed Seed files.
 */
function sh_import_refresh_horse_1202( string $step, array $seed ): bool {
	if ( '2026-12-02-horse' !== $step ) {
		return true;
	}
	$slides = isset( $seed['timeline-slides'] ) ? (array) $seed['timeline-slides'] : array();
	$items  = isset( $slides['horse']['items'] ) ? (array) $slides['horse']['items'] : array();
	$term   = get_term_by( 'slug', 'horse', 'trail' );
	if ( ! $term instanceof WP_Term || ! $items ) {
		sh_imp_warn( 'horse slides: trail "horse" or its seed items are missing — step tried again next import' );
		return false;
	}
	$new = null;
	foreach ( $items as $it ) {
		$it  = (array) $it;
		$obj = isset( $it['object_slug'] ) ? (string) $it['object_slug'] : '';
		if ( 'traditional-maritime-boxes-in-horse-design' === $obj ) {
			$new = $it;
		} elseif ( isset( SH_SLIDE_KEY_PARTS['horse'][ $obj ] ) && ctype_digit( SH_SLIDE_KEY_PARTS['horse'][ $obj ] ) ) {
			// Key part = the order the first import gave (Nang Talung 5 · Cake Molds 6) → the seed's order now (6 · 7).
			sh_import_horse_move_1202( sh_slide_import_key( 'horse', $it ), (int) SH_SLIDE_KEY_PARTS['horse'][ $obj ], (int) $it['order'] );
		}
	}
	if ( null === $new ) {
		sh_imp_warn( 'horse slides: the seed has no traditional-maritime-boxes-in-horse-design item' );
		return false;
	}
	return sh_import_slide_item( $slides, $term, $new );
}

/**
 * Move one existing slide's order from the importer's old value to the new one — each field only while it is still the old value.
 *
 * @param string $key Import key of the slide.
 * @param int    $was The importer's old order.
 * @param int    $now The seed's new order.
 */
function sh_import_horse_move_1202( string $key, int $was, int $now ): void {
	$id = sh_imp_find_post( 'timeline_item', $key );
	if ( ! $id || $was === $now ) {
		return; // Not on the site (trashed / never imported): nothing to move.
	}
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	$card = get_post_meta( $id, 'sh_card_order', true );
	if ( (int) $card === $now && (int) $post->menu_order === $now ) {
		return; // Already done.
	}
	$moved = false;
	if ( (int) $card === $was ) {
		update_post_meta( $id, 'sh_card_order', $now );
		$moved = true;
	} elseif ( (int) $card !== $now ) {
		sh_imp_keep( $key . ' sh_card_order (site ' . (int) $card . ' · seed ' . $now . ')' );
	}
	if ( (int) $post->menu_order === $was ) {
		wp_update_post( array( 'ID' => $id, 'menu_order' => $now ) );
		$moved = true;
	} elseif ( (int) $post->menu_order !== $now ) {
		sh_imp_keep( $key . ' menu_order (site ' . (int) $post->menu_order . ' · seed ' . $now . ')' );
	}
	if ( $moved ) {
		sh_imp_count( 'updated', 'horse_slide_order' );
	}
}
