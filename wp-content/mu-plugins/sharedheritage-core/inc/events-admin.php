<?php
/**
 * Events (D83) — admin side: validation of the event edit screen (a wrong date / time / URL is refused with a message and
 * nothing is saved) · list columns (start date sortable · categories) · default order = start date. Data: inc/events.php.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * The value another field of the event form is being saved with (ACF posts `acf[<field key>]`; the nonce was checked by ACF).
 *
 * @param string $name Meta key (sh_ev_…).
 */
function sh_ev_posted( string $name ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- inside acf/validate_value: ACF verified its nonce.
	$acf = isset( $_POST['acf'] ) && is_array( $_POST['acf'] ) ? wp_unslash( $_POST['acf'] ) : array();
	$v   = $acf[ 'field_event_' . $name ] ?? '';
	return is_scalar( $v ) ? trim( (string) $v ) : '';
}

/**
 * ACF validation (runs before saving; returns true or the message shown beside the field).
 *
 * @param mixed                $valid Current result.
 * @param mixed                $value Submitted value.
 * @param array<string, mixed> $field ACF field.
 * @return mixed
 */
function sh_ev_validate( $valid, $value, $field ) {
	if ( true !== $valid ) {
		return $valid;
	}
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	$name  = (string) ( $field['name'] ?? '' );
	$start = sh_ev_valid_date( sh_ev_posted( 'sh_ev_start_date' ) );
	$end   = sh_ev_valid_date( sh_ev_posted( 'sh_ev_end_date' ) );
	$all   = '1' === sh_ev_posted( 'sh_ev_all_day' );
	switch ( $name ) {
		case 'sh_ev_start_date':
		case 'sh_ev_end_date':
			if ( '' !== $value && '' === sh_ev_valid_date( $value ) ) {
				return 'This is not a real date. Use YYYY-MM-DD, e.g. 2026-12-24.';
			}
			if ( 'sh_ev_end_date' === $name && '' !== $value && '' !== $start && sh_ev_valid_date( $value ) < $start ) {
				return 'The end date is before the start date. Leave it empty for a one-day event.';
			}
			break;
		case 'sh_ev_start_time':
			if ( '' === $value && ! $all ) {
				return 'Set a start time, or turn on "All day".';
			}
			if ( '' !== $value && '' === sh_ev_valid_time( $value ) ) {
				return 'This is not a valid time. Use 24-hour HH:MM, e.g. 07:30.';
			}
			break;
		case 'sh_ev_end_time':
			if ( '' === $value && ! $all ) {
				return 'Set an end time, or turn on "All day".';
			}
			if ( '' !== $value && '' === sh_ev_valid_time( $value ) ) {
				return 'This is not a valid time. Use 24-hour HH:MM, e.g. 14:35.';
			}
			$st = sh_ev_valid_time( sh_ev_posted( 'sh_ev_start_time' ) );
			if ( '' !== $value && ! $all && '' !== $st && ( '' === $end || $end === $start ) && sh_ev_valid_time( $value ) < $st ) {
				return 'The end time is before the start time (for a one-day event).';
			}
			break;
		case 'sh_ev_detail_url':
			if ( '' !== $value && '' === sh_ev_sanitize_url( $value ) ) {
				return 'Enter a full web address starting with http:// or https://.';
			}
			break;
	}
	return $valid;
}

/**
 * Hook the validation on the event fields.
 */
function sh_ev_register_validation(): void {
	foreach ( array( 'sh_ev_start_date', 'sh_ev_end_date', 'sh_ev_start_time', 'sh_ev_end_time', 'sh_ev_detail_url' ) as $name ) {
		add_filter( 'acf/validate_value/name=' . $name, 'sh_ev_validate', 10, 3 );
	}
}
add_action( 'acf/init', 'sh_ev_register_validation' );

/**
 * List columns of the events table: Start date (sortable) after the title.
 *
 * @param array<string, string> $cols Columns.
 * @return array<string, string>
 */
function sh_ev_columns( $cols ): array {
	$out = array();
	foreach ( (array) $cols as $k => $label ) {
		$out[ $k ] = $label;
		if ( 'title' === $k ) {
			$out['sh_ev_start'] = 'Start date';
		}
	}
	return $out;
}
add_filter( 'manage_event_posts_columns', 'sh_ev_columns' );

/**
 * Cell of the Start date column.
 *
 * @param string $col     Column.
 * @param int    $post_id Post.
 */
function sh_ev_column_cell( $col, $post_id ): void {
	if ( 'sh_ev_start' !== $col ) {
		return;
	}
	$start = sh_ev_valid_date( get_post_meta( (int) $post_id, 'sh_ev_start_date', true ) );
	$end   = sh_ev_valid_date( get_post_meta( (int) $post_id, 'sh_ev_end_date', true ) );
	if ( '' === $start ) {
		echo '<em>' . esc_html__( 'No date', 'sharedheritage' ) . '</em>';
		return;
	}
	echo esc_html( $start . ( '' !== $end && $end !== $start ? ' → ' . $end : '' ) );
	if ( '1' === (string) get_post_meta( (int) $post_id, 'sh_ev_all_day', true ) ) {
		echo ' · ' . esc_html__( 'all day', 'sharedheritage' );
	} elseif ( '' !== sh_ev_valid_time( get_post_meta( (int) $post_id, 'sh_ev_start_time', true ) ) ) {
		echo ' · ' . esc_html( sh_ev_valid_time( get_post_meta( (int) $post_id, 'sh_ev_start_time', true ) ) );
	}
}
add_action( 'manage_event_posts_custom_column', 'sh_ev_column_cell', 10, 2 );

/**
 * Column is sortable.
 *
 * @param array<string, string> $cols Sortable columns.
 * @return array<string, mixed>
 */
function sh_ev_sortable( $cols ): array {
	$cols = (array) $cols;
	$cols['sh_ev_start'] = array( 'sh_ev_start', true ); // true = first click sorts descending (newest first, like the default).
	return $cols;
}
add_filter( 'manage_edit-event_sortable_columns', 'sh_ev_sortable' );

/**
 * Events table: order by start date (default newest start first · events without a date stay in the list, last).
 *
 * @param WP_Query $q Query.
 */
function sh_ev_admin_order( $q ): void {
	if ( ! is_admin() || ! $q->is_main_query() || 'event' !== $q->get( 'post_type' ) ) {
		return;
	}
	$by = (string) $q->get( 'orderby' );
	if ( '' !== $by && 'sh_ev_start' !== $by ) {
		return;
	}
	$q->set(
		'meta_query',
		array(
			'relation'   => 'OR',
			'sh_ev_has'  => array(
				'key'     => 'sh_ev_start_date',
				'compare' => 'EXISTS',
			),
			'sh_ev_none' => array(
				'key'     => 'sh_ev_start_date',
				'compare' => 'NOT EXISTS',
			),
		)
	);
	$q->set( 'orderby', array( 'sh_ev_has' => 'DESC' === strtoupper( (string) $q->get( 'order' ) ?: 'DESC' ) ? 'DESC' : 'ASC' ) );
}
add_action( 'pre_get_posts', 'sh_ev_admin_order' );

/**
 * D83(6) "a draft always saves, nothing typed is lost": ACF skips saving ALL fields of a post that is being published when a
 * field fails validation (ACF_Form_Post::save_post → acf_validate_save_post()). For an event, the plain form post (no JS, or the
 * ajax check failed) must still store what was typed — the guard (events-guard.php · save_post priority 20) then sends an
 * incomplete event back to draft and names what is really missing. The ajax check (JS "required" marks) keeps its errors.
 * Malformed dates/times/URLs are dropped by the register_post_meta sanitizers, so they show as "missing" in the notice.
 */
function sh_ev_acf_keep_input(): void {
	if ( wp_doing_ajax() || ! function_exists( 'acf_reset_validation_errors' ) ) {
		return;
	}
	$id = isset( $_POST['_acf_post_id'] ) ? absint( wp_unslash( $_POST['_acf_post_id'] ) ) : ( isset( $_POST['post_ID'] ) ? absint( wp_unslash( $_POST['post_ID'] ) ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ACF verified the nonce before validating.
	if ( $id && 'event' === get_post_type( $id ) ) {
		acf_reset_validation_errors();
	}
}
add_action( 'acf/validate_save_post', 'sh_ev_acf_keep_input', 99 );
