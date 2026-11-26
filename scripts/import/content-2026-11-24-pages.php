<?php
/**
 * Refresh step 2026-11-24-pages (task pages1124 · D68): the six new pages — Museums and Partnership · Index · 5.1 Museum
 * Passport · 5.2 Card-and-Art Game · 5.3 How BIG? How small? · 5.5 Shared Histories — from content/seed/pages-1124.json.
 *
 * Creates a page when it does not exist (adopts one with the same path) and fills a field only while it is empty, so an
 * admin's text / picture / file is never replaced (boolean flags only when never saved). Images: design/assets/pages-1124/**
 * (big ones shrunk to 2× the display size) · downloads (GIF · STL · PDF · A5 template): media/out/zone5/** by manifest key
 * `drive-1124/*` (media-manifest.json). A missing file = a warning and the step runs again on the next import.
 * Works with SH_IMPORT_ONLY=refresh (deploy.sh --refresh-only) and on a fresh import. Never touches menus or the Zone 5 page.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_pages_1124(): array {
	return array(
		'2026-11-24-pages' => 'pages1124 (D68): creates the 6 new pages (Museums and Partnership · Index · 5.1 · 5.2 · 5.3 · 5.5) and fills their empty fields from seed pages-1124.json · an admin\'s own text / picture / file is never replaced',
	);
}

/**
 * Run the step; true when nothing was missing (done), false = try again on the next import.
 *
 * @param string               $step Step id.
 * @param array<string, mixed> $seed Seed files (unused: this step reads pages-1124.json itself).
 */
function sh_import_refresh_pages_1124( string $step, array $seed ): bool {
	unset( $seed );
	if ( '2026-11-24-pages' !== $step ) {
		return true;
	}
	return sh_p1124_import_run();
}

/**
 * Attachment of a design asset (path as written in the seed: "design/assets/pages-1124/…").
 *
 * @param string                    $file  Seed path.
 * @param string                    $alt   Alt text written when the attachment is made.
 * @param array<string, mixed>|null $spec  Web spec (sh_import_spec) or null = copy as is.
 * @param string                    $key_suffix Appended to the import key (D72: "@d72" = the same file made at another size).
 * @return int 0 = file missing (warning raised).
 */
function sh_p1124_import_asset( string $file, string $alt, ?array $spec = null, string $key_suffix = '' ): int {
	$rel = str_starts_with( $file, 'design/assets/' ) ? substr( $file, strlen( 'design/assets/' ) ) : $file;
	if ( '' === $rel || str_contains( $rel, '..' ) || ! str_starts_with( $rel, 'pages-1124/' ) ) {
		sh_imp_warn( 'pages1124: unsafe asset path ' . $file );
		return 0;
	}
	$cfg   = sh_imp_config();
	$title = trim( preg_replace( '/[-_]+/', ' ', (string) pathinfo( $rel, PATHINFO_FILENAME ) ) ?? '' );
	$id    = sh_imp_attachment( $cfg['assets'] . '/' . $rel, 'asset:' . $rel . $key_suffix, '' !== $alt ? $alt : $title, array(), $spec );
	if ( $id && '' !== $alt && '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
	}
	return $id;
}

/** Alt text of the Card-and-Art Game banner (D73: the four cards read from the picture). */
function sh_p1124_cardgame_hero_alt(): string {
	return 'Four playing cards: The Body of Royal Attire, The Body of Shadow Puppet, The Power of Literature, Mythology & Folklore, and The Spirit of Hornbill';
}

/**
 * Attachment of a download file by manifest key (media/out/zone5/…).
 *
 * @param array<string, mixed> $manifest Manifest.
 * @param string               $key      "drive-1124/…".
 * @param string               $title    Attachment title.
 * @param string               $alt      Alt text for images.
 * @return int 0 = missing.
 */
function sh_p1124_import_media( array $manifest, string $key, string $title, string $alt = '' ): int {
	$entry = sh_import_manifest_by_key( $manifest, $key );
	if ( ! $entry || empty( $entry['out'] ) ) {
		sh_imp_warn( 'pages1124: manifest entry missing: ' . $key );
		return 0;
	}
	$rel = sh_import_media_rel( (string) $entry['out'] );
	if ( '' === $rel ) {
		sh_imp_warn( 'pages1124: unsafe media path of ' . $key );
		return 0;
	}
	$cfg = sh_imp_config();
	$id  = sh_imp_attachment( $cfg['media'] . '/' . $rel, 'media:pages1124:' . $rel, $title );
	if ( $id && '' !== $alt && '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
	}
	return $id;
}

/**
 * Create the page of a key (or adopt the one with that path). Returns its id.
 *
 * @param string               $key     museums|index|passport|cardgame|howbig|histories.
 * @param string               $content post_content to use when the page is new or its content is empty.
 */
function sh_p1124_import_page( string $key, string $content = '' ): int {
	$defs = sh_p1124_pages();
	$def  = $defs[ $key ];
	$ikey = 'page:p1124-' . $key;
	$old  = get_page_by_path( $def['slug'], OBJECT, 'page' );
	if ( $old instanceof WP_Post && ! sh_imp_find_post( 'page', $ikey ) ) {
		update_post_meta( $old->ID, '_sh_import_key', $ikey ); // A page made by hand with this path.
	}
	list( $id ) = sh_imp_post(
		'page',
		$ikey,
		array(
			'post_type'    => 'page',
			'post_title'   => $def['title'],
			'post_name'    => $def['slug'],
			'post_content' => $content,
		)
	);
	$post = get_post( $id );
	if ( $post instanceof WP_Post ) {
		if ( $post->post_name !== $def['slug'] ) {
			sh_imp_warn( 'pages1124: page "' . $def['title'] . '" got the path "' . $post->post_name . '" instead of "' . $def['slug'] . '" (see PENDING P-441)' );
		}
		if ( '' !== $content && '' === trim( $post->post_content ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content ) ) );
			sh_imp_count( 'updated', 'page_content' );
		}
	}
	return $id;
}

/**
 * Seed page by key ("museum-passport" …).
 *
 * @param array<string, mixed> $seed Seed.
 * @param string               $key  Key.
 * @return array<string, mixed>
 */
function sh_p1124_seed_page( array $seed, string $key ): array {
	foreach ( (array) $seed['pages'] as $p ) {
		if ( is_array( $p ) && isset( $p['key'] ) && $key === $p['key'] ) {
			return $p;
		}
	}
	throw new RuntimeException( 'pages-1124.json: page ' . $key . ' missing' );
}

/**
 * Credits text of the Museums page: one block per group (bold heading + entries), blank line between blocks.
 *
 * @param array<string, mixed> $text seed museums_partnership.text.
 */
function sh_p1124_credits_text( array $text ): string {
	$blocks = array();
	foreach ( (array) $text['groups'] as $g ) {
		$lines = array( '<strong>' . trim( (string) $g['heading'] ) . '</strong>' );
		foreach ( (array) $g['entries'] as $e ) {
			$lines[] = trim( str_replace( "\u{2028}", "\n", (string) $e ) );
		}
		$blocks[] = implode( "\n", $lines );
	}
	return implode( "\n\n", $blocks );
}

/**
 * Whole step.
 */
function sh_p1124_import_run(): bool {
	$cfg      = sh_imp_config();
	$seed     = sh_imp_json( $cfg['content'] . '/seed/pages-1124.json' );
	$manifest = sh_imp_json( $cfg['content'] . '/media-manifest.json' );
	$left     = 0;
	$spec     = static fn( float $w, float $h ): array => sh_import_spec( $w, $h );
	$para     = static fn( string $t ): string => '' === trim( $t ) ? '' : '<p>' . esc_html( trim( $t ) ) . '</p>';
	// D78: pages 5.1 / 5.2 — the seed's body.html (a <p> per paragraph · <em class="sh-sc"> runs) · plain text when a seed has no html.
	$body     = static fn( array $b ): string => '' !== trim( (string) ( $b['html'] ?? '' ) ) ? wp_kses_post( trim( (string) $b['html'] ) ) : $para( (string) $b['text'] );

	// ---- Museums and Partnership ----
	$id   = sh_p1124_import_page( 'museums' );
	$meta = array();
	$n    = 0;
	foreach ( (array) $seed['museums_partnership']['logo_rows'] as $row ) {
		if ( ! is_array( $row['items'] ) || (int) $row['row'] < 2 ) {
			continue; // Row 1 = the footer logos (Settings).
		}
		foreach ( $row['items'] as $it ) {
			++$n;
			if ( ! empty( $it['placeholder'] ) ) {
				$meta[ "sh_mp_logo_{$n}_placeholder" ] = true;
			} else {
				$meta[ "sh_mp_logo_{$n}_image" ] = sh_p1124_import_asset( (string) $it['file'], (string) $it['name_read_from_image'] );
			}
			$meta[ "sh_mp_logo_{$n}_row" ] = (int) $row['row'] - 1;
		}
	}
	$meta['sh_mp_credits'] = sh_p1124_credits_text( (array) $seed['museums_partnership']['text'] );
	$left                 += sh_imp_fill_empty( 'post', $id, $meta, 'pages1124_museums' );

	// ---- Index ----
	$id   = sh_p1124_import_page( 'index' );
	$refs = array();
	foreach ( (array) $seed['index']['text']['entries'] as $e ) {
		$refs[] = trim( (string) $e['text'] );
	}
	$left += sh_imp_fill_empty(
		'post',
		$id,
		array(
			'sh_index_heading' => (string) $seed['index']['heading']['text'],
			'sh_index_body'    => implode( "\n", $refs ),
		),
		'pages1124_index'
	);

	// ---- 5.1 Museum Passport ----
	$p    = sh_p1124_seed_page( $seed, 'museum-passport' );
	$id   = sh_p1124_import_page( 'passport', $body( (array) $p['body'] ) );
	$meta = array(
		'sh_pp_hero'        => sh_p1124_import_asset( (string) $p['hero_banner']['file'], 'Museum Passport — Along Animal Trails: Creatures and Trails that Bind Southeast Asia', $spec( 1120, 585 ) ),
		'sh_pp_cover_gif'   => sh_p1124_import_media( $manifest, (string) $p['cover_slot']['gif_manifest_key'], 'Museum passport cover (animated)', 'The Museum Passport cover in ten colours, one after the other' ),
		'sh_pp_cover_still' => sh_p1124_import_asset( (string) $p['cover_slot']['static_fallback'], 'The Museum Passport cover (brown)', $spec( 272, 384 ) ),
	);
	foreach ( (array) $p['cover_colors'] as $c ) {
		$meta[ 'sh_pp_color_' . (int) $c['n'] ] = sh_p1124_import_asset( (string) $c['file'], '' );
	}
	$left += sh_imp_fill_empty( 'post', $id, $meta, 'pages1124_passport' );

	// ---- 5.2 Card-and-Art Game ----
	$p    = sh_p1124_seed_page( $seed, 'card-and-art-game' );
	$id   = sh_p1124_import_page( 'cardgame', $body( (array) $p['body'] ) );
	$meta = array(
		'sh_cg_hero'            => sh_p1124_import_asset( (string) $p['hero_banner']['file'], sh_p1124_cardgame_hero_alt(), sh_import_cardgame_spec_hero() ),
		'sh_cg_card_back'       => sh_p1124_import_asset( (string) $p['row_geometry']['card_back']['file'], 'Back of a card', $spec( 172, 250 ) ),
		'sh_cg_template_a5'     => sh_p1124_import_media( $manifest, (string) $p['template_preview']['manifest_key'], 'Draw your artefact (A5 template)', 'Template: draw your artefact' ),
		'sh_cg_h1'              => (string) $p['title']['text'], // D78: on-page heading "Maker of Myth: …" (the page title stays "Card-and-Art Game").
		'sh_cg_download_label'  => (string) $p['download_button']['text'],
		'sh_cg_download_name'   => 'shared-heritage-draw-your-artefact-a4',
		'sh_cg_hashtag'         => (string) $p['hashtag']['text'],
	);
	foreach ( (array) $p['cards'] as $c ) {
		$meta[ 'sh_cg_' . $c['group'] . '_' . (int) $c['n'] . '_image' ] = sh_p1124_import_asset( (string) $c['file'], (string) $c['label_read_from_image'] );
	}
	$left += sh_imp_fill_empty( 'post', $id, $meta, 'pages1124_cardgame' );

	// ---- 5.3 How BIG? How small? ----
	$p    = sh_p1124_seed_page( $seed, 'how-big-how-small' );
	$id   = sh_p1124_import_page( 'howbig' );
	$meta = array(
		'sh_hb_hero'        => sh_p1124_import_asset( (string) $p['hero_banner']['file'], 'How BIG? How small?', $spec( 1120, 705 ) ),
		'sh_hb_create_text' => 'Create your own {name} at life-size',
		'sh_hb_link_label'  => (string) $p['pieces'][0]['download_link']['text'],
	);
	foreach ( (array) $p['pieces'] as $pc ) {
		$n     = (int) $pc['n'];
		$title = isset( $pc['title_from_file'] ) && is_string( $pc['title_from_file'] ) ? $pc['title_from_file'] : trim( (string) preg_replace( '/\s*\(.*$/u', '', (string) ( isset( $pc['alt'] ) ? $pc['alt'] : '' ) ) );
		$meta[ "sh_hb_{$n}_title" ]        = $title;
		$meta[ "sh_hb_{$n}_thumb" ]        = sh_p1124_import_asset( (string) $pc['carousel_normal']['file'], '', sh_import_howbig_spec_thumb(), SH_IMPORT_HOWBIG_THUMB_KEY );
		$meta[ "sh_hb_{$n}_thumb_active" ] = sh_p1124_import_asset( (string) $pc['carousel_active']['file'], $title, sh_import_howbig_spec_thumb(), SH_IMPORT_HOWBIG_THUMB_KEY );
		if ( ! empty( $pc['hidden'] ) ) {
			$meta[ "sh_hb_{$n}_hidden" ] = true; // D72: piece 3 — kept, not shown (an admin turns it back on).
		}
		if ( ! empty( $pc['bottom'] ) && is_array( $pc['bottom'] ) ) {
			foreach ( array( 'left', 'right' ) as $side ) {
				if ( ! empty( $pc['bottom'][ $side ]['file'] ) ) {
					$meta[ "sh_hb_{$n}_{$side}" ] = sh_p1124_import_asset( (string) $pc['bottom'][ $side ]['file'], $title, sh_import_howbig_spec_bottom( $n, $side ) );
				}
			}
			if ( ! empty( $pc['bottom']['band']['file'] ) ) {
				$meta[ "sh_hb_{$n}_band" ] = sh_p1124_import_asset( (string) $pc['bottom']['band']['file'], '', $spec( 1120, 228 ) );
			}
		}
		if ( ! empty( $pc['stl_manifest_key'] ) ) {
			$meta[ "sh_hb_{$n}_stl" ] = sh_p1124_import_media( $manifest, (string) $pc['stl_manifest_key'], $title );
		}
	}
	$left += sh_imp_fill_empty( 'post', $id, $meta, 'pages1124_howbig' );

	// ---- 5.5 Shared Histories ----
	$p    = sh_p1124_seed_page( $seed, 'shared-histories' );
	$id   = sh_p1124_import_page( 'histories' );
	$meta = array( 'sh_sh_link_label' => (string) $p['link_text'] );
	foreach ( (array) $p['postcards'] as $c ) {
		$n     = (int) $c['n'];
		$title = (string) $c['title_in_image'];
		$meta[ "sh_sh_{$n}_title" ] = $title;
		$meta[ "sh_sh_{$n}_image" ] = sh_p1124_import_asset( (string) $c['image'], $title, $spec( 250, 354 ) );
		$meta[ "sh_sh_{$n}_pdf" ]   = sh_p1124_import_media( $manifest, (string) $c['pdf_manifest_key'], 'Learning Card ' . chr( 64 + $n ) . ' — ' . $title );
	}
	$left += sh_imp_fill_empty( 'post', $id, $meta, 'pages1124_histories' );

	return 0 === $left;
}
