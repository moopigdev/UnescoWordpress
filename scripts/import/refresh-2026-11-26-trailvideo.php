<?php
/**
 * Refresh step 2026-11-26-trailvideo (task trailvideo · D80): the trail page video (term fields sh_trail_video + sh_trail_video_poster).
 * Source = every media-manifest entry with usage "trail-video" (trail_slug · out = MP4 · poster) — today only Garuda
 * (drive-1126/garuda/ada-guna-museum → media/out/trails-1126/garuda/ada-guna-museum-1080p.mp4 · 90 MB).
 *  - sh_trail_video is set only while it is empty; sh_trail_video_poster only while it is empty AND the video is the importer's
 *    (never a poster of another video next to an admin's video). Anything else = kept_admin. The attachments are created only
 *    when a field will be set. A field already holding the importer's attachment = nothing to do (idempotent).
 *  - A fresh import runs this step after the trails exist, so a new site gets the same result.
 *
 * @package sharedheritage-core
 */

defined( 'ABSPATH' ) || defined( 'SH_IMPORT_CLI' ) || exit;

/**
 * Steps of this file: id => what it does (merged into sh_import_refresh_steps()).
 *
 * @return array<string, string>
 */
function sh_import_refresh_steps_trailvideo_1126(): array {
	return array(
		'2026-11-26-trailvideo' => 'D80: trail page video (Garuda · manifest usage trail-video) → term fields sh_trail_video + sh_trail_video_poster only while empty (an admin\'s video stays: kept_admin)',
	);
}

// The function below needs WordPress (never called by bundle-files.php).

/**
 * Run the step. Returns false while a trail / file is missing → tried again next time.
 *
 * @param string               $step     Step id.
 * @param array<string, mixed> $manifest content/media-manifest.json.
 */
function sh_import_refresh_trailvideo_1126( string $step, array $manifest ): bool {
	if ( '2026-11-26-trailvideo' !== $step ) {
		return true;
	}
	$done = true;
	foreach ( (array) ( isset( $manifest['files'] ) ? $manifest['files'] : array() ) as $e ) {
		if ( ! is_array( $e ) || 'trail-video' !== ( $e['usage'] ?? '' ) || empty( $e['trail_slug'] ) || empty( $e['out'] ) ) {
			continue;
		}
		$slug = (string) $e['trail_slug'];
		$term = get_term_by( 'slug', $slug, 'trail' );
		if ( ! $term instanceof WP_Term ) {
			sh_imp_count( 'skipped', 'trail_not_yet:' . $slug );
			$done = false;
			continue;
		}
		$rel   = sh_import_media_rel( (string) $e['out'] );
		$prel  = empty( $e['poster'] ) ? '' : sh_import_media_rel( (string) $e['poster'] );
		$vkey  = 'media:' . $rel;
		$pkey  = '' !== $prel ? 'media:' . $prel : '';
		$vhave = absint( get_term_meta( $term->term_id, 'sh_trail_video', true ) );
		$phave = absint( get_term_meta( $term->term_id, 'sh_trail_video_poster', true ) );
		$ours  = $vhave && $vhave === sh_imp_find_attachment( $vkey ); // The importer's video is already there.
		if ( $vhave && ! $ours ) {
			sh_imp_keep( "trail:$slug sh_trail_video (video set on the site · D80 video not applied)" );
			continue;
		}
		$need_video  = ! $vhave;
		$need_poster = '' !== $pkey && ! $phave;
		if ( $phave && '' !== $pkey && $phave !== sh_imp_find_attachment( $pkey ) ) {
			sh_imp_keep( "trail:$slug sh_trail_video_poster (picture set on the site · D80 poster not applied)" );
		}
		if ( ! $need_video && ! $need_poster ) {
			continue;
		}
		$att = sh_imp_video( $e, $term->name . ' trail' ); // 'webm' = the MP4 attachment (key media:<rel>) · 'poster'.
		if ( ( $need_video && ! $att['webm'] ) || ( $need_poster && ! $att['poster'] ) ) {
			$done = false; // File missing (warning already recorded): try again on the next import.
			continue;
		}
		$set = array();
		if ( $need_video ) {
			$set['sh_trail_video'] = $att['webm'];
		}
		if ( $need_poster ) {
			$set['sh_trail_video_poster'] = $att['poster'];
		}
		sh_imp_meta( 'term', $term->term_id, $set );
		sh_imp_count( 'updated', 'trail_video:' . $slug );
	}
	return $done;
}
