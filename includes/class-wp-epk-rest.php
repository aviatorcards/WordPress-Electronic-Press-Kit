<?php
/**
 * REST API controller for EPK data.
 *
 * Registers custom endpoints under the wp-epk/v1 namespace that flatten
 * internal meta fields into clean, structured JSON for external tooling
 * (venue scoring scripts, CRM integrations, etc.).
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_REST
 */
class WP_EPK_REST {

	const REST_NAMESPACE = 'wp-epk/v1';

	/**
	 * Hook into rest_api_init.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register all custom REST routes.
	 */
	public static function register_routes() {

		// GET /wp-epk/v1/artist/{id}/summary — public for published kits only.
		register_rest_route(
			self::REST_NAMESPACE,
			'/artist/(?P<id>\d+)/summary',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_summary' ),
				'permission_callback' => array( __CLASS__, 'can_view_summary' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && absint( $param ) > 0;
						},
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// GET /wp-epk/v1/artist/{id}/outreach — requires edit_posts.
		register_rest_route(
			self::REST_NAMESPACE,
			'/artist/(?P<id>\d+)/outreach',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_outreach' ),
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'args'                => self::id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'post_outreach' ),
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'args'                => self::id_arg(),
				),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * PERMISSION HELPERS
	 * ---------------------------------------------------------------- */

	/**
	 * Allow the summary when the kit is publicly viewable, or the current user can read it.
	 *
	 * Unpublished, private, and password-protected kits are not exposed to anonymous clients.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public static function can_view_summary( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $post_id );
		if ( ! $post || WP_EPK_CPT !== $post->post_type ) {
			return new WP_Error( 'rest_not_found', __( 'Artist not found.', 'wp-epk' ), array( 'status' => 404 ) );
		}
		if ( ! WP_EPK::current_user_can_view( $post ) ) {
			return new WP_Error( 'rest_forbidden', __( 'This press kit is not available.', 'wp-epk' ), array( 'status' => rest_authorization_required_code() ) );
		}
		return true;
	}

	/**
	 * Check the current user can edit the requested post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public static function can_edit( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $post_id );
		if ( ! $post || WP_EPK_CPT !== $post->post_type ) {
			return new WP_Error( 'rest_not_found', __( 'Artist not found.', 'wp-epk' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You do not have permission to manage outreach for this artist.', 'wp-epk' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Shared id arg definition.
	 *
	 * @return array
	 */
	private static function id_arg() {
		return array(
			'id' => array(
				'validate_callback' => function ( $param ) {
					return is_numeric( $param ) && absint( $param ) > 0;
				},
				'sanitize_callback' => 'absint',
			),
		);
	}

	/* ------------------------------------------------------------------
	 * SUMMARY ENDPOINT
	 * ---------------------------------------------------------------- */

	/**
	 * GET /wp-epk/v1/artist/{id}/summary
	 *
	 * Flatten all EPK meta into a single structured JSON object.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_summary( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $post_id );

		if ( ! $post || WP_EPK_CPT !== $post->post_type ) {
			return new WP_Error( 'rest_not_found', __( 'Artist not found.', 'wp-epk' ), array( 'status' => 404 ) );
		}

		if ( ! WP_EPK::current_user_can_view( $post ) ) {
			return new WP_Error( 'rest_forbidden', __( 'This press kit is not available.', 'wp-epk' ), array( 'status' => rest_authorization_required_code() ) );
		}

		$data = self::build_summary( $post_id, $post );
		return rest_ensure_response( $data );
	}

	/**
	 * Assemble the full summary payload from post meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return array
	 */
	private static function build_summary( $post_id, $post ) {
		// Bios.
		$bio_short  = get_post_meta( $post_id, '_epk_bio_short', true );
		$bio_medium = get_post_meta( $post_id, '_epk_bio_medium', true );

		// Genres & lineup (new fields).
		$genres_raw = get_post_meta( $post_id, '_epk_genres', true );
		$genres     = array_filter( array_map( 'trim', explode( ',', (string) $genres_raw ) ) );

		$lineup_raw = get_post_meta( $post_id, '_epk_lineup', true );
		$lineup     = array();
		if ( is_array( $lineup_raw ) ) {
			foreach ( $lineup_raw as $member ) {
				$name       = isset( $member['name'] ) ? trim( $member['name'] ) : '';
				$instrument = isset( $member['instrument'] ) ? trim( $member['instrument'] ) : '';
				if ( $name ) {
					$lineup[] = $instrument ? "{$name} ({$instrument})" : $name;
				}
			}
		}

		// Notable shows → venue names only.
		$shows_raw    = get_post_meta( $post_id, '_epk_notable_shows', true );
		$notable_gigs = array();
		if ( is_array( $shows_raw ) ) {
			foreach ( $shows_raw as $show ) {
				$venue = isset( $show['venue'] ) ? trim( $show['venue'] ) : '';
				if ( $venue && ! in_array( $venue, $notable_gigs, true ) ) {
					$notable_gigs[] = $venue;
				}
			}
		}

		// Tech summary — synthesize from input list + notes.
		$inputs       = get_post_meta( $post_id, '_epk_input_list', true );
		$tech_notes   = get_post_meta( $post_id, '_epk_tech_notes', true );
		$channel_count = is_array( $inputs ) ? count( $inputs ) : 0;
		$tech_summary  = '';
		if ( $channel_count > 0 ) {
			/* translators: %d: number of input channels */
			$tech_summary = sprintf( __( '%d-channel input list', 'wp-epk' ), $channel_count );
		}
		$stage_plot = absint( get_post_meta( $post_id, '_epk_stage_plot_id', true ) );
		if ( $stage_plot ) {
			$tech_summary .= $tech_summary ? ', ' . __( 'stage plot available', 'wp-epk' ) : __( 'Stage plot available', 'wp-epk' );
		}
		if ( $tech_notes ) {
			$tech_summary .= $tech_summary ? '. ' . $tech_notes : $tech_notes;
		}

		// Contact.
		$contact = array(
			'name'  => get_post_meta( $post_id, '_epk_contact_name', true ),
			'role'  => get_post_meta( $post_id, '_epk_contact_role', true ),
			'email' => get_post_meta( $post_id, '_epk_contact_email', true ),
			'phone' => get_post_meta( $post_id, '_epk_contact_phone', true ),
		);
		$contact = array_filter( $contact ); // Drop empty values.

		// Media links.
		$audio = get_post_meta( $post_id, '_epk_audio_links', true );
		$video = get_post_meta( $post_id, '_epk_video_links', true );

		// Press clippings.
		$press = get_post_meta( $post_id, '_epk_press_clippings', true );

		// Social.
		$social_links   = get_post_meta( $post_id, '_epk_social_links', true );
		$social_metrics = get_post_meta( $post_id, '_epk_social_metrics', true );

		// Hero image.
		$hero_id  = get_post_thumbnail_id( $post_id );
		$hero_url = $hero_id ? wp_get_attachment_image_url( $hero_id, 'large' ) : '';

		// EPK permalink.
		$epk_url = get_permalink( $post_id );

		return array(
			'id'               => $post_id,
			'band_name'        => $post->post_title,
			'bio_short'        => (string) $bio_short,
			'bio_medium'       => (string) $bio_medium,
			'genres'           => array_values( $genres ),
			'lineup'           => $lineup,
			'notable_gigs'     => $notable_gigs,
			'audio_links'      => is_array( $audio ) ? $audio : array(),
			'video_links'      => is_array( $video ) ? $video : array(),
			'press_clippings'  => is_array( $press ) ? $press : array(),
			'social_links'     => is_array( $social_links ) ? $social_links : array(),
			'social_metrics'   => is_array( $social_metrics ) ? $social_metrics : array(),
			'tech_summary'     => $tech_summary,
			'tech_notes'       => (string) $tech_notes,
			'input_channels'   => $channel_count,
			'contact'          => $contact,
			'epk_url'          => $epk_url,
			'hero_image'       => (string) $hero_url,
		);
	}

	/* ------------------------------------------------------------------
	 * OUTREACH ENDPOINTS
	 * ---------------------------------------------------------------- */

	/**
	 * GET /wp-epk/v1/artist/{id}/outreach
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function get_outreach( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$log     = get_post_meta( $post_id, '_epk_outreach_log', true );
		$log     = is_array( $log ) ? $log : array();

		return rest_ensure_response(
			array(
				'artist_id' => $post_id,
				'count'     => count( $log ),
				'entries'   => $log,
			)
		);
	}

	/**
	 * POST /wp-epk/v1/artist/{id}/outreach
	 *
	 * Append a new outreach entry to the log.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function post_outreach( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );
		$body    = $request->get_json_params();

		if ( empty( $body ) || ! is_array( $body ) ) {
			return new WP_Error( 'rest_invalid_body', __( 'Request body must be a JSON object.', 'wp-epk' ), array( 'status' => 400 ) );
		}

		$allowed_statuses = array( 'lead', 'emailed', 'replied', 'booked', 'declined' );

		$entry = array(
			'venue_name'     => sanitize_text_field( isset( $body['venue_name'] ) ? $body['venue_name'] : '' ),
			'venue_city'     => sanitize_text_field( isset( $body['venue_city'] ) ? $body['venue_city'] : '' ),
			'contact_name'   => sanitize_text_field( isset( $body['contact_name'] ) ? $body['contact_name'] : '' ),
			'contact_email'  => sanitize_email( isset( $body['contact_email'] ) ? $body['contact_email'] : '' ),
			'match_score'    => max( 0, min( 100, absint( isset( $body['match_score'] ) ? $body['match_score'] : 0 ) ) ),
			'status'         => in_array( isset( $body['status'] ) ? $body['status'] : '', $allowed_statuses, true ) ? $body['status'] : 'lead',
			'email_draft'    => sanitize_textarea_field( isset( $body['email_draft'] ) ? $body['email_draft'] : '' ),
			'notes'          => sanitize_textarea_field( isset( $body['notes'] ) ? $body['notes'] : '' ),
			'date_contacted' => sanitize_text_field( isset( $body['date_contacted'] ) ? $body['date_contacted'] : '' ),
		);

		if ( empty( $entry['venue_name'] ) ) {
			return new WP_Error( 'rest_missing_venue', __( 'venue_name is required.', 'wp-epk' ), array( 'status' => 400 ) );
		}

		$log   = get_post_meta( $post_id, '_epk_outreach_log', true );
		$log   = is_array( $log ) ? $log : array();
		$log[] = $entry;

		update_post_meta( $post_id, '_epk_outreach_log', $log );

		return rest_ensure_response(
			array(
				'success' => true,
				'index'   => count( $log ) - 1,
				'entry'   => $entry,
			)
		);
	}
}
