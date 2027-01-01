<?php
/**
 * Template Name: LIN Account Listings
 *
 * The words, the shared account tabs and the LIS Directory shortcode live in the
 * page itself. This file only holds the page shell.
 * data-ast-blocks-layout is Astra's: the plugin's output is laid out by it.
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
					<header class="entry-header">
						<h1 class="entry-title" itemprop="headline"><?php the_title(); ?></h1>
					</header>
					<div class="entry-content clear lin-account-listings" data-ast-blocks-layout="true" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
