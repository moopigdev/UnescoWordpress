<?php
/**
 * Importer: one-time refresh steps for sites imported by an older importer.
 *
 * Mode "missing" never rewrites existing entities, so a value the importer itself got wrong would stay wrong
 * forever. A refresh step fixes exactly the listed fields, once per site (ids kept in option
 * sh_import_refresh_done), and only where the admin has not chosen something else:
 *   a field is rewritten only when it is empty or still points to an attachment the importer created
 *   (has _sh_import_key). A file the admin uploaded/picked from the media library is never replaced.
 * Mode "overwrite" already rewrites the fields — only the file part of a step runs (attachments are never re-copied).
 * Step 2026-10-28-layout-refs has its own rule (text values, not attachments — see sh_import_refresh_layout_refs())
 * and is recorded as done only when nothing is left unresolved (a run without the crop files retries next time).
 * Step 2026-11-11-line-art writes only empty fields (sh_import_refresh_line_art()) · done only when no file is missing.
 * Step 2026-11-11-reflection replaces text only while it is byte-for-byte an older seed text (sh_import_refresh_reflection()).
 * Step 2026-11-11-timeline-images (sh_import_refresh_timeline_images()): sh_thumbnail only while it is still the exact
 * attachment an older import put there · sh_below_image only while empty · done only when no file is missing.
 * Step 2026-11-11-timeline-swap (sh_import_refresh_timeline_swap()): cards 1·7·9 only while every image field is still
 * the imported image of that card (before or after D45) · an admin's own image = card skipped + warning.
 * Steps 2026-11-17-* (refresh-2026-11-17.php): add only what is missing (new objects · empty fields · About menu item).
 * Step 2026-11-18-elephant-text (refresh-2026-11-18.php): elephant object title / caption + 2 timeline card names → new Figma text only while the importer's value.
 * Step 2026-11-18-home-hero (refresh-2026-11-18.php): Home hero image → Figma 88d09cb8 only while the importer's attachment of the old image.
 * Step 2026-11-18-zone4-slides (slides.php · D62): the 16 animals' slides (timeline_item key timeline:<trail>:<n>) + Reflection of each trail — creates what is missing, fills only empty fields, never touches the elephant.
 * Step 2026-11-19-badau-card (refresh-2026-11-19.php · slidecard-1119): Hornbill 7 card image → the bake of the rotated Figma image only while the importer's (blank) attachment of the old baker.
 * Step 2026-11-25-d70 (refresh-2026-11-25.php · core1125 · D70): see that file (Museums VISUALIZERS block + logo slot · Garuda sh_detail_layout / sh_detail_top_image — only while the importer's value / empty, else kept_admin).
 * Step 2026-11-25-howbig (refresh-2026-11-25-howbig.php · typo1125 · D72 · D73): How BIG piece 3 hidden · carousel pictures 213×146 · piece 2 lower pictures · Card-and-Art Game banner — only while the importer's old value / empty, else kept_admin.
 * Step 2026-11-25-typo (refresh-2026-11-25.php · D71): Zone 5 link labels "dowload…" / "Dowload" → "download…" / "Download" — only while exactly the importer's old typo, else kept_admin.
 * Steps 2026-11-24-fixes / 2026-11-24-links (refresh-2026-11-24.php · core1124 · D67 · D68 · D69): see that file (fixes only while the importer's value · D69 removal as ordered · links wait for the new pages).
 * Steps 2026-11-25-d74 / 2026-11-25-d75 (refresh-2026-11-25-sh55.php · sh55): see that file (5.4 title · Zone 5 card 4 · Dragon incense tray hero — only while the importer's value, else kept_admin).
 * Step 2026-11-26-sh55 (refresh-2026-11-26-sh55.php · sh55p · D76): page 5.5 + 24 PDFs + Zone 5 History banner → 5.5 (only while it is /shared-histories/, else kept_admin).
 * Step 2026-11-26-text (refresh-2026-11-26-text.php · text5152 · D78): pages 5.1 / 5.2 real text + 5.2 heading — only while the importer's Lorem / empty heading, else kept_admin.
 * Step 2026-11-26-garuda (refresh-2026-11-26-garuda.php · garuda79 · D79): Garuda detail sh_detail_layout photo_top → default — only while it is photo_top, else kept_admin.
 * Step 2026-11-26-trailvideo (refresh-2026-11-26-trailvideo.php · trailvideo · D80): trail page video (Garuda) → term fields sh_trail_video / sh_trail_video_poster — only while empty, else kept_admin.
 * Step 2026-12-02-horse (refresh-2026-12-02-horse.php · horse4 · D82): Zone 4 Horse slide 5 created (card image + 3 steps) + Nang Talung 5→6 / Cake Molds 6→7 only where the importer's order — else kept_admin.
 * Step 2026-12-15-events (refresh-2026-12-15-events.php · events · D83): Events and Activities page + 4 starting event categories + menu Primary "Events and Activities" `#` → the page (only while it is still `#`, else kept_admin) · no event is created.
 * Step 2026-12-02-serow (refresh-2026-12-02-serow.php · serow · D81): Sumatran serow published (only the importer's untouched draft) + fields + Buffalo trail 6th + Zone 1 slot 8 link — only where the importer's value, else kept_admin.
 * Re-run a step on purpose: SH_IMPORT_REFRESH=<id>[,<id>] (or "all").
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/refresh-2026-11.php'; // Figma 2026-11-11 round (core-hzd): own rules, see that file.
require_once __DIR__ . '/refresh-2026-11-17.php'; // 2026-11-17 round (core-1117): add what is missing, never overwrite.
require_once __DIR__ . '/refresh-2026-11-18.php'; // 2026-11-18 round (elephanttext-1118 · D61): elephant text only while it is the importer's value.
require_once __DIR__ . '/refresh-2026-11-19.php'; // 2026-11-19 round (slidecard-1119): the blank Hornbill 7 card image, only while it is the importer's.
require_once __DIR__ . '/content-2026-11-24-pages.php'; // 2026-11-24 round (pages1124 · D68): the 6 new pages, fills only empty fields.
require_once __DIR__ . '/refresh-2026-11-24.php'; // 2026-11-24 round (core1124 · D67 · D68 · D69): image/WebM fixes · Serpent flintlock removed · links to the new pages.
require_once __DIR__ . '/refresh-2026-11-25-howbig.php'; // 2026-11-25 round (typo1125 · D72 · D73): How BIG carousel / piece 3 / piece 2 · Card-and-Art Game banner.
require_once __DIR__ . '/refresh-2026-11-25.php'; // 2026-11-25 round (core1125 · D70): Museums VISUALIZERS + National Museum Bangkok logo · Garuda detail layout photo_top.
require_once __DIR__ . '/refresh-2026-11-25-sh55.php'; // 2026-11-25 round (sh55 · D74(1)(10) · D75): page 5.4 title · Zone 5 card 4 · Dragon incense tray hero.
require_once __DIR__ . '/refresh-2026-11-26-sh55.php'; // 2026-11-26 round (sh55p · D76): page 5.5 Understanding Shared Histories + 24 PDFs + Zone 5 History banner.
require_once __DIR__ . '/refresh-2026-11-26-text.php'; // 2026-11-26 round (text5152 · D78): pages 5.1 / 5.2 real text instead of Lorem + 5.2 on-page heading.
require_once __DIR__ . '/refresh-2026-11-26-garuda.php'; // 2026-11-26 round (garuda79 · D79): Garuda detail layout photo_top → default.
require_once __DIR__ . '/refresh-2026-11-26-trailvideo.php'; // 2026-11-26 round (trailvideo · D80): trail page video fields (Garuda).
require_once __DIR__ . '/refresh-2026-12-02-serow.php'; // 2026-12-02 round (serow · D81): Sumatran serow published + Buffalo trail 6th + Zone 1 slot 8 link.
require_once __DIR__ . '/refresh-2026-12-02-horse.php'; // 2026-12-02 round (horse4 · D82): Zone 4 Horse slide 5 + order of 6 / 7.
require_once __DIR__ . '/refresh-2026-12-15-events.php'; // 2026-12-15 round (events · D83): Events and Activities page + starting categories + menu link.
// slides.php (zone4slides-1118 · D62) is loaded by import.php: sh_import_refresh_steps_slides() · sh_import_refresh_slides().

/**
 * Steps in order: id => what it fixes.
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps(): array {
	return sh_import_refresh_steps_2026_11() + array(
		// core-import-refresh 2026-10-27: hero by manifest object_slug (+ still) · ICC → sRGB · intro map 39907d2c (P-150).
		'2026-10-27-media'           => 'object hero (manifest object_slug) · Home trails video · intro map · ICC to sRGB',
		// deploy-crops 2026-10-28: production import ran without the design-dev crop files (not in the deploy bundle).
		'2026-10-28-layout-refs'     => 'object sh_layout *_ref still the seed file name → attachment id',
		// timeline-lineart 2026-11-11: new field sh_line_art (D35/D36) on sites whose cards were imported without it.
		'2026-11-11-line-art'        => 'timeline_item sh_line_art from seed line_art_ref, only where still empty',
		// timeline-lineart (D34) 2026-11-11: Reflection text = Figma 3103:1378 (seed changed from the hidden 1232:1817 text).
		'2026-11-11-reflection'      => 'Timeline page reflection title/body → seed text, only where still the text an older import wrote',
		// timeline-d39 2026-11-11 (D39/D41): cards 5/7 new image on the line · new field sh_below_image (cards 1·7·9).
		'2026-11-11-timeline-images' => 'timeline_item sh_thumbnail cards 5/7 (only while still the old imported file) · sh_below_image from seed below_ref (only where empty)',
		// timeline-swap 2026-11-11 (D45): cards 1·7·9 swap the image on the line (+ mini-map) and the one under the line.
		'2026-11-11-timeline-swap'   => 'timeline_item cards 1·7·9 on/under the line swapped (only while every field is still the imported image of that card)',
	) + sh_import_refresh_steps_2026_11_17() + sh_import_refresh_steps_2026_11_18() + sh_import_refresh_steps_slides() + sh_import_refresh_steps_2026_11_19() + sh_import_refresh_steps_pages_1124() + sh_import_refresh_steps_2026_11_24() + sh_import_refresh_steps_2026_11_25() + sh_import_refresh_steps_2026_11_25_howbig() + sh_import_refresh_steps_sh55() + sh_import_refresh_steps_sh55_pv() + sh_import_refresh_steps_text_1126() + sh_import_refresh_steps_garuda_1126() + sh_import_refresh_steps_trailvideo_1126() + sh_import_refresh_steps_serow_1202() + sh_import_refresh_steps_horse_1202() + sh_import_refresh_steps_events_1215();
}

/**
 * True when $id is 0/empty or an attachment made by the importer (safe to replace).
 *
 * @param mixed $id Current meta value.
 */
function sh_imp_replaceable( $id ): bool {
	$id = absint( $id );
	return 0 === $id || ( 'attachment' === get_post_type( $id ) && '' !== (string) get_post_meta( $id, '_sh_import_key', true ) );
}

/**
 * Write $fields (meta => value) of post $post_id where sh_imp_replaceable(); booleans follow $lead.
 *
 * @param int                  $post_id Post.
 * @param array<string, mixed> $fields  New values (attachment ids; bool = flag that follows $lead).
 * @param string               $lead    Field whose change also writes the boolean flags.
 * @param string               $kind    Counter name.
 */
function sh_imp_refresh_fields( int $post_id, array $fields, string $lead, string $kind ): void {
	$write = array();
	foreach ( $fields as $key => $value ) {
		if ( is_bool( $value ) || null === $value ) {
			continue;
		}
		$cur = get_post_meta( $post_id, $key, true );
		if ( absint( $cur ) !== (int) $value && sh_imp_replaceable( $cur ) ) {
			$write[ $key ] = (int) $value;
		}
	}
	if ( ! $write ) {
		return;
	}
	if ( isset( $write[ $lead ] ) ) {
		foreach ( $fields as $key => $value ) {
			if ( is_bool( $value ) ) {
				$write[ $key ] = $value;
			}
		}
	}
	sh_imp_meta( 'post', $post_id, $write );
	sh_imp_count( 'updated', $kind );
}

/**
 * Step 2026-10-27-media.
 *
 * @param array<string, mixed>                    $seed     Seed files.
 * @param array<string, mixed>                    $map      image-map.json.
 * @param array<string, mixed>                    $manifest media manifest.
 * @param array<string, int>                      $objects  slug => post id.
 * @param array<string, array{id:int,write:bool}> $pages    Pages.
 * @param bool                                    $fields   false = files only (mode overwrite wrote the fields).
 */
function sh_import_refresh_media( array $seed, array $map, array $manifest, array $objects, array $pages, bool $fields ): void {
	// ICC → sRGB on files the importer already copied (new copies are normalised in sh_imp_attachment()).
	sh_imp_find_attachment( '' ); // Warm the key cache.
	$s = sh_imp_state();
	foreach ( $s['att'] as $key => $att ) {
		$file = get_attached_file( $att );
		if ( ! str_starts_with( (string) $key, 'asset:' ) || ! is_string( $file ) || ! sh_imp_icc_normalize( $file, (string) get_post_mime_type( $att ) ) ) {
			continue;
		}
		$meta = wp_get_attachment_metadata( $att );
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) ) { // Sub-sizes were cut from the old file → redo them.
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
		}
		sh_imp_count( 'updated', 'icc_to_srgb' );
	}
	if ( ! $fields ) {
		return;
	}

	foreach ( sh_import_scope_objects( $seed ) as $o ) {
		$id = isset( $objects[ $o['slug'] ] ) ? (int) $objects[ $o['slug'] ] : 0;
		// The video group (webm · hevc · poster · has_alpha) belongs together: an admin's own WebM keeps the whole group.
		$video_ok = $id && sh_imp_replaceable( get_post_meta( $id, 'sh_hero_video_webm', true ) );
		if ( ! $id || ( ! $video_ok && ! sh_imp_replaceable( get_post_meta( $id, 'sh_hero_image', true ) ) ) ) {
			continue; // Nothing the importer may touch: do not even create attachments.
		}
		$hero = sh_import_object_hero( $manifest, $map, $o );
		if ( ! $video_ok ) {
			$hero = array( 'sh_hero_image' => $hero['sh_hero_image'] );
		}
		sh_imp_refresh_fields( $id, $hero, 'sh_hero_video_webm', 'object_hero' );
	}

	$front = $pages['front']['id'];
	if ( $front && sh_imp_replaceable( get_post_meta( $front, 'sh_home_trails_video_webm', true ) ) ) {
		$video = sh_imp_home_trails_video( $manifest );
		sh_imp_refresh_fields(
			$front,
			array(
				'sh_home_trails_video_webm'   => $video['webm'],
				'sh_home_trails_video_poster' => $video['poster'],
			),
			'sh_home_trails_video_webm',
			'home_trails_video'
		);
	}

	$intro = $pages['intro']['id'];
	if ( $intro && sh_imp_replaceable( get_post_meta( $intro, 'sh_intro_map_image', true ) ) ) {
		sh_imp_refresh_fields( $intro, array( 'sh_intro_map_image' => sh_imp_image( $map, $map['pages']['intro']['map_image'], 'Map of Southeast Asia' ) ), 'sh_intro_map_image', 'intro_map' );
	}
}

/**
 * Value at $path inside $data (null = no such path).
 *
 * @param mixed                  $data Decoded JSON.
 * @param array<int, int|string> $path Keys.
 * @return mixed
 */
function sh_imp_path_get( $data, array $path ) {
	foreach ( $path as $k ) {
		if ( ! is_array( $data ) || ! array_key_exists( $k, $data ) ) {
			return null;
		}
		$data = $data[ $k ];
	}
	return $data;
}

/**
 * Set the value at an existing $path inside $data.
 *
 * @param array<int|string, mixed> $data  Decoded JSON (by reference).
 * @param array<int, int|string>   $path  Keys (must exist — check with sh_imp_path_get() first).
 * @param mixed                    $value New value.
 */
function sh_imp_path_set( array &$data, array $path, $value ): void {
	$node = &$data;
	foreach ( $path as $k ) {
		$node = &$node[ $k ];
	}
	$node = $value;
	unset( $node );
}

/**
 * Step 2026-10-28-layout-refs: an object whose sh_layout still holds a seed "*_ref" value as text (the import had no
 * file for it) gets the attachment id now that the file is there. Only a value that is exactly the seed text at the
 * same place (same key path in the Final frame style) is touched — anything an admin changed (other text · an id ·
 * a removed/moved key · invalid JSON) stays as it is, and the rest of the layout JSON is kept as stored.
 * Runs in every mode: overwrite already writes ids for files that exist, so it only finds what is still missing.
 *
 * @param array<string, mixed> $seed    Seed files.
 * @param array<string, mixed> $map     image-map.json.
 * @param array<string, int>   $objects slug => post id.
 * @return int Values still text because the file is missing (each one is also an import warning).
 */
function sh_import_refresh_layout_refs( array $seed, array $map, array $objects ): int {
	$left = 0;
	foreach ( sh_import_scope_objects( $seed ) as $o ) {
		$id     = isset( $objects[ $o['slug'] ] ) ? (int) $objects[ $o['slug'] ] : 0;
		$layout = $id ? json_decode( (string) get_post_meta( $id, 'sh_layout', true ), true ) : null;
		if ( ! is_array( $layout ) ) {
			continue;
		}
		$changed = 0;
		foreach ( sh_import_style_refs( (array) sh_import_final_frame( $o )['style'] ) as $ref ) {
			list( $path, $value ) = $ref;
			if ( sh_imp_path_get( $layout, $path ) !== $value ) {
				continue; // Already an id, or changed by an admin.
			}
			$att = sh_imp_asset_ref( $map, $value, (string) $o['title'] . ' ' . substr( (string) end( $path ), 0, -4 ) );
			if ( ! $att ) {
				++$left;
				continue;
			}
			sh_imp_path_set( $layout, $path, $att );
			++$changed;
			sh_imp_count( 'updated', 'layout_ref' );
		}
		if ( $changed ) {
			sh_imp_meta( 'post', $id, array( 'sh_layout' => (string) wp_json_encode( $layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
			sh_imp_count( 'updated', 'object_layout' );
		}
	}
	return $left;
}

/**
 * Step 2026-11-11-line-art (D35/D36): each timeline card that exists (import key timeline:elephant:<card_order>) and has
 * a seed "line_art_ref" gets sh_line_art — only while the field is still empty. Any value already there (an admin's
 * own line art, or one written by the import) is kept. Runs in every mode; nothing is created except the attachment.
 *
 * @param array<string, mixed> $seed Seed files.
 * @param array<string, mixed> $map  image-map.json.
 * @return int Cards still without line art because the file is missing (each one is also an import warning).
 */
function sh_import_refresh_line_art( array $seed, array $map ): int {
	$left = 0;
	foreach ( (array) $seed['timeline-elephant']['items'] as $it ) {
		$value = isset( $it['line_art_ref'] ) && is_string( $it['line_art_ref'] ) ? $it['line_art_ref'] : '';
		$id    = '' !== $value ? sh_imp_find_post( 'timeline_item', 'timeline:elephant:' . (int) $it['card_order'] ) : 0;
		if ( ! $id || 0 !== absint( get_post_meta( $id, 'sh_line_art', true ) ) ) {
			continue;
		}
		$att = sh_imp_line_art( $map, $value, (string) $it['title'] . ' line art' );
		if ( ! $att ) {
			++$left;
			continue;
		}
		sh_imp_meta( 'post', $id, array( 'sh_line_art' => $att ) );
		sh_imp_count( 'updated', 'timeline_line_art' );
	}
	return $left;
}

/**
 * Step 2026-11-11-timeline-images (D39/D41) on cards that exist (import key timeline:elephant:<card_order>):
 *  - sh_thumbnail → image-map timeline_items.<n>.all[0] only while the field still holds the very attachment an older
 *    import made from the old Figma image of that card (import key asset:<old ref> below · image-map before 2026-11-11).
 *    Anything else (an admin's upload, another library image, empty) is kept.
 *  - sh_below_image → seed below_ref only while the field is still empty.
 * Runs in every mode (overwrite already wrote the new values, so nothing matches). Nothing is created except attachments.
 *
 * @param array<string, mixed> $seed Seed files.
 * @param array<string, mixed> $map  image-map.json.
 * @return int Values still not written because the file is missing (each one is also an import warning).
 */
function sh_import_refresh_timeline_images( array $seed, array $map ): int {
	$old  = array(
		5 => '5d9931b48643cf08792e1b307c1574625677ddff', // Figma 1232:1738 (2026-10-27) → cba74a7d (3160:1508).
		7 => '867b28338953f22209122a9fa9dcbb76a2c2bd5c', // Figma 1232:1752 (2026-10-27) → 621646b5 (3103:1181).
	);
	$left = 0;
	foreach ( (array) $seed['timeline-elephant']['items'] as $it ) {
		$n  = (int) $it['card_order'];
		$id = sh_imp_find_post( 'timeline_item', 'timeline:elephant:' . $n );
		if ( ! $id ) {
			continue;
		}
		$new = isset( $map['timeline_items'][ (string) $n ]['all'][0] ) ? (string) $map['timeline_items'][ (string) $n ]['all'][0] : '';
		$cur = absint( get_post_meta( $id, 'sh_thumbnail', true ) );
		if ( isset( $old[ $n ] ) && '' !== $new && $new !== $old[ $n ] && $cur && 'asset:' . $old[ $n ] === (string) get_post_meta( $cur, '_sh_import_key', true ) ) {
			$att = sh_imp_image( $map, $new, (string) $it['title'] . ' card' );
			if ( $att ) {
				sh_imp_meta( 'post', $id, array( 'sh_thumbnail' => $att ) );
				sh_imp_count( 'updated', 'timeline_thumbnail' );
			} else {
				++$left;
			}
		}
		$below = sh_import_timeline_below_refs( $it, $map ); // D45: image-map timeline_items.<n>.below first, else seed below_ref.
		$below = isset( $below['sh_below_image'] ) ? $below['sh_below_image'] : '';
		if ( '' !== $below && 0 === absint( get_post_meta( $id, 'sh_below_image', true ) ) ) {
			$att = sh_imp_below_image( $map, $below, (string) $it['title'] . ' under the line' );
			if ( $att ) {
				sh_imp_meta( 'post', $id, array( 'sh_below_image' => $att ) );
				sh_imp_count( 'updated', 'timeline_below_image' );
			} else {
				++$left;
			}
		}
	}
	return $left;
}

/**
 * Step 2026-11-11-timeline-swap (D45 · owner looked at the live site): cards 1·7·9 swap the image on the line (and the
 * mini-map: sh_thumbnail + _2) with the one under the line (sh_below_image + _2). Target = what the import writes now:
 * on the line = image-map timeline_items.<n>.all · under the line = sh_import_timeline_below_refs().
 * A card is written only while EACH of its four fields is still the imported image of that card — the value before D45
 * ($before below, = image-map/seed up to afcc861) or already the target (attachment import key asset:<ref>; empty where
 * that state is empty). Any other value (an admin's upload, another library image, a cleared field) = the whole card is
 * left alone + an import warning. Cards already at the target are not touched (idempotent).
 *
 * @param array<string, mixed> $seed Seed files.
 * @param array<string, mixed> $map  image-map.json.
 * @return int Cards not written because a file is missing (each one is also an import warning).
 */
function sh_import_refresh_timeline_swap( array $seed, array $map ): int {
	$before = array( // field => ref before D45 ('' = empty).
		1 => array( 'sh_thumbnail' => '4953122e17ae97232adf69a47ba5ed1405c8d733', 'sh_thumbnail_2' => '', 'sh_below_image' => 'bbc1e1610db71dacfc7e7d1e6a09f168415c3d18', 'sh_below_image_2' => '' ),
		7 => array( 'sh_thumbnail' => '621646b5dd0382559f9cf7e9b2f8bf0620ac698e', 'sh_thumbnail_2' => '', 'sh_below_image' => '555d365bf27bf74e903854746e2a422bc3049d3d', 'sh_below_image_2' => '' ),
		9 => array( 'sh_thumbnail' => 'b1ba8a8a18498389fb9a9f257d957ec6516fcc99', 'sh_thumbnail_2' => '1c3aa3a10055d34a499058cb6d74a29c814cfa42', 'sh_below_image' => '1c0fc05b6641353a96a7a1af354072eab2433e69', 'sh_below_image_2' => '' ),
	);
	$key_of = static function ( string $ref ): string { // Import key of the attachment made from a ref / file name.
		$ref = basename( $ref );
		$ext = (string) pathinfo( $ref, PATHINFO_EXTENSION );
		return 'asset:' . ( in_array( strtolower( $ext ), array( 'png', 'jpg', 'jpeg', 'webp' ), true ) ? substr( $ref, 0, -strlen( $ext ) - 1 ) : $ref );
	};
	$left = 0;
	foreach ( (array) $seed['timeline-elephant']['items'] as $it ) {
		$n  = (int) $it['card_order'];
		$id = isset( $before[ $n ] ) ? sh_imp_find_post( 'timeline_item', 'timeline:elephant:' . $n ) : 0;
		if ( ! $id ) {
			continue;
		}
		$top    = isset( $map['timeline_items'][ (string) $n ]['all'] ) ? array_values( (array) $map['timeline_items'][ (string) $n ]['all'] ) : array();
		$below  = sh_import_timeline_below_refs( $it, $map );
		$target = array(
			'sh_thumbnail'     => isset( $top[0] ) ? (string) $top[0] : '',
			'sh_thumbnail_2'   => isset( $top[1] ) ? (string) $top[1] : '',
			'sh_below_image'   => isset( $below['sh_below_image'] ) ? $below['sh_below_image'] : '',
			'sh_below_image_2' => isset( $below['sh_below_image_2'] ) ? $below['sh_below_image_2'] : '',
		);
		$at_target = true;
		$changed   = '';
		foreach ( $target as $field => $ref ) {
			$cur = absint( get_post_meta( $id, $field, true ) );
			$key = $cur && 'attachment' === get_post_type( $cur ) ? (string) get_post_meta( $cur, '_sh_import_key', true ) : '';
			$key = $cur && '' === $key ? '-' : $key; // Not made by the import (admin upload / not an attachment) = never ''.
			$ok  = array( '' === $before[ $n ][ $field ] ? '' : $key_of( $before[ $n ][ $field ] ), '' === $ref ? '' : $key_of( $ref ) );
			if ( ! in_array( $key, $ok, true ) ) {
				$changed = '' === $changed ? $field : $changed;
			}
			$at_target = $at_target && $key === $ok[1];
		}
		if ( $at_target ) {
			continue;
		}
		if ( '' !== $changed ) {
			sh_imp_warn( 'timeline-swap (D45) card ' . $n . ' skipped: ' . $changed . ' is not the imported image of this card (changed in admin) — nothing written' );
			sh_imp_count( 'skipped', 'timeline_swap' );
			continue;
		}
		$att = array();
		foreach ( $target as $field => $ref ) {
			if ( '' === $ref ) {
				$att[ $field ] = 0;
				continue;
			}
			$title         = (string) $it['title'] . ( 0 === strpos( $field, 'sh_thumbnail' ) ? ' card' : ' under the line' ) . ( '_2' === substr( $field, -2 ) ? ' 2' : '' );
			$att[ $field ] = 0 === strpos( $field, 'sh_thumbnail' ) ? (int) sh_imp_image( $map, $ref, $title ) : sh_imp_below_image( $map, $ref, $title );
			if ( ! $att[ $field ] ) {
				$att = array();
				break;
			}
		}
		if ( ! $att ) {
			++$left;
			continue;
		}
		sh_imp_meta( 'post', $id, $att );
		sh_imp_count( 'updated', 'timeline_swap' );
	}
	return $left;
}

/**
 * Step 2026-11-11-reflection (D34): the Timeline page's reflection fields get the current seed text — only while the
 * stored value is exactly a text an older import wrote (sha256 below = every earlier seed value: git history of
 * content/seed/timeline-elephant.json up to 07ed0b5). Anything an admin edited (even one character) stays.
 * Runs in every mode (overwrite already writes the seed text, so the hashes no longer match).
 *
 * @param array<string, mixed>                    $seed  Seed files.
 * @param array<string, array{id:int,write:bool}> $pages Pages.
 */
function sh_import_refresh_reflection( array $seed, array $pages ): void {
	$old  = array(
		'sh_timeline_reflection_title' => array( '7538c2135b030e4e91c01e4952055324c62e0182b94d2d0bf0c272f7f55e2373' ), // "Reflection".
		'sh_timeline_reflection_body'  => array( '35e41fa73aa8a2e0ecf6a6411371c7ab2f1e6a73fecd5d1db2c39b0a8fd9fcb2' ), // 1232:1817 · 4 paragraphs.
	);
	$new  = array(
		'sh_timeline_reflection_title' => (string) $seed['timeline-elephant']['reflection']['title'],
		'sh_timeline_reflection_body'  => (string) $seed['timeline-elephant']['reflection']['body'],
	);
	$page = isset( $pages['timeline']['id'] ) ? (int) $pages['timeline']['id'] : 0;
	if ( ! $page ) {
		return;
	}
	foreach ( $new as $key => $value ) {
		$cur = get_post_meta( $page, $key, true );
		if ( is_string( $cur ) && $cur !== $value && in_array( hash( 'sha256', $cur ), $old[ $key ], true ) ) {
			sh_imp_meta( 'post', $page, array( $key => $value ) );
			sh_imp_count( 'updated', 'timeline_reflection' );
		}
	}
}

/**
 * Run the refresh steps not yet applied on this site. Returns the ids run now.
 *
 * @param array<string, mixed>                    $seed     Seed files.
 * @param array<string, mixed>                    $map      image-map.json.
 * @param array<string, mixed>                    $manifest media manifest.
 * @param array<string, int>                      $objects  slug => post id.
 * @param array<string, array{id:int,write:bool}> $pages    Pages.
 * @return string[]
 */
function sh_import_refresh( array $seed, array $map, array $manifest, array $objects, array $pages ): array {
	$cfg   = sh_imp_config();
	$done  = get_option( 'sh_import_refresh_done', array() );
	$done  = is_array( $done ) ? $done : array();
	$force = array_filter( array_map( 'trim', explode( ',', (string) ( defined( 'SH_IMPORT_REFRESH' ) ? constant( 'SH_IMPORT_REFRESH' ) : getenv( 'SH_IMPORT_REFRESH' ) ) ) ) );
	$ran   = array();
	foreach ( array_keys( sh_import_refresh_steps() ) as $step ) {
		if ( isset( $done[ $step ] ) && ! in_array( $step, $force, true ) && ! in_array( 'all', $force, true ) ) {
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_17() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_17( $step, $seed, $map, $manifest, $pages ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // Files still missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_18() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_18( $step, $seed, $map, $pages ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // New file missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_19() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_19( $step, $seed ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // New file missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_pages_1124() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_pages_1124( $step, $seed ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file was missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_24() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_24( $step, $seed, $manifest ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file / a new page is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_25() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_25( $step, $seed ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file / the page / the object is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11_25_howbig() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11_25_howbig( $step ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file / a page is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_sh55() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_sh55( $step, $manifest ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // The page / object / a file is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_sh55_pv() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_sh55_pv( $step, $manifest ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file / the page / the Zone 5 term is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_text_1126() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_text_1126( $step ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A page is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_garuda_1126() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_garuda_1126( $step ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // The object is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_trailvideo_1126() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_trailvideo_1126( $step, $manifest ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // The trail / a file is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_serow_1202() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_serow_1202( $step, $seed, $map, $manifest ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_horse_1202() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_horse_1202( $step, $seed ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // The trail / a file is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_events_1215() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_events_1215( $step ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // The seed is missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_slides() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_slides( $step, $seed ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // A file / trail / object was missing: try again on the next import.
			}
			continue;
		}
		if ( array_key_exists( $step, sh_import_refresh_steps_2026_11() ) ) {
			$ran[] = $step;
			if ( sh_import_refresh_2026_11( $step, $seed, $map, $manifest, $objects, $pages ) ) {
				$done[ $step ] = gmdate( 'c' );
			} else {
				unset( $done[ $step ] ); // Files / seed data still missing: try again on the next import.
			}
			continue;
		}
		if ( '2026-10-27-media' === $step ) {
			sh_import_refresh_media( $seed, $map, $manifest, $objects, $pages, 'overwrite' !== $cfg['mode'] );
		}
		if ( '2026-11-11-reflection' === $step ) {
			sh_import_refresh_reflection( $seed, $pages );
		}
		$ran[] = $step;
		if ( '2026-10-28-layout-refs' === $step && sh_import_refresh_layout_refs( $seed, $map, $objects ) > 0 ) {
			unset( $done[ $step ] ); // Files still missing: try again on the next import.
			continue;
		}
		if ( '2026-11-11-line-art' === $step && sh_import_refresh_line_art( $seed, $map ) > 0 ) {
			unset( $done[ $step ] ); // Files still missing: try again on the next import.
			continue;
		}
		if ( '2026-11-11-timeline-images' === $step && sh_import_refresh_timeline_images( $seed, $map ) > 0 ) {
			unset( $done[ $step ] ); // Files still missing: try again on the next import.
			continue;
		}
		if ( '2026-11-11-timeline-swap' === $step && sh_import_refresh_timeline_swap( $seed, $map ) > 0 ) {
			unset( $done[ $step ] ); // Files still missing: try again on the next import.
			continue;
		}
		$done[ $step ] = gmdate( 'c' );
	}
	update_option( 'sh_import_refresh_done', $done, false );
	return $ran;
}
