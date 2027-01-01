<?php
/**
 * Template Name: LIN Event Calendar
 *
 * The calendar is the [lis_events_calendar] shortcode in the page content; the
 * lis-events plugin draws it, its header and its JSON-LD. This file only holds
 * the page shell. Header, breadcrumb bar and footer still come from Astra.
 *
 * data-ast-blocks-layout keeps Astra's content width on the calendar group and
 * its edge-to-edge width on the closing band.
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
					<div class="entry-content clear lin-event-calendar" data-ast-blocks-layout="true" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
