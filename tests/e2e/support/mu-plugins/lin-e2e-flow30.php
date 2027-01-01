<?php
/**
 * Test-only helpers for flow 30 (contrast, link and spacing fixes from the
 * 2026-12-25 signed-in checks on staging). Inert off localhost, like lin-e2e.php.
 *
 *   /?lin_e2e=f30_seed   pages for each fix, a subscriber, and the job
 *                        submit/dashboard page options; returns their URLs
 *   /?lin_e2e=f30_reset  puts the two job page options back
 *
 * WP User Manager isn't installed here, so the login and plain pages carry the
 * notice markup it prints signed in (copied from staging, 2026-12-25).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_f30_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_f30_host, array( '127.0.0.1', 'localhost' ), true ) ) {
	return;
}

add_action( 'template_redirect', function () {
	$action = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore

	if ( 'f30_seed' === $action ) {
		$notice = '<!-- wp:html --><div class="wpum-already-logged-in wpum-message info"><p>You are currently logged in as E2E. <a href="/account/">View profile</a> | <a href="/account/settings/">Account settings</a></p></div><!-- /wp:html -->';
		$terms  = '<!-- wp:paragraph -->' . "\n" . '<p>By creating an account, you agree to our <a href="/legal/terms-of-service/">Terms of Service</a> and <a href="/legal/privacy-policy/">Privacy Policy</a>.</p>' . "\n" . '<!-- /wp:paragraph -->';
		$body   = static function ( $inner ) {
			return '<!-- wp:group {"className":"lin-account-card-body"} -->' . "\n" . '<div class="wp-block-group lin-account-card-body">' . $inner . '</div>' . "\n" . '<!-- /wp:group -->';
		};
		$pages = array(
			'login'    => array( 'e2e-f30-login', 'E2E login notice', $body( $notice ), 'templates/account-login.php' ),
			'register' => array( 'e2e-f30-register', 'E2E register terms', $body( '<!-- wp:html --><form class="wpum-form"></form><!-- /wp:html -->' . "\n\n" . $terms ), 'templates/account-register.php' ),
			'plain'    => array( 'e2e-f30-plain', 'E2E plain notice', $notice, 'templates/page-plain.php' ),
			'settings' => array( 'e2e-f30-settings', 'E2E settings', "<!-- wp:shortcode -->\n[lis_account_settings]\n<!-- /wp:shortcode -->\n\n" . '<!-- wp:buttons {"className":"lin-account-data"} -->' . "\n" . '<div class="wp-block-buttons lin-account-data"><!-- wp:button -->' . "\n" . '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/legal/data-deletion-instructions/">Data Deletion Instructions</a></div>' . "\n" . '<!-- /wp:button --></div>' . "\n" . '<!-- /wp:buttons -->', 'templates/account-settings.php' ),
			'saved'    => array( 'e2e-f30-saved', 'E2E saved', "<!-- wp:shortcode -->\n[lis_saved_events]\n<!-- /wp:shortcode -->\n\n" . '<!-- wp:heading --><h2 class="wp-block-heading e2e-f30-next">Saved listings</h2><!-- /wp:heading -->', '' ),
			'jobs'     => array( 'e2e-f30-jobs', 'E2E my jobs', "<!-- wp:shortcode -->\n[lis_job_dashboard]\n<!-- /wp:shortcode -->", '' ),
			'gaptext'  => array( 'e2e-f30-gap-text', 'E2E plain text page', str_repeat( "<!-- wp:paragraph -->\n<p>A paragraph of a long plain page, long enough that the footer sits below the fold on a phone.</p>\n<!-- /wp:paragraph -->\n\n", 24 ) . "<!-- wp:paragraph -->\n<p class=\"e2e-f30-last\">The last paragraph, right above the footer.</p>\n<!-- /wp:paragraph -->", 'templates/page-plain.php' ),
			'gapband'  => array( 'e2e-f30-gap-band', 'E2E plain band page', "<!-- wp:paragraph -->\n<p>Intro.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:group {\"align\":\"full\",\"backgroundColor\":\"pine-900\"} -->\n<div class=\"wp-block-group alignfull has-pine-900-background-color has-background\"><!-- wp:paragraph -->\n<p>A full-width band.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->", 'templates/page-plain.php' ),
			'rent'     => array( 'e2e-f30-rent', 'E2E for rent', "<!-- wp:shortcode -->\n[lis_real_estate type=\"rent\"]\n<!-- /wp:shortcode -->", '' ),
			'events'   => array( 'e2e-f30-events', 'E2E my events', "<!-- wp:shortcode -->\n[lis_my_events]\n<!-- /wp:shortcode -->", '' ),
			'listings' => array( 'e2e-f30-listings', 'E2E my listings', '<!-- wp:buttons {"className":"lin-account-add"} -->' . "\n" . '<div class="wp-block-buttons lin-account-add"><!-- wp:button -->' . "\n" . '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/services/local-directory/add-listing/">Add Listing</a></div>' . "\n" . '<!-- /wp:button --></div>' . "\n" . '<!-- /wp:buttons -->' . "\n\n<!-- wp:shortcode -->\n[lis_listing_dashboard]\n<!-- /wp:shortcode -->", 'templates/account-listings.php' ),
		);
		$urls = array();
		$ids  = array();
		foreach ( $pages as $key => $p ) {
			$id = lin_e2e_page( $p[0], $p[1], $p[2] );
			update_post_meta( $id, '_wp_page_template', $p[3] ? $p[3] : 'default' );
			$urls[ $key ] = get_permalink( $id );
			$ids[ $key ]  = $id;
		}
		$submit = lin_e2e_page( 'e2e-f30-post-job', 'E2E post a job', '<p>E2E job form.</p>' );
		if ( false === get_option( 'lin_e2e_f30_backup', false ) ) {
			update_option( 'lin_e2e_f30_backup', array( 'submit' => get_option( 'lis_directory_job_submit_page_id', '' ), 'dash' => get_option( 'lis_directory_job_dashboard_page_id', '' ) ), false );
		}
		update_option( 'lis_directory_job_submit_page_id', $submit );
		update_option( 'lis_directory_job_dashboard_page_id', $ids['jobs'] );

		// "Submit an event" in My Events' empty state links to the page with the form.
		lin_e2e_page( 'e2e-f30-submit-event', 'E2E submit event', "<!-- wp:shortcode -->\n[lis_submit_event]\n<!-- /wp:shortcode -->" );

		lin_e2e_user( 'e2e-f30', 'e2e-f30@example.test', 'Flow30 Member' );
		// A member with one event saved three weeks out: "Your weekend" is empty
		// but "Coming up" has it, so the short inline line shows.
		$saver = lin_e2e_user( 'e2e-f30-saver', 'e2e-f30-saver@example.test', 'Flow30 Saver' );
		$start = strtotime( '+21 days 18:00', current_time( 'timestamp' ) ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		$ev    = lin_e2e_upsert( 'lis_event', 'E2E Flow30 Later Event', array( 'post_content' => 'A test event.' ) );
		$dt    = ( new DateTime( '@' . $start ) )->setTimezone( wp_timezone() );
		foreach ( array(
			'_lis_start_date'      => $dt->format( 'Y-m-d' ),
			'_lis_start_time'      => $dt->format( 'H:i' ),
			'_lis_location_name'   => 'Panida Theater',
			'_lis_recurrence_type' => 'none',
			'_lis_start_unix'      => $start,
			'_lis_end_unix'        => $start + 2 * HOUR_IN_SECONDS,
		) as $k => $v ) {
			update_post_meta( $ev, $k, $v );
		}
		update_user_meta( $saver, '_lis_saved_events', array( (int) $ev ) );
		delete_user_meta( get_user_by( 'login', 'e2e-f30' )->ID, '_lis_saved_events' );
		$urls['saver'] = 'e2e-f30-saver';
		// Someone with a listing, for My Listings' top "Add Listing" button.
		$owner = lin_e2e_user( 'e2e-f30-owner', 'e2e-f30-owner@example.test', 'Flow30 Owner' );
		$t     = term_exists( 'E2E Flow30', 'lis_listing_category' );
		$t     = $t ? $t : wp_insert_term( 'E2E Flow30', 'lis_listing_category' );
		$lid   = lin_e2e_listing( 'E2E Flow30 Bakery', $owner, (int) ( is_array( $t ) ? $t['term_id'] : $t ), array() );
		wp_update_post( array( 'ID' => $lid, 'post_author' => $owner ) );
		$urls['owner'] = 'e2e-f30-owner';
		$urls['user'] = 'e2e-f30';
		$urls['pass'] = LIN_E2E_PASS;
		wp_send_json( $urls );
	}

	if ( 'f30_reset' === $action ) {
		$backup = get_option( 'lin_e2e_f30_backup', false );
		if ( is_array( $backup ) ) {
			update_option( 'lis_directory_job_submit_page_id', $backup['submit'] );
			update_option( 'lis_directory_job_dashboard_page_id', $backup['dash'] );
			delete_option( 'lin_e2e_f30_backup' );
		}
		wp_send_json( array( 'ok' => true ) );
	}
}, 0 );
