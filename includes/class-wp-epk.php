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
		WP_EPK_Settings::init();
		WP_EPK_Features::init();
	}

	/**
	 * Whether the current viewer may see a press kit's public content.
	 *
	 * Published kits are visible unless they are password-protected and the
	 * password has not been supplied. Drafts, pending, private, and other
	 * non-public statuses require read_post. Unknown IDs are not viewable.
	 *
	 * @param int|WP_Post $post Post ID or object.
	 * @return bool
	 */
	public static function current_user_can_view( $post ) {
		$post = get_post( $post );
		if ( ! $post || WP_EPK_CPT !== $post->post_type ) {
			return false;
		}

		if ( post_password_required( $post ) && ! WP_EPK_Features::share_token_allows( $post ) ) {
			return false;
		}

		if ( is_post_publicly_viewable( $post ) ) {
			return true;
		}

		if ( WP_EPK_Features::share_token_allows( $post ) ) {
			return true;
		}

		return current_user_can( 'read_post', $post->ID );
	}

	/**
	 * Hosts whose URLs may be passed to oEmbed discovery.
	 *
	 * Arbitrary URLs are not fetched, which avoids turning saved links into
	 * unexpected outbound requests.
	 *
	 * @param string $url Candidate URL.
	 * @return bool
	 */
	public static function is_allowed_embed_url( $url ) {
		$url = esc_url_raw( $url );
		if ( ! $url ) {
			return false;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}

		$host    = strtolower( $host );
		$allowed = array(
			'youtube.com',
			'youtu.be',
			'vimeo.com',
			'spotify.com',
			'soundcloud.com',
			'bandcamp.com',
			'music.apple.com',
		);

		foreach ( $allowed as $domain ) {
			if ( $host === $domain || substr( $host, -1 * ( strlen( $domain ) + 1 ) ) === '.' . $domain ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an attachment ID refers to an existing attachment the current user can use.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $kind          Optional. 'image' to require an image attachment.
	 * @return bool
	 */
	public static function is_usable_attachment( $attachment_id, $kind = '' ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		if ( 'image' === $kind && ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}

		return true;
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
			'_epk_photo_credits',
			'_epk_press_clippings',
			'_epk_notable_shows',
			'_epk_upcoming_shows',
			'_epk_share_token',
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
