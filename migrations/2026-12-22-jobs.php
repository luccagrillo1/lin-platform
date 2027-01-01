<?php
/**
 * Let `lin` carry the jobs pages' Astra base CSS (plan §8): single jobs
 * (/jobs/<slug>/), the board (/jobs/, the work hub and its classic list) and
 * the job category archives (/job-category/<slug>/).
 *
 * Adds "job" and "job-archive" to the `lin_blog_lists` option.
 * themes/lin/inc/jobs.php then adds body.lin-job / body.lin-job-archive and
 * loads assets/css/single-job.css / job-archive.css there: Astra's base element
 * rules and Snippet #36's heading tracking, scoped to the job content, same
 * values and specificity. The plugin's templates keep drawing the pages; the
 * JobPosting schema, URLs and content don't change. No post, term or job
 * changes.
 *
 *   wp eval-file 2026-12-22-jobs.php                    dry run
 *   wp eval-file 2026-12-22-jobs.php apply
 *   wp eval-file 2026-12-22-jobs.php rollback [apply]   back to Astra only
 *
 * `apply` saves the option's value before the change in
 * `lin_mig_jobs_backup`. `rollback apply` takes out only the views this script
 * added (other views added since stay) and deletes the backup.
 *
 * Needs 2026-12-22-activate-lin first, and a theme deploy with inc/jobs.php.
 * Before applying on a site, preview there with ?lin_job=1 and
 * ?lin_job_archive=1 (staging and local hosts only). Only `apply` writes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_JOBS_OPTION = 'lin_blog_lists';
const LIN_MIG_JOBS_BACKUP = 'lin_mig_jobs_backup';
const LIN_MIG_JOBS_VIEWS  = array( 'job', 'job-archive' );

$lis_on     = (array) get_option( LIN_MIG_JOBS_OPTION, array() );
$lis_backup = get_option( LIN_MIG_JOBS_BACKUP, null );
$lis_jobs   = post_type_exists( 'lis_job' ) ? (int) wp_count_posts( 'lis_job' )->publish : 0;
$lis_terms  = taxonomy_exists( 'lis_job_category' ) ? (int) wp_count_terms( array( 'taxonomy' => 'lis_job_category', 'hide_empty' => false ) ) : 0;

WP_CLI::log(
	'Site: ' . home_url() . '. ' . $lis_jobs . ' published jobs in ' . $lis_terms . ' job categories. '
	. LIN_MIG_JOBS_OPTION . ': ' . ( $lis_on ? implode( ', ', $lis_on ) : 'empty' ) . '. '
	. 'Backup ' . LIN_MIG_JOBS_BACKUP . ': ' . ( is_array( $lis_backup ) ? 'present' : 'none' ) . '.'
);

/** Write the option and read it back. */
function lin_mig_jobs_write( $views ) {
	$views = array_values( array_unique( $views ) );
	if ( $views ) {
		update_option( LIN_MIG_JOBS_OPTION, $views, true );
	} else {
		delete_option( LIN_MIG_JOBS_OPTION );
	}
	wp_cache_delete( LIN_MIG_JOBS_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	if ( (array) get_option( LIN_MIG_JOBS_OPTION, array() ) !== $views ) {
		WP_CLI::error( 'The option reads back differently from what was written. Run "rollback apply".' );
	}
}

$lis_sample = function_exists( 'get_post_type_archive_link' ) && post_type_exists( 'lis_job' ) ? (string) get_post_type_archive_link( 'lis_job' ) : home_url( '/jobs/' );

if ( $lis_rollback ) {
	$lis_added = is_array( $lis_backup ) && isset( $lis_backup['added'] ) ? (array) $lis_backup['added'] : LIN_MIG_JOBS_VIEWS;
	$lis_take  = array_values( array_intersect( $lis_on, $lis_added ) );
	if ( ! $lis_take ) {
		WP_CLI::log( 'Nothing to roll back: the jobs pages already use Astra only here.' );
		if ( $lis_apply && is_array( $lis_backup ) ) {
			delete_option( LIN_MIG_JOBS_BACKUP );
		}
		return;
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'take ' . implode( ', ', $lis_take ) . ' out of ' . LIN_MIG_JOBS_OPTION . ' and delete ' . LIN_MIG_JOBS_BACKUP . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_jobs_write( array_diff( $lis_on, $lis_take ) );
	delete_option( LIN_MIG_JOBS_BACKUP );
	WP_CLI::success( 'The jobs pages use Astra only again. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' to check.' );
	return;
}

$lis_add = array_values( array_diff( LIN_MIG_JOBS_VIEWS, $lis_on ) );
if ( ! $lis_add ) {
	WP_CLI::log( 'Already done: lin styles the jobs pages.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! post_type_exists( 'lis_job' ) ) {
	WP_CLI::warning( 'The lis_job post type is not registered (lis-directory off?). The views would do nothing until it is.' );
}
foreach ( array( 'inc/jobs.php', 'assets/css/single-job.css', 'assets/css/job-archive.css' ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::error( 'lin/' . $lis_file . ' is not on this site. Deploy the theme first.' );
	}
}
foreach ( array( 'single-lis_job.php', 'archive-lis_job.php', 'taxonomy-lis_job_category.php' ) as $lis_file ) {
	if ( file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		WP_CLI::warning( 'lin/' . $lis_file . ' exists: the plugin already uses it for every visitor, whatever this script does.' );
	}
}
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'save ' . LIN_MIG_JOBS_OPTION . ' in ' . LIN_MIG_JOBS_BACKUP . ', then add ' . implode( ', ', $lis_add ) . ', so lin loads single-job.css / job-archive.css on the jobs pages.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}
update_option(
	LIN_MIG_JOBS_BACKUP,
	array(
		'before' => $lis_on,
		'added'  => $lis_add,
		'time'   => gmdate( 'c' ),
	),
	false
);
lin_mig_jobs_write( array_merge( $lis_on, $lis_add ) );
WP_CLI::success( 'lin styles the jobs pages now. Load ' . add_query_arg( 'nc', wp_rand(), $lis_sample ) . ' once, then compare it with the baseline.' );
