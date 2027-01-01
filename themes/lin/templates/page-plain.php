<?php
/**
 * Template Name: LIN Plain Page
 *
 * Simple pages without builder blocks: a title and the page's own content
 * (classic text, core blocks or a shortcode). The markup is Astra's page.php
 * for a page with no sidebar, so the look stays the same. Assigned per page by
 * migrations/2026-12-22-plain-pages.php; this is not a page.php, so pages
 * without a template (cart, checkout and the rest) keep Astra's.
 * data-ast-blocks-layout is Astra's: it lays out block content (has_blocks()),
 * as Astra's page.php does.
 * Header, breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

get_header();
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
					<div class="entry-content clear lin-plain"<?php echo has_blocks() ? ' data-ast-blocks-layout="true"' : ''; ?> itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
get_footer();
