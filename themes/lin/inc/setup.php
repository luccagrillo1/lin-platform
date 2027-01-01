<?php
/**
 * lin's own theme setup (Astra-drop step 5, docs/theme/audits/2026-12-23-astra-dependency.md).
 *
 * The theme supports, menu locations, widget areas and $content_width that
 * Astra 4.14.0 sets up today, copied so they survive when Astra stops being
 * the parent. Each piece is registered only when Astra's own version is not
 * loaded, so while Astra is the parent nothing changes (E2E flow 25 checks
 * lin's lists against what Astra actually registered).
 *
 * Left out on purpose:
 * - 'astra_hooks': Astra's own marker.
 * - 'starter-content': only used on a fresh site with no content.
 * - 'editor-style': points at Astra's own editor CSS file.
 * - 'custom-line-height', 'widgets', 'menus': set by WordPress core or
 *   by block support, not by Astra.
 * - Astra's 'secondary_menu' / 'mobile_menu' / 'loggedin_account_menu' are kept
 *   because nav_menu_locations in theme mods points at them.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether Astra (the parent) is loaded and doing the setup itself.
 *
 * @return bool
 */
function lin_setup_astra_loaded() {
	return class_exists( 'Astra_After_Setup_Theme', false );
}

/**
 * Theme supports, as Astra 4.14.0 adds them (feature => args, null = no args).
 *
 * @return array
 */
function lin_setup_theme_supports() {
	return array(
		'align-wide'                          => null,
		'automatic-feed-links'                => null,
		'title-tag'                           => null,
		'post-thumbnails'                     => null,
		'html5'                               => array( 'navigation-widgets', 'search-form', 'gallery', 'caption', 'style', 'script' ),
		'post-formats'                        => array( 'gallery', 'image', 'link', 'quote', 'video', 'audio', 'status', 'aside' ),
		'custom-logo'                         => array(
			'width'       => 180,
			'height'      => 60,
			'flex-width'  => true,
			'flex-height' => true,
		),
		'customize-selective-refresh-widgets' => null,
		'responsive-embeds'                   => null,
		'woocommerce'                         => null,
		'rank-math-breadcrumbs'               => null,
		'amp'                                 => array( 'paired' => true ),
		'wc-product-gallery-zoom'             => null,
		'wc-product-gallery-lightbox'         => null,
		'wc-product-gallery-slider'           => null,
	);
}

/**
 * Menu locations (slug => label), the ones registered on the site today.
 *
 * @return array
 */
function lin_setup_nav_menus() {
	return array(
		'primary'               => __( 'Primary Menu', 'lin' ),
		'secondary_menu'        => __( 'Secondary Menu', 'lin' ),
		'mobile_menu'           => __( 'Off-Canvas Menu', 'lin' ),
		'loggedin_account_menu' => __( 'Logged In Account Menu', 'lin' ),
		'footer_menu'           => __( 'Footer Menu', 'lin' ),
	);
}

/**
 * Widget areas, with the ids and markup Astra uses (widgets are stored by id).
 *
 * @return array List of register_sidebar() args.
 */
function lin_setup_sidebars() {
	$aside = array(
		'before_widget' => '<aside id="%1$s" class="widget %2$s">',
		'after_widget'  => '</aside>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);
	$div   = array(
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);

	return array(
		array(
			'name' => __( 'Main Sidebar', 'lin' ),
			'id'   => 'sidebar-1',
		) + $aside,
		array(
			'name' => __( 'Footer Bar Section 1', 'lin' ),
			'id'   => 'footer-widget-1',
		) + $aside,
		array(
			'name' => __( 'Footer Bar Section 2', 'lin' ),
			'id'   => 'footer-widget-2',
		) + $aside,
		array(
			'name'          => __( 'WooCommerce Sidebar', 'lin' ),
			'id'            => 'astra-woo-shop-sidebar',
			'description'   => __( 'This sidebar will be used on Product archive, Cart, Checkout and My Account pages.', 'lin' ),
			'before_widget'  => '<div id="%1$s" class="ast-woo-sidebar-widget widget %2$s">',
			'before_sidebar' => '<div class="ast-filter-wrap">',
			'after_sidebar'  => '</div>',
		) + $div,
		array(
			'name'        => __( 'Product Sidebar', 'lin' ),
			'id'          => 'astra-woo-single-sidebar',
			'description' => __( 'This sidebar will be used on Single Product page.', 'lin' ),
		) + $div,
	);
}

/**
 * The content width Astra would set for this request. Reads Astra's saved
 * settings, which stay in the database as data after Astra goes.
 *
 * @return int
 */
function lin_setup_content_width_value() {
	$settings = get_option( 'astra-settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$site     = isset( $settings['site-content-width'] ) ? $settings['site-content-width'] : 1200;
	$width    = $site;

	if ( ( is_home() || is_post_type_archive( 'post' ) )
		&& isset( $settings['blog-width'] ) && 'custom' === $settings['blog-width'] ) {
		$width = isset( $settings['blog-max-width'] ) ? $settings['blog-max-width'] : 1200;
	}

	return (int) apply_filters( 'astra_content_width', $width );
}

/**
 * Adds lin's theme supports. Hooked below only when Astra is not loaded;
 * callable directly by the E2E check.
 */
function lin_setup_add_theme_supports() {
	foreach ( lin_setup_theme_supports() as $feature => $args ) {
		if ( null === $args ) {
			add_theme_support( $feature );
		} else {
			add_theme_support( $feature, $args );
		}
	}
	remove_theme_support( 'block-templates' );
}

/**
 * Registers lin's menu locations.
 */
function lin_setup_register_nav_menus() {
	register_nav_menus( lin_setup_nav_menus() );
}

/**
 * Registers lin's widget areas.
 */
function lin_setup_register_sidebars() {
	foreach ( lin_setup_sidebars() as $sidebar ) {
		register_sidebar( $sidebar );
	}
}

add_action(
	'after_setup_theme',
	function () {
		if ( ! lin_setup_astra_loaded() ) {
			lin_setup_add_theme_supports();
		}
	},
	2
);

add_action(
	'init',
	function () {
		if ( ! lin_setup_astra_loaded() ) {
			lin_setup_register_nav_menus();
		}
	}
);

add_action(
	'widgets_init',
	function () {
		if ( ! lin_setup_astra_loaded() ) {
			lin_setup_register_sidebars();
		}
	},
	15
);

add_action(
	'wp',
	function () {
		global $content_width;
		if ( ! lin_setup_astra_loaded() && ! isset( $content_width ) ) {
			$content_width = lin_setup_content_width_value(); // phpcs:ignore WordPress.WordPress.GlobalVariablesOverride.Prohibited
		}
	}
);
