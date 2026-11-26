<?php
/**
 * Fields of the six pages added by D68 (task pages1124): Museums and Partnership · Index · 5.1 Museum Passport ·
 * 5.2 Card-and-Art Game · 5.3 How BIG? How small? · 5.5 Shared Histories. Plain `page` posts (route = slug);
 * every text / image / file the pages show is an editable field (D10 · D68-8). DESIGN-SPEC §11.10.
 *
 * Same machinery as fields.php (sh_f / sh_core_meta_args / sh_core_acf_field / sh_core_acf_location) but a separate
 * list, so fields.php and CONTENT-MODEL §check-contract stay as they are (docs: DEFERRED "pages1124 CONTENT-MODEL").
 * Numbered slots (like the zone grid) instead of repeaters: ACF free has no repeater.
 * Page body text (Passport · Card-and-Art Game) = the page's normal editor content (post_content).
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || exit;

/** Slots (room to add): logos · cards per group · carousel pieces · postcards. */
const SH_P1124_LOGOS  = 16;
const SH_P1124_CARDS  = 20;
const SH_P1124_PIECES = 6;
const SH_P1124_POSTS  = 8;

/**
 * The six pages: key => [slug, title, template file].
 *
 * @return array<string, array{slug:string, title:string, template:string}>
 */
function sh_p1124_pages(): array {
	return array(
		'museums'  => array(
			'slug'     => 'museums-and-partnership',
			'title'    => 'Museums and Partnership',
			'template' => 'page-museums-and-partnership',
		),
		'index'    => array(
			'slug'     => 'index',
			'title'    => 'Index',
			'template' => 'page-index',
		),
		'passport' => array(
			'slug'     => 'museum-passport',
			'title'    => 'Museum Passport',
			'template' => 'page-museum-passport',
		),
		'cardgame' => array(
			'slug'     => 'card-and-art-game',
			'title'    => 'Card-and-Art Game',
			'template' => 'page-card-and-art-game',
		),
		'howbig'   => array(
			'slug'     => 'how-big-how-small',
			'title'    => 'How BIG? How small?',
			'template' => 'page-how-big-how-small',
		),
		'histories' => array(
			'slug'     => 'shared-histories',
			'title'    => 'Learning Cards', // D74(10): was "Shared Histories" (refresh step 2026-11-25-d74 renames an existing page).
			'template' => 'page-shared-histories',
		),
	);
}

/**
 * Field groups of the six pages (id => [title, target, fields]).
 *
 * @return array<string, array<string, mixed>>
 */
function sh_p1124_field_groups(): array {
	static $groups = null;
	if ( null !== $groups ) {
		return $groups;
	}
	$pages = sh_p1124_pages();
	$img   = static fn( string $n, string $l, string $h = '' ): array => sh_f( $n, 'image', $l, array( 'instructions' => $h ) );
	$text  = static fn( string $n, string $l, string $h = '' ): array => sh_f( $n, 'text', $l, array( 'instructions' => $h ) );
	$file  = static fn( string $n, string $l, string $mime, string $h = '' ): array => sh_f(
		$n,
		'file',
		$l,
		array(
			'instructions' => $h,
			'mime_types'   => $mime,
		)
	);

	// Museums and Partnership.
	$mp = array(
		sh_tab( 'Logos' ),
		sh_f(
			'sh_mp_logo_hint',
			'message',
			'How the logos are placed',
			array( 'message' => 'The UNESCO + Temasek row at the top comes from Settings (footer logos). Below it: logo slots in rows — "Row" = which line (1, 2, 3 …) the logo stands on, left to right in slot order. A slot with no image and "Grey box" on shows the grey placeholder; put the real logo in the slot to replace it.' )
		),
	);
	for ( $n = 1; $n <= SH_P1124_LOGOS; $n++ ) {
		$mp[] = $img( "sh_mp_logo_{$n}_image", "Logo {$n}: image", 'Alt text = the image\'s alt text in the media library (the organisation name).' );
		$mp[] = sh_f( "sh_mp_logo_{$n}_row", 'number', "Logo {$n}: row", array( 'instructions' => '1, 2, 3 … (empty = 1)' ) );
		$mp[] = sh_f(
			"sh_mp_logo_{$n}_placeholder",
			'true_false',
			"Logo {$n}: grey box while there is no image",
			array( 'ui' => 1 )
		);
	}
	$mp[] = sh_tab( 'Credits' );
	$mp[] = sh_f(
		'sh_mp_credits',
		'textarea',
		'Credits text',
		array(
			'instructions' => 'Centred list. A blank line starts a new group; wrap a group heading in <strong>…</strong> (bold). A single line break stays a line break.',
			'rows'         => 30,
			'format'       => 'inline_html',
		)
	);

	// Index.
	$ix = array(
		$text( 'sh_index_heading', 'Heading', 'e.g. Bibliography' ),
		sh_f(
			'sh_index_body',
			'textarea',
			'References',
			array(
				'instructions' => 'One reference per line (a blank line between is fine). Every web address (https://…) becomes a link that opens in a new tab automatically.',
				'rows'         => 30,
				'format'       => 'plain_text',
			)
		),
	);

	// 5.1 Museum Passport.
	$pp = array(
		$img( 'sh_pp_hero', 'Banner (1120×585)' ),
		$file( 'sh_pp_cover_gif', 'Cover (animated GIF)', 'image/gif', 'The moving cover next to the text (shown 384 px high).' ),
		$img( 'sh_pp_cover_still', 'Cover: still picture', 'Shown instead of the GIF when the visitor asked for reduced motion (and as first picture).' ),
	);
	for ( $n = 1; $n <= 10; $n++ ) {
		$pp[] = $img( 'sh_pp_color_' . $n, "Passport colour {$n}" );
	}

	// 5.2 Card-and-Art Game.
	$cg = array(
		$text( 'sh_cg_h1', 'Heading on the page (H1)', 'D78: shown above the text instead of the page title. Empty = the page title.' ),
		$img( 'sh_cg_hero', 'Banner (1120×499)' ),
		$img( 'sh_cg_card_back', 'Card back (172×250)' ),
		$img( 'sh_cg_template_a5', 'Template "Draw your artefact" (A5 · 1748×2481 PNG)', 'Shown under the button and used to build the A4 download. Keep the three boxes where they are (see DESIGN-SPEC §11.9).' ),
		$text( 'sh_cg_download_label', 'Download button label' ),
		$text( 'sh_cg_download_name', 'Download file name (no extension)', 'e.g. shared-heritage-draw-your-artefact-a4' ),
		$text( 'sh_cg_hashtag', 'Hashtag line' ),
	);
	foreach ( array(
		'spirit' => 'The Spirit of',
		'body'   => 'The Body of',
		'power'  => 'The Power of',
	) as $g => $label ) {
		$cg[] = sh_tab( $label . ' (row)' );
		for ( $n = 1; $n <= SH_P1124_CARDS; $n++ ) {
			$cg[] = $img( "sh_cg_{$g}_{$n}_image", "{$label}: card {$n}", 'Card face 913×1310. Empty slot = not in the draw. The card name = the image\'s alt text.' );
		}
	}

	// 5.3 How BIG? How small?
	$hb = array(
		$img( 'sh_hb_hero', 'Banner (1120×705)' ),
		$text( 'sh_hb_create_text', 'Line above the download link', 'Use {name} for the piece name, e.g. Create your own {name} at life-size' ),
		$text( 'sh_hb_link_label', 'Download link label' ),
	);
	for ( $n = 1; $n <= SH_P1124_PIECES; $n++ ) {
		$hb[] = sh_tab( "Piece {$n}" );
		$hb[] = sh_f( "sh_hb_{$n}_hidden", 'true_false', "Piece {$n}: hide from the carousel", array( 'ui' => 1, 'instructions' => 'On = the piece is not shown on the page (nothing is deleted). Turn it off to show the piece again.' ) );
		$hb[] = $text( "sh_hb_{$n}_title", "Piece {$n}: name", 'Name of the 3D file as shown in the "Create your own …" line.' );
		$hb[] = $img( "sh_hb_{$n}_thumb", "Piece {$n}: carousel picture", '213×146 line drawing (shown 213 wide · 5 pieces side by side · more than 5 = the arrows scroll).' );
		$hb[] = $img( "sh_hb_{$n}_thumb_active", "Piece {$n}: carousel picture (selected / hover)", '213×146 photo.' );
		$hb[] = $img( "sh_hb_{$n}_left", "Piece {$n}: picture left (the real object)", 'With no left and no right picture the lower part of this piece stays empty.' );
		$hb[] = $img( "sh_hb_{$n}_right", "Piece {$n}: picture right (3D print)" );
		$hb[] = $img( "sh_hb_{$n}_band", "Piece {$n}: wide picture under both (optional, 1120 wide)" );
		$hb[] = $file( "sh_hb_{$n}_stl", "Piece {$n}: 3D file (STL)", 'model/stl,application/sla,application/octet-stream', 'Empty = no download link for this piece.' );
	}

	// 5.5 Shared Histories.
	$sh = array( $text( 'sh_sh_link_label', 'Download link label' ) );
	for ( $n = 1; $n <= SH_P1124_POSTS; $n++ ) {
		$sh[] = sh_tab( "Card {$n}" );
		$sh[] = $img( "sh_sh_{$n}_image", "Card {$n}: cover picture (250×354)", 'Empty slot = no card.' );
		$sh[] = $text( "sh_sh_{$n}_title", "Card {$n}: title", 'Used for the picture\'s alt text and the link\'s accessible name.' );
		$sh[] = $file( "sh_sh_{$n}_pdf", "Card {$n}: PDF to download", 'application/pdf' );
	}

	$groups = array(
		'p1124_museums'   => array(
			'title'  => 'Museums and Partnership',
			'target' => array( 'page' => $pages['museums']['slug'] ),
			'fields' => $mp,
		),
		'p1124_index'     => array(
			'title'  => 'Index',
			'target' => array( 'page' => $pages['index']['slug'] ),
			'fields' => $ix,
		),
		'p1124_passport'  => array(
			'title'  => '5.1 Museum Passport',
			'target' => array( 'page' => $pages['passport']['slug'] ),
			'fields' => $pp,
		),
		'p1124_cardgame'  => array(
			'title'  => '5.2 Card-and-Art Game',
			'target' => array( 'page' => $pages['cardgame']['slug'] ),
			'fields' => $cg,
		),
		'p1124_howbig'    => array(
			'title'  => '5.3 How BIG? How small?',
			'target' => array( 'page' => $pages['howbig']['slug'] ),
			'fields' => $hb,
		),
		'p1124_histories' => array(
			'title'  => '5.4 Learning Cards',
			'target' => array( 'page' => $pages['histories']['slug'] ),
			'fields' => $sh,
		),
	);
	return $groups;
}

/**
 * Data fields (no tabs / messages) of a pages1124 group.
 *
 * @param string $group Group id.
 * @return array<int, array<string, mixed>>
 */
function sh_p1124_group_fields( string $group ): array {
	$groups = sh_p1124_field_groups();
	if ( ! isset( $groups[ $group ] ) ) {
		return array();
	}
	return array_values( array_filter( $groups[ $group ]['fields'], static fn( array $f ): bool => ! in_array( $f['type'], array( 'tab', 'message' ), true ) ) );
}

/**
 * Multi-line plain text that may hold web addresses: tags removed, line breaks kept, and — unlike
 * sanitize_textarea_field() — percent codes (%20 in a URL) kept.
 *
 * @param mixed $value Raw value.
 */
function sh_p1124_sanitize_plain_text( $value ): string {
	$text = is_scalar( $value ) ? (string) $value : '';
	$text = wp_check_invalid_utf8( $text );
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	return trim( wp_strip_all_tags( $text ) );
}

/**
 * Register the fields as page meta (sanitize + REST; works without ACF).
 */
function sh_p1124_register_meta(): void {
	foreach ( array_keys( sh_p1124_field_groups() ) as $id ) {
		foreach ( sh_p1124_group_fields( $id ) as $field ) {
			$args = sh_core_meta_args( $field, 'edit_post' );
			if ( isset( $field['format'] ) && 'plain_text' === $field['format'] ) {
				$args['sanitize_callback'] = 'sh_p1124_sanitize_plain_text';
			}
			register_post_meta( 'page', $field['name'], $args );
		}
	}
}
add_action( 'init', 'sh_p1124_register_meta', 20 );

/**
 * ACF local field groups (edit UI) for the six pages.
 */
function sh_p1124_register_acf_groups(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$order = 100;
	foreach ( sh_p1124_field_groups() as $id => $group ) {
		$location = sh_core_acf_location( $group['target'] );
		if ( null === $location ) {
			continue; // Page not created yet.
		}
		$fields = array();
		foreach ( $group['fields'] as $i => $field ) {
			$fields[] = sh_core_acf_field( $id, $field, (int) $i );
		}
		acf_add_local_field_group(
			array(
				'key'                   => 'group_sh_' . $id,
				'title'                 => $group['title'],
				'fields'                => $fields,
				'location'              => $location,
				'menu_order'            => $order++,
				'position'              => 'normal',
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
				'active'                => true,
				'show_in_rest'          => 0,
			)
		);
	}
}
add_action( 'acf/init', 'sh_p1124_register_acf_groups' );

/**
 * Allow .stl in the media library (D68-6: the 3D files are an editable field). Only users who may already upload
 * files reach the upload; the importer (no user) uses the same list. Other types are untouched.
 *
 * @param array<string, string> $mimes Allowed mime types.
 * @return array<string, string>
 */
function sh_p1124_upload_mimes( $mimes ) {
	if ( is_array( $mimes ) ) {
		$mimes['stl'] = 'model/stl';
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'sh_p1124_upload_mimes' );

/**
 * True when the file really is an STL: binary (80-byte header + uint32 triangle count N, size exactly 84 + 50·N)
 * or ASCII ("solid …" with facets, ending "endsolid"). Reads at most the first 2 KB and the last 256 bytes.
 *
 * @param string $file Path of the uploaded file.
 */
function sh_p1124_is_stl( string $file ): bool {
	$size = is_readable( $file ) ? (int) filesize( $file ) : 0;
	if ( $size < 15 ) {
		return false;
	}
	$fh = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) {
		return false;
	}
	$head = (string) fread( $fh, 2048 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
	$tail = '';
	if ( $size > 256 ) {
		fseek( $fh, -256, SEEK_END );
		$tail = (string) fread( $fh, 256 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	if ( $size >= 84 && strlen( $head ) >= 84 ) {
		$n = unpack( 'V', substr( $head, 80, 4 ) );
		if ( is_array( $n ) && $n[1] > 0 && 84 + 50 * (int) $n[1] === $size ) {
			return true;
		}
	}
	$tail = '' === $tail ? $head : $tail;
	return 1 === preg_match( '/\A\s*solid\b/i', $head ) && 1 === preg_match( '/\bfacet\s+normal\b/i', $head ) && false !== stripos( $tail, 'endsolid' ) && false === strpos( $head, "\0" ) && false === strpos( $head, '<' );
}

/**
 * Upload check of .stl (WordPress cannot recognise it: binary STL reads as application/octet-stream, ASCII as text/plain,
 * both refused for the declared type model/stl). A user who may upload (upload_mimes allows stl for them) can add a file
 * named .stl only when its content is an STL; HTML / PHP / anything else named .stl stays refused. No new capability.
 *
 * @param array<string, mixed>|mixed $data      ext / type / proper_filename (false when refused).
 * @param string                     $file      Temporary file.
 * @param string                     $filename  Original name.
 * @param array<string, string>|null $mimes     Allowed types for this user.
 * @param string|false               $real_mime Content type read by WordPress.
 * @return array<string, mixed>|mixed
 */
function sh_p1124_check_stl( $data, $file, $filename, $mimes, $real_mime = false ) {
	if ( ! is_array( $data ) || 'stl' !== strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
		return $data;
	}
	$allowed = is_array( $mimes ) ? $mimes : get_allowed_mime_types();
	if ( ! isset( $allowed['stl'] ) ) {
		return $data; // This user may not add .stl at all.
	}
	$real = is_string( $real_mime ) ? strtolower( $real_mime ) : '';
	$bad  = '' !== $real && 1 === preg_match( '#^(text/(html|x-php|javascript|css)|application/(x-httpd-php|x-php|javascript|xml|xhtml\+xml|x-sh|x-msdownload)|image/svg)#', $real );
	if ( $bad || ! sh_p1124_is_stl( (string) $file ) ) {
		return array(
			'ext'             => false,
			'type'            => false,
			'proper_filename' => false,
		);
	}
	return array(
		'ext'             => 'stl',
		'type'            => 'model/stl',
		'proper_filename' => false,
	);
}
add_filter( 'wp_check_filetype_and_ext', 'sh_p1124_check_stl', 10, 5 );

/**
 * Read API: an attachment's file URL ('' when none / not a file of this site).
 *
 * @param int $post_id Page id.
 * @param string $key  Meta key of a file/image field.
 */
function sh_p1124_file_url( int $post_id, string $key ): string {
	$id = absint( get_post_meta( $post_id, $key, true ) );
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return '';
	}
	$url = wp_get_attachment_url( $id );
	return is_string( $url ) ? $url : '';
}
