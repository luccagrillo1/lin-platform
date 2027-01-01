<?php
/**
 * News (the Posts page) and post archives: category, author, date.
 *
 * Not a page template (no "Template Name"), and not named home.php or
 * archive.php on purpose: inc/news.php picks this file only for the views
 * switched on in the `lin_blog_lists` option, or with ?lin_news=1 on a
 * staging or local host. See inc/news.php.
 *
 * Header, breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<?php
		if ( 'news' === lin_news_view() ) {
			echo '<h1 class="screen-reader-text">' . esc_html( lin_news_heading() ) . '</h1>';
		} else {
			lin_news_archive_header();
		}
		?>
		<main id="main" class="site-main">
			<?php if ( have_posts() ) : ?>
				<div class="lin-news-list">
					<?php
					while ( have_posts() ) :
						the_post();
						lin_news_card();
					endwhile;
					?>
				</div>
				<?php lin_news_pagination(); ?>
			<?php else : ?>
				<section class="lin-news-empty">
					<h2><?php esc_html_e( 'Nothing Found', 'lin' ); ?></h2>
					<p><?php esc_html_e( 'It seems we can’t find what you’re looking for. Perhaps searching can help.', 'lin' ); ?></p>
					<?php get_search_form(); ?>
				</section>
			<?php endif; ?>
		</main>
	</div>
<?php
lin_get_footer();
