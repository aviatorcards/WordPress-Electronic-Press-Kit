<?php
/**
 * Meta box registration, rendering, and saving for the EPK CPT.
 *
 * Each section of an EPK (bios, photos, audio/video, press, shows, tech rider, contact)
 * gets its own meta box so authors can collapse/reorder them.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Meta
 */
class WP_EPK_Meta {

	const NONCE_ACTION = 'wp_epk_save_meta';
	const NONCE_FIELD  = 'wp_epk_meta_nonce';

	/**
	 * Hook everything in.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . WP_EPK_CPT, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . WP_EPK_CPT, array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Register all meta boxes.
	 */
	public static function add_meta_boxes() {
		add_meta_box( 'epk_bios', __( '1. Professional Bios', 'wp-epk' ), array( __CLASS__, 'render_bios' ), WP_EPK_CPT, 'normal', 'high' );
		add_meta_box( 'epk_photos', __( '2. Photography', 'wp-epk' ), array( __CLASS__, 'render_photos' ), WP_EPK_CPT, 'normal', 'high' );
		add_meta_box( 'epk_audio_video', __( '3. Audio & Video', 'wp-epk' ), array( __CLASS__, 'render_audio_video' ), WP_EPK_CPT, 'normal', 'default' );
		add_meta_box( 'epk_social_proof', __( '4. Social Proof — Press, Shows & Metrics', 'wp-epk' ), array( __CLASS__, 'render_social_proof' ), WP_EPK_CPT, 'normal', 'default' );
		add_meta_box( 'epk_tech_rider', __( '5. Technical Rider & Stage Plot', 'wp-epk' ), array( __CLASS__, 'render_tech_rider' ), WP_EPK_CPT, 'normal', 'default' );
		add_meta_box( 'epk_contact', __( '6. Contact Information', 'wp-epk' ), array( __CLASS__, 'render_contact' ), WP_EPK_CPT, 'side', 'high' );
		add_meta_box( 'epk_social', __( 'Social Media Links', 'wp-epk' ), array( __CLASS__, 'render_social_links' ), WP_EPK_CPT, 'side', 'default' );
		add_meta_box( 'epk_outreach', __( '7. Outreach / Gigs Contacted', 'wp-epk' ), array( __CLASS__, 'render_outreach' ), WP_EPK_CPT, 'normal', 'low' );
		add_meta_box( 'epk_share', __( 'Private Share Link', 'wp-epk' ), array( __CLASS__, 'render_share' ), WP_EPK_CPT, 'side', 'default' );
	}

	/* ----------------------------------------------------------------------
	 * RENDERERS
	 * ------------------------------------------------------------------- */

	/**
	 * Section 1 — Bios. Three lengths, each in its own textarea with a live counter.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_bios( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		$short  = get_post_meta( $post->ID, '_epk_bio_short', true );
		$medium = get_post_meta( $post->ID, '_epk_bio_medium', true );
		$full   = get_post_meta( $post->ID, '_epk_bio_full', true );
		$genres = get_post_meta( $post->ID, '_epk_genres', true );
		$lineup = get_post_meta( $post->ID, '_epk_lineup', true );
		$lineup = is_array( $lineup ) ? $lineup : array();
		?>
		<p class="description"><?php esc_html_e( 'Provide three bio lengths so promoters can grab the right one for any context.', 'wp-epk' ); ?></p>

		<p>
			<label for="epk_bio_short"><strong><?php esc_html_e( 'Elevator Pitch (1–2 sentences)', 'wp-epk' ); ?></strong></label><br>
			<textarea id="epk_bio_short" name="epk_bio_short" rows="2" class="large-text epk-counter" data-target="bio-short-count"><?php echo esc_textarea( $short ); ?></textarea>
			<span class="description"><span id="bio-short-count">0</span> <?php esc_html_e( 'characters — aim for under 280 for social media.', 'wp-epk' ); ?></span>
		</p>

		<p>
			<label for="epk_bio_medium"><strong><?php esc_html_e( 'Medium Bio (1 paragraph)', 'wp-epk' ); ?></strong></label><br>
			<textarea id="epk_bio_medium" name="epk_bio_medium" rows="5" class="large-text epk-counter" data-target="bio-medium-count"><?php echo esc_textarea( $medium ); ?></textarea>
			<span class="description"><span id="bio-medium-count">0</span> <?php esc_html_e( 'characters — venue websites and event calendars.', 'wp-epk' ); ?></span>
		</p>

		<p>
			<label for="epk_bio_full"><strong><?php esc_html_e( 'Full Bio', 'wp-epk' ); ?></strong></label><br>
			<?php
			wp_editor(
				$full,
				'epk_bio_full',
				array(
					'textarea_name' => 'epk_bio_full',
					'media_buttons' => false,
					'textarea_rows' => 12,
					'teeny'         => true,
				)
			);
			?>
		</p>

		<h3><?php esc_html_e( 'Genres', 'wp-epk' ); ?></h3>
		<p>
			<label for="epk_genres"><strong><?php esc_html_e( 'Genres (comma-separated)', 'wp-epk' ); ?></strong></label><br>
			<input type="text" id="epk_genres" name="epk_genres" value="<?php echo esc_attr( $genres ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'e.g. 80s, 90s, 2000s Party Rock/Pop', 'wp-epk' ); ?>">
			<span class="description"><?php esc_html_e( 'Used by the REST API for venue-matching and outreach tools.', 'wp-epk' ); ?></span>
		</p>

		<h3><?php esc_html_e( 'Lineup', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'List each member and their instrument(s).', 'wp-epk' ); ?></p>
		<?php
		self::render_repeater(
			'epk_lineup',
			array(
				array( 'key' => 'name',       'label' => __( 'Name', 'wp-epk' ),         'type' => 'text' ),
				array( 'key' => 'instrument', 'label' => __( 'Instrument(s)', 'wp-epk' ), 'type' => 'text' ),
			),
			$lineup,
			__( 'Add Member', 'wp-epk' )
		);
	}

	/**
	 * Section 2 — Photography. Multi-select from media library.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_photos( $post ) {
		$ids = get_post_meta( $post->ID, '_epk_photo_ids', true );
		$ids = is_array( $ids ) ? $ids : array();
		?>
		<p class="description">
			<?php esc_html_e( 'Add live shots, studio portraits (landscape and portrait orientations), and shots with negative space for designers. Featured Image is your primary hero.', 'wp-epk' ); ?>
		</p>
		<input type="hidden" id="epk_photo_ids" name="epk_photo_ids" value="<?php echo esc_attr( implode( ',', array_map( 'absint', $ids ) ) ); ?>">
		<button type="button" class="button button-primary" id="epk_photo_add"><?php esc_html_e( 'Add / Edit Photos', 'wp-epk' ); ?></button>
		<button type="button" class="button" id="epk_photo_clear"><?php esc_html_e( 'Clear All', 'wp-epk' ); ?></button>

		<div id="epk_photo_preview" class="epk-photo-grid">
			<?php
			foreach ( $ids as $id ) {
				$thumb = wp_get_attachment_image( $id, 'thumbnail', false, array( 'class' => 'epk-photo-thumb' ) );
				if ( $thumb ) {
					echo '<div class="epk-photo-item" data-id="' . esc_attr( $id ) . '">' . $thumb . '<button type="button" class="epk-photo-remove" aria-label="' . esc_attr__( 'Remove', 'wp-epk' ) . '">&times;</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — wp_get_attachment_image returns escaped HTML.
				}
			}
			?>
		</div>
		<?php
		$credits = get_post_meta( $post->ID, '_epk_photo_credits', true );
		$credits = is_array( $credits ) ? $credits : array();
		?>
		<div id="epk_photo_credits" class="epk-photo-credits">
			<p class="description"><?php esc_html_e( 'Optional photo credits for the press photo pack. These appear with the gallery and in CREDITS.txt.', 'wp-epk' ); ?></p>
			<?php foreach ( $ids as $id ) : ?>
				<?php
				$id     = absint( $id );
				$credit = isset( $credits[ $id ] ) ? $credits[ $id ] : ( isset( $credits[ (string) $id ] ) ? $credits[ (string) $id ] : '' );
				?>
				<p class="epk-photo-credit-row" data-id="<?php echo esc_attr( $id ); ?>">
					<label for="epk_photo_credit_<?php echo esc_attr( $id ); ?>">
						<?php
						/* translators: %d: attachment ID */
						echo esc_html( sprintf( __( 'Credit for photo #%d', 'wp-epk' ), $id ) );
						?>
					</label>
					<input type="text" class="widefat epk-photo-credit" id="epk_photo_credit_<?php echo esc_attr( $id ); ?>" data-id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $credit ); ?>">
				</p>
			<?php endforeach; ?>
		</div>
		<input type="hidden" id="epk_photo_credits_data" name="epk_photo_credits" value="<?php echo esc_attr( wp_json_encode( $credits ) ); ?>">
		<?php
	}

	/**
	 * Section 3 — Audio & Video link repeaters.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_audio_video( $post ) {
		$audio = get_post_meta( $post->ID, '_epk_audio_links', true );
		$video = get_post_meta( $post->ID, '_epk_video_links', true );
		$audio = is_array( $audio ) ? $audio : array();
		$video = is_array( $video ) ? $video : array();
		?>
		<h3><?php esc_html_e( 'Music Links', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Add 2–3 of your strongest tracks — Spotify, SoundCloud, or Bandcamp.', 'wp-epk' ); ?></p>
		<?php
		self::render_repeater(
			'epk_audio_links',
			array(
				array( 'key' => 'label', 'label' => __( 'Track / Label', 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'url',   'label' => __( 'URL',           'wp-epk' ), 'type' => 'url'  ),
			),
			$audio,
			__( 'Add Track', 'wp-epk' )
		);
		?>

		<h3><?php esc_html_e( 'Video Links', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'A live reel is more valuable for booking than a polished music video.', 'wp-epk' ); ?></p>
		<?php
		self::render_repeater(
			'epk_video_links',
			array(
				array( 'key' => 'label', 'label' => __( 'Title', 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'url',   'label' => __( 'URL',   'wp-epk' ), 'type' => 'url'  ),
			),
			$video,
			__( 'Add Video', 'wp-epk' )
		);
	}

	/**
	 * Section 4 — Social Proof: press clippings, notable shows, social metrics.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_social_proof( $post ) {
		$press   = get_post_meta( $post->ID, '_epk_press_clippings', true );
		$shows   = get_post_meta( $post->ID, '_epk_notable_shows', true );
		$metrics = get_post_meta( $post->ID, '_epk_social_metrics', true );
		$press   = is_array( $press )   ? $press   : array();
		$shows   = is_array( $shows )   ? $shows   : array();
		$metrics = is_array( $metrics ) ? $metrics : array();
		?>
		<h3><?php esc_html_e( 'Press Clippings', 'wp-epk' ); ?></h3>
		<?php
		self::render_repeater(
			'epk_press_clippings',
			array(
				array( 'key' => 'source',   'label' => __( 'Publication', 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'headline', 'label' => __( 'Headline',    'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'url',      'label' => __( 'URL',         'wp-epk' ), 'type' => 'url'  ),
				array( 'key' => 'quote',    'label' => __( 'Pull Quote',  'wp-epk' ), 'type' => 'textarea' ),
				array( 'key' => 'date',     'label' => __( 'Date',        'wp-epk' ), 'type' => 'date' ),
			),
			$press,
			__( 'Add Press Clipping', 'wp-epk' )
		);
		?>

		<h3><?php esc_html_e( 'Upcoming Shows', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'List confirmed dates a venue or promoter can use right away.', 'wp-epk' ); ?></p>
		<?php
		$upcoming = get_post_meta( $post->ID, '_epk_upcoming_shows', true );
		$upcoming = is_array( $upcoming ) ? $upcoming : array();
		self::render_repeater(
			'epk_upcoming_shows',
			array(
				array( 'key' => 'date',       'label' => __( 'Date',                  'wp-epk' ), 'type' => 'date' ),
				array( 'key' => 'venue',      'label' => __( 'Venue',                 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'city',       'label' => __( 'City',                  'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'supporting', 'label' => __( 'Supporting / Billing',  'wp-epk' ), 'type' => 'text' ),
			),
			$upcoming,
			__( 'Add Upcoming Show', 'wp-epk' )
		);
		?>

		<h3><?php esc_html_e( 'Notable Past Shows', 'wp-epk' ); ?></h3>
		<?php
		self::render_repeater(
			'epk_notable_shows',
			array(
				array( 'key' => 'date',       'label' => __( 'Date',                  'wp-epk' ), 'type' => 'date' ),
				array( 'key' => 'venue',      'label' => __( 'Venue',                 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'city',       'label' => __( 'City',                  'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'supporting', 'label' => __( 'Supporting / Billing',  'wp-epk' ), 'type' => 'text' ),
			),
			$shows,
			__( 'Add Show', 'wp-epk' )
		);
		?>

		<h3><?php esc_html_e( 'Social Metrics', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Only include numbers that are actually impressive — leave the rest off.', 'wp-epk' ); ?></p>
		<?php
		self::render_repeater(
			'epk_social_metrics',
			array(
				array( 'key' => 'label', 'label' => __( 'Metric Label', 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'value', 'label' => __( 'Value',        'wp-epk' ), 'type' => 'text' ),
			),
			$metrics,
			__( 'Add Metric', 'wp-epk' )
		);
	}

	/**
	 * Section 5 — Tech Rider & Stage Plot.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_tech_rider( $post ) {
		$stage_plot_id = absint( get_post_meta( $post->ID, '_epk_stage_plot_id', true ) );
		$tech_rider_id = absint( get_post_meta( $post->ID, '_epk_tech_rider_id', true ) );
		$inputs        = get_post_meta( $post->ID, '_epk_input_list', true );
		$notes         = get_post_meta( $post->ID, '_epk_tech_notes', true );
		$inputs        = is_array( $inputs ) ? $inputs : array();
		?>
		<h3><?php esc_html_e( 'Stage Plot', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Image showing performer positions, amps, monitors, and power needs.', 'wp-epk' ); ?></p>
		<?php self::render_single_attachment( 'epk_stage_plot_id', $stage_plot_id, 'image' ); ?>

		<h3><?php esc_html_e( 'Tech Rider Document', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Optional PDF/document for the sound engineer.', 'wp-epk' ); ?></p>
		<?php self::render_single_attachment( 'epk_tech_rider_id', $tech_rider_id, 'application/pdf,application' ); ?>

		<h3><?php esc_html_e( 'Input List', 'wp-epk' ); ?></h3>
		<p class="description"><?php esc_html_e( 'List every mic and DI in channel order — e.g., 1: Kick, 2: Snare, 3: Bass DI.', 'wp-epk' ); ?></p>
		<?php
		self::render_repeater(
			'epk_input_list',
			array(
				array( 'key' => 'channel', 'label' => __( 'Ch #',     'wp-epk' ), 'type' => 'number' ),
				array( 'key' => 'source',  'label' => __( 'Source',   'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'mic',     'label' => __( 'Mic / DI', 'wp-epk' ), 'type' => 'text' ),
				array( 'key' => 'notes',   'label' => __( 'Notes',    'wp-epk' ), 'type' => 'text' ),
			),
			$inputs,
			__( 'Add Channel', 'wp-epk' )
		);
		?>

		<h3><?php esc_html_e( 'Additional Tech Notes', 'wp-epk' ); ?></h3>
		<p>
			<textarea id="epk_tech_notes" name="epk_tech_notes" rows="4" class="large-text"><?php echo esc_textarea( $notes ); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Section 6 — Contact info.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_contact( $post ) {
		$name  = get_post_meta( $post->ID, '_epk_contact_name', true );
		$role  = get_post_meta( $post->ID, '_epk_contact_role', true );
		$email = get_post_meta( $post->ID, '_epk_contact_email', true );
		$phone = get_post_meta( $post->ID, '_epk_contact_phone', true );
		?>
		<p>
			<label for="epk_contact_name"><strong><?php esc_html_e( 'Contact Name', 'wp-epk' ); ?></strong></label>
			<input type="text" id="epk_contact_name" name="epk_contact_name" value="<?php echo esc_attr( $name ); ?>" class="widefat">
		</p>
		<p>
			<label for="epk_contact_role"><strong><?php esc_html_e( 'Role', 'wp-epk' ); ?></strong></label>
			<input type="text" id="epk_contact_role" name="epk_contact_role" value="<?php echo esc_attr( $role ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Booking Agent / Manager', 'wp-epk' ); ?>">
		</p>
		<p>
			<label for="epk_contact_email"><strong><?php esc_html_e( 'Email', 'wp-epk' ); ?></strong></label>
			<input type="email" id="epk_contact_email" name="epk_contact_email" value="<?php echo esc_attr( $email ); ?>" class="widefat">
		</p>
		<p>
			<label for="epk_contact_phone"><strong><?php esc_html_e( 'Phone', 'wp-epk' ); ?></strong></label>
			<input type="tel" id="epk_contact_phone" name="epk_contact_phone" value="<?php echo esc_attr( $phone ); ?>" class="widefat">
		</p>
		<?php
	}

	/**
	 * Social media links sidebar meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_social_links( $post ) {
		$saved = get_post_meta( $post->ID, '_epk_social_links', true );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( WP_EPK::social_platforms() as $key => $label ) {
			$value = isset( $saved[ $key ] ) ? $saved[ $key ] : '';
			?>
			<p>
				<label for="epk_social_<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
				<input type="url" id="epk_social_<?php echo esc_attr( $key ); ?>" name="epk_social_links[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="widefat" placeholder="https://">
			</p>
			<?php
		}
	}

	/**
	 * Section 7 — Outreach / Gigs Contacted.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_outreach( $post ) {
		$log = get_post_meta( $post->ID, '_epk_outreach_log', true );
		$log = is_array( $log ) ? $log : array();
		?>
		<p class="description">
			<?php esc_html_e( 'Track venue outreach, match scores, and booking status. Entries can also be created via the REST API from external tools.', 'wp-epk' ); ?>
		</p>
		<?php
		self::render_repeater(
			'epk_outreach_log',
			array(
				array( 'key' => 'venue_name',     'label' => __( 'Venue', 'wp-epk' ),         'type' => 'text' ),
				array( 'key' => 'venue_city',     'label' => __( 'City', 'wp-epk' ),          'type' => 'text' ),
				array( 'key' => 'contact_name',   'label' => __( 'Contact', 'wp-epk' ),       'type' => 'text' ),
				array( 'key' => 'contact_email',  'label' => __( 'Email', 'wp-epk' ),         'type' => 'email' ),
				array( 'key' => 'match_score',    'label' => __( 'Score', 'wp-epk' ),         'type' => 'number' ),
				array(
					'key'     => 'status',
					'label'   => __( 'Status', 'wp-epk' ),
					'type'    => 'select',
					'options' => array(
						'lead'     => __( 'Lead', 'wp-epk' ),
						'emailed'  => __( 'Emailed', 'wp-epk' ),
						'replied'  => __( 'Replied', 'wp-epk' ),
						'booked'   => __( 'Booked', 'wp-epk' ),
						'declined' => __( 'Declined', 'wp-epk' ),
					),
				),
				array( 'key' => 'date_contacted', 'label' => __( 'Date', 'wp-epk' ),          'type' => 'date' ),
				array( 'key' => 'notes',          'label' => __( 'Notes', 'wp-epk' ),         'type' => 'textarea' ),
			),
			$log,
			__( 'Add Outreach Entry', 'wp-epk' )
		);
	}

	/**
	 * Sidebar box for private share links. Hidden unless the setting is on.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_share( $post ) {
		if ( ! WP_EPK_Settings::share_enabled() ) {
			echo '<p class="description">' . esc_html__( 'Private share links are off. Enable them under Press Kits → Settings.', 'wp-epk' ) . '</p>';
			return;
		}

		$url = WP_EPK_Features::get_share_url( $post->ID );
		?>
		<p class="description"><?php esc_html_e( 'Anyone with this link can view the kit, including while it is unpublished. Rotate the token if the link should stop working.', 'wp-epk' ); ?></p>
		<p>
			<input type="text" class="widefat" readonly value="<?php echo esc_attr( $url ); ?>" onclick="this.select();">
		</p>
		<p>
			<label>
				<input type="checkbox" name="epk_rotate_share_token" value="1">
				<?php esc_html_e( 'Rotate token on save', 'wp-epk' ); ?>
			</label>
		</p>
		<?php
	}

	/* ----------------------------------------------------------------------
	 * SHARED RENDER HELPERS
	 * ------------------------------------------------------------------- */

	/**
	 * Render a generic repeater control. Rows are stored as JSON in a hidden field;
	 * JS in admin.js handles add/remove/sync.
	 *
	 * @param string $name        Form field name (used as both meta key and input name root).
	 * @param array  $columns     Column definitions: array of arrays with 'key', 'label', 'type'.
	 * @param array  $rows        Saved row data.
	 * @param string $add_label   Label for "Add row" button.
	 */
	protected static function render_repeater( $name, $columns, $rows, $add_label ) {
		$rows_json = wp_json_encode( $rows );
		$cols_json = wp_json_encode( $columns );
		?>
		<div class="epk-repeater"
			data-name="<?php echo esc_attr( $name ); ?>"
			data-columns="<?php echo esc_attr( $cols_json ); ?>">
			<table class="epk-repeater-table widefat">
				<thead>
					<tr>
						<?php foreach ( $columns as $col ) : ?>
							<th><?php echo esc_html( $col['label'] ); ?></th>
						<?php endforeach; ?>
						<th class="epk-repeater-actions">&nbsp;</th>
					</tr>
				</thead>
				<tbody class="epk-repeater-body"><!-- rendered by JS --></tbody>
			</table>
			<p>
				<button type="button" class="button epk-repeater-add">+ <?php echo esc_html( $add_label ); ?></button>
			</p>
			<input type="hidden"
				name="<?php echo esc_attr( $name ); ?>"
				class="epk-repeater-data"
				value="<?php echo esc_attr( $rows_json ); ?>">
		</div>
		<?php
	}

	/**
	 * Render a single-attachment uploader (for stage plot image, tech rider PDF).
	 *
	 * @param string $name      Field name / meta key.
	 * @param int    $value_id  Attachment ID currently saved.
	 * @param string $type      Hint for media frame ('image' or 'application').
	 */
	protected static function render_single_attachment( $name, $value_id, $type ) {
		$preview = '';
		if ( $value_id ) {
			if ( 0 === strpos( $type, 'image' ) ) {
				$preview = wp_get_attachment_image( $value_id, 'medium' );
			} else {
				$url      = wp_get_attachment_url( $value_id );
				$file     = get_attached_file( $value_id );
				$filename = ( is_string( $file ) && '' !== $file ) ? basename( $file ) : (string) $url;
				$preview  = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $filename ) . '</a>';
			}
		}
		?>
		<div class="epk-single-attachment" data-type="<?php echo esc_attr( $type ); ?>" data-name="<?php echo esc_attr( $name ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" class="epk-attachment-id" value="<?php echo esc_attr( $value_id ); ?>">
			<div class="epk-attachment-preview"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<p>
				<button type="button" class="button epk-attachment-add"><?php esc_html_e( 'Select File', 'wp-epk' ); ?></button>
				<button type="button" class="button epk-attachment-remove" <?php disabled( ! $value_id ); ?>><?php esc_html_e( 'Remove', 'wp-epk' ); ?></button>
			</p>
		</div>
		<?php
	}

	/* ----------------------------------------------------------------------
	 * SAVE
	 * ------------------------------------------------------------------- */

	/**
	 * Save handler for all meta boxes.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save( $post_id, $post ) {
		// Standard guard rails.
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( WP_EPK_CPT !== $post->post_type ) {
			return;
		}

		// Bios — short/medium are plaintext; full bio uses wp_editor and allows HTML.
		self::save_text( $post_id, '_epk_bio_short', 'epk_bio_short' );
		self::save_text( $post_id, '_epk_bio_medium', 'epk_bio_medium' );
		self::save_html( $post_id, '_epk_bio_full', 'epk_bio_full' );
		self::save_text( $post_id, '_epk_genres', 'epk_genres' );

		// Lineup repeater.
		self::save_repeater( $post_id, '_epk_lineup', 'epk_lineup', array( 'name', 'instrument' ) );

		// Contact.
		self::save_text(  $post_id, '_epk_contact_name',  'epk_contact_name' );
		self::save_text(  $post_id, '_epk_contact_role',  'epk_contact_role' );
		self::save_email( $post_id, '_epk_contact_email', 'epk_contact_email' );
		self::save_text(  $post_id, '_epk_contact_phone', 'epk_contact_phone' );
		self::save_text(  $post_id, '_epk_tech_notes',    'epk_tech_notes' );

		// Photos — comma-separated list of attachment IDs.
		if ( isset( $_POST['epk_photo_ids'] ) ) {
			$raw_ids = sanitize_text_field( wp_unslash( $_POST['epk_photo_ids'] ) );
			$ids     = array();
			foreach ( array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ) as $photo_id ) {
				if ( WP_EPK::is_usable_attachment( $photo_id, 'image' ) ) {
					$ids[] = $photo_id;
				}
			}
			update_post_meta( $post_id, '_epk_photo_ids', array_values( $ids ) );
		}

		// Single-attachment fields.
		self::save_attachment_id( $post_id, '_epk_stage_plot_id', 'epk_stage_plot_id', 'image' );
		self::save_attachment_id( $post_id, '_epk_tech_rider_id', 'epk_tech_rider_id' );

		// Repeaters — JSON-encoded.
		self::save_repeater( $post_id, '_epk_audio_links',      'epk_audio_links',      array( 'label', 'url' ) );
		self::save_repeater( $post_id, '_epk_video_links',      'epk_video_links',      array( 'label', 'url' ) );
		self::save_repeater( $post_id, '_epk_press_clippings',  'epk_press_clippings',  array( 'source', 'headline', 'url', 'quote', 'date' ) );
		self::save_repeater( $post_id, '_epk_upcoming_shows',   'epk_upcoming_shows',   array( 'date', 'venue', 'city', 'supporting' ) );
		self::save_repeater( $post_id, '_epk_notable_shows',    'epk_notable_shows',    array( 'date', 'venue', 'city', 'supporting' ) );

		if ( isset( $_POST['epk_photo_credits'] ) ) {
			$raw     = wp_unslash( $_POST['epk_photo_credits'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$decoded = json_decode( is_string( $raw ) ? $raw : '', true );
			$clean   = array();
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $photo_id => $credit ) {
					$photo_id = absint( $photo_id );
					if ( $photo_id && WP_EPK::is_usable_attachment( $photo_id, 'image' ) ) {
						$clean[ $photo_id ] = sanitize_text_field( (string) $credit );
					}
				}
			}
			update_post_meta( $post_id, '_epk_photo_credits', $clean );
		}

		if ( WP_EPK_Settings::share_enabled() ) {
			if ( ! empty( $_POST['epk_rotate_share_token'] ) ) {
				update_post_meta( $post_id, '_epk_share_token', wp_generate_password( 32, false, false ) );
			} else {
				WP_EPK_Features::get_or_create_share_token( $post_id );
			}
		}
		self::save_repeater( $post_id, '_epk_social_metrics',   'epk_social_metrics',   array( 'label', 'value' ) );
		self::save_repeater( $post_id, '_epk_input_list',       'epk_input_list',       array( 'channel', 'source', 'mic', 'notes' ) );

		// Outreach CRM.
		self::save_repeater( $post_id, '_epk_outreach_log', 'epk_outreach_log', array( 'venue_name', 'venue_city', 'contact_name', 'contact_email', 'match_score', 'status', 'date_contacted', 'email_draft', 'notes' ) );

		// Social links — associative array of platform => url.
		if ( isset( $_POST['epk_social_links'] ) && is_array( $_POST['epk_social_links'] ) ) {
			$clean    = array();
			$platforms = WP_EPK::social_platforms();
			$raw      = wp_unslash( $_POST['epk_social_links'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized — sanitized per element below.
			foreach ( $platforms as $key => $label ) {
				if ( isset( $raw[ $key ] ) && '' !== trim( (string) $raw[ $key ] ) ) {
					$clean[ $key ] = esc_url_raw( $raw[ $key ] );
				}
			}
			update_post_meta( $post_id, '_epk_social_links', $clean );
		}
	}

	/* ----------------------------------------------------------------------
	 * SAVE HELPERS
	 * ------------------------------------------------------------------- */

	private static function save_text( $post_id, $meta_key, $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$value = sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	private static function save_html( $post_id, $meta_key, $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$value = wp_kses_post( wp_unslash( $_POST[ $field ] ) );
			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	private static function save_email( $post_id, $meta_key, $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$value = sanitize_email( wp_unslash( $_POST[ $field ] ) );
			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	private static function save_attachment_id( $post_id, $meta_key, $field, $kind = '' ) {
		if ( isset( $_POST[ $field ] ) ) {
			$id = absint( wp_unslash( $_POST[ $field ] ) );
			if ( $id && WP_EPK::is_usable_attachment( $id, $kind ) ) {
				update_post_meta( $post_id, $meta_key, $id );
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}
	}

	/**
	 * Decode the JSON payload from a repeater hidden field, sanitize each row's
	 * known keys, and persist as an array of arrays.
	 */
	private static function save_repeater( $post_id, $meta_key, $field, $allowed_keys ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			return;
		}
		$raw     = wp_unslash( $_POST[ $field ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized — JSON sanitized below.
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			$decoded = array();
		}

		$clean = array();
		foreach ( $decoded as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean_row    = array();
			$has_anything = false;
			foreach ( $allowed_keys as $key ) {
				$value = isset( $row[ $key ] ) ? (string) $row[ $key ] : '';
				if ( 'url' === $key ) {
					$value = esc_url_raw( trim( $value ) );
				} elseif ( 'quote' === $key || 'notes' === $key ) {
					$value = sanitize_textarea_field( $value );
				} else {
					$value = sanitize_text_field( $value );
				}
				if ( '' !== $value ) {
					$has_anything = true;
				}
				$clean_row[ $key ] = $value;
			}
			if ( $has_anything ) {
				$clean[] = $clean_row;
			}
		}
		update_post_meta( $post_id, $meta_key, $clean );
	}
}
