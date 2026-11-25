<?php
/**
 * 5.5 Shared Histories — page slug "shared-histories" (D68-7 · DESIGN-SPEC §11.8 · Figma 3509:2170).
 * H1 · up to 8 postcards (4 per row · picture + "Download" link to the card's PDF). Back is printed after the footer.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id    = (int) get_queried_object_id();
$sh_link  = trim( (string) get_post_meta( $sh_id, 'sh_sh_link_label', true ) );
$sh_cards = array();
for ( $sh_n = 1; $sh_n <= SH_P1124_POSTS; $sh_n++ ) {
	$sh_title = trim( (string) get_post_meta( $sh_id, "sh_sh_{$sh_n}_title", true ) );
	$sh_img   = sh_p1124_img( $sh_id, "sh_sh_{$sh_n}_image", array( 'class' => 'sh-sh__img', 'alt' => $sh_title ) );
	if ( '' === $sh_img ) {
		continue;
	}
	$sh_cards[] = array(
		'title' => $sh_title,
		'img'   => $sh_img,
		'pdf'   => sh_p1124_file_url( $sh_id, "sh_sh_{$sh_n}_pdf" ),
	);
}
?>
<div class="sh-container sh-p1124 sh-sh">
	<h1 class="sh-sh__title"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
	<?php if ( $sh_cards ) : ?>
		<ul class="sh-sh__grid" role="list">
			<?php foreach ( $sh_cards as $sh_c ) : ?>
				<li class="sh-sh__card">
					<?php echo $sh_c['img']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?>
					<?php if ( '' !== $sh_c['pdf'] && '' !== $sh_link ) : ?>
						<a class="sh-sh__link" href="<?php echo esc_url( $sh_c['pdf'] ); ?>" download
							<?php echo '' !== $sh_c['title'] ? 'aria-label="' . esc_attr( $sh_link . ': ' . $sh_c['title'] ) . '"' : ''; ?>><?php echo esc_html( $sh_link ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
<?php
get_footer();
