<?php
/**
 * Museums and Partnership: row 1 (UNESCO + Temasek from Settings) and the logo rows (fields sh_mp_logo_<n>_*).
 * Args: id = page id. A slot with no image and the grey-box flag shows the grey placeholder (D68-1).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_id = isset( $args['id'] ) ? (int) $args['id'] : 0;

// Row 1 — same logos as the footer (option sh_logo_unesco_footer / sh_logo_temasek / sh_footer_support_text).
$sh_unesco  = absint( sh_get_option( 'sh_logo_unesco_footer' ) );
$sh_temasek = absint( sh_get_option( 'sh_logo_temasek' ) );
$sh_support = trim( (string) sh_get_option( 'sh_footer_support_text' ) );

// Rows 2…: slots grouped by their "row" number (empty = 1), slot order kept.
$sh_rows = array();
for ( $sh_n = 1; $sh_n <= SH_P1124_LOGOS; $sh_n++ ) {
	$sh_img = absint( get_post_meta( $sh_id, "sh_mp_logo_{$sh_n}_image", true ) );
	$sh_ph  = (bool) get_post_meta( $sh_id, "sh_mp_logo_{$sh_n}_placeholder", true );
	if ( ! $sh_img && ! $sh_ph ) {
		continue;
	}
	$sh_row                = max( 1, (int) get_post_meta( $sh_id, "sh_mp_logo_{$sh_n}_row", true ) );
	$sh_rows[ $sh_row ][] = $sh_n;
}
ksort( $sh_rows );
?>
<div class="sh-mp__support">
	<?php
	if ( $sh_unesco ) {
		echo wp_get_attachment_image( $sh_unesco, 'full', false, array( 'class' => 'sh-footer__unesco', 'alt' => 'UNESCO', 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
	} else {
		?>
		<img class="sh-footer__unesco" src="<?php echo esc_url( SH_THEME_URI . '/assets/img/common/unesco-footer-logo.svg' ); ?>" width="284" height="60" alt="UNESCO">
		<?php
	}
	if ( $sh_temasek || '' !== $sh_support ) :
		?>
		<div class="sh-footer__support">
			<?php if ( '' !== $sh_support ) : ?>
				<p class="sh-footer__support-text"><?php echo esc_html( $sh_support ); ?></p>
			<?php endif; ?>
			<?php
			if ( $sh_temasek ) {
				echo wp_get_attachment_image( $sh_temasek, 'full', false, array( 'class' => 'sh-footer__temasek', 'alt' => 'Temasek Foundation', 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
			}
			?>
		</div>
	<?php endif; ?>
</div>
<?php foreach ( $sh_rows as $sh_row_no => $sh_slots ) : ?>
	<ul class="sh-mp__row sh-mp__row--<?php echo (int) $sh_row_no; ?>" role="list">
		<?php
		foreach ( $sh_slots as $sh_n ) :
			$sh_logo = sh_p1124_img( $sh_id, "sh_mp_logo_{$sh_n}_image", array( 'class' => 'sh-mp__logo' ) );
			?>
			<li class="sh-mp__cell<?php echo '' === $sh_logo ? ' sh-mp__cell--placeholder' : ''; ?>">
				<?php
				if ( '' !== $sh_logo ) {
					echo $sh_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endforeach; ?>
