<?php
/**
 * Detail still picture on top — layout "photo on top" (sh_detail_layout = photo_top · D70(2) · DESIGN-SPEC §12.2 · Figma 3521:5337).
 *
 * The whole picture (sh_detail_top_image · never cropped) in a 1120×500 box at x=160 under the header, centred; the hero animation
 * follows directly under it. No frame, corner, shadow or caption. Alt = the attachment's alt text, else the object title (P-453).
 *
 * Args: post_id (int) · image_id (int · a valid image attachment, checked by single-object.php).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_args  = ( isset( $args ) && is_array( $args ) ) ? $args : array();
$sh_id    = isset( $sh_args['post_id'] ) ? (int) $sh_args['post_id'] : (int) get_the_ID();
$sh_image = isset( $sh_args['image_id'] ) ? absint( $sh_args['image_id'] ) : 0;
if ( ! $sh_image || ! wp_attachment_is_image( $sh_image ) ) {
	return;
}
$sh_alt = (string) get_post_meta( $sh_image, '_wp_attachment_image_alt', true );
$sh_alt = '' !== $sh_alt ? $sh_alt : get_the_title( $sh_id );
?>
<figure class="sh-detail__still">
	<?php
	echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
		$sh_image,
		'full',
		false,
		array(
			'class'         => 'sh-detail__still-img',
			'alt'           => $sh_alt,
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
			'sizes'         => '(min-width: 1440px) 349px, 50vw',
		)
	);
	?>
</figure>
