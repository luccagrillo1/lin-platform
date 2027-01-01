<?php
/**
 * Plugin Name:       LIS Events
 * Plugin URI:        https://livinginsandpoint.com
 * Description:       Lean custom event calendar for Living in Sandpoint. Public submissions, admin approval, frontend display. Built to eventually replace EventON.
 * Version:           1.28.11
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Lucca Grillo
 * License:           GPL v2 or later
 * Text Domain:       lis-events
 *
 * LIS Events — v1.25.0 (Event page search fixes, Weekly weekend email, Calendar ItemList schema, Phone chip row, Phone filters sheet, step-by-step submit form, Weekend strip redesign, Weekend day bar, Weekend by day, latest Brief card, Category pages, venue widget, share images, keyboard calendar, feeds, required fields, status link, past events, sources, save events, Upcoming-first calendar, tags, price, tickets, grouped list, Don't miss, venue events)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIS_EVENTS_VERSION', '1.28.11' );
define( 'LIS_EVENTS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LIS_EVENTS_URL', plugin_dir_url( __FILE__ ) );
define( 'LIS_EVENTS_FILE', __FILE__ );

require_once LIS_EVENTS_PATH . 'includes/account-security.php';
require_once LIS_EVENTS_PATH . 'includes/cpt.php';
require_once LIS_EVENTS_PATH . 'includes/organizer-venue.php';
require_once LIS_EVENTS_PATH . 'includes/meta.php';
require_once LIS_EVENTS_PATH . 'includes/attributes.php';
require_once LIS_EVENTS_PATH . 'includes/term-meta.php';
require_once LIS_EVENTS_PATH . 'includes/recurrence.php';
require_once LIS_EVENTS_PATH . 'includes/admin.php';
require_once LIS_EVENTS_PATH . 'includes/submission.php';
require_once LIS_EVENTS_PATH . 'includes/account.php';
require_once LIS_EVENTS_PATH . 'includes/shortcodes.php';
require_once LIS_EVENTS_PATH . 'includes/calendar.php';
require_once LIS_EVENTS_PATH . 'includes/weekend.php';
require_once LIS_EVENTS_PATH . 'includes/brief-card.php';
require_once LIS_EVENTS_PATH . 'includes/search.php';
require_once LIS_EVENTS_PATH . 'includes/venue-events.php';
require_once LIS_EVENTS_PATH . 'includes/saved.php';
require_once LIS_EVENTS_PATH . 'includes/weekly-email.php';
require_once LIS_EVENTS_PATH . 'includes/ics-feed.php';
require_once LIS_EVENTS_PATH . 'includes/publish-checks.php';
require_once LIS_EVENTS_PATH . 'includes/submission-status.php';
require_once LIS_EVENTS_PATH . 'includes/archive.php';
require_once LIS_EVENTS_PATH . 'includes/event-seo.php';
require_once LIS_EVENTS_PATH . 'includes/sources.php';
require_once LIS_EVENTS_PATH . 'includes/share-image.php';
require_once LIS_EVENTS_PATH . 'includes/template.php';
require_once LIS_EVENTS_PATH . 'includes/changelog.php';
// GitHub updater (plugin-update-checker) disabled: this plugin now ships through
// WordPress.com GitHub Deployments from lin-platform. includes/updater.php is kept
// but no longer loaded.
// require_once LIS_EVENTS_PATH . 'includes/updater.php';

register_activation_hook( __FILE__, function () {
	lis_events_register_cpt();
	lis_events_register_taxonomies();
	flush_rewrite_rules();
	if ( WP_DEBUG ) {
		error_log( '[LIS Events] Activated v' . LIS_EVENTS_VERSION );
	}
} );

register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

/**
 * Flush rewrite rules once per version bump, not just on activation. New
 * rewrite structure (e.g. the "my-events" WooCommerce account endpoint added
 * in v1.1.0) needs a flush to actually resolve, and an upgrade via "Replace
 * current with uploaded" never fires the activation hook.
 */
function lis_events_maybe_flush_rewrites() {
	if ( get_option( 'lis_events_flushed_version' ) !== LIS_EVENTS_VERSION ) {
		flush_rewrite_rules();
		update_option( 'lis_events_flushed_version', LIS_EVENTS_VERSION );
	}
}
add_action( 'init', 'lis_events_maybe_flush_rewrites', 999 );

function lis_events_get_version() {
	return LIS_EVENTS_VERSION;
}
