<?php
/**
 * Template Name: LIN Plain Page, No Header
 *
 * page-plain.php for pages whose title banner Astra switches off (page setting
 * `ast-banner-title-visibility` = disabled). With that setting Astra's page.php
 * prints no entry header at all (not even the empty one page-plain-notitle.php
 * keeps), so this template prints none either. Today that is Add Listing
 * (6426, /services/local-directory/add-listing/), whose form brings its own
 * heading. Assigned per page by migrations/2026-12-23-sales-pages.php.
 *
 * Page rules live in assets/css/page-plain-noheader.css.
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
					<div class="entry-content clear lin-plain"<?php echo has_blocks() ? ' data-ast-blocks-layout="true"' : ''; ?> itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
