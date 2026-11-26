<?php
/**
 * Trail page video (D80) — under the tile grid, same width as the cover (1120). Controls, no autoplay, preload none (90 MB file),
 * 16:9, poster. Renders nothing when the trail has no sh_trail_video.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_args  = ( isset( $args ) && is_array( $args ) ) ? $args : array();
$sh_trail = isset( $sh_args['trail'] ) && $sh_args['trail'] instanceof WP_Term ? $sh_args['trail'] : null;
$sh_video = isset( $sh_args['video'] ) && is_array( $sh_args['video'] ) ? $sh_args['video'] : null;
if ( null === $sh_trail || null === $sh_video ) {
	return;
}
?>
<section class="sh-trail__video-wrap">
	<video class="sh-trail__video" controls preload="none" playsinline<?php echo '' !== $sh_video['poster'] ? ' poster="' . esc_url( $sh_video['poster'] ) . '"' : ''; ?>
		aria-label="<?php echo esc_attr( sprintf( /* translators: %s: trail name */ __( 'Video: %s', 'sharedheritage' ), $sh_trail->name ) ); ?>">
		<source src="<?php echo esc_url( $sh_video['url'] ); ?>" type="video/mp4">
	</video>
</section>
