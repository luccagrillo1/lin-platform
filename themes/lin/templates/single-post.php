<?php
/**
 * A single blog post: title, the line under it, the post, previous / next
 * links and comments.
 *
 * Not a page template (no "Template Name"), and not named single.php on
 * purpose: inc/posts.php picks this file only when "single" is in the
 * `lin_blog_lists` option, or with ?lin_single=1 on a staging or local host.
 * See inc/posts.php.
 *
 * The markup is Astra's single.php with this site's settings (layout 1, the
 * featured image above the title, no sidebar), so Astra's CSS and Code
 * Snippets #46 and #64 style it as before. Header, breadcrumb bar and footer
 * still come from Astra (plan §8, step 2).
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
				$lin_thumb = '';
				if ( has_post_thumbnail() && ! post_password_required() && wp_get_attachment_image_src( get_post_thumbnail_id() ) ) {
					$lin_thumb = get_the_post_thumbnail( null, 'large' );
				}
				$lin_meta = lin_post_meta();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ast-article-single' ); ?> itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
					<div class="ast-post-format-<?php echo $lin_thumb ? '' : ' ast-no-thumb'; ?> single-layout-1">
						<header class="entry-header<?php echo $lin_thumb ? '' : ' ast-no-thumbnail'; ?><?php echo $lin_meta ? '' : ' ast-no-meta'; ?>">
							<?php
							if ( $lin_thumb ) {
								echo '<div class="post-thumb-img-content post-thumb">' . $lin_thumb . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core markup.
							}
							?>
							<h1 class="entry-title" itemprop="headline"><?php the_title(); ?></h1><?php echo $lin_meta; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lin_post_meta(). ?>
						</header><!-- .entry-header -->
						<div class="entry-content clear"<?php echo has_blocks() ? ' data-ast-blocks-layout="true"' : ''; ?> itemprop="text">
							<?php
							the_content();
							wp_link_pages(
								array(
									'before'      => '<div class="page-links">' . esc_html__( 'Pages:', 'lin' ),
									'after'       => '</div>',
									'link_before' => '<span class="page-link">',
									'link_after'  => '</span>',
								)
							);
							?>
						</div><!-- .entry-content .clear -->
					</div>
				</article><!-- #post-## -->
				<?php
				lin_post_navigation();
				if ( comments_open() || get_comments_number() ) {
					comments_template( '/templates/comments-post.php' );
				}
			endwhile;
			?>
		</main><!-- #main -->
	</div><!-- #primary -->
<?php
lin_get_footer();
