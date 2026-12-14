<?php
/**
 * Events (D83(6)) — an event cannot stay published unless it is complete (the client's Sheet): title · start date · end date
 * (a one-day event gets the start date automatically) · start + end time OR "All day" · summary · description · location ·
 * at least one category. A draft is always saved, whatever is missing (nothing typed is lost). `detail_url` stays optional.
 *
 * The check runs AFTER the save (`save_post` priority 20 — after ACF stores its fields at 10 — and rest_after_insert_event), when the fields and categories
 * are already stored — so it covers the edit screen, Quick Edit, Bulk Edit, REST and the importer alike. An incomplete event
 * that is being published / scheduled goes back to draft and the admin gets a notice naming what is missing.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * What an event still lacks to be published (admin labels). Empty array = complete.
 *
 * @param int $post_id Event id.
 * @return string[]
 */
function sh_ev_missing( int $post_id ): array {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return array();
	}
	$miss  = array();
	$start = sh_ev_valid_date( get_post_meta( $post_id, 'sh_ev_start_date', true ) );
	$end   = sh_ev_valid_date( get_post_meta( $post_id, 'sh_ev_end_date', true ) );
	if ( '' === trim( (string) $post->post_title ) || 'Auto Draft' === $post->post_title ) {
		$miss[] = 'Title';
	}
	if ( '' === $start ) {
		$miss[] = 'Start date';
	}
	if ( '' === $end || ( '' !== $start && $end < $start ) ) {
		$miss[] = 'End date'; // Only reachable when the start date is missing too (a one-day event is filled in) or the end is before the start.
	}
	if ( '1' !== (string) get_post_meta( $post_id, 'sh_ev_all_day', true ) ) {
		if ( '' === sh_ev_valid_time( get_post_meta( $post_id, 'sh_ev_start_time', true ) ) ) {
			$miss[] = 'Start time (or tick All day)';
		}
		if ( '' === sh_ev_valid_time( get_post_meta( $post_id, 'sh_ev_end_time', true ) ) ) {
			$miss[] = 'End time (or tick All day)';
		}
	}
	if ( '' === trim( (string) get_post_meta( $post_id, 'sh_ev_summary', true ) ) ) {
		$miss[] = 'Summary';
	}
	if ( '' === trim( wp_strip_all_tags( (string) $post->post_content ) ) ) {
		$miss[] = 'Description (the editor)';
	}
	if ( '' === trim( (string) get_post_meta( $post_id, 'sh_ev_location', true ) ) ) {
		$miss[] = 'Location';
	}
	$cats = wp_get_object_terms( $post_id, 'event_category', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $cats ) || ! $cats ) {
		$miss[] = 'Category (at least one)';
	}
	return $miss;
}

/**
 * One-day event: an empty end date becomes the start date (stored, so queries and the edit screen agree).
 *
 * @param int $post_id Event id.
 */
function sh_ev_fill_end_date( int $post_id ): void {
	$start = sh_ev_valid_date( get_post_meta( $post_id, 'sh_ev_start_date', true ) );
	if ( '' !== $start && '' === sh_ev_valid_date( get_post_meta( $post_id, 'sh_ev_end_date', true ) ) ) {
		update_post_meta( $post_id, 'sh_ev_end_date', $start );
	}
}

/**
 * After the event and its fields are stored: fill the end date · publish only when complete.
 *
 * @param int $post_id Event id.
 */
function sh_ev_guard( $post_id ): void {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );
	if ( ! $post instanceof WP_Post || 'event' !== $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	sh_ev_fill_end_date( $post_id );
	if ( ! in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
		return;
	}
	$miss = sh_ev_missing( $post_id );
	if ( ! $miss ) {
		return;
	}
	remove_action( 'save_post', 'sh_ev_guard_on_save', 20 );
	wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
	add_action( 'save_post', 'sh_ev_guard_on_save', 20 );
	$uid = get_current_user_id();
	if ( $uid ) { // Shown once on the next admin page (any path: edit screen · Quick Edit · Bulk Edit).
		set_transient( 'sh_ev_blocked_' . $uid, array( 'title' => get_the_title( $post_id ), 'missing' => $miss ), 300 );
	}
}
/**
 * `save_post` (not `save_post_event`): ACF stores its fields on `save_post` priority 10 — `save_post_event` fires BEFORE it.
 * A REST request is checked later by rest_after_insert_event (its meta is written after wp_insert_post).
 *
 * @param int $post_id Post id.
 */
function sh_ev_guard_on_save( $post_id ): void {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	sh_ev_guard( $post_id );
}
add_action( 'save_post', 'sh_ev_guard_on_save', 20 );
add_action( 'rest_after_insert_event', static fn( $post ) => sh_ev_guard( $post instanceof WP_Post ? $post->ID : 0 ) );

/**
 * Notices: "not published — missing …" (once) · and on the edit screen of an unpublished event what it still lacks.
 */
function sh_ev_guard_notices(): void {
	$uid  = get_current_user_id();
	$hold = $uid ? get_transient( 'sh_ev_blocked_' . $uid ) : false;
	if ( is_array( $hold ) ) {
		delete_transient( 'sh_ev_blocked_' . $uid );
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
			esc_html( sprintf( 'Event "%s" was not published — it was saved as a draft.', (string) $hold['title'] ) ),
			esc_html( 'Still missing: ' . implode( ' · ', (array) $hold['missing'] ) . '.' )
		);
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$post   = get_post();
	if ( $screen && 'event' === $screen->post_type && 'post' === $screen->base && $post instanceof WP_Post && ! in_array( $post->post_status, array( 'publish', 'future', 'auto-draft' ), true ) && ! is_array( $hold ) ) {
		$miss = sh_ev_missing( (int) $post->ID );
		if ( $miss ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( 'This draft cannot be published yet. Still missing: ' . implode( ' · ', $miss ) . '.' ) );
		}
	}
}
add_action( 'admin_notices', 'sh_ev_guard_notices' );

/**
 * Edit screen: "required to publish" list above the title + * marks on the title · editor · category box.
 *
 * @param WP_Post $post Event being edited.
 */
function sh_ev_required_box( $post ): void {
	if ( ! $post instanceof WP_Post || 'event' !== $post->post_type ) {
		return;
	}
	$miss = 'auto-draft' === $post->post_status ? array() : sh_ev_missing( (int) $post->ID );
	echo '<style>#titlewrap::before{content:"Title *";display:block;font-weight:600;margin:0 0 4px}#postdivrich::before{content:"Description * (full text of the Details page)";display:block;font-weight:600;margin:12px 0 4px}#event_categorydiv .postbox-header h2::after{content:" *";color:#d63638}.sh-ev-req li{margin:0}.sh-ev-req .is-miss{color:#d63638}</style>';
	echo '<div class="notice notice-info inline sh-ev-req"><p><strong>' . esc_html__( 'Required to publish (marked *). A draft can always be saved.', 'sharedheritage' ) . '</strong></p><ul style="list-style:disc;margin:0 0 8px 20px">';
	foreach ( array( 'Title', 'Start date', 'End date', 'Start time (or tick All day)', 'End time (or tick All day)', 'Summary', 'Description (the editor)', 'Location', 'Category (at least one)' ) as $label ) {
		$bad = in_array( $label, $miss, true ) && 'End date' !== $label;
		echo '<li' . ( $bad ? ' class="is-miss"' : '' ) . '>' . esc_html( $label ) . ( 'End date' === $label ? esc_html( ' — empty = one-day event (filled in automatically)' ) : '' ) . '</li>';
	}
	echo '</ul><p style="margin-top:0">' . esc_html__( 'Optional: Register / More info link · animal trails · cover picture.', 'sharedheritage' ) . '</p></div>';
}
add_action( 'edit_form_top', 'sh_ev_required_box' );

/** After a blocked publish the edit screen says "draft updated", not "published" (the notice above explains why). */
add_filter(
	'redirect_post_location',
	static function ( $location, $post_id ) {
		$uid = get_current_user_id();
		return ( $uid && 'event' === get_post_type( (int) $post_id ) && false !== get_transient( 'sh_ev_blocked_' . $uid ) ) ? add_query_arg( 'message', 10, (string) $location ) : $location;
	},
	10,
	2
);
