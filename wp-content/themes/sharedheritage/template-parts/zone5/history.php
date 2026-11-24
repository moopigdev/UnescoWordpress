<?php
/**
 * Zone 5 History (`History` [160,1402 1120×453]) — DESIGN-SPEC §4.11a #5: `sh_page_history_image` with
 * `sh_page_history_image_hover` cross-faded on hover · D68(3) §11.4: a link to `sh_page_history_link` (5.5 Shared Histories)
 * when that page is published · empty = not a link.
 *
 * Args: zone (WP_Term).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_args = ( isset( $args ) && is_array( $args ) ) ? $args : array();
$sh_zone = isset( $sh_args['zone'] ) && $sh_args['zone'] instanceof WP_Term ? $sh_args['zone'] : null;
if ( ! $sh_zone ) {
	return;
}

$sh_image = absint( sh_get_term( 'sh_page_history_image', $sh_zone ) );
if ( ! $sh_image || ! wp_attachment_is_image( $sh_image ) ) {
	return;
}
$sh_page = absint( sh_get_term( 'sh_page_history_link', $sh_zone ) );
$sh_url  = $sh_page && 'publish' === get_post_status( $sh_page ) ? (string) get_permalink( $sh_page ) : '';
$sh_attr = '';
if ( '' !== $sh_url && '' === trim( (string) get_post_meta( $sh_image, '_wp_attachment_image_alt', true ) ) ) {
	$sh_attr = ' aria-label="' . esc_attr( wp_strip_all_tags( get_the_title( $sh_page ) ) ) . '"'; // Accessible name when the image has no alt.
}
?>
<figure class="sh-z5__history">
	<?php if ( '' !== $sh_url ) : ?>
		<a class="sh-z5__history-link" href="<?php echo esc_url( $sh_url ); ?>"<?php echo $sh_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() above. ?>>
	<?php endif; ?>
	<?php
	get_template_part(
		'template-parts/zone5/swap',
		null,
		array(
			'image' => $sh_image,
			'hover' => absint( sh_get_term( 'sh_page_history_image_hover', $sh_zone ) ),
			'class' => 'sh-z5__history',
			'sizes' => '(min-width: 1168px) 1120px, 100vw',
		)
	);
	?>
	<?php if ( '' !== $sh_url ) : ?>
		</a>
	<?php endif; ?>
</figure>
