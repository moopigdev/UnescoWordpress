<?php
/**
 * 5.2 Card-and-Art Game — page slug "card-and-art-game" (D68-5 · DESIGN-SPEC §11.6 / §11.9 · Figma 3509:2206).
 * Banner (4 cards) · H1 + text · 3 rows (click = random card of that group) · "download template" (A4 PNG built in the
 * browser by assets/js/pages1124-cardgame.js) · A5 template picture · hashtag. Back is printed after the footer.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id   = (int) get_queried_object_id();
$sh_hero = sh_p1124_img( $sh_id, 'sh_cg_hero', array( 'class' => 'sh-cg__hero-img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 1168px) 1120px, 100vw' ) );
$sh_body = sh_p1124_body( $sh_id );
$sh_h1   = trim( (string) get_post_meta( $sh_id, 'sh_cg_h1', true ) );
$sh_back = sh_p1124_file_url( $sh_id, 'sh_cg_card_back' );
$sh_a5   = sh_p1124_file_url( $sh_id, 'sh_cg_template_a5' );
$sh_btn  = trim( (string) get_post_meta( $sh_id, 'sh_cg_download_label', true ) );
$sh_name = sanitize_file_name( trim( (string) get_post_meta( $sh_id, 'sh_cg_download_name', true ) ) );
$sh_tag  = trim( (string) get_post_meta( $sh_id, 'sh_cg_hashtag', true ) );
$sh_rows = array(
	'spirit' => __( 'The Spirit of', 'sharedheritage' ),
	'body'   => __( 'The Body of', 'sharedheritage' ),
	'power'  => __( 'The Power of', 'sharedheritage' ),
);

// Cards per group (slot order · empty slots skipped) → JSON for the script.
$sh_cards = array();
foreach ( array_keys( $sh_rows ) as $sh_g ) {
	$sh_cards[ $sh_g ] = array();
	for ( $sh_n = 1; $sh_n <= SH_P1124_CARDS; $sh_n++ ) {
		$sh_url = sh_p1124_file_url( $sh_id, "sh_cg_{$sh_g}_{$sh_n}_image" );
		if ( '' !== $sh_url ) {
			$sh_cards[ $sh_g ][] = array(
				'src' => $sh_url,
				'alt' => sh_p1124_alt( $sh_id, "sh_cg_{$sh_g}_{$sh_n}_image" ),
			);
		}
	}
}
$sh_data = array(
	'cards'    => $sh_cards,
	'template' => $sh_a5,
	'filename' => '' !== $sh_name ? $sh_name : 'shared-heritage-draw-your-artefact-a4',
	'i18n'     => array(
		'drawn'   => __( 'Card drawn: %s', 'sharedheritage' ),
		'error'   => __( 'The picture could not be made. Please try again.', 'sharedheritage' ),
		'working' => __( 'Preparing your template…', 'sharedheritage' ),
		'done'    => __( 'Your template is ready.', 'sharedheritage' ),
	),
);
?>
<div class="sh-container sh-p1124 sh-cg" data-sh-cardgame="<?php echo esc_attr( (string) wp_json_encode( $sh_data, JSON_UNESCAPED_SLASHES ) ); ?>">
	<?php if ( '' !== $sh_hero ) : ?>
		<div class="sh-cg__hero"><?php echo $sh_hero; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></div>
	<?php endif; ?>
	<div class="sh-cg__text">
		<h1 class="sh-p1124__title"><?php echo esc_html( '' !== $sh_h1 ? $sh_h1 : get_the_title( $sh_id ) ); ?></h1>
		<?php if ( '' !== $sh_body ) : ?>
			<div class="sh-p1124__copy"><?php echo wp_kses_post( $sh_body ); ?></div>
		<?php endif; ?>
	</div>
	<div class="sh-cg__rows">
		<?php foreach ( $sh_rows as $sh_g => $sh_label ) : ?>
			<button class="sh-cg__row" type="button" data-sh-cg-row="<?php echo esc_attr( $sh_g ); ?>"<?php echo $sh_cards[ $sh_g ] ? '' : ' disabled'; ?>
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: group, e.g. "The Spirit of" */ __( '%s — pick a random card', 'sharedheritage' ), $sh_label ) ); ?>">
				<?php if ( '' !== $sh_back ) : ?>
					<img class="sh-cg__card" src="<?php echo esc_url( $sh_back ); ?>" data-back="<?php echo esc_url( $sh_back ); ?>" width="172" height="250" alt="" decoding="async">
				<?php endif; ?>
			</button>
		<?php endforeach; ?>
	</div>
	<p class="screen-reader-text" role="status" aria-live="polite" data-sh-cg-status></p>
	<?php if ( '' !== $sh_btn && '' !== $sh_a5 ) : ?>
		<div class="sh-cg__download">
			<button class="sh-cg__button" type="button" data-sh-cg-download><?php echo esc_html( $sh_btn ); ?></button>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $sh_a5 ) : ?>
		<div class="sh-cg__template">
			<?php echo sh_p1124_img( $sh_id, 'sh_cg_template_a5', array( 'class' => 'sh-cg__template-img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $sh_tag ) : ?>
		<p class="sh-cg__hashtag"><?php echo esc_html( $sh_tag ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
