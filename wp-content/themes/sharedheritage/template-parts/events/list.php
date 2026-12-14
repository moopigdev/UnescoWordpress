<?php
/**
 * Events List view (DESIGN-SPEC §15.4): the days of the month that have events, each a heading + its rows.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_ev = isset( $args['ev'] ) && is_array( $args['ev'] ) ? $args['ev'] : array();
if ( ! $sh_ev ) {
	return;
}
if ( ! $sh_ev['days'] ) {
	get_template_part( 'template-parts/events/empty', null, $args );
	return;
}
foreach ( $sh_ev['days'] as $sh_d => $sh_list ) :
	$sh_today = $sh_d === $sh_ev['today'];
	?>
	<section class="sh-ev-daygroup" aria-labelledby="d-<?php echo esc_attr( $sh_d ); ?>">
		<h3 class="sh-ev-day" id="d-<?php echo esc_attr( $sh_d ); ?>" tabindex="-1">
			<?php if ( $sh_today ) : ?><span class="sh-ev-anchor" id="today"></span><?php endif; ?>
			<span><?php echo esc_html( sh_ev_fmt_date( $sh_d ) ); ?></span>
			<?php if ( $sh_today ) : ?><span class="sh-ev-tag"><?php echo esc_html( sh_ev_label( 'today' ) ); ?></span><?php endif; ?>
		</h3>
		<?php foreach ( $sh_list as $sh_e ) : ?>
			<?php get_template_part( 'template-parts/events/row', null, array( 'e' => $sh_e ) ); ?>
		<?php endforeach; ?>
	</section>
<?php endforeach; ?>
