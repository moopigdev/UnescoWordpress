<?php
/**
 * Events (D83) — read API for the calendar page, the Details page and the small calendar. One query function
 * (sh_events_between) serves List · Grid · small calendar; the request parser makes every URL value safe.
 * Returns raw values — templates escape on output. Dates are 'Y-m-d' strings, times 'H:i' (no time-zone conversion).
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/** Most events returned for one range (a month never has more). */
const SH_EV_MAX = 300;

/** Today ('Y-m-d') in the site's time zone (Settings › General). */
function sh_ev_today(): string {
	return wp_date( 'Y-m-d' );
}

/** 'YYYY-MM' (year 2000–2100) or ''. */
function sh_ev_valid_month( $value ): string {
	$v = is_scalar( $value ) ? trim( (string) $value ) : '';
	return ( preg_match( '/^(\d{4})-(0[1-9]|1[0-2])$/', $v, $m ) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100 ) ? $v : '';
}

/**
 * Date arithmetic on 'Y-m-d' strings (no time zone involved).
 *
 * @param string $date 'Y-m-d'.
 * @param string $mod  DateTime modifier, e.g. '+1 day'.
 */
function sh_ev_date_add( string $date, string $mod ): string {
	return ( new DateTimeImmutable( $date, new DateTimeZone( 'UTC' ) ) )->modify( $mod )->format( 'Y-m-d' );
}

/**
 * First and last day of a month.
 *
 * @param string $ym 'YYYY-MM'.
 * @return array{0:string,1:string}
 */
function sh_ev_month_bounds( string $ym ): array {
	return array( $ym . '-01', sh_ev_date_add( $ym . '-01', 'last day of this month' ) );
}

/** 'YYYY-MM' moved by $n months. */
function sh_ev_month_shift( string $ym, int $n ): string {
	return substr( sh_ev_date_add( $ym . '-01', sprintf( '%+d month', $n ) ), 0, 7 );
}

/**
 * Days of the Grid / small calendar: from the Monday on or before the 1st to the Sunday on or after the last day.
 *
 * @param string $ym 'YYYY-MM'.
 * @return array{0:string,1:string}
 */
function sh_ev_grid_range( string $ym ): array {
	list( $first, $last ) = sh_ev_month_bounds( $ym );
	$lead  = (int) ( new DateTimeImmutable( $first, new DateTimeZone( 'UTC' ) ) )->format( 'N' ) - 1; // Monday = 0.
	$trail = 7 - (int) ( new DateTimeImmutable( $last, new DateTimeZone( 'UTC' ) ) )->format( 'N' );
	return array( sh_ev_date_add( $first, '-' . $lead . ' day' ), sh_ev_date_add( $last, '+' . $trail . ' day' ) );
}

/** Event categories (admin-managed), by name. @return WP_Term[] */
function sh_ev_categories(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'event_category',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	return is_array( $terms ) ? array_values( array_filter( $terms, static fn( $t ): bool => $t instanceof WP_Term ) ) : array();
}

/**
 * One event as a plain array · null when it has no valid start date.
 *
 * @param int|WP_Post $post Event.
 * @return array<string, mixed>|null
 */
function sh_event( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post || 'event' !== $post->post_type ) {
		return null;
	}
	$id    = (int) $post->ID;
	$start = sh_ev_valid_date( get_post_meta( $id, 'sh_ev_start_date', true ) );
	if ( '' === $start ) {
		return null;
	}
	$end   = sh_ev_valid_date( get_post_meta( $id, 'sh_ev_end_date', true ) );
	$end   = ( '' === $end || $end < $start ) ? $start : $end; // Empty / wrong end = one day.
	$st    = sh_ev_valid_time( get_post_meta( $id, 'sh_ev_start_time', true ) );
	$all   = '1' === (string) get_post_meta( $id, 'sh_ev_all_day', true ) || '' === $st; // No start time = shown as all day.
	$cats  = array();
	$terms = get_the_terms( $id, 'event_category' );
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		$cats[] = array( 'slug' => $t->slug, 'name' => $t->name );
	}
	$trails = array();
	foreach ( sh_ev_sanitize_ids( get_post_meta( $id, 'sh_ev_trails', true ) ) as $tid ) {
		$t    = get_term( $tid, 'trail' );
		$link = $t instanceof WP_Term ? get_term_link( $t ) : '';
		if ( $t instanceof WP_Term && is_string( $link ) ) {
			$trails[] = array( 'slug' => $t->slug, 'name' => $t->name, 'url' => $link );
		}
	}
	return array(
		'id'          => $id,
		'title'       => get_the_title( $post ),
		'url'         => (string) get_permalink( $post ),
		'start'       => $start,
		'end'         => $end,
		'multi'       => $end !== $start,
		'all_day'     => $all,
		'start_time'  => $all ? '' : $st,
		'end_time'    => $all ? '' : sh_ev_valid_time( get_post_meta( $id, 'sh_ev_end_time', true ) ),
		'summary'     => (string) get_post_meta( $id, 'sh_ev_summary', true ),
		'location'    => (string) get_post_meta( $id, 'sh_ev_location', true ),
		'detail_url'  => sh_ev_sanitize_url( get_post_meta( $id, 'sh_ev_detail_url', true ) ),
		'categories'  => $cats,
		'trails'      => $trails,
		'image_id'    => (int) get_post_thumbnail_id( $post ),
		'description' => (string) $post->post_content,
	);
}

/**
 * Order of events (DESIGN-SPEC §15.4): by start day · multi-day and All Day first (by title) · then timed ones by start time (then title).
 *
 * @param array<string, mixed> $a Event.
 * @param array<string, mixed> $b Event.
 */
function sh_ev_cmp( array $a, array $b ): int {
	$key = static fn( array $e ): array => ( $e['all_day'] || $e['multi'] ) ? array( 0, '', strtolower( $e['title'] ), $e['id'] ) : array( 1, $e['start_time'], strtolower( $e['title'] ), $e['id'] );
	return array_merge( array( $a['start'] ), $key( $a ) ) <=> array_merge( array( $b['start'] ), $key( $b ) );
}

/**
 * Published events that touch the days $from..$to (inclusive) — including multi-day ones that start before $from or end after
 * $to — optionally only those in one of the category slugs. Sorted by sh_ev_cmp().
 *
 * @param string   $from  'Y-m-d'.
 * @param string   $to    'Y-m-d'.
 * @param string[] $cats  event_category slugs (empty = all).
 * @return array<int, array<string, mixed>>
 */
function sh_events_between( string $from, string $to, array $cats = array() ): array {
	$from = sh_ev_valid_date( $from );
	$to   = sh_ev_valid_date( $to );
	if ( '' === $from || '' === $to || $to < $from ) {
		return array();
	}
	$args = array(
		'post_type'      => 'event',
		'post_status'    => 'publish',
		'posts_per_page' => SH_EV_MAX,
		'no_found_rows'  => true,
		'orderby'        => 'ID',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'AND',
			array( 'key' => 'sh_ev_start_date', 'value' => $to, 'compare' => '<=', 'type' => 'CHAR' ),
			array(
				'relation' => 'OR',
				array( 'key' => 'sh_ev_start_date', 'value' => $from, 'compare' => '>=', 'type' => 'CHAR' ),
				array( 'key' => 'sh_ev_end_date', 'value' => $from, 'compare' => '>=', 'type' => 'CHAR' ),
			),
		),
	);
	$cats = array_values( array_filter( array_map( 'sanitize_key', $cats ) ) );
	if ( $cats ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'event_category', 'field' => 'slug', 'terms' => $cats ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	$out = array();
	foreach ( ( new WP_Query( $args ) )->posts as $p ) {
		$e = sh_event( $p );
		if ( null !== $e && $e['start'] <= $to && $e['end'] >= $from ) {
			$out[] = $e;
		}
	}
	usort( $out, 'sh_ev_cmp' );
	return $out;
}

/** Events of a month ('YYYY-MM') — List view. @return array<int, array<string, mixed>> */
function sh_events_month( string $ym, array $cats = array() ): array {
	$ym = sh_ev_valid_month( $ym );
	if ( '' === $ym ) {
		return array();
	}
	list( $from, $to ) = sh_ev_month_bounds( $ym );
	return sh_events_between( $from, $to, $cats );
}

/**
 * Events per day: 'Y-m-d' => events (each with `day` = 1-based day of the event · `days` = its length) for the days $from..$to.
 * A multi-day event is listed on every day of the range it covers.
 *
 * @param array<int, array<string, mixed>> $events Result of sh_events_between().
 * @return array<string, array<int, array<string, mixed>>>
 */
function sh_events_by_day( array $events, string $from, string $to ): array {
	$map = array();
	foreach ( $events as $e ) {
		$days = (int) ( ( new DateTimeImmutable( $e['start'] ) )->diff( new DateTimeImmutable( $e['end'] ) )->days ) + 1;
		for ( $d = max( $e['start'], $from ), $n = 0; $d <= min( $e['end'], $to ) && $n < 400; $d = sh_ev_date_add( $d, '+1 day' ), ++$n ) {
			$map[ $d ][] = $e + array(
				'day'  => (int) ( new DateTimeImmutable( $e['start'] ) )->diff( new DateTimeImmutable( $d ) )->days + 1,
				'days' => $days,
			);
		}
	}
	ksort( $map );
	foreach ( $map as $d => $list ) { // Inside a day the order of §15.4 (a multi-day event that started earlier sorts by its title among the All Day ones).
		usort( $list, static fn( array $a, array $b ): int => sh_ev_cmp( array( 'start' => $d ) + $a, array( 'start' => $d ) + $b ) );
		$map[ $d ] = $list;
	}
	return $map;
}

/**
 * The calendar URL values of this request, every one made safe: wrong / unknown value = the default (never an error).
 * `bad` = a value was given but not accepted (the page is then not cached: no cache entry per random string).
 *
 * @param array<string, mixed>|null $get Query values (default $_GET).
 * @return array{month:string,view:string,categories:string[],day:string,today:string,bad:bool}
 */
function sh_ev_request( ?array $get = null ): array {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public view parameters, validated below.
	$get   = null === $get ? ( isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array() ) : $get;
	$today = sh_ev_today();
	$bad   = false;
	$month = substr( $today, 0, 7 );
	if ( isset( $get['month'] ) ) {
		$m = sh_ev_valid_month( $get['month'] );
		if ( '' === $m ) {
			$bad = true;
		} else {
			$month = $m;
		}
	} elseif ( isset( $get['ev_y'], $get['ev_m'] ) ) { // The two selects of the month bar sent without JS (JS joins them into `month`).
		$m = is_scalar( $get['ev_y'] ) && is_scalar( $get['ev_m'] ) ? sh_ev_valid_month( (string) $get['ev_y'] . '-' . str_pad( (string) $get['ev_m'], 2, '0', STR_PAD_LEFT ) ) : '';
		if ( '' === $m ) {
			$bad = true;
		} else {
			$month = $m;
		}
	}
	$view = 'list';
	if ( isset( $get['view'] ) ) {
		if ( in_array( $get['view'], array( 'list', 'grid' ), true ) ) {
			$view = (string) $get['view'];
		} else {
			$bad = true;
		}
	}
	$cats = array();
	if ( isset( $get['category'] ) ) { // `a,b` (links) · or category[]=a&category[]=b (the no-JS filter form).
		$known = array_map( static fn( WP_Term $t ): string => $t->slug, sh_ev_categories() );
		$raw   = is_array( $get['category'] ) ? implode( ',', array_filter( $get['category'], 'is_string' ) ) : ( is_string( $get['category'] ) ? $get['category'] : null );
		$given = null === $raw ? array() : array_slice( array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ) ), 0, 20 );
		$cats  = array_values( array_unique( array_intersect( $given, $known ) ) );
		$bad   = $bad || null === $raw || count( $cats ) !== count( array_unique( $given ) ) || ( '' !== $raw && ! $given );
	}
	$day = ''; // Mobile Grid: the day shown under the calendar (only a real day of the month).
	if ( isset( $get['day'] ) ) {
		$d = sh_ev_valid_date( $get['day'] );
		if ( '' !== $d && substr( $d, 0, 7 ) === $month ) {
			$day = $d;
		} else {
			$bad = true;
		}
	}
	return array(
		'month'      => $month,
		'view'       => $view,
		'categories' => $cats,
		'day'        => $day,
		'today'      => $today,
		'bad'        => $bad,
	);
}

/**
 * URL of the calendar page for a state (defaults are left out: month = this month, view = list, no category).
 *
 * @param array<string, mixed> $state month · view · categories · day.
 */
function sh_ev_calendar_url( array $state = array() ): string {
	$page = get_page_by_path( SH_EV_PAGE_SLUG, OBJECT, 'page' );
	$base = $page instanceof WP_Post ? (string) get_permalink( $page ) : home_url( '/' . SH_EV_PAGE_SLUG . '/' );
	$args = array();
	if ( ! empty( $state['month'] ) && sh_ev_valid_month( $state['month'] ) && sh_ev_valid_month( $state['month'] ) !== substr( sh_ev_today(), 0, 7 ) ) {
		$args['month'] = sh_ev_valid_month( $state['month'] );
	}
	if ( isset( $state['view'] ) && 'grid' === $state['view'] ) {
		$args['view'] = 'grid';
	}
	if ( ! empty( $state['categories'] ) && is_array( $state['categories'] ) ) {
		$args['category'] = implode( ',', array_map( 'sanitize_key', $state['categories'] ) );
	}
	if ( ! empty( $state['day'] ) && sh_ev_valid_date( $state['day'] ) ) {
		$args['day'] = sh_ev_valid_date( $state['day'] );
	}
	$qs = array();
	foreach ( $args as $k => $v ) {
		$qs[] = $k . '=' . str_replace( '%2C', ',', rawurlencode( (string) $v ) ); // Readable `category=a,b` (slugs are [a-z0-9_-]).
	}
	return $qs ? $base . '?' . implode( '&', $qs ) : $base;
}

/**
 * Text of a page label (D10): the admin's value of the calendar page, else the default.
 *
 * @param string $key Seed key (details · all_day · today · list · grid · filter · location · empty · register · back).
 */
function sh_ev_label( string $key ): string {
	$defs = sh_ev_label_defs();
	if ( ! isset( $defs[ $key ] ) ) {
		return '';
	}
	$page = sh_page_id( SH_EV_PAGE_SLUG );
	$text = $page ? trim( (string) get_post_meta( $page, 'sh_ev_label_' . $key, true ) ) : '';
	return '' !== $text ? $text : $defs[ $key ][1];
}

/**
 * A label with its {placeholders} filled (admin text · values are inserted as they are — escape the result on output).
 *
 * @param string               $key  Label key.
 * @param array<string, mixed> $vars e.g. array( 'n' => 2, 'total' => 5 ).
 */
function sh_ev_label_fmt( string $key, array $vars ): string {
	$text = sh_ev_label( $key );
	foreach ( $vars as $k => $v ) {
		$text = str_replace( '{' . $k . '}', (string) $v, $text );
	}
	return $text;
}

/**
 * Date in English words (never the site language — the site is English only, D11): 'l, j F Y' → "Tuesday, 1 December 2026".
 *
 * @param string $date   'Y-m-d'.
 * @param string $format PHP date format.
 */
function sh_ev_fmt_date( string $date, string $format = 'l, j F Y' ): string {
	$date = sh_ev_valid_date( $date );
	return '' === $date ? '' : ( new DateTimeImmutable( $date, new DateTimeZone( 'UTC' ) ) )->format( $format );
}

/**
 * First and last year to offer in the year select: this year −1 … +2, widened to every year that has a published event.
 *
 * @return array{0:int,1:int}
 */
function sh_ev_year_span(): array {
	global $wpdb;
	$y    = (int) substr( sh_ev_today(), 0, 4 );
	$span = array( $y - 1, $y + 2 );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT MIN(m.meta_value) AS a, MAX(m.meta_value) AS b FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_type = 'event' AND p.post_status = 'publish'", 'sh_ev_start_date' ), ARRAY_A );
	if ( is_array( $row ) && ! empty( $row['a'] ) ) {
		$span[0] = min( $span[0], max( 2000, (int) substr( (string) $row['a'], 0, 4 ) ) );
		$span[1] = max( $span[1], min( 2100, (int) substr( (string) $row['b'], 0, 4 ) ) );
	}
	return $span;
}
