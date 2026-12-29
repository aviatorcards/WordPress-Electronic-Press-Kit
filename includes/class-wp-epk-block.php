<?php
/**
 * Optional Gutenberg block — server-rendered "Press Kit" picker.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Block
 *
 * Registers a server-rendered block that wraps the same render path as the shortcode.
 * Editor UI is supplied via inline JavaScript on block category 'widgets'.
 */
class WP_EPK_Block {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		// Register editor script before the block so the editor can enqueue it.
		wp_register_script(
			'wp-epk-block-editor',
			WP_EPK_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-api-fetch', 'wp-server-side-render' ),
			WP_EPK_VERSION,
			true
		);

		register_block_type(
			'wp-epk/press-kit',
			array(
				'api_version'     => 2,
				'attributes'      => array(
					'id'       => array( 'type' => 'number', 'default' => 0 ),
					'sections' => array( 'type' => 'string', 'default' => 'all' ),
				),
				'render_callback' => array( __CLASS__, 'render' ),
				'editor_script'   => 'wp-epk-block-editor',
			)
		);
	}

	/**
	 * Server-render the block.
	 */
	public static function render( $attrs ) {
		$id       = isset( $attrs['id'] ) ? absint( $attrs['id'] ) : 0;
		$sections = isset( $attrs['sections'] ) ? sanitize_text_field( $attrs['sections'] ) : 'all';
		if ( ! $id ) {
			return '<p><em>' . esc_html__( 'Select a press kit in the block sidebar.', 'wp-epk' ) . '</em></p>';
		}
		if ( ! WP_EPK::current_user_can_view( $id ) && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		$shortcode = sprintf( '[epk id="%d" sections="%s"]', $id, esc_attr( $sections ) );
		return do_shortcode( $shortcode );
	}
}
