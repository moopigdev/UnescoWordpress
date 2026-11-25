<?php
/**
 * 5.5 Understanding Shared Histories — page slug "understanding-shared-histories" (D74 · D76 · DESIGN-SPEC §13 · no Figma).
 * Hero · sticky section menu · About · Teacher's Guide (+ Introductory Lesson) · Units (+ "DOWNLOAD IN <language>" per unit) · Apps ·
 * Children's Books. Every text / picture / PDF = a field sh_th_* (D10); file sizes are read from the attached PDF. Back = after the footer.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

get_header();
$sh_id  = (int) get_queried_object_id();
$sh_ext = sh55_t( $sh_id, 'ext_label' );
/** Paragraph list → <p>…</p> (the items are already safe HTML from sh_rich_paragraphs). */
$sh_ps = static fn( array $a, string $c = '' ): string => implode( '', array_map( static fn( $p ) => '<p' . ( '' !== $c ? ' class="' . esc_attr( $c ) . '"' : '' ) . '>' . $p . '</p>', $a ) );
/** <h2> with the teal underline (§13.2) · '' when no text. */
$sh_h2 = static fn( string $t, string $id = '' ): string => '' === $t ? '' : '<h2 class="sh55-h2"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '-h"' : '' ) . '>' . esc_html( $t ) . '</h2>';
$sh_li = static function ( array $items ): string {
	return $items ? '<ul class="sh55-list">' . implode( '', array_map( static fn( $i ) => '<li>' . esc_html( $i ) . '</li>', $items ) ) . '</ul>' : '';
};

// Units: number => title/label (the menu and the cards read them).
$sh_units = array();
for ( $sh_n = 1; $sh_n <= 4; $sh_n++ ) {
	$sh_units[ $sh_n ] = array(
		'label' => sh55_t( $sh_id, "u{$sh_n}_label" ),
		'title' => sh55_t( $sh_id, "u{$sh_n}_title" ),
		'file'  => sh55_file( $sh_id, "u{$sh_n}_file" ),
	);
}

// Section menu (§13.3): label · anchor · children.
$sh_nav = array(
	array( sh55_t( $sh_id, 'nav_1' ), 'about', array() ),
	array( sh55_t( $sh_id, 'nav_2' ), 'teachers-guide', array( array( sh55_t( $sh_id, 'nav_2_1' ), 'introductory-lesson' ) ) ),
	array( sh55_t( $sh_id, 'nav_3' ), 'units', array() ),
	array( sh55_t( $sh_id, 'nav_4' ), 'apps', array() ),
	array( sh55_t( $sh_id, 'nav_5' ), 'childrens-books', array() ),
);
foreach ( $sh_units as $sh_n => $sh_u ) {
	if ( '' !== $sh_u['title'] ) {
		$sh_nav[2][2][] = array( $sh_n . ' ' . $sh_u['title'], 'unit-' . $sh_n );
	}
}
?>
<div class="sh55">
	<header class="sh55-hero sh55-wrap">
		<h1 class="sh55-hero__title"><?php echo esc_html( get_the_title( $sh_id ) ); ?></h1>
		<?php if ( '' !== sh55_t( $sh_id, 'subtitle' ) ) : ?>
			<p class="sh55-hero__sub"><?php echo esc_html( sh55_t( $sh_id, 'subtitle' ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== sh55_t( $sh_id, 'quote' ) ) : ?>
			<figure class="sh55-hero__quote">
				<blockquote><p><?php echo esc_html( sh55_t( $sh_id, 'quote' ) ); ?></p></blockquote>
				<?php if ( '' !== sh55_t( $sh_id, 'quote_attr' ) ) : ?>
					<figcaption><?php echo esc_html( sh55_t( $sh_id, 'quote_attr' ) ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</header>

	<nav class="sh55-menu" id="sh-sections" aria-label="<?php esc_attr_e( 'Sections of this page', 'sharedheritage' ); ?>">
		<ul class="sh55-menu__list">
			<?php foreach ( $sh_nav as $sh_item ) : ?>
				<?php if ( '' === $sh_item[0] ) : continue; endif; ?>
				<li class="sh55-menu__item<?php echo $sh_item[2] ? ' sh55-menu__item--has-sub' : ''; ?>">
					<a class="sh55-menu__link" href="#<?php echo esc_attr( $sh_item[1] ); ?>" data-sh55-target="<?php echo esc_attr( $sh_item[1] ); ?>"><?php echo esc_html( $sh_item[0] ); ?></a>
					<?php if ( $sh_item[2] ) : ?>
						<ul class="sh55-menu__sub">
							<?php foreach ( $sh_item[2] as $sh_sub ) : ?>
								<li><a href="#<?php echo esc_attr( $sh_sub[1] ); ?>"><?php echo esc_html( $sh_sub[0] ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<?php /* ================= 1 About ================= */ ?>
	<section class="sh55-sec" id="about" aria-labelledby="about-h">
		<div class="sh55-wrap">
			<?php echo $sh_h2( sh55_t( $sh_id, 'about_h' ), 'about' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure. ?>
			<div class="sh55-text">
				<?php if ( '' !== sh55_t( $sh_id, 'repo_h' ) ) : ?><h3 class="sh55-h3"><?php echo esc_html( sh55_t( $sh_id, 'repo_h' ) ); ?></h3><?php endif; ?>
				<?php echo $sh_ps( sh55_p( $sh_id, 'repo_body' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd inline html. ?>
				<?php if ( '' !== sh55_t( $sh_id, 'repo_callout' ) ) : ?><p class="sh55-callout"><?php echo esc_html( sh55_t( $sh_id, 'repo_callout' ) ); ?></p><?php endif; ?>
			</div>
			<ul class="sh55-ucards" role="list">
				<?php
				for ( $sh_n = 1; $sh_n <= 4; $sh_n++ ) :
					$sh_cover = sh55_img( $sh_id, "u{$sh_n}_cover", array( 'class' => 'sh55-ucard__img' ) );
					$sh_label = sh55_t( $sh_id, "uc_{$sh_n}_label" );
					$sh_body  = sh55_p( $sh_id, "uc_{$sh_n}_body" );
					$sh_file  = $sh_units[ $sh_n ]['file'];
					if ( '' === $sh_cover && '' === $sh_label && ! $sh_body ) {
						continue;
					}
					$sh_tag = $sh_file ? 'a' : 'div';
					?>
					<li class="sh55-ucards__li">
						<<?php echo $sh_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'a' or 'div'. ?> class="sh55-ucard"<?php echo $sh_file ? ' href="' . esc_url( $sh_file['url'] ) . '" download="' . esc_attr( $sh_file['name'] ) . '" type="application/pdf"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<span class="sh55-ucard__cover"><?php echo $sh_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes. ?></span>
							<span class="sh55-ucard__body">
								<?php if ( '' !== $sh_label ) : ?><span class="sh55-ucard__label"><?php echo esc_html( $sh_label ); ?></span><?php endif; ?>
								<?php echo $sh_ps( $sh_body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<?php echo $sh_file ? sh55_card_bar( $sh_file ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</<?php echo $sh_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					</li>
				<?php endfor; ?>
			</ul>
			<div class="sh55-text sh55-text--project">
				<?php if ( '' !== sh55_t( $sh_id, 'project_h' ) ) : ?><h3 class="sh55-h3"><?php echo esc_html( sh55_t( $sh_id, 'project_h' ) ); ?></h3><?php endif; ?>
				<?php if ( '' !== sh55_t( $sh_id, 'project_quote' ) ) : ?>
					<figure class="sh55-quote">
						<blockquote><p><?php echo esc_html( sh55_t( $sh_id, 'project_quote' ) ); ?></p></blockquote>
						<?php if ( '' !== sh55_t( $sh_id, 'project_quote_attr' ) ) : ?><figcaption><?php echo esc_html( sh55_t( $sh_id, 'project_quote_attr' ) ); ?></figcaption><?php endif; ?>
					</figure>
				<?php endif; ?>
				<?php echo $sh_ps( sh55_p( $sh_id, 'project_body' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( '' !== sh55_t( $sh_id, 'endorse_h' ) ) : ?><h4 class="sh55-h4 sh55-h4--lg"><?php echo esc_html( sh55_t( $sh_id, 'endorse_h' ) ); ?></h4><?php endif; ?>
				<?php echo $sh_ps( sh55_p( $sh_id, 'endorse_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo $sh_li( sh55_lines( $sh_id, 'endorse_items' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</section>

	<?php /* ================= 2 Teacher's Guide + Introductory Lesson ================= */ ?>
	<section class="sh55-sec sh55-sec--grey" id="teachers-guide" aria-labelledby="teachers-guide-h">
		<div class="sh55-wrap">
			<?php echo $sh_h2( sh55_t( $sh_id, 'tg_h' ), 'teachers-guide' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="sh55-tg">
				<?php $sh_cover = sh55_img( $sh_id, 'tg_cover', array( 'class' => 'sh55-tg__img' ) ); ?>
				<?php if ( '' !== $sh_cover ) : ?><div class="sh55-tg__cover"><?php echo $sh_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
				<div class="sh55-text">
					<?php if ( '' !== sh55_t( $sh_id, 'tg_obj_h' ) ) : ?><h3 class="sh55-h4 sh55-h4--lg"><?php echo esc_html( sh55_t( $sh_id, 'tg_obj_h' ) ); ?></h3><?php endif; ?>
					<?php echo $sh_ps( sh55_p( $sh_id, 'tg_obj_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( '' !== sh55_t( $sh_id, 'tg_aud_h' ) ) : ?><h3 class="sh55-h4 sh55-h4--lg"><?php echo esc_html( sh55_t( $sh_id, 'tg_aud_h' ) ); ?></h3><?php endif; ?>
					<?php echo $sh_ps( sh55_p( $sh_id, 'tg_aud_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="sh55-actions"><?php echo sh55_btn_a( sh55_t( $sh_id, 'tg_btn' ), sh55_file( $sh_id, 'tg_file' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>
			</div>

			<?php $sh_intro_file = sh55_file( $sh_id, 'il_file' ); ?>
			<div class="sh55-block">
				<?php if ( '' !== sh55_t( $sh_id, 'tg_struct_h' ) ) : ?><h3 class="sh55-h3"><?php echo esc_html( sh55_t( $sh_id, 'tg_struct_h' ) ); ?></h3><?php endif; ?>
				<ul class="sh55-parts" role="list">
					<?php for ( $sh_n = 1; $sh_n <= 5; $sh_n++ ) : ?>
						<?php if ( '' === sh55_t( $sh_id, "tg_part_{$sh_n}_label" ) && '' === sh55_t( $sh_id, "tg_part_{$sh_n}_text" ) ) : continue; endif; ?>
						<li class="sh55-part">
							<span class="sh55-h4"><?php echo esc_html( sh55_t( $sh_id, "tg_part_{$sh_n}_label" ) ); ?></span>
							<span class="sh55-part__text"><?php echo esc_html( sh55_t( $sh_id, "tg_part_{$sh_n}_text" ) ); ?></span>
						</li>
					<?php endfor; ?>
					<?php if ( '' !== sh55_t( $sh_id, 'tg_intro_label' ) ) : ?>
						<li class="sh55-part sh55-part--intro">
							<<?php echo $sh_intro_file ? 'a' : 'div'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="sh55-part__card"<?php echo $sh_intro_file ? ' href="' . esc_url( $sh_intro_file['url'] ) . '" download="' . esc_attr( $sh_intro_file['name'] ) . '" type="application/pdf"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
								<span class="sh55-part__main">
									<span class="sh55-h4"><?php echo esc_html( sh55_t( $sh_id, 'tg_intro_label' ) ); ?></span>
									<span class="sh55-part__text"><?php echo esc_html( sh55_t( $sh_id, 'tg_intro_text' ) ); ?></span>
								</span>
								<?php echo $sh_intro_file ? sh55_card_bar( $sh_intro_file ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</<?php echo $sh_intro_file ? 'a' : 'div'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						</li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="sh55-block sh55-il" id="introductory-lesson">
				<?php if ( '' !== sh55_t( $sh_id, 'il_label' ) ) : ?><p class="sh55-h4"><?php echo esc_html( sh55_t( $sh_id, 'il_label' ) ); ?></p><?php endif; ?>
				<?php if ( '' !== sh55_t( $sh_id, 'il_title' ) ) : ?><h3 class="sh55-il__title"><?php echo esc_html( sh55_t( $sh_id, 'il_title' ) ); ?></h3><?php endif; ?>
				<div class="sh55-text">
					<?php echo $sh_ps( sh55_p( $sh_id, 'il_summary' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( '' !== sh55_t( $sh_id, 'il_why_h' ) ) : ?><h4 class="sh55-h4 sh55-h4--lg"><?php echo esc_html( sh55_t( $sh_id, 'il_why_h' ) ); ?></h4><?php endif; ?>
				</div>
				<ul class="sh55-why" role="list">
					<?php for ( $sh_n = 1; $sh_n <= 4; $sh_n++ ) : ?>
						<?php $sh_w = sh55_p( $sh_id, "il_why_{$sh_n}" ); ?>
						<?php if ( $sh_w ) : ?><li class="sh55-why__card"><?php echo $sh_ps( $sh_w ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li><?php endif; ?>
					<?php endfor; ?>
				</ul>
				<div class="sh55-actions"><?php echo sh55_btn_a( sh55_t( $sh_id, 'il_btn' ), $sh_intro_file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php if ( '' !== sh55_t( $sh_id, 'il_struct_h' ) ) : ?><h3 class="sh55-h3 sh55-h3--gap"><?php echo esc_html( sh55_t( $sh_id, 'il_struct_h' ) ); ?></h3><?php endif; ?>
				<ol class="sh55-steps">
					<?php for ( $sh_n = 1; $sh_n <= 5; $sh_n++ ) : ?>
						<?php if ( '' === sh55_t( $sh_id, "il_step_{$sh_n}_title" ) ) : continue; endif; ?>
						<li class="sh55-step">
							<span class="sh55-step__title"><?php echo esc_html( sh55_t( $sh_id, "il_step_{$sh_n}_title" ) ); ?></span>
							<span class="sh55-step__text"><?php echo wp_kses( implode( ' ', sh55_p( $sh_id, "il_step_{$sh_n}_text" ) ), array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'br' => array() ) ); ?></span>
						</li>
					<?php endfor; ?>
				</ol>
			</div>
		</div>
	</section>

	<?php /* ================= 3 Units ================= */ ?>
	<section class="sh55-sec" id="units" aria-labelledby="units-h">
		<div class="sh55-wrap">
			<?php echo $sh_h2( sh55_t( $sh_id, 'units_h' ), 'units' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php
			foreach ( $sh_units as $sh_n => $sh_u ) :
				if ( '' === $sh_u['title'] && '' === $sh_u['label'] ) {
					continue;
				}
				$sh_lead = sh55_t( $sh_id, "u{$sh_n}_lead" );
				$sh_list = sh55_lines( $sh_id, "u{$sh_n}_list" );
				$sh_disc = sh55_t( $sh_id, "u{$sh_n}_discover_label" );
				?>
				<article class="sh55-unit" id="unit-<?php echo (int) $sh_n; ?>" aria-labelledby="unit-<?php echo (int) $sh_n; ?>-t">
					<div class="sh55-unit__cover"><?php echo sh55_img( $sh_id, "u{$sh_n}_cover", array( 'class' => 'sh55-unit__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="sh55-unit__main">
						<p class="sh55-h4"><?php echo esc_html( $sh_u['label'] ); ?></p>
						<h3 class="sh55-unit__title" id="unit-<?php echo (int) $sh_n; ?>-t"><?php echo esc_html( $sh_u['title'] ); ?></h3>
						<div class="sh55-text">
							<?php if ( '' !== sh55_t( $sh_id, "u{$sh_n}_intro_label" ) ) : ?><p class="sh55-h4 sh55-h4--muted"><?php echo esc_html( sh55_t( $sh_id, "u{$sh_n}_intro_label" ) ); ?></p><?php endif; ?>
							<?php if ( '' !== $sh_lead ) : ?><p class="sh55-lead"><?php echo esc_html( $sh_lead ); ?></p><?php endif; ?>
							<?php echo $sh_ps( sh55_p( $sh_id, "u{$sh_n}_body" ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php if ( '' !== $sh_disc ) : ?><p><?php echo esc_html( $sh_disc ); ?></p><?php endif; ?>
							<?php echo $sh_li( $sh_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<div class="sh55-actions"><?php echo sh55_btn_a( sh55_t( $sh_id, "u{$sh_n}_btn" ), $sh_u['file'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php
						$sh_langs = '';
						for ( $sh_j = 1; $sh_j <= 4; $sh_j++ ) {
							$sh_langs .= sh55_btn_b( sh55_t( $sh_id, "u{$sh_n}_lang_{$sh_j}_btn" ), sh55_file( $sh_id, "u{$sh_n}_lang_{$sh_j}_file" ), $sh_u['label'] ? ucfirst( strtolower( $sh_u['label'] ) ) : 'Unit ' . $sh_n );
						}
						?>
						<?php if ( '' !== $sh_langs ) : ?><div class="sh55-langs"><?php echo $sh_langs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
					</div>
					<?php
					$sh_lessons = array();
					for ( $sh_k = 1; $sh_k <= 8; $sh_k++ ) {
						$sh_ll = sh55_t( $sh_id, "u{$sh_n}_l{$sh_k}_label" );
						$sh_lt = sh55_t( $sh_id, "u{$sh_n}_l{$sh_k}_title" );
						if ( '' !== $sh_ll || '' !== $sh_lt ) {
							$sh_lessons[] = array( $sh_ll, $sh_lt, (string) esc_url_raw( sh55_t( $sh_id, "u{$sh_n}_l{$sh_k}_url" ), array( 'http', 'https' ) ) );
						}
					}
					if ( $sh_lessons ) :
						?>
						<div class="sh55-unit__struct">
							<h4 class="sh55-h3"><?php echo esc_html( sh55_t( $sh_id, "u{$sh_n}_struct_label" ) ); ?></h4>
							<ul class="sh55-lessons" role="list">
								<?php foreach ( $sh_lessons as $sh_l ) : ?>
									<li class="sh55-lesson">
										<span class="sh55-h4"><?php echo esc_html( $sh_l[0] ); ?></span>
										<?php if ( '' !== $sh_l[2] ) : ?>
											<a class="sh55-link" href="<?php echo esc_url( $sh_l[2] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $sh_l[1] ); ?><?php echo sh55_icon( 'ext' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
										<?php else : ?>
											<span class="sh55-lesson__t"><?php echo esc_html( $sh_l[1] ); ?></span>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

	<?php /* ================= 5 Apps ================= */ ?>
	<section class="sh55-sec" id="apps" aria-labelledby="apps-h">
		<div class="sh55-wrap">
			<?php echo $sh_h2( sh55_t( $sh_id, 'apps_h' ), 'apps' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<ul class="sh55-apps" role="list">
				<?php
				for ( $sh_a = 1; $sh_a <= 2; $sh_a++ ) :
					$sh_name = sh55_t( $sh_id, "app_{$sh_a}_name" );
					if ( '' === $sh_name ) {
						continue;
					}
					$sh_shots = '';
					for ( $sh_k = 1; $sh_k <= 6; $sh_k++ ) {
						$sh_shots .= sh55_img( $sh_id, "app_{$sh_a}_img_{$sh_k}", array( 'class' => 'sh55-app__shot' ) );
					}
					?>
					<li class="sh55-app">
						<?php if ( '' !== $sh_shots ) : ?><div class="sh55-app__gallery" tabindex="0" role="region" aria-label="<?php echo esc_attr( $sh_name . ' screenshots' ); ?>"><?php echo $sh_shots; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
						<div class="sh55-app__body">
							<h3 class="sh55-h3 sh55-h3--lg"><?php echo esc_html( $sh_name ); ?></h3>
							<?php if ( '' !== sh55_t( $sh_id, "app_{$sh_a}_platform" ) ) : ?><p class="sh55-app__platform"><?php echo esc_html( sh55_t( $sh_id, "app_{$sh_a}_platform" ) ); ?></p><?php endif; ?>
							<?php if ( '' !== sh55_t( $sh_id, "app_{$sh_a}_award" ) ) : ?><p class="sh55-app__award"><?php echo esc_html( sh55_t( $sh_id, "app_{$sh_a}_award" ) ); ?></p><?php endif; ?>
							<p class="sh55-app__desc"><?php echo esc_html( sh55_t( $sh_id, "app_{$sh_a}_desc" ) ); ?></p>
							<?php echo sh55_btn_d( sh55_t( $sh_id, "app_{$sh_a}_btn" ), sh55_t( $sh_id, "app_{$sh_a}_url" ), $sh_ext ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</li>
				<?php endfor; ?>
			</ul>
		</div>
	</section>

	<?php /* ================= 6 Children's Books ================= */ ?>
	<section class="sh55-sec sh55-sec--grey" id="childrens-books" aria-labelledby="childrens-books-h">
		<div class="sh55-wrap">
			<?php echo $sh_h2( sh55_t( $sh_id, 'books_h' ), 'childrens-books' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<ul class="sh55-meta" role="list">
				<?php for ( $sh_n = 1; $sh_n <= 4; $sh_n++ ) : ?>
					<?php $sh_m = sh55_p( $sh_id, "book_meta_{$sh_n}" ); ?>
					<?php if ( $sh_m ) : ?><li class="sh55-meta__item"><?php echo implode( '<br>', $sh_m ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd inline html. ?></li><?php endif; ?>
				<?php endfor; ?>
			</ul>
			<ul class="sh55-books" role="list">
				<?php for ( $sh_n = 1; $sh_n <= 2; $sh_n++ ) : ?>
					<?php if ( '' === sh55_t( $sh_id, "book_{$sh_n}_title" ) ) : continue; endif; ?>
					<li class="sh55-book">
						<div class="sh55-book__cover"><?php echo sh55_img( $sh_id, "book_{$sh_n}_cover", array( 'class' => 'sh55-book__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<div class="sh55-book__body">
							<p class="sh55-h4"><?php echo esc_html( sh55_t( $sh_id, "book_{$sh_n}_volume" ) ); ?></p>
							<h3 class="sh55-h3 sh55-h3--lg"><?php echo esc_html( sh55_t( $sh_id, "book_{$sh_n}_title" ) ); ?></h3>
							<p class="sh55-book__desc"><?php echo esc_html( sh55_t( $sh_id, "book_{$sh_n}_desc" ) ); ?></p>
							<div class="sh55-actions"><?php echo sh55_btn_a( sh55_t( $sh_id, "book_{$sh_n}_btn" ), sh55_file( $sh_id, "book_{$sh_n}_file" ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<?php if ( '' !== sh55_t( $sh_id, "book_{$sh_n}_note_link_text" ) || '' !== sh55_t( $sh_id, "book_{$sh_n}_note_text" ) ) : ?>
								<p class="sh55-book__note"><?php echo sh55_note( sh55_t( $sh_id, "book_{$sh_n}_note_text" ), sh55_t( $sh_id, "book_{$sh_n}_note_link_text" ), sh55_t( $sh_id, "book_{$sh_n}_note_url" ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endfor; ?>
			</ul>
		</div>
	</section>
</div>
<?php
get_footer();
