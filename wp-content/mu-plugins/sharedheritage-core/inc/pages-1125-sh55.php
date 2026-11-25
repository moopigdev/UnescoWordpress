<?php
/**
 * Page 5.5 "Understanding Shared Histories — A Teaching Package for Southeast Asia" (D74 · task sh55 · DESIGN-SPEC §13).
 * A plain `page` (route = slug `understanding-shared-histories`); every text / picture / PDF it shows is an editable field
 * `sh_th_*` (D10). Same machinery as pages-1124.php (sh_f / sh_core_meta_args / sh_core_acf_field / sh_core_acf_location) and
 * the same reason for numbered slots (ACF free has no repeater). The field list is built here (inc/pages-1125-sh55-fields.php);
 * the key scheme is documented in docs/CONTENT-MODEL.md §13.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/** Slug · title of the page (title = the H1 the doc prints, DESIGN-SPEC §13.14). */
const SH_TH_SLUG  = 'understanding-shared-histories';
const SH_TH_TITLE = 'UNDERSTANDING SHARED HISTORIES';

/** Lesson slots per unit (Unit 1–4 use 6 · 5 · 7 · 7 — one spare) · gallery slots per app (5 · 3 — one spare). */
const SH_TH_LESSON_SLOTS = 8;
const SH_TH_APP_IMAGES   = 6;

/**
 * The four languages of the per-unit "DOWNLOAD IN <language>" buttons (D76), in the order of the doc: slot => [slug, language code].
 * Fixed; the button text and the PDF of every unit are fields (u<unit>_lang_<slot>_btn / _file).
 *
 * @return array<int, array{0:string,1:string}>
 */
function sh_th_langs(): array {
	return array(
		1 => array( 'indonesian', 'id' ),
		2 => array( 'khmer', 'km' ),
		3 => array( 'thai', 'th' ),
		4 => array( 'vietnamese', 'vi' ),
	);
}

/**
 * Field groups of the page (id => [title, target, fields]) — see pages-1125-sh55-fields.php for the lists.
 *
 * @return array<string, array<string, mixed>>
 */
function sh_th_field_groups(): array {
	static $groups = null;
	if ( null !== $groups ) {
		return $groups;
	}
	$target = array( 'page' => SH_TH_SLUG );
	$groups = array();
	foreach ( sh_th_group_lists() as $id => $def ) {
		$groups[ 'sh55_' . $id ] = array(
			'title'  => '5.5 · ' . $def[0],
			'target' => $target,
			'fields' => $def[1],
		);
	}
	return $groups;
}

/**
 * Data fields (no tabs / messages) of every group of the page.
 *
 * @param string $group Group id (sh55_…) or '' for all groups.
 * @return array<int, array<string, mixed>>
 */
function sh_th_group_fields( string $group = '' ): array {
	$out = array();
	foreach ( sh_th_field_groups() as $id => $def ) {
		if ( '' !== $group && $group !== $id ) {
			continue;
		}
		foreach ( $def['fields'] as $f ) {
			if ( ! in_array( $f['type'], array( 'tab', 'message' ), true ) ) {
				$out[] = $f;
			}
		}
	}
	return $out;
}

/**
 * Register the fields as page meta (sanitize + REST; works without ACF). `url` fields keep %-codes (sh_th_sanitize_url).
 */
function sh_th_register_meta(): void {
	foreach ( sh_th_group_fields() as $field ) {
		$args = sh_core_meta_args( $field, 'edit_post' );
		if ( 'url' === $field['type'] ) {
			$args['sanitize_callback'] = 'sh_th_sanitize_url';
		}
		register_post_meta( 'page', $field['name'], $args );
	}
}
add_action( 'init', 'sh_th_register_meta', 20 );

/**
 * A web address typed in a field: http(s) only (anything else is dropped) · % codes kept.
 *
 * @param mixed $value Raw value.
 */
function sh_th_sanitize_url( $value ): string {
	$url = is_scalar( $value ) ? trim( (string) $value ) : '';
	return '' !== $url ? (string) esc_url_raw( $url, array( 'http', 'https' ) ) : '';
}

/**
 * ACF local field groups (edit UI) of the page.
 */
function sh_th_register_acf_groups(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$order = 200;
	foreach ( sh_th_field_groups() as $id => $group ) {
		$location = sh_core_acf_location( $group['target'] );
		if ( null === $location ) {
			continue; // Page not created yet.
		}
		$fields = array();
		foreach ( $group['fields'] as $i => $field ) {
			$fields[] = sh_core_acf_field( $id, $field, (int) $i );
		}
		acf_add_local_field_group(
			array(
				'key'                   => 'group_sh_' . $id,
				'title'                 => $group['title'],
				'fields'                => $fields,
				'location'              => $location,
				'menu_order'            => $order++,
				'position'              => 'normal',
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
				'active'                => true,
				'show_in_rest'          => 0,
			)
		);
	}
}
add_action( 'acf/init', 'sh_th_register_acf_groups' );
