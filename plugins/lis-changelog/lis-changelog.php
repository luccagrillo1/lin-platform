<?php
/**
 * Plugin Name:       ChangeLog
 * Plugin URI:        https://livinginsandpoint.com/
 * Description:        Private admin activity log + public release changelog for Living in Sandpoint. Tracks Code Snippets and LIS Events changes, manual notes, versions, and promotes activity into polished public release notes.
 * Version:           0.1.5
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Lucca Grillo
 * License:           GPL-2.0-or-later
 * Text Domain:       lis-changelog
 *
 * Phase 1 scope: capture layer + storage + manual entries + version manager +
 * public releases + [lis_changelog]/[lis_version] + Code Snippets capture +
 * generic CPT tracker (LIS Events) + import framework + basic impact scoring.
 *
 * Design rule that overrides everything: a logging failure must NEVER break the
 * user's actual save. Every capture callback is dependency-guarded and wrapped
 * so it can fail silently instead of throwing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIS_CL_VERSION', '0.1.5' );
define( 'LIS_CL_DB_VERSION', '2' );
define( 'LIS_CL_FILE', __FILE__ );
define( 'LIS_CL_DIR', plugin_dir_path( __FILE__ ) );
define( 'LIS_CL_URL', plugin_dir_url( __FILE__ ) );
define( 'LIS_CL_CAP', 'manage_options' );

require_once LIS_CL_DIR . 'includes/class-lis-cl-activator.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-impact.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-shadow.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-diff.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-logger.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-objects.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-releases.php';
require_once LIS_CL_DIR . 'includes/class-lis-cl-shortcodes.php';
require_once LIS_CL_DIR . 'includes/integrations/class-lis-cl-codesnippets.php';
require_once LIS_CL_DIR . 'includes/integrations/class-lis-cl-cpt-tracker.php';

register_activation_hook( __FILE__, [ 'LIS_CL_Activator', 'activate' ] );

/**
 * Boot. Capture integrations load late so the plugins they observe are present.
 */
add_action( 'plugins_loaded', static function () {
	// Safety net: ensure tables exist even if activation was skipped (e.g. SFTP drop-in).
	LIS_CL_Activator::maybe_upgrade();

	LIS_CL_Shortcodes::init();

	// Register tracked object types. Integrations and the site hook in here.
	add_action( 'init', [ 'LIS_CL_Objects', 'bootstrap' ], 5 );

	// Capture layers — each self-guards against a missing dependency.
	LIS_CL_CodeSnippets::init();
	LIS_CL_CPT_Tracker::init();
}, 20 );

/**
 * Register LIS Events as a tracked object type.
 *
 * Pulled from the v0.10.0 source: post type lis_event, taxonomy
 * lis_event_category, frontend submission via the admin_post action
 * 'lis_event_submit', approval via transition_post_status pending -> publish.
 * Derived unix fields (_lis_start_unix/_lis_end_unix) are intentionally NOT
 * watched — they are recalculated on every save and would create noise.
 */
add_action( 'lis_cl_register_objects', static function () {
	LIS_CL_Objects::register( 'event', [
		'label'           => 'Event',
		'source'          => 'lis_events',
		'post_type'       => 'lis_event',
		'taxonomy'        => 'lis_event_category',
		'frontend_action' => 'lis_event_submit',
		'image_meta_key'  => '_thumbnail_id',
		'status_map'      => [
			'pending' => 'submitted',
			'publish' => 'approved',
			'draft'   => 'drafted',
			'trash'   => 'trashed',
		],
		'watch_meta'      => [
			'_lis_start_date'       => 'Date',
			'_lis_start_time'       => 'Start time',
			'_lis_end_date'         => 'End date',
			'_lis_end_time'         => 'End time',
			'_lis_all_day'          => 'All day',
			'_lis_location_name'    => 'Venue',
			'_lis_location_address' => 'Address',
			'_lis_organizer_name'   => 'Organizer',
			'_lis_organizer_email'  => 'Organizer email',
			'_lis_organizer_phone'  => 'Organizer phone',
			'_lis_event_url'        => 'Event website',
			'_lis_recurrence_type'  => 'Recurrence',
			'_lis_recurrence_data'  => 'Recurrence detail',
		],
	] );
} );

if ( is_admin() ) {
	require_once LIS_CL_DIR . 'admin/class-lis-cl-admin.php';
	add_action( 'plugins_loaded', [ 'LIS_CL_Admin', 'init' ], 25 );
}
