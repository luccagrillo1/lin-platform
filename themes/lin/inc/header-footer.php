<?php
/**
 * The site's own header, phone menu and footer (plan §8, step 2).
 *
 * Off unless lin_header_on() says so (option lin_header_enabled, or a preview); then Astra's header/footer builder output
 * is unhooked and template-parts/lin-*.php print instead. Menus stay WordPress
 * menus, in the same theme locations as today. The breadcrumb bar is Astra's
 * separate breadcrumb module, not the builder, and is left alone.
 *
 * Plugin code finds the header by these names, so the templates keep them.
 * Rename one only together with its plugin:
 *   #masthead, .site-branding, #ast-mobile-header, .astra-search-icon,
 *   .lis-m-search-btn      lis-directory site search (opens and places the box)
 *   .ast-header-account-wrap, .ast-header-account-link
 *                          lis-directory signed-in menu
 *   .site-header           Astra's own script, which stops with an error without it
 *   #ast-hf-mobile-menu    lis-directory extra phone menu links
 *   .ast-header-woo-cart, [data-cart-total]
 *                          "LIS UX fixes" snippet (hides an empty cart)
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/site.php';

/**
 * Whether this request gets the lin header and footer.
 *
 * On for everyone once the site's `lin_header_enabled` option is '1'
 * (set by migrations/2026-12-22-header-footer.php; absent means off, so a
 * deploy alone never turns it on). Production stays off until the option is
 * set there.
 *
 * On a test host (staging, local) ?lin_header=1 previews it and ?lin_header=0
 * previews Astra's header with the option on. Hosts are an allow-list, so the
 * preview never works on a live domain.
 *
 * @return bool
 */
function lin_header_on() {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}
	$on = '1' === (string) get_option( 'lin_header_enabled', '' );
	if ( ! lin_header_test_host() ) {
		return $on;
	}
	$ask = isset( $_GET['lin_header'] ) ? (string) $_GET['lin_header'] : ''; // phpcs:ignore WordPress.Security
	if ( '' === $ask && ( wp_doing_ajax() || isset( $_GET['wc-ajax'] ) ) ) { // phpcs:ignore WordPress.Security
		// WooCommerce refreshes the cart link from a page that has the header.
		$ask = preg_match( '/[?&]lin_header=([01])(&|$)/', (string) wp_get_referer(), $m ) ? $m[1] : '';
	}
	if ( '1' === $ask || '0' === $ask ) {
		$on = '1' === $ask;
	}
	return $on;
}

/**
 * Whether this site is a test copy (staging or local), where previews work.
 *
 * @return bool
 */
function lin_header_test_host() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return 'production' !== wp_get_environment_type()
		&& (bool) preg_match( '/^(localhost|127\.0\.0\.1)$|\.(test|localhost)$|(^|[.-])staging[.-]|\.wpcomstaging\.com$/', $host );
}

/**
 * Whether the header lies over the page's top photo (home, and pages set so).
 *
 * @return bool
 */
function lin_header_is_over() {
	$over = class_exists( 'Astra_Ext_Transparent_Header_Markup' )
		? (bool) Astra_Ext_Transparent_Header_Markup::is_transparent_header()
		: is_front_page();
	return (bool) apply_filters( 'lin_header_is_over', $over );
}

add_action(
	'wp',
	static function () {
		if ( is_admin() || ! lin_header_on() ) {
			return;
		}
		$id = is_singular() ? get_queried_object_id() : 0;
		remove_all_actions( 'astra_header' );
		remove_all_actions( 'astra_footer' );
		// Two pages switch the header and footer off in the page's own settings.
		if ( ! $id || 'disabled' !== get_post_meta( $id, 'ast-global-header-display', true ) ) {
			add_action(
				'astra_header',
				static function () {
					get_template_part( 'template-parts/lin-header' );
				}
			);
			add_action(
				'astra_footer',
				static function () {
					get_template_part( 'template-parts/lin-drawer' );
				},
				5
			);
		}
		if ( ! $id || 'disabled' !== get_post_meta( $id, 'footer-sml-layout', true ) ) {
			add_action(
				'astra_footer',
				static function () {
					get_template_part( 'template-parts/lin-footer' );
				}
			);
		}
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_header_on() ) {
			return;
		}
		$dir = get_stylesheet_directory();
		$url = get_stylesheet_directory_uri();
		$css = '/assets/css/header-footer.css';
		$js  = '/assets/js/header.js';
		wp_enqueue_style( 'lin-header-footer', $url . $css, array(), substr( md5_file( $dir . $css ), 0, 10 ) );
		if ( lin_site( 'photo' ) ) {
			wp_add_inline_style( 'lin-header-footer', '.lin-drawer,.lin-footer{--lin-photo:url("' . esc_url( lin_site( 'photo' ) ) . '")}' );
		}
		wp_enqueue_script(
			'lin-header',
			$url . $js,
			array(),
			substr( md5_file( $dir . $js ), 0, 10 ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	},
	31
);

add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		if ( lin_header_on() ) {
			$fragments['a.lin-header__cart-link'] = lin_header_cart_link();
		}
		return $fragments;
	}
);

/**
 * The cart link, or '' where WooCommerce isn't loaded.
 *
 * @return string
 */
function lin_header_cart_link() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}
	$count = (int) WC()->cart->get_cart_contents_count();
	/* translators: %d: number of items. */
	$label = $count ? sprintf( _n( 'View Shopping Cart, %d item', 'View Shopping Cart, %d items', $count, 'lin' ), $count ) : __( 'View Shopping Cart, empty', 'lin' );
	return '<a class="lin-header__cart-link" href="' . esc_url( wc_get_cart_url() ) . '" data-cart-total="' . $count . '" aria-label="' . esc_attr( $label ) . '">'
		. lin_icon( 'cart' ) . '</a>';
}

/**
 * The header's inline icons.
 *
 * @param string $name chevron, search, search-line, cart, menu or close.
 * @return string
 */
function lin_icon( $name ) {
	$icons = array(
		'chevron'     => '<svg viewBox="57 35.171 26 16.043" aria-hidden="true" focusable="false"><path d="M57.5 38.193l12.5 12.5 12.5-12.5-2.5-2.5-10 10-10-10z"/></svg>',
		'search'      => '<svg class="lin-icon-search" viewBox="-893 477 142 142" aria-hidden="true" focusable="false"><path d="M-787.4 568.7h-6.3l-2.4-2.4c7.9-8.7 12.6-20.5 12.6-33.1 0-28.4-22.9-51.3-51.3-51.3-28.4 0-51.3 22.9-51.3 51.3 0 28.4 22.9 51.3 51.3 51.3 12.6 0 24.4-4.7 33.1-12.6l2.4 2.4v6.3l39.4 39.4 11.8-11.8zm-47.3 0c-19.7 0-35.5-15.8-35.5-35.5 0-19.7 15.8-35.5 35.5-35.5 19.7 0 35.5 15.8 35.5 35.5 0 19.8-15.8 35.5-35.5 35.5z"/></svg>',
		'search-line' => '<svg class="lin-icon-search-line" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>',
		'cart'        => '<svg viewBox="826 837.5 140 121" aria-hidden="true" focusable="false"><path d="M878.8 943.6a10.2 10.2 0 1 1-20.3 0 10.2 10.2 0 0 1 20.3 0zM949.8 943.6a10.2 10.2 0 1 1-20.3 0 10.2 10.2 0 0 1 20.3 0zM960 857.3v40.6c0 1.3-.4 2.4-1.3 3.4s-1.9 1.5-3.2 1.7l-82.8 9.7c.7 3.2 1 5 1 5.6 0 .8-.6 2.5-1.9 5h73c1.4 0 2.6.5 3.6 1.5a4.9 4.9 0 0 1 0 7.2 4.9 4.9 0 0 1-3.6 1.5h-81.3a4.9 4.9 0 0 1-5-5.1c0-.6.2-1.4.6-2.5s.8-2 1.3-2.9l1.7-3.2 1.2-2.3-14-65.3h-16.2a4.9 4.9 0 0 1-3.6-1.5 4.9 4.9 0 0 1 0-7.1 4.9 4.9 0 0 1 3.6-1.5h20.3c.8 0 1.6.2 2.3.5s1.2.8 1.5 1.2c.4.5.7 1.1 1 1.9.3.8.5 1.5.6 2.1l.4 2.3.4 2.1h95.3c1.4 0 2.6.5 3.6 1.5a4.8 4.8 0 0 1 1.5 3.6z"/></svg>',
		'menu'        => '<svg viewBox="0 0 24 28" aria-hidden="true" focusable="false"><path d="M24 21v2c0 .5-.5 1-1 1H1c-.5 0-1-.5-1-1v-2c0-.5.5-1 1-1h22c.5 0 1 .5 1 1zm0-8v2c0 .5-.5 1-1 1H1c-.5 0-1-.5-1-1v-2c0-.5.5-1 1-1h22c.5 0 1 .5 1 1zm0-8v2c0 .5-.5 1-1 1H1c-.5 0-1-.5-1-1V5c0-.5.5-1 1-1h22c.5 0 1 .5 1 1z"/></svg>',
		'close'       => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5.3 6.7l5.3 5.3-5.3 5.3a1 1 0 0 0 1.4 1.4l5.3-5.3 5.3 5.3a1 1 0 0 0 1.4-1.4L13.4 12l5.3-5.3a1 1 0 0 0-1.4-1.4L12 10.6 6.7 5.3a1 1 0 0 0-1.4 1.4z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * The logo image. Decorative inside a link that already names the site.
 *
 * @param bool   $dark For dark backgrounds.
 * @param string $alt  Alt text.
 * @return string
 */
function lin_logo( $dark, $alt ) {
	$src = lin_site( $dark ? 'logo_dark' : 'logo' );
	if ( ! $src ) {
		return '<span class="lin-wordmark">' . esc_html( lin_site( 'name' ) ) . '</span>';
	}
	$size = lin_site( 'logo_width' ) && lin_site( 'logo_height' )
		? sprintf( ' width="%d" height="%d"', lin_site( 'logo_width' ), lin_site( 'logo_height' ) )
		: '';
	return '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"' . $size . ' decoding="async">';
}

/**
 * Header and phone menus: a link, plus a real button for a submenu (Astra nests
 * the button inside the link). nav_menu_item_title is not run: Astra uses it to
 * put that button in.
 */
class Lin_Nav_Walker extends Walker_Nav_Menu {

	/** @inheritDoc */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu">';
	}

	/** @inheritDoc */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	/** @inheritDoc */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item    = $data_object;
		$classes = array_filter( (array) $item->classes );
		// Kept: lis-directory finds an item by its menu-item-<id> class.
		$classes[] = 'menu-item-' . $item->ID;
		$classes   = apply_filters( 'nav_menu_css_class', $classes, $item, $args, $depth );
		$title     = apply_filters( 'the_title', $item->title, $item->ID );
		$atts      = array(
			'href'         => $item->url,
			'target'       => $item->target,
			'rel'          => $item->xfn ? $item->xfn : ( '_blank' === $item->target ? 'noopener' : '' ),
			'title'        => $item->attr_title,
			'aria-current' => $item->current ? 'page' : '',
		);

		$output .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><a' . lin_attrs( $atts ) . '>' . $title . '</a>';
		if ( $this->has_children && ( ! $args->depth || $depth + 1 < $args->depth ) ) {
			/* translators: %s: menu item. */
			$label   = sprintf( __( '%s submenu', 'lin' ), wp_strip_all_tags( $title ) );
			$output .= '<button type="button" class="lin-sub-toggle" aria-expanded="false" aria-label="' . esc_attr( $label ) . '">' . lin_icon( 'chevron' ) . '</button>';
		}
	}
}

/**
 * Footer menu: an item with the lis-foot-heading class starts a new column.
 */
class Lin_Footer_Walker extends Walker_Nav_Menu {

	/** @var int Columns started so far. */
	private $columns = 0;

	/** @inheritDoc */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item  = $data_object;
		$title = apply_filters( 'the_title', $item->title, $item->ID );
		$head  = in_array( 'lis-foot-heading', (array) $item->classes, true );
		if ( $head || ! $this->columns ) {
			$output .= $this->columns ? '</ul></div>' : '';
			++$this->columns;
			$id      = 'lin-foot-' . $this->columns;
			$output .= '<div class="lin-footer__group">';
			$output .= $head ? '<p class="lin-footer__heading" id="' . $id . '" role="heading" aria-level="2">' . $title . '</p><ul aria-labelledby="' . $id . '">' : '<ul>';
		}
		if ( ! $head ) {
			$output .= '<li' . ( $item->current ? ' class="current-menu-item"' : '' ) . '><a' . lin_attrs(
				array(
					'href'         => $item->url,
					'target'       => $item->target,
					'rel'          => $item->xfn ? $item->xfn : ( '_blank' === $item->target ? 'noopener' : '' ),
					'aria-current' => $item->current ? 'page' : '',
				)
			) . '>' . $title . '</a>';
		}
	}

	/** @inheritDoc */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		if ( ! in_array( 'lis-foot-heading', (array) $data_object->classes, true ) ) {
			$output .= '</li>';
		}
	}
}

/**
 * HTML attributes from an array; empty ones are left out.
 *
 * @param array $atts Name => value.
 * @return string
 */
function lin_attrs( $atts ) {
	$html = '';
	foreach ( $atts as $name => $value ) {
		if ( '' !== (string) $value ) {
			$html .= ' ' . $name . '="' . ( 'href' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
		}
	}
	return $html;
}
