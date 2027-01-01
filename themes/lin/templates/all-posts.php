<?php
/**
 * Template Name: LIN All Posts
 *
 * Post lists: Hidden Gems, Sandpoint Brief, LIS Up. The intro and
 * the list (a core Query Loop with the page's category) live in the page
 * itself. This file holds the page shell and keeps the cards the way the old
 * Kadence grid printed them.
 *
 * Not for /all-posts/: that is the posts page (Settings > Reading), and
 * WordPress ignores page templates there.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

// The whole excerpt, ending in "[…]". The core block re-trims it and ends in "…".
add_filter(
	'render_block_core/post-excerpt',
	static function ( $html, $block, $instance ) {
		if ( empty( $instance->context['postId'] ) ) {
			return $html;
		}
		$excerpt = apply_filters( 'the_excerpt', get_the_excerpt( $instance->context['postId'] ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's own filter.
		return '<div class="wp-block-post-excerpt">' . $excerpt . '</div>';
	},
	10,
	3
);

// The picture repeats the title's link, so keyboards and screen readers skip it.
add_filter(
	'render_block_core/post-featured-image',
	static function ( $html ) {
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'a' ) ) {
			$tags->set_attribute( 'aria-hidden', 'true' );
			$tags->set_attribute( 'tabindex', '-1' );
		}
		return $tags->get_updated_html();
	}
);

// An empty category says so and points to the latest posts (flow audit L1; it
// was Kadence's bare "No posts"). Not in the page content, because SEOPress
// builds the page's description from the text there.
add_filter(
	'render_block_core/query',
	static function ( $html ) {
		if ( false !== strpos( $html, '<li' ) ) {
			return $html;
		}
		$posts = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/all-posts/' );
		$line  = '<p class="lin-posts-empty">' . esc_html__( 'Nothing posted here yet.', 'lin' ) . ' <a href="' . esc_url( $posts ) . '">' . esc_html__( 'Read the latest posts', 'lin' ) . '</a></p>';
		return str_replace( '</div>', $line . '</div>', $html );
	}
);

// A page that shows its title (LIS Up) prints that h1 above the intro, whose
// heading is an h1 too. The intro's heading becomes an h2 there, styled the same
// (all-posts.css), so the page has one h1 (SEO audit 2026-12-23, F4).
if ( 'disabled' !== get_post_meta( get_queried_object_id(), 'site-post-title', true ) ) {
	add_filter(
		'render_block_core/heading',
		static function ( $html, $block ) {
			if ( 1 !== (int) ( $block['attrs']['level'] ?? 0 ) ) {
				return $html;
			}
			return preg_replace( array( '#^(\s*)<h1\b#', '#</h1>(\s*)$#' ), array( '$1<h2', '</h2>$1' ), $html );
		},
		10,
		2
	);
}

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<main id="main" class="site-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<?php if ( 'disabled' !== get_post_meta( get_the_ID(), 'site-post-title', true ) ) : // The page's own "Disable Title" setting. ?>
						<header class="entry-header">
							<?php the_title( '<h1 class="entry-title" itemprop="headline">', '</h1>' ); ?>
						</header>
					<?php endif; ?>
					<div class="entry-content clear lin-all-posts" itemprop="text">
						<?php the_content(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
<?php
lin_get_footer();
