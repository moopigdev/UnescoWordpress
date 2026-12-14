<?php
/**
 * Events sidebar (DESIGN-SPEC §15.2): small calendar · List / Grid · Today. DOM order = Tab order (List → Grid → Today → days);
 * the small calendar is drawn first on wide screens with CSS `order`.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_ev = isset( $args['ev'] ) && is_array( $args['ev'] ) ? $args['ev'] : array();
if ( ! $sh_ev ) {
	return;
}
$sh_heads = array(
	'Monday'    => 'Mo',
	'Tuesday'   => 'Tu',
	'Wednesday' => 'We',
	'Thursday'  => 'Th',
	'Friday'    => 'Fr',
	'Saturday'  => 'Sa',
	'Sunday'    => 'Su',
);
?>
<aside class="sh-ev-side" aria-label="<?php esc_attr_e( 'Calendar controls', 'sharedheritage' ); ?>">
	<nav class="sh-ev-views" aria-label="<?php esc_attr_e( 'View', 'sharedheritage' ); ?>">
		<?php foreach ( array( 'list' => 'list', 'grid' => 'grid' ) as $sh_v => $sh_icon ) : ?>
			<a class="sh-ev-view<?php echo $sh_ev['view'] === $sh_v ? ' is-active' : ''; ?>" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'view' => $sh_v ) ) ); ?>"<?php echo $sh_ev['view'] === $sh_v ? ' aria-current="page"' : ''; ?>>
				<?php echo sh_ev_icon( $sh_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php echo esc_html( sh_ev_label( $sh_v ) ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<a class="sh-ev-today" href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array( 'month' => '' ), 'today' ) ); ?>"><?php echo esc_html( sh_ev_label( 'today' ) ); ?></a>
	<details class="sh-ev-cal" open>
		<summary class="sh-ev-cal__sum"><span><?php echo esc_html( sh_ev_label( 'calendar' ) ); ?></span><?php echo sh_ev_icon( 'chev-d' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></summary>
		<div class="sh-ev-cal__body">
			<h2 class="sh-ev-cal__label"><?php echo esc_html( sh_ev_label( 'calendar' ) ); ?></h2>
			<h2 class="sh-ev-cal__month"><?php echo esc_html( sh_ev_fmt_date( $sh_ev['first'], 'F Y' ) ); ?></h2>
			<table class="sh-ev-minical">
				<caption class="screen-reader-text"><?php echo esc_html( sh_ev_fmt_date( $sh_ev['first'], 'F Y' ) ); ?></caption>
				<thead>
					<tr>
						<?php foreach ( $sh_heads as $sh_full => $sh_abbr ) : ?>
							<th scope="col"><abbr title="<?php echo esc_attr( $sh_full ); ?>"><?php echo esc_html( $sh_abbr ); ?></abbr></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php
					for ( $sh_d = $sh_ev['grid_from']; $sh_d <= $sh_ev['grid_to']; $sh_d = sh_ev_date_add( $sh_d, '+1 day' ) ) :
						$sh_in   = $sh_d >= $sh_ev['first'] && $sh_d <= $sh_ev['last'];
						$sh_num  = (int) substr( $sh_d, 8, 2 );
						$sh_cnt  = $sh_in && isset( $sh_ev['by_day'][ $sh_d ] ) ? count( $sh_ev['by_day'][ $sh_d ] ) : 0;
						$sh_now  = $sh_d === $sh_ev['today'];
						$sh_cls  = 'sh-ev-minical__day' . ( $sh_now ? ' is-today' : '' ) . ( $sh_cnt ? ' has-events' : '' ) . ( $sh_in ? '' : ' is-out' );
						if ( 'Monday' === sh_ev_fmt_date( $sh_d, 'l' ) ) :
							echo '<tr>';
						endif;
						?>
						<td class="<?php echo esc_attr( $sh_cls ); ?>">
							<?php if ( ! $sh_in ) : ?>
								<span aria-hidden="true"><?php echo esc_html( (string) $sh_num ); ?></span>
							<?php elseif ( $sh_cnt ) : ?>
								<a href="<?php echo esc_url( sh_ev_state_url( $sh_ev, array(), 'd-' . $sh_d ) ); ?>" data-sh-ev-day="<?php echo esc_attr( $sh_d ); ?>" aria-label="<?php echo esc_attr( sh_ev_fmt_date( $sh_d ) . ', ' . ( 1 === $sh_cnt ? '1 event' : $sh_cnt . ' events' ) ); ?>"<?php echo $sh_now ? ' aria-current="date"' : ''; ?>><?php echo esc_html( (string) $sh_num ); ?></a>
							<?php else : ?>
								<span<?php echo $sh_now ? ' aria-current="date"' : ''; ?>><?php echo esc_html( (string) $sh_num ); ?></span>
							<?php endif; ?>
						</td>
						<?php
						if ( 'Sunday' === sh_ev_fmt_date( $sh_d, 'l' ) ) :
							echo '</tr>';
						endif;
					endfor;
					?>
				</tbody>
			</table>
		</div>
	</details>
</aside>
