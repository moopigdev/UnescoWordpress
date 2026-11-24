<?php
/**
 * Theme side of the six D68 pages (task pages1124): asset slug, page JS, body class, Back button after the footer,
 * small read helpers. Fields: mu-plugin inc/pages-1124.php · DESIGN-SPEC §11.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

/**
 * Key (museums · index · passport · cardgame · howbig · histories) of the page template WordPress chose, or ''.
 */
function sh_p1124_current_key(): string {
	$template = isset( $GLOBALS['sh_current_template'] ) ? (string) $GLOBALS['sh_current_template'] : '';
	if ( '' === $template || ! function_exists( 'sh_p1124_pages' ) ) {
		return '';
	}
	foreach ( sh_p1124_pages() as $key => $def ) {
		if ( $def['template'] === $template ) {
			return (string) $key;
		}
	}
	return '';
}

/**
 * All six templates share assets/css/pages1124.css (inc/enqueue.php resolves template → slug).
 *
 * @param array<string, string> $map Template basename => asset slug.
 * @return array<string, string>
 */
function sh_p1124_slug_map( $map ) {
	if ( ! is_array( $map ) || ! function_exists( 'sh_p1124_pages' ) ) {
		return $map;
	}
	foreach ( sh_p1124_pages() as $def ) {
		$map[ $def['template'] ] = 'pages1124';
	}
	return $map;
}
add_filter( 'sh_template_slug_map', 'sh_p1124_slug_map' );

/**
 * Page scripts: only the two interactive pages get one.
 */
function sh_p1124_enqueue(): void {
	$key = sh_p1124_current_key();
	if ( 'cardgame' === $key ) {
		sh_enqueue_asset( 'sh-p1124-cardgame', 'assets/js/pages1124-cardgame.js', array( 'sh-base' ) );
	} elseif ( 'howbig' === $key ) {
		sh_enqueue_asset( 'sh-p1124-howbig', 'assets/js/pages1124-howbig.js', array( 'sh-base' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'sh_p1124_enqueue', 20 );

/**
 * Body classes: sh-pg1124 + sh-pg1124--<key> (not sh-p1124: that is the content wrapper).
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sh_p1124_body_class( $classes ) {
	$key = sh_p1124_current_key();
	if ( '' !== $key && is_array( $classes ) ) {
		$classes[] = 'sh-pg1124';
		$classes[] = 'sh-pg1124--' . $key;
	}
	return $classes;
}
add_filter( 'body_class', 'sh_p1124_body_class' );

/**
 * Back button after the footer logos (Figma: Footer, then Back · DESIGN-SPEC §11.0) — to the Zone 5 page.
 * Printed from wp_footer, which footer.php calls right after </footer>. Pages 5.1 · 5.2 · 5.3 · 5.5 only.
 */
function sh_p1124_back_after_footer(): void {
	if ( ! in_array( sh_p1124_current_key(), array( 'passport', 'cardgame', 'howbig', 'histories' ), true ) ) {
		return;
	}
	$zone5 = get_term_link( 'zone-5', 'zone' );
	$url   = is_string( $zone5 ) ? $zone5 : home_url( '/' );
	echo '<div class="sh-container sh-p1124-back">';
	get_template_part( 'template-parts/common/back-button', null, array( 'url' => $url ) );
	echo '</div>';
}
add_action( 'wp_footer', 'sh_p1124_back_after_footer', 1 );

/**
 * <img> of an attachment stored in page meta. '' when the field is empty.
 *
 * @param int                  $post_id Page id.
 * @param string               $key     Meta key (image field).
 * @param array<string, mixed> $attr    img attributes (class · alt · loading · fetchpriority · sizes …).
 */
function sh_p1124_img( int $post_id, string $key, array $attr = array() ): string {
	$id = absint( get_post_meta( $post_id, $key, true ) );
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return '';
	}
	if ( ! isset( $attr['alt'] ) ) {
		$attr['alt'] = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	}
	$attr += array( 'decoding' => 'async' );
	return (string) wp_get_attachment_image( $id, 'full', false, $attr );
}

/**
 * Alt text of an image field ('' when none).
 *
 * @param int    $post_id Page id.
 * @param string $key     Meta key.
 */
function sh_p1124_alt( int $post_id, string $key ): string {
	$id = absint( get_post_meta( $post_id, $key, true ) );
	return $id ? trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) : '';
}

/**
 * Page body (post_content) through the normal content filters.
 *
 * @param int $post_id Page id.
 */
function sh_p1124_body( int $post_id ): string {
	$post = get_post( $post_id );
	return ( $post instanceof WP_Post && '' !== trim( $post->post_content ) ) ? (string) apply_filters( 'the_content', $post->post_content ) : '';
}

/**
 * Plain text → escaped HTML in which every http(s) address is a link opening in a new tab (D68-2).
 * The text of the link = the address; a closing sentence mark / quote / unbalanced ")" after it is not part of it.
 *
 * @param string $text One reference.
 */
function sh_p1124_linkify( string $text ): string {
	$parts = preg_split( '~(https?://[^\s<>"]+)~u', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return esc_html( $text );
	}
	$out = '';
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 2 ) {
			$out .= esc_html( $part );
			continue;
		}
		$url  = $part;
		$tail = '';
		while ( '' !== $url && preg_match( '~[.,;:!?\'’”"]$|\)$~u', $url, $m ) ) {
			if ( ')' === $m[0] && substr_count( $url, '(' ) >= substr_count( $url, ')' ) ) {
				break;
			}
			$len  = strlen( $m[0] );
			$tail = substr( $url, -$len ) . $tail;
			$url  = substr( $url, 0, -$len );
		}
		$out .= '<a class="sh-index__link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>' . esc_html( $tail );
	}
	return $out;
}
