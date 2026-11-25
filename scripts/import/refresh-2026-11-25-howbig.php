<?php
/**
 * Refresh step 2026-11-25-howbig (task typo1125 · D72 · D73 · DESIGN-SPEC §11.6 / §11.7) — data = seed content/seed/pages-1124.json.
 * Nothing an admin changed is overwritten: every value is replaced only while it is still what the importer wrote
 * (kept_admin in the report otherwise) · no attachment is ever deleted (the old ones stay in the media library).
 *
 *   D72(1) How BIG? How small? — piece 3 (the buffalo vessel, removed from Figma) is hidden: sh_hb_3_hidden = on, only while the
 *          flag was never set (an admin's off/on = kept_admin) · its files and fields stay.
 *   D72(2) carousel pictures of every piece: the 177×121 attachment the 11-24 import made → a 213×146 one (new import key
 *          "asset:<file>@d72"), only while the field still holds the importer's old attachment.
 *   D72(3) piece 2 lower part (Phra Upagutta): left / right picture filled only while the field is empty.
 *   D73    Card-and-Art Game banner (sh_cg_hero): the 937×417 four-card picture → the new one (FILL / cover), only while the field
 *          still holds the importer's old attachment.
 * A fresh import already writes all of this (content-2026-11-24-pages.php uses the helpers below) → nothing left to change.
 * A page that is not on the site = the step is not recorded as done and runs again on the next import.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/** Import-key suffix of the carousel pictures made at the D72 size (the 11-24 ones keep the plain key). */
const SH_IMPORT_HOWBIG_THUMB_KEY = '@d72';

/**
 * Carousel picture: displayed 213×146 (D72 · was 177×121) → 2× box.
 *
 * @return array<string, mixed>
 */
function sh_import_howbig_spec_thumb(): array {
	return sh_import_spec( 213, 146 );
}

/**
 * Lower part picture of a piece (side left|right): 560×426 box; piece 2 left (D72) is the Figma STRETCH crop — the 3280×3333
 * drawing seen through imageTransform [[1.1127,0,-0.0562],[0,0.8325,0.0867]] = the band y 0.0867…0.9192 of the picture, shown
 * 503×426 in the middle of the 560×426 cell (object-fit: contain does the centring).
 *
 * @param int    $n    Piece number.
 * @param string $side left|right.
 * @return array<string, mixed>
 */
function sh_import_howbig_spec_bottom( int $n, string $side ): array {
	if ( 2 === $n && 'left' === $side ) {
		return sh_import_spec( 503, 426, array( 0.0, 0.0867, 1.0, 0.8325 ) );
	}
	return sh_import_spec( 560, 426 );
}

/**
 * Card-and-Art Game banner (D73): 1120×499 box, FILL = cover: the 4096×2304 picture cropped top / bottom (centre) to 2.2445 : 1.
 *
 * @return array<string, mixed>
 */
function sh_import_cardgame_spec_hero(): array {
	return sh_import_spec( 1120, 499, array( 0.0, 0.104, 1.0, 0.792 ) );
}

/**
 * Steps of this file: id => what it changes (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_2026_11_25_howbig(): array {
	return array(
		'2026-11-25-howbig' => 'D72/D73: How BIG piece 3 hidden (flag · only while never set) + carousel pictures 177×121 → 213×146 (only while the importer\'s old attachment) + piece 2 lower pictures (only while empty) · Card-and-Art Game banner → the D73 four-card picture (only while the importer\'s old attachment) · an admin\'s value stays: kept_admin',
	);
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * Run the step; true when nothing was missing (done), false = try again on the next import.
 *
 * @param string $step Step id.
 */
function sh_import_refresh_2026_11_25_howbig( string $step ): bool {
	if ( '2026-11-25-howbig' !== $step ) {
		return true;
	}
	$seed = sh_imp_json( sh_imp_config()['content'] . '/seed/pages-1124.json' );
	$ok   = sh_import_howbig_1125( sh_p1124_seed_page( $seed, 'how-big-how-small' ) );
	return sh_import_cardgame_1125( sh_p1124_seed_page( $seed, 'card-and-art-game' ) ) && $ok;
}

/**
 * Id of a pages1124 page (import key p1124-<key> · else by path) · 0 = not on the site.
 *
 * @param string $key  howbig|cardgame.
 * @param string $slug Page path.
 */
function sh_import_1125_page( string $key, string $slug ): int {
	$id = sh_imp_find_post( 'page', 'page:p1124-' . $key );
	if ( ! $id ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		$id   = $page instanceof WP_Post ? (int) $page->ID : 0;
	}
	return (int) $id;
}

/**
 * Import key of the attachment the 11-24 import made from a seed file ("design/assets/<rel>" → "asset:<rel>").
 *
 * @param string $file Seed path.
 */
function sh_import_1125_key( string $file ): string {
	return 'asset:' . ( str_starts_with( $file, 'design/assets/' ) ? substr( $file, strlen( 'design/assets/' ) ) : $file );
}

/**
 * D72 on the How BIG page.
 *
 * @param array<string, mixed> $p Seed page how-big-how-small.
 * @return bool false when the page is not on the site / a file is missing.
 */
function sh_import_howbig_1125( array $p ): bool {
	$id = sh_import_1125_page( 'howbig', 'how-big-how-small' );
	if ( ! $id ) {
		return false;
	}
	$ok = true;
	foreach ( (array) $p['pieces'] as $pc ) {
		if ( ! is_array( $pc ) ) {
			continue;
		}
		$n     = (int) $pc['n'];
		$title = isset( $pc['title_from_file'] ) && is_string( $pc['title_from_file'] ) ? $pc['title_from_file'] : trim( (string) preg_replace( '/\s*\(.*$/u', '', (string) ( isset( $pc['alt'] ) ? $pc['alt'] : '' ) ) );

		// ---- D72(1): hide the removed piece ----
		if ( ! empty( $pc['hidden'] ) ) {
			$flag = "sh_hb_{$n}_hidden";
			if ( ! metadata_exists( 'post', $id, $flag ) ) {
				sh_imp_meta( 'post', $id, array( $flag => true ) );
				sh_imp_count( 'updated', 'howbig_piece_hidden' );
			} elseif ( ! get_post_meta( $id, $flag, true ) ) {
				sh_imp_keep( "page:how-big-how-small $flag (switched off on the site · D72 hide not applied)" );
			}
		}

		// ---- D72(2): carousel pictures → 213×146 ----
		foreach ( array(
			'carousel_normal' => array( "sh_hb_{$n}_thumb", '' ),
			'carousel_active' => array( "sh_hb_{$n}_thumb_active", $title ),
		) as $field => $def ) {
			$file = isset( $pc[ $field ]['file'] ) ? (string) $pc[ $field ]['file'] : '';
			if ( '' === $file ) {
				continue;
			}
			$key = sh_import_1125_key( $file );
			$ok  = sh_import_1124_swap(
				'post',
				$id,
				$def[0],
				sh_imp_find_attachment( $key ),
				sh_imp_find_attachment( $key . SH_IMPORT_HOWBIG_THUMB_KEY ),
				static fn(): int => sh_p1124_import_asset( $file, $def[1], sh_import_howbig_spec_thumb(), SH_IMPORT_HOWBIG_THUMB_KEY ),
				'howbig_thumb'
			) && $ok;
		}

		// ---- D72(3): piece 2 lower part, only into empty fields ----
		if ( 2 === $n && ! empty( $pc['bottom'] ) && is_array( $pc['bottom'] ) ) {
			foreach ( array( 'left', 'right' ) as $side ) {
				$file = isset( $pc['bottom'][ $side ]['file'] ) ? (string) $pc['bottom'][ $side ]['file'] : '';
				if ( '' === $file ) {
					continue;
				}
				$meta = "sh_hb_{$n}_{$side}";
				$cur  = absint( get_post_meta( $id, $meta, true ) );
				$have = sh_imp_find_attachment( sh_import_1125_key( $file ) );
				if ( $cur && $cur === $have ) {
					continue; // Already the D72 picture.
				}
				if ( $cur ) {
					sh_imp_keep( "page:how-big-how-small $meta (picture $cur set on the site · D72 piece 2 picture not applied)" );
					continue;
				}
				$att = sh_p1124_import_asset( $file, '', sh_import_howbig_spec_bottom( $n, $side ) );
				if ( ! $att ) {
					$ok = false;
					continue;
				}
				sh_imp_meta( 'post', $id, array( $meta => $att ) );
				sh_imp_count( 'updated', 'howbig_piece2_bottom' );
			}
		}
	}
	return $ok;
}

/**
 * D73 on the Card-and-Art Game page: the banner picture.
 *
 * @param array<string, mixed> $p Seed page card-and-art-game.
 * @return bool false when the page is not on the site / a file is missing.
 */
function sh_import_cardgame_1125( array $p ): bool {
	$id = sh_import_1125_page( 'cardgame', 'card-and-art-game' );
	if ( ! $id ) {
		return false;
	}
	$new = isset( $p['hero_banner']['file'] ) ? (string) $p['hero_banner']['file'] : '';
	$old = isset( $p['hero_banner']['before_d73']['file'] ) ? (string) $p['hero_banner']['before_d73']['file'] : '';
	if ( '' === $new || '' === $old ) {
		sh_imp_warn( 'd73: seed card-and-art-game hero_banner has no file / before_d73.file' );
		return false;
	}
	return sh_import_1124_swap(
		'post',
		$id,
		'sh_cg_hero',
		sh_imp_find_attachment( sh_import_1125_key( $old ) ),
		sh_imp_find_attachment( sh_import_1125_key( $new ) ),
		static fn(): int => sh_p1124_import_asset( $new, sh_p1124_cardgame_hero_alt(), sh_import_cardgame_spec_hero() ),
		'cardgame_hero'
	);
}
