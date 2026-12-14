<?php
/**
 * Events month bar (DESIGN-SPEC §15.3): ‹ month · year › · Filter panel · active filters. Every control is a link or a GET form.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_ev = isset( $args['ev'] ) && is_array( $args['ev'] ) ? $args['ev'] : array();
if ( ! $sh_ev ) {
	return;
}
$sh_prev  = sh_ev_month_shift( $sh_ev['month'], -1 );
$sh_next  = sh_ev_month_shift( $sh_ev['month'], 1 );
$sh_has_p = '' !== sh_ev_valid_month( $sh_prev ) && $sh_prev >= '2000-01';
$sh_has_n = '' !== sh_ev_valid_month( $sh_next ) && $sh_next <= '2100-12';
list( $sh_y0, $sh_y1 ) = sh_ev_year_span();
$sh_cur_y = (int) substr( $sh_ev['month'], 0, 4 );
$sh_cur_m = (int) substr( $sh_ev['month'], 5, 2 );
$sh_y0    = min( $sh_y0, $sh_cur_y );
$sh_y1    = max( $sh_y1, $sh_cur_y );
$sh_cats  = sh_ev_categories();
$sh_n     = count( $sh_ev['categories'] );
$sh_hidden = array(); // Values the forms carry: view · category (month is added by the filter form only).
if ( 'grid' === $sh_ev['view'] ) {
	$sh_hidden['view'] = 'grid';
}
$sh_month_hidden = substr( $sh_ev['today'], 0, 7 ) !== $sh_ev['month'] ? $sh_ev['month'] : '';
?>
<div class="sh-ev-bar">
	<h2 class="screen-reader-text"><?php echo esc_html( 'Events in ' . sh_ev_fmt_date( $sh_ev['first'], 'F Y' ) ); ?></h2>
	<div class="sh-ev-nav">
		<?php if ( $sh_has_p ) : ?>
			<a class="sh-ev-arrow" rel="prev" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'month' => $sh_prev ) ) ); ?>" aria-label="<?php echo esc_attr( sh_ev_label( 'prev_month' ) ); ?>"><?php echo sh_ev_icon( 'chev-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
		<?php else : ?>
			<span class="sh-ev-arrow is-off" aria-disabled="true"><?php echo sh_ev_icon( 'chev-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
		<?php endif; ?>
		<form class="sh-ev-pick" method="get" action="<?php echo esc_url( $sh_ev['page_url'] ); ?>" data-sh-ev-pick>
			<label class="screen-reader-text" for="sh-ev-m"><?php echo esc_html( sh_ev_label( 'month' ) ); ?></label>
			<span class="sh-ev-select sh-ev-select--m">
				<select id="sh-ev-m" name="ev_m">
					<?php for ( $sh_i = 1; $sh_i <= 12; $sh_i++ ) : ?>
						<option value="<?php echo esc_attr( (string) $sh_i ); ?>"<?php selected( $sh_i, $sh_cur_m ); ?>><?php echo esc_html( sh_ev_fmt_date( '2026-' . str_pad( (string) $sh_i, 2, '0', STR_PAD_LEFT ) . '-01', 'F' ) ); ?></option>
					<?php endfor; ?>
				</select>
				<?php echo sh_ev_icon( 'chev-d' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</span>
			<label class="screen-reader-text" for="sh-ev-y"><?php echo esc_html( sh_ev_label( 'year' ) ); ?></label>
			<span class="sh-ev-select sh-ev-select--y">
				<select id="sh-ev-y" name="ev_y">
					<?php for ( $sh_i = $sh_y0; $sh_i <= $sh_y1; $sh_i++ ) : ?>
						<option value="<?php echo esc_attr( (string) $sh_i ); ?>"<?php selected( $sh_i, $sh_cur_y ); ?>><?php echo esc_html( (string) $sh_i ); ?></option>
					<?php endfor; ?>
				</select>
				<?php echo sh_ev_icon( 'chev-d' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</span>
			<?php foreach ( $sh_hidden as $sh_k => $sh_v ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $sh_k ); ?>" value="<?php echo esc_attr( $sh_v ); ?>">
			<?php endforeach; ?>
			<?php if ( $sh_ev['categories'] ) : ?>
				<input type="hidden" name="category" value="<?php echo esc_attr( implode( ',', $sh_ev['categories'] ) ); ?>">
			<?php endif; ?>
			<button class="sh-ev-go" type="submit"><?php echo esc_html( sh_ev_label( 'go' ) ); ?></button>
		</form>
		<?php if ( $sh_has_n ) : ?>
			<a class="sh-ev-arrow" rel="next" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'month' => $sh_next ) ) ); ?>" aria-label="<?php echo esc_attr( sh_ev_label( 'next_month' ) ); ?>"><?php echo sh_ev_icon( 'chev-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
		<?php else : ?>
			<span class="sh-ev-arrow is-off" aria-disabled="true"><?php echo sh_ev_icon( 'chev-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
		<?php endif; ?>
	</div>

	<?php if ( $sh_cats ) : ?>
		<details class="sh-ev-filter"<?php echo $sh_n ? ' data-has="1"' : ''; ?>>
			<summary class="sh-ev-filter__sum"<?php echo $sh_n ? ' aria-label="' . esc_attr( sh_ev_label( 'filter' ) . ', ' . sh_ev_label_fmt( 'filter_selected', array( 'n' => $sh_n ) ) ) . '"' : ''; ?>>
				<?php echo sh_ev_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php echo esc_html( sh_ev_label( 'filter' ) ); ?></span>
				<?php if ( $sh_n ) : ?><span class="sh-ev-filter__count" aria-hidden="true"><?php echo esc_html( (string) $sh_n ); ?></span><?php endif; ?>
				<?php echo sh_ev_icon( 'chev-d' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</summary>
			<div class="sh-ev-filter__panel">
				<form method="get" action="<?php echo esc_url( $sh_ev['page_url'] ); ?>" data-sh-ev-filter>
					<?php if ( '' !== $sh_month_hidden ) : ?><input type="hidden" name="month" value="<?php echo esc_attr( $sh_month_hidden ); ?>"><?php endif; ?>
					<?php if ( 'grid' === $sh_ev['view'] ) : ?><input type="hidden" name="view" value="grid"><?php endif; ?>
					<fieldset class="sh-ev-filter__set">
						<legend><?php echo esc_html( sh_ev_label( 'filter_category' ) ); ?></legend>
						<ul class="sh-ev-filter__list" role="list">
							<?php foreach ( $sh_cats as $sh_c ) : ?>
								<li>
									<label class="sh-ev-check">
										<input type="checkbox" name="category[]" value="<?php echo esc_attr( $sh_c->slug ); ?>"<?php checked( in_array( $sh_c->slug, $sh_ev['categories'], true ) ); ?>>
										<span class="sh-ev-check__box"><?php echo sh_ev_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
										<span class="sh-ev-check__label"><?php echo esc_html( $sh_c->name ); ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					</fieldset>
					<div class="sh-ev-filter__foot">
						<button class="sh-ev-apply" type="submit"><?php echo esc_html( sh_ev_label( 'apply' ) ); ?></button>
						<?php if ( $sh_n ) : ?>
							<a class="sh-ev-clear" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'categories' => array() ) ) ); ?>"><?php echo esc_html( sh_ev_label( 'clear' ) ); ?></a>
						<?php endif; ?>
					</div>
				</form>
			</div>
		</details>
	<?php endif; ?>
</div>
<?php if ( $sh_n ) : ?>
	<ul class="sh-ev-active" aria-label="<?php esc_attr_e( 'Active filters', 'sharedheritage' ); ?>" role="list">
		<?php foreach ( $sh_cats as $sh_c ) : ?>
			<?php if ( ! in_array( $sh_c->slug, $sh_ev['categories'], true ) ) : continue; endif; ?>
			<li>
				<a class="sh-ev-activechip" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'categories' => array_values( array_diff( $sh_ev['categories'], array( $sh_c->slug ) ) ) ) ) ); ?>" aria-label="<?php echo esc_attr( 'Remove filter: ' . $sh_c->name ); ?>">
					<span><?php echo esc_html( $sh_c->name ); ?></span><?php echo sh_ev_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				</a>
			</li>
		<?php endforeach; ?>
		<li><a class="sh-ev-clear" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'categories' => array() ) ) ); ?>"><?php echo esc_html( sh_ev_label( 'clear' ) ); ?></a></li>
	</ul>
<?php endif; ?>
