<?php
/**
 * Refresh step 2026-11-26-sh55 (task sh55p · D74 · D76): page 5.5 "Understanding Shared Histories" from the client's PV doc —
 * creates the page `/understanding-shared-histories/` (adopts one with that path), fills every sh_th_* field that is still
 * empty from content/seed/pages-1125-sh55.json (an admin's text / picture / PDF is never replaced), attaches the 24 PDFs the
 * page uses (media/out/zone5-55/** by manifest `src`, no sub-sizes) and switches the Zone 5 History banner
 * (sh_page_history_link) from /shared-histories/ (the importer's value) to the new page — kept_admin when it is anything else.
 * Works with SH_IMPORT_ONLY=refresh and on a fresh import. The 4 translated Teacher Guides are not used (P-520) → not bundled.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_sh55_pv(): array {
	return array(
		'2026-11-26-sh55' => 'sh55 (D76): creates page /understanding-shared-histories/ (5.5) · fills its empty fields from seed pages-1125-sh55.json · attaches the 24 PDFs · Zone 5 History banner → that page only while it is still /shared-histories/ (importer) · an admin\'s value stays: kept_admin',
	);
}

/**
 * Manifest entries nothing imports (kept out of the deploy bundle): the 4 translated Teacher Guides — the PV doc has no place
 * for them (P-520). Every other sh55 PDF is used by the page.
 *
 * @param array<string, mixed> $entry Manifest entry.
 */
function sh_import_media_not_bundled( array $entry ): bool {
	return 'sh55-teaching-package' === ( $entry['usage'] ?? '' ) && 'teacher-guide' === ( $entry['role'] ?? '' ) && 'en' !== ( $entry['lang'] ?? 'en' );
}

/**
 * Images the step reads: design/assets/sh55/<file> (pure · bundle-files.php). Bundle list: file under design/assets => '' (as is).
 *
 * @param array<string, mixed> $seed pages-1125-sh55.json.
 * @param string               $dir  design/assets directory.
 * @return array{refs: array<string, string>, missing: string[]}
 */
function sh_import_sh55_files( array $seed, string $dir ): array {
	$out = array(
		'refs'    => array(),
		'missing' => array(),
	);
	foreach ( (array) ( $seed['images'] ?? array() ) as $im ) {
		$name = is_array( $im ) ? basename( (string) ( $im['file'] ?? '' ) ) : '';
		if ( '' === $name || ! preg_match( '/^[A-Za-z0-9._-]+$/', $name ) || '.' === $name[0] ) {
			$out['missing'][] = 'sh55 image (unsafe name) ' . $name;
		} elseif ( ! is_file( $dir . '/sh55/' . $name ) ) {
			$out['missing'][] = 'sh55/' . $name;
		} else {
			$out['refs'][ 'sh55/' . $name ] = '';
		}
	}
	return $out;
}

/**
 * $text with the first $bold wrapped in <strong>.
 *
 * @param string $text Plain text.
 * @param string $bold Part to make bold ('' = none).
 */
function sh_th_bold( string $text, string $bold ): string {
	$pos = '' === $bold ? false : strpos( $text, $bold );
	return false === $pos ? $text : substr( $text, 0, $pos ) . '<strong>' . $bold . '</strong>' . substr( $text, $pos + strlen( $bold ) );
}

/**
 * A seed paragraph with the doc's bold runs (seed inline_bold[] · the entry's paragraph_starts_with is a prefix of the text).
 *
 * @param string                           $text  Paragraph.
 * @param array<int, array<string, mixed>> $bolds Seed inline_bold.
 */
function sh_th_para( string $text, array $bolds ): string {
	foreach ( $bolds as $b ) {
		$start = (string) ( $b['paragraph_starts_with'] ?? '' );
		if ( '' !== $start && str_starts_with( $text, $start ) && str_contains( $text, (string) $b['bold_text'] ) ) {
			return sh_th_bold( $text, (string) $b['bold_text'] );
		}
	}
	return $text;
}

/**
 * "Type: Non-fiction" → "<strong>Type:</strong> Non-fiction" (+ the doc's bold run, e.g. "English and Thai").
 *
 * @param string $line  Meta line.
 * @param string $extra Extra bold part ('' = none).
 */
function sh_th_meta_line( string $line, string $extra = '' ): string {
	$pos = strpos( $line, ':' );
	if ( false !== $pos ) {
		$line = '<strong>' . substr( $line, 0, $pos + 1 ) . '</strong>' . substr( $line, $pos + 1 );
	}
	return '' !== $extra ? str_replace( $extra, '<strong>' . $extra . '</strong>', $line ) : $line;
}

/**
 * Every sh_th_* value of the seed (pure: pictures / PDFs come from the two callbacks, which return an attachment id).
 *
 * @param array<string, mixed> $seed pages-1125-sh55.json.
 * @param callable             $img  fn( string $file_name ): int.
 * @param callable             $pdf  fn( string $file_id ): int.
 * @return array<string, mixed>
 */
function sh_th_seed_meta( array $seed, callable $img, callable $pdf ): array {
	$s     = $seed['sections'];
	$bolds = (array) ( $seed['inline_bold'] ?? array() );
	$m     = array();
	$join  = static fn( array $a ): string => implode( "\n\n", $a );
	$para  = static fn( string $t ) => sh_th_para( $t, $bolds );

	$m['sh_th_subtitle']   = (string) $seed['page']['subtitle'];
	$m['sh_th_quote']      = (string) $seed['page']['opening_quote']['text'];
	$m['sh_th_quote_attr'] = (string) $seed['page']['opening_quote']['attribution'];
	$m['sh_th_ext_label']  = 'External';
	foreach ( array_values( (array) $seed['nav'] ) as $i => $nav ) {
		$m[ 'sh_th_nav_' . ( $i + 1 ) ] = (string) $nav['label'];
	}
	$m['sh_th_nav_2_1'] = (string) $seed['nav'][1]['children'][0]['label'];

	// About.
	$a                       = $s['about'];
	$m['sh_th_about_h']      = (string) $a['heading'];
	$m['sh_th_repo_h']       = (string) $a['repository']['heading'];
	$m['sh_th_repo_body']    = $join( (array) $a['repository']['paragraphs'] );
	$m['sh_th_repo_callout'] = (string) $a['repository']['callout'];
	foreach ( (array) $a['unit_cards'] as $c ) {
		$n   = (int) $c['unit'];
		$ps  = array_values( (array) $c['title_and_blurb'] );
		$ps[0] = sh_th_bold( (string) $ps[0], (string) $c['blurb_lead_bold'] );
		$m[ "sh_th_uc_{$n}_label" ] = (string) $c['label'];
		$m[ "sh_th_uc_{$n}_body" ]  = $join( $ps );
	}
	$p                          = $a['project'];
	$m['sh_th_project_h']       = (string) $p['heading'];
	$m['sh_th_project_quote']   = (string) $p['quote'];
	$m['sh_th_project_quote_attr'] = (string) $p['quote_attribution'];
	$m['sh_th_project_body']    = $join( array_merge( array( '<strong>' . $p['lead_bold'] . '</strong>' ), (array) $p['paragraphs'], array( '<strong>' . $p['paragraph_bold'] . '</strong>', (string) $p['paragraph_last'] ) ) );
	$m['sh_th_endorse_h']       = (string) $p['endorsements']['heading'];
	$m['sh_th_endorse_text']    = (string) $p['endorsements']['text'];
	$m['sh_th_endorse_items']   = implode( "\n", (array) $p['endorsements']['list'] );

	// Teacher's Guide · Introductory Lesson.
	$t                      = $s['teachers_guide'];
	$m['sh_th_tg_h']        = (string) $t['heading'];
	$m['sh_th_tg_cover']    = $img( (string) $t['cover_image'] );
	$m['sh_th_tg_obj_h']    = (string) $t['objective']['heading'];
	$m['sh_th_tg_obj_text'] = (string) $t['objective']['text'];
	$m['sh_th_tg_aud_h']    = (string) $t['audience']['heading'];
	$m['sh_th_tg_aud_text'] = (string) $t['audience']['text'];
	$m['sh_th_tg_file']     = $pdf( (string) $t['download']['file_id'] );
	$m['sh_th_tg_btn']      = (string) $t['download']['label'];
	$m['sh_th_tg_struct_h'] = (string) $t['structure']['heading'];
	foreach ( array_values( (array) $t['structure']['parts'] ) as $i => $part ) {
		$m[ 'sh_th_tg_part_' . ( $i + 1 ) . '_label' ] = (string) $part['label'];
		$m[ 'sh_th_tg_part_' . ( $i + 1 ) . '_text' ]  = (string) $part['text'];
	}
	$m['sh_th_tg_intro_label'] = (string) $t['structure']['intro_lesson_card']['label'];
	$m['sh_th_tg_intro_text']  = (string) $t['structure']['intro_lesson_card']['text'];
	$il                        = $t['introductory_lesson'];
	$m['sh_th_il_label']       = (string) $il['heading_label'];
	$m['sh_th_il_title']       = (string) $il['heading_title'];
	$m['sh_th_il_summary']     = (string) $il['summary'];
	$m['sh_th_il_why_h']       = (string) $il['why']['heading'];
	foreach ( array_values( (array) $il['why']['items'] ) as $i => $w ) {
		$m[ 'sh_th_il_why_' . ( $i + 1 ) ] = '<strong>' . $w['lead'] . '</strong> ' . $w['text'];
	}
	$m['sh_th_il_file']     = $pdf( (string) $il['download']['file_id'] );
	$m['sh_th_il_btn']      = (string) $il['download']['label'];
	$m['sh_th_il_struct_h'] = (string) $il['structure']['heading'];
	foreach ( array_values( (array) $il['structure']['steps'] ) as $i => $st ) {
		$m[ 'sh_th_il_step_' . ( $i + 1 ) . '_title' ] = (string) $st['title'];
		$m[ 'sh_th_il_step_' . ( $i + 1 ) . '_text' ]  = (string) $st['text'];
	}

	// Units.
	$m['sh_th_units_h'] = (string) $s['units']['heading'];
	$codes              = array( 1 => 'id', 2 => 'km', 3 => 'th', 4 => 'vi' );
	foreach ( (array) $s['units']['units'] as $u ) {
		$n   = (int) $u['unit'];
		$pre = "sh_th_u{$n}_";
		$m[ $pre . 'label' ]       = (string) $u['label'];
		$m[ $pre . 'title' ]       = (string) $u['title'];
		$m[ $pre . 'cover' ]       = $img( (string) $u['cover_image'] );
		$m[ $pre . 'intro_label' ] = (string) $u['introduction_label'];
		$m[ $pre . 'lead' ]        = (string) ( $u['intro_quote'] ?? $u['intro_bold_lead'] ?? '' );
		$m[ $pre . 'body' ]        = $join( array_map( $para, array_map( 'strval', (array) $u['intro_paragraphs'] ) ) );
		$m[ $pre . 'discover_label' ] = (string) ( $u['students_will_discover_label'] ?? '' );
		$m[ $pre . 'list' ]        = implode( "\n", (array) ( $u['intro_list'] ?? array() ) );
		$m[ $pre . 'file' ]        = $pdf( (string) $u['download']['file_id'] );
		$m[ $pre . 'btn' ]         = (string) $u['download']['label'];
		$m[ $pre . 'struct_label' ] = (string) $u['structure_label'];
		foreach ( array_values( (array) $u['lang_downloads'] ) as $i => $ld ) {
			if ( ( $codes[ $i + 1 ] ?? '' ) !== $ld['lang'] ) {
				throw new RuntimeException( 'sh55 seed: language order of unit ' . $n . ' is not id · km · th · vi' );
			}
			$m[ $pre . 'lang_' . ( $i + 1 ) . '_btn' ]  = (string) $ld['label'];
			$m[ $pre . 'lang_' . ( $i + 1 ) . '_file' ] = $pdf( (string) $ld['file_id'] );
		}
		foreach ( array_values( (array) $u['lessons'] ) as $i => $l ) {
			$k = $i + 1;
			$m[ $pre . "l{$k}_label" ] = (string) $l['label'];
			$m[ $pre . "l{$k}_title" ] = (string) $l['title'];
			$m[ $pre . "l{$k}_url" ]   = (string) ( $l['external_url'] ?? '' );
		}
	}

	// Apps.
	$m['sh_th_apps_h'] = (string) $s['apps']['heading'];
	foreach ( array_values( (array) $s['apps']['apps'] ) as $ai => $app ) {
		$k                              = $ai + 1;
		$m[ "sh_th_app_{$k}_name" ]     = (string) $app['name'];
		$m[ "sh_th_app_{$k}_platform" ] = (string) $app['platform'];
		$m[ "sh_th_app_{$k}_award" ]    = (string) $app['award'];
		$m[ "sh_th_app_{$k}_desc" ]     = (string) $app['description'];
		$m[ "sh_th_app_{$k}_url" ]      = (string) $app['download']['external_url'];
		$m[ "sh_th_app_{$k}_btn" ]      = (string) $app['download']['label'];
		foreach ( array_values( (array) $app['images'] ) as $ii => $file ) {
			$m[ "sh_th_app_{$k}_img_" . ( $ii + 1 ) ] = $img( (string) $file );
		}
	}

	// Children's Books.
	$b                 = $s['childrens_books'];
	$m['sh_th_books_h'] = (string) $b['heading'];
	foreach ( array_values( (array) $b['meta'] ) as $i => $line ) {
		$m[ 'sh_th_book_meta_' . ( $i + 1 ) ] = sh_th_meta_line( (string) $line, str_starts_with( (string) $line, 'Available languages' ) ? 'English and Thai' : '' );
	}
	foreach ( array_values( (array) $b['books'] ) as $i => $bk ) {
		$k    = $i + 1;
		$link = (string) $bk['thai_note']['link_text'];
		$text = (string) $bk['thai_note']['text'];
		$pos  = strpos( $text, $link );
		$m[ "sh_th_book_{$k}_volume" ]         = (string) $bk['volume'];
		$m[ "sh_th_book_{$k}_title" ]          = (string) $bk['title'];
		$m[ "sh_th_book_{$k}_cover" ]          = $img( (string) $bk['cover_image'] );
		$m[ "sh_th_book_{$k}_desc" ]           = (string) $bk['description'];
		$m[ "sh_th_book_{$k}_file" ]           = $pdf( (string) $bk['download']['file_id'] );
		$m[ "sh_th_book_{$k}_btn" ]            = (string) $bk['download']['label'];
		$m[ "sh_th_book_{$k}_note_text" ]      = trim( false === $pos ? $text : substr( $text, 0, $pos ) );
		$m[ "sh_th_book_{$k}_note_link_text" ] = $link;
		$m[ "sh_th_book_{$k}_note_url" ]       = (string) $bk['thai_note']['external_url'];
	}
	return $m;
}

// The functions below need WordPress (never called by bundle-files.php).

/**
 * Run the step. Returns true when done · false = try again on the next import (a file / the page is missing).
 *
 * @param string               $step     Step id.
 * @param array<string, mixed> $manifest Media manifest.
 */
function sh_import_refresh_sh55_pv( string $step, array $manifest ): bool {
	if ( '2026-11-26-sh55' !== $step ) {
		return true;
	}
	$cfg   = sh_imp_config();
	$seed  = sh_imp_json( $cfg['content'] . '/seed/pages-1125-sh55.json' );
	$alts  = array();
	foreach ( (array) $seed['images'] as $im ) {
		$alts[ basename( (string) $im['file'] ) ] = (string) $im['alt_proposed'];
	}
	$files = array();
	foreach ( (array) $seed['files'] as $f ) {
		$files[ (string) $f['id'] ] = $f;
	}
	$img = static function ( string $name ) use ( $cfg, $alts ): int {
		if ( ! isset( $alts[ $name ] ) || ! preg_match( '/^[A-Za-z0-9._-]+$/', $name ) ) {
			sh_imp_warn( 'sh55: unknown image ' . $name );
			return 0;
		}
		$id = sh_imp_attachment( $cfg['assets'] . '/sh55/' . $name, 'asset:sh55/' . $name, $alts[ $name ] );
		if ( $id && '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alts[ $name ] ) );
		}
		return $id;
	};
	$pdf = static function ( string $fid ) use ( $cfg, $manifest, $files ): int {
		$f     = $files[ $fid ] ?? null;
		$entry = is_array( $f ) ? sh_imp_manifest_entry( $manifest, 'src', (string) $f['src'] ) : null;
		$rel   = $entry && ! empty( $entry['out'] ) ? sh_import_media_rel( (string) $entry['out'] ) : '';
		if ( '' === $rel ) {
			sh_imp_warn( 'sh55: manifest entry / path missing for ' . $fid );
			return 0;
		}
		// Title = the original file name without ".pdf" (what the button shows as the file name).
		return sh_imp_attachment( $cfg['media'] . '/' . $rel, 'media:sh55:' . $rel, (string) pathinfo( (string) $f['original_filename'], PATHINFO_FILENAME ) );
	};

	// The page.
	$slug = (string) $seed['page']['suggested_slug'];
	$ikey = 'page:sh55-understanding-shared-histories';
	$old  = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $old instanceof WP_Post && ! sh_imp_find_post( 'page', $ikey ) ) {
		update_post_meta( $old->ID, '_sh_import_key', $ikey ); // A page made by hand with this path.
	}
	list( $page ) = sh_imp_post(
		'page',
		$ikey,
		array(
			'post_type'  => 'page',
			'post_title' => (string) $seed['page']['h1'],
			'post_name'  => $slug,
		)
	);
	$post = get_post( $page );
	if ( $post instanceof WP_Post && $post->post_name !== $slug ) {
		sh_imp_warn( 'sh55: page got the path "' . $post->post_name . '" instead of "' . $slug . '"' );
	}
	$left = sh_imp_fill_empty( 'post', $page, sh_th_seed_meta( $seed, $img, $pdf ), 'sh55_page' );

	// Zone 5 History banner: /shared-histories/ (the importer's) → the new page.
	$zone = get_term_by( 'slug', 'zone-5', 'zone' );
	if ( $zone instanceof WP_Term ) {
		$cur = absint( get_term_meta( $zone->term_id, 'sh_page_history_link', true ) );
		$was = sh_import_1124_page( 'shared-histories' );
		if ( $cur && $cur === $page ) {
			unset( $cur ); // Done before.
		} elseif ( $cur && $was && $cur === $was ) {
			sh_imp_meta( 'term', $zone->term_id, array( 'sh_page_history_link' => $page ) );
			sh_imp_count( 'updated', 'sh55_history_banner' );
		} else {
			sh_imp_keep( 'zone:5 sh_page_history_link (' . ( $cur ? "page $cur" : 'empty' ) . ' on the site · 5.5 page ' . $page . ' not applied)' );
		}
	} else {
		return false;
	}
	return 0 === $left;
}
