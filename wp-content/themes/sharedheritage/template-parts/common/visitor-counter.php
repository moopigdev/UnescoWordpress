<?php
/**
 * Visitor counter (D77) — home page only, at the right end of the footer logo row. Hidden until assets/js/base.js has the
 * number (no JS = nothing shown). Label + show/hide = options sh_counter_label / sh_counter_show (Settings › Shared Heritage).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_front_page() || ! get_option( 'sh_counter_show', true ) ) {
	return;
}
$sh_counter_label = trim( (string) get_option( 'sh_counter_label', 'Visitors' ) );
?>
<p class="sh-visitors" data-sh-visitors>
	<?php if ( '' !== $sh_counter_label ) : ?>
		<span class="sh-visitors__label"><?php echo esc_html( $sh_counter_label ); ?></span>
	<?php endif; ?>
	<span class="sh-visitors__num" data-sh-visitors-num></span>
</p>
