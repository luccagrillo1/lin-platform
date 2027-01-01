<?php
/**
 * Single blog posts, their comments, and the 404 page, drawn by lin instead of
 * Astra's single.php, comments.php and 404.php.
 *
 * Off until switched on, per view, in the same option as News (`lin_blog_lists`,
 * see inc/news.php):
 *   single  a single post (post type "post" only; listings, events, jobs and
 *           pages are untouched)
 *   404     the "page not found" page
 * Set only by migrations/2026-12-22-single-posts.php (single) and
 * migrations/2026-12-22-404.php (404), each with a dry run and a rollback.
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_single=1 / ?lin_single=0   a single post with lin / with Astra
 *   ?lin_404=1    / ?lin_404=0      a 404 with lin / with Astra
 *
 * There is deliberately no single.php, 404.php or comments.php in the theme:
 * WordPress would use them for every visitor as soon as they deploy, and
 * single listings show their reviews with the theme's comments.php
 * (plugins/lis-directory/templates/single-listing.php). The templates are
 * templates/single-post.php, templates/404.php and templates/comments-post.php;
 * WordPress's template hierarchy only looks for single.php, 404.php and
 * comments.php in the theme's root folder, so it never picks these up by
 * itself. The template_include filter below chooses the first two, and
 * templates/single-post.php asks for the comments file by name. Listings keep
 * calling comments_template() without a name, which still finds Astra's.
 *
 * Looks 1:1 like Astra with this site's settings. The markup is Astra's (same
 * elements and classes), so Astra's CSS and Code Snippets #46 and #64 keep
 * styling it exactly as today. assets/css/single-post.css carries #46's
 * single-post rules and #64's CSS, and lin_post_meta() drops the author on
 * Brief posts as #64 does, so the look stays when those snippets are retired.
 * The shell (header, breadcrumb bar, container, footer) is still Astra's.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Which lin view of this file this request is: 'single', '404' or ''.
 *
 * @return string
 */
function lin_posts_view() {
	if ( is_404() ) {
		return '404';
	}
	if ( is_singular( 'post' ) ) {
		return 'single';
	}
	return '';
}

/**
 * The preview flag for a view on this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @param string $view 'single' or '404'.
 * @return string
 */
function lin_posts_preview( $view ) {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	$key = '404' === $view ? 'lin_404' : 'lin_single';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET[ $key ] ) && in_array( $_GET[ $key ], array( '0', '1' ), true ) ) {
		return (string) $_GET[ $key ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether a view is drawn by lin on this request.
 *
 * @param string $view 'single' or '404'; '' for the current request's view.
 * @return bool
 */
function lin_posts_on( $view = '' ) {
	$current = lin_posts_view();
	$view    = '' === $view ? $current : $view;
	if ( '' === $view || $view !== $current ) {
		return false;
	}
	$preview = lin_posts_preview( $view );
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( $view, (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'template_include',
	static function ( $template ) {
		$view = lin_posts_view();
		if ( '' === $view || ! lin_posts_on( $view ) ) {
			return $template;
		}
		$lin = locate_template( 'single' === $view ? 'templates/single-post.php' : 'templates/404.php' );
		return $lin ? $lin : $template;
	},
	99
);

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_posts_on() ) {
			$classes[] = 'single' === lin_posts_view() ? 'lin-single' : 'lin-404';
			if ( lin_is_brief_post() ) {
				$classes[] = 'lin-brief-post';
			}
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_posts_on() ) {
			return;
		}
		$name = 'single' === lin_posts_view() ? 'single-post' : '404';
		$file = '/assets/css/' . $name . '.css';
		$css  = file_exists( get_stylesheet_directory() . $file ) ? (string) file_get_contents( get_stylesheet_directory() . $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
		// A file with only its comment (404.css today) isn't worth a request.
		if ( false === strpos( $css, '{' ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-' . $name,
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	30
);

/**
 * The category whose posts hide their author (Code Snippet #64 does the same
 * for Astra): the weekly Brief. Its slug is "<town> brief", e.g.
 * "sandpoint-brief"; filter `lin_brief_category` to change it.
 *
 * @return string Category slug, or '' for none.
 */
function lin_brief_category() {
	$town = (string) lin_site( 'town' );
	return (string) apply_filters( 'lin_brief_category', '' !== $town ? sanitize_title( $town . ' brief' ) : '' );
}

/**
 * Whether the current request is a single Brief post.
 *
 * @return bool
 */
function lin_is_brief_post() {
	$slug = lin_brief_category();
	return '' !== $slug && is_singular( 'post' ) && has_category( $slug, get_queried_object_id() );
}

/**
 * The parts of the line under a post's title, in order. This site's Astra
 * setting is comments, category, author; Brief posts leave out the author.
 *
 * @return string[] Any of 'comments', 'category', 'author'.
 */
function lin_post_meta_items() {
	$items = array( 'comments', 'category', 'author' );
	if ( lin_is_brief_post() ) {
		$items = array_values( array_diff( $items, array( 'author' ) ) );
	}
	return (array) apply_filters( 'lin_post_meta_items', $items );
}

/**
 * The line under a post's title ("1 Comment / LIS Up / By Chad Inman"), as
 * Astra prints it. Empty when it has nothing to show.
 *
 * @return string HTML.
 */
function lin_post_meta() {
	$parts = array();
	foreach ( lin_post_meta_items() as $item ) {
		if ( 'comments' === $item && ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
			ob_start();
			comments_popup_link( __( 'Leave a Comment', 'lin' ), __( '1 Comment', 'lin' ), __( '% Comments', 'lin' ) );
			$parts[] = "<span class=\"comments-link\">\n\t\t\t\t" . ob_get_clean() . "\t\t\t</span>\n\n\t\t\t";
		} elseif ( 'category' === $item ) {
			$links = array();
			foreach ( (array) get_the_terms( get_the_ID(), 'category' ) as $term ) {
				if ( $term instanceof WP_Term ) {
					$url = get_term_link( $term );
					if ( ! is_wp_error( $url ) ) {
						$links[] = '<a href="' . esc_url( $url ) . '" class="">' . esc_html( $term->name ) . '</a>';
					}
				}
			}
			if ( $links ) {
				$parts[] = '<span class="ast-terms-link">' . implode( ', ', $links ) . '</span>';
			}
		} elseif ( 'author' === $item ) {
			$parts[] = esc_html__( 'By ', 'lin' ) . sprintf(
				'<span class="posted-by vcard author" itemtype="https://schema.org/Person" itemscope="itemscope" itemprop="author"><a title="%1$s" href="%2$s" rel="author" class="url fn n" itemprop="url"><span class="author-name" itemprop="name">%3$s</span></a></span>',
				/* translators: %s: author name. */
				esc_attr( sprintf( __( 'View all posts by %s', 'lin' ), get_the_author() ) ),
				esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
				esc_html( get_the_author() )
			);
		}
	}
	return $parts ? '<div class="entry-meta">' . implode( ' / ', $parts ) . '</div>' : '';
}

/**
 * Previous / next post links under the post, as Astra prints them.
 */
function lin_post_navigation() {
	$title = static function ( $output, $format, $link, $post ) {
		if ( $post instanceof WP_Post && '' !== $post->post_title ) {
			$output = str_replace( 'href="', 'title="' . esc_attr( $post->post_title ) . '" href="', $output );
		}
		return $output;
	};
	add_filter( 'previous_post_link', $title, 10, 4 );
	add_filter( 'next_post_link', $title, 10, 4 );
	the_post_navigation(
		array(
			'prev_text'  => '<span class="ast-left-arrow" aria-hidden="true">&larr;</span> ' . esc_html__( 'Previous Post', 'lin' ),
			'next_text'  => esc_html__( 'Next Post', 'lin' ) . ' <span class="ast-right-arrow" aria-hidden="true">&rarr;</span>',
			'aria_label' => __( 'Posts', 'lin' ),
		)
	);
	remove_filter( 'previous_post_link', $title, 10 );
	remove_filter( 'next_post_link', $title, 10 );
}

/**
 * One comment in the list (wp_list_comments callback), Astra's markup.
 *
 * @param WP_Comment $comment The comment.
 * @param array      $args    wp_list_comments() arguments.
 * @param int        $depth   Nesting level.
 */
function lin_comment( $comment, $args, $depth ) {
	if ( in_array( $comment->comment_type, array( 'pingback', 'trackback' ), true ) ) {
		?>
		<li <?php comment_class(); ?> id="comment-<?php comment_ID(); ?>">
			<p><?php esc_html_e( 'Pingback:', 'lin' ); ?> <?php comment_author_link(); ?> <?php edit_comment_link( __( '(Edit)', 'lin' ), '<span class="edit-link">', '</span>' ); ?></p>
		</li>
		<?php
		return;
	}
	$post = get_post();
	?>
	<li <?php comment_class(); ?> id="li-comment-<?php comment_ID(); ?>">
		<article id="comment-<?php comment_ID(); ?>" class="ast-comment">
			<div class='ast-comment-info'>
				<div class='ast-comment-avatar-wrap'><?php echo get_avatar( $comment, 50 ); ?></div>
				<?php
				printf(
					'<header class="ast-comment-meta ast-row ast-comment-author capitalize"><div class="ast-comment-cite-wrap"><cite><b class="fn">%1$s</b> %2$s</cite></div><div class="ast-comment-time"><span class="timendate"><a href="%3$s"><time datetime="%4$s">%5$s</time></a></span></div></header>',
					get_comment_author_link( $comment ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core markup.
					( $post && (int) $comment->user_id === (int) $post->post_author ) ? '<span class="ast-highlight-text ast-cmt-post-author"></span>' : '',
					esc_url( get_comment_link( $comment ) ),
					esc_attr( get_comment_time( 'c' ) ),
					/* translators: 1: date, 2: time. */
					esc_html( sprintf( __( '%1$s at %2$s', 'lin' ), get_comment_date( '', $comment ), get_comment_time() ) )
				);
				?>
			</div>
			<section class="ast-comment-content comment ">
				<?php comment_text(); ?>
				<div class="ast-comment-edit-reply-wrap">
					<?php
					edit_comment_link( __( 'Edit', 'lin' ), '<span class="ast-edit-link">', '</span>' );
					comment_reply_link(
						array_merge(
							$args,
							array(
								'reply_text' => __( 'Reply', 'lin' ),
								'add_below'  => 'comment',
								'depth'      => $depth,
								'max_depth'  => $args['max_depth'],
								'before'     => '<span class="ast-reply-link">',
								'after'      => '</span>',
							)
						)
					);
					?>
				</div>
				<?php if ( '0' === (string) $comment->comment_approved ) : ?>
					<p class="ast-highlight-text comment-awaiting-moderation"><?php esc_html_e( 'Your comment is awaiting moderation.', 'lin' ); ?></p>
				<?php endif; ?>
			</section> <!-- .ast-comment-content -->
		</article><!-- #comment-## -->
	<?php
	// wp_list_comments() closes the <li>.
}

/*
 * The comment form on lin single posts: the same words, ids and fields Astra
 * sets on posts. Priority 9, before Astra's own filter (10) and Jetpack's, so
 * while Astra is the parent nothing changes; it keeps the form the same after.
 */
add_filter(
	'comment_form_defaults',
	static function ( $args ) {
		if ( ! lin_posts_on( 'single' ) ) {
			return $args;
		}
		$message                   = __( 'Type here..', 'lin' );
		$args['id_form']           = 'ast-commentform';
		$args['title_reply']       = __( 'Leave a Comment', 'lin' );
		$args['cancel_reply_link'] = __( 'Cancel Reply', 'lin' );
		$args['label_submit']      = __( 'Post Comment &raquo;', 'lin' );
		$args['comment_field']     = '<div class="ast-row comment-textarea"><fieldset class="comment-form-comment"><legend class ="comment-form-legend"></legend><div class="comment-form-textarea ast-grid-common-col"><label for="comment" class="screen-reader-text">' . esc_html( $message ) . '</label><textarea id="comment" name="comment" placeholder="' . esc_attr( $message ) . '" cols="45" rows="8" aria-required="true"></textarea></div></fieldset></div>';
		return $args;
	},
	9
);

add_filter(
	'comment_form_default_fields',
	static function ( $fields ) {
		if ( ! lin_posts_on( 'single' ) ) {
			return $fields;
		}
		$commenter = wp_get_current_commenter();
		$req       = (bool) get_option( 'require_name_email' );
		$aria_req  = $req ? " aria-required='true'" : '';
		$labels    = array(
			'author' => __( 'Name', 'lin' ) . ( $req ? '*' : '' ),
			'email'  => __( 'Email', 'lin' ) . ( $req ? '*' : '' ),
			'url'    => __( 'Website', 'lin' ),
		);

		$fields['author'] = '<div class="ast-comment-formwrap ast-row"><p class="comment-form-author ast-grid-common-col ast-width-lg-33 ast-width-md-4 ast-float"><label for="author" class="screen-reader-text">' . esc_html( $labels['author'] ) . '</label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" placeholder="' . esc_attr( $labels['author'] ) . '" size="30"' . $aria_req . ' autocomplete="name" /></p>';
		$fields['email']  = '<p class="comment-form-email ast-grid-common-col ast-width-lg-33 ast-width-md-4 ast-float"><label for="email" class="screen-reader-text">' . esc_html( $labels['email'] ) . '</label><input id="email" name="email" type="text" value="' . esc_attr( $commenter['comment_author_email'] ) . '" placeholder="' . esc_attr( $labels['email'] ) . '" size="30"' . $aria_req . ' autocomplete="email" /></p>';
		$fields['url']    = '<p class="comment-form-url ast-grid-common-col ast-width-lg-33 ast-width-md-4 ast-float"><label for="url" class="screen-reader-text">' . esc_html( $labels['url'] ) . '</label><input id="url" name="url" type="text" value="' . esc_url( $commenter['comment_author_url'] ) . '" placeholder="' . esc_attr( $labels['url'] ) . '" size="30" autocomplete="url" /></p></div>';
		return $fields;
	},
	9
);

/**
 * The search form on the 404 page, as Astra draws it there: a field with a
 * search icon button. Unlike Astra's copy, the field can be reached with the
 * Tab key and its label points at it (Astra prints tabindex="-1" and a label
 * for an id the field doesn't have). Nothing visible changes.
 */
function lin_404_search_form() {
	?>
	<div class="widget widget_search"><form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label for="lin-404-search-field">
			<span class="screen-reader-text"><?php esc_html_e( 'Search for:', 'lin' ); ?></span>
			<input type="search" id="lin-404-search-field" class="search-field" placeholder="<?php esc_attr_e( 'Search...', 'lin' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
			<button class="search-submit ast-search-submit" aria-label="<?php esc_attr_e( 'Search Submit', 'lin' ); ?>">
				<span hidden><?php esc_html_e( 'Search', 'lin' ); ?></span>
				<i><span class="ast-icon icon-search"><svg enable-background="new -888 480 142 142" version="1.1" viewBox="-893 477 142 142" x="0px" xml:space="preserve" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns="http://www.w3.org/2000/svg" y="0px" aria-hidden="true" focusable="false"><path d="M-787.4,568.7h-6.3l-2.4-2.4c7.9-8.7,12.6-20.5,12.6-33.1c0-28.4-22.9-51.3-51.3-51.3  c-28.4,0-51.3,22.9-51.3,51.3c0,28.4,22.9,51.3,51.3,51.3c12.6,0,24.4-4.7,33.1-12.6l2.4,2.4v6.3l39.4,39.4l11.8-11.8L-787.4,568.7  L-787.4,568.7z M-834.7,568.7c-19.7,0-35.5-15.8-35.5-35.5c0-19.7,15.8-35.5,35.5-35.5c19.7,0,35.5,15.8,35.5,35.5  C-799.3,553-815,568.7-834.7,568.7L-834.7,568.7z" /></svg></span></i>
			</button>
		</label>
		<input type="submit" class="search-submit" value="<?php esc_attr_e( 'Search', 'lin' ); ?>">
	</form></div>
	<?php
}
