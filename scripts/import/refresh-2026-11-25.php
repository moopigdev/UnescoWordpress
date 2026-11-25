<?php
/**
 * Refresh step 2026-11-25-d70 (task core1125 · D70 · DESIGN-SPEC §12) — data = seed content/seed/pages-1124.json (block
 * museums_partnership) + content/seed/d70-1125.json (objects_patch). Nothing an admin changed is overwritten: every value is
 * replaced only while it is still what the importer wrote (kept_admin in the report otherwise) · old attachments stay.
 *
 *   D70(1) Museums and Partnership (page "museums-and-partnership"):
 *     · credits (sh_mp_credits) — the VISUALIZERS block becomes the new one only while it is exactly the 11-24 import's block
 *       (11 lines) · already the new block = nothing · any other block = an admin's edit → kept_admin. Other groups are never touched.
 *     · the grey placeholder slot (row 3, last slot) becomes the National Museum Bangkok logo only while the slot is empty and
 *       still the importer's placeholder (image empty + placeholder flag on, or the slot never filled) · any other image = kept_admin ·
 *       an empty slot whose grey-box flag the admin switched off = kept_admin.
 *   D70(2) Garuda sculpture (object garuda-sculptures · objects_patch[]): sh_detail_layout = photo_top only while it was never set
 *     (an admin's "default"/"photo_top" = kept_admin) · sh_detail_top_image = the whole still picture only while empty.
 * Works with SH_IMPORT_ONLY=refresh (deploy.sh --refresh-only) and on a fresh import (the pages step 2026-11-24-pages already wrote
 * the new Museums seed → nothing left to change there; the Garuda fields are set here). A page / object that is not on the site (or
 * a missing file) = the step is not recorded as done and runs again on the next import.
 *
 * Bundle: sh_import_1125_files() lists the Garuda picture (design/assets/objects-1125/) for bundle-files.php · the logo is already
 * listed by sh_import_pages1124_images() (pages-1124/museums/).
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/** Folder of the D70 object pictures under design/assets (one file level). */
const SH_IMPORT_D70_DIR = 'objects-1125';

/**
 * The VISUALIZERS block as the 11-24 import wrote it (before D70) — the only text the step replaces.
 *
 * @return string[] Lines, heading first.
 */
function sh_import_d70_old_visualizers(): array {
	return array(
		'<strong>VISUALIZERS</strong>',
		'Pitchawut Virutamawongse, Ph.D., Research Playground',
		'Chompoonoot Chompoorath, Ph.D., Research Playground',
		'Nattapong Lekchaichan, Boon Co., Ltd.',
		'Aphakorn Rattanasaksopana, Chiang Mai University',
		'Suphak Khueanphet, Chiang Mai University',
		'Israporn Tewet, Chiang Mai University',
		'Ser Wen Xuan, National University of Singapore',
		'Cleon Lai, National University of Singapore',
		'Sutapat Chakri, The City Connext',
		'Anawit Jitmana, The City Connext',
		'Thansanavanh Banjong, The City Connext',
	);
}

/**
 * Steps of this file: id => what it changes (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_2026_11_25(): array {
	return array(
		'2026-11-25-d70' => 'D70: Museums and Partnership — VISUALIZERS block (only while it is the 11-24 import\'s) + the grey logo slot → National Museum Bangkok logo (only while empty / the importer\'s placeholder) · Garuda sculpture detail: sh_detail_layout = photo_top (only while never set) + sh_detail_top_image (only while empty) · an admin\'s value stays: kept_admin',
		'2026-11-25-typo' => 'D71: Zone 5 link labels — How BIG page sh_hb_link_label "dowload the 3D file for printing here." → "download the 3D file for printing here." · Shared Histories sh_sh_link_label "Dowload" → "Download" (each only while it is exactly the importer\'s old typo · an admin\'s value stays: kept_admin)',
	);
}

/**
 * A D70 object picture value ("objects-1125/<file>" · "design/assets/objects-1125/<file>") as a path under design/assets · '' when unsafe / not there.
 *
 * @param mixed  $value Seed value.
 * @param string $dir   design/assets directory.
 */
function sh_import_d70_file( $value, string $dir ): string {
	$v    = is_string( $value ) ? trim( $value ) : '';
	$v    = str_starts_with( $v, 'design/assets/' ) ? substr( $v, strlen( 'design/assets/' ) ) : $v;
	$name = basename( $v );
	if ( SH_IMPORT_D70_DIR . '/' . $name !== $v || '' === $name || '.' === $name[0] || ! preg_match( '/^[A-Za-z0-9._-]+$/', $name ) ) {
		return '';
	}
	return is_file( $dir . '/' . $v ) ? $v : '';
}

/**
 * Bundle list (CLI · bundle-files.php): file under design/assets => box "WxH" (2× display) · missing = labels.
 *
 * @param array<string, mixed> $d70 d70-1125.json.
 * @param string               $dir design/assets directory.
 * @return array{refs: array<string, string>, missing: string[]}
 */
function sh_import_1125_files( array $d70, string $dir ): array {
	$out = array(
		'refs'    => array(),
		'missing' => array(),
	);
	foreach ( (array) ( $d70['objects_patch'] ?? array() ) as $patch ) {
		$ref = is_array( $patch ) && isset( $patch['still']['top_image_ref'] ) ? $patch['still']['top_image_ref'] : null;
		if ( null === $ref ) {
			continue;
		}
		$file = sh_import_d70_file( $ref, $dir );
		if ( '' === $file ) {
			$out['missing'][] = '1125 ' . ( is_array( $patch ) && isset( $patch['slug'] ) ? (string) $patch['slug'] : '?' ) . ' top image: ' . ( is_string( $ref ) ? $ref : '?' );
			continue;
		}
		$out['refs'][ $file ] = implode( 'x', sh_web_image_bundle_box( sh_import_d70_spec() ) );
	}
	return $out;
}

/**
 * Web spec of the top picture: the whole picture (no crop) at most 2× its drawn size 349.1×500 (DESIGN-SPEC §12.2).
 *
 * @return array<string, mixed>
 */
function sh_import_d70_spec(): array {
	return sh_import_spec( 349.1, 500 );
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * Run the step; true when nothing was missing (done), false = try again on the next import.
 *
 * @param string               $step Step id.
 * @param array<string, mixed> $seed Seed files (unused: this step reads its own two files).
 */
function sh_import_refresh_2026_11_25( string $step, array $seed ): bool {
	unset( $seed );
	if ( '2026-11-25-typo' === $step ) {
		return sh_import_typo_1125();
	}
	if ( '2026-11-25-d70' !== $step ) {
		return true;
	}
	$cfg   = sh_imp_config();
	$pages = sh_imp_json( $cfg['content'] . '/seed/pages-1124.json' );
	$d70   = sh_imp_json( $cfg['content'] . '/seed/d70-1125.json' );
	$ok    = sh_import_d70_museums( (array) ( $pages['museums_partnership'] ?? array() ) );
	foreach ( (array) ( $d70['objects_patch'] ?? array() ) as $patch ) {
		if ( is_array( $patch ) && ! empty( $patch['slug'] ) ) {
			$ok = sh_import_d70_object( $patch ) && $ok;
		}
	}
	return $ok;
}

/**
 * Lines of a credits block, trimmed (a stored text may use CRLF).
 *
 * @param string $block One block (group).
 * @return string[]
 */
function sh_import_d70_lines( string $block ): array {
	return array_map( 'trim', explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", trim( $block ) ) ) );
}

/**
 * D70(1): the Museums page. Returns false when the page is not on the site yet.
 *
 * @param array<string, mixed> $mp Seed museums_partnership.
 */
function sh_import_d70_museums( array $mp ): bool {
	$id = sh_imp_find_post( 'page', 'page:p1124-museums' );
	if ( ! $id ) {
		$page = get_page_by_path( 'museums-and-partnership', OBJECT, 'page' );
		$id   = $page instanceof WP_Post ? (int) $page->ID : 0;
	}
	if ( ! $id ) {
		return false; // pages1124 not imported yet.
	}
	$ok = true;

	// ---- credits: the VISUALIZERS block ----
	$new_text = sh_p1124_credits_text( (array) ( $mp['text'] ?? array() ) );
	$new_vis  = '';
	foreach ( explode( "\n\n", $new_text ) as $block ) {
		if ( str_starts_with( ltrim( $block ), '<strong>VISUALIZERS</strong>' ) ) {
			$new_vis = trim( $block );
		}
	}
	$cur_text = (string) get_post_meta( $id, 'sh_mp_credits', true );
	$blocks   = explode( "\n\n", str_replace( array( "\r\n", "\r" ), "\n", $cur_text ) );
	$at       = -1;
	foreach ( $blocks as $i => $block ) {
		if ( str_starts_with( ltrim( $block ), '<strong>VISUALIZERS</strong>' ) ) {
			$at = $i;
			break;
		}
	}
	if ( '' === $new_vis ) {
		sh_imp_warn( 'd70: seed museums_partnership.text has no VISUALIZERS group' );
		$ok = false;
	} elseif ( $at < 0 ) {
		sh_imp_keep( "page:museums-and-partnership sh_mp_credits (no VISUALIZERS block in the site's text · new block not applied)" );
	} else {
		$have = sh_import_d70_lines( $blocks[ $at ] );
		if ( sh_import_d70_lines( $new_vis ) !== $have ) { // Equal = already the D70 block (fresh import / done before).
			if ( sh_import_d70_old_visualizers() === $have ) {
				$blocks[ $at ] = $new_vis;
				sh_imp_meta( 'post', $id, array( 'sh_mp_credits' => implode( "\n\n", $blocks ) ) );
				sh_imp_count( 'updated', 'd70_museums_visualizers' );
			} else {
				sh_imp_keep( 'page:museums-and-partnership sh_mp_credits VISUALIZERS (edited on the site · D70 names / years not applied)' );
			}
		}
	}

	// ---- logo: the grey placeholder slot → National Museum Bangkok ----
	$n    = 0;
	$slot = 0;
	$item = array();
	foreach ( (array) ( $mp['logo_rows'] ?? array() ) as $row ) {
		if ( ! is_array( $row ) || ! is_array( $row['items'] ?? null ) || (int) ( $row['row'] ?? 0 ) < 2 ) {
			continue;
		}
		foreach ( $row['items'] as $it ) {
			++$n;
			if ( is_array( $it ) && ( $it['node'] ?? '' ) === '3509:5854' ) {
				$slot = $n;
				$item = $it;
			}
		}
	}
	if ( ! $slot || empty( $item['file'] ) || ! empty( $item['placeholder'] ) ) {
		sh_imp_warn( 'd70: seed museums_partnership logo 3509:5854 is not a picture' );
		return false;
	}
	$cur   = absint( get_post_meta( $id, "sh_mp_logo_{$slot}_image", true ) );
	$flag  = metadata_exists( 'post', $id, "sh_mp_logo_{$slot}_placeholder" );
	$grey  = $flag && (bool) get_post_meta( $id, "sh_mp_logo_{$slot}_placeholder", true );
	$att   = sh_p1124_import_asset( (string) $item['file'], (string) ( $item['name_read_from_image'] ?? 'National Museum Bangkok' ) );
	if ( ! $att ) {
		return false; // Warning raised (file missing) → again next import.
	}
	if ( $cur === $att ) {
		return $ok; // Already the logo.
	}
	if ( $cur ) {
		sh_imp_keep( "page:museums-and-partnership sh_mp_logo_{$slot}_image (logo $cur set on the site · National Museum Bangkok logo not applied)" );
	} elseif ( $flag && ! $grey ) {
		sh_imp_keep( "page:museums-and-partnership sh_mp_logo_{$slot}_image (empty slot whose grey box was switched off on the site · logo not applied)" );
	} else {
		$row_no = (int) get_post_meta( $id, "sh_mp_logo_{$slot}_row", true );
		sh_imp_meta(
			'post',
			$id,
			array(
				"sh_mp_logo_{$slot}_image"       => $att,
				"sh_mp_logo_{$slot}_placeholder" => false,
				"sh_mp_logo_{$slot}_row"         => $row_no ? $row_no : 2,
			)
		);
		sh_imp_count( 'updated', 'd70_museums_logo' );
	}
	return $ok;
}

/**
 * D70(2): one objects_patch entry (layout + the whole top picture). Returns false when the object / file is missing.
 *
 * @param array<string, mixed> $patch objects_patch[] entry.
 */
function sh_import_d70_object( array $patch ): bool {
	$slug = (string) $patch['slug'];
	$id   = sh_imp_find_post( 'object', 'object:' . $slug );
	if ( ! $id ) {
		return false; // Object not on this site yet.
	}
	$ok     = true;
	$layout = isset( $patch['detail_layout'] ) ? (string) $patch['detail_layout'] : '';
	if ( ! in_array( $layout, array( 'default', 'photo_top' ), true ) ) {
		sh_imp_warn( "d70: object $slug has an unknown detail_layout in the seed" );
		return false;
	}

	// Top picture — only while empty (so an admin who later switches the layout on finds a picture).
	$ref = isset( $patch['still']['top_image_ref'] ) ? sh_import_d70_file( $patch['still']['top_image_ref'], sh_imp_config()['assets'] ) : '';
	if ( '' === $ref ) {
		sh_imp_warn( "d70: object $slug top image missing: " . ( isset( $patch['still']['top_image_ref'] ) && is_string( $patch['still']['top_image_ref'] ) ? $patch['still']['top_image_ref'] : '?' ) );
		$ok = false;
	} else {
		$cur = absint( get_post_meta( $id, 'sh_detail_top_image', true ) );
		$att = sh_imp_attachment( sh_imp_config()['assets'] . '/' . $ref, 'asset:' . $ref, get_the_title( $id ) . ' still picture', array(), sh_import_d70_spec() );
		if ( ! $att ) {
			$ok = false;
		} elseif ( $att !== $cur ) {
			if ( $cur ) {
				sh_imp_keep( "object:$slug sh_detail_top_image (picture $cur set on the site · the designer's still picture not applied)" );
			} else {
				if ( '' === trim( (string) get_post_meta( $att, '_wp_attachment_image_alt', true ) ) ) {
					update_post_meta( $att, '_wp_attachment_image_alt', wp_slash( get_the_title( $id ) ) ); // P-453: alt = the object's name.
				}
				sh_imp_meta( 'post', $id, array( 'sh_detail_top_image' => $att ) );
				sh_imp_count( 'updated', 'd70_top_image' );
			}
		}
	}

	// Layout — only while never set (a stored "default" / "photo_top" is the admin's choice).
	$have = (string) get_post_meta( $id, 'sh_detail_layout', true );
	if ( $have === $layout ) {
		return $ok;
	}
	if ( '' !== $have ) {
		sh_imp_keep( "object:$slug sh_detail_layout ('$have' set on the site · '$layout' not applied)" );
		return $ok;
	}
	sh_imp_meta( 'post', $id, array( 'sh_detail_layout' => $layout ) );
	sh_imp_count( 'updated', 'd70_detail_layout' );
	return $ok;
}

/**
 * D71: the two Zone 5 link labels the 11-24 import wrote with the Figma typos. A value is replaced only while it is exactly the
 * old importer word (an admin's label = kept_admin · already the new word = nothing). Returns false when a page is not on the site.
 */
function sh_import_typo_1125(): bool {
	$fixes = array(
		array( 'howbig', 'how-big-how-small', 'sh_hb_link_label', 'dowload the 3D file for printing here.', 'download the 3D file for printing here.' ),
		array( 'histories', 'shared-histories', 'sh_sh_link_label', 'Dowload', 'Download' ),
	);
	$ok    = true;
	foreach ( $fixes as $f ) {
		list( $key, $slug, $meta, $old, $new ) = $f;
		$id = sh_imp_find_post( 'page', 'page:p1124-' . $key );
		if ( ! $id ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			$id   = $page instanceof WP_Post ? (int) $page->ID : 0;
		}
		if ( ! $id ) {
			$ok = false; // pages1124 not imported yet: again next import.
			continue;
		}
		$have = (string) get_post_meta( $id, $meta, true );
		if ( $have === $new ) {
			continue;
		}
		if ( $have === $old ) {
			sh_imp_meta( 'post', $id, array( $meta => $new ) );
			sh_imp_count( 'updated', 'typo_' . $meta );
		} else {
			sh_imp_keep( "page:$slug $meta (edited on the site · D71 spelling not applied)" );
		}
	}
	return $ok;
}
