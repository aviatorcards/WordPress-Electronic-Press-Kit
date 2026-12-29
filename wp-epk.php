<?php
/**
 * Plugin Name:       WP Electronic Press Kit
 * Plugin URI:        https://example.com/wp-epk
 * Description:       Manage a complete Electronic Press Kit (bios, photos, audio/video, press, tech rider, contact) for musicians and bands. Display via shortcode [epk id="123"] or on a dedicated single page.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Tristan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-epk
 * Domain Path:       /languages
 *
 * @package WP_EPK
 */

// Block direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'WP_EPK_VERSION', '1.2.0' );
define( 'WP_EPK_FILE', __FILE__ );
define( 'WP_EPK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_EPK_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_EPK_BASENAME', plugin_basename( __FILE__ ) );
define( 'WP_EPK_CPT', 'epk_artist' );

// Load core classes.
require_once WP_EPK_DIR . 'includes/class-wp-epk.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-cpt.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-meta.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-shortcode.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-template.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-admin.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-block.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-rest.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-settings.php';
require_once WP_EPK_DIR . 'includes/class-wp-epk-features.php';

/**
 * Activation hook: register CPT then flush rewrite rules so /epk/ permalinks work immediately.
 */
function wp_epk_activate() {
	WP_EPK_CPT_Registrar::register();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'wp_epk_activate' );

/**
 * Deactivation hook: flush rewrite rules so removed CPT URLs stop 404'ing oddly.
 */
function wp_epk_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'wp_epk_deactivate' );

// Boot the plugin on plugins_loaded so translations & other plugins are available.
add_action( 'plugins_loaded', array( 'WP_EPK', 'instance' ) );
