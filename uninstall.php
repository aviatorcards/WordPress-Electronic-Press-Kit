<?php
/**
 * Uninstall handler — runs only on plugin deletion (not deactivation).
 *
 * Removes all EPK posts and their meta. Media library attachments referenced by
 * a press kit are NOT deleted, since they may also be used elsewhere on the site.
 *
 * @package WP_EPK
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$cpt = 'epk_artist';

// Find all EPK post IDs.
$post_ids = $wpdb->get_col(
	$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $cpt )
);

if ( ! empty( $post_ids ) ) {
	foreach ( $post_ids as $post_id ) {
		// wp_delete_post handles meta + revisions in one go.
		wp_delete_post( (int) $post_id, true );
	}
}

// Belt-and-suspenders: drop any orphan meta keys this plugin owned.
$meta_keys = array(
	'_epk_bio_short',
	'_epk_bio_medium',
	'_epk_bio_full',
	'_epk_genres',
	'_epk_lineup',
	'_epk_contact_name',
	'_epk_contact_role',
	'_epk_contact_email',
	'_epk_contact_phone',
	'_epk_photo_ids',
	'_epk_photo_credits',
	'_epk_press_clippings',
	'_epk_notable_shows',
	'_epk_upcoming_shows',
	'_epk_share_token',
	'_epk_audio_links',
	'_epk_video_links',
	'_epk_social_links',
	'_epk_social_metrics',
	'_epk_stage_plot_id',
	'_epk_tech_rider_id',
	'_epk_input_list',
	'_epk_tech_notes',
	'_epk_outreach_log',
);
foreach ( $meta_keys as $key ) {
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $key ) );
}

delete_option( 'wp_epk_enable_schema' );
delete_option( 'wp_epk_enable_share_links' );
