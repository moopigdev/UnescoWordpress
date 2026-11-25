<?php
/**
 * Theme side of page 5.5 "Understanding Shared Histories" (task sh55p · D74 · D76 · DESIGN-SPEC §13): asset slug (sh55.css / sh55.js),
 * body class, Back button after the footer, read helpers (fields sh_th_* come from the mu-plugin inc/pages-1125-sh55*.php).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

/** Template basename of the page (slug hierarchy: page-<slug>.php). */
const SH55_TEMPLATE = 'page-understanding-shared-histories';

/**
 * True while the 5.5 template is the one WordPress chose.
 */
function sh55_is_page(): bool {
	return isset( $GLOBALS['sh_current_template'] ) && SH55_TEMPLATE === $GLOBALS['sh_current_template'];
}

/**
 * Template → asset slug sh55 (assets/css/sh55.css · assets/js/sh55.js).
 *
 * @param array<string, string> $map Template basename => asset slug.
 * @return array<string, string>
 */
function sh55_slug_map( $map ) {
	if ( is_array( $map ) ) {
		$map[ SH55_TEMPLATE ] = 'sh55';
	}
	return $map;
}
add_filter( 'sh_template_slug_map', 'sh55_slug_map' );

/**
 * Body classes: sh55-page.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sh55_body_class( $classes ) {
	if ( is_array( $classes ) && sh55_is_page() ) {
		$classes[] = 'sh55-page';
	}
	return $classes;
}
add_filter( 'body_class', 'sh55_body_class' );

/**
 * Back button after the footer logos (like the other Zone 5 pages · §11.0) — to the Zone 5 page.
 */
function sh55_back_after_footer(): void {
	if ( ! sh55_is_page() ) {
		return;
	}
	$zone5 = get_term_link( 'zone-5', 'zone' );
	echo '<div class="sh-container sh55-back">';
	get_template_part( 'template-parts/common/back-button', null, array( 'url' => is_string( $zone5 ) ? $zone5 : home_url( '/' ) ) );
	echo '</div>';
}
add_action( 'wp_footer', 'sh55_back_after_footer', 1 );

/**
 * Text field (trimmed).
 *
 * @param int    $id  Page id.
 * @param string $key Name without the sh_th_ prefix.
 */
function sh55_t( int $id, string $key ): string {
	return trim( (string) get_post_meta( $id, 'sh_th_' . $key, true ) );
}

/**
 * Textarea (inline_html) as paragraphs of safe HTML ([] when empty) — sh_rich_paragraphs() of the mu-plugin.
 *
 * @param int    $id  Page id.
 * @param string $key Name without the prefix.
 * @return string[]
 */
function sh55_p( int $id, string $key ): array {
	$v = sh55_t( $id, $key );
	return '' !== $v && function_exists( 'sh_rich_paragraphs' ) ? sh_rich_paragraphs( $v ) : array();
}

/**
 * "one item per line" field → list of non-empty lines.
 *
 * @param int    $id  Page id.
 * @param string $key Name without the prefix.
 * @return string[]
 */
function sh55_lines( int $id, string $key ): array {
	$out = preg_split( '/\R/u', sh55_t( $id, $key ) );
	return array_values( array_filter( array_map( 'trim', is_array( $out ) ? $out : array() ), static fn( $l ) => '' !== $l ) );
}

/**
 * <img> of an image field ('' when none) — width/height from the file, lazy unless told otherwise.
 *
 * @param int                  $id   Page id.
 * @param string               $key  Name without the prefix.
 * @param array<string, mixed> $attr img attributes.
 */
function sh55_img( int $id, string $key, array $attr = array() ): string {
	return function_exists( 'sh_p1124_img' ) ? sh_p1124_img( $id, 'sh_th_' . $key, $attr + array( 'loading' => 'lazy' ) ) : '';
}

/**
 * The PDF of a file field: url · display name · size label ("PDF · 4.1 MB": MB = 10^6 · one decimal under 10 MB) — read from the real
 * attachment (an admin who replaces the file changes the label). null = no file → the button is not shown.
 *
 * @param int    $id  Page id.
 * @param string $key Name without the prefix.
 * @return array{url:string,name:string,size:string}|null
 */
function sh55_file( int $id, string $key ): ?array {
	$att = absint( get_post_meta( $id, 'sh_th_' . $key, true ) );
	if ( ! $att || 'attachment' !== get_post_type( $att ) ) {
		return null;
	}
	$url = wp_get_attachment_url( $att );
	if ( ! is_string( $url ) || '' === $url ) {
		return null;
	}
	$path  = get_attached_file( $att );
	$bytes = is_string( $path ) && is_file( $path ) ? (int) filesize( $path ) : 0;
	$mb    = $bytes / 1000000;
	$ext   = strtoupper( (string) pathinfo( (string) $path, PATHINFO_EXTENSION ) );
	$size  = $bytes > 0 ? ( $ext ?: 'FILE' ) . ' · ' . ( $mb < 10 ? number_format_i18n( round( $mb, 1 ), 1 ) : number_format_i18n( round( $mb ) ) ) . ' MB' : ( $ext ?: 'FILE' );
	$title = trim( (string) get_the_title( $att ) );
	$name  = '' !== $title ? $title . ( '' !== $ext ? '.' . strtolower( $ext ) : '' ) : basename( (string) $path );
	return array(
		'url'  => $url,
		'name' => $name,
		'size' => $size,
	);
}

/** Download icon (tray + arrow down) · external icon (arrow up-right) · arrow right. */
function sh55_icon( string $kind ): string {
	$paths = array(
		'down'  => '<path d="M10 3v9m0 0-3.5-3.5M10 12l3.5-3.5M3.5 13v3.5h13V13"/>',
		'ext'   => '<path d="M6 14 14 6m0 0H7.5M14 6v6.5"/>',
		'right' => '<path d="M4 10h11m0 0-4-4m4 4-4 4"/>',
	);
	return '<svg class="sh55-ico" viewBox="0 0 20 20" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $kind ] ?? '' ) . '</svg>';
}

/**
 * Download button A (large) — nothing when the file is missing.
 *
 * @param string                                      $label Button text (doc text).
 * @param array{url:string,name:string,size:string}|null $file  sh55_file().
 */
function sh55_btn_a( string $label, ?array $file ): string {
	if ( null === $file || '' === $label ) {
		return '';
	}
	return '<a class="sh55-dl sh55-dl--a" href="' . esc_url( $file['url'] ) . '" download="' . esc_attr( $file['name'] ) . '" type="application/pdf">'
		. '<span class="sh55-dl__icon">' . sh55_icon( 'down' ) . '</span>'
		. '<span class="sh55-dl__text"><span class="sh55-dl__label">' . esc_html( $label ) . '</span><span class="sh55-dl__file" title="' . esc_attr( $file['name'] ) . '">' . esc_html( $file['name'] ) . '</span></span>'
		. '<span class="sh55-dl__size">' . esc_html( $file['size'] ) . '</span></a>';
}

/**
 * Compact language button B ("DOWNLOAD IN THAI" + size).
 *
 * @param string                                      $label Button text.
 * @param array{url:string,name:string,size:string}|null $file  sh55_file().
 * @param string                                      $unit  "Unit 1" (for the aria-label).
 */
function sh55_btn_b( string $label, ?array $file, string $unit ): string {
	if ( null === $file || '' === $label ) {
		return '';
	}
	$lang = ucwords( strtolower( trim( (string) preg_replace( '/^DOWNLOAD IN\s+/i', '', $label ) ) ) );
	$aria = sprintf( 'Download %s in %s (%s), %s', $unit, $lang, $file['name'], $file['size'] );
	return '<a class="sh55-dl sh55-dl--b" href="' . esc_url( $file['url'] ) . '" download="' . esc_attr( $file['name'] ) . '" type="application/pdf" aria-label="' . esc_attr( $aria ) . '">'
		. '<span class="sh55-dl__icon">' . sh55_icon( 'down' ) . '</span>'
		. '<span class="sh55-dl__label">' . esc_html( $label ) . '</span>'
		. '<span class="sh55-dl__size">' . esc_html( $file['size'] ) . '</span></a>';
}

/**
 * Footer bar of a card that is a download (variant C) — markup only (the card itself is the <a>).
 *
 * @param array{url:string,name:string,size:string} $file sh55_file().
 */
function sh55_card_bar( array $file ): string {
	return '<span class="sh55-cbar">' . sh55_icon( 'down' ) . '<span class="sh55-cbar__size">' . esc_html( $file['size'] ) . '</span>' . sh55_icon( 'right' ) . '</span>';
}

/**
 * External link button D (Apps).
 *
 * @param string $label Button text.
 * @param string $url   Address (http/https).
 * @param string $ext   Tag text ("External").
 */
function sh55_btn_d( string $label, string $url, string $ext ): string {
	$url = (string) esc_url_raw( $url, array( 'http', 'https' ) );
	if ( '' === $url || '' === $label ) {
		return '';
	}
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	return '<a class="sh55-dl sh55-dl--a sh55-dl--d" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer nofollow">'
		. '<span class="sh55-dl__icon">' . sh55_icon( 'ext' ) . '</span>'
		. '<span class="sh55-dl__text"><span class="sh55-dl__label">' . esc_html( $label ) . '</span><span class="sh55-dl__file">' . esc_html( $host ) . '</span></span>'
		. ( '' !== $ext ? '<span class="sh55-dl__size">' . esc_html( $ext ) . '</span>' : '' ) . '</a>';
}

/**
 * Text with the words $link made a link to $url (new tab) — rest escaped.
 *
 * @param string $text Text before the link words.
 * @param string $link Link words.
 * @param string $url  Address.
 */
function sh55_note( string $text, string $link, string $url ): string {
	$url  = (string) esc_url_raw( $url, array( 'http', 'https' ) );
	$html = esc_html( $text );
	if ( '' !== $link ) {
		$html .= ( '' !== $text ? ' ' : '' ) . ( '' !== $url ? '<a class="sh55-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link ) . '</a>' : esc_html( $link ) );
	}
	return $html;
}
