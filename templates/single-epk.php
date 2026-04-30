<?php
/**
 * Fallback single template for an EPK CPT post.
 *
 * Themes can override by providing single-epk_artist.php in the theme root.
 *
 * @package WP_EPK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="site-main epk-single-main">
	<?php
	while ( have_posts() ) :
		the_post();
		// the_content() will trigger our content-filter appender, which renders the full EPK.
		echo '<article class="epk-article">';
		the_content();
		echo '</article>';
	endwhile;
	?>
</main>
<?php
get_footer();
