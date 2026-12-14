<?php
/**
 * Events (D83) — page cache (production has LiteSpeed Cache). Two rules, so the calendar is never stale:
 *  1. an admin change (event saved / trashed / deleted / category edited · the calendar page saved) purges the calendar page
 *     (every ?month= / ?view= variant carries the page's cache tag) and the event's own page;
 *  2. "this month" and "today" depend on the date: a calendar response lives at most until the next midnight of the site's time
 *     zone (X-LiteSpeed TTL via the plugin's API) — the page of the 1st of a month is never served on the 2nd.
 * A request with a wrong / unknown ?month= ?view= ?category= value is not cached (no cache entry per random string).
 * Without the LiteSpeed plugin every action below does nothing. Why TTL and not a JS "today": the page must be right with no JS.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/** Seconds until the next midnight in the site's time zone (at least 60). */
function sh_ev_seconds_to_midnight(): int {
	$now  = new DateTimeImmutable( 'now', wp_timezone() );
	$next = $now->setTime( 0, 0, 0 )->modify( '+1 day' );
	return max( 60, $next->getTimestamp() - $now->getTimestamp() );
}

/**
 * Cache rules of the calendar page response.
 */
function sh_ev_cache_rules(): void {
	if ( ! is_page( SH_EV_PAGE_SLUG ) ) {
		return;
	}
	if ( sh_ev_request()['bad'] ) {
		do_action( 'litespeed_control_set_nocache', 'events: unknown calendar parameter' );
		return;
	}
	do_action( 'litespeed_control_set_ttl', sh_ev_seconds_to_midnight() );
}
add_action( 'template_redirect', 'sh_ev_cache_rules', 20 );

/**
 * Purge what shows an event: the calendar page (all variants) and the event page.
 *
 * @param int $post_id Event id (0 = only the calendar).
 */
function sh_ev_purge( int $post_id = 0 ): void {
	$page = sh_page_id( SH_EV_PAGE_SLUG );
	if ( $page ) {
		do_action( 'litespeed_purge_post', $page );
	}
	if ( $post_id ) {
		do_action( 'litespeed_purge_post', $post_id );
	}
}

/**
 * An event changed (save · trash · untrash · delete) → purge.
 *
 * @param int $post_id Post id.
 */
function sh_ev_on_event_change( $post_id ): void {
	if ( 'event' === get_post_type( (int) $post_id ) ) {
		sh_ev_purge( (int) $post_id );
	}
}
add_action( 'save_post_event', 'sh_ev_on_event_change' );
add_action( 'trashed_post', 'sh_ev_on_event_change' );
add_action( 'untrashed_post', 'sh_ev_on_event_change' );
add_action( 'before_delete_post', 'sh_ev_on_event_change' );
add_action( 'updated_post_meta', static fn( $m, $id, $key ) => 0 === strpos( (string) $key, 'sh_ev_' ) ? sh_ev_on_event_change( $id ) : null, 10, 3 );

/** A category (the filter list) changed → purge the calendar (the hook's argument is a term id, not a post id). */
foreach ( array( 'created_event_category', 'edited_event_category', 'delete_event_category' ) as $sh_ev_hook ) {
	add_action( $sh_ev_hook, static fn() => sh_ev_purge() );
}
