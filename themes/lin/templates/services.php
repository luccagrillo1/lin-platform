<?php
/**
 * Template Name: LIN Services
 *
 * The words and photos live in the page itself (core blocks with lin-services-*
 * classes), so every site has its own. This file only holds the page shell.
 * Header, breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * How wide the card photos are on screen. WordPress would assume 1024 px.
 *
 * @return string
 */
$lin_services_sizes = static function () {
	return '(max-width: 767px) 100vw, 480px';
};

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="entry-content clear lin-services" itemprop="text">
						<?php
						add_filter( 'wp_calculate_image_sizes', $lin_services_sizes );
						the_content();
						remove_filter( 'wp_calculate_image_sizes', $lin_services_sizes );
						?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
