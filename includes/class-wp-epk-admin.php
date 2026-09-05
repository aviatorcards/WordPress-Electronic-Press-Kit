<?php
/**
 * Admin-only enhancements: asset enqueue, edit-screen columns, helpful nudges.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Admin
 */
class WP_EPK_Admin {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'manage_' . WP_EPK_CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . WP_EPK_CPT . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'plugin_action_links_' . WP_EPK_BASENAME, array( __CLASS__, 'plugin_action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'completion_nudge' ) );
	}

	/**
	 * Enqueue admin CSS/JS only on the EPK edit screen.
	 */
	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || WP_EPK_CPT !== $screen->post_type ) {
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		// Media frame (used for photo gallery and single-attachment fields).
		wp_enqueue_media();

		wp_enqueue_style(
			'wp-epk-admin',
			WP_EPK_URL . 'assets/css/admin.css',
			array(),
			WP_EPK_VERSION
		);

		wp_enqueue_script(
			'wp-epk-admin',
			WP_EPK_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-i18n' ),
			WP_EPK_VERSION,
			true
		);

		wp_localize_script(
			'wp-epk-admin',
			'wpEpkAdmin',
			array(
				'mediaTitle'  => __( 'Select EPK Photos', 'wp-epk' ),
				'mediaButton' => __( 'Use Selected', 'wp-epk' ),
				'singleTitle' => __( 'Select File', 'wp-epk' ),
				'remove'      => __( 'Remove', 'wp-epk' ),
			)
		);
	}

	/**
	 * Add a "Sections complete" column on the edit list.
	 */
	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['epk_completeness'] = __( 'EPK Completeness', 'wp-epk' );
				$new['epk_outreach']     = __( 'Outreach', 'wp-epk' );
			}
		}
		return $new;
	}

	/**
	 * Render completeness column — count populated sections out of the standard six.
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'epk_completeness' === $column ) {
			$score = self::completeness_score( $post_id );
			printf(
				'<span class="epk-completeness-badge epk-score-%1$d">%1$d / %2$d</span>',
				(int) $score['done'],
				(int) $score['total']
			);
		} elseif ( 'epk_outreach' === $column ) {
			$log   = get_post_meta( $post_id, '_epk_outreach_log', true );
			$count = is_array( $log ) ? count( $log ) : 0;
			if ( $count > 0 ) {
				// Count statuses for a quick summary.
				$booked = 0;
				foreach ( $log as $entry ) {
					if ( isset( $entry['status'] ) && 'booked' === $entry['status'] ) {
						++$booked;
					}
				}
				if ( $booked > 0 ) {
					printf(
						'<span class="epk-outreach-badge epk-outreach-booked">%d venues, %d booked</span>',
						$count,
						$booked
					);
				} else {
					printf(
						'<span class="epk-outreach-badge">%d venues</span>',
						$count
					);
				}
			} else {
				echo '<span class="epk-outreach-badge epk-outreach-none">&mdash;</span>';
			}
		}
	}

	/**
	 * Score 0–6: bio, photos, audio_or_video, press_or_shows, tech, contact.
	 */
	public static function completeness_score( $post_id ) {
		$has_bio     = (bool) ( get_post_meta( $post_id, '_epk_bio_short', true ) || get_post_meta( $post_id, '_epk_bio_medium', true ) || get_post_meta( $post_id, '_epk_bio_full', true ) );
		$has_photos  = (bool) get_post_meta( $post_id, '_epk_photo_ids', true );
		$has_audio   = (bool) get_post_meta( $post_id, '_epk_audio_links', true );
		$has_video   = (bool) get_post_meta( $post_id, '_epk_video_links', true );
		$has_press   = (bool) get_post_meta( $post_id, '_epk_press_clippings', true );
		$has_shows   = (bool) get_post_meta( $post_id, '_epk_notable_shows', true );
		$has_tech    = (bool) ( get_post_meta( $post_id, '_epk_stage_plot_id', true ) || get_post_meta( $post_id, '_epk_input_list', true ) || get_post_meta( $post_id, '_epk_tech_rider_id', true ) );
		$has_contact = (bool) ( get_post_meta( $post_id, '_epk_contact_email', true ) || get_post_meta( $post_id, '_epk_contact_phone', true ) );

		$done = (int) $has_bio + (int) $has_photos + (int) ( $has_audio || $has_video ) + (int) ( $has_press || $has_shows ) + (int) $has_tech + (int) $has_contact;
		return array( 'done' => $done, 'total' => 6 );
	}

	/**
	 * Add a quick "Add Press Kit" link to plugins screen.
	 */
	public static function plugin_action_links( $links ) {
		$add_url    = admin_url( 'post-new.php?post_type=' . WP_EPK_CPT );
		$action     = '<a href="' . esc_url( $add_url ) . '">' . esc_html__( 'Add New Kit', 'wp-epk' ) . '</a>';
		array_unshift( $links, $action );
		return $links;
	}

	/**
	 * On the edit screen, show a friendly nudge listing missing sections.
	 */
	public static function completion_nudge() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || WP_EPK_CPT !== $screen->post_type ) {
			return;
		}
		global $post;
		if ( ! $post || 'auto-draft' === $post->post_status ) {
			return;
		}
		$score = self::completeness_score( $post->ID );
		if ( $score['done'] >= $score['total'] ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Your press kit covers all six core sections — nice work!', 'wp-epk' ) . '</p></div>';
			return;
		}
		echo '<div class="notice notice-info"><p>';
		printf(
			/* translators: 1: completed sections, 2: total sections */
			esc_html__( 'EPK completeness: %1$d / %2$d core sections. A complete kit helps a promoter say "yes" in under 30 seconds.', 'wp-epk' ),
			(int) $score['done'],
			(int) $score['total']
		);
		echo '</p></div>';
	}
}
