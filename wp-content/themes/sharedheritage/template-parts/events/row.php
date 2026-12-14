<?php
/**
 * One event row of the List / the Grid day panel (DESIGN-SPEC §15.4 · §15.8). args: e = event of sh_events_by_day() (has day · days).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_e = isset( $args['e'] ) && is_array( $args['e'] ) ? $args['e'] : array();
if ( ! $sh_e ) {
	return;
}
$sh_day = sh_ev_day_text( $sh_e );
?>
<article class="sh-ev-row">
	<div class="sh-ev-row__time">
		<p class="sh-ev-row__t"><?php echo esc_html( sh_ev_time_text( $sh_e ) ); ?></p>
		<?php if ( '' !== $sh_day ) : ?><p class="sh-ev-row__d"><?php echo esc_html( $sh_day ); ?></p><?php endif; ?>
	</div>
	<div class="sh-ev-row__body">
		<h4 class="sh-ev-row__title"><a href="<?php echo esc_url( $sh_e['url'] ); ?>"><?php echo esc_html( $sh_e['title'] ); ?></a></h4>
		<?php if ( '' !== trim( $sh_e['summary'] ) ) : ?><p class="sh-ev-row__sum"><?php echo esc_html( $sh_e['summary'] ); ?></p><?php endif; ?>
		<?php if ( '' !== trim( $sh_e['location'] ) ) : ?><p class="sh-ev-row__loc"><span class="sh-ev-row__loclabel"><?php echo esc_html( sh_ev_label( 'location' ) ); ?>:</span> <?php echo esc_html( $sh_e['location'] ); ?></p><?php endif; ?>
		<?php echo sh_ev_chips( $sh_e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
	</div>
	<a class="sh-ev-btn" href="<?php echo esc_url( $sh_e['url'] ); ?>"><?php echo esc_html( sh_ev_label( 'details' ) ); ?><span class="screen-reader-text"> — <?php echo esc_html( $sh_e['title'] ); ?></span></a>
</article>
