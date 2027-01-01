<?php
/**
 * Single business listings (post type lis_listing), with lin's reviews file
 * instead of Astra's comments.php.
 *
 * The page itself is the LIS Directory plugin's templates/single-listing.php
 * (routed by plugins/lis-directory/includes/listings-template.php). It calls
 * get_header(), get_footer() and comments_template() and nothing else from
 * the theme. The header and footer are their own switch (inc/header-footer.php),
 * so what this file takes over is the rest:
 *   - the Reviews section: comments_template() loads templates/comments-listing.php
 *     (Astra's comments.php markup, the same hooks) instead of Astra's file;
 *   - the review form fields, as Astra's filter prints them (priority 9, so
 *     while Astra is the parent its own filter writes the same thing after);
 *   - assets/css/single-listing.css: the Astra and Code Snippets rules the
 *     page relies on, scoped to body.lin-listing, so the look stays when
 *     Astra's CSS and those snippets go.
 * Real-estate listings (templates/single-real-estate.php) are not touched.
 *
 * Off until switched on, as view "listing" in the same option as News
 * (`lin_blog_lists`, see inc/news.php), set only by
 * migrations/2026-12-22-single-listings.php (dry run, apply, rollback).
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_listing=1 / ?lin_listing=0   a listing with lin / with Astra
 *
 * There is deliberately no single-lis_listing.php or comments.php in the
 * theme: the plugin's locate_template() and WordPress would use them for
 * every visitor as soon as they deploy.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';
require_once __DIR__ . '/posts.php'; // lin_comment(), the review list's callback.

/**
 * Whether this request is a single business listing (not real estate).
 *
 * @return bool
 */
function lin_listing_view() {
	if ( ! is_singular( 'lis_listing' ) ) {
		return false;
	}
	return ! ( function_exists( 'lis_directory_is_real_estate_listing' ) && lis_directory_is_real_estate_listing( get_queried_object_id() ) );
}

/**
 * The ?lin_listing preview for this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @return string
 */
function lin_listing_preview() {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET['lin_listing'] ) && in_array( $_GET['lin_listing'], array( '0', '1' ), true ) ) {
		return (string) $_GET['lin_listing']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether this request is a single listing drawn with lin's parts.
 *
 * @return bool
 */
function lin_listing_on() {
	if ( ! lin_listing_view() ) {
		return false;
	}
	$preview = lin_listing_preview();
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( 'listing', (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

/*
 * The Reviews section. Priority 20, after WooCommerce's loader (10, products
 * only). Only the main listing's own comments_template() call reaches this.
 */
add_filter(
	'comments_template',
	static function ( $template ) {
		if ( ! lin_listing_on() || get_queried_object_id() !== get_the_ID() ) {
			return $template;
		}
		$lin = locate_template( 'templates/comments-listing.php' );
		return $lin ? $lin : $template;
	},
	20
);

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_listing_on() ) {
			$classes[] = 'lin-listing';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_listing_on() ) {
			return;
		}
		$file = '/assets/css/single-listing.css';
		if ( ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		// After the plugin's CSS while it loads; still loads without it. Astra's
		// prints first anyway (priority 1), so it needs no dependency.
		$deps = wp_style_is( 'lis-directory-listings', 'registered' ) ? array( 'lis-directory-listings' ) : array();
		wp_enqueue_style(
			'lin-single-listing',
			get_stylesheet_directory_uri() . $file,
			$deps,
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	30
);

/*
 * The review form's name, email and website fields, as Astra's
 * astra_comment_form_default_fields_markup() prints them on every post type
 * (its comment_form_defaults filter is for posts only, so the rest of the form
 * is WordPress's, relabelled by the plugin). Jetpack Comments replaces the
 * form for visitors today; these show where it doesn't. Priority 9: Astra's
 * filter (10) writes the same fields after it while Astra is the parent.
 */
add_filter(
	'comment_form_default_fields',
	static function ( $fields ) {
		if ( ! lin_listing_on() ) {
			return $fields;
		}
		$commenter = wp_get_current_commenter();
		$req       = (bool) get_option( 'require_name_email' );
		$aria_req  = $req ? " aria-required='true'" : '';
		$col       = 'ast-grid-common-col ast-width-lg-33 ast-width-md-4 ast-float';
		$labels    = array(
			'author' => __( 'Name', 'lin' ) . ( $req ? '*' : '' ),
			'email'  => __( 'Email', 'lin' ) . ( $req ? '*' : '' ),
			'url'    => __( 'Website', 'lin' ),
		);

		$fields['author'] = '<div class="ast-comment-formwrap ast-row"><p class="comment-form-author ' . $col . '"><label for="author" class="screen-reader-text">' . esc_html( $labels['author'] ) . '</label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" placeholder="' . esc_attr( $labels['author'] ) . '" size="30"' . $aria_req . ' autocomplete="name" /></p>';
		$fields['email']  = '<p class="comment-form-email ' . $col . '"><label for="email" class="screen-reader-text">' . esc_html( $labels['email'] ) . '</label><input id="email" name="email" type="text" value="' . esc_attr( $commenter['comment_author_email'] ) . '" placeholder="' . esc_attr( $labels['email'] ) . '" size="30"' . $aria_req . ' autocomplete="email" /></p>';
		$fields['url']    = '<p class="comment-form-url ' . $col . '"><label for="url" class="screen-reader-text">' . esc_html( $labels['url'] ) . '</label><input id="url" name="url" type="text" value="' . esc_url( $commenter['comment_author_url'] ) . '" placeholder="' . esc_attr( $labels['url'] ) . '" size="30" autocomplete="url" /></p></div>';
		return $fields;
	},
	9
);
