<?php
/**
 * News (/all-posts/, the Posts page) and the post archives (category, author,
 * date), drawn by lin instead of Astra's index.php and archive.php.
 *
 * Off until switched on, per view:
 *   news      the Posts page (Settings > Reading), today page 4029
 *   archives  category, author and date archives of posts
 * The option `lin_blog_lists` lists the views that are on. It is set only by
 * migrations/2026-12-22-news.php (news) and migrations/2026-12-22-post-archives.php
 * (archives), each with a dry run and a rollback.
 *
 * Preview on staging and local hosts (never production):
 *   ?lin_news=1   this request uses lin, whatever the option says
 *   ?lin_news=0   this request uses Astra, whatever the option says
 *
 * There is deliberately no home.php or archive.php in the theme: WordPress
 * would pick those for every visitor the moment they deploy. The template is
 * templates/news.php, chosen by the template_include filter below.
 *
 * Looks 1:1 like Astra's "classic" blog list with this site's settings. The
 * cards and pagination use lin classes and assets/css/news.css only; the shell
 * (#primary, .site-main, the container) is still Astra's, as on every lin page.
 *
 * Snippet #77 prints the News page's hidden H1 on astra_primary_content_top.
 * templates/news.php doesn't fire that hook (nothing else uses it here), and
 * prints the same H1 itself, so it shows once whichever template runs.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/site.php';

const LIN_NEWS_OPTION = 'lin_blog_lists';

/**
 * Which lin view this request is: 'news', 'archives' or ''.
 *
 * @return string
 */
function lin_news_view() {
	if ( is_home() && ! is_front_page() ) {
		return 'news';
	}
	if ( is_category() || is_author() || is_date() ) {
		$type = get_query_var( 'post_type' );
		if ( '' === $type || 'post' === $type || array( 'post' ) === $type ) {
			return 'archives';
		}
	}
	return '';
}

/**
 * Whether this host may use the ?lin_news preview. Same allow-list as
 * lin_header_on(): never production, so a new live domain is off by default.
 *
 * @return bool
 */
function lin_news_test_host() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return 'production' !== wp_get_environment_type()
		&& (bool) preg_match( '/^(localhost|127\.0\.0\.1)$|\.(test|localhost)$|(^|[.-])staging[.-]|\.wpcomstaging\.com$/', $host );
}

/**
 * The ?lin_news preview for this request: '1', '0', or '' for none.
 *
 * Infinite Scroll loads more posts in a separate request; it follows the
 * preview of the page it was loaded from.
 *
 * @return string
 */
function lin_news_preview() {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET['lin_news'] ) && in_array( $_GET['lin_news'], array( '0', '1' ), true ) ) {
		return (string) $_GET['lin_news'];
	}
	if ( isset( $_GET['infinity'] ) && preg_match( '/[?&]lin_news=([01])(&|#|$)/', (string) wp_get_referer(), $m ) ) {
		return $m[1];
	}
	// phpcs:enable
	return '';
}

/**
 * Whether a view is drawn by lin on this request.
 *
 * @param string $view 'news' or 'archives'; '' for the current request's view.
 * @return bool
 */
function lin_news_on( $view = '' ) {
	$view = '' === $view ? lin_news_view() : $view;
	if ( '' === $view ) {
		return false;
	}
	$preview = lin_news_preview();
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( $view, (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'template_include',
	static function ( $template ) {
		if ( ! lin_news_on() ) {
			return $template;
		}
		$lin = locate_template( 'templates/news.php' );
		return $lin ? $lin : $template;
	},
	99
);

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_news_on() ) {
			$classes[] = 'lin-news';
			$classes[] = 'lin-news-' . lin_news_view();
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$file = '/assets/css/news.css';
		if ( ! lin_news_on() || ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-news',
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	30
);

/**
 * Jetpack Infinite Scroll (on for this site; Astra registers it) appends the
 * next page with the theme's render callback. Where lin draws the list, append
 * lin cards; everywhere else keep the callback that was there. Its fixed footer
 * strip is turned off.
 */
add_action(
	'after_setup_theme',
	static function () {
		$support = get_theme_support( 'infinite-scroll' );
		if ( ! is_array( $support ) || empty( $support[0] ) || ! is_array( $support[0] ) ) {
			return;
		}
		$args     = $support[0];
		$previous = isset( $args['render'] ) ? $args['render'] : null;

		// No Infinite Scroll footer strip ("Proudly powered by WordPress", fixed
		// to the bottom of the screen on archives, under the phone tab bar). The
		// site footer is already there. Phone audit 2026-12-23 M3.
		$args['footer'] = false;

		$args['render'] = static function () use ( $previous ) {
			if ( ! lin_news_on() ) {
				if ( is_callable( $previous ) ) {
					call_user_func( $previous );
				}
				return;
			}
			while ( have_posts() ) {
				the_post();
				lin_news_card();
			}
		};
		add_theme_support( 'infinite-scroll', $args );
	},
	99
);

/**
 * The News page's heading. Hidden, as snippet #77's was: screen readers and
 * search engines get it, the page looks as before.
 *
 * @return string
 */
function lin_news_heading() {
	$town = lin_site( 'town' );
	/* translators: %s: town name. */
	$text = $town ? sprintf( __( '%s news and stories', 'lin' ), $town ) : get_the_title( (int) get_option( 'page_for_posts' ) );
	return (string) apply_filters( 'lin_news_heading', $text );
}

/**
 * No "[…]" after a cut excerpt: the card has its own Read More link.
 *
 * @return string
 */
function lin_news_excerpt_more() {
	return '';
}

/**
 * One post card, for the current post in the loop.
 *
 * Same parts, order and words as Astra's classic list with this site's
 * settings: photo (if any), title, "Leave a Comment / Category / Author",
 * excerpt, "Read More »".
 */
function lin_news_card() {
	$classes = array_filter(
		get_post_class( 'lin-news-card' ),
		static function ( $name ) {
			return 0 !== strpos( $name, 'ast-' ); // Astra's own card classes bring Astra's card CSS.
		}
	);
	$meta = array();
	if ( ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
		ob_start();
		comments_popup_link( __( 'Leave a Comment', 'lin' ), __( '1 Comment', 'lin' ), __( '% Comments', 'lin' ) );
		$meta[] = ob_get_clean();
	}
	$categories = get_the_category_list( ', ' );
	if ( $categories ) {
		$meta[] = $categories;
	}
	$meta[] = sprintf(
		'<span itemprop="author" itemscope itemtype="https://schema.org/Person"><a href="%1$s" rel="author" itemprop="url" title="%2$s"><span itemprop="name">%3$s</span></a></span>',
		esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
		/* translators: %s: author name. */
		esc_attr( sprintf( __( 'View all posts by %s', 'lin' ), get_the_author() ) ),
		esc_html( get_the_author() )
	);
	?>
	<article id="post-<?php the_ID(); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" itemtype="https://schema.org/CreativeWork" itemscope="itemscope">
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="lin-news-card__photo" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail( 'large' ); ?></a>
		<?php endif; ?>
		<h2 class="lin-news-card__title" itemprop="headline"><a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a></h2>
		<div class="lin-news-card__meta"><?php echo implode( ' / ', $meta ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaping core functions above. ?></div>
		<div class="lin-news-card__excerpt">
			<?php
			add_filter( 'excerpt_more', 'lin_news_excerpt_more', 99 );
			the_excerpt();
			remove_filter( 'excerpt_more', 'lin_news_excerpt_more', 99 );
			?>
		</div>
		<p class="lin-news-card__more"><a href="<?php the_permalink(); ?>"><?php the_title( '<span class="screen-reader-text">', '</span>' ); ?> <?php esc_html_e( 'Read More »', 'lin' ); ?></a></p>
	</article>
	<?php
}

/**
 * Numbered pages under the list, or nothing when there is one page.
 */
function lin_news_pagination() {
	$links = get_the_posts_pagination(
		array(
			'prev_text'          => '<span aria-hidden="true">&larr;</span> ' . esc_html__( 'Previous', 'lin' ),
			'next_text'          => esc_html__( 'Next', 'lin' ) . ' <span aria-hidden="true">&rarr;</span>',
			'screen_reader_text' => __( 'Post pagination', 'lin' ),
			'class'              => 'lin-news-pagination__nav',
		)
	);
	if ( '' !== $links ) {
		echo '<div class="lin-news-pagination">' . $links . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core markup.
	}
}

/**
 * The archive's heading block, as Astra prints it with this site's settings:
 * the title, the term's description if it has one, and for an author their
 * picture and bio.
 */
function lin_news_archive_header() {
	if ( is_author() ) {
		$author = get_queried_object();
		$bio    = get_the_author_meta( 'description', $author->ID );
		?>
		<section class="lin-news-archive lin-news-archive--author">
			<div class="lin-news-archive__bio">
				<h1 class="lin-news-archive__title"><?php echo esc_html( $author->display_name ); ?></h1>
				<?php if ( $bio ) : ?>
					<p><?php echo wp_kses_post( $bio ); ?></p>
				<?php endif; ?>
			</div>
			<div class="lin-news-archive__avatar"><?php echo get_avatar( $author->ID, 120 ); ?></div>
		</section>
		<?php
		return;
	}
	// The archive's name without "Category:", "Month:" and the like.
	add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	$title = get_the_archive_title();
	remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	$description = get_the_archive_description();
	?>
	<section class="lin-news-archive">
		<h1 class="lin-news-archive__title"><?php echo wp_kses_post( $title ); ?></h1>
		<?php echo $description ? wp_kses_post( wpautop( $description ) ) : ''; ?>
	</section>
	<?php
}
