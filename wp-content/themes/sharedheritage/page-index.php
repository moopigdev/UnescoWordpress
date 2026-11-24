<?php
/**
 * Index (Bibliography) — page slug "index" (D68-2 · DESIGN-SPEC §11.3 · Figma 3509:2964).
 * Heading + one paragraph per reference; every web address is a link that opens in a new tab.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id   = (int) get_queried_object_id();
$sh_head = trim( (string) get_post_meta( $sh_id, 'sh_index_heading', true ) );
$sh_body = (string) get_post_meta( $sh_id, 'sh_index_body', true );
$sh_refs = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', $sh_body ) ?: array() ), 'strlen' ) );
?>
<div class="sh-container sh-p1124 sh-index">
	<h1 class="sh-index__title"><?php echo esc_html( '' !== $sh_head ? $sh_head : get_the_title( $sh_id ) ); ?></h1>
	<div class="sh-index__list">
		<?php foreach ( $sh_refs as $sh_ref ) : ?>
			<p class="sh-index__item"><?php echo wp_kses( sh_p1124_linkify( $sh_ref ), array( 'a' => array( 'class' => true, 'href' => true, 'target' => true, 'rel' => true ) ) ); ?></p>
		<?php endforeach; ?>
	</div>
</div>
<?php
get_footer();
