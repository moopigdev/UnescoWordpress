<?php
/**
 * Event Details — /event/<slug>/ (D83(3) · DESIGN-SPEC §15.9 · no Figma). Chips · title · date / time / location panel · Register button
 * (only with an outside link, new tab) · cover picture (optional) · full description. Back = after the footer (inc/pages-events.php).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_e = sh_event( (int) get_queried_object_id() );
if ( null === $sh_e ) { // No valid start date (cannot be published — only a stray draft preview): show the title only.
	$sh_e = array(
		'id' => (int) get_queried_object_id(), 'title' => get_the_title(), 'url' => (string) get_permalink(), 'start' => '', 'end' => '', 'multi' => false, 'all_day' => true,
		'start_time' => '', 'end_time' => '', 'summary' => '', 'location' => '', 'detail_url' => '', 'categories' => array(), 'trails' => array(),
		'image_id' => (int) get_post_thumbnail_id(), 'description' => (string) get_post_field( 'post_content', get_queried_object_id() ),
	);
}
$sh_img  = $sh_e['image_id'] ? wp_get_attachment_image(
	$sh_e['image_id'],
	'large',
	false,
	array(
		'class'    => 'sh-ev-detail__img',
		'loading'  => 'eager',
		'sizes'    => '(min-width: 1024px) 520px, 100vw',
		'alt'      => '' !== trim( (string) get_post_meta( $sh_e['image_id'], '_wp_attachment_image_alt', true ) ) ? (string) get_post_meta( $sh_e['image_id'], '_wp_attachment_image_alt', true ) : $sh_e['title'],
	)
) : '';
$sh_desc = '' !== trim( wp_strip_all_tags( $sh_e['description'] ) ) ? sh_ev_description_html( $sh_e['description'] ) : ( '' !== trim( $sh_e['summary'] ) ? '<p>' . esc_html( $sh_e['summary'] ) . '</p>' : '' );
list( $sh_date, $sh_days ) = '' !== $sh_e['start'] ? sh_ev_range_text( $sh_e ) : array( '', '' );
?>
<div class="sh-ev sh-ev--detail">
	<div class="sh-ev__wrap">
		<article class="sh-ev-detail<?php echo '' === $sh_img ? ' sh-ev-detail--noimg' : ''; ?>">
			<?php if ( $sh_e['categories'] || $sh_e['trails'] ) : ?>
				<div class="sh-ev-detail__chips"><?php echo sh_ev_chips( $sh_e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div>
			<?php endif; ?>
			<h1 class="sh-ev-detail__title"><?php echo esc_html( $sh_e['title'] ); ?></h1>
			<?php if ( '' !== $sh_img ) : ?>
				<div class="sh-ev-detail__fig"><?php echo $sh_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes. ?></div>
			<?php endif; ?>
			<dl class="sh-ev-info">
				<?php if ( '' !== $sh_date ) : ?>
					<div class="sh-ev-info__row"><dt><?php echo esc_html( sh_ev_label( 'date' ) ); ?></dt><dd><?php echo esc_html( $sh_date ); ?><?php if ( '' !== $sh_days ) : ?> <span class="sh-ev-info__sub"><?php echo esc_html( $sh_days ); ?></span><?php endif; ?></dd></div>
					<div class="sh-ev-info__row"><dt><?php echo esc_html( sh_ev_label( 'time' ) ); ?></dt><dd><?php echo esc_html( sh_ev_time_range_text( $sh_e ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( '' !== trim( $sh_e['location'] ) ) : ?>
					<div class="sh-ev-info__row"><dt><?php echo esc_html( sh_ev_label( 'location' ) ); ?></dt><dd><?php echo esc_html( $sh_e['location'] ); ?></dd></div>
				<?php endif; ?>
			</dl>
			<?php if ( '' !== $sh_e['detail_url'] ) : ?>
				<p class="sh-ev-detail__cta"><a class="sh-ev-register" href="<?php echo esc_url( $sh_e['detail_url'] ); ?>" target="_blank" rel="noopener noreferrer"><span><?php echo esc_html( sh_ev_label( 'register' ) ); ?></span><?php echo sh_ev_icon( 'out' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sharedheritage' ); ?></span></a></p>
			<?php endif; ?>
			<?php if ( '' !== $sh_desc ) : ?>
				<div class="sh-ev-detail__body"><?php echo $sh_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sh_ev_description_html() = wp_kses allow-list. ?></div>
			<?php endif; ?>
		</article>
	</div>
</div>
<?php
if ( '' !== $sh_e['start'] ) {
	echo sh_ev_jsonld( $sh_e ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode with HEX flags.
}
get_footer();
