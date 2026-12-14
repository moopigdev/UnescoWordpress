<?php
/**
 * Events: month (or filter result) without events (DESIGN-SPEC §15.4).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_ev = isset( $args['ev'] ) && is_array( $args['ev'] ) ? $args['ev'] : array();
$sh_f  = ! empty( $sh_ev['categories'] );
?>
<div class="sh-ev-empty">
	<p><?php echo esc_html( sh_ev_label( $sh_f ? 'empty_filtered' : 'empty' ) ); ?></p>
	<?php if ( $sh_f ) : ?><p><a class="sh-ev-clear" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'categories' => array() ) ) ); ?>"><?php echo esc_html( sh_ev_label( 'clear' ) ); ?></a></p><?php endif; ?>
</div>
