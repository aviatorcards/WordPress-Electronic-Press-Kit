<?php
/**
 * Main plugin bootstrap class — wires all subsystems together.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK
 *
 * Singleton bootstrap that initializes CPT, meta boxes, shortcode, template loader, admin, and block subsystems.
 */
final class WP_EPK {

	/**
	 * Singleton instance.
	 *
	 * @var WP_EPK|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return WP_EPK
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	/**
	 * Init: load text domain and hand off to subsystem classes.
	 */
	private function init() {
		load_plugin_textdomain( 'wp-epk', false, dirname( WP_EPK_BASENAME ) . '/languages' );

		// Register CPT on init.
		add_action( 'init', array( 'WP_EPK_CPT_Registrar', 'register' ) );

		// Wire up the rest.
		WP_EPK_Meta::init();
		WP_EPK_Shortcode::init();
		WP_EPK_Template::init();
		WP_EPK_Admin::init();
		WP_EPK_Block::init();
		WP_EPK_REST::init();
	}

	/**
	 * Helper: get all defined social platforms.
	 * Centralized so meta box, frontend, and block share one source of truth.
	 *
	 * @return array
	 */
	public static function social_platforms() {
		return array(
			'website'   => __( 'Website', 'wp-epk' ),
			'spotify'   => __( 'Spotify', 'wp-epk' ),
			'apple'     => __( 'Apple Music', 'wp-epk' ),
			'bandcamp'  => __( 'Bandcamp', 'wp-epk' ),
			'soundcloud'=> __( 'SoundCloud', 'wp-epk' ),
			'youtube'   => __( 'YouTube', 'wp-epk' ),
			'instagram' => __( 'Instagram', 'wp-epk' ),
			'tiktok'    => __( 'TikTok', 'wp-epk' ),
			'facebook'  => __( 'Facebook', 'wp-epk' ),
			'twitter'   => __( 'X / Twitter', 'wp-epk' ),
		);
	}

	/**
	 * Get all meta keys this plugin manages. Used by uninstall.php.
	 *
	 * @return array
	 */
	public static function meta_keys() {
		return array(
			// Bios.
			'_epk_bio_short',
			'_epk_bio_medium',
			'_epk_bio_full',
			'_epk_genres',
			'_epk_lineup',
			// Contact.
			'_epk_contact_name',
			'_epk_contact_role',
			'_epk_contact_email',
			'_epk_contact_phone',
			// Media library / press / shows / tracks.
			'_epk_photo_ids',
			'_epk_press_clippings',
			'_epk_notable_shows',
			'_epk_audio_links',
			'_epk_video_links',
			'_epk_social_links',
			'_epk_social_metrics',
			// Tech rider.
			'_epk_stage_plot_id',
			'_epk_tech_rider_id',
			'_epk_input_list',
			'_epk_tech_notes',
			// Outreach CRM.
			'_epk_outreach_log',
		);
	}
}
