<?php
/**
 * Refresh step 2026-11-26-garuda (task garuda79 · D79): the Garuda sculpture detail page (object garuda-sculptures) goes back to the
 * default layout (animation on top, still picture in the pink panel).
 *  - sh_detail_layout = 'default' ONLY while it is 'photo_top' (the value step 2026-11-25-d70 set). Empty / 'default' = nothing to do;
 *    any other value = kept_admin.
 *  - sh_detail_top_image is not touched (the picture stays for an admin who wants photo_top again).
 * A fresh import already gets 'default' (step 2026-11-25-d70 reads seed d70-1125.json objects_patch[].detail_layout = "default").
 * Idempotent: a second run finds 'default' and does nothing.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_garuda_1126(): array {
	return array(
		'2026-11-26-garuda' => 'D79: Garuda sculpture detail sh_detail_layout photo_top → default (only while it is photo_top · empty / default = nothing · any other value = kept_admin) · sh_detail_top_image not touched',
	);
}

// The function below needs WordPress (never called by bundle-files.php).

/**
 * Run the step. Returns false while the object is not on the site → tried again next time.
 *
 * @param string $step Step id.
 */
function sh_import_refresh_garuda_1126( string $step ): bool {
	if ( '2026-11-26-garuda' !== $step ) {
		return true;
	}
	$slug = 'garuda-sculptures';
	$id   = sh_imp_find_post( 'object', 'object:' . $slug );
	if ( ! $id ) {
		sh_imp_count( 'skipped', 'object_not_yet:' . $slug );
		return false;
	}
	$have = (string) get_post_meta( $id, 'sh_detail_layout', true );
	if ( 'photo_top' === $have ) {
		sh_imp_meta( 'post', $id, array( 'sh_detail_layout' => 'default' ) );
		sh_imp_count( 'updated', 'garuda_layout_default' );
	} elseif ( '' !== $have && 'default' !== $have ) {
		sh_imp_keep( "object:$slug sh_detail_layout ('$have' set on the site · 'default' not applied)" );
	}
	return true;
}
