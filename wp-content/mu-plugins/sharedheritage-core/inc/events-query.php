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
 * Published events that touch the days $from..$to (inclusive) — including multi-day ones that start before $from or end after
 * $to — optionally only those in one of the category slugs. Sorted: day · all-day first · start time · title.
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
	usort(
		$out,
		static fn( array $a, array $b ): int => array( $a['start'], $a['all_day'] ? 0 : 1, $a['start_time'], strtolower( $a['title'] ), $a['id'] )
			<=> array( $b['start'], $b['all_day'] ? 0 : 1, $b['start_time'], strtolower( $b['title'] ), $b['id'] )
	);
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
	return $map;
}

/**
 * The calendar URL values of this request, every one made safe: wrong / unknown value = the default (never an error).
 * `bad` = a value was given but not accepted (the page is then not cached: no cache entry per random string).
 *
 * @param array<string, mixed>|null $get Query values (default $_GET).
 * @return array{month:string,view:string,categories:string[],today:string,bad:bool}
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
	if ( isset( $get['category'] ) ) {
		$known = array_map( static fn( WP_Term $t ): string => $t->slug, sh_ev_categories() );
		$given = is_string( $get['category'] ) ? array_slice( array_filter( array_map( 'sanitize_key', explode( ',', $get['category'] ) ) ), 0, 20 ) : array();
		$cats  = array_values( array_unique( array_intersect( $given, $known ) ) );
		$bad   = $bad || ! is_string( $get['category'] ) || count( $cats ) !== count( array_unique( $given ) ) || ( '' !== $get['category'] && ! $given );
	}
	return array(
		'month'      => $month,
		'view'       => $view,
		'categories' => $cats,
		'today'      => $today,
		'bad'        => $bad,
	);
}

/**
 * URL of the calendar page for a state (defaults are left out: month = this month, view = list, no category).
 *
 * @param array<string, mixed> $state month · view · categories.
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
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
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
	$text = $page ? trim( (string) get_post_meta( $page, 'sh_evp_label_' . $key, true ) ) : '';
	return '' !== $text ? $text : $defs[ $key ][1];
}
