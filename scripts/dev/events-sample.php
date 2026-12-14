<?php
/**
 * SAMPLE events for the LOCAL preview only (D83(4)) — scripts/local.sh runs this when SH_SAMPLE_EVENTS=1.
 * ⛔ Never part of the deploy bundle (scripts/deploy.sh ships scripts/import only and strips `sample_events` from the seed copy)
 *    and never called by a refresh / import step. Guard: the site address must be localhost / 127.0.0.1 / ::1, else it stops.
 *
 *   add:    wp eval-file scripts/dev/events-sample.php            (local.sh: SH_SAMPLE_EVENTS=1 scripts/local.sh --bg)
 *   remove: SH_SAMPLE_EVENTS=remove wp eval-file scripts/dev/events-sample.php   → deletes every sample event + its pictures
 *
 * Reads content/seed/events-1215.json `sample_events`; every title starts with "[Sample] " (added when missing). Idempotent:
 * an event is found by its key `event-sample:<slug>` (meta _sh_import_key) and marked with meta _sh_sample_event = 1.
 * Needs the importer libraries (lib.php · media.php) for the pictures (design/assets/<image_ref>).
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit( "run inside WordPress (wp eval-file)\n" );

$sh_host = (string) wp_parse_url( (string) get_option( 'siteurl' ), PHP_URL_HOST );
if ( ! in_array( $sh_host, array( 'localhost', '127.0.0.1', '[::1]', '::1' ), true ) ) {
	echo 'sh-sample-events STOPPED: the site address is "' . $sh_host . '" — sample events are for localhost only' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
	return;
}
if ( ! post_type_exists( 'event' ) ) {
	echo "sh-sample-events STOPPED: CPT event is not registered (mu-plugin)\n";
	return;
}
require_once dirname( __DIR__ ) . '/import/lib.php';
require_once dirname( __DIR__ ) . '/import/icc.php';
require_once dirname( __DIR__ ) . '/import/media.php';
require_once dirname( __DIR__ ) . '/import/web-image.php';

$sh_mode = (string) ( defined( 'SH_SAMPLE_EVENTS' ) ? constant( 'SH_SAMPLE_EVENTS' ) : getenv( 'SH_SAMPLE_EVENTS' ) );

if ( 'remove' === $sh_mode ) {
	$sh_ids = get_posts( array( 'post_type' => 'event', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_sh_sample_event', 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $sh_ids as $sh_id ) {
		wp_delete_post( (int) $sh_id, true );
	}
	$sh_att = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_sh_sample_event', 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $sh_att as $sh_id ) {
		wp_delete_attachment( (int) $sh_id, true );
	}
	echo 'sh-sample-events removed: ' . count( $sh_ids ) . ' events · ' . count( $sh_att ) . " pictures\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
	return;
}

$sh_cfg  = sh_imp_config();
$sh_seed = sh_imp_json( $sh_cfg['content'] . '/seed/events-1215.json' );
$sh_made = 0;
$sh_have = 0;
foreach ( (array) ( $sh_seed['sample_events'] ?? array() ) as $sh_e ) {
	$sh_e    = (array) $sh_e;
	$sh_slug = sanitize_title( (string) ( $sh_e['slug'] ?? '' ) );
	$sh_key  = 'event-sample:' . $sh_slug;
	if ( '' === $sh_slug || sh_imp_find_post( 'event', $sh_key ) ) {
		++$sh_have;
		continue;
	}
	$sh_title = trim( (string) ( $sh_e['title'] ?? '' ) );
	$sh_title = 0 === strpos( $sh_title, '[Sample] ' ) ? $sh_title : '[Sample] ' . $sh_title;
	$sh_id    = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'event',
				'post_status'  => 'draft', // Published at the end, when every field is stored (D83(6): an incomplete event goes back to draft).
				'post_title'   => $sh_title,
				'post_name'    => $sh_slug,
				'post_content' => (string) ( $sh_e['description'] ?? '' ),
			)
		),
		true
	);
	if ( is_wp_error( $sh_id ) ) {
		echo 'sh-sample-events WARNING: ' . $sh_slug . ': ' . $sh_id->get_error_message() . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
		continue;
	}
	update_post_meta( $sh_id, '_sh_import_key', $sh_key );
	update_post_meta( $sh_id, '_sh_sample_event', '1' );
	$sh_meta = array(
		'sh_ev_start_date' => (string) ( $sh_e['start_date'] ?? '' ),
		'sh_ev_end_date'   => (string) ( $sh_e['end_date'] ?? '' ),
		'sh_ev_all_day'    => ! empty( $sh_e['all_day'] ),
		'sh_ev_start_time' => (string) ( $sh_e['start_time'] ?? '' ),
		'sh_ev_end_time'   => (string) ( $sh_e['end_time'] ?? '' ),
		'sh_ev_summary'    => (string) ( $sh_e['summary'] ?? '' ),
		'sh_ev_location'   => (string) ( $sh_e['location'] ?? '' ),
		'sh_ev_detail_url' => (string) ( $sh_e['detail_url'] ?? '' ),
	);
	foreach ( $sh_meta as $sh_k => $sh_v ) {
		update_post_meta( $sh_id, $sh_k, is_string( $sh_v ) ? wp_slash( $sh_v ) : $sh_v );
	}
	$sh_trails = array();
	foreach ( (array) ( $sh_e['trails'] ?? array() ) as $sh_t ) {
		$sh_term = get_term_by( 'slug', sanitize_title( (string) $sh_t ), 'trail' );
		if ( $sh_term instanceof WP_Term ) {
			$sh_trails[] = (int) $sh_term->term_id;
		}
	}
	update_post_meta( $sh_id, 'sh_ev_trails', $sh_trails );
	wp_set_object_terms( $sh_id, array_map( 'sanitize_title', (array) ( $sh_e['categories'] ?? array() ) ), 'event_category' ); // Slugs of existing terms only (none is created).
	$sh_ref = (string) ( $sh_e['image_ref'] ?? '' );
	if ( '' !== $sh_ref ) {
		if ( ! preg_match( '#^[A-Za-z0-9._/-]+$#', $sh_ref ) || false !== strpos( $sh_ref, '..' ) || '.' === $sh_ref[0] ) {
			echo 'sh-sample-events WARNING: unsafe image_ref ' . $sh_ref . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
		} else {
			$sh_att = sh_imp_attachment( $sh_cfg['assets'] . '/' . $sh_ref, 'event-sample-asset:' . $sh_ref, $sh_title, array(), array( 'box' => array( 1040, 780 ), 'crop' => null ) ); // Artwork is ~4096 px: shrink (preview only).
			if ( $sh_att ) {
				update_post_meta( $sh_att, '_sh_sample_event', '1' );
				update_post_meta( $sh_att, '_wp_attachment_image_alt', wp_slash( $sh_title ) );
				set_post_thumbnail( $sh_id, $sh_att );
			}
		}
	}
	wp_update_post( array( 'ID' => $sh_id, 'post_status' => 'publish' ) );
	if ( 'publish' !== get_post_status( $sh_id ) ) { // The guard (inc/events-guard.php) refused: the sample is incomplete.
		echo 'sh-sample-events WARNING: ' . $sh_slug . ' is incomplete (draft) — missing: ' . implode( ', ', sh_ev_missing( (int) $sh_id ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
	}
	++$sh_made;
}
foreach ( sh_imp_state()['warnings'] as $sh_w ) {
	echo 'sh-sample-events WARNING: ' . $sh_w . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
}
echo 'sh-sample-events OK created=' . (int) $sh_made . ' existing=' . (int) $sh_have . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
