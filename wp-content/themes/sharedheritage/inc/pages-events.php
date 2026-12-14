<?php
/**
 * Theme side of Events and Activities (task events · D83 · DESIGN-SPEC §15): asset slug sh-events (css/js), body class, Back after the
 * footer on the Details page, <title>, JSON-LD, helpers of the calendar templates. Data + read API = mu-plugin inc/events*.php.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

const SH_EV_TPL_PAGE   = 'page-events-and-activities';
const SH_EV_TPL_SINGLE = 'single-event';

/** Which of the two event templates WordPress chose: 'page' · 'single' · ''. */
function sh_ev_template_kind(): string {
	$t = isset( $GLOBALS['sh_current_template'] ) ? (string) $GLOBALS['sh_current_template'] : '';
	return SH_EV_TPL_PAGE === $t ? 'page' : ( SH_EV_TPL_SINGLE === $t ? 'single' : '' );
}

/**
 * Both templates share assets/css/sh-events.css · assets/js/sh-events.js (loaded on these two templates only).
 *
 * @param array<string, string> $map Template basename => asset slug.
 * @return array<string, string>
 */
function sh_ev_slug_map( $map ) {
	if ( is_array( $map ) ) {
		$map[ SH_EV_TPL_PAGE ]   = 'sh-events';
		$map[ SH_EV_TPL_SINGLE ] = 'sh-events';
	}
	return $map;
}
add_filter( 'sh_template_slug_map', 'sh_ev_slug_map' );

/**
 * Body class.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sh_ev_body_class( $classes ) {
	if ( is_array( $classes ) && '' !== sh_ev_template_kind() ) {
		$classes[] = 'sh-ev-page';
		$classes[] = 'sh-ev-page--' . sh_ev_template_kind();
	}
	return $classes;
}
add_filter( 'body_class', 'sh_ev_body_class' );

/**
 * Details page: <title> "<event> — Events and Activities".
 *
 * @param array<string, string> $parts Title parts.
 * @return array<string, string>
 */
function sh_ev_document_title( $parts ) {
	if ( is_array( $parts ) && 'single' === sh_ev_template_kind() && isset( $parts['title'] ) ) {
		$parts['title'] .= ' — Events and Activities';
	}
	return $parts;
}
add_filter( 'document_title_parts', 'sh_ev_document_title' );

/**
 * Details page: Back after the footer logos (§15.9 #7) — the calendar of the event's start month. JS (sh-events.js) goes
 * `history.back()` instead when the visitor came from the calendar, so the view / filter / scroll position come back.
 */
function sh_ev_back_after_footer(): void {
	if ( 'single' !== sh_ev_template_kind() ) {
		return;
	}
	$e    = sh_event( (int) get_queried_object_id() );
	$url = sh_ev_calendar_url( $e ? array( 'month' => substr( $e['start'], 0, 7 ) ) : array() ); // List is the default view.
	echo '<div class="sh-container sh-ev-back"><a class="sh-back" href="' . esc_url( $url ) . '" data-sh-ev-back>';
	echo sh_back_arrow_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	echo '<span class="sh-back__label">' . esc_html( sh_ev_label( 'back' ) ) . '</span></a></div>';
}
add_action( 'wp_footer', 'sh_ev_back_after_footer', 1 );

/**
 * Small inline icon (stroke = currentColor).
 *
 * @param string $name chev-l · chev-r · chev-d · list · grid · filter · check · out · close.
 */
function sh_ev_icon( string $name ): string {
	$p = array(
		'chev-l' => '<path d="M10 3 4 9l6 6"/>',
		'chev-r' => '<path d="m4 3 6 6-6 6"/>',
		'chev-d' => '<path d="m3 5 5 5 5-5"/>',
		'list'   => '<path d="M6 4h10M6 9h10M6 14h10M2 4h1M2 9h1M2 14h1"/>',
		'grid'   => '<path d="M2 2h6v6H2zM10 2h6v6h-6zM2 10h6v6H2zM10 10h6v6h-6z"/>',
		'filter' => '<path d="M2 3h14l-5.5 6.5V15l-3 1.5V9.5z"/>',
		'check'  => '<path d="m3 8 3.5 3.5L13 4.5"/>',
		'out'    => '<path d="M7 3H3v10h10V9M9 2h5v5M14 2 7 9"/>',
		'close'  => '<path d="m3 3 8 8M11 3l-8 8"/>',
	);
	return isset( $p[ $name ] ) ? '<svg class="sh-ev-ico sh-ev-ico--' . esc_attr( $name ) . '" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>' : '';
}

/**
 * Time column text of an event on one day (§15.4 · §15.6). Multi-day: first day "From 10:00" · last "Until 17:00" · between All Day.
 *
 * @param array<string, mixed> $e Event (from sh_events_by_day: has `day`, `days`).
 */
function sh_ev_time_text( array $e ): string {
	$all = sh_ev_label( 'all_day' );
	if ( $e['all_day'] ) {
		return $all;
	}
	if ( empty( $e['multi'] ) ) {
		return '' !== $e['end_time'] ? $e['start_time'] . ' – ' . $e['end_time'] : $e['start_time'];
	}
	$day  = isset( $e['day'] ) ? (int) $e['day'] : 1;
	$days = isset( $e['days'] ) ? (int) $e['days'] : 2;
	if ( 1 === $day ) {
		return sh_ev_label( 'from' ) . ' ' . $e['start_time'];
	}
	if ( $day === $days && '' !== $e['end_time'] ) {
		return sh_ev_label( 'until' ) . ' ' . $e['end_time'];
	}
	return $all;
}

/** "Day 2 of 3" for a multi-day event on one day ('' for a one-day event). @param array<string, mixed> $e Event. */
function sh_ev_day_text( array $e ): string {
	return ! empty( $e['multi'] ) && isset( $e['day'], $e['days'] ) ? sh_ev_label_fmt( 'day_n_of_m', array( 'n' => (int) $e['day'], 'total' => (int) $e['days'] ) ) : '';
}

/**
 * Chips of an event: categories (plain) then trails (links).
 *
 * @param array<string, mixed> $e Event.
 */
function sh_ev_chips( array $e ): string {
	if ( ! $e['categories'] && ! $e['trails'] ) {
		return '';
	}
	$out = '<ul class="sh-ev-chips" role="list">';
	foreach ( $e['categories'] as $c ) {
		$out .= '<li class="sh-ev-chip">' . esc_html( $c['name'] ) . '</li>';
	}
	foreach ( $e['trails'] as $t ) {
		$out .= '<li><a class="sh-ev-chip sh-ev-chip--trail" href="' . esc_url( $t['url'] ) . '" aria-label="' . esc_attr( sh_ev_label( 'trail_prefix' ) . ' ' . $t['name'] ) . '">' . esc_html( $t['name'] ) . '</a></li>';
	}
	return $out . '</ul>';
}

/**
 * schema.org Event (JSON-LD) of the Details page — only when the data is complete (a draft never gets here).
 *
 * @param array<string, mixed> $e Event.
 */
function sh_ev_jsonld( array $e ): string {
	if ( '' === $e['title'] || '' === $e['start'] ) {
		return '';
	}
	$when = static fn( string $d, string $t ): string => '' === $t ? $d : $d . 'T' . $t . ':00';
	$data = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => $e['title'],
		'startDate'           => $when( $e['start'], $e['start_time'] ),
		'endDate'             => $when( $e['end'], $e['end_time'] ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'url'                 => $e['url'],
		'description'         => '' !== $e['summary'] ? $e['summary'] : wp_strip_all_tags( $e['description'] ),
		'eventAttendanceMode' => 0 === strcasecmp( trim( $e['location'] ), 'Online' ) ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode',
		'location'            => 0 === strcasecmp( trim( $e['location'] ), 'Online' )
			? array( '@type' => 'VirtualLocation', 'url' => $e['detail_url'] ? $e['detail_url'] : $e['url'] )
			: array( '@type' => 'Place', 'name' => $e['location'], 'address' => $e['location'] ),
	);
	$img  = $e['image_id'] ? wp_get_attachment_image_url( $e['image_id'], 'large' ) : '';
	if ( $img ) {
		$data['image'] = $img;
	}
	return '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
}

/**
 * URL of the calendar for the current state with some values changed (+ #anchor). Escape on output (esc_url).
 *
 * @param array<string, mixed> $ev     State of the page (month · view · categories).
 * @param array<string, mixed> $change Values to replace: month · view · categories · day.
 * @param string               $anchor Fragment without '#'.
 */
function sh_ev_state_url( array $ev, array $change = array(), string $anchor = '' ): string {
	$st  = array_merge( array( 'month' => $ev['month'], 'view' => $ev['view'], 'categories' => $ev['categories'] ), $change );
	$url = sh_ev_calendar_url( $st );
	return $url . ( '' !== $anchor ? '#' . $anchor : '' );
}

/**
 * Description of the Details page (the editor text) as safe HTML: paragraphs · headings 2–3 · lists · quote · bold / italic · links
 * (a link to another site opens in a new tab with rel="noopener noreferrer").
 *
 * @param string $html Raw editor content.
 */
function sh_ev_description_html( string $html ): string {
	$allowed = array(
		'p'          => array(),
		'br'         => array(),
		'strong'     => array(),
		'b'          => array(),
		'em'         => array(),
		'i'          => array(),
		'h2'         => array(),
		'h3'         => array(),
		'ul'         => array(),
		'ol'         => array(),
		'li'         => array(),
		'blockquote' => array(),
		'a'          => array(
			'href'  => true,
			'title' => true,
		),
	);
	$out  = wp_kses( wpautop( $html ), $allowed, array( 'http', 'https', 'mailto' ) );
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$tags = new WP_HTML_Tag_Processor( $out );
	while ( $tags->next_tag( 'a' ) ) {
		$h = (string) $tags->get_attribute( 'href' );
		$t = (string) wp_parse_url( $h, PHP_URL_HOST );
		if ( '' !== $t && 0 !== strcasecmp( $t, $host ) ) {
			$tags->set_attribute( 'target', '_blank' );
			$tags->set_attribute( 'rel', 'noopener noreferrer' );
		}
	}
	return $tags->get_updated_html();
}

/**
 * Date lines of the Details page: [main, small] — one day "Tuesday, 1 December 2026" · several "3 December 2026 – 9 December 2026" + "(7 days)".
 *
 * @param array<string, mixed> $e Event.
 * @return array{0:string,1:string}
 */
function sh_ev_range_text( array $e ): array {
	if ( empty( $e['multi'] ) ) {
		return array( sh_ev_fmt_date( $e['start'] ), '' );
	}
	$days = (int) ( new DateTimeImmutable( $e['start'] ) )->diff( new DateTimeImmutable( $e['end'] ) )->days + 1;
	return array( sh_ev_fmt_date( $e['start'], 'j F Y' ) . ' – ' . sh_ev_fmt_date( $e['end'], 'j F Y' ), '(' . $days . ' days)' );
}

/**
 * Time line of the Details page: All Day · "07:30 – 14:35" · "07:30" · several days with times "From 10:00 · Until 17:00".
 *
 * @param array<string, mixed> $e Event.
 */
function sh_ev_time_range_text( array $e ): string {
	if ( $e['all_day'] ) {
		return sh_ev_label( 'all_day' );
	}
	if ( ! empty( $e['multi'] ) ) {
		return trim( sh_ev_label( 'from' ) . ' ' . $e['start_time'] . ( '' !== $e['end_time'] ? ' · ' . sh_ev_label( 'until' ) . ' ' . $e['end_time'] : '' ) );
	}
	return '' !== $e['end_time'] ? $e['start_time'] . ' – ' . $e['end_time'] : $e['start_time'];
}
