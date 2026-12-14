<?php
/**
 * Events Grid view (DESIGN-SPEC §15.5): full-month table (Monday first). ≥ 768: event chips in each day (2 + "+N more" when crowded) ·
 * < 768: dots + a link per day (`?day=`) and the rows of the chosen day under the table (#sh-ev-day-panel).
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_ev = isset( $args['ev'] ) && is_array( $args['ev'] ) ? $args['ev'] : array();
if ( ! $sh_ev ) {
	return;
}
$sh_heads = array( 'Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu', 'Friday' => 'Fri', 'Saturday' => 'Sat', 'Sunday' => 'Sun' );
// Day shown under the calendar on a phone: ?day= · else today when it has events · else the first day with events.
$sh_sel = $sh_ev['day'];
if ( '' === $sh_sel || ! isset( $sh_ev['days'][ $sh_sel ] ) ) {
	$sh_sel = isset( $sh_ev['days'][ $sh_ev['today'] ] ) ? $sh_ev['today'] : ( $sh_ev['days'] ? (string) array_key_first( $sh_ev['days'] ) : '' );
}
?>
<table class="sh-ev-grid">
	<caption class="screen-reader-text"><?php echo esc_html( sh_ev_fmt_date( $sh_ev['first'], 'F Y' ) ); ?></caption>
	<thead>
		<tr>
			<?php foreach ( $sh_heads as $sh_full => $sh_abbr ) : ?>
				<th scope="col"><abbr title="<?php echo esc_attr( $sh_full ); ?>"><span class="sh-ev-grid__long"><?php echo esc_html( strtoupper( $sh_abbr ) ); ?></span><span class="sh-ev-grid__short" aria-hidden="true"><?php echo esc_html( substr( $sh_abbr, 0, 2 ) ); ?></span></abbr></th>
			<?php endforeach; ?>
		</tr>
	</thead>
	<tbody>
		<?php
		for ( $sh_d = $sh_ev['grid_from']; $sh_d <= $sh_ev['grid_to']; $sh_d = sh_ev_date_add( $sh_d, '+1 day' ) ) :
			if ( 'Monday' === sh_ev_fmt_date( $sh_d, 'l' ) ) :
				echo '<tr>';
			endif;
			if ( $sh_d < $sh_ev['first'] || $sh_d > $sh_ev['last'] ) :
				echo '<td class="sh-ev-grid__cell is-out" aria-hidden="true"></td>';
			else :
				$sh_list = isset( $sh_ev['days'][ $sh_d ] ) ? $sh_ev['days'][ $sh_d ] : array();
				$sh_n    = count( $sh_list );
				$sh_now  = $sh_d === $sh_ev['today'];
				?>
				<td class="sh-ev-grid__cell<?php echo ( $sh_now ? ' is-today' : '' ) . ( $sh_n ? ' has-events' : '' ) . ( $sh_d === $sh_sel ? ' is-selected' : '' ); ?>" id="d-<?php echo esc_attr( $sh_d ); ?>">
					<?php if ( $sh_now ) : ?><span class="sh-ev-anchor" id="today"></span><?php endif; ?>
					<span class="sh-ev-grid__num"<?php echo $sh_now ? ' aria-current="date"' : ''; ?>><?php echo esc_html( (string) (int) substr( $sh_d, 8, 2 ) ); ?></span>
					<?php if ( $sh_n ) : ?>
						<a class="sh-ev-grid__daylink" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'day' => $sh_d ), 'sh-ev-day-panel' ) ); ?>" data-sh-ev-pickday="<?php echo esc_attr( $sh_d ); ?>" aria-label="<?php echo esc_attr( sh_ev_fmt_date( $sh_d ) . ', ' . ( 1 === $sh_n ? '1 event' : $sh_n . ' events' ) ); ?>"></a>
						<span class="sh-ev-grid__dots" aria-hidden="true"><?php echo str_repeat( '<i></i>', min( $sh_n, 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static. ?></span>
						<ul class="sh-ev-gchips" role="list">
							<?php foreach ( $sh_list as $sh_i => $sh_e ) : ?>
								<?php
								// n ≤ 3 → all · n ≥ 4 → 2 + "+N more" · on narrow tables the 3rd of exactly 3 folds into "+1 more" (CSS only).
								if ( $sh_n >= 4 && $sh_i >= 2 ) :
									break;
								endif;
								$sh_opt = 3 === $sh_n && 2 === $sh_i;
								$sh_cont = ! empty( $sh_e['multi'] ) && (int) $sh_e['day'] > 1;
								?>
								<li class="sh-ev-gchip-li<?php echo $sh_opt ? ' sh-ev-opt' : ''; ?>">
									<a class="sh-ev-gchip" href="<?php echo esc_url( $sh_e['url'] ); ?>" aria-label="<?php echo esc_attr( $sh_e['title'] . ', ' . sh_ev_time_text( $sh_e ) ); ?>">
										<?php if ( $sh_cont ) : ?><span class="screen-reader-text"><?php echo esc_html( 'continued, ' . sh_ev_day_text( $sh_e ) . ' — ' ); ?></span><?php endif; ?>
										<span class="sh-ev-gchip__t"><?php if ( $sh_cont ) : ?><span class="sh-ev-gchip__cont" aria-hidden="true">↳ </span><?php endif; ?><?php echo esc_html( $sh_e['title'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $sh_n >= 3 ) : ?>
							<a class="sh-ev-more<?php echo 3 === $sh_n ? ' sh-ev-more--opt' : ''; ?>" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'view' => 'list' ), 'd-' . $sh_d ) ); ?>"><?php echo esc_html( sh_ev_label_fmt( 'more', array( 'n' => $sh_n - 2 ) ) ); ?><span class="screen-reader-text"> — <?php echo esc_html( sh_ev_fmt_date( $sh_d ) ); ?></span></a>
						<?php endif; ?>
					<?php endif; ?>
				</td>
				<?php
			endif;
			if ( 'Sunday' === sh_ev_fmt_date( $sh_d, 'l' ) ) :
				echo '</tr>';
			endif;
		endfor;
		?>
	</tbody>
</table>
<?php if ( ! $sh_ev['days'] ) : ?>
	<?php get_template_part( 'template-parts/events/empty', null, $args ); ?>
<?php else : ?>
	<div class="sh-ev-daypanel" id="sh-ev-day-panel" aria-live="polite">
		<?php foreach ( $sh_ev['days'] as $sh_d => $sh_list ) : ?>
			<section class="sh-ev-daygroup" id="sh-ev-day-<?php echo esc_attr( $sh_d ); ?>" aria-labelledby="sh-ev-dayh-<?php echo esc_attr( $sh_d ); ?>"<?php echo $sh_d === $sh_sel ? '' : ' hidden'; ?>>
				<h3 class="sh-ev-day" id="sh-ev-dayh-<?php echo esc_attr( $sh_d ); ?>" tabindex="-1">
					<span><?php echo esc_html( sh_ev_fmt_date( $sh_d ) ); ?></span>
					<?php if ( $sh_d === $sh_ev['today'] ) : ?><span class="sh-ev-tag"><?php echo esc_html( sh_ev_label( 'today' ) ); ?></span><?php endif; ?>
				</h3>
				<?php foreach ( $sh_list as $sh_e ) : ?>
					<?php get_template_part( 'template-parts/events/row', null, array( 'e' => $sh_e ) ); ?>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
