<?php
/**
 * Reviews on a single business listing: the count, the list and the form.
 *
 * Loaded through the comments_template filter in inc/listings.php when the
 * plugin's single-listing.php calls comments_template(). Not named
 * comments.php on purpose (WordPress would use that everywhere at once).
 *
 * Astra 4.14.0's comments.php markup with this site's settings (form below
 * the list, comments area on, no outside container), and the same hooks, so
 * the plugin's star rating field (comment_form_before_fields), the stars in
 * each review (comment_text), Jetpack Comments and Akismet all work as today.
 * Each review is drawn by lin_comment() (inc/posts.php), Astra's markup.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area comment-form-position-below ">

	<?php do_action( 'astra_comments_before' ); ?>

	<?php if ( have_comments() ) : ?>
		<?php
		if ( function_exists( 'astra_markup_open' ) ) {
			astra_markup_open( 'comment-count-wrapper' );
		}
		$lin_title_tag = tag_escape( (string) apply_filters( 'astra_comment_title_tag', 'h3' ) );
		?>
		<<?php echo $lin_title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag_escape(). ?> class="comments-title">
			<?php
			echo esc_html(
				apply_filters(
					'astra_comment_form_title',
					sprintf(
						/* translators: 1: number of reviews, 2: listing name. */
						esc_html( _nx( '%1$s thought on &ldquo;%2$s&rdquo;', '%1$s thoughts on &ldquo;%2$s&rdquo;', get_comments_number(), 'comments title', 'lin' ) ),
						number_format_i18n( get_comments_number() ),
						get_the_title()
					)
				)
			);
			?>
		</<?php echo $lin_title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tag_escape(). ?>>
		<?php
		if ( function_exists( 'astra_markup_close' ) ) {
			astra_markup_close( 'comment-count-wrapper' );
		}
		$lin_review_pages = get_comment_pages_count() > 1 && get_option( 'page_comments' );
		$lin_review_nav   = static function ( $id ) {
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
		if ( $lin_review_pages ) {
			$lin_review_nav( 'comment-nav-above' );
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
		if ( $lin_review_pages ) {
			$lin_review_nav( 'comment-nav-below' );
		}
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'lin' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>

	<?php do_action( 'astra_comments_after' ); ?>

</div><!-- #comments -->

<?php do_action( 'astra_after_comments_module' ); ?>
