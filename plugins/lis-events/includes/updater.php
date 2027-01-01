<?php
/**
 * GitHub-based auto-update (v0.12.2).
 *
 * Lets WordPress show "Update available" for this plugin straight from the
 * project's GitHub repo — one click in Plugins, same as a wordpress.org plugin.
 * Backed by YahnisElsts/plugin-update-checker (MIT), bundled in lib/.
 *
 * The repo is PRIVATE, so update checks must authenticate. The token is read
 * from a constant defined in wp-config.php and is NEVER stored in this file or
 * committed to the repo:
 *
 *     define( 'LIS_EVENTS_UPDATE_TOKEN', 'github_pat_...' );
 *
 * Use a fine-grained personal access token scoped to this one repo with
 * Contents: read-only. Without the constant the checker simply doesn't run —
 * the plugin works exactly as before, just with no update banner.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Change this if the repo ever moves. Owner/name only — no trailing slash issues,
 * the library normalises the URL.
 */
if ( ! defined( 'LIS_EVENTS_GITHUB_REPO' ) ) {
	define( 'LIS_EVENTS_GITHUB_REPO', 'https://github.com/luccagrillo1/lis-events/' );
}

function lis_events_init_updater() {
	$loader = LIS_EVENTS_PATH . 'lib/plugin-update-checker/plugin-update-checker.php';
	if ( ! file_exists( $loader ) ) {
		return; // Library missing (e.g. a stripped build) — fail quiet.
	}
	require_once $loader;

	$factory = 'YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory';
	if ( ! class_exists( $factory ) ) {
		return;
	}

	$checker = call_user_func(
		[ $factory, 'buildUpdateChecker' ],
		LIS_EVENTS_GITHUB_REPO,
		LIS_EVENTS_FILE,
		'lis-events'
	);

	// Releases drive updates; fall back to the main branch if a repo has none yet.
	if ( method_exists( $checker, 'setBranch' ) ) {
		$checker->setBranch( 'main' );
	}

	// Private repo: authenticate, or don't check at all. A failed unauthenticated
	// check would just log 404s against the GitHub API on every admin load.
	if ( defined( 'LIS_EVENTS_UPDATE_TOKEN' ) && LIS_EVENTS_UPDATE_TOKEN ) {
		if ( method_exists( $checker, 'setAuthentication' ) ) {
			$checker->setAuthentication( LIS_EVENTS_UPDATE_TOKEN );
		}
	}
}

/*
 * Run at plugin-load time, NOT from a hook.
 *
 * The library registers its own callbacks on `plugins_loaded`, `init` and
 * `admin_init`. Building it from inside `admin_init` — as this did until
 * v0.12.7 — means two of those hooks have already fired and the third is
 * mid-flight, so the periodic update check and the "Check for updates" link on
 * the Plugins screen never wire up. Constructing during plugin load (which is
 * how the library is documented to be used) puts every registration ahead of
 * the hook it targets.
 *
 * No is_admin() guard either: WP-Cron fires on front-end requests, and the
 * scheduled check can only run if its cron callback was registered there too.
 * Construction is just hook registration — the actual HTTP call is throttled.
 */
lis_events_init_updater();
