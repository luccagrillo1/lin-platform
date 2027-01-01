<?php
/**
 * Template Name: LIN Local Expert
 *
 * The words and photos live in the page itself (core blocks with lin-expert-*
 * classes), so every site has its own. This file only holds the page shell.
 * Header, breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

// The portrait is in the first screen, so WordPress's own rule for the first
// image (eager, high priority) is the right one here.
lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="entry-content clear lin-expert" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
