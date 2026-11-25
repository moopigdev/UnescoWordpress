<?php
/**
 * Refresh steps of the 2026-11-24 round (core1124 · D67 · D68(1)(2)(3) · D69). Data = seed content/seed/pages-1124.json
 * (block d67 · zone5_home) + content/media-manifest.json (drive-1124/* · replaces_key). The other seed files are not changed
 * by this round, so a fresh import first writes the old values and these steps then apply the fix — the same code path as
 * on production (SH_IMPORT_ONLY=refresh).
 *
 * Step 2026-11-24-fixes — every value is replaced only while it is still the one the importer wrote (old attachment);
 * another value = an admin's choice → kept + listed in kept_admin. Old attachments stay in the media library.
 *   D67(1) Holy water vessel, Serpent (naga) tile hover → the new Figma card (object "Tiles in other trails" slot of naga +
 *          Zone 2 grid slot of that object/trail).
 *   D67(2) Sulang, Chicken & Rooster tile → ref 7291ca4a (object slot of rooster + Zone 3 grid slot).
 *   D67(4) Sulang, rooster version: hero video group → manifest entry with replaces_key (alpha WebM + HEVC + poster). The
 *          object's own hero (hornbill, main trail) is never touched.
 *   D67(5) Buffalo-shaped water container: hero video group → the drive-1124 entry (object_slug).
 *   D67(6) Cannon with dragon motif: new field sh_detail_bottom_image — filled only while empty.
 *   D69   flintlock-firearm, Serpent (naga) only — removed as the owner ordered (not conditional): its trail version slot ·
 *         its other-trail tile slot · the naga term of the object · the object in naga's sh_object_order · its Zone 3 grid
 *         slot. Zone 3 then follows Figma (d67 grid_after: betel box 70→69 · Kalimantan helmet 83→70) only while those
 *         slots still hold those objects (else the emptied slot stays empty = skipped by the page, no hole). Nothing is
 *         deleted as a post/attachment · the dragon version, the Zone 4 slide (timeline:naga:12) stay — the slide links to the
 *         object without ?sh_trail=naga now (no naga version) = the dragon look.
 * Step 2026-11-24-links (D68(1)(2)(3)) — needs the pages of pages1124 (step 2026-11-24-pages): Primary menu items
 *   "Museums and Partnership" / "Index" still the importer's placeholder (custom link "#") → the page (same tab) ·
 *   Zone 5 card 1–3 links + History link (new field sh_page_history_link) filled only while empty · card 1–2 "Coming soon"
 *   switched off only together with a link the step set or that already is the D68 page · card 4 untouched (D68(3)).
 *   A page that is not on the site yet = the step is not recorded as done (no warning) and runs again on the next import.
 *
 * Bundle: sh_import_1124_files() lists the two new design/assets files (pages-1124/d67/) + the images of the 6 new pages
 * (step 2026-11-24-pages of pages1124 · P-440 · sh_import_pages1124_images()) for bundle-files.php.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/** Folder of the D67 images under design/assets (DESIGN-SPEC §11.1). */
const SH_IMPORT_D67_DIR = 'pages-1124/d67';

/** D68(1)(2): page paths of the top menu items (pages made by pages1124) · item title => page path. */
const SH_IMPORT_MENU_PAGES_1124 = array(
	'Museums and Partnership' => 'museums-and-partnership',
	'Index'                   => 'index',
);

/**
 * Steps of this file: id => what it changes (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_2026_11_24(): array {
	return array(
		// core1124 (D67 · D69): image / WebM fixes + removal of the Serpent flintlock.
		'2026-11-24-fixes' => 'D67: holy water vessel naga hover · Sulang rooster tile + rooster WebM (manifest replaces_key) · Buffalo-shaped water container WebM — only while the importer\'s old attachment (else kept_admin) · Cannon with dragon motif sh_detail_bottom_image (only while empty) · D69: flintlock-firearm Serpent (naga) version / tile / term / trail order / Zone 3 slot removed, Zone 3 order as Figma (only while the slots still hold the seed objects)',
		// core1124 (D68(1)(2)(3)): links to the pages of pages1124.
		'2026-11-24-links' => 'D68: top menu "Museums and Partnership" / "Index" (only while the placeholder "#") → page · Zone 5 cards 1–3 + History → 5.1 / 5.2 / 5.3 / 5.5 (only while empty) · "Coming soon" of cards 1–2 off · card 4 untouched — not done until the pages exist',
	);
}

/**
 * The d67 fixes of seed pages-1124.json by id (D67-1 · D67-2 · D67-3 · D67-6).
 *
 * @param array<string, mixed> $p pages-1124.json.
 * @return array<string, array<string, mixed>>
 */
function sh_import_d67( array $p ): array {
	$out = array();
	foreach ( (array) ( isset( $p['d67']['fixes'] ) ? $p['d67']['fixes'] : array() ) as $f ) {
		if ( is_array( $f ) && isset( $f['id'] ) ) {
			$out[ (string) $f['id'] ] = $f;
		}
	}
	return $out;
}

/**
 * A d67 file value ("design/assets/pages-1124/d67/<file>") as a path under design/assets, '' when unsafe / not there.
 *
 * @param mixed  $value Seed value.
 * @param string $dir   design/assets directory.
 */
function sh_import_d67_file( $value, string $dir ): string {
	$v = is_string( $value ) ? trim( $value ) : '';
	$v = str_starts_with( $v, 'design/assets/' ) ? substr( $v, strlen( 'design/assets/' ) ) : $v;
	$name = basename( $v );
	if ( SH_IMPORT_D67_DIR . '/' . $name !== $v || '' === $name || '.' === $name[0] || ! preg_match( '/^[A-Za-z0-9._-]+$/', $name ) ) {
		return '';
	}
	return is_file( $dir . '/' . $v ) ? $v : '';
}

/**
 * The design/assets images of this round's fixes: [label => {file (seed value), spec}].
 *
 * @param array<string, mixed> $p pages-1124.json.
 * @return array<string, array{value:string,spec:array<string,mixed>}>
 */
function sh_import_1124_images( array $p ): array {
	$d67 = sh_import_d67( $p );
	$out = array();
	if ( ! empty( $d67['D67-1']['hover_file'] ) ) {
		$out['D67-1 hover'] = array(
			'value' => (string) $d67['D67-1']['hover_file'],
			'spec'  => sh_import_spec_tile_hover(),
		);
	}
	if ( ! empty( $d67['D67-6']['file'] ) ) {
		$box                 = isset( $d67['D67-6']['box'] ) && is_array( $d67['D67-6']['box'] ) ? array_values( $d67['D67-6']['box'] ) : array( 0, 0, 1120, 602 );
		$out['D67-6 bottom'] = array(
			'value' => (string) $d67['D67-6']['file'],
			'spec'  => sh_import_spec( (float) $box[2], (float) $box[3] ),
		);
	}
	return $out;
}

/**
 * The design/assets images step 2026-11-24-pages (pages1124 · content-2026-11-24-pages.php sh_p1124_import_run()) reads from
 * pages-1124.json — same fields, same web spec (null = copied as is) · P-440. Keep in step with that function.
 *
 * @param array<string, mixed> $p pages-1124.json.
 * @return array<int, array{value:string,spec:array<string,mixed>|null}>
 */
function sh_import_pages1124_images( array $p ): array {
	$out  = array();
	$add  = static function ( $value, ?array $spec ) use ( &$out ): void {
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$out[] = array(
				'value' => trim( $value ),
				'spec'  => $spec,
			);
		}
	};
	$page = static function ( string $key ) use ( $p ): array {
		foreach ( (array) ( $p['pages'] ?? array() ) as $pg ) {
			if ( is_array( $pg ) && ( $pg['key'] ?? '' ) === $key ) {
				return $pg;
			}
		}
		return array();
	};
	foreach ( (array) ( $p['museums_partnership']['logo_rows'] ?? array() ) as $row ) {
		if ( ! is_array( $row ) || ! is_array( $row['items'] ?? null ) || (int) ( $row['row'] ?? 0 ) < 2 ) {
			continue; // Row 1 = the footer logos (Settings).
		}
		foreach ( $row['items'] as $it ) {
			if ( is_array( $it ) && empty( $it['placeholder'] ) ) {
				$add( $it['file'] ?? null, null );
			}
		}
	}
	$pg = $page( 'museum-passport' );
	$add( $pg['hero_banner']['file'] ?? null, sh_import_spec( 1120, 585 ) );
	$add( $pg['cover_slot']['static_fallback'] ?? null, sh_import_spec( 272, 384 ) );
	foreach ( (array) ( $pg['cover_colors'] ?? array() ) as $c ) {
		$add( is_array( $c ) ? ( $c['file'] ?? null ) : null, null );
	}
	$pg = $page( 'card-and-art-game' );
	$add( $pg['hero_banner']['file'] ?? null, sh_import_cardgame_spec_hero() ); // D73: cover crop.
	$add( $pg['row_geometry']['card_back']['file'] ?? null, sh_import_spec( 172, 250 ) );
	foreach ( (array) ( $pg['cards'] ?? array() ) as $c ) {
		$add( is_array( $c ) ? ( $c['file'] ?? null ) : null, null );
	}
	$pg = $page( 'how-big-how-small' );
	$add( $pg['hero_banner']['file'] ?? null, sh_import_spec( 1120, 705 ) );
	foreach ( (array) ( $pg['pieces'] ?? array() ) as $pc ) {
		if ( ! is_array( $pc ) ) {
			continue;
		}
		$add( $pc['carousel_normal']['file'] ?? null, sh_import_howbig_spec_thumb() ); // D72: 213×146.
		$add( $pc['carousel_active']['file'] ?? null, sh_import_howbig_spec_thumb() );
		if ( ! empty( $pc['bottom'] ) && is_array( $pc['bottom'] ) ) {
			$add( $pc['bottom']['left']['file'] ?? null, sh_import_howbig_spec_bottom( (int) ( $pc['n'] ?? 0 ), 'left' ) );
			$add( $pc['bottom']['right']['file'] ?? null, sh_import_howbig_spec_bottom( (int) ( $pc['n'] ?? 0 ), 'right' ) );
			$add( $pc['bottom']['band']['file'] ?? null, sh_import_spec( 1120, 228 ) );
		}
	}
	$pg = $page( 'shared-histories' );
	foreach ( (array) ( $pg['postcards'] ?? array() ) as $c ) {
		$add( is_array( $c ) ? ( $c['image'] ?? null ) : null, sh_import_spec( 250, 354 ) );
	}
	return $out;
}

/**
 * A pages-1124 file value ("design/assets/pages-1124/<sub>/<file>") as a path under design/assets · '' when unsafe / not there.
 * Sub-folders = sh_import_pages1124_subdirs() (the same list deploy.sh accepts).
 *
 * @param mixed  $value Seed value.
 * @param string $dir   design/assets directory.
 */
function sh_import_pages1124_file( $value, string $dir ): string {
	$v    = is_string( $value ) ? trim( $value ) : '';
	$v    = str_starts_with( $v, 'design/assets/' ) ? substr( $v, strlen( 'design/assets/' ) ) : $v;
	$name = basename( $v );
	if ( ! in_array( dirname( $v ), sh_import_pages1124_subdirs(), true ) || '' === $name || '.' === $name[0] || ! preg_match( '/^[A-Za-z0-9._-]+$/', $name ) ) {
		return '';
	}
	return is_file( $dir . '/' . $v ) ? $v : '';
}

/** Folders under design/assets of the 2026-11-24 pages (deploy.sh accepts one file level under each). */
function sh_import_pages1124_subdirs(): array {
	return array( 'pages-1124/museums', 'pages-1124/passport', 'pages-1124/cardgame', 'pages-1124/cardgame/cards', 'pages-1124/howbig', 'pages-1124/sharedhist' );
}

/**
 * Bundle list (CLI · bundle-files.php): file under design/assets => box "WxH" (2× display) · missing = labels.
 *
 * @param array<string, mixed> $p   pages-1124.json.
 * @param string               $dir design/assets directory.
 * @return array{refs: array<string, string>, missing: string[]}
 */
function sh_import_1124_files( array $p, string $dir ): array {
	$out = array(
		'refs'    => array(),
		'missing' => array(),
	);
	foreach ( sh_import_1124_images( $p ) as $label => $im ) {
		$file = sh_import_d67_file( $im['value'], $dir );
		if ( '' === $file ) {
			$out['missing'][] = "1124 $label: {$im['value']}";
			continue;
		}
		$out['refs'][ $file ] = implode( 'x', sh_web_image_bundle_box( $im['spec'] ) );
	}
	// P-440: the images of the 6 new pages (step 2026-11-24-pages). One file with two uses: the larger box · no spec = as is.
	foreach ( sh_import_pages1124_images( $p ) as $im ) {
		$file = sh_import_pages1124_file( $im['value'], $dir );
		if ( '' === $file ) {
			$out['missing'][] = "1124 pages: {$im['value']}";
			continue;
		}
		$box = null === $im['spec'] ? '' : implode( 'x', sh_web_image_bundle_box( $im['spec'] ) );
		if ( isset( $out['refs'][ $file ] ) && ( '' === $out['refs'][ $file ] || '' === $box ) ) {
			$box = '';
		} elseif ( isset( $out['refs'][ $file ] ) ) {
			$a   = explode( 'x', $out['refs'][ $file ] );
			$b   = explode( 'x', $box );
			$box = max( (int) $a[0], (int) $b[0] ) . 'x' . max( (int) $a[1], (int) $b[1] );
		}
		$out['refs'][ $file ] = $box;
	}
	return $out;
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * pages-1124.json of the run (loaded once) · [] when the file is not there.
 *
 * @param array<string, mixed> $seed Seed files (may already hold "pages-1124").
 * @return array<string, mixed>
 */
function sh_import_1124_seed( array $seed ): array {
	if ( isset( $seed['pages-1124'] ) && is_array( $seed['pages-1124'] ) ) {
		return $seed['pages-1124'];
	}
	$path = sh_imp_config()['content'] . '/seed/pages-1124.json';
	return is_readable( $path ) ? sh_imp_json( $path ) : array();
}

/**
 * Import key of one image of sh_import_1124_images() ("asset:pages-1124/d67/<name without extension>") · '' = no file.
 *
 * @param array<string, mixed> $p     pages-1124.json.
 * @param string               $label Label in sh_import_1124_images().
 */
function sh_import_1124_image_key( array $p, string $label ): string {
	$im   = sh_import_1124_images( $p )[ $label ] ?? null;
	$file = null === $im ? '' : sh_import_d67_file( $im['value'], (string) sh_imp_config()['assets'] );
	return '' === $file ? '' : 'asset:' . substr( $file, 0, -strlen( (string) pathinfo( $file, PATHINFO_EXTENSION ) ) - 1 );
}

/**
 * Attachment of one image of sh_import_1124_images() (created once · key sh_import_1124_image_key()) · 0 = no file.
 *
 * @param array<string, mixed> $p     pages-1124.json.
 * @param string               $label Label in sh_import_1124_images().
 * @param string               $title Attachment title.
 */
function sh_import_1124_image( array $p, string $label, string $title ): int {
	$im  = sh_import_1124_images( $p )[ $label ] ?? null;
	$key = sh_import_1124_image_key( $p, $label );
	if ( null === $im || '' === $key ) {
		sh_imp_warn( 'seed asset without file: ' . ( null === $im ? $label : $im['value'] ) . " ($title)" );
		return 0;
	}
	$dir = (string) sh_imp_config()['assets'];
	return sh_imp_attachment( $dir . '/' . substr( $key, strlen( 'asset:' ) ) . '.' . pathinfo( (string) $im['value'], PATHINFO_EXTENSION ), $key, $title, array(), $im['spec'] );
}

/**
 * Replace one image field while it is the importer's old attachment. Returns false when the new attachment could not be
 * made (file missing). The new attachment is made only when it is written.
 *
 * @param string   $type  post|term.
 * @param int      $id    Post / term id.
 * @param string   $key   Meta key.
 * @param int      $old   Attachment the importer made from the old image (0 = not on this site).
 * @param int      $have  The new attachment when it already exists (0 = not yet).
 * @param callable $make  fn(): int — makes (or finds) the new attachment.
 * @param string   $label Report label (counter updated <label>).
 */
function sh_import_1124_swap( string $type, int $id, string $key, int $old, int $have, callable $make, string $label ): bool {
	$cur = absint( 'term' === $type ? get_term_meta( $id, $key, true ) : get_post_meta( $id, $key, true ) );
	if ( $cur && $cur === $have ) {
		return true; // Already the new image.
	}
	if ( ! $cur || ! $old || $cur !== $old ) {
		sh_imp_keep( "$type:$id $key (site value $cur is not the importer's old image · $label not applied)" );
		return true;
	}
	$att = (int) $make();
	if ( ! $att ) {
		return false;
	}
	sh_imp_meta( $type, $id, array( $key => $att ) );
	sh_imp_count( 'updated', $label );
	return true;
}

/**
 * Slot n (1..4) of an object's "Tiles in other trails" that holds $term · 0 = none.
 *
 * @param int $post Object id.
 * @param int $term Trail term id.
 */
function sh_import_1124_tile_slot( int $post, int $term ): int {
	for ( $n = 1; $n <= 4; $n++ ) {
		if ( $term && absint( get_post_meta( $post, "sh_trail_tile_{$n}_trail", true ) ) === $term ) {
			return $n;
		}
	}
	return 0;
}

/**
 * Slot n of an object's trail versions (sh_variant_<n>_trail) that holds $term · 0 = none.
 *
 * @param int $post Object id.
 * @param int $term Trail term id.
 */
function sh_import_1124_variant_slot( int $post, int $term ): int {
	for ( $n = 1; $n <= SH_VARIANT_SLOTS; $n++ ) {
		if ( $term && absint( get_post_meta( $post, "sh_variant_{$n}_trail", true ) ) === $term ) {
			return $n;
		}
	}
	return 0;
}

/**
 * Zone grid slots of zone-<z> that hold $post with tile trail $term (an empty tile trail counts only at $seed_slot).
 *
 * @param int $zone_id   Zone term id.
 * @param int $post      Object id.
 * @param int $term      Trail term id.
 * @param int $seed_slot Slot of the seed.
 * @return int[]
 */
function sh_import_1124_zone_slots( int $zone_id, int $post, int $term, int $seed_slot ): array {
	$out = array();
	for ( $n = 1; $n <= SH_ZONE_GRID_SLOTS; $n++ ) {
		if ( absint( get_term_meta( $zone_id, "sh_zone_tile_{$n}_object", true ) ) !== $post ) {
			continue;
		}
		$t = absint( get_term_meta( $zone_id, "sh_zone_tile_{$n}_trail", true ) );
		if ( $t === $term || ( ! $t && $n === $seed_slot ) ) {
			$out[] = $n;
		}
	}
	return $out;
}

/**
 * Hero video group (webm · hevc · has_alpha · poster) of an object ($prefix "sh_") or of a trail version ("sh_variant_<n>_")
 * → the manifest entry that replaces $old_key, only while the WebM field is still the attachment of $old_key.
 * Returns false when the new file is missing.
 *
 * @param int                  $post     Object id.
 * @param string               $prefix   Meta prefix.
 * @param array<string, mixed> $manifest Manifest.
 * @param string               $old_key  Manifest key of the file in use before.
 * @param array<string, mixed>|null $new_entry Entry to use (null = the one whose replaces_key is $old_key).
 * @param string               $title    Attachment title.
 * @param string               $label    Report label.
 */
function sh_import_1124_video( int $post, string $prefix, array $manifest, string $old_key, ?array $new_entry, string $title, string $label ): bool {
	$old_entry = sh_import_manifest_by_key_raw( $manifest, $old_key );
	$new_entry = null !== $new_entry ? $new_entry : sh_import_manifest_by_key( $manifest, $old_key );
	if ( null === $old_entry || null === $new_entry || $new_entry === $old_entry || empty( $old_entry['out'] ) || empty( $new_entry['out'] ) ) {
		sh_imp_warn( "manifest: no replacement for $old_key ($title)" );
		return false;
	}
	$key_of = static fn( string $p ): string => 'media:' . ( '' !== sh_import_media_rel( $p ) ? sh_import_media_rel( $p ) : basename( $p ) );
	$old    = sh_imp_find_attachment( $key_of( (string) $old_entry['out'] ) );
	$new    = sh_imp_find_attachment( $key_of( (string) $new_entry['out'] ) );
	$cur    = absint( get_post_meta( $post, $prefix . 'hero_video_webm', true ) );
	if ( $cur && $cur === $new ) {
		return true; // Already the new file (fresh import reads replaces_key / object_slug · done before).
	}
	if ( ! $cur || ! $old || $cur !== $old ) {
		sh_imp_keep( "object:$post {$prefix}hero_video_webm (site value $cur is not the importer's old video · $label not applied)" );
		return true;
	}
	$video = sh_imp_video( $new_entry, $title );
	if ( ! $video['webm'] ) {
		return false;
	}
	sh_imp_meta(
		'post',
		$post,
		array(
			$prefix . 'hero_video_webm'      => $video['webm'],
			$prefix . 'hero_video_hevc'      => $video['hevc'],
			$prefix . 'hero_video_has_alpha' => (bool) $video['has_alpha'],
			$prefix . 'hero_poster'          => $video['poster'],
		)
	);
	sh_imp_count( 'updated', $label );
	return true;
}

/**
 * D69: remove the Serpent (naga) version of flintlock-firearm (version slot · tile slot · term · trail order · Zone 3 slot)
 * and lay out Zone 3 as Figma (d67 D67-3 grid_after).
 *
 * @param array<string, mixed> $fix       d67 D67-3.
 * @param array<string, int>   $trail_ids slug => term id.
 */
function sh_import_1124_remove_variant( array $fix, array $trail_ids ): void {
	$slug  = isset( $fix['slug'] ) ? (string) $fix['slug'] : '';
	$trail = isset( $fix['trail_variant_to_delete'] ) ? (string) $fix['trail_variant_to_delete'] : '';
	$post  = '' !== $slug ? sh_imp_find_post( 'object', 'object:' . $slug ) : 0;
	$term  = $trail_ids[ $trail ] ?? 0;
	if ( ! $post || ! $term ) {
		return; // Not on this site.
	}
	$n = sh_import_1124_variant_slot( $post, $term );
	if ( $n ) {
		foreach ( sh_core_group_fields( 'object_variant' ) as $f ) {
			if ( str_starts_with( (string) $f['name'], "sh_variant_{$n}_" ) ) {
				delete_post_meta( $post, (string) $f['name'] );
			}
		}
		sh_imp_count( 'updated', 'd69_version_removed' );
	}
	$n = sh_import_1124_tile_slot( $post, $term );
	if ( $n ) {
		foreach ( array( 'trail', 'image', 'image_hover' ) as $k ) {
			delete_post_meta( $post, "sh_trail_tile_{$n}_{$k}" );
		}
		sh_imp_count( 'updated', 'd69_trail_tile_removed' );
	}
	if ( has_term( $term, 'trail', $post ) ) {
		wp_remove_object_terms( $post, $term, 'trail' );
		sh_imp_count( 'updated', 'd69_trail_term_removed' );
	}
	$order = get_term_meta( $term, 'sh_object_order', true );
	if ( is_array( $order ) && in_array( $post, array_map( 'intval', $order ), true ) ) {
		sh_imp_meta( 'term', $term, array( 'sh_object_order' => array_values( array_filter( array_map( 'intval', $order ), static fn( int $id ): bool => $id !== $post ) ) ) );
		sh_imp_count( 'updated', 'd69_trail_order' );
	}

	$zone = get_term_by( 'slug', 'zone-3', 'zone' );
	if ( ! $zone instanceof WP_Term ) {
		return;
	}
	$fields    = array( 'object', 'image', 'image_hover', 'trail' );
	$seed_slot = (int) ( $fix['zone3_slot_deleted']['order_old'] ?? 0 );
	foreach ( sh_import_1124_zone_slots( $zone->term_id, $post, $term, $seed_slot ) as $slot ) {
		foreach ( $fields as $k ) {
			delete_term_meta( $zone->term_id, "sh_zone_tile_{$slot}_{$k}" );
		}
		sh_imp_count( 'updated', 'd69_zone3_slot_removed' );
	}
	// Figma order after the removal: moves {order_new, slug, was_order} — only while every source slot holds its object and
	// every target slot is empty or a source of this move.
	$moves = array();
	foreach ( (array) ( $fix['grid_after']['changes'] ?? array() ) as $c ) {
		if ( is_array( $c ) && is_int( $c['order_new'] ?? null ) && is_int( $c['was_order'] ?? null ) && ! empty( $c['slug'] ) ) {
			$moves[] = $c;
		}
	}
	if ( ! $moves ) {
		return;
	}
	$sources = array_map( static fn( array $c ): int => (int) $c['was_order'], $moves );
	$get     = static fn( int $s, string $k ): int => absint( get_term_meta( $zone->term_id, "sh_zone_tile_{$s}_{$k}", true ) );
	$ready   = true;
	foreach ( $moves as $c ) {
		$want   = sh_imp_find_post( 'object', 'object:' . (string) $c['slug'] );
		$filled = array_filter( $fields, static fn( string $k ): bool => 0 !== $get( (int) $c['order_new'], $k ) );
		$ready  = $ready && $want && $get( (int) $c['was_order'], 'object' ) === $want && ( ! $filled || in_array( (int) $c['order_new'], $sources, true ) );
	}
	if ( ! $ready ) {
		$done = true;
		foreach ( $moves as $c ) {
			$want = sh_imp_find_post( 'object', 'object:' . (string) $c['slug'] );
			$done = $done && $want && $get( (int) $c['order_new'], 'object' ) === $want;
		}
		if ( ! $done ) {
			sh_imp_keep( 'zone:3 grid order after D69 (slots ' . implode( '/', $sources ) . ' do not hold the seed objects · not moved · an empty slot is skipped on the page)' );
		}
		return;
	}
	$snap = array();
	foreach ( $sources as $s ) {
		foreach ( $fields as $k ) {
			$snap[ $s ][ $k ] = $get( $s, $k );
		}
	}
	foreach ( $sources as $s ) {
		foreach ( $fields as $k ) {
			delete_term_meta( $zone->term_id, "sh_zone_tile_{$s}_{$k}" );
		}
	}
	foreach ( $moves as $c ) {
		sh_imp_meta( 'term', $zone->term_id, array_combine( array_map( static fn( string $k ): string => "sh_zone_tile_{$c['order_new']}_{$k}", $fields ), array_map( static fn( int $v ): ?int => $v ? $v : null, $snap[ (int) $c['was_order'] ] ) ) );
		sh_imp_count( 'updated', 'd69_zone3_slot_moved' );
	}
}

/**
 * Step 2026-11-24-fixes. Returns false when a new file was missing (the step runs again on the next import).
 *
 * @param array<string, mixed> $seed     Seed files.
 * @param array<string, mixed> $manifest Manifest.
 */
function sh_import_refresh_fixes_1124( array $seed, array $manifest ): bool {
	$p   = sh_import_1124_seed( $seed );
	$d67 = sh_import_d67( $p );
	if ( ! $d67 ) {
		sh_imp_warn( 'seed pages-1124.json without d67 fixes (step 2026-11-24-fixes)' );
		return false;
	}
	$ids = sh_imp_trail_ids();
	$ok  = true;

	// D67(1) Holy water vessel · naga hover (object tile slot + Zone 2 slot).
	$f = $d67['D67-1'] ?? array();
	$o = ! empty( $f['slug'] ) ? sh_imp_find_post( 'object', 'object:' . $f['slug'] ) : 0;
	$t = $ids[ (string) ( $f['trail'] ?? '' ) ] ?? 0;
	if ( $o && $t ) {
		$old = sh_import_zone_tile_find( (string) ( $f['hover_ref_old'] ?? '' ) );
		$key = sh_import_1124_image_key( $p, 'D67-1 hover' );
		$new = static fn(): int => sh_import_1124_image( $p, 'D67-1 hover', get_the_title( $o ) . ' tile hover (' . $f['trail'] . ')' );
		$n   = sh_import_1124_tile_slot( $o, $t );
		if ( $n ) {
			$ok = sh_import_1124_swap( 'post', $o, "sh_trail_tile_{$n}_image_hover", $old, '' !== $key ? sh_imp_find_attachment( $key ) : 0, $new, 'd67_tile_hover' ) && $ok;
		}
		$zone = get_term_by( 'slug', 'zone-' . (int) ( $f['zone'] ?? 0 ), 'zone' );
		foreach ( $zone instanceof WP_Term ? sh_import_1124_zone_slots( $zone->term_id, $o, $t, (int) ( $f['order'] ?? 0 ) ) : array() as $slot ) {
			$ok = sh_import_1124_swap( 'term', $zone->term_id, "sh_zone_tile_{$slot}_image_hover", $old, '' !== $key ? sh_imp_find_attachment( $key ) : 0, $new, 'd67_zone_tile_hover' ) && $ok;
		}
	}

	// D67(2) Sulang · rooster tile (object tile slot + Zone 3 slot) → the image of ref 7291ca4a (already the hornbill tile).
	$f = $d67['D67-2'] ?? array();
	$o = ! empty( $f['slug'] ) ? sh_imp_find_post( 'object', 'object:' . $f['slug'] ) : 0;
	$t = $ids[ (string) ( $f['trail'] ?? '' ) ] ?? 0;
	if ( $o && $t && ! empty( $f['tile_ref_new'] ) ) {
		$old = sh_import_zone_tile_find( (string) ( $f['tile_ref_old'] ?? '' ) );
		$new = static fn(): int => sh_import_zone_tile_attachment( (string) $f['tile_ref_new'], get_the_title( $o ) . ' tile', sh_import_spec_tile() );
		$n   = sh_import_1124_tile_slot( $o, $t );
		if ( $n ) {
			$ok = sh_import_1124_swap( 'post', $o, "sh_trail_tile_{$n}_image", $old, sh_import_zone_tile_find( (string) $f['tile_ref_new'] ), $new, 'd67_tile' ) && $ok;
		}
		$zone = get_term_by( 'slug', 'zone-' . (int) ( $f['zone'] ?? 0 ), 'zone' );
		foreach ( $zone instanceof WP_Term ? sh_import_1124_zone_slots( $zone->term_id, $o, $t, (int) ( $f['order'] ?? 0 ) ) : array() as $slot ) {
			$ok = sh_import_1124_swap( 'term', $zone->term_id, "sh_zone_tile_{$slot}_image", $old, sh_import_zone_tile_find( (string) $f['tile_ref_new'] ), $new, 'd67_zone_tile' ) && $ok;
		}
	}

	// D67(4) Sulang · rooster version video (manifest replaces_key) — the object's own (hornbill) hero is not touched.
	foreach ( (array) ( $manifest['files'] ?? array() ) as $e ) {
		if ( ! is_array( $e ) || empty( $e['replaces_key'] ) || ! empty( $e['object_slug'] ) || 'object-hero' !== ( $e['usage'] ?? '' ) ) {
			continue;
		}
		$old_key = (string) $e['replaces_key'];
		foreach ( sh_import_all_objects( $seed ) as $so ) {
			foreach ( sh_import_object_variants( $so ) as $vt => $ver ) {
				if ( empty( $ver['variant']['hero_video_src'] ) || 'drive-1117/' . $ver['variant']['hero_video_src'] !== $old_key ) {
					continue;
				}
				$o = sh_imp_find_post( 'object', 'object:' . $so['slug'] );
				$v = $o ? sh_import_1124_variant_slot( $o, $ids[ $vt ] ?? 0 ) : 0;
				if ( $v ) {
					$ok = sh_import_1124_video( $o, "sh_variant_{$v}_", $manifest, $old_key, null, get_the_title( $o ) . " ($vt)", 'd67_version_video' ) && $ok;
				}
			}
		}
	}

	// D67(5) object hero by object_slug (Buffalo-shaped water container) replacing an older entry.
	foreach ( (array) ( $manifest['files'] ?? array() ) as $e ) {
		if ( ! is_array( $e ) || empty( $e['replaces_key'] ) || empty( $e['object_slug'] ) || 'object-hero' !== ( $e['usage'] ?? '' ) ) {
			continue;
		}
		$o = sh_imp_find_post( 'object', 'object:' . $e['object_slug'] );
		if ( $o ) {
			$ok = sh_import_1124_video( $o, 'sh_', $manifest, (string) $e['replaces_key'], $e, get_the_title( $o ), 'd67_object_video' ) && $ok;
		}
	}

	// D67(6) Cannon with dragon motif · bottom image (new field: only while empty).
	$f = $d67['D67-6'] ?? array();
	$o = ! empty( $f['slug'] ) ? sh_imp_find_post( 'object', 'object:' . $f['slug'] ) : 0;
	if ( $o ) {
		$cur = absint( get_post_meta( $o, 'sh_detail_bottom_image', true ) );
		if ( ! $cur ) {
			$att = sh_import_1124_image( $p, 'D67-6 bottom', get_the_title( $o ) . ' bottom image' );
			if ( $att ) {
				// The sentence is part of the picture (seed text_in_image "…") → alt text of the attachment, only while empty.
				if ( preg_match( '/"([^"]+)"/', (string) ( $f['text_in_image'] ?? '' ), $alt ) && '' === (string) get_post_meta( $att, '_wp_attachment_image_alt', true ) ) {
					update_post_meta( $att, '_wp_attachment_image_alt', sanitize_text_field( $alt[1] ) );
				}
				sh_imp_meta( 'post', $o, array( 'sh_detail_bottom_image' => $att ) );
				sh_imp_count( 'updated', 'd67_bottom_image' );
			} else {
				$ok = false;
			}
		}
	}

	// D69 · flintlock-firearm Serpent version removed (as ordered).
	if ( isset( $d67['D67-3'] ) ) {
		sh_import_1124_remove_variant( $d67['D67-3'], $ids );
	}
	return $ok;
}

/**
 * Published page by path (0 = not on this site).
 *
 * @param string $path Page path.
 */
function sh_import_1124_page( string $path ): int {
	$page = '' !== $path ? get_page_by_path( $path, OBJECT, 'page' ) : null;
	return $page instanceof WP_Post && 'publish' === $page->post_status ? (int) $page->ID : 0;
}

/**
 * Step 2026-11-24-links. Returns false while a target page is not on the site (pages1124 not imported yet).
 *
 * @param array<string, mixed> $seed Seed files.
 */
function sh_import_refresh_links_1124( array $seed ): bool {
	$p       = sh_import_1124_seed( $seed );
	$missing = array();

	// Menu (D68(1)(2)): the importer made these items as custom links "#" (P-211) — only those become the page.
	$menu  = wp_get_nav_menu_object( 'Primary' );
	$items = $menu ? wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) : array();
	foreach ( SH_IMPORT_MENU_PAGES_1124 as $label => $path ) {
		$page = sh_import_1124_page( $path );
		foreach ( is_array( $items ) ? $items : array() as $it ) {
			if ( 0 !== strcasecmp( trim( wp_strip_all_tags( (string) $it->title ) ), $label ) ) {
				continue;
			}
			if ( 'post_type' === $it->type && (int) $it->object_id === $page && $page ) {
				continue; // Done before.
			}
			if ( 'custom' !== $it->type || '#' !== trim( (string) $it->url ) ) {
				sh_imp_keep( "menu Primary \"$label\" (link set in admin: {$it->url} · not changed)" );
				continue;
			}
			if ( ! $page ) {
				$missing[] = $path;
				continue;
			}
			$res = wp_update_nav_menu_item(
				$menu->term_id,
				(int) $it->ID,
				array(
					'menu-item-title'     => wp_slash( (string) $it->title ),
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $page,
					'menu-item-url'       => '',
					'menu-item-target'    => '',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => (int) get_post_field( 'menu_order', (int) $it->ID, 'raw' ),
					'menu-item-parent-id' => (int) $it->menu_item_parent,
				)
			);
			if ( is_wp_error( $res ) ) {
				throw new RuntimeException( 'menu item ' . $label . ': ' . $res->get_error_message() );
			}
			sh_imp_count( 'updated', 'menu_item_link' );
		}
	}

	// Zone 5 (D68(3)): cards 1–3 + History → the pages of the seed (zone5_home cards[].target · history_banner.target).
	$zone = get_term_by( 'slug', 'zone-5', 'zone' );
	if ( $zone instanceof WP_Term ) {
		$links = array();
		foreach ( (array) ( $p['zone5_home']['cards'] ?? array() ) as $c ) {
			if ( is_array( $c ) && ! empty( $c['target'] ) && isset( $c['n'] ) ) {
				$links[ 'sh_page_card_' . (int) $c['n'] . '_link' ] = array( (string) $c['target'], 'sh_page_card_' . (int) $c['n'] . '_soon' );
			}
		}
		if ( ! empty( $p['zone5_home']['history_banner']['target'] ) ) {
			// sh55 (owner 2026-11-25): page 5.5 is paused — while it is not on the site the History banner keeps the pre-D74 page.
			$hist = (string) $p['zone5_home']['history_banner']['target'];
			$links['sh_page_history_link'] = array( sh_import_1124_page( $hist ) ? $hist : 'shared-histories', '' );
		}
		foreach ( $links as $key => $l ) {
			list( $path, $soon ) = $l;
			$page = sh_import_1124_page( $path );
			$cur  = absint( get_term_meta( $zone->term_id, $key, true ) );
			if ( ! $page ) {
				$missing[] = $path;
				continue;
			}
			if ( ! $cur ) {
				sh_imp_meta( 'term', $zone->term_id, array( $key => $page ) );
				sh_imp_count( 'updated', 'zone5_link' );
				$cur = $page;
			} elseif ( $cur !== $page ) {
				sh_imp_keep( "zone:5 $key (admin value $cur · page $path $page)" );
			}
			if ( '' !== $soon && $cur === $page && (bool) get_term_meta( $zone->term_id, $soon, true ) ) {
				sh_imp_meta( 'term', $zone->term_id, array( $soon => false ) );
				sh_imp_count( 'updated', 'zone5_soon_off' );
			}
		}
	}
	foreach ( array_unique( $missing ) as $path ) {
		sh_imp_count( 'skipped', 'page_not_yet:' . $path );
	}
	return ! $missing;
}

/**
 * Run one step of this file. Returns true when done.
 *
 * @param string               $step     Step id.
 * @param array<string, mixed> $seed     Seed files.
 * @param array<string, mixed> $manifest Manifest.
 */
function sh_import_refresh_2026_11_24( string $step, array $seed, array $manifest ): bool {
	if ( '2026-11-24-fixes' === $step ) {
		return sh_import_refresh_fixes_1124( $seed, $manifest );
	}
	if ( '2026-11-24-links' === $step ) {
		return sh_import_refresh_links_1124( $seed );
	}
	return true;
}
