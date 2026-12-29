<?php
/**
 * Frontend rendering: single-template loader, content filter, and section renderers.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WP_EPK_Template
 */
class WP_EPK_Template {

	public static function init() {
		// Use plugin's own template if the theme doesn't supply single-epk_artist.php.
		add_filter( 'single_template', array( __CLASS__, 'single_template' ) );

		// On a CPT single page, append the full EPK markup after the editor content.
		add_filter( 'the_content', array( __CLASS__, 'append_epk_to_content' ), 20 );

		// Frontend assets.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Add a body class for the one-sheet layout.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( WP_EPK_Features::is_onesheet_request() ) {
			$classes[] = 'epk-onesheet-view';
		}
		return $classes;
	}

	/**
	 * Allow themes to override but provide a fallback template.
	 */
	public static function single_template( $template ) {
		if ( is_singular( WP_EPK_CPT ) ) {
			$theme = locate_template( array( 'single-' . WP_EPK_CPT . '.php' ) );
			if ( $theme ) {
				return $theme;
			}
			$fallback = WP_EPK_DIR . 'templates/single-epk.php';
			if ( file_exists( $fallback ) ) {
				return $fallback;
			}
		}
		return $template;
	}

	/**
	 * Auto-append the full EPK after the_content on the CPT single view.
	 * This way themes that just call the_content() get the full kit for free.
	 */
	public static function append_epk_to_content( $content ) {
		if ( is_singular( WP_EPK_CPT ) && in_the_loop() && is_main_query() ) {
			$post_id = get_the_ID();
			if ( ! WP_EPK::current_user_can_view( $post_id ) ) {
				return $content;
			}
			ob_start();
			self::render_epk( $post_id );
			$content .= ob_get_clean();
		}
		return $content;
	}

	/**
	 * Enqueue public CSS only on EPK CPT pages or when shortcode is in play.
	 */
	public static function enqueue_assets() {
		if ( is_singular( WP_EPK_CPT ) || self::current_post_has_epk_shortcode() || self::current_post_has_epk_block() ) {
			wp_enqueue_style(
				'wp-epk-public',
				WP_EPK_URL . 'assets/css/public.css',
				array(),
				WP_EPK_VERSION
			);
		}
	}

	private static function current_post_has_epk_shortcode() {
		$post = get_post();
		return $post && has_shortcode( $post->post_content, 'epk' );
	}

	/**
	 * Whether the current post contains the Press Kit block.
	 *
	 * @return bool
	 */
	private static function current_post_has_epk_block() {
		$post = get_post();
		return $post && function_exists( 'has_block' ) && has_block( 'wp-epk/press-kit', $post );
	}

	/**
	 * Render an EPK by post ID. Top-level entry point for both single-template
	 * and shortcode contexts.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $sections Optional filter — section keys to show.
	 */
	/**
	 * Track which posts we've already rendered to prevent duplicates when both
	 * the_content appender and a direct call land on the same page.
	 *
	 * @var array<int,bool>
	 */
	private static $rendered = array();

	public static function render_epk( $post_id, $sections = null ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! WP_EPK::current_user_can_view( $post_id ) ) {
			return;
		}
		// Prevent double-render: a section filter (e.g. "all") collapses to the same key.
		$cache_key = $post_id . ':' . ( null === $sections ? 'all' : implode( ',', $sections ) );
		if ( isset( self::$rendered[ $cache_key ] ) ) {
			return;
		}
		self::$rendered[ $cache_key ] = true;

		if ( null === $sections ) {
			$sections = array( 'bio', 'photos', 'audio', 'video', 'press', 'shows', 'metrics', 'tech', 'contact', 'social' );
		}
		$sections = array_flip( $sections );

		$onesheet = WP_EPK_Features::is_onesheet_request();
		echo '<div class="epk' . ( $onesheet ? ' epk-onesheet' : '' ) . '" id="epk-' . esc_attr( $post_id ) . '">';
		if ( $onesheet ) {
			echo '<p class="epk-onesheet-banner">' . esc_html__( 'One-sheet view. Use your browser’s Print command and choose Save as PDF.', 'wp-epk' ) . '</p>';
		}

		echo '<header class="epk-header">';
		echo '<h2 class="epk-title">' . esc_html( get_the_title( $post_id ) ) . '</h2>';
		$thumb = get_the_post_thumbnail( $post_id, 'large', array( 'class' => 'epk-hero' ) );
		if ( $thumb ) {
			echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — escaped by WP.
		}
		echo '</header>';

		// Quick action bar — print + download anchor.
		echo '<div class="epk-actions">';
		echo '<button type="button" class="epk-print">' . esc_html__( 'Print this Press Kit', 'wp-epk' ) . '</button>';
		$onesheet_url = add_query_arg( 'epk_onesheet', '1', get_permalink( $post_id ) );
		if ( WP_EPK_Features::requested_share_token() ) {
			$onesheet_url = add_query_arg( 'epk_share', WP_EPK_Features::requested_share_token(), $onesheet_url );
		}
		echo ' <a class="epk-onesheet-link" href="' . esc_url( $onesheet_url ) . '">' . esc_html__( 'Print / save one-sheet', 'wp-epk' ) . '</a>';
		$rider_id = absint( get_post_meta( $post_id, '_epk_tech_rider_id', true ) );
		if ( WP_EPK::is_usable_attachment( $rider_id ) ) {
			$url = wp_get_attachment_url( $rider_id );
			if ( $url ) {
				echo ' <a class="epk-rider-link" href="' . esc_url( $url ) . '" download>' . esc_html__( 'Download Tech Rider', 'wp-epk' ) . '</a>';
			}
		}
		echo '</div>';

		if ( isset( $sections['bio'] ) )     { self::section_bio( $post_id ); }
		if ( isset( $sections['photos'] ) )  { self::section_photos( $post_id ); }
		if ( isset( $sections['audio'] ) )   { self::section_links( $post_id, '_epk_audio_links', __( 'Listen', 'wp-epk' ), 'audio' ); }
		if ( isset( $sections['video'] ) )   { self::section_links( $post_id, '_epk_video_links', __( 'Watch', 'wp-epk' ), 'video' ); }
		if ( isset( $sections['press'] ) )   { self::section_press( $post_id ); }
		if ( isset( $sections['shows'] ) )   { self::section_shows( $post_id ); }
		if ( isset( $sections['metrics'] ) ) { self::section_metrics( $post_id ); }
		if ( isset( $sections['tech'] ) )    { self::section_tech( $post_id ); }
		if ( isset( $sections['contact'] ) ) { self::section_contact( $post_id ); }
		if ( isset( $sections['social'] ) )  { self::section_social( $post_id ); }

		echo '</div>';
	}

	/* ----------------------------------------------------------------------
	 * SECTION RENDERERS
	 * ------------------------------------------------------------------- */

	private static function section_bio( $post_id ) {
		$short  = get_post_meta( $post_id, '_epk_bio_short', true );
		$medium = get_post_meta( $post_id, '_epk_bio_medium', true );
		$full   = get_post_meta( $post_id, '_epk_bio_full', true );

		if ( ! $short && ! $medium && ! $full ) {
			return;
		}

		echo '<section class="epk-section epk-section-bio">';
		echo '<h3>' . esc_html__( 'About', 'wp-epk' ) . '</h3>';

		if ( $short ) {
			echo '<div class="epk-bio-copy-row">';
			echo '<p class="epk-bio-short" id="epk-bio-short-' . esc_attr( $post_id ) . '">' . esc_html( $short ) . '</p>';
			echo '<button type="button" class="epk-copy" data-copy-target="epk-bio-short-' . esc_attr( $post_id ) . '">' . esc_html__( 'Copy', 'wp-epk' ) . '</button>';
			echo '</div>';
		}

		if ( $medium || $full ) {
			echo '<div class="epk-bio-tabs">';
			if ( $medium ) {
				echo '<details class="epk-bio-block" open>';
				echo '<summary>' . esc_html__( 'Short Bio', 'wp-epk' ) . '</summary>';
				echo '<div class="epk-bio-copy-row">';
				echo '<div class="epk-bio-medium" id="epk-bio-medium-' . esc_attr( $post_id ) . '">' . wpautop( esc_html( $medium ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — esc_html before wpautop.
				echo '<button type="button" class="epk-copy" data-copy-target="epk-bio-medium-' . esc_attr( $post_id ) . '">' . esc_html__( 'Copy', 'wp-epk' ) . '</button>';
				echo '</div>';
				echo '</details>';
			}
			if ( $full ) {
				echo '<details class="epk-bio-block">';
				echo '<summary>' . esc_html__( 'Full Bio', 'wp-epk' ) . '</summary>';
				echo '<div class="epk-bio-copy-row">';
				echo '<div class="epk-bio-full" id="epk-bio-full-' . esc_attr( $post_id ) . '">' . wp_kses_post( $full ) . '</div>';
				echo '<button type="button" class="epk-copy" data-copy-target="epk-bio-full-' . esc_attr( $post_id ) . '">' . esc_html__( 'Copy', 'wp-epk' ) . '</button>';
				echo '</div>';
				echo '</details>';
			}
			echo '</div>';
		}
		echo '</section>';
	}

	private static function section_photos( $post_id ) {
		$ids = get_post_meta( $post_id, '_epk_photo_ids', true );
		if ( empty( $ids ) || ! is_array( $ids ) ) {
			return;
		}
		$credits = get_post_meta( $post_id, '_epk_photo_credits', true );
		$credits = is_array( $credits ) ? $credits : array();
		echo '<section class="epk-section epk-section-photos">';
		echo '<h3>' . esc_html__( 'Photos', 'wp-epk' ) . '</h3>';
		$pack_url = add_query_arg( 'epk_photo_pack', $post_id, get_permalink( $post_id ) );
		if ( WP_EPK_Features::requested_share_token() ) {
			$pack_url = add_query_arg( 'epk_share', WP_EPK_Features::requested_share_token(), $pack_url );
		}
		echo '<p><a class="epk-photo-pack" href="' . esc_url( $pack_url ) . '">' . esc_html__( 'Download press photo pack', 'wp-epk' ) . '</a></p>';
		echo '<div class="epk-photo-gallery">';
		foreach ( $ids as $id ) {
			$id = absint( $id );
			if ( ! WP_EPK::is_usable_attachment( $id, 'image' ) ) {
				continue;
			}
			$full  = wp_get_attachment_image_url( $id, 'full' );
			$thumb = wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'epk-gallery-img', 'loading' => 'lazy' ) );
			if ( $full && $thumb ) {
				$credit = isset( $credits[ $id ] ) ? $credits[ $id ] : ( isset( $credits[ (string) $id ] ) ? $credits[ (string) $id ] : '' );
				echo '<figure class="epk-gallery-figure">';
				echo '<a href="' . esc_url( $full ) . '" class="epk-gallery-link" target="_blank" rel="noopener">';
				echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — escaped by WP.
				echo '<span class="epk-download-hint">' . esc_html__( 'Open / download full-resolution', 'wp-epk' ) . '</span>';
				echo '</a>';
				if ( $credit ) {
					echo '<figcaption class="epk-photo-credit">' . esc_html( $credit ) . '</figcaption>';
				}
				echo '</figure>';
			}
		}
		echo '</div>';
		echo '</section>';
	}

	private static function section_links( $post_id, $meta_key, $heading, $variant ) {
		$rows = get_post_meta( $post_id, $meta_key, true );
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return;
		}
		echo '<section class="epk-section epk-section-' . esc_attr( $variant ) . '">';
		echo '<h3>' . esc_html( $heading ) . '</h3>';
		echo '<ul class="epk-link-list">';
		foreach ( $rows as $row ) {
			$label = isset( $row['label'] ) ? $row['label'] : '';
			$url   = isset( $row['url'] )   ? $row['url']   : '';
			if ( ! $url ) {
				continue;
			}
			echo '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">';
			echo esc_html( $label ? $label : $url );
			echo '</a></li>';
		}
		echo '</ul>';

		// Embed first audio/video for convenience.
		$first = is_array( $rows ) ? reset( $rows ) : null;
		if ( $first && ! empty( $first['url'] ) && WP_EPK::is_allowed_embed_url( $first['url'] ) ) {
			$embed = wp_oembed_get( $first['url'] );
			if ( $embed ) {
				echo '<div class="epk-embed">' . wp_kses_post( $embed ) . '</div>';
			}
		}

		echo '</section>';
	}

	private static function section_press( $post_id ) {
		$rows = get_post_meta( $post_id, '_epk_press_clippings', true );
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return;
		}
		echo '<section class="epk-section epk-section-press">';
		echo '<h3>' . esc_html__( 'Press', 'wp-epk' ) . '</h3>';
		echo '<ul class="epk-press-list">';
		foreach ( $rows as $row ) {
			$source   = isset( $row['source'] )   ? $row['source']   : '';
			$headline = isset( $row['headline'] ) ? $row['headline'] : '';
			$url      = isset( $row['url'] )      ? $row['url']      : '';
			$quote    = isset( $row['quote'] )    ? $row['quote']    : '';
			$date     = isset( $row['date'] )     ? $row['date']     : '';
			echo '<li class="epk-press-item">';
			if ( $quote ) {
				echo '<blockquote class="epk-press-quote">&ldquo;' . esc_html( $quote ) . '&rdquo;</blockquote>';
			}
			echo '<div class="epk-press-meta">';
			if ( $url && $headline ) {
				echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $headline ) . '</strong></a>';
			} elseif ( $headline ) {
				echo '<strong>' . esc_html( $headline ) . '</strong>';
			}
			if ( $source ) {
				echo ' — <span class="epk-press-source">' . esc_html( $source ) . '</span>';
			}
			if ( $date ) {
				echo ' <time class="epk-press-date">' . esc_html( self::format_date( $date ) ) . '</time>';
			}
			echo '</div>';
			echo '</li>';
		}
		echo '</ul>';
		echo '</section>';
	}

	private static function section_shows( $post_id ) {
		$upcoming = get_post_meta( $post_id, '_epk_upcoming_shows', true );
		$past     = get_post_meta( $post_id, '_epk_notable_shows', true );
		$upcoming = ( ! empty( $upcoming ) && is_array( $upcoming ) ) ? $upcoming : array();
		$past     = ( ! empty( $past ) && is_array( $past ) ) ? $past : array();
		if ( empty( $upcoming ) && empty( $past ) ) {
			return;
		}
		if ( ! empty( $upcoming ) ) {
			self::render_shows_table( $upcoming, __( 'Upcoming Shows', 'wp-epk' ), 'upcoming' );
		}
		if ( ! empty( $past ) ) {
			self::render_shows_table( $past, __( 'Notable Shows', 'wp-epk' ), 'past' );
		}
	}

	/**
	 * Render a shows table.
	 *
	 * @param array  $rows    Show rows.
	 * @param string $heading Section heading.
	 * @param string $variant CSS variant.
	 */
	private static function render_shows_table( $rows, $heading, $variant ) {
		echo '<section class="epk-section epk-section-shows epk-section-shows-' . esc_attr( $variant ) . '">';
		echo '<h3>' . esc_html( $heading ) . '</h3>';
		echo '<table class="epk-shows-table"><thead><tr>';
		echo '<th>' . esc_html__( 'Date', 'wp-epk' ) . '</th>';
		echo '<th>' . esc_html__( 'Venue', 'wp-epk' ) . '</th>';
		echo '<th>' . esc_html__( 'City', 'wp-epk' ) . '</th>';
		echo '<th>' . esc_html__( 'Billing', 'wp-epk' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( self::format_date( isset( $row['date'] ) ? $row['date'] : '' ) ) . '</td>';
			echo '<td>' . esc_html( isset( $row['venue'] ) ? $row['venue'] : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $row['city'] ) ? $row['city'] : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $row['supporting'] ) ? $row['supporting'] : '' ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '</section>';
	}

	private static function section_metrics( $post_id ) {
		$rows = get_post_meta( $post_id, '_epk_social_metrics', true );
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return;
		}
		echo '<section class="epk-section epk-section-metrics">';
		echo '<h3>' . esc_html__( 'By the Numbers', 'wp-epk' ) . '</h3>';
		echo '<dl class="epk-metrics">';
		foreach ( $rows as $row ) {
			$label = isset( $row['label'] ) ? $row['label'] : '';
			$value = isset( $row['value'] ) ? $row['value'] : '';
			if ( ! $label && ! $value ) {
				continue;
			}
			echo '<div class="epk-metric">';
			echo '<dt>' . esc_html( $label ) . '</dt>';
			echo '<dd>' . esc_html( $value ) . '</dd>';
			echo '</div>';
		}
		echo '</dl>';
		echo '</section>';
	}

	private static function section_tech( $post_id ) {
		$plot   = absint( get_post_meta( $post_id, '_epk_stage_plot_id', true ) );
		$rider  = absint( get_post_meta( $post_id, '_epk_tech_rider_id', true ) );
		$inputs = get_post_meta( $post_id, '_epk_input_list', true );
		$notes  = get_post_meta( $post_id, '_epk_tech_notes', true );

		if ( ! $plot && ! $rider && empty( $inputs ) && ! $notes ) {
			return;
		}

		echo '<section class="epk-section epk-section-tech">';
		echo '<h3>' . esc_html__( 'Technical Rider & Stage Plot', 'wp-epk' ) . '</h3>';

		if ( $plot && WP_EPK::is_usable_attachment( $plot, 'image' ) ) {
			$img = wp_get_attachment_image( $plot, 'large', false, array( 'class' => 'epk-stage-plot' ) );
			if ( $img ) {
				echo '<figure class="epk-stage-plot-figure">';
				echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — escaped by WP.
				echo '<figcaption>' . esc_html__( 'Stage Plot', 'wp-epk' ) . '</figcaption>';
				echo '</figure>';
			}
		}

		if ( ! empty( $inputs ) && is_array( $inputs ) ) {
			echo '<h4>' . esc_html__( 'Input List', 'wp-epk' ) . '</h4>';
			echo '<table class="epk-inputs-table"><thead><tr>';
			echo '<th>#</th><th>' . esc_html__( 'Source', 'wp-epk' ) . '</th>';
			echo '<th>' . esc_html__( 'Mic / DI', 'wp-epk' ) . '</th>';
			echo '<th>' . esc_html__( 'Notes', 'wp-epk' ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $inputs as $row ) {
				echo '<tr>';
				echo '<td>' . esc_html( isset( $row['channel'] ) ? $row['channel'] : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $row['source'] )  ? $row['source']  : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $row['mic'] )     ? $row['mic']     : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $row['notes'] )   ? $row['notes']   : '' ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}

		if ( $notes ) {
			echo '<div class="epk-tech-notes">' . wpautop( esc_html( $notes ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — esc_html applied.
		}

		if ( $rider && WP_EPK::is_usable_attachment( $rider ) ) {
			$url = wp_get_attachment_url( $rider );
			if ( $url ) {
				echo '<p><a class="epk-rider-button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Download full Tech Rider (PDF)', 'wp-epk' ) . '</a></p>';
			}
		}

		echo '</section>';
	}

	private static function section_contact( $post_id ) {
		$name  = get_post_meta( $post_id, '_epk_contact_name', true );
		$role  = get_post_meta( $post_id, '_epk_contact_role', true );
		$email = get_post_meta( $post_id, '_epk_contact_email', true );
		$phone = get_post_meta( $post_id, '_epk_contact_phone', true );
		if ( ! $name && ! $email && ! $phone ) {
			return;
		}
		echo '<section class="epk-section epk-section-contact">';
		echo '<h3>' . esc_html__( 'Booking & Contact', 'wp-epk' ) . '</h3>';
		echo '<address class="epk-contact-card">';
		if ( $name ) {
			echo '<div class="epk-contact-name"><strong>' . esc_html( $name ) . '</strong>';
			if ( $role ) {
				echo ' <span class="epk-contact-role">— ' . esc_html( $role ) . '</span>';
			}
			echo '</div>';
		}
		if ( $email ) {
			echo '<div class="epk-contact-email"><a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a></div>';
		}
		if ( $phone ) {
			echo '<div class="epk-contact-phone"><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></div>';
		}
		echo '</address>';
		echo '</section>';
	}

	private static function section_social( $post_id ) {
		$saved = get_post_meta( $post_id, '_epk_social_links', true );
		if ( empty( $saved ) || ! is_array( $saved ) ) {
			return;
		}
		$labels = WP_EPK::social_platforms();
		echo '<section class="epk-section epk-section-social">';
		echo '<h3>' . esc_html__( 'Follow', 'wp-epk' ) . '</h3>';
		echo '<ul class="epk-social-list">';
		foreach ( $saved as $key => $url ) {
			if ( ! $url ) {
				continue;
			}
			$label = isset( $labels[ $key ] ) ? $labels[ $key ] : ucfirst( $key );
			echo '<li class="epk-social-' . esc_attr( $key ) . '">';
			echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener me">' . esc_html( $label ) . '</a>';
			echo '</li>';
		}
		echo '</ul>';
		echo '</section>';
	}

	/**
	 * Format a Y-m-d date string with the site's date_format. Returns input if unparseable.
	 */
	private static function format_date( $date ) {
		if ( ! $date ) {
			return '';
		}
		$ts = strtotime( $date );
		if ( ! $ts ) {
			return $date;
		}
		return date_i18n( get_option( 'date_format' ), $ts );
	}
}
