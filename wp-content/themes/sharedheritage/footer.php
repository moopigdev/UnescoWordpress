<?php
/**
 * Site footer — D47 · DESIGN-SPEC §9.1 Footer (Figma Frame 114511 3339:5248, drawn on Home, used on every page).
 * Closes <main> opened in header.php.
 *
 * One row (template-parts/common/footer-logos.php) · 40 above · 135 below. A page that draws the row itself inside its
 * content (Figma: footer before Back — Zone 5 page §11.4, D68 pages §11.0) calls get_footer( null, array( 'logos' => false ) ).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_footer_args = ( isset( $args ) && is_array( $args ) ) ? $args : array();
?>
</main>

<?php if ( ! isset( $sh_footer_args['logos'] ) || false !== $sh_footer_args['logos'] ) : ?>
<footer class="sh-footer" role="contentinfo">
	<?php get_template_part( 'template-parts/common/footer-logos' ); ?>
</footer>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
