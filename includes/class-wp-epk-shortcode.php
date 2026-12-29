<?php
/**
 * [epk] shortcode — render a press kit anywhere on the site.
 *
 * Usage:
 *   [epk]                  → uses current post if it's an epk_artist
 *   [epk id="123"]         → renders specific kit
 *   [epk slug="my-band"]   → renders by post slug
 *   [epk sections="bio,photos,contact"] → only those sections
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Shortcode
 */
class WP_EPK_Shortcode {

	public static function init() {
		add_shortcode( 'epk', array( __CLASS__, 'render' ) );
	}

	/**
	 * Resolve and render a press kit.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'slug'     => '',
				'sections' => 'all',
			),
			$atts,
			'epk'
		);

		$post_id = self::resolve_post_id( $atts );
		if ( ! $post_id || ! WP_EPK::current_user_can_view( $post_id ) ) {
			return '';
		}

		$sections = 'all' === $atts['sections']
			? array( 'bio', 'photos', 'audio', 'video', 'press', 'shows', 'metrics', 'tech', 'contact', 'social' )
			: array_filter( array_map( 'trim', explode( ',', $atts['sections'] ) ) );

		ob_start();
		WP_EPK_Template::render_epk( $post_id, $sections );
		return ob_get_clean();
	}

	/**
	 * Figure out which post to render based on shortcode atts and current loop.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return int Post ID or 0.
	 */
	private static function resolve_post_id( $atts ) {
		if ( ! empty( $atts['id'] ) ) {
			$id = absint( $atts['id'] );
			return ( get_post_type( $id ) === WP_EPK_CPT ) ? $id : 0;
		}
		if ( ! empty( $atts['slug'] ) ) {
			$status = current_user_can( 'edit_posts' )
				? array( 'publish', 'private', 'draft', 'pending', 'future' )
				: 'publish';
			$posts  = get_posts(
				array(
					'name'             => sanitize_title( $atts['slug'] ),
					'post_type'        => WP_EPK_CPT,
					'post_status'      => $status,
					'posts_per_page'   => 1,
					'suppress_filters' => true,
				)
			);
			return ! empty( $posts ) ? (int) $posts[0]->ID : 0;
		}
		// Fall back to current post in the loop.
		$current = get_post();
		if ( $current && WP_EPK_CPT === $current->post_type ) {
			return $current->ID;
		}
		return 0;
	}
}
