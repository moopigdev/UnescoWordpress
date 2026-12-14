<?php
/**
 * Events and Activities — page slug "events-and-activities" (D83 · DESIGN-SPEC §15 · no Figma).
 * Sidebar (small calendar · List/Grid · Today) · month bar (‹ month year › · Filter) · List (default) or Grid. Server-rendered from the URL
 * `?month=YYYY-MM&view=list|grid&category=a,b[&day=YYYY-MM-DD]` — works without JS; assets/js/sh-events.js only adds comfort.
 * Texts = fields of this page (D10) read with sh_ev_label(); events = sh_events_between() (mu-plugin inc/events-query.php).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id  = (int) get_queried_object_id();
$sh_req = sh_ev_request();
list( $sh_first, $sh_last )  = sh_ev_month_bounds( $sh_req['month'] );
list( $sh_gfrom, $sh_gto )   = sh_ev_grid_range( $sh_req['month'] );
$sh_events = sh_events_between( $sh_gfrom, $sh_gto, $sh_req['categories'] );
$sh_by_day = sh_events_by_day( $sh_events, $sh_gfrom, $sh_gto );
$sh_month_days = array_filter( $sh_by_day, static fn( $k ) => $k >= $sh_first && $k <= $sh_last, ARRAY_FILTER_USE_KEY ); // Days of the month with events.
$sh_state = $sh_req + array(
	'first'    => $sh_first,
	'last'     => $sh_last,
	'grid_from' => $sh_gfrom,
	'grid_to'  => $sh_gto,
	'by_day'   => $sh_by_day,
	'days'     => $sh_month_days,
	'page_url' => (string) get_permalink( $sh_id ),
);
$sh_intro = '' !== trim( (string) get_post_meta( $sh_id, 'sh_ev_intro', true ) ) && function_exists( 'sh_rich_paragraphs' ) ? sh_rich_paragraphs( (string) get_post_meta( $sh_id, 'sh_ev_intro', true ) ) : array();
$sh_args = array( 'ev' => $sh_state );
?>
<div class="sh-ev sh-ev--<?php echo esc_attr( $sh_req['view'] ); ?>">
	<div class="sh-ev__wrap">
		<a class="sh-ev-skip" href="#sh-ev-events"><?php echo esc_html( sh_ev_label( 'skip' ) ); ?></a>
		<h1 class="sh-ev__title"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
		<?php if ( $sh_intro ) : ?>
			<div class="sh-ev__intro">
				<?php foreach ( $sh_intro as $sh_p ) : ?>
					<p><?php echo $sh_p; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sh_rich_paragraphs(): only <strong> <em> <br>. ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="sh-ev__layout">
			<?php get_template_part( 'template-parts/events/side', null, $sh_args ); ?>
			<div class="sh-ev__main" id="sh-ev-main">
				<?php get_template_part( 'template-parts/events/bar', null, $sh_args ); ?>
				<div class="sh-ev__events" id="sh-ev-events" tabindex="-1">
					<?php get_template_part( 'template-parts/events/' . ( 'grid' === $sh_req['view'] ? 'grid' : 'list' ), null, $sh_args ); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
