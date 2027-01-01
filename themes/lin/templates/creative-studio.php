<?php
/**
 * Template Name: LIN Creative Studio
 *
 * The words and photos live in the page itself (core blocks with lin-creative-studio-*
 * classes), so every site has its own. This file only holds the page shell.
 * Header, breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="entry-content clear lin-creative-studio" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
