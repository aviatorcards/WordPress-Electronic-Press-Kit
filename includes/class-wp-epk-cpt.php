<?php
/**
 * Custom Post Type registration for EPK Artists.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_CPT_Registrar
 *
 * Registers the epk_artist post type. Static so the activation hook can call it
 * before plugin classes are instantiated, ensuring rewrite rules flush correctly.
 */
class WP_EPK_CPT_Registrar {

	/**
	 * Register the post type.
	 */
	public static function register() {
		$labels = array(
			'name'                  => _x( 'Press Kits', 'post type general name', 'wp-epk' ),
			'singular_name'         => _x( 'Press Kit', 'post type singular name', 'wp-epk' ),
			'menu_name'             => _x( 'Press Kits', 'admin menu', 'wp-epk' ),
			'name_admin_bar'        => _x( 'Press Kit', 'add new on admin bar', 'wp-epk' ),
			'add_new'               => _x( 'Add New', 'press kit', 'wp-epk' ),
			'add_new_item'          => __( 'Add New Press Kit', 'wp-epk' ),
			'new_item'              => __( 'New Press Kit', 'wp-epk' ),
			'edit_item'             => __( 'Edit Press Kit', 'wp-epk' ),
			'view_item'             => __( 'View Press Kit', 'wp-epk' ),
			'all_items'             => __( 'All Press Kits', 'wp-epk' ),
			'search_items'          => __( 'Search Press Kits', 'wp-epk' ),
			'not_found'             => __( 'No press kits found.', 'wp-epk' ),
			'not_found_in_trash'    => __( 'No press kits found in Trash.', 'wp-epk' ),
			'featured_image'        => __( 'Hero / Cover Image', 'wp-epk' ),
			'set_featured_image'    => __( 'Set hero image', 'wp-epk' ),
			'remove_featured_image' => __( 'Remove hero image', 'wp-epk' ),
			'use_featured_image'    => __( 'Use as hero image', 'wp-epk' ),
		);

		$args = array(
			'labels'             => $labels,
			'description'        => __( 'Electronic Press Kit for an artist or band.', 'wp-epk' ),
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_rest'       => true, // enables the block editor & REST API.
			'menu_icon'          => 'dashicons-format-audio',
			'menu_position'      => 20,
			'query_var'          => true,
			'rewrite'            => array(
				'slug'       => apply_filters( 'wp_epk_rewrite_slug', 'epk' ),
				'with_front' => false,
			),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'has_archive'        => true,
			'hierarchical'       => false,
			'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions', 'excerpt' ),
		);

		register_post_type( WP_EPK_CPT, $args );
	}
}
