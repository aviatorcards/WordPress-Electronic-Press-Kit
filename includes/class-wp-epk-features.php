<?php
/**
 * Front-end extras: one-sheet view, photo pack, share links, and optional schema tags.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Features
 */
class WP_EPK_Features {

	/**
	 * Request-local cache of a validated share-link post ID.
	 *
	 * @var int
	 */
	private static $share_post_id = 0;

	/**
	 * Hook feature handlers.
	 */
	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'maybe_load_shared_kit' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_download_photo_pack' ) );
		add_action( 'wp_head', array( __CLASS__, 'output_schema_tags' ), 5 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots_for_share_links' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_public_script' ) );
	}

	/**
	 * Enqueue the small public script used for copy buttons and one-sheet printing.
	 */
	public static function enqueue_public_script() {
		if ( ! is_singular( WP_EPK_CPT ) && ! self::current_request_has_epk() ) {
			return;
		}

		wp_enqueue_script(
			'wp-epk-public',
			WP_EPK_URL . 'assets/js/public.js',
			array(),
			WP_EPK_VERSION,
			true
		);
		wp_localize_script(
			'wp-epk-public',
			'wpEpkPublic',
			array(
				'copied' => __( 'Copied', 'wp-epk' ),
				'copy'   => __( 'Copy', 'wp-epk' ),
			)
		);
	}

	/**
	 * Whether the current request is likely to render a kit.
	 *
	 * @return bool
	 */
	private static function current_request_has_epk() {
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		return has_shortcode( $post->post_content, 'epk' ) || ( function_exists( 'has_block' ) && has_block( 'wp-epk/press-kit', $post ) );
	}

	/**
	 * Allow a valid private share link to load an unpublished kit.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function maybe_load_shared_kit( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! WP_EPK_Settings::share_enabled() ) {
			return;
		}

		$token = self::requested_share_token();
		if ( '' === $token ) {
			return;
		}

		$post = self::get_post_by_share_token( $token );
		if ( ! $post ) {
			return;
		}

		self::$share_post_id = (int) $post->ID;
		$query->set( 'p', $post->ID );
		$query->set( 'post_type', WP_EPK_CPT );
		$query->set( 'post_status', array( 'publish', 'private', 'draft', 'pending', 'future' ) );
	}

	/**
	 * Keep share-link views out of search indexes.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function robots_for_share_links( $robots ) {
		if ( self::$share_post_id ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/**
	 * Whether the current request presents a valid share token for this post.
	 *
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	public static function share_token_allows( $post ) {
		if ( ! WP_EPK_Settings::share_enabled() ) {
			return false;
		}
		$post = get_post( $post );
		if ( ! $post ) {
			return false;
		}
		$token = self::requested_share_token();
		if ( '' === $token ) {
			return false;
		}
		$saved = (string) get_post_meta( $post->ID, '_epk_share_token', true );
		return '' !== $saved && hash_equals( $saved, $token );
	}

	/**
	 * Read the share token from the request.
	 *
	 * @return string
	 */
	public static function requested_share_token() {
		if ( empty( $_GET['epk_share'] ) || ! is_string( $_GET['epk_share'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return '';
		}
		return sanitize_text_field( wp_unslash( $_GET['epk_share'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Find a kit by share token.
	 *
	 * @param string $token Token.
	 * @return WP_Post|null
	 */
	public static function get_post_by_share_token( $token ) {
		$posts = get_posts(
			array(
				'post_type'        => WP_EPK_CPT,
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'posts_per_page'   => 1,
				'meta_key'         => '_epk_share_token',
				'meta_value'       => $token,
				'suppress_filters' => true,
			)
		);
		return ! empty( $posts ) ? $posts[0] : null;
	}

	/**
	 * Create or return a share token for a kit.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_or_create_share_token( $post_id ) {
		$token = (string) get_post_meta( $post_id, '_epk_share_token', true );
		if ( '' === $token ) {
			$token = wp_generate_password( 32, false, false );
			update_post_meta( $post_id, '_epk_share_token', $token );
		}
		return $token;
	}

	/**
	 * Build a share URL for a kit.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_share_url( $post_id ) {
		$token  = self::get_or_create_share_token( $post_id );
		$status = get_post_status( $post_id );
		if ( 'publish' === $status ) {
			$base = get_permalink( $post_id );
		} else {
			$base = home_url( '/?p=' . absint( $post_id ) . '&post_type=' . WP_EPK_CPT );
		}
		if ( ! $base ) {
			$base = home_url( '/?p=' . absint( $post_id ) );
		}
		return add_query_arg( 'epk_share', rawurlencode( $token ), $base );
	}

	/**
	 * Stream a ZIP of press photos and a credits file.
	 */
	public static function maybe_download_photo_pack() {
		if ( empty( $_GET['epk_photo_pack'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$post_id = absint( wp_unslash( $_GET['epk_photo_pack'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $post_id || ! WP_EPK::current_user_can_view( $post_id ) ) {
			wp_die( esc_html__( 'This press kit is not available.', 'wp-epk' ), 403 );
		}

		$ids = get_post_meta( $post_id, '_epk_photo_ids', true );
		$ids = is_array( $ids ) ? $ids : array();
		if ( empty( $ids ) ) {
			wp_die( esc_html__( 'No press photos are available for this kit.', 'wp-epk' ), 404 );
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( esc_html__( 'Photo pack downloads require the PHP Zip extension.', 'wp-epk' ), 500 );
		}

		$credits = get_post_meta( $post_id, '_epk_photo_credits', true );
		$credits = is_array( $credits ) ? $credits : array();
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = wp_tempnam( 'epk-photos-' . $post_id . '.zip' );
		$zip     = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
			wp_die( esc_html__( 'Could not create the photo pack.', 'wp-epk' ), 500 );
		}

		$credit_lines = array();
		$uploads      = wp_get_upload_dir();
		$basedir      = isset( $uploads['basedir'] ) ? wp_normalize_path( $uploads['basedir'] ) : '';

		foreach ( $ids as $id ) {
			$id = absint( $id );
			if ( ! WP_EPK::is_usable_attachment( $id, 'image' ) ) {
				continue;
			}
			$file = get_attached_file( $id );
			if ( ! is_string( $file ) || '' === $file || ! file_exists( $file ) ) {
				continue;
			}
			$normalized = wp_normalize_path( $file );
			if ( $basedir && 0 !== strpos( $normalized, $basedir ) ) {
				continue;
			}
			$zip->addFile( $file, basename( $file ) );
			$credit = isset( $credits[ $id ] ) ? $credits[ $id ] : ( isset( $credits[ (string) $id ] ) ? $credits[ (string) $id ] : '' );
			$credit_lines[] = basename( $file ) . ': ' . ( $credit ? $credit : __( 'Credit not provided', 'wp-epk' ) );
		}

		$zip->addFromString( 'CREDITS.txt', implode( "\n", $credit_lines ) . "\n" );
		$zip->close();

		$filename = sanitize_file_name( get_post( $post_id )->post_title . '-press-photos.zip' );
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . (string) filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		exit;
	}

	/**
	 * Output schema.org MusicGroup JSON-LD and social sharing tags when enabled.
	 */
	public static function output_schema_tags() {
		if ( ! WP_EPK_Settings::schema_enabled() || ! is_singular( WP_EPK_CPT ) ) {
			return;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || ! WP_EPK::current_user_can_view( $post_id ) || self::$share_post_id ) {
			return;
		}

		$post     = get_post( $post_id );
		$bio      = (string) get_post_meta( $post_id, '_epk_bio_short', true );
		$genres   = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $post_id, '_epk_genres', true ) ) ) );
		$hero_id  = get_post_thumbnail_id( $post_id );
		$hero_url = $hero_id ? wp_get_attachment_image_url( $hero_id, 'large' ) : '';
		$url      = get_permalink( $post_id );
		$social   = get_post_meta( $post_id, '_epk_social_links', true );
		$same_as  = array();
		if ( is_array( $social ) ) {
			foreach ( $social as $link ) {
				if ( $link ) {
					$same_as[] = esc_url_raw( $link );
				}
			}
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'MusicGroup',
			'name'     => $post->post_title,
			'url'      => $url,
		);
		if ( $bio ) {
			$schema['description'] = $bio;
		}
		if ( $genres ) {
			$schema['genre'] = array_values( $genres );
		}
		if ( $hero_url ) {
			$schema['image'] = $hero_url;
		}
		if ( $same_as ) {
			$schema['sameAs'] = $same_as;
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<meta property="og:type" content="profile">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $post->post_title ) . '">' . "\n";
		if ( $bio ) {
			echo '<meta property="og:description" content="' . esc_attr( $bio ) . '">' . "\n";
			echo '<meta name="twitter:description" content="' . esc_attr( $bio ) . '">' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		if ( $hero_url ) {
			echo '<meta property="og:image" content="' . esc_url( $hero_url ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $post->post_title ) . '">' . "\n";
	}

	/**
	 * Whether the current request asked for the one-sheet layout.
	 *
	 * @return bool
	 */
	public static function is_onesheet_request() {
		return ! empty( $_GET['epk_onesheet'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
