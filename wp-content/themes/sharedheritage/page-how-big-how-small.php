<?php
/**
 * 5.3 How BIG? How small? — page slug "how-big-how-small" (D68-6 · DESIGN-SPEC §11.7 · Figma 3509:2258…2423).
 * Banner · carousel of 6 pieces (drawing → photo when selected / hovered) · the lower part follows the selected piece
 * (real object · 3D print · STL download link). A piece with no lower pictures keeps that part empty. Without JS every
 * lower part is shown in turn. Back is printed after the footer.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id     = (int) get_queried_object_id();
$sh_hero   = sh_p1124_img( $sh_id, 'sh_hb_hero', array( 'class' => 'sh-hb__hero-img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 1168px) 1120px, 100vw' ) );
$sh_create = trim( (string) get_post_meta( $sh_id, 'sh_hb_create_text', true ) );
$sh_link   = trim( (string) get_post_meta( $sh_id, 'sh_hb_link_label', true ) );

$sh_pieces = array();
for ( $sh_n = 1; $sh_n <= SH_P1124_PIECES; $sh_n++ ) {
	if ( (bool) get_post_meta( $sh_id, "sh_hb_{$sh_n}_hidden", true ) ) {
		continue; // Hidden by an admin (or by the D72 refresh) — nothing is deleted.
	}
	$sh_title = trim( (string) get_post_meta( $sh_id, "sh_hb_{$sh_n}_title", true ) );
	$sh_thumb = sh_p1124_img( $sh_id, "sh_hb_{$sh_n}_thumb", array( 'class' => 'sh-hb__thumb', 'alt' => '' ) );
	$sh_act   = sh_p1124_img( $sh_id, "sh_hb_{$sh_n}_thumb_active", array( 'class' => 'sh-hb__thumb sh-hb__thumb--active', 'alt' => '' ) );
	if ( '' === $sh_thumb && '' === $sh_act ) {
		continue; // No carousel picture = no piece.
	}
	$sh_pieces[ $sh_n ] = array(
		'title' => $sh_title,
		'thumb' => $sh_thumb,
		'act'   => $sh_act,
		'left'  => sh_p1124_img( $sh_id, "sh_hb_{$sh_n}_left", array( 'class' => 'sh-hb__img' ) ),
		'right' => sh_p1124_img( $sh_id, "sh_hb_{$sh_n}_right", array( 'class' => 'sh-hb__img' ) ),
		'band'  => sh_p1124_img( $sh_id, "sh_hb_{$sh_n}_band", array( 'class' => 'sh-hb__band-img' ) ),
		'stl'   => sh_p1124_file_url( $sh_id, "sh_hb_{$sh_n}_stl" ),
	);
}
?>
<div class="sh-container sh-p1124 sh-hb" data-sh-howbig>
	<h1 class="screen-reader-text"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
	<?php if ( '' !== $sh_hero ) : ?>
		<div class="sh-hb__hero"><?php echo $sh_hero; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></div>
	<?php endif; ?>
	<?php if ( $sh_pieces ) : ?>
		<div class="sh-hb__carousel" role="group" aria-label="<?php esc_attr_e( 'Pieces', 'sharedheritage' ); ?>">
			<button class="sh-hb__arrow sh-hb__arrow--prev" type="button" data-sh-hb-step="-1" aria-label="<?php esc_attr_e( 'Previous pieces', 'sharedheritage' ); ?>">
				<svg width="17" height="30" viewBox="0 0 17 30" aria-hidden="true" focusable="false"><path d="M15 2 2 15l13 13" fill="none" stroke="currentColor" stroke-width="3.5"/></svg>
			</button>
			<div class="sh-hb__viewport">
				<ul class="sh-hb__items<?php echo count( $sh_pieces ) < 5 ? ' sh-hb__items--few' : ''; ?>" role="list" data-sh-hb-items>
					<?php foreach ( $sh_pieces as $sh_n => $sh_p ) : ?>
						<li class="sh-hb__item">
							<button class="sh-hb__pick" type="button" data-sh-hb-pick="<?php echo (int) $sh_n; ?>" aria-pressed="false" aria-controls="sh-hb-piece-<?php echo (int) $sh_n; ?>"
								aria-label="<?php echo esc_attr( '' !== $sh_p['title'] ? $sh_p['title'] : sprintf( /* translators: %d: piece number */ __( 'Piece %d', 'sharedheritage' ), $sh_n ) ); ?>">
								<?php
								echo $sh_p['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
								echo $sh_p['act']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
								?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<button class="sh-hb__arrow sh-hb__arrow--next" type="button" data-sh-hb-step="1" aria-label="<?php esc_attr_e( 'Next pieces', 'sharedheritage' ); ?>">
				<svg width="17" height="30" viewBox="0 0 17 30" aria-hidden="true" focusable="false"><path d="m2 2 13 13L2 28" fill="none" stroke="currentColor" stroke-width="3.5"/></svg>
			</button>
		</div>
		<?php foreach ( $sh_pieces as $sh_n => $sh_p ) : ?>
			<?php
			$sh_has = '' !== $sh_p['left'] || '' !== $sh_p['right'];
			$sh_msg = '' !== $sh_create ? str_replace( '{name}', $sh_p['title'], $sh_create ) : '';
			?>
			<section class="sh-hb__panel<?php echo $sh_has ? '' : ' sh-hb__panel--empty'; ?>" id="sh-hb-piece-<?php echo (int) $sh_n; ?>" data-sh-hb-panel="<?php echo (int) $sh_n; ?>" aria-label="<?php echo esc_attr( $sh_p['title'] ); ?>">
				<?php if ( $sh_has ) : ?>
					<div class="sh-hb__pair">
						<div class="sh-hb__cell"><?php echo $sh_p['left']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></div>
						<div class="sh-hb__cell sh-hb__cell--right">
							<?php echo $sh_p['right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?>
							<?php if ( '' !== $sh_p['stl'] && ( '' !== $sh_msg || '' !== $sh_link ) ) : ?>
								<p class="sh-hb__download">
									<?php if ( '' !== $sh_msg ) : ?>
										<span class="sh-hb__create"><?php echo esc_html( $sh_msg ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $sh_link ) : ?>
										<a class="sh-hb__link" href="<?php echo esc_url( $sh_p['stl'] ); ?>" download><?php echo esc_html( $sh_link ); ?></a>
									<?php endif; ?>
								</p>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( '' !== $sh_p['band'] ) : ?>
						<div class="sh-hb__band"><?php echo $sh_p['band']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></div>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
<?php
get_footer();
