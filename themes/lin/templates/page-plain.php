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

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<?php
					// Astra's own switch for its title. lis-directory turns it off on pages whose
					// shortcode prints the visible h1 (the sponsor and directory pages), so the
					// hidden title isn't a second h1 (SEO audit 2026-12-23, F4).
					if ( apply_filters( 'astra_the_title_enabled', true ) ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Astra's filter.
						?>
					<header class="entry-header">
						<h1 class="entry-title" itemprop="headline"><?php the_title(); ?></h1>
					</header>
					<?php endif; ?>
					<div class="entry-content clear lin-plain"<?php echo has_blocks() ? ' data-ast-blocks-layout="true"' : ''; ?> itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
