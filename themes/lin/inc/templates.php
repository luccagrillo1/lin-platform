<?php
/**
 * Page-by-page migration plumbing.
 *
 * A migrated page uses a template from templates/. Its migration script sets
 * _wp_page_template to that file. Pages without one keep Astra's rendering.
 *
 * Page CSS lives in assets/css/<template>.css and loads only on pages that use
 * that template.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name of the lin template the current page uses, or '' if it uses none.
 *
 * @return string
 */
function lin_current_template() {
	if ( ! is_page() ) {
		return '';
	}
	$template = (string) get_page_template_slug( get_queried_object_id() );
	if ( ! preg_match( '#^templates/([a-z0-9-]+)\.php$#', $template, $m ) ) {
		return '';
	}
	return $m[1];
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$name = lin_current_template();
		$file = '/assets/css/' . $name . '.css';
		if ( '' === $name || ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		// Versioned by content: the CDN keeps old copies of an unchanged address.
		// No dependency on Astra's handle: it would drop this file once Astra is
		// gone, and while Astra runs its CSS prints first anyway (priority 1).
		wp_enqueue_style(
			'lin-' . $name,
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
		// Phone taps on every lin page: no gray flash, no double-tap wait, and a
		// long press doesn't select a button's label. Scoped so other pages keep
		// Astra's behavior until they move.
		wp_add_inline_style(
			'lin-' . $name,
			'.lin-page{-webkit-tap-highlight-color:transparent}'
			. '.lin-page :is(a,button,summary,label,[role="button"],input[type="submit"]){touch-action:manipulation}'
			. '.lin-page :is(button,.wp-block-button__link,[role="button"],input[type="submit"]){-webkit-user-select:none;user-select:none}'
		);
	},
	30
);

add_filter(
	'body_class',
	static function ( $classes ) {
		$name = lin_current_template();
		if ( '' !== $name ) {
			$classes[] = 'lin-page';
			$classes[] = 'lin-page-' . $name;
		}
		return $classes;
	}
);

/**
 * No Jetpack Carousel on lin pages. It hooks every core image that comes from
 * the media library and loads Swiper, a lightbox and a comment form, which the
 * old Spectra images never did. Galleries on other pages keep it.
 */
add_action(
	'wp',
	static function () {
		global $wp_filter;
		if ( '' === lin_current_template() || ! isset( $wp_filter['the_content'] ) ) {
			return;
		}
		foreach ( $wp_filter['the_content']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if ( is_array( $function ) && is_object( $function[0] ) && 'Jetpack_Carousel' === get_class( $function[0] ) ) {
					remove_filter( 'the_content', $function, $priority );
				}
			}
		}
	}
);

/**
 * Account tabs (shared block 4439): load assets/css/account-tabs.css on every
 * page that shows the block, also the ones still on Astra's template. The CSS
 * only styles .lin-account-tabs, so it does nothing until
 * migrations/2026-12-22-account-tabs.php swaps the block's Spectra buttons.
 */
function lin_account_tabs_style() {
	$file = '/assets/css/account-tabs.css';
	if ( ! is_singular() || ! file_exists( get_stylesheet_directory() . $file ) ) {
		return;
	}
	$post = get_post( get_queried_object_id() );
	if ( ! $post || false === strpos( $post->post_content, '<!-- wp:block {"ref":4439' ) ) {
		return;
	}
	wp_enqueue_style(
		'lin-account-tabs',
		get_stylesheet_directory_uri() . $file,
		array(),
		substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
	);
}
add_action( 'wp_enqueue_scripts', 'lin_account_tabs_style', 30 );
