<?php
/**
 * 5.1 Museum Passport — page slug "museum-passport" (D68-4 · DESIGN-SPEC §11.5 · Figma 3509:2141).
 * Banner · H1 + text (page title / page content) · animated cover GIF · 10 passport colours (no action).
 * Back (to Zone 5) is printed after the footer by inc/pages-1124.php.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id    = (int) get_queried_object_id();
$sh_hero  = sh_p1124_img( $sh_id, 'sh_pp_hero', array( 'class' => 'sh-pp__hero-img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 1168px) 1120px, 100vw' ) );
$sh_body  = sh_p1124_body( $sh_id );
$sh_gif   = absint( get_post_meta( $sh_id, 'sh_pp_cover_gif', true ) );
$sh_gifu  = $sh_gif ? (string) wp_get_attachment_url( $sh_gif ) : '';
$sh_still = absint( get_post_meta( $sh_id, 'sh_pp_cover_still', true ) );
$sh_stillu = $sh_still ? (string) wp_get_attachment_url( $sh_still ) : '';
$sh_cover_alt = $sh_gif ? trim( (string) get_post_meta( $sh_gif, '_wp_attachment_image_alt', true ) ) : '';
if ( '' === $sh_cover_alt ) {
	$sh_cover_alt = (string) get_the_title( $sh_id );
}
$sh_colors = array();
for ( $sh_n = 1; $sh_n <= 10; $sh_n++ ) {
	$sh_c = sh_p1124_img( $sh_id, 'sh_pp_color_' . $sh_n, array( 'class' => 'sh-pp__color-img', 'alt' => '' ) );
	if ( '' !== $sh_c ) {
		$sh_colors[] = $sh_c;
	}
}
?>
<div class="sh-container sh-p1124 sh-pp">
	<?php if ( '' !== $sh_hero ) : ?>
		<div class="sh-pp__hero"><?php echo $sh_hero; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></div>
	<?php endif; ?>
	<div class="sh-pp__row">
		<div class="sh-pp__text">
			<h1 class="sh-p1124__title"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
			<?php if ( '' !== $sh_body ) : ?>
				<div class="sh-p1124__copy"><?php echo wp_kses_post( $sh_body ); ?></div>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $sh_gifu || '' !== $sh_stillu ) : ?>
			<div class="sh-pp__cover">
				<picture>
					<?php if ( '' !== $sh_stillu && '' !== $sh_gifu ) : ?>
						<source media="(prefers-reduced-motion: reduce)" srcset="<?php echo esc_url( $sh_stillu ); ?>">
					<?php endif; ?>
					<img class="sh-pp__cover-img" src="<?php echo esc_url( '' !== $sh_gifu ? $sh_gifu : $sh_stillu ); ?>" alt="<?php echo esc_attr( $sh_cover_alt ); ?>" decoding="async" loading="eager">
				</picture>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( $sh_colors ) : ?>
		<ul class="sh-pp__colors" role="list">
			<?php foreach ( $sh_colors as $sh_c ) : ?>
				<li class="sh-pp__color"><?php echo $sh_c; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
<?php
get_footer();
