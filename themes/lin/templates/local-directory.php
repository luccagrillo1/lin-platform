<?php
/**
 * Template Name: LIN Local Directory
 *
 * The words live in the page itself (core blocks with lin-directory-* classes),
 * and the hero, tiles, vendors and favourites come from lis-directory's
 * shortcodes. This file only holds the page shell. Header, breadcrumb bar and
 * footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

// WordPress leaves the first few unmarked images on a page eager. The quote photo
// is one of them but sits at the very bottom, so it says so itself. The plugin's
// own images are left alone.
add_filter(
	'render_block_core/image',
	static function ( $html ) {
		$img = new WP_HTML_Tag_Processor( $html );
		if ( $img->next_tag( 'img' ) && null === $img->get_attribute( 'loading' ) ) {
			$img->set_attribute( 'loading', 'lazy' );
		}
		return $img->get_updated_html();
	}
);

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="entry-content clear lin-directory" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
