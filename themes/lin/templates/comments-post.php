<?php
/**
 * Comments under a lin single post: the count, the list and the form.
 *
 * Asked for by name from templates/single-post.php
 * (comments_template( '/templates/comments-post.php' )). Not named
 * comments.php on purpose: single listings show their reviews with the
 * theme's comments.php, which is still Astra's, and must keep it until they
 * move (plugins/lis-directory/templates/single-listing.php).
 *
 * Astra's comments.php markup with this site's settings (form below the
 * list, comments area on). See inc/posts.php.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area comment-form-position-below ">
	<?php if ( have_comments() ) : ?>
		<h3 class="comments-title">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of comments, 2: post title. */
					_nx( '%1$s thought on &ldquo;%2$s&rdquo;', '%1$s thoughts on &ldquo;%2$s&rdquo;', get_comments_number(), 'comments title', 'lin' ),
					number_format_i18n( get_comments_number() ),
					get_the_title()
				)
			);
			?>
		</h3>
		<?php
		$lin_comment_pages = get_comment_pages_count() > 1 && get_option( 'page_comments' );
		$lin_comment_nav   = static function ( $id ) {
			?>
			<nav id="<?php echo esc_attr( $id ); ?>" class="navigation comment-navigation" aria-label="<?php esc_attr_e( 'Comments Navigation', 'lin' ); ?>">
				<h3 class="screen-reader-text"><?php esc_html_e( 'Newer Comments', 'lin' ); ?></h3>
				<div class="nav-links">
					<div class="nav-previous"><?php previous_comments_link( __( 'Older Comments', 'lin' ) ); ?></div>
					<div class="nav-next"><?php next_comments_link( __( 'Newer Comments', 'lin' ) ); ?></div>
				</div><!-- .nav-links -->
			</nav>
			<?php
		};
		if ( $lin_comment_pages ) {
			$lin_comment_nav( 'comment-nav-above' );
		}
		?>
		<ol class="ast-comment-list">
			<?php
			wp_list_comments(
				array(
					'callback' => 'lin_comment',
					'style'    => 'ol',
				)
			);
			?>
		</ol><!-- .ast-comment-list -->
		<?php
		if ( $lin_comment_pages ) {
			$lin_comment_nav( 'comment-nav-below' );
		}
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'lin' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</div><!-- #comments -->
