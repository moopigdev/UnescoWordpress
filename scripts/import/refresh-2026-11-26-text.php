<?php
/**
 * Refresh step 2026-11-26-text (task text5152 · D78): pages 5.1 Museum Passport and 5.2 Card-and-Art Game get the real Figma text
 * (seed content/seed/pages-1124.json · pages[].body.html) instead of Lorem Ipsum.
 *  - post_content of each page is replaced only while it is what the 11-24 importer wrote:
 *    '<p>' . esc_html( body.text_before_d78 ) . '</p>' (as stored by wp_update_post / kses). Anything else = kept_admin.
 *  - 5.2 on-page heading sh_cg_h1 (new field · empty = the page title is shown): set to "Maker of Myth: A New Shared Heritage"
 *    only while it is empty AND the page title is still "Card-and-Art Game" (= what the page showed before); anything else = kept_admin.
 * The page title / menu / slug of 5.2 are not changed. Idempotent: a second run finds the new text and does nothing.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_text_1126(): array {
	return array(
		'2026-11-26-text' => 'D78: pages 5.1 / 5.2 real Figma text instead of Lorem (only while the importer\'s Lorem) · 5.2 on-page heading "Maker of Myth: A New Shared Heritage" (only while empty and the title is "Card-and-Art Game") · an admin\'s value stays: kept_admin',
	);
}

// The function below needs WordPress (never called by bundle-files.php).

/**
 * Run the step. Returns false while a page is not on the site (pages1124 not imported yet) → tried again next time.
 *
 * @param string $step Step id.
 */
function sh_import_refresh_text_1126( string $step ): bool {
	if ( '2026-11-26-text' !== $step ) {
		return true;
	}
	$seed = sh_imp_json( sh_imp_config()['content'] . '/seed/pages-1124.json' );
	$done = true;
	foreach ( array( 'museum-passport', 'card-and-art-game' ) as $key ) { // Seed key = page path.
		$page = sh_import_1124_page( $key );
		if ( ! $page ) {
			sh_imp_count( 'skipped', 'page_not_yet:' . $key );
			$done = false;
			continue;
		}
		$b   = (array) sh_p1124_seed_page( $seed, $key )['body'];
		$new = wp_kses_post( trim( (string) $b['html'] ) );
		$old = '<p>' . esc_html( trim( (string) $b['text_before_d78'] ) ) . '</p>';
		$cur = trim( (string) get_post_field( 'post_content', $page, 'raw' ) );
		if ( $cur === $old || $cur === wp_kses_post( $old ) ) { // The importer's Lorem (before / after kses).
			$res = wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $new ) ), true );
			if ( is_wp_error( $res ) ) {
				throw new RuntimeException( 'page text: ' . $res->get_error_message() );
			}
			sh_imp_count( 'updated', 'text_' . $key . '_body' );
		} elseif ( $cur !== $new ) {
			sh_imp_keep( "page:$key post_content (text set on the site · D78 text not applied)" );
		}
	}

	$page = sh_import_1124_page( 'card-and-art-game' );
	if ( $page ) {
		$t     = (array) sh_p1124_seed_page( $seed, 'card-and-art-game' )['title'];
		$cur   = trim( (string) get_post_meta( $page, 'sh_cg_h1', true ) );
		$title = (string) get_post_field( 'post_title', $page, 'raw' );
		if ( '' === $cur && (string) $t['text_before_d78'] === $title ) {
			sh_imp_meta( 'post', $page, array( 'sh_cg_h1' => (string) $t['text'] ) );
			sh_imp_count( 'updated', 'text_cardgame_h1' );
		} elseif ( '' === $cur ) {
			sh_imp_keep( "page:card-and-art-game post_title ('$title' set on the site · D78 heading not applied)" );
		} elseif ( $cur !== (string) $t['text'] ) {
			sh_imp_keep( "page:card-and-art-game sh_cg_h1 ('$cur' set on the site · D78 heading not applied)" );
		}
	}
	return $done;
}
