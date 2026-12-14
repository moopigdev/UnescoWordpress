<?php
/**
 * Events and Activities (D83 · task events) — data: CPT `event` · taxonomy `event_category` · meta `sh_ev_*` · page labels
 * `sh_ev_intro` · `sh_ev_label_*` · admin edit screen (ACF boxes + validation + list columns). Contract: docs/CONTENT-MODEL.md §14.
 * Read API (query / request / URL): inc/events-query.php · cache: inc/events-cache.php.
 *
 * Same machinery as pages-1125-sh55.php (sh_f / sh_core_meta_args / sh_core_acf_field / sh_core_acf_location): the fields work as
 * plain post meta (REST, importer) without ACF; ACF only draws the boxes. Whatever is stored is normalised by the sanitize
 * callbacks below, so a broken value (bad date / time / URL) can never be saved even through REST.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/** Slug of the calendar page (route /events-and-activities/ · template page-events-and-activities.php). */
const SH_EV_PAGE_SLUG = 'events-and-activities';

/** Page labels (D10): key => [admin label, default text]. Field = sh_ev_label_<key> (DESIGN-SPEC §15.11 · defaults = seed events-1215.json page.labels). */
function sh_ev_label_defs(): array {
	return array(
		'details' => array( 'Details button (list rows)', 'Details' ),
		'all_day' => array( 'All-day text', 'All Day' ),
		'today' => array( 'Today button and the "today" tag', 'Today' ),
		'list' => array( 'List view button', 'List' ),
		'grid' => array( 'Grid view button', 'Grid' ),
		'filter' => array( 'Filter button', 'Filter' ),
		'location' => array( 'Location label', 'Location' ),
		'empty' => array( 'Text when a month has no events', 'No events this month.' ),
		'register' => array( "Button of the Details page that opens the event's outside link", 'Register / More info' ),
		'back' => array( 'Back button of the Details page', 'Back' ),
		'calendar' => array( 'Small calendar heading', 'Calendar' ),
		'prev_month' => array( 'Previous-month arrow (screen-reader name)', 'Previous month' ),
		'next_month' => array( 'Next-month arrow (screen-reader name)', 'Next month' ),
		'month' => array( 'Month select label', 'Month' ),
		'year' => array( 'Year select label', 'Year' ),
		'go' => array( 'Go button (no-JS month / year)', 'Go' ),
		'filter_category' => array( 'Filter panel: group heading', 'Category' ),
		'filter_selected' => array( 'Filter counter name ({n} = number)', '{n} selected' ),
		'apply' => array( 'Filter panel: Apply button', 'Apply' ),
		'clear' => array( 'Clear filters link', 'Clear filters' ),
		'empty_filtered' => array( 'Text when the filters match nothing', 'No events match the selected filters.' ),
		'day_n_of_m' => array( 'Multi-day line ({n} of {total})', 'Day {n} of {total}' ),
		'from' => array( 'Multi-day first day: "From 10:00"', 'From' ),
		'until' => array( 'Multi-day last day: "Until 17:00"', 'Until' ),
		'more' => array( 'Grid: "+{n} more" link', '+{n} more' ),
		'date' => array( 'Details page: Date label', 'Date' ),
		'time' => array( 'Details page: Time label', 'Time' ),
		'trail_prefix' => array( 'Trail chip name (screen readers)', 'Animal trail:' ),
		'skip' => array( 'Skip link', 'Skip to events' ),
	);
}

/**
 * Field definitions: group id => [title, target, position, fields].
 *
 * @return array<string, array<string, mixed>>
 */
function sh_ev_field_groups(): array {
	$key = static fn( string $name ): string => 'field_event_' . $name; // Same key scheme as sh_core_acf_field() for group "event".
	$ev  = array(
		sh_f( 'sh_ev_start_date', 'date_picker', 'Start date', array( 'required' => 1, 'display_format' => 'Y-m-d', 'return_format' => 'Y-m-d', 'first_day' => 1, 'instructions' => 'Required to publish. Format YYYY-MM-DD.' ) ),
		sh_f( 'sh_ev_end_date', 'date_picker', 'End date', array( 'display_format' => 'Y-m-d', 'return_format' => 'Y-m-d', 'first_day' => 1, 'instructions' => 'Required to publish — leave empty for a one-day event: it is filled in with the start date. Must not be before the start date.' ) ),
		sh_f( 'sh_ev_all_day', 'true_false', 'All day', array( 'ui' => 1, 'instructions' => 'On = shown as "All Day" (no times). Either this or the start + end time is required to publish.' ) ),
		sh_f( 'sh_ev_start_time', 'time_picker', 'Start time', array( 'required' => 1, 'display_format' => 'H:i', 'return_format' => 'H:i', 'conditional_logic' => array( array( array( 'field' => $key( 'sh_ev_all_day' ), 'operator' => '!=', 'value' => '1' ) ) ), 'instructions' => 'Required to publish unless "All day" is on. Local time of the venue (24-hour, e.g. 07:30). Shown as typed — no time-zone conversion.' ) ),
		sh_f( 'sh_ev_end_time', 'time_picker', 'End time', array( 'required' => 1, 'display_format' => 'H:i', 'return_format' => 'H:i', 'conditional_logic' => array( array( array( 'field' => $key( 'sh_ev_all_day' ), 'operator' => '!=', 'value' => '1' ) ) ), 'instructions' => 'Required to publish unless "All day" is on. 24-hour, e.g. 14:35.' ) ),
		sh_f( 'sh_ev_summary', 'textarea', 'Summary', array( 'rows' => 3, 'required' => 1, 'instructions' => 'Required to publish. Short text of the list / grid. The full text = the editor below.' ) ),
		sh_f( 'sh_ev_location', 'text', 'Location / venue', array( 'required' => 1, 'instructions' => 'Required to publish, e.g. a partner museum, a city, or "Online".' ) ),
		sh_f( 'sh_ev_detail_url', 'url', 'Register / More info link', array( 'instructions' => 'Optional (the event always has its own Details page). Outside website (http/https) for the Register / More info button. Empty = no button.' ) ),
		sh_f( 'sh_ev_trails', 'taxonomy', 'Animal trails', array( 'taxonomy' => 'trail', 'field_type' => 'checkbox', 'add_term' => 0, 'save_terms' => 0, 'load_terms' => 0, 'instructions' => 'Optional — the trails this event is about (shown as links on the Details page).' ) ),
	);
	$page = array();
	foreach ( sh_ev_label_defs() as $k => $def ) {
		$page[] = sh_f( 'sh_ev_label_' . $k, 'text', $def[0], array( 'instructions' => 'Default: ' . $def[1] . ' (empty = the default).' ) );
	}
	array_unshift( $page, sh_f( 'sh_ev_intro', 'textarea', 'Intro text (under the title)', array( 'rows' => 3, 'format' => 'inline_html', 'instructions' => 'Empty = nothing is shown. A blank line starts a new paragraph. Bold: <strong>…</strong>.' ) ) );
	return array(
		'event'    => array(
			'title'    => 'Event details',
			'target'   => array( 'post_type' => 'event' ),
			'position' => 'acf_after_title',
			'fields'   => $ev,
		),
		'event_pg' => array(
			'title'    => 'Events and Activities page · texts',
			'target'   => array( 'page' => SH_EV_PAGE_SLUG ),
			'position' => 'normal',
			'fields'   => $page,
		),
	);
}

/** Valid calendar date → 'Y-m-d' · accepts 'Y-m-d' and ACF's 'Ymd' · '' when not a real date. */
function sh_ev_valid_date( $value ): string {
	$v = is_scalar( $value ) ? trim( (string) $value ) : '';
	if ( preg_match( '/^(\d{4})-?(\d{2})-?(\d{2})$/', $v, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) && (int) $m[1] >= 1900 && (int) $m[1] <= 2200 ) {
		return $m[1] . '-' . $m[2] . '-' . $m[3];
	}
	return '';
}

/** Valid time of day → 'H:i' · accepts 'H:i' and ACF's 'H:i:s' · '' when not valid. */
function sh_ev_valid_time( $value ): string {
	$v = is_scalar( $value ) ? trim( (string) $value ) : '';
	return preg_match( '/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $v, $m ) ? $m[1] . ':' . $m[2] : '';
}

/** Sanitize callback of meta `sh_ev_trails`: list of positive integers (term ids). */
function sh_ev_sanitize_ids( $value ): array {
	$ids = is_array( $value ) ? $value : ( '' === $value || null === $value ? array() : explode( ',', (string) $value ) );
	return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
}

/** http(s) address or ''. */
function sh_ev_sanitize_url( $value ): string {
	$url = is_scalar( $value ) ? trim( (string) $value ) : '';
	return '' !== $url ? (string) esc_url_raw( $url, array( 'http', 'https' ) ) : '';
}

/**
 * Register types, taxonomy and meta.
 */
function sh_ev_register(): void {
	register_post_type(
		'event',
		array(
			'labels'          => array(
				'name'          => 'Events',
				'singular_name' => 'Event',
				'add_new_item'  => 'Add new event',
				'edit_item'     => 'Edit event',
				'all_items'     => 'All events',
				'search_items'  => 'Search events',
				'not_found'     => 'No events found',
			),
			'public'          => true,
			'has_archive'     => false, // The calendar page is the list (D83).
			'show_in_rest'    => true,
			'menu_position'   => 22,
			'menu_icon'       => 'dashicons-calendar-alt',
			'supports'        => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ), // Editor = the full description (Details page) · thumbnail = cover · custom-fields = only so the meta shows in REST (its box is removed below).
			'rewrite'         => array(
				'slug'       => 'event',
				'with_front' => false,
			),
			'capability_type' => 'post',
		)
	);
	register_taxonomy(
		'event_category',
		array( 'event' ),
		array(
			'labels'             => array(
				'name'          => 'Event categories',
				'singular_name' => 'Event category',
				'add_new_item'  => 'Add new event category',
				'edit_item'     => 'Edit event category',
				'all_items'     => 'All event categories',
			),
			'public'             => false, // Only a filter of the calendar — no archive URL of its own.
			'publicly_queryable' => false,
			'show_ui'            => true,
			'hierarchical'       => true, // Checkbox list + "add new" in the event edit screen.
			'show_admin_column'  => true,
			'show_in_rest'       => true,
			'rewrite'            => false,
			'query_var'          => false,
		)
	);
	foreach ( sh_ev_field_groups() as $group ) {
		$post_type = isset( $group['target']['post_type'] ) ? $group['target']['post_type'] : 'page';
		foreach ( $group['fields'] as $f ) {
			$args = sh_core_meta_args( $f, 'edit_post' );
			switch ( $f['name'] ) {
				case 'sh_ev_start_date':
				case 'sh_ev_end_date':
					$args['sanitize_callback'] = 'sh_ev_valid_date';
					break;
				case 'sh_ev_start_time':
				case 'sh_ev_end_time':
					$args['sanitize_callback'] = 'sh_ev_valid_time';
					break;
				case 'sh_ev_detail_url':
					$args['sanitize_callback'] = 'sh_ev_sanitize_url';
					break;
				case 'sh_ev_trails':
					$args['type']              = 'array';
					$args['show_in_rest']      = array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) );
					$args['sanitize_callback'] = 'sh_ev_sanitize_ids';
					break;
			}
			register_post_meta( $post_type, $f['name'], $args );
		}
	}
}
add_action( 'init', 'sh_ev_register', 20 );

/** Cover = featured image: WordPress needs theme support for the CPT (the theme declares none). */
add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'post-thumbnails', array( 'event' ) );
	}
);

/** Classic editor for events (ACF boxes + the description editor; the validation messages show inline). */
add_filter(
	'use_block_editor_for_post_type',
	static fn( $use, $type ) => 'event' === $type ? false : $use,
	10,
	2
);

/**
 * ACF local field groups (edit UI).
 */
function sh_ev_register_acf_groups(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$order = 300;
	foreach ( sh_ev_field_groups() as $id => $group ) {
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
				'position'              => $group['position'],
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
				'active'                => true,
				'show_in_rest'          => 0,
			)
		);
	}
}
add_action( 'acf/init', 'sh_ev_register_acf_groups' );

/** The raw "Custom Fields" box is not for events (the ACF boxes are). */
add_action(
	'add_meta_boxes_event',
	static function (): void {
		remove_meta_box( 'postcustom', 'event', 'normal' );
	},
	99
);
