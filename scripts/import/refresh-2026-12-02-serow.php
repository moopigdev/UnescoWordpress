<?php
/**
 * Refresh step 2026-12-02-serow (task serow · D81): the Sumatran serow (object sumatran-serow) goes live as the 6th piece of
 * the Buffalo trail. On a site imported before it is the importer's DRAFT (status hold since D57 · not in Buffalo's
 * sh_object_order · Zone 1 slot 8 shows its picture without a link). Nothing of an admin is overwritten, nothing deleted:
 *  - status       draft → publish ONLY while it is still the importer's draft (title = seed · no text · never saved in admin:
 *                 post_modified close to the import's own hero attachment). A trashed / edited / otherwise-set post = kept_admin and the step stops there
 *                 (an object not on the site is not created). Already published = the rest below still runs (idempotent).
 *  - fields       text / tile / hover / side image / hero / colours meta (seed) filled only where empty · panel colour, title
 *                 colour and sh_layout replaced only while they are exactly what the earlier (D57 hold) import wrote.
 *  - Buffalo      term added only when the object has no trail term at all · sh_object_order gets it only while the list
 *                 is still the importer's list of the other 5 (an admin order stays: kept_admin · the object comes after it).
 *  - Zone 1 slot  sh_zone_tile_8_object (+ _trail) set only while the slot's object is empty and its picture is the importer's.
 * A fresh import already does all of this (seed status [] → published at once) → the step finds nothing to do.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/** What the D57 (hold) import wrote for the serow and this step may replace: colours + the layout fingerprint. */
const SH_IMPORT_SEROW_1202 = array(
	'slug'     => 'sumatran-serow',
	'trail'    => 'buffalo',
	'panel_bg' => '#E1DEC6',
	'title'    => '#534741',
	'panel_h'  => 779,
);

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_serow_1202(): array {
	return array(
		'2026-12-02-serow' => 'D81: Sumatran serow published (only while it is the importer\'s untouched draft) · empty fields filled from seed · old panel colours / layout replaced only while the importer\'s · Buffalo trail 6th (term · sh_object_order only while the importer\'s list) · Zone 1 slot 8 linked (only while empty + importer\'s picture) — an admin\'s value stays: kept_admin',
	);
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * True while the post is exactly what the importer made: title = seed title · no text · never saved afterwards. WordPress
 * moves a draft's post_date together with post_modified on every save, so "saved later" is read against the importer's own
 * hero attachment (made in the same import run as the post · within an hour) — no hero = post_date vs post_modified.
 *
 * @param WP_Post $post  Object post.
 * @param string  $title Seed title.
 */
function sh_import_serow_untouched_1202( WP_Post $post, string $title ): bool {
	if ( ! sh_imp_same_text( $post->post_title, $title, null ) || '' !== trim( $post->post_content . $post->post_excerpt ) ) {
		return false;
	}
	$m    = strtotime( $post->post_modified );
	$hero = absint( get_post_meta( $post->ID, 'sh_hero_video_webm', true ) );
	$ref  = $hero ? get_post( $hero ) : null;
	$base = $ref instanceof WP_Post ? strtotime( $ref->post_date ) : strtotime( $post->post_date );
	$tol  = $ref instanceof WP_Post ? HOUR_IN_SECONDS : 2;
	return false !== $m && false !== $base && abs( $m - $base ) <= $tol;
}

/**
 * Run the step. Returns false while a file is missing (a warning is recorded) → tried again next time.
 *
 * @param string               $step     Step id.
 * @param array<string, mixed> $seed     Seed files.
 * @param array<string, mixed> $map      image-map.json.
 * @param array<string, mixed> $manifest content/media-manifest.json.
 */
function sh_import_refresh_serow_1202( string $step, array $seed, array $map, array $manifest ): bool {
	if ( '2026-12-02-serow' !== $step ) {
		return true;
	}
	$slug   = SH_IMPORT_SEROW_1202['slug'];
	$term   = get_term_by( 'slug', SH_IMPORT_SEROW_1202['trail'], 'trail' );
	$seed_o = null;
	foreach ( sh_import_all_objects( $seed ) as $o ) {
		if ( $slug === (string) $o['slug'] ) {
			$seed_o = $o;
		}
	}
	if ( ! is_array( $seed_o ) || ! $term instanceof WP_Term ) {
		return true; // Not in the seed / no Buffalo trail on this site: nothing to do (nothing is created).
	}
	$id = sh_imp_find_post( 'object', 'object:' . $slug );
	if ( ! $id ) {
		$gone = get_posts(
			array(
				'post_type'        => 'object',
				'post_status'      => 'trash',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_key'         => '_sh_import_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => 'object:' . $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $gone ) {
			sh_imp_keep( "object:$slug (trashed on the site · D81 not applied)" );
		} elseif ( get_page_by_path( $slug, OBJECT, 'object' ) instanceof WP_Post ) {
			sh_imp_keep( "object:$slug (an object with this slug made in admin · D81 not applied)" );
		} else {
			sh_imp_count( 'skipped', 'serow_not_on_site' );
		}
		return true;
	}
	$post  = get_post( $id );
	$title = sh_import_object_text_2026_11( $seed_o )['post_title'];
	if ( ! $post instanceof WP_Post ) {
		return true;
	}
	if ( 'draft' === $post->post_status ) {
		if ( ! sh_import_serow_untouched_1202( $post, $title ) ) {
			sh_imp_keep( "object:$slug draft edited in admin (title \"" . $post->post_title . '" · modified ' . $post->post_modified . ') · D81 not applied' );
			return true;
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		sh_imp_count( 'updated', 'serow_published' );
	} elseif ( 'publish' !== $post->post_status ) {
		sh_imp_keep( "object:$slug status \"" . $post->post_status . '" set on the site · D81 not applied' );
		return true;
	}

	// Fields: empty → seed; the D57 colours / layout → seed only while exactly the earlier import's value.
	$meta  = sh_import_generic_object_meta( $seed_o, $map, $manifest ) + sh_import_object_trail_tiles_meta( $seed_o, sh_imp_trail_ids(), $title );
	$done  = true;
	$fill  = array();
	foreach ( $meta as $key => $value ) {
		$fill[ $key ] = ( is_int( $value ) && 0 === $value ) ? null : $value;
	}
	unset( $fill['sh_layout'], $fill['sh_panel_bg'], $fill['sh_title_color'] ); // Own rules below.
	if ( sh_imp_fill_empty( 'post', $id, $fill, 'serow_field' ) > 0 ) {
		$done = false; // A file is missing (warning recorded): retried on the next import.
	}
	$old_layout = json_decode( (string) get_post_meta( $id, 'sh_layout', true ), true );
	$old_layout = is_array( $old_layout ) ? $old_layout : array();
	$replace    = array(
		'sh_panel_bg'    => strtoupper( SH_IMPORT_SEROW_1202['panel_bg'] ),
		'sh_title_color' => strtoupper( SH_IMPORT_SEROW_1202['title'] ),
	);
	foreach ( $replace as $key => $old ) {
		$cur = strtoupper( (string) get_post_meta( $id, $key, true ) );
		if ( ! empty( $meta[ $key ] ) && ( '' === $cur || $cur === $old ) ) {
			sh_imp_meta( 'post', $id, array( $key => $meta[ $key ] ) );
			sh_imp_count( 'updated', 'serow_colour' );
		} elseif ( '' !== $cur && ! empty( $meta[ $key ] ) && strtoupper( (string) $meta[ $key ] ) !== $cur ) {
			sh_imp_keep( "object:$slug $key (site value $cur kept · seed " . $meta[ $key ] . ')' );
		}
	}
	if ( ! empty( $meta['sh_layout'] ) ) {
		$was_old = $old_layout && empty( $old_layout['images'] ) && (int) ( $old_layout['panel_h'] ?? 0 ) === SH_IMPORT_SEROW_1202['panel_h'];
		if ( ! $old_layout || $was_old ) {
			sh_imp_meta( 'post', $id, array( 'sh_layout' => $meta['sh_layout'] ) );
			sh_imp_count( 'updated', 'serow_layout' );
		} elseif ( ! sh_imp_same_text( (string) get_post_meta( $id, 'sh_layout', true ), (string) $meta['sh_layout'], null ) ) {
			sh_imp_keep( "object:$slug sh_layout (site layout kept · seed differs)" );
		}
	}

	// Buffalo trail: the term (only when the object has none) + the 6th place in sh_object_order.
	$terms = wp_get_object_terms( $id, 'trail', array( 'fields' => 'ids' ) );
	if ( is_array( $terms ) && ! in_array( (int) $term->term_id, array_map( 'intval', $terms ), true ) ) {
		if ( ! $terms ) {
			wp_set_object_terms( $id, array( (int) $term->term_id ), 'trail' );
			sh_imp_count( 'updated', 'serow_trail_term' );
		} else {
			sh_imp_keep( "object:$slug trail terms (set in admin · Buffalo not added)" );
		}
	}
	$new = array();
	$old = array();
	foreach ( sh_import_all_objects( $seed ) as $o ) {
		$oid = sh_imp_find_post( 'object', 'object:' . $o['slug'] );
		if ( ! $oid || 'publish' !== get_post_status( $oid ) || ! isset( $o['trail_order'][ $term->slug ] ) ) {
			continue;
		}
		$new[ $oid ] = (int) $o['trail_order'][ $term->slug ];
		if ( $slug !== (string) $o['slug'] ) {
			$old[ $oid ] = (int) $o['trail_order'][ $term->slug ];
		}
	}
	asort( $new );
	asort( $old );
	$cur = get_term_meta( $term->term_id, 'sh_object_order', true );
	$cur = is_array( $cur ) ? array_values( array_map( 'intval', $cur ) ) : array();
	if ( array_keys( $new ) !== $cur ) {
		if ( ! $cur || array_keys( $old ) === $cur ) {
			sh_imp_meta( 'term', $term->term_id, array( 'sh_object_order' => array_keys( $new ) ) );
			sh_imp_count( 'updated', 'serow_trail_order' );
		} else {
			sh_imp_keep( 'trail:buffalo sh_object_order (admin order kept · the serow comes after it)' );
		}
	}

	// Zone grid slot(s) of the seed that name the serow (Zone 1 slot 8).
	foreach ( sh_import_zone_grid_tiles( $seed ) as $zn => $slots ) {
		$zterm = get_term_by( 'slug', 'zone-' . $zn, 'zone' );
		foreach ( $slots as $slot => $t ) {
			if ( ! $zterm instanceof WP_Term || $slug !== (string) $t['object_slug'] ) {
				continue;
			}
			$cur_obj = absint( get_term_meta( $zterm->term_id, "sh_zone_tile_{$slot}_object", true ) );
			$cur_img = absint( get_term_meta( $zterm->term_id, "sh_zone_tile_{$slot}_image", true ) );
			$ours    = sh_import_zone_tile_find( $t['tile_ref'] );
			if ( $cur_obj && $cur_obj !== $id ) {
				sh_imp_keep( "zone:$zn sh_zone_tile_{$slot}_object (admin value $cur_obj · serow $id)" );
			} elseif ( $cur_img && ( ! $ours || $cur_img !== $ours ) ) {
				sh_imp_keep( "zone:$zn sh_zone_tile_{$slot}_image (admin picture $cur_img · slot kept)" );
			} else {
				$write = array();
				if ( ! $cur_obj ) {
					$write[ "sh_zone_tile_{$slot}_object" ] = $id;
				}
				$tkey = "sh_zone_tile_{$slot}_trail";
				if ( null !== $t['trail'] && ! absint( get_term_meta( $zterm->term_id, $tkey, true ) ) ) {
					$tt = get_term_by( 'slug', $t['trail'], 'trail' );
					if ( $tt instanceof WP_Term ) {
						$write[ $tkey ] = (int) $tt->term_id;
					}
				}
				if ( $write ) {
					sh_imp_meta( 'term', $zterm->term_id, $write );
					sh_imp_count( 'updated', 'serow_zone_slot' );
				}
			}
		}
	}
	return $done;
}
