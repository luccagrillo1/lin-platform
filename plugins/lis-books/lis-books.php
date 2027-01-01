<?php
/**
 * Plugin Name:       LIS Books
 * Plugin URI:        https://livinginsandpoint.com
 * Description:       Bookkeeping for a WooCommerce business, all inside wp-admin — WooCommerce revenue, manual expenses, external income, lead-project paybacks, configurable payees, and monthly summaries.
 * Version:           0.6.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Lucca Grillo
 * License:           GPL v2 or later
 * Text Domain:       lis-books
 *
 * LIS Books — v0.6.0 (Bulk expense importer: paste a pipe-delimited list — Title | Amount | Category — pick one date, and create every expense at once, auto-creating categories.)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIS_BOOKS_VERSION', '0.6.2' );
define( 'LIS_BOOKS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LIS_BOOKS_URL', plugin_dir_url( __FILE__ ) );
define( 'LIS_BOOKS_FILE', __FILE__ );

require_once LIS_BOOKS_PATH . 'includes/helpers.php';
require_once LIS_BOOKS_PATH . 'includes/settings.php';
require_once LIS_BOOKS_PATH . 'includes/cpt.php';
require_once LIS_BOOKS_PATH . 'includes/meta.php';
require_once LIS_BOOKS_PATH . 'includes/admin-columns.php';
require_once LIS_BOOKS_PATH . 'includes/woocommerce.php';
require_once LIS_BOOKS_PATH . 'includes/calc.php';
require_once LIS_BOOKS_PATH . 'includes/reports.php';
require_once LIS_BOOKS_PATH . 'includes/import.php';
require_once LIS_BOOKS_PATH . 'includes/admin-pages.php';
// GitHub updater (plugin-update-checker) disabled: this plugin now ships through
// WordPress.com GitHub Deployments from lin-platform. includes/updater.php is kept
// but no longer loaded.
// require_once LIS_BOOKS_PATH . 'includes/updater.php';

register_activation_hook( __FILE__, function () {
	lis_books_register_cpts();
	flush_rewrite_rules();
	if ( WP_DEBUG ) {
		error_log( '[LIS Books] Activated v' . LIS_BOOKS_VERSION );
	}
} );

register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

/**
 * Flush rewrite rules once per version bump. Activation only runs on fresh
 * install/reactivate, not on an in-place update. Same pattern as LIS Directory.
 */
add_action( 'init', function () {
	if ( get_option( 'lis_books_flushed_version' ) !== LIS_BOOKS_VERSION ) {
		flush_rewrite_rules();
		update_option( 'lis_books_flushed_version', LIS_BOOKS_VERSION );
	}
}, 20 );

function lis_books_get_version() {
	return LIS_BOOKS_VERSION;
}
