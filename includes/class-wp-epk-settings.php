<?php
/**
 * Optional public features. Anything that exposes extra public data is off by default.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Settings
 */
class WP_EPK_Settings {

	const OPTION_SCHEMA = 'wp_epk_enable_schema';
	const OPTION_SHARE  = 'wp_epk_enable_share_links';

	/**
	 * Hook settings UI.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register options. Defaults are off.
	 */
	public static function register() {
		register_setting(
			'wp_epk_settings',
			self::OPTION_SCHEMA,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);
		register_setting(
			'wp_epk_settings',
			self::OPTION_SHARE,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);
	}

	/**
	 * Sanitize a checkbox option.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function sanitize_checkbox( $value ) {
		return ! empty( $value );
	}

	/**
	 * Add a submenu under Press Kits.
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=' . WP_EPK_CPT,
			__( 'Press Kit Settings', 'wp-epk' ),
			__( 'Settings', 'wp-epk' ),
			'manage_options',
			'wp-epk-settings',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Render the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Press Kit Settings', 'wp-epk' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'wp_epk_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Structured data and sharing tags', 'wp-epk' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_SCHEMA ); ?>" value="1" <?php checked( self::schema_enabled() ); ?>>
								<?php esc_html_e( 'Add schema.org MusicGroup data and social sharing tags on public kit pages.', 'wp-epk' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Off by default. This only outputs data already shown on the public kit.', 'wp-epk' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Private share links', 'wp-epk' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_SHARE ); ?>" value="1" <?php checked( self::share_enabled() ); ?>>
								<?php esc_html_e( 'Allow unpublished kits to be opened with a private share link.', 'wp-epk' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Off by default. Anyone with the link can view that kit until you rotate the token or turn this setting off.', 'wp-epk' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Whether schema and sharing tags are enabled.
	 *
	 * @return bool
	 */
	public static function schema_enabled() {
		return (bool) get_option( self::OPTION_SCHEMA, false );
	}

	/**
	 * Whether private share links are enabled.
	 *
	 * @return bool
	 */
	public static function share_enabled() {
		return (bool) get_option( self::OPTION_SHARE, false );
	}
}
