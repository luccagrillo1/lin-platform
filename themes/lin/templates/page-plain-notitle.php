<?php
/**
 * Template Name: LIN Plain Page, No Title
 *
 * page-plain.php for pages whose title Astra hides (page setting
 * `site-post-title` = disabled) because the content carries its own H1. Today
 * that is Submit an Event (4848). Assigned per page by
 * migrations/2026-12-22-submit-event.php.
 *
 * Astra's page.php with the title off still prints an empty entry header,
 * `<header class="entry-header ast-no-title ast-header-without-markup">`, and
 * Astra's CSS sets its margins (`.ast-single-post .entry-header.ast-header-without-markup`).
 * This template prints the same empty header so the spacing stays 1:1. Page
 * rules live in assets/css/page-plain-notitle.css.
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
					<header class="entry-header ast-no-title ast-header-without-markup"></header>
					<div class="entry-content clear lin-plain"<?php echo has_blocks() ? ' data-ast-blocks-layout="true"' : ''; ?> itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
