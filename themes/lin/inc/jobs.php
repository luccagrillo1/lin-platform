<?php
/**
 * The jobs pages (plugin lis-directory, post type lis_job) made independent of
 * Astra's base CSS.
 *
 *   job          a single job, e.g. /jobs/dental-scheduling-coordinator/
 *   job-archive  the board at /jobs/ (the work hub, or the classic list when
 *                the URL has filters) and the job category archives,
 *                e.g. /job-category/healthcare/
 *
 * The plugin's templates (plugins/lis-directory/templates/single-job.php and
 * archive-job.php, routed by includes/jobs-template.php) keep drawing these
 * pages, with jobs.css and work-hub.css. What they took from Astra is its base
 * element CSS (body type, headings, links, lists, the reset, the search form),
 * plus Code Snippet #36's heading tracking. When a view is on, this file adds
 * a body class (lin-job / lin-job-archive) and loads those rules, scoped to
 * the job content, from assets/css/single-job.css or job-archive.css. They
 * have the same values and specificity as Astra's, so nothing changes while
 * Astra is still the parent; they keep the look once it isn't. The frame
 * (get_header() / get_footer(): header, container, footer) is still Astra's.
 * The JobPosting schema is the plugin's (wp_head) and isn't touched.
 *
 * Off until switched on, per view, in the same option as News
 * (`lin_blog_lists`, see inc/news.php). Set only by
 * migrations/2026-12-22-jobs.php, with a dry run and a rollback.
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_job=1         / ?lin_job=0          a single job with / without lin
 *   ?lin_job_archive=1 / ?lin_job_archive=0  the board or a category
 *
 * There is deliberately no single-lis_job.php, archive-lis_job.php or
 * taxonomy-lis_job_category.php in the theme: the plugin's template routing
 * would pick them up for every visitor as soon as they deploy.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Which jobs view this request is: 'job', 'job-archive' or ''.
 *
 * @return string
 */
function lin_jobs_view() {
	if ( is_singular( 'lis_job' ) ) {
		return 'job';
	}
	if ( is_post_type_archive( 'lis_job' ) || is_tax( 'lis_job_category' ) ) {
		return 'job-archive';
	}
	return '';
}

/**
 * The preview flag for a view on this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @param string $view 'job' or 'job-archive'.
 * @return string
 */
function lin_jobs_preview( $view ) {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	$key = 'job' === $view ? 'lin_job' : 'lin_job_archive';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET[ $key ] ) && in_array( $_GET[ $key ], array( '0', '1' ), true ) ) {
		return (string) $_GET[ $key ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether lin styles this jobs view on this request.
 *
 * @param string $view 'job' or 'job-archive'; '' for the current request's view.
 * @return bool
 */
function lin_jobs_on( $view = '' ) {
	$current = lin_jobs_view();
	$view    = '' === $view ? $current : $view;
	if ( '' === $view || $view !== $current ) {
		return false;
	}
	$preview = lin_jobs_preview( $view );
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( $view, (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_jobs_on() ) {
			$classes[] = 'job' === lin_jobs_view() ? 'lin-job' : 'lin-job-archive';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_jobs_on() ) {
			return;
		}
		$name = 'job' === lin_jobs_view() ? 'single-job' : 'job-archive';
		$file = '/assets/css/' . $name . '.css';
		if ( ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-' . $name,
			get_stylesheet_directory_uri() . $file,
			array(),
			md5_file( get_stylesheet_directory() . $file )
		);
	},
	30
);
