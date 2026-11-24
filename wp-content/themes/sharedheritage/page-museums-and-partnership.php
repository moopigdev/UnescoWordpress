<?php
/**
 * Museums and Partnership — page slug "museums-and-partnership" (D68-1 · DESIGN-SPEC §11.2 · Figma 3509:2932).
 * No visible H1 (the Figma title is a designer label · P-425): the page title is a screen-reader heading.
 * Row 1 = UNESCO + Temasek (Settings → footer logos) centred; rows 2–4 = logo slots; then the credits list.
 * The footer.php logos at the bottom are hidden on this page (this row 1 is the footer of the Figma frame).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id = (int) get_queried_object_id();
?>
<div class="sh-container sh-p1124 sh-mp">
	<h1 class="screen-reader-text"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
	<?php
	get_template_part( 'template-parts/pages1124/mp-logos', null, array( 'id' => $sh_id ) );
	get_template_part( 'template-parts/pages1124/mp-credits', null, array( 'id' => $sh_id ) );
	?>
</div>
<?php
get_footer();
