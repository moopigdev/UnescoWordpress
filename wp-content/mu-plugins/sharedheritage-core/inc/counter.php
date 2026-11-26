<?php
/**
 * Visitor counter (D77) — daily unique per browser, cumulative, self-hosted.
 *
 * The browser (theme assets/js/base.js) POSTs /sh/v1/visit at most once a day (localStorage flag `sh_v`); the home page
 * reads the number with GET /sh/v1/visit, so the page itself stays cacheable. Count = option `sh_visit_count`, raised with
 * ONE SQL UPDATE (no read-modify-write). Nothing personal is kept: the abuse guard stores only a salted hash of IP+UA in
 * a transient that expires after 10 minutes. Admin fields (group "site"): sh_counter_show · sh_counter_label · sh_counter_offset.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

const SH_VISIT_OPTION = 'sh_visit_count';
const SH_VISIT_WINDOW = 600; // Seconds an IP hash is remembered.
const SH_VISIT_MAX    = 30;  // Counted visits per IP+UA hash per window (a school / museum wifi shares one IP).
const SH_VISIT_MAX_IP = 120; // Counted visits per IP hash per window, any UA.

/**
 * Real (counted) visits so far — read straight from the database (never the object cache).
 */
function sh_visit_real_count(): int {
	global $wpdb;
	$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", SH_VISIT_OPTION ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return is_numeric( $value ) ? max( 0, (int) $value ) : 0;
}

/**
 * Number shown on the site = real count + admin offset.
 */
function sh_visit_display_count(): int {
	return max( 0, sh_visit_real_count() + (int) get_option( 'sh_counter_offset', 0 ) );
}

/**
 * Atomic +1 (one UPDATE; the row is created once with INSERT IGNORE). No autoload.
 */
function sh_visit_increment(): void {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')", SH_VISIT_OPTION ) );
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", SH_VISIT_OPTION ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery
}

/**
 * Obvious bots / tools by User-Agent (empty UA too).
 */
function sh_visit_is_bot( string $ua ): bool {
	return '' === trim( $ua ) || (bool) preg_match( '/bot|crawl|spider|slurp|scrap|fetch|monitor|uptime|headless|lighthouse|pagespeed|preview|curl|wget|python|java\/|libwww|httpclient|okhttp|axios|go-http|node-fetch|phantom|selenium|puppeteer|playwright/i', $ua );
}

/**
 * Abuse guard: true while this visitor is under both caps in the current window — IP+UA (SH_VISIT_MAX) and IP alone
 * (SH_VISIT_MAX_IP · a changing UA cannot get round it). Only salted hashes are stored (10 min).
 */
function sh_visit_guard_ok( string $ua ): bool {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
	$salt = wp_salt( 'auth' );
	$k_ip = 'sh_vi_' . substr( hash_hmac( 'sha256', $ip, $salt ), 0, 32 );
	$n_ip = (int) get_transient( $k_ip );
	if ( $n_ip >= SH_VISIT_MAX_IP ) {
		return false; // Checked first: a flood of changing UAs creates no new rows.
	}
	$k_ua = 'sh_vg_' . substr( hash_hmac( 'sha256', $ip . '|' . $ua, $salt ), 0, 32 );
	$n_ua = (int) get_transient( $k_ua );
	if ( $n_ua >= SH_VISIT_MAX ) {
		return false;
	}
	set_transient( $k_ip, $n_ip + 1, SH_VISIT_WINDOW );
	set_transient( $k_ua, $n_ua + 1, SH_VISIT_WINDOW );
	return true;
}

/**
 * REST: POST counts (when allowed) · GET only reads. Both return { count, counted }.
 *
 * @param WP_REST_Request $request Request.
 */
function sh_visit_rest( WP_REST_Request $request ): WP_REST_Response {
	$counted = false;
	if ( 'POST' === $request->get_method() ) {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
		if ( ! sh_visit_is_bot( $ua ) && sh_visit_guard_ok( $ua ) ) {
			sh_visit_increment();
			$counted = true;
		}
	}
	$response = new WP_REST_Response( array( 'count' => sh_visit_display_count(), 'counted' => $counted ) );
	if ( 'POST' === $request->get_method() ) {
		$response->header( 'Cache-Control', 'no-store, max-age=0' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	} else {
		$response->header( 'Cache-Control', 'public, max-age=60' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'public,max-age=60' );
	}
	return $response;
}

add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'sh/v1',
			'/visit',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => 'sh_visit_rest',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/**
 * Home page is page-cached: purge when the admin changes what it shows (LiteSpeed Cache listens to this action).
 */
$sh_visit_purge = static function ( string $option ): void {
	if ( 'sh_counter_show' === $option || 'sh_counter_label' === $option ) {
		do_action( 'litespeed_purge_all' );
	}
};
add_action( 'update_option', $sh_visit_purge ); // The first save of a setting is an add (registered default) → added_option.
add_action( 'added_option', $sh_visit_purge );
