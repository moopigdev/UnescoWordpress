<?php
/**
 * Field lists of page 5.5 (sh_th_*) — see pages-1125-sh55.php. Key scheme (docs/CONTENT-MODEL.md §13):
 *   text → text · "lines" → textarea, one item per line · "html" → textarea (inline_html: <strong> <em> <br> only,
 *   blank line = new paragraph) · image / file (PDF) → attachment id. Numbered slots: tg_part_n · il_why_n · il_step_n ·
 *   u<unit>_l<lesson>_* · t<lang>_u<unit>_* · app_<a>_img_<i> · book_<b>_*.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builders: text · lines · html · image · pdf (each returns one field definition).
 *
 * @return array<string, callable>
 */
function sh_th_builders(): array {
	return array(
		'text'  => static fn( string $n, string $l, string $h = '' ): array => sh_f( 'sh_th_' . $n, 'text', $l, array( 'instructions' => $h ) ),
		'lines' => static fn( string $n, string $l, string $h = '' ): array => sh_f( 'sh_th_' . $n, 'textarea', $l, array( 'instructions' => $h, 'rows' => 6 ) ),
		'html'  => static fn( string $n, string $l, string $h = '' ): array => sh_f(
			'sh_th_' . $n,
			'textarea',
			$l,
			array(
				'instructions' => ( '' !== $h ? $h . ' ' : '' ) . 'A blank line starts a new paragraph. Bold: <strong>…</strong>.',
				'rows'         => 6,
				'format'       => 'inline_html',
			)
		),
		'image' => static fn( string $n, string $l, string $h = '' ): array => sh_f( 'sh_th_' . $n, 'image', $l, array( 'instructions' => $h ) ),
		'pdf'   => static fn( string $n, string $l, string $h = '' ): array => sh_f(
			'sh_th_' . $n,
			'file',
			$l,
			array(
				'instructions' => ( '' !== $h ? $h . ' ' : '' ) . 'The size shown on the button ("PDF · 43 MB") comes from this file. Empty = no button.',
				'mime_types'   => 'pdf',
			)
		),
		'url'   => static fn( string $n, string $l, string $h = '' ): array => sh_f( 'sh_th_' . $n, 'url', $l, array( 'instructions' => $h ) ),
	);
}

/**
 * Groups of the page: id => [title, fields].
 *
 * @return array<string, array{0:string, 1:array<int, array<string, mixed>>}>
 */
function sh_th_group_lists(): array {
	$b = sh_th_builders();
	$t = $b['text'];
	$g = $b['lines'];
	$h = $b['html'];
	$i = $b['image'];
	$p = $b['pdf'];
	$u = $b['url'];

	// Page · menu.
	$page = array(
		$t( 'subtitle', 'Subtitle', 'Under the title (the title itself = the page title above).' ),
		$t( 'quote', 'Opening quote' ),
		$t( 'quote_attr', 'Opening quote: speaker' ),
		$t( 'ext_label', 'Label on buttons that open another website', 'e.g. External' ),
		sh_tab( 'Section menu' ),
	);
	foreach ( array( 1 => 'About', 2 => 'Teacher\'s Guide', 3 => 'Units', 4 => 'Translations', 5 => 'Apps', 6 => 'Children\'s Books' ) as $n => $label ) {
		$page[] = $t( "nav_{$n}", "Menu {$n}: {$label}", 'The section it scrolls to is fixed.' );
	}
	$page[] = $t( 'nav_2_1', 'Menu 2 drop-down: Introductory Lesson', 'Units: "<number> <unit title>" · Translations: the language names (Translations tab).' );

	// About.
	$about = array(
		$t( 'about_h', 'Section heading' ),
		$t( 'repo_h', 'Repository: heading' ),
		$h( 'repo_body', 'Repository: text' ),
		$t( 'repo_callout', 'Repository: highlighted sentence' ),
		sh_tab( 'Unit cards (picture + PDF: see the Units tab)' ),
	);
	for ( $n = 1; $n <= 4; $n++ ) {
		$about[] = $t( "uc_{$n}_label", "Card {$n}: label", 'e.g. Unit 1' );
		$about[] = $h( "uc_{$n}_body", "Card {$n}: text", 'Start with the unit name in bold.' );
	}
	array_push(
		$about,
		sh_tab( 'About the project' ),
		$t( 'project_h', 'Heading' ),
		$t( 'project_quote', 'Quote' ),
		$t( 'project_quote_attr', 'Quote: speaker' ),
		$h( 'project_body', 'Text' ),
		$t( 'endorse_h', 'Official Endorsements: heading' ),
		$g( 'endorse_text', 'Official Endorsements: text' ),
		$g( 'endorse_items', 'Official Endorsements: list', 'One item per line.' )
	);

	// Teacher's Guide + Introductory Lesson.
	$tg = array(
		$t( 'tg_h', 'Section heading' ),
		$i( 'tg_cover', 'Cover (180×255)', 'Also the cover on the translation panels.' ),
		$t( 'tg_obj_h', 'Objective: heading' ),
		$h( 'tg_obj_text', 'Objective: text' ),
		$t( 'tg_aud_h', 'Audience: heading' ),
		$h( 'tg_aud_text', 'Audience: text' ),
		$p( 'tg_file', 'Guide PDF' ),
		$t( 'tg_btn', 'Guide button text' ),
		$t( 'tg_struct_h', 'Structure: heading' ),
	);
	for ( $n = 1; $n <= 5; $n++ ) {
		$tg[] = $t( "tg_part_{$n}_label", "Part {$n}: label" );
		$tg[] = $t( "tg_part_{$n}_text", "Part {$n}: text" );
	}
	array_push(
		$tg,
		$t( 'tg_intro_label', 'Intro-lesson card: label' ),
		$t( 'tg_intro_text', 'Intro-lesson card: text', 'Its PDF = the Introductory Lesson PDF below.' ),
		sh_tab( 'Introductory Lesson' ),
		$t( 'il_label', 'Heading line 1' ),
		$t( 'il_title', 'Heading line 2' ),
		$h( 'il_summary', 'Summary' ),
		$t( 'il_why_h', '"Why" heading' )
	);
	for ( $n = 1; $n <= 4; $n++ ) {
		$tg[] = $h( "il_why_{$n}", "Why {$n}", 'Bold lead sentence first.' );
	}
	array_push( $tg, $p( 'il_file', 'Lesson PDF' ), $t( 'il_btn', 'Lesson button text' ), $t( 'il_struct_h', 'Structure: heading' ) );
	for ( $n = 1; $n <= 5; $n++ ) {
		$tg[] = $t( "il_step_{$n}_title", "Step {$n}: title" );
		$tg[] = $h( "il_step_{$n}_text", "Step {$n}: text" );
	}

	// Units.
	$units = array( $t( 'units_h', 'Section heading' ) );
	for ( $n = 1; $n <= 4; $n++ ) {
		array_push(
			$units,
			sh_tab( "Unit {$n}" ),
			$t( "u{$n}_label", "Unit {$n}: label", 'e.g. UNIT 1' ),
			$t( "u{$n}_title", "Unit {$n}: title" ),
			$i( "u{$n}_cover", "Unit {$n}: cover (265×375)", 'Also on the About card and the translation panels.' ),
			$t( "u{$n}_intro_label", "Unit {$n}: small heading before the text", 'e.g. INTRODUCTION' ),
			$t( "u{$n}_lead", "Unit {$n}: opening sentence (bigger, bold)", 'Optional.' ),
			$h( "u{$n}_body", "Unit {$n}: text" ),
			$t( "u{$n}_discover_label", "Unit {$n}: line before the list", 'Optional.' ),
			$g( "u{$n}_list", "Unit {$n}: list", 'One item per line. Optional.' ),
			$p( "u{$n}_file", "Unit {$n}: PDF", 'Also the PDF of the About card.' ),
			$t( "u{$n}_btn", "Unit {$n}: button text" ),
			$t( "u{$n}_struct_label", "Unit {$n}: Structure heading" )
		);
		for ( $k = 1; $k <= SH_TH_LESSON_SLOTS; $k++ ) {
			$units[] = $t( "u{$n}_l{$k}_label", "Lesson {$k}: label", 'e.g. LESSON 1. Empty label + title = no lesson.' );
			$units[] = $t( "u{$n}_l{$k}_title", "Lesson {$k}: title" );
			$units[] = $u( "u{$n}_l{$k}_url", "Lesson {$k}: web address", 'Optional — makes the lesson a link to another website.' );
		}
	}

	// Translations.
	$tr = array(
		$t( 'tr_h', 'Section heading' ),
		$t( 'tr_col_lang', 'Table: first column heading' ),
		$t( 'tr_col_1', 'Table: column 1 heading' ),
	);
	for ( $n = 2; $n <= 5; $n++ ) {
		$tr[] = $t( "tr_col_{$n}", "Table: column {$n} heading" );
	}
	foreach ( sh_th_langs() as $j => $lang ) {
		array_push(
			$tr,
			sh_tab( ucfirst( $lang[0] ) ),
			$t( "t{$j}_name", 'Language name (menu · tab · table)', 'Page language code: ' . $lang[1] ),
			$t( "t{$j}_heading", 'Small heading above the title' ),
			$t( "t{$j}_title", 'Title' ),
			$t( "t{$j}_subtitle", 'Subtitle' ),
			$h( "t{$j}_body", 'Text' ),
			$g( "t{$j}_bold", 'Closing sentence (bold)' ),
			$t( "t{$j}_tg_title", 'Teacher\'s guide card: title' ),
			$h( "t{$j}_tg_text", 'Teacher\'s guide card: text' ),
			$p( "t{$j}_tg_file", 'Teacher\'s guide PDF' )
		);
		for ( $k = 1; $k <= 4; $k++ ) {
			array_push(
				$tr,
				$t( "t{$j}_u{$k}_label", "Unit {$k} card: label" ),
				$t( "t{$j}_u{$k}_title", "Unit {$k} card: title" ),
				$g( "t{$j}_u{$k}_summary", "Unit {$k} card: summary", 'Optional.' ),
				$g( "t{$j}_u{$k}_lines", "Unit {$k} card: lessons", 'One per line.' ),
				$p( "t{$j}_u{$k}_file", "Unit {$k} card: PDF" )
			);
		}
	}

	// Apps · Children's Books.
	$ab = array( $t( 'apps_h', 'Apps: section heading' ) );
	for ( $a = 1; $a <= 2; $a++ ) {
		array_push(
			$ab,
			sh_tab( "App {$a}" ),
			$t( "app_{$a}_name", 'Name' ),
			$t( "app_{$a}_platform", 'Platform line' ),
			$t( "app_{$a}_award", 'Award badge' ),
			$g( "app_{$a}_desc", 'Description' ),
			$u( "app_{$a}_url", 'Download address (another website)' ),
			$t( "app_{$a}_btn", 'Button text' )
		);
		for ( $k = 1; $k <= SH_TH_APP_IMAGES; $k++ ) {
			$ab[] = $i( "app_{$a}_img_{$k}", "Screenshot {$k}", 'The alt text = the picture\'s alt text in the media library.' );
		}
	}
	$ab[] = sh_tab( 'Children\'s Books' );
	$ab[] = $t( 'books_h', 'Section heading' );
	for ( $n = 1; $n <= 4; $n++ ) {
		$ab[] = $h( "book_meta_{$n}", "Info line {$n}", 'e.g. Type: Non-fiction (the words before ":" show in bold).' );
	}
	for ( $n = 1; $n <= 2; $n++ ) {
		array_push(
			$ab,
			sh_tab( "Book {$n}" ),
			$t( "book_{$n}_volume", 'Label (VOLUME 1)' ),
			$t( "book_{$n}_title", 'Title' ),
			$i( "book_{$n}_cover", 'Cover (220×265)' ),
			$g( "book_{$n}_desc", 'Description' ),
			$p( "book_{$n}_file", 'Book PDF' ),
			$t( "book_{$n}_btn", 'Button text' ),
			$t( "book_{$n}_note_text", 'Note under the button' ),
			$t( "book_{$n}_note_link_text", 'Note: the words that are the link', 'Must appear in the note.' ),
			$u( "book_{$n}_note_url", 'Note: link address' )
		);
	}

	return array(
		'page'    => array( 'Title block · menu', $page ),
		'about'   => array( 'About', $about ),
		'guide'   => array( 'Teacher\'s Guide · Introductory Lesson', $tg ),
		'units'   => array( 'Units', $units ),
		'trans'   => array( 'Translations', $tr ),
		'appbook' => array( 'Apps · Children\'s Books', $ab ),
	);
}
