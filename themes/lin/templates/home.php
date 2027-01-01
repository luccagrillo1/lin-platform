<?php
/**
 * Template Name: LIN Home
 *
 * The site's front page. The words, photos, scripts and shortcodes live in the
 * page itself (core blocks with lin-home-* classes, plus its custom HTML
 * blocks). This file only holds the page shell. Header and footer still come
 * from Astra (plan §8, step 2), and so does the transparent header over the
 * hero, which is a setting on the page.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

// WordPress leaves the first images on a page eager. Here the hero is a
// background, so every image in the content is below the first screen.
add_filter( 'wp_omit_loading_attr_threshold', '__return_zero' );

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="entry-content clear lin-home" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
