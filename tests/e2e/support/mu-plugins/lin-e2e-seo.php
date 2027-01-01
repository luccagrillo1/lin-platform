<?php
/**
 * Test-only helpers for flow 19 (SEO fixes from docs/theme/audits/2026-12-23-production-seo.md).
 * Must-use plugin on the local Playground only; never shipped, inert off localhost.
 * Uses lin-e2e.php's helpers (lin_e2e_page, lin_e2e_upsert, lin_e2e_run_migration).
 *
 *   /?lin_e2e=seo_seed        the pages, jobs, events and terms flow 19 reads (LIS Events on first)
 *   /?lin_e2e=seo_stub&on=1|0 a stand-in for SEOPress's description, og:description
 *                             and robots tags, built through SEOPress's own filters
 *                             (seopress_titles_desc, seopress_titles_robots), which our
 *                             plugins feed. SEOPress itself can't be installed here.
 *   /?lin_e2e=seo_pages_mig&mode=dry|apply|rollback_apply  runs
 *                             migrations/2026-12-23-page-descriptions.php here
 *   /?lin_e2e=seo_desc&id=N   that page's _seopress_titles_desc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_e2e_seo_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_e2e_seo_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

/* ---------- SEOPress stand-in ---------- */

/** What SEOPress starts from before its filter: the description typed into the page or term, else ''. */
function lin_e2e_seo_stub_base() {
	if ( is_singular() ) {
		return (string) get_post_meta( get_queried_object_id(), '_seopress_titles_desc', true );
	}
	$o = get_queried_object();
	return $o instanceof WP_Term ? (string) get_term_meta( $o->term_id, '_seopress_titles_desc', true ) : '';
}

add_action( 'plugins_loaded', function () {
	if ( ! get_option( 'lin_e2e_seo_stub' ) ) {
		return;
	}
	// SEOPress turns off core's robots tag and prints its own (seopress-functions.php).
	remove_filter( 'wp_robots', 'wp_robots_max_image_preview_large' );
	add_filter( 'wp_robots', '__return_empty_array', 99 );
	add_action( 'wp_head', function () {
		$desc   = (string) apply_filters( 'seopress_titles_desc', lin_e2e_seo_stub_base() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- SEOPress's filter.
		$robots = (string) apply_filters( 'seopress_titles_robots', '<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">' . "\n" ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		echo '<!-- lin-e2e seopress stand-in -->' . "\n" . $robots; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- test stand-in.
		if ( '' !== $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
	}, 1 );
}, 1 );

/* ---------- Seed ---------- */

function lin_e2e_seo_term( $name, $tax ) {
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax );
	}
	return (int) ( is_array( $t ) ? $t['term_id'] : $t );
}

function lin_e2e_seo_event( $title, array $meta ) {
	$start = time() + 10 * DAY_IN_SECONDS;
	$id    = lin_e2e_upsert( 'lis_event', $title, array( 'post_content' => 'A test event for flow 19.' ) );
	$dt    = ( new DateTime( '@' . $start ) )->setTimezone( wp_timezone() );
	foreach ( array_merge( array(
		'_lis_start_date'       => $dt->format( 'Y-m-d' ),
		'_lis_start_time'       => $dt->format( 'H:i' ),
		'_lis_recurrence_type'  => 'none',
		'_lis_start_unix'       => $start,
		'_lis_end_unix'         => $start + 2 * HOUR_IN_SECONDS,
		'_lis_location_name'    => '',
		'_lis_location_address' => '',
		'_lis_organizer_name'   => '',
		'_lis_event_url'        => '',
	), $meta ) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	if ( function_exists( 'lis_events_sync_org_venue_terms' ) ) {
		lis_events_sync_org_venue_terms( $id, get_post( $id ) );
	}
	return $id;
}

function lin_e2e_seo_job( $title, $kind, $cat ) {
	$id = lin_e2e_upsert( 'lis_job', $title, array( 'post_content' => 'A test job for flow 19.' ) );
	update_post_meta( $id, '_lis_job_kind', $kind );
	update_post_meta( $id, '_lis_job_company', 'E2E Clinic' );
	update_post_meta( $id, '_lis_job_location', 'Sandpoint' );
	update_post_meta( $id, '_lis_job_employment_type', 'full-time' );
	update_post_meta( $id, '_lis_job_workplace', 'onsite' );
	delete_post_meta( $id, '_lis_job_filled' );
	wp_set_object_terms( $id, array( $cat ), 'lis_job_category' );
	return $id;
}

function lin_e2e_seo_seed() {
	if ( ! function_exists( 'lis_events_calendar_page_url' ) ) {
		return array( 'error' => 'LIS Events is not active (call ?lin_e2e=events&on=1 first)' );
	}
	$lin = 'lin' === get_stylesheet();

	// Directory pages whose shortcode prints the visible h1 (Astra's title hidden by CSS).
	$index   = lin_e2e_page( 'e2e-seo-a-z', 'A–Z Index', '[lis_directory_index]' );
	$grid    = lin_e2e_page( 'e2e-seo-local-business', 'All Listings', '[lis_listing_grid layout="photo"]' );
	$sponsor = lin_e2e_page( 'sponsor', 'Sponsor a Page', '[lis_sponsor_offer]' );
	// The same sponsor page on lin's plain template, as after 2026-12-23-sales-pages.php.
	$sponsor_plain = lin_e2e_page( 'e2e-seo-sponsor-plain', 'Sponsor a Page', '[lis_sponsor_offer]' );
	update_post_meta( $sponsor_plain, '_wp_page_template', $lin ? 'templates/page-plain.php' : 'default' );
	// A plain page keeps its title h1.
	$plain = lin_e2e_page( 'e2e-seo-plain', 'E2E Plain Page', '<p>Plain text.</p>' );
	update_post_meta( $plain, '_wp_page_template', $lin ? 'templates/page-plain.php' : 'default' );

	// Event Calendar, with the live page's photo banner (its own h1) before the shortcode.
	$banner = $lin
		? "<!-- wp:group {\"align\":\"full\",\"className\":\"lin-event-calendar-banner\"} -->\n<div class=\"wp-block-group alignfull lin-event-calendar-banner\"><!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">event calendar</h1>\n<!-- /wp:heading --></div>\n<!-- /wp:group -->\n\n"
		: "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">event calendar</h1>\n<!-- /wp:heading -->\n\n";
	$cal = lin_e2e_page( 'e2e-seo-calendar', 'Event Calendar', $banner . "<!-- wp:shortcode -->\n[lis_events_calendar]\n<!-- /wp:shortcode -->" );
	update_post_meta( $cal, '_wp_page_template', $lin ? 'templates/event-calendar.php' : 'default' );
	update_post_meta( $cal, 'site-post-title', 'disabled' ); // the live page hides Astra's title
	update_post_meta( $cal, 'ast-banner-title-visibility', 'disabled' );

	// LIS Up: lin's post list template, title shown, intro with its own h1.
	$lisup = 0;
	if ( $lin ) {
		$cat   = lin_e2e_seo_term( 'E2E LIS Up', 'category' );
		$intro = "<!-- wp:group {\"className\":\"lin-posts-intro\"} -->\n<div class=\"wp-block-group lin-posts-intro\"><!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">LIS Up</h1>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>LIS Up is the Living in Sandpoint User Perk.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n\n<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">Older clues</h2>\n<!-- /wp:heading -->";
		$lisup = lin_e2e_page( 'e2e-seo-lis-up', 'LIS Up', $intro );
		update_post_meta( $lisup, '_wp_page_template', 'templates/all-posts.php' );
		delete_post_meta( $lisup, 'site-post-title' );
	}

	// Terms our code describes.
	$job_cat  = lin_e2e_seo_term( 'E2E Healthcare', 'lis_job_category' );
	$post_cat = lin_e2e_seo_term( 'E2E Brief Category', 'category' );
	lin_e2e_upsert( 'post', 'E2E Brief Category post', array( 'post_content' => 'A test post.', 'post_category' => array( $post_cat ) ) );

	// Jobs: one hiring (JobPosting, indexable), one person looking for work and one gig (noindex).
	$hiring  = lin_e2e_seo_job( 'E2E SEO Dental Assistant', 'hiring', $job_cat );
	$seeking = lin_e2e_seo_job( 'E2E SEO Massage Therapist Looking', 'seeking', $job_cat );
	$gig     = lin_e2e_seo_job( 'E2E SEO Rake My Yard', 'gig', $job_cat );

	// Events: a venue, no venue at all, online.
	$at_venue = lin_e2e_seo_event( 'E2E SEO Barrel Night', array( '_lis_location_name' => 'E2E Barrel Hall', '_lis_location_address' => '33 Test Ave, Sandpoint, ID 83864', '_lis_organizer_name' => 'E2E Sandi Organizer' ) );
	$no_venue = lin_e2e_seo_event( 'E2E SEO Bird Count', array() );
	$online   = lin_e2e_seo_event( 'E2E SEO Zoom Talk', array( '_lis_location_name' => 'Zoom', '_lis_event_url' => 'https://example.test/talk' ) );

	delete_option( 'rewrite_rules' );
	$venue = get_term_by( 'name', 'E2E Barrel Hall', 'lis_event_venue' );
	$org   = get_term_by( 'name', 'E2E Sandi Organizer', 'lis_event_organizer' );
	return array(
		'theme'         => get_stylesheet(),
		'index'         => get_permalink( $index ),
		'grid'          => get_permalink( $grid ),
		'sponsor'       => get_permalink( $sponsor ),
		'sponsor_plain' => get_permalink( $sponsor_plain ),
		'plain'         => get_permalink( $plain ),
		'calendar'      => get_permalink( $cal ),
		'calendar_url'  => lis_events_calendar_page_url(),
		'lisup'         => $lisup ? get_permalink( $lisup ) : '',
		'listings'      => get_post_type_archive_link( 'lis_listing' ),
		'events_arch'   => get_post_type_archive_link( 'lis_event' ),
		'job_cat'       => get_term_link( $job_cat, 'lis_job_category' ),
		'post_cat'      => get_term_link( $post_cat, 'category' ),
		'venue'         => $venue ? get_term_link( $venue ) : '',
		'organizer'     => $org ? get_term_link( $org ) : '',
		'hiring'        => get_permalink( $hiring ),
		'seeking'       => get_permalink( $seeking ),
		'gig'           => get_permalink( $gig ),
		'ev_venue'      => get_permalink( $at_venue ),
		'ev_none'       => get_permalink( $no_venue ),
		'ev_online'     => get_permalink( $online ),
		'pages'         => array(
			'sponsor'      => $sponsor,
			'get_verified' => (int) get_page_by_path( 'services/local-directory/get-verified' )->ID,
			'list'         => (int) get_page_by_path( 'services/local-directory/list-your-business' )->ID,
		),
	);
}

add_action( 'init', function () {
	$do = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $do, 'seo_' ) ) {
		return;
	}
	nocache_headers();
	if ( 'seo_seed' === $do ) {
		wp_send_json( lin_e2e_seo_seed() );
	}
	if ( 'seo_stub' === $do ) {
		update_option( 'lin_e2e_seo_stub', empty( $_GET['on'] ) ? '' : '1' ); // phpcs:ignore
		wp_send_json( array( 'stub' => (bool) get_option( 'lin_e2e_seo_stub' ) ) );
	}
	if ( 'seo_pages_mig' === $do ) {
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'dry'; // phpcs:ignore
		wp_send_json( lin_e2e_run_migration( '2026-12-23-page-descriptions.php', array( 'dry' => array(), 'apply' => array( 'apply' ), 'rollback_apply' => array( 'rollback', 'apply' ) )[ $mode ] ?? array() ) );
	}
	if ( 'seo_sitemap' === $do ) {
		// What SEOPress's sitemap would print, through the two filters it calls
		// (templates/sitemap/single.php): the archive link line per post type, and
		// the lis_job posts its query finds.
		$line = static function ( $type ) {
			$link = get_post_type_archive_link( $type );
			return (string) apply_filters( 'seopress_sitemaps_no_archive_link', $link ? "<url>\n<loc>" . esc_url( $link ) . "</loc>\n</url>" : '', $type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		};
		$args = apply_filters( 'seopress_sitemaps_single_query', array( 'post_type' => 'lis_job', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true ), 'lis_job' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$jobs = array_map( 'get_the_title', get_posts( $args ) );
		wp_send_json( array( 'archive' => array( 'lis_event' => $line( 'lis_event' ), 'lis_job' => $line( 'lis_job' ) ), 'jobs' => $jobs ) );
	}
	if ( 'seo_breadcrumbs' === $do ) {
		// Astra's breadcrumb bar under the header, as on the live site (off by default in Astra).
		$astra = get_option( ASTRA_THEME_SETTINGS, array() );
		$astra['breadcrumb-position'] = empty( $_GET['on'] ) ? 'none' : 'astra_header_after'; // phpcs:ignore
		update_option( ASTRA_THEME_SETTINGS, $astra );
		wp_send_json( array( 'position' => $astra['breadcrumb-position'] ) );
	}
	if ( 'seo_desc' === $do ) {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		wp_send_json( array( 'desc' => (string) get_post_meta( $id, '_seopress_titles_desc', true ), 'exists' => metadata_exists( 'post', $id, '_seopress_titles_desc' ) ) );
	}
}, 98 );
