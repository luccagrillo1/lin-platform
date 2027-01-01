<?php
/**
 * Verified business (0.78.0) — the free tier.
 *
 * Verified is free. It gets a business a basic card in the directory (photo, logo, short
 * description, hours, map), the verified seal, and the right to post in the Living in
 * Sandpoint Facebook group on Wednesdays (same rule as paid). Paying only buys visibility.
 * Verified means Bonner or Boundary county, or a Coeur d'Alene / Spokane business that
 * serves customers up here. We check every one by hand.
 *
 * Picked from the lis-verified-lab mockups (round 1, 2026-12-10):
 *   [lis_get_verified]        06 form with a live card preview → pending lis_listing
 *   LIS Listings → Verified   07 Review queue: Approve / Ask for more / Reject with a reason, emails
 *   seal badge                08 tick style (icon only) on photo cards, by the listing h1, "since" line
 *   My Listings note          08 "You can now post in the Facebook group on Wednesdays" + rules
 *   [lis_list_your_business]  11 pine split + side-by-side table
 *   [lis_verified_story]      10 scroll story ("How it works")
 *   [lis_verified_band]       02 band, placed at the bottom of the homepage Our Services section
 *   directory hero line       01 "Run a business up here? Get verified free" (link style)
 *   phone tab                 01 "Get verified" tab in the phone bar on directory pages
 *   All Listings corner tag   03 shown once to signed-in users, never again (user meta)
 *   header menu               "Get verified" under Local Directory, after Add Listing
 *
 * The gift link in free-listings.php stays for complimentary paid listings.
 * Submissions are lis_listing posts in `pending` with _lis_vf_request = 1 and
 * _lis_vf_state = pending | waiting | approved | rejected.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lis_get_verified', 'lis_directory_vf_form_shortcode' );
add_shortcode( 'lis_list_your_business', 'lis_directory_vf_pine_shortcode' );
add_shortcode( 'lis_verified_story', 'lis_directory_vf_story_shortcode' );
add_shortcode( 'lis_verified_band', 'lis_directory_vf_band_shortcode' );
add_action( 'admin_post_lis_verified_submit', 'lis_directory_vf_handle_submit' );
add_action( 'admin_post_nopriv_lis_verified_submit', 'lis_directory_vf_handle_submit' );
add_action( 'admin_post_lis_vf_decide', 'lis_directory_vf_handle_decide' );
add_action( 'wp_ajax_lis_vf_tag_seen', 'lis_directory_vf_tag_seen' );
add_action( 'wp_ajax_nopriv_lis_vf_email_check', 'lis_directory_vf_email_check' );
add_action( 'wp_ajax_lis_vf_email_check', 'lis_directory_vf_email_check' );
add_action( 'wp_ajax_nopriv_lis_vf_signin', 'lis_directory_vf_signin' );
add_action( 'wp_ajax_nopriv_lis_vf_nonces', 'lis_directory_vf_nonces' );
add_action( 'wp_ajax_lis_vf_nonces', 'lis_directory_vf_nonces' );
add_action( 'admin_post_lis_vf_settings', 'lis_directory_vf_save_settings' );
add_action( 'lis_directory_listing_paid', 'lis_directory_vf_on_paid', 20, 2 );
add_action( 'after_password_reset', 'lis_directory_vf_clear_lock' );
add_action( 'wp_set_password', 'lis_directory_vf_clear_lock_on_set', 10, 2 ); // WPUM's reset page sets the password directly.
add_filter( 'lis_account_require_email_confirmation', 'lis_directory_vf_skip_confirm', 10, 2 );
add_action( 'admin_menu', 'lis_directory_vf_menu', 19 );
add_action( 'admin_enqueue_scripts', 'lis_directory_vf_admin_assets' );
add_action( 'wp_enqueue_scripts', 'lis_directory_vf_maybe_assets', 20 );
add_action( 'wp_footer', 'lis_directory_vf_corner_tag', 5 ); // before footer scripts print (20).
add_action( 'template_redirect', 'lis_directory_vf_short_url' );
add_filter( 'body_class', 'lis_directory_vf_body_class' );
add_filter( 'wp_nav_menu_items', 'lis_directory_vf_menu_item', 20, 2 );
add_filter( 'lis_directory_phone_tabbar_tabs', 'lis_directory_vf_phone_tab' );
add_filter( 'do_shortcode_tag', 'lis_directory_vf_dashboard_note', 10, 2 );

/* ------------------------------------------------------------------ */
/* Small helpers                                                       */
/* ------------------------------------------------------------------ */

/** The verified seal: rounded scalloped pine badge with a white tick. */
function lis_directory_vf_seal_svg( $size = 18, $class = '' ) {
	$d = 'M12.0 0.8L13.0 1.1L13.8 1.7L14.5 2.5L15.2 3.1L16.0 3.4L16.9 3.5L18.0 3.4L19.1 3.6L19.9 4.1L20.4 4.9L20.6 6.0L20.5 7.1L20.6 8.0L20.9 8.8L21.5 9.5L22.3 10.2L22.9 11.0L23.2 12.0L22.9 13.0L22.3 13.8L21.5 14.5L20.9 15.2L20.6 16.0L20.5 16.9L20.6 18.0L20.4 19.1L19.9 19.9L19.1 20.4L18.0 20.6L16.9 20.5L16.0 20.6L15.2 20.9L14.5 21.5L13.8 22.3L13.0 22.9L12.0 23.2L11.0 22.9L10.2 22.3L9.5 21.5L8.8 20.9L8.0 20.6L7.1 20.5L6.0 20.6L4.9 20.4L4.1 19.9L3.6 19.1L3.4 18.0L3.5 16.9L3.4 16.0L3.1 15.2L2.5 14.5L1.7 13.8L1.1 13.0L0.8 12.0L1.1 11.0L1.7 10.2L2.5 9.5L3.1 8.8L3.4 8.0L3.5 7.1L3.4 6.0L3.6 4.9L4.1 4.1L4.9 3.6L6.0 3.4L7.1 3.5L8.0 3.4L8.8 3.1L9.5 2.5L10.2 1.7L11.0 1.1Z';
	return '<svg' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $d . '"/><path d="m7.8 12.2 2.8 2.8 5.6-6" fill="none" stroke="var(--vb-tick,#fff)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

function lis_directory_is_verified( $listing_id ) {
	return (bool) get_post_meta( $listing_id, '_lis_listing_verified', true );
}

/**
 * The one way to mark a listing verified (0.78.25): the edit-screen checkbox, claim approval,
 * the queue's Approve and "Verify existing listing instead" all call this, so
 * _lis_listing_verified (what everything reads) always comes with a _lis_verified_at date.
 */
function lis_directory_mark_verified( $listing_id ) {
	update_post_meta( $listing_id, '_lis_listing_verified', 1 );
	if ( ! get_post_meta( $listing_id, '_lis_verified_at', true ) ) {
		update_post_meta( $listing_id, '_lis_verified_at', current_time( 'mysql' ) );
	}
}

/**
 * Free verified listing that hasn't paid: gets the smaller "basic" card in the grid
 * (shorter photo, no blurb). Paying (standard, featured or a free-listing gift) lifts it.
 */
function lis_directory_vf_is_basic( $listing_id ) {
	if ( ! get_post_meta( $listing_id, '_lis_listing_verified_free', true ) ) {
		return false;
	}
	foreach ( array( '_lis_listing_standard_active', '_lis_listing_featured', '_lis_listing_free' ) as $k ) {
		if ( get_post_meta( $listing_id, $k, true ) ) {
			return false;
		}
	}
	return (bool) apply_filters( 'lis_directory_vf_is_basic', true, $listing_id );
}

/** Icon-only seal for cards and headings. */
function lis_directory_vf_badge_html( $class = 'lis-vf-seal', $sr = true ) {
	return '<span class="' . esc_attr( $class ) . '"' . ( $sr ? ' title="Verified local business"' : ' aria-hidden="true"' ) . '>' . lis_directory_vf_seal_svg( 24 ) . ( $sr ? '<span class="mk-sr">Verified local business</span>' : '' ) . '</span>';
}

/** "Verified local business since Dec 2026" line for the listing page. */
function lis_directory_vf_since_html( $listing_id ) {
	$at    = (string) get_post_meta( $listing_id, '_lis_verified_at', true );
	$since = $at ? ' since ' . wp_date( 'M Y', strtotime( $at ) ) : '';
	return '<span class="lis-vf-meta">' . lis_directory_vf_badge_html( 'lis-vf-seal', false ) . '<b>Verified local business' . esc_html( $since ) . '</b>'
		. '<button type="button" class="d8-why" popovertarget="lis-vf-why">What’s verified?</button></span>'
		. '<div class="mk-x d8-pop" id="lis-vf-why" popover><p><b>Verified on Living in Sandpoint</b></p><p>We checked this is a real local business: in Bonner or Boundary county, or a Coeur d’Alene or Spokane business that serves customers up here.</p><p>Verified is free.</p></div>';
}

function lis_directory_vf_url( $which ) {
	$paths = array(
		'form'  => '/services/local-directory/get-verified/',
		'list'  => '/services/local-directory/list-your-business/',
		'story' => '/services/local-directory/list-your-business/',
		'paid'  => '/services/local-directory/add-listing/',
		'plans' => '/services/local-directory/list-your-business/#compare-plans',
	);
	return apply_filters( 'lis_directory_vf_url', home_url( $paths[ $which ] ), $which );
}

function lis_directory_vf_fb_url() {
	return (string) apply_filters( 'lis_directory_vf_fb_url', 'https://www.facebook.com/groups/livinginsandpoint' );
}

/** The Facebook group rules shown to verified owners (rule text is a placeholder until confirmed). */
function lis_directory_vf_rules() {
	return apply_filters( 'lis_directory_vf_rules', array(
		array( 'Business promos go up on Wednesdays.', '' ),
		array( 'Post as the business on your listing.', 'So the admins can match you to your badge.' ),
		array( 'Events can go on the event calendar any day.', 'The calendar feeds the group’s weekend posts.' ),
		array( 'Keep it local and kind.', 'No spam in other people’s comments.' ),
	) );
}

function lis_directory_vf_next_wednesday() {
	$now = current_datetime();
	$add = ( 3 - (int) $now->format( 'w' ) + 7 ) % 7;
	return 0 === $add ? 'today' : $now->modify( '+' . $add . ' days' )->format( 'M j' );
}

/** /verified → the form. */
function lis_directory_vf_short_url() {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	if ( 'verified' === $path && ! get_page_by_path( 'verified' ) ) {
		wp_safe_redirect( lis_directory_vf_url( 'form' ), 302 );
		exit;
	}
	// 0.82.0: Standard is retired. Old ?plan=standard links land on the plan table,
	// not on Add Listing with some other plan picked.
	if ( isset( $_GET['plan'] ) && 'standard' === sanitize_key( wp_unslash( $_GET['plan'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& function_exists( 'lis_directory_plan_is_retired' ) && lis_directory_plan_is_retired( 'standard' )
		&& trim( (string) wp_parse_url( lis_directory_vf_url( 'paid' ), PHP_URL_PATH ), '/' ) === $path ) {
		nocache_headers();
		wp_safe_redirect( lis_directory_vf_url( 'plans' ), 302 );
		exit;
	}
	// How it works merged into List your business (0.78.9).
	if ( 'services/local-directory/list-your-business/how-it-works' === $path ) {
		wp_safe_redirect( lis_directory_vf_url( 'list' ), 301 );
		exit;
	}
}

/* ------------------------------------------------------------------ */
/* Assets + config                                                     */
/* ------------------------------------------------------------------ */

function lis_directory_vf_assets() {
	wp_enqueue_style( 'lis-directory-verified', LIS_DIRECTORY_URL . 'assets/css/verified.css', array(), LIS_DIRECTORY_VERSION );
}

/** Badges show on directory pages, listing pages and the home page: load the stylesheet there. */
function lis_directory_vf_maybe_assets() {
	$post = get_post();
	if ( is_singular( 'lis_listing' ) || is_front_page() || ( is_singular() && $post && (
		false !== strpos( $post->post_content, '[lis_' ) ) ) ) {
		lis_directory_vf_assets();
	}
}

function lis_directory_vf_body_class( $classes ) {
	$post = get_post();
	if ( is_singular() && $post && ( has_shortcode( $post->post_content, 'lis_get_verified' ) || has_shortcode( $post->post_content, 'lis_list_your_business' ) || has_shortcode( $post->post_content, 'lis_verified_story' ) ) ) {
		$classes[] = 'lis-vf-page';
	}
	return $classes;
}

/** Listings with photos, by title, for the pine/story pages. */
function lis_directory_vf_photo_data( array $names ) {
	$out  = array( 'biz' => array(), 'pool' => array() );
	$item = function ( $p ) {
		$img  = get_the_post_thumbnail_url( $p, 'large' );
		$cats = get_the_terms( $p->ID, 'lis_listing_category' );
		return $img ? array( 'name' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), 'img' => $img, 'url' => get_permalink( $p ), 'cat' => ( $cats && ! is_wp_error( $cats ) ) ? html_entity_decode( $cats[0]->name, ENT_QUOTES, 'UTF-8' ) : '' ) : null;
	};
	$found = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => 'publish',
		'posts_per_page' => 60,
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
		'orderby'        => 'rand',
	) );
	$by_title = array();
	foreach ( $found as $p ) {
		$by_title[ strtolower( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) ] = $p;
	}
	foreach ( $names as $n ) {
		$p = isset( $by_title[ strtolower( $n ) ] ) ? $by_title[ strtolower( $n ) ] : get_page_by_title( $n, OBJECT, 'lis_listing' ); // phpcs:ignore
		if ( $p && 'publish' === $p->post_status ) {
			$i = $item( $p );
			if ( $i ) {
				$out['biz'][ $n ] = $i;
			}
		}
	}
	foreach ( $found as $p ) {
		$i = $item( $p );
		if ( $i ) {
			$out['pool'][] = $i;
		}
	}
	return $out;
}

function lis_directory_vf_categories() {
	$top = get_terms( array( 'taxonomy' => 'lis_listing_category', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'name' ) );
	$out = array();
	if ( is_wp_error( $top ) ) {
		return $out;
	}
	foreach ( $top as $t ) {
		$kids = get_terms( array( 'taxonomy' => 'lis_listing_category', 'hide_empty' => false, 'parent' => $t->term_id, 'orderby' => 'name' ) );
		$name = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		if ( $kids && ! is_wp_error( $kids ) ) {
			$group = array( array( $t->term_id, $name ) );
			foreach ( $kids as $k ) {
				$group[] = array( $k->term_id, html_entity_decode( $k->name, ENT_QUOTES, 'UTF-8' ) );
			}
			$out[] = array( $t->term_id, $name, $group );
		} else {
			$out[] = array( $t->term_id, $name );
		}
	}
	return $out;
}

/** The paid plans for the comparison table: live prices and a link that preselects each plan. */
function lis_directory_vf_plan_columns() {
	if ( ! function_exists( 'lis_directory_plan_tiers' ) ) {
		return array();
	}
	$out = array();
	foreach ( lis_directory_plan_tiers() as $key => $t ) {
		$lines = lis_directory_plan_price_lines( $key, $t );
		$out[] = array(
			'key'   => $key,
			'label' => $t['label'],
			'price' => html_entity_decode( $lines[0], ENT_QUOTES, 'UTF-8' ), // wc_price gives "&#36;"; the page escapes it again.
			'alt'   => html_entity_decode( $lines[1], ENT_QUOTES, 'UTF-8' ),
			'url'   => add_query_arg( 'plan', $key, lis_directory_vf_url( 'paid' ) ),
		);
	}
	return $out;
}

/**
 * Config plus verified.js, printed right after the empty box the script fills.
 * Parser-blocking on purpose (0.88.16), like the Add Listing wizard: the box is
 * filled before the footer is parsed, so the footer never paints first and jumps.
 */
function lis_directory_vf_config( array $extra = array() ) {
	$cfg = array_merge( array(
		'formUrl'  => lis_directory_vf_url( 'form' ),
		'listUrl'  => lis_directory_vf_url( 'list' ),
		'storyUrl' => lis_directory_vf_url( 'story' ),
		'paidUrl'  => lis_directory_vf_url( 'plans' ),
		'plans'    => lis_directory_vf_plan_columns(),
		'paidFrom' => (string) get_option( 'lis_directory_vf_paid_from', '' ),
	), $extra );
	$src = add_query_arg( 'ver', LIS_DIRECTORY_VERSION, LIS_DIRECTORY_URL . 'assets/js/verified.js' );
	return '<script>window.LIS_VF=Object.assign(window.LIS_VF||{},' . wp_json_encode( $cfg ) . ');</script>'
		. wp_get_script_tag( array( 'src' => esc_url( $src ), 'id' => 'lis-directory-verified-js' ) );
}

/* ------------------------------------------------------------------ */
/* Shortcodes                                                          */
/* ------------------------------------------------------------------ */

function lis_directory_vf_form_shortcode() {
	lis_directory_vf_assets();
	$extra = array(
		'action' => admin_url( 'admin-post.php' ),
		'nonce'  => wp_create_nonce( 'lis_verified_submit' ),
		'cats'   => lis_directory_vf_categories(),
	);
	if ( ! is_user_logged_in() ) {
		$extra['ajax']     = admin_url( 'admin-ajax.php' );
		$extra['acctNonce'] = wp_create_nonce( 'lis_vf_account' );
		$extra['lostUrl']  = lis_directory_vf_lost_url();
	}
	if ( is_user_logged_in() ) {
		$u             = wp_get_current_user();
		$extra['user'] = array( 'name' => trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name, 'email' => $u->user_email );
	}
	if ( isset( $_GET['lis_vf'] ) && 'sent' === $_GET['lis_vf'] ) { // phpcs:ignore
		$extra['done'] = array(
			'first' => isset( $_GET['n'] ) ? sanitize_text_field( wp_unslash( $_GET['n'] ) ) : '', // phpcs:ignore
			'biz'   => isset( $_GET['b'] ) ? sanitize_text_field( wp_unslash( $_GET['b'] ) ) : '', // phpcs:ignore
			'nolist' => ! empty( $_GET['nl'] ), // phpcs:ignore
		);
	}
	if ( isset( $_GET['lis_vf_error'] ) ) { // phpcs:ignore
		$errs           = array(
			'pass'    => 'Pick a password with at least 8 characters.',
			'photo'   => 'We couldn’t use that photo. Try a JPG or PNG under 10 MB.',
			'missing' => 'A few required things were missing. Please check the form and send it again.',
			'area'    => 'Pick your area, and if you’re in Coeur d’Alene or Spokane, tick that you serve customers up here.',
			'expired' => 'The page sat open too long. Please send it again.',
			'slow'    => 'Too many sends from this connection. Try again in an hour.',
		);
		$key            = sanitize_key( wp_unslash( $_GET['lis_vf_error'] ) ); // phpcs:ignore
		$extra['error'] = isset( $errs[ $key ] ) ? $errs[ $key ] : $errs['missing'];
	}
	$state = ( empty( $extra['done'] ) && empty( $extra['error'] ) ) ? lis_directory_vf_user_state_html() : '';
	if ( '' !== $state ) {
		return $state . '<div class="lis-vf-full" data-lis-vf="form" id="lis-vf-another" hidden></div>' . lis_directory_vf_config( $extra );
	}
	return '<div class="lis-vf-full" data-lis-vf="form"></div>' . lis_directory_vf_config( $extra );
}

/**
 * Signed-in owner already verified, or with a request still in the queue (0.78.18):
 * a status card replaces the form; "Verifying another business?" reveals it.
 * Returns '' when the form should show as normal.
 */
function lis_directory_vf_user_state_html() {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	$uid      = get_current_user_id();
	$verified = get_posts( array( 'post_type' => 'lis_listing', 'post_status' => array( 'publish', 'private' ), 'author' => $uid, 'posts_per_page' => 20, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true, 'meta_key' => '_lis_listing_verified', 'meta_value' => '1' ) ); // phpcs:ignore
	$queued   = get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'author' => $uid, 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => '_lis_vf_state', 'value' => array( 'pending', 'waiting' ), 'compare' => 'IN' ) ) ) );
	$verified = array_values( array_filter( $verified, function ( $p ) {
		return 'publish' === $p->post_status || get_post_meta( $p->ID, '_lis_vf_no_listing', true );
	} ) );
	if ( ! $verified && ! $queued ) {
		return '';
	}
	$names = function ( $posts ) {
		$t = array_map( function ( $p ) { return '<b>' . esc_html( get_post_field( 'post_title', $p ) ) . '</b>'; }, $posts ); // raw title: no "Private:" prefix.
		return count( $t ) > 1 ? implode( ', ', array_slice( $t, 0, -1 ) ) . ' and ' . end( $t ) : $t[0];
	};
	$html = '<div class="lis-vf-have mk-x"><div class="vfh-in">';
	if ( $verified ) {
		$html .= lis_directory_vf_seal_svg( 56, 'vfh-seal' ) . '<h1>You’re verified</h1><ul class="vfh-list">';
		foreach ( $verified as $p ) {
			$html .= '<li><span class="vfh-name">' . esc_html( get_post_field( 'post_title', $p ) ) . '</span>'
				. ( 'publish' === $p->post_status ? '<a href="' . esc_url( get_permalink( $p ) ) . '">See your listing</a>' : '<span class="vfh-note">No public listing</span>' ) . '</li>';
		}
		$html .= '</ul>';
		if ( $queued ) {
			$html .= '<p class="vfh-p">We’ve also got your submission for ' . $names( $queued ) . '. We’ll email you once it’s reviewed.</p>';
		}
	} else {
		$waiting = array_filter( $queued, function ( $p ) { return 'waiting' === get_post_meta( $p->ID, '_lis_vf_state', true ); } );
		$html   .= '<h1>We’ve got your submission</h1><p class="vfh-p">For ' . $names( $queued ) . '. We’ll email you once it’s reviewed.</p>';
		if ( $waiting ) {
			$html .= '<p class="vfh-p">We emailed you asking for a little more about ' . $names( array_values( $waiting ) ) . '. Reply to that email and we’ll pick it up.</p>';
		}
	}
	$html .= '<p class="vfh-actions"><a class="mk-btn vfh-btn" href="' . esc_url( home_url( '/account/listings/' ) ) . '">My Listings</a></p>'
		. '<p class="vfh-more"><button type="button" class="vfh-another" aria-controls="lis-vf-another" aria-expanded="false">Verifying another business?</button></p>'
		. '</div></div>'
		. '<script>(function(){var b=document.currentScript.previousElementSibling.querySelector(".vfh-another");b.addEventListener("click",function(){var f=document.getElementById("lis-vf-another");f.hidden=false;b.setAttribute("aria-expanded","true");b.closest(".lis-vf-have").classList.add("is-open");f.scrollIntoView({behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"auto":"smooth",block:"start"});});})();</script>';
	return $html;
}

/**
 * List your business = the "How it works" story plus the side-by-side table and FAQ, one page (0.78.9).
 * The older pine split (11) is kept in JS but no longer used by the shortcode.
 */
function lis_directory_vf_pine_shortcode() {
	return str_replace( 'data-lis-vf="story"', 'data-lis-vf="story" data-combo="1" id="how-it-works"', lis_directory_vf_story_shortcode() );
}

function lis_directory_vf_pine_old_shortcode() {
	lis_directory_vf_assets();
	$data = lis_directory_vf_photo_data( array( 'Spuds Waterfront Grill', 'Sandpoint Chocolate Company', 'Wheels-n-Waves', 'The Idaho Club', 'Sunnyside Hill Farmstand', 'Taco Tacos', 'The Peppered Mercantile', 'Sandpoint Cinema', 'Shingle Mill Blueberry Farm' ) );
	return '<div class="lis-vf-full" data-lis-vf="pine"></div>' . lis_directory_vf_config( $data );
}

function lis_directory_vf_story_shortcode() {
	lis_directory_vf_assets();
	$data = lis_directory_vf_photo_data( array( 'The Float House', 'Spuds Waterfront Grill', 'Sandpoint Chocolate Company', 'Uptown Bagel Co.', 'Shingle Mill Blueberry Farm', 'The Hydra Steakhouse', 'The Forge Artisan Pizza', 'Smokesmith Bar-B-Que', 'The Bernklau', 'Second Avenue Pizza', 'The View Cafe', 'The Squeeze Inn', 'Thai Nigiri Restaurant', 'Sunshine On Cedar', 'Talus Rock Retreat', 'Wheels-n-Waves', 'Sandpoint Cinema', 'The Idaho Club', 'Sandpoint Super Drug', 'Eichardt’s Pub Grill & Coffee', 'Army Surplus 1', 'Under The Sun', 'Taco Tacos', 'Jaden DuMars – Idaho Farm Bureau Insurance Agent' ) );
	return '<div class="lis-vf-full" data-lis-vf="story"></div>' . lis_directory_vf_config( $data );
}

/** 02 band, for the bottom of the homepage Our Services section. */
function lis_directory_vf_band_shortcode() {
	lis_directory_vf_assets();
	$data = lis_directory_vf_photo_data( array( 'Spuds Waterfront Grill', 'Sandpoint Chocolate Company', 'Wheels-n-Waves' ) );
	$pics = array_slice( array_values( $data['biz'] ), 0, 3 );
	$pics = array_merge( $pics, array_slice( $data['pool'], 0, 3 - count( $pics ) ) );
	$chk  = '<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4.5 10.5 3.5 3.5 7.5-8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	ob_start();
	?>
	<div class="lis-vf-band-wrap mk-x">
		<section class="d2-band vf-on-dark" aria-labelledby="lis-vf-band-h"><div class="d2-in">
			<div class="d2-copy"><p class="d2-kick">For local businesses</p>
				<h2 id="lis-vf-band-h">Get verified on Living in Sandpoint. It’s free.</h2>
				<ul class="d2-pts"><li><?php echo $chk; // phpcs:ignore ?>A verified badge and a card in the directory</li><li><?php echo $chk; // phpcs:ignore ?>Post in our Facebook group on Wednesdays</li><li><?php echo $chk; // phpcs:ignore ?>Bonner and Boundary county, plus CDA and Spokane businesses that serve us</li></ul>
			<div class="d2-cta"><a class="vf-btn vf-s1" href="<?php echo esc_url( lis_directory_vf_url( 'form' ) ); ?>"><?php echo lis_directory_vf_seal_svg( 18, 'vf-seal' ); // phpcs:ignore ?><span class="vf-w">Get verified free</span></a><p class="d2-note">Five minutes.</p></div></div>
			<div class="d2-pics" aria-hidden="true"><?php foreach ( $pics as $i => $b ) : ?><span class="d2-pic d2-pic<?php echo (int) $i; ?>" style="background-image:url('<?php echo esc_url( $b['img'] ); ?>')"></span><?php endforeach; ?></div>
		</div></section>
	</div>
	<?php
	return ob_get_clean();
}

/** 01: the line under the directory hero search. */
function lis_directory_vf_hero_line() {
	lis_directory_vf_assets();
	return '<p class="d1-line mk-x"><span>Run a business up here?</span> <a class="vf-btn vf-s3" href="' . esc_url( lis_directory_vf_url( 'form' ) ) . '">' . lis_directory_vf_seal_svg( 18, 'vf-seal' ) . '<span class="vf-w">Get verified free</span><svg class="vf-arrow" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 10h12M11 5l5 5-5 5"/></svg></a></p>';
}

/* ------------------------------------------------------------------ */
/* Header menu, phone tab, corner tag                                  */
/* ------------------------------------------------------------------ */

/** "Get verified" under Local Directory, right after Add Listing (desktop + mobile menus). */
function lis_directory_vf_menu_item( $items, $args ) {
	if ( false !== strpos( $items, 'lis-vf-menu' ) ) {
		return $items;
	}
	return preg_replace_callback( '#<li[^>]*>\s*<a[^>]*href="[^"]*/services/local-directory/add-listing/"[^>]*>.*?</a>\s*</li>#s', function ( $m ) {
		$li = $m[0];
		$li = preg_replace( '#href="[^"]*"#', 'href="' . esc_url( lis_directory_vf_url( 'form' ) ) . '"', $li, 1 );
		$li = preg_replace( '#\bid="menu-item-\d+"#', '', $li );
		$li = preg_replace( '#menu-item-\d+#', 'lis-vf-menu', $li );
		$li = preg_replace( '#\s*(current-menu-item|current_page_item)#', '', $li );
		$li = preg_replace( '#Add Listing(\s*</a>)#', 'Get verified$1', $li );
		return $m[0] . "\n" . $li;
	}, $items, 1 );
}

function lis_directory_vf_phone_tab( $tabs ) {
	if ( ! function_exists( 'lis_directory_phone_tabbar_current' ) || 'dir' !== lis_directory_phone_tabbar_current() ) {
		return $tabs;
	}
	$out = array();
	foreach ( $tabs as $t ) {
		if ( 'search' === $t[0] ) {
			$out[] = array( 'vf', 'Get verified', lis_directory_vf_url( 'form' ), lis_directory_vf_seal_svg( 23 ) );
		}
		$out[] = $t;
	}
	return $out;
}

function lis_directory_vf_user_has_listing( $user_id ) {
	return (bool) get_posts( array( 'post_type' => 'lis_listing', 'post_status' => array( 'publish', 'pending' ), 'author' => $user_id, 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ) );
}

/** 03: All Listings only, signed-in users, the first time only. */
function lis_directory_vf_corner_tag() {
	if ( ! is_user_logged_in() || ! is_singular() ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! has_shortcode( $post->post_content, 'lis_listing_grid' ) || false === strpos( $post->post_content, 'layout="photo"' ) ) {
		return;
	}
	$uid = get_current_user_id();
	if ( get_user_meta( $uid, '_lis_vf_tag_seen', true ) || lis_directory_vf_user_has_listing( $uid ) ) {
		return;
	}
	lis_directory_vf_assets();
	echo '<div data-lis-vf="corner" hidden></div>' . lis_directory_vf_config( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'tagNonce' => wp_create_nonce( 'lis_vf_tag_seen' ) ) ); // phpcs:ignore
}

function lis_directory_vf_tag_seen() {
	check_ajax_referer( 'lis_vf_tag_seen' );
	update_user_meta( get_current_user_id(), '_lis_vf_tag_seen', current_time( 'mysql' ) );
	wp_send_json_success();
}

/* ------------------------------------------------------------------ */
/* My Listings: the Facebook-group note for verified owners            */
/* ------------------------------------------------------------------ */

function lis_directory_vf_dashboard_note( $output, $tag ) {
	if ( 'lis_listing_dashboard' !== $tag || ! is_user_logged_in() ) {
		return $output;
	}
	// Same field and statuses as the Get verified status card: public listings, or private "no listing" ones.
	$ids = array_values( array_filter( get_posts( array( 'post_type' => 'lis_listing', 'post_status' => array( 'publish', 'private' ), 'author' => get_current_user_id(), 'posts_per_page' => 20, 'fields' => 'ids', 'no_found_rows' => true, 'meta_key' => '_lis_listing_verified', 'meta_value' => '1' ) ), function ( $id ) { // phpcs:ignore
		return 'publish' === get_post_status( $id ) || get_post_meta( $id, '_lis_vf_no_listing', true );
	} ) );
	if ( ! $ids ) {
		return $output;
	}
	lis_directory_vf_assets();
	$cal   = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>';
	$rules = '';
	foreach ( lis_directory_vf_rules() as $r ) {
		$rules .= '<li><span><b>' . esc_html( $r[0] ) . '</b>' . ( '' !== $r[1] ? ' ' . esc_html( $r[1] ) : '' ) . '</span></li>';
	}
	$next = lis_directory_vf_next_wednesday();
	$note = '<div class="mk-x lis-vf-own"><section class="d8-fb" aria-labelledby="lis-vf-fb-h"><div class="d8-fb-top"><span class="d8-fb-ic" aria-hidden="true">' . $cal . '</span><div>'
		. '<h2 id="lis-vf-fb-h">' . esc_html( get_post_field( 'post_title', $ids[0] ) ) . ' is verified. You can post in the Facebook group on Wednesdays.</h2>'
		. '<p>Here are the group rules:</p></div></div>'
		. '<ol class="d8-rules">' . $rules . '</ol>'
		. '<div class="d8-fb-act"><a class="vf-btn vf-s1" href="' . esc_url( lis_directory_vf_fb_url() ) . '" target="_blank" rel="noopener">Open the Facebook group</a><span class="d8-next">' . ( 'today' === $next ? '<b>Today is Wednesday.</b>' : 'Next Wednesday is <b>' . esc_html( $next ) . '</b>.' ) . '</span></div></section>'
		. '<p class="d8-up">Want more people to find you between Wednesdays? <a href="' . esc_url( lis_directory_vf_url( 'plans' ) ) . '">See paid listings</a>.</p></div>';
	return $note . $output;
}

/* ------------------------------------------------------------------ */
/* Submit                                                              */
/* ------------------------------------------------------------------ */

function lis_directory_vf_back( $args ) {
	$ref = wp_get_referer();
	$url = add_query_arg( $args, $ref ? remove_query_arg( array( 'lis_vf', 'lis_vf_error', 'n', 'b', 'nl' ), $ref ) : lis_directory_vf_url( 'form' ) );
	if ( ! empty( $_POST['lis_vf_xhr'] ) ) { // phpcs:ignore -- sent by verified.js so it can show upload progress.
		wp_send_json( array( 'url' => wp_validate_redirect( $url, lis_directory_vf_url( 'form' ) ) ) );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Get verified, signed out (0.78.21): the account step lives on step 3 with the email.
 * The email is checked live; an existing account signs in right there (password, no page
 * change), a new email picks a password and the account is made on send, then signed in.
 * Both endpoints are nonce'd. The email check is limited per IP; sign-in locks an email
 * or an IP for 15 minutes after 5 wrong passwords, on top of the login page's own checks.
 */
function lis_directory_vf_ip_key( $prefix ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return $prefix . md5( $ip );
}

/**
 * 0.88.8 (security review 2026-12-23, #3): this answers "does this email have an
 * account?", which the step needs to show Sign in or Create a password. Hiding the
 * answer would not stop the question being asked (the send itself would still
 * differ), so it is rationed instead: each connection may ask about 5 different
 * emails an hour. Asking again about one it already asked about is free, so typing,
 * fixing a typo and going back don't use it up.
 */
const LIS_DIRECTORY_VF_EC_MAX = 5;

function lis_directory_vf_email_check() {
	if ( is_user_logged_in() ) {
		wp_send_json_success( array( 'exists' => false ) );
	}
	if ( ! wp_verify_nonce( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '', 'lis_vf_account' ) ) {
		wp_send_json_error( array( 'reason' => 'nonce' ), 403 );
	}
	$email = strtolower( sanitize_email( isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '' ) );
	if ( ! is_email( $email ) ) {
		wp_send_json_success( array( 'exists' => false ) );
	}
	$key  = lis_directory_vf_ip_key( 'lis_vf_ec2_' );
	$seen = get_transient( $key );
	$seen = is_array( $seen ) ? $seen : array();
	$h    = md5( $email );
	if ( ! in_array( $h, $seen, true ) ) {
		if ( count( $seen ) >= LIS_DIRECTORY_VF_EC_MAX ) {
			wp_send_json_error( array( 'reason' => 'slow', 'msg' => 'Too many email checks from this connection. Try again in an hour, or sign in on the login page first.', 'url' => wp_login_url( wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) ), 429 );
		}
		$seen[] = $h;
		set_transient( $key, $seen, HOUR_IN_SECONDS );
	}
	wp_send_json_success( array( 'exists' => (bool) email_exists( $email ) ) );
}

/**
 * 0.88.8 (security review 2026-12-23, #1): the password goes through
 * wp_authenticate(), so every `authenticate` filter runs as on the login page
 * (Jetpack Protect, two-step plugins, WPUM's checks), then the cookie is set the
 * way wp_signon() sets it. Accounts that can edit posts (editors, admins) are
 * refused here and sent to the login page. This keeps its own limit: 5 wrong
 * passwords per email or per connection lock it for 15 minutes.
 */
function lis_directory_vf_signin() {
	if ( ! wp_verify_nonce( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '', 'lis_vf_account' ) ) {
		wp_send_json_error( array( 'msg' => 'The page sat open too long. Reload it and try again.' ), 403 );
	}
	$email = strtolower( sanitize_email( isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '' ) );
	$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore -- passwords are not sanitized.
	$ek    = 'lis_vf_si_e_' . md5( $email );
	$ik    = lis_directory_vf_ip_key( 'lis_vf_si_i_' );
	$locked = 'Too many wrong passwords. Try again in 15 minutes, or reset your password.';
	if ( (int) get_transient( $ek ) >= 5 || (int) get_transient( $ik ) >= 5 ) {
		wp_send_json_error( array( 'msg' => $locked, 'locked' => true ) );
	}
	$user = ( $email && '' !== $pass ) ? wp_authenticate( $email, $pass ) : new WP_Error( 'empty_password' );
	if ( is_wp_error( $user ) ) {
		$fe = (int) get_transient( $ek ) + 1;
		$fi = (int) get_transient( $ik ) + 1;
		set_transient( $ek, $fe, 15 * MINUTE_IN_SECONDS );
		set_transient( $ik, $fi, 15 * MINUTE_IN_SECONDS );
		$left = 5 - max( $fe, $fi );
		if ( $left <= 0 ) {
			wp_send_json_error( array( 'msg' => $locked, 'locked' => true ) );
		}
		// Core's own "wrong email or password" codes get our usual line. Anything else
		// came from a plugin on the authenticate chain (blocked, not confirmed, ...):
		// show its reason as plain text.
		$core = array( 'invalid_username', 'invalid_email', 'incorrect_password', 'empty_username', 'empty_password', 'authentication_failed' );
		$why  = in_array( $user->get_error_code(), $core, true ) ? '' : trim( wp_strip_all_tags( $user->get_error_message() ) );
		wp_send_json_error( array( 'msg' => '' !== $why ? $why : 'That password didn’t work. ' . ( 1 === $left ? '1 try left.' : $left . ' tries left.' ) ) );
	}
	delete_transient( $ek );
	if ( user_can( $user, 'edit_posts' ) ) {
		wp_send_json_error( array(
			'msg'   => 'This account can manage the site, so it signs in on the login page.',
			'url'   => wp_login_url( wp_get_referer() ? wp_get_referer() : home_url( '/' ) ),
			'staff' => true,
		) );
	}
	// The nonce for the send has to match the new session, so catch the cookie as it's set.
	add_action( 'set_logged_in_cookie', function ( $cookie ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;
	} );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	wp_set_current_user( $user->ID );
	do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore -- core hook, as wp_signon() fires it.
	wp_send_json_success( array(
		'nonce' => wp_create_nonce( 'lis_verified_submit' ),
		'listing' => wp_create_nonce( 'lis_listing_submit' ), // Add Listing's send, for the new session.
		'name'  => trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name,
		'email' => $user->user_email,
	) );
}

/**
 * Fresh nonces for a signed-out visitor (0.78.25). The form page is served from the WP.com
 * edge cache, so the nonces printed in it can be a day old; the form asks for new ones on load.
 */
function lis_directory_vf_nonces() {
	nocache_headers();
	wp_send_json_success( array(
		'acct'   => wp_create_nonce( 'lis_vf_account' ),
		'submit' => wp_create_nonce( 'lis_verified_submit' ),
		'listing' => wp_create_nonce( 'lis_listing_submit' ),
	) );
}

/** A password reset lifts the Get verified sign-in lock for that email and this connection (0.78.25). */
function lis_directory_vf_clear_lock( $user ) {
	if ( $user && ! empty( $user->user_email ) ) {
		delete_transient( 'lis_vf_si_e_' . md5( strtolower( $user->user_email ) ) );
	}
	delete_transient( lis_directory_vf_ip_key( 'lis_vf_si_i_' ) );
}

function lis_directory_vf_clear_lock_on_set( $password, $user_id ) {
	lis_directory_vf_clear_lock( get_userdata( $user_id ) );
}

/** Accounts made by Get verified get our Received email only, not the separate confirm-email one. */
function lis_directory_vf_skip_confirm( $require, $user_id ) {
	return ! empty( $GLOBALS['lis_vf_making_user'] ) ? false : $require;
}

/** WPUM's password-reset page if there is one, else WordPress's. */
function lis_directory_vf_lost_url() {
	$p = get_page_by_path( 'account/password-reset' );
	return ( $p && 'publish' === $p->post_status ) ? get_permalink( $p ) : wp_lostpassword_url();
}

function lis_directory_vf_upload( $field, $post_id ) {
	if ( empty( $_FILES[ $field ]['name'] ) ) { // phpcs:ignore
		return 0;
	}
	if ( ! function_exists( 'media_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
	}
	if ( (int) $_FILES[ $field ]['size'] > 10 * MB_IN_BYTES ) { // phpcs:ignore
		return new WP_Error( 'size', 'too big' );
	}
	$type = wp_check_filetype( sanitize_file_name( $_FILES[ $field ]['name'] ) ); // phpcs:ignore
	if ( ! in_array( $type['ext'], array( 'jpg', 'jpeg', 'png', 'webp', 'heic' ), true ) ) {
		return new WP_Error( 'type', 'bad type' );
	}
	return media_handle_upload( $field, $post_id );
}

/** Bonner / Boundary ZIPs, for quick checks. */
function lis_directory_vf_zip_county( $text ) {
	$zips = array(
		'Bonner County'   => array( '83804', '83809', '83811', '83813', '83821', '83822', '83825', '83836', '83840', '83841', '83848', '83852', '83856', '83860', '83864', '83865' ),
		'Boundary County' => array( '83805', '83826', '83845', '83847', '83853' ),
	);
	if ( preg_match( '/\b(8\d{4}|9\d{4})\b/', (string) $text, $m ) ) {
		foreach ( $zips as $county => $list ) {
			if ( in_array( $m[1], $list, true ) ) {
				return array( $m[1], $county );
			}
		}
		return array( $m[1], '' );
	}
	return array( '', '' );
}

/** Deletes a submission and the photos uploaded with it. */
function lis_directory_vf_delete_submission( $post_id ) {
	foreach ( get_attached_media( '', $post_id ) as $a ) {
		wp_delete_attachment( $a->ID, true );
	}
	wp_delete_post( $post_id, true );
}

/* ------------------------------------------------------------------ */
/* Paid listings (0.79.0)                                              */
/* ------------------------------------------------------------------ */

function lis_directory_vf_is_paid( $id ) {
	return (bool) get_post_meta( $id, '_lis_vf_paid', true );
}

/** "Featured", "Vendor Showcase"…: the top tier bought, from the Add Listing plan. */
function lis_directory_vf_plan_label( $id ) {
	$tiers = array_filter( explode( ',', (string) get_post_meta( $id, '_lis_listing_pending_tier', true ) ) );
	$names = array( 'standard' => 'Standard', 'featured' => 'Featured', 'showcase' => 'Vendor Showcase' );
	$top   = $tiers ? end( $tiers ) : '';
	return isset( $names[ $top ] ) ? $names[ $top ] : '';
}

/** Paid for (any tier, first order): an Add Listing listing goes into the queue. Renewals and upgrades don't. */
function lis_directory_vf_on_paid( $listing_id, $tier ) {
	if ( ! lis_directory_vf_is_paid( $listing_id ) || get_post_meta( $listing_id, '_lis_vf_state', true ) ) {
		return;
	}
	lis_directory_vf_paid_enqueue( $listing_id );
}

function lis_directory_vf_paid_enqueue( $id ) {
	update_post_meta( $id, '_lis_vf_state', 'pending' );
	update_post_meta( $id, '_lis_vf_submitted', current_time( 'mysql' ) );
	lis_directory_vf_email( $id, 'received' );
	$notify = (string) get_option( 'lis_directory_vf_notify', '' );
	if ( is_email( $notify ) ) {
		$plan = lis_directory_vf_plan_label( $id );
		wp_mail( $notify, 'New verified request (paid' . ( $plan ? ', ' . $plan : '' ) . '): ' . get_post_field( 'post_title', $id ), get_post_meta( $id, '_lis_vf_contact', true ) . ' paid for ' . get_post_field( 'post_title', $id ) . ". It's live without the badge until you approve it.\n\n" . admin_url( 'edit.php?post_type=lis_listing&page=lis_verified' ) );
	}
}

/**
 * "Verify existing listing instead" on a paid duplicate: the plan moves to the listing
 * already in the directory: plan meta, the order and subscription line items that point
 * at the listing, and a Vendor Showcase entry if there is one.
 */
function lis_directory_vf_move_plan( $from, $to ) {
	$keys = array( '_lis_listing_standard_active', '_lis_listing_standard_order_id', '_lis_listing_standard_via_featured', '_lis_listing_standard_via_showcase', '_lis_listing_featured', '_lis_listing_featured_order_id', '_lis_listing_featured_via_showcase', '_lis_listing_paid_order_id', '_lis_listing_pending_tier', '_lis_listing_pending_billing' );
	foreach ( $keys as $k ) {
		$v = get_post_meta( $from, $k, true );
		if ( '' !== $v && null !== $v ) {
			update_post_meta( $to, $k, $v );
		}
	}
	delete_post_meta( $to, '_lis_listing_expiry' ); // a subscription keeps it live now, same as on payment.
	delete_post_meta( $to, '_lis_listing_expired' );
	$order_id = (int) get_post_meta( $from, '_lis_listing_paid_order_id', true );
	if ( $order_id && function_exists( 'wc_get_order' ) ) {
		$orders = array( wc_get_order( $order_id ) );
		if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			$orders = array_merge( $orders, array_values( wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => 'any' ) ) ) );
		}
		foreach ( array_filter( $orders ) as $o ) {
			$changed = false;
			foreach ( $o->get_items() as $item ) {
				if ( (int) $item->get_meta( '_lis_listing_id' ) === (int) $from ) {
					$item->update_meta_data( '_lis_listing_id', (int) $to );
					$item->save();
					$changed = true;
				}
			}
			if ( $changed ) {
				$o->add_order_note( sprintf( 'Verified queue: listing #%d was a duplicate, so this plan now belongs to listing #%d.', $from, $to ) );
			}
		}
	}
	$vendor = function_exists( 'lis_directory_get_vendor_for_listing' ) ? (int) lis_directory_get_vendor_for_listing( $from ) : 0;
	if ( $vendor ) {
		update_post_meta( $vendor, '_lis_pv_listing_id', $to );
		update_post_meta( $vendor, '_lis_pv_link_url', get_permalink( $to ) );
	}
	do_action( 'lis_directory_listing_paid', $to, 'standard' ); // e.g. a free-listing gift on $to ends now it pays.
}

/** Paid duplicates can only merge into a listing the payer will own. */
function lis_directory_vf_can_merge( $sub_id, $existing ) {
	if ( ! lis_directory_vf_is_paid( $sub_id ) ) {
		return true;
	}
	return lis_directory_vf_merge_takes_over( $sub_id, $existing ) || (int) get_post_field( 'post_author', $sub_id ) === (int) get_post_field( 'post_author', $existing );
}

function lis_directory_vf_handle_submit() {
	// Signed in or out (0.78.25): signed-out pages fetch a fresh nonce on load, so a cached page still sends a good one.
	if ( ! wp_verify_nonce( isset( $_POST['_lis_vf_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_lis_vf_nonce'] ) ) : '', 'lis_verified_submit' ) ) {
		lis_directory_vf_back( array( 'lis_vf_error' => 'expired' ) );
	}
	$g = function ( $k ) {
		return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore
	};
	if ( '' !== $g( 'lis_vf_hp' ) ) {
		lis_directory_vf_back( array( 'lis_vf' => 'sent' ) );
	}
	$name    = $g( 'name' );
	$cat     = (int) $g( 'category' );
	$desc    = mb_substr( isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '', 0, 150 ); // phpcs:ignore
	$area    = $g( 'area' );
	$serves  = ! empty( $_POST['serves'] ); // phpcs:ignore
	$address = isset( $_POST['address'] ) ? trim( preg_replace( '/\s*\n\s*/', ', ', sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) ) ) : ''; // phpcs:ignore
	$phone   = $g( 'phone' );
	$website = isset( $_POST['website'] ) && '' !== trim( wp_unslash( $_POST['website'] ) ) ? lis_directory_normalize_url( wp_unslash( $_POST['website'] ) ) : ''; // phpcs:ignore
	$who     = $g( 'your_name' );
	$email   = sanitize_email( isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '' ); // phpcs:ignore
	// Proof: a storefront/sign/truck photo is required; the Google link is optional (recommended).
	$kind    = 'photo';
	$no_list = 'no' === $g( 'listing' ); // verified for the Facebook group only, no public listing.
	$proof   = $g( 'proof_gbp' );

	if ( '' === $name || ! $cat || ! term_exists( $cat, 'lis_listing_category' ) || ( ! $no_list && '' === $desc ) || '' === $address || '' === $phone || '' === $who || ! is_email( $email ) || ( ! $no_list && empty( $_FILES['photo']['name'] ) ) || empty( $_FILES['proof_photo']['name'] ) ) { // phpcs:ignore
		lis_directory_vf_back( array( 'lis_vf_error' => 'missing' ) );
	}
	if ( ! in_array( $area, array( 'bonner', 'boundary', 'cda', 'spokane' ), true ) || ( in_array( $area, array( 'cda', 'spokane' ), true ) && ! $serves ) ) {
		lis_directory_vf_back( array( 'lis_vf_error' => 'area' ) );
	}

	// The account: signed-in user, or a new one made from the email.
	if ( is_user_logged_in() ) {
		$uid = get_current_user_id();
	} else {
		if ( email_exists( $email ) ) {
			// The form signs existing accounts in on step 3; if one slips through, send them back there.
			wp_send_json( array( 'signin' => 1 ) );
		}
		$pass = isset( $_POST['account_pass'] ) ? (string) wp_unslash( $_POST['account_pass'] ) : ''; // phpcs:ignore -- passwords are not sanitized.
		if ( strlen( $pass ) < 8 ) {
			lis_directory_vf_back( array( 'lis_vf_error' => 'pass' ) );
		}
		// 3 signed-out sends per IP per hour; once signed in (the account below), retries don't count.
		$rk = lis_directory_vf_ip_key( 'lis_vf_sub_i_' );
		$rn = (int) get_transient( $rk );
		if ( $rn >= 3 ) {
			lis_directory_vf_back( array( 'lis_vf_error' => 'slow' ) );
		}
		set_transient( $rk, $rn + 1, HOUR_IN_SECONDS );
		$base  = sanitize_user( strtolower( strtok( $email, '@' ) ), true );
		$login = $base ? $base : 'business';
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$parts = preg_split( '/\s+/', $who, 2 );
		$GLOBALS['lis_vf_making_user'] = true; // no confirm-email email; they get our Received email.
		$uid   = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'first_name' => $parts[0], 'last_name' => isset( $parts[1] ) ? $parts[1] : '', 'display_name' => $who, 'role' => get_option( 'default_role', 'subscriber' ) ) );
		if ( is_wp_error( $uid ) ) {
			lis_directory_vf_back( array( 'lis_vf_error' => 'missing' ) );
		}
		$GLOBALS['lis_vf_making_user'] = false;
		update_user_meta( $uid, '_lis_vf_created', 1 );
		// Signed in from here on with the password they picked, so a retry (bad photo, say) needs no sign-in.
		wp_set_auth_cookie( $uid, true, is_ssl() );
		wp_set_current_user( $uid );
	}

	$post_id = wp_insert_post( array(
		'post_type'      => 'lis_listing',
		'post_title'     => $name,
		'post_content'   => $desc,
		'post_status'    => 'pending',
		'post_author'    => $uid,
		'comment_status' => 'open',
	), true );
	if ( is_wp_error( $post_id ) ) {
		lis_directory_vf_back( array( 'lis_vf_error' => 'missing' ) );
	}
	wp_set_object_terms( $post_id, array( $cat ), 'lis_listing_category' );
	$meta = array(
		'_lis_listing_type'      => 'local-business',
		'_lis_listing_address'   => $address,
		'_lis_listing_phone'     => $phone,
		'_lis_listing_website'   => $website,
		'_lis_listing_email'     => $email,
		'_lis_listing_tagline'   => $desc,
		'_lis_vf_request'        => 1,
		'_lis_vf_no_listing'     => $no_list ? 1 : 0,
		'_lis_vf_state'          => 'pending',
		'_lis_vf_area'           => $area,
		'_lis_vf_serves'         => $serves ? 1 : 0,
		'_lis_vf_contact'        => $who,
		'_lis_vf_proof_kind'     => $kind,
		'_lis_vf_proof'          => $proof,
		'_lis_vf_submitted'      => current_time( 'mysql' ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $post_id, $k, $v );
	}
	$photo = $no_list && empty( $_FILES['photo']['name'] ) ? 0 : lis_directory_vf_upload( 'photo', $post_id ); // phpcs:ignore
	if ( ! $no_list && ( is_wp_error( $photo ) || ! $photo ) ) {
		lis_directory_vf_delete_submission( $post_id );
		lis_directory_vf_back( array( 'lis_vf_error' => 'photo' ) );
	}
	if ( $photo && ! is_wp_error( $photo ) ) {
		set_post_thumbnail( $post_id, $photo );
	}
	$logo = lis_directory_vf_upload( 'logo', $post_id );
	if ( $logo && ! is_wp_error( $logo ) ) {
		update_post_meta( $post_id, '_lis_listing_logo_id', $logo );
	}
	$pp = lis_directory_vf_upload( 'proof_photo', $post_id );
	if ( is_wp_error( $pp ) || ! $pp ) {
		lis_directory_vf_delete_submission( $post_id ); // the proof photo is required, same as the cover.
		lis_directory_vf_back( array( 'lis_vf_error' => 'photo' ) );
	}
	update_post_meta( $post_id, '_lis_vf_proof_photo', $pp );

	lis_directory_vf_email( $post_id, 'received' );
	$notify = (string) get_option( 'lis_directory_vf_notify', '' );
	if ( is_email( $notify ) ) {
		wp_mail( $notify, 'New verified request: ' . $name, "{$who} sent {$name} for review.\n\n" . admin_url( 'edit.php?post_type=lis_listing&page=lis_verified' ) );
	}
	$first = strtok( $who, ' ' );
	lis_directory_vf_back( array( 'lis_vf' => 'sent', 'n' => $first, 'b' => $name, 'nl' => $no_list ? 1 : 0 ) );
}

/* ------------------------------------------------------------------ */
/* Emails                                                              */
/* ------------------------------------------------------------------ */

/** Returns array( subject, body ) for a submission. $note = the reviewer's own words, if any. */
function lis_directory_vf_email_text( $post_id, $kind, $note = '', $reason = '', $target = 0 ) {
	$site  = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$card  = $target ? $target : $post_id; // "Verify existing listing instead": the email points at the listing already in the directory.
	$title = html_entity_decode( get_post_field( 'post_title', $card ), ENT_QUOTES, 'UTF-8' );
	$who   = (string) get_post_meta( $post_id, '_lis_vf_contact', true );
	$hi    = $who ? 'Hi ' . strtok( $who, ' ' ) . ',' : 'Hi,';
	$note  = trim( $note );
	$paid  = lis_directory_vf_is_paid( $post_id );
	switch ( $kind ) {
		case 'approved':
			$rules = '';
			foreach ( lis_directory_vf_rules() as $r ) {
				$rules .= '- ' . trim( $r[0] . ' ' . $r[1] ) . "\n";
			}
			if ( ! $target && get_post_meta( $post_id, '_lis_vf_no_listing', true ) ) {
				return array( "You’re verified on {$site}", "{$hi}\n\n" . ( $note ? $note . "\n\n" : '' ) . "{$title} is verified. You asked not to have a public listing, so nothing shows in the directory.\n\n"
					. "You can now post in the {$site} Facebook group.\n{$rules}\nWhen you ask to join or post, use your business name so the admins can match it.\n" . lis_directory_vf_fb_url() . "\n\n"
					. "Want a listing later? It’s free to add one from My Listings:\n" . home_url( '/account/listings/' ) . "\n\n{$site}" );
			}
			return array( "You’re verified on {$site}", "{$hi}\n\n" . ( $note ? $note . "\n\n" : '' ) . "{$title} is verified. Your " . ( $paid ? 'listing' : 'card' ) . " is live in the directory with the verified badge:\n" . get_permalink( $card ) . "\n\n"
				. "You can now post in the {$site} Facebook group.\n{$rules}\nWhen you ask to join or post, use the name on your listing so the admins can match it.\n" . lis_directory_vf_fb_url() . "\n\n"
				. "You can add your hours and fix anything on your " . ( $paid ? 'listing' : 'card' ) . " from My Listings:\n" . home_url( '/account/listings/' ) . "\n\n"
				. ( $paid ? '' : "Want more people to find you? Paid plans add visibility:\n" . lis_directory_vf_url( 'plans' ) . "\n\n" ) . $site );
		case 'more':
			return array( "One more thing for your {$site} listing", "{$hi}\n\nThanks for sending {$title}. Before we can verify it, we need one more thing:\n\n" . ( $note ? $note : 'A Google Business Profile link, or a photo of your sign or storefront.' ) . "\n\nReply to this email.\n\n{$site}" );
		case 'rejected':
			$why = array(
				'real'   => 'We couldn’t confirm the business from what you sent. If you reply with a Google Business Profile link or a photo of your sign or storefront, we’ll take another look.',
				'area'   => 'Verified is for businesses in Bonner and Boundary county, and Coeur d’Alene or Spokane businesses that serve customers up here. From what you sent, yours doesn’t look like it fits yet. If we got that wrong, just reply.',
				'dupe'   => 'Your business is already in the directory. Reply and we’ll add the verified badge to that listing instead.',
				'notbiz' => 'Verified is for local businesses with customers here, so we can’t approve this one.',
				'other'  => '',
			);
			$text = isset( $why[ $reason ] ) ? $why[ $reason ] : '';
			return array( "About your {$site} submission", "{$hi}\n\nThanks for sending {$title}. We weren’t able to verify it this time.\n\n" . ( $paid ? "Your listing stays live in the directory, without the verified badge.\n\n" : '' ) . trim( $text . ( $note ? "\n\n" . $note : '' ) ) . "\n\n{$site}" );
		default:
			if ( $paid ) {
				$live = 'publish' === get_post_status( $post_id ) ? "It’s live in the directory now:\n" . get_permalink( $post_id ) . "\n\n" : '';
				return array( "We got your {$site} listing", "{$hi}\n\nThanks for listing {$title}. {$live}We check every new listing before it gets the verified badge. We’ll email you when that’s done.\n\n{$site}" );
			}
			return array( "We got your {$site} submission", "{$hi}\n\nThanks for sending {$title}. We’ll email you when it’s reviewed.\n\n{$site}" );
	}
}

function lis_directory_vf_email( $post_id, $kind, $note = '', $reason = '', $target = 0 ) {
	$to = (string) get_post_meta( $post_id, '_lis_listing_email', true );
	if ( ! is_email( $to ) ) {
		$owner = get_userdata( (int) get_post_field( 'post_author', $post_id ) );
		$to    = $owner ? $owner->user_email : '';
	}
	if ( ! is_email( $to ) ) {
		return false;
	}
	list( $subject, $body ) = lis_directory_vf_email_text( $post_id, $kind, $note, $reason, $target );
	return wp_mail( $to, $subject, $body, array( 'Reply-To: ' . get_option( 'admin_email' ) ) );
}

/* ------------------------------------------------------------------ */
/* Review queue (wp-admin)                                             */
/* ------------------------------------------------------------------ */

function lis_directory_vf_cap() {
	return apply_filters( 'lis_directory_vf_cap', 'edit_others_posts' );
}

function lis_directory_vf_count( $state = 'pending' ) {
	$q = new WP_Query( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_lis_vf_state', 'value' => $state ) ) ) );
	return (int) $q->found_posts;
}

function lis_directory_vf_menu() {
	$n = lis_directory_vf_count( 'pending' );
	add_submenu_page( 'edit.php?post_type=lis_listing', 'Verified queue', 'Verified queue' . ( $n ? ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . $n . '</span></span>' : '' ), lis_directory_vf_cap(), 'lis_verified', 'lis_directory_vf_render_queue' );
}

function lis_directory_vf_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'lis_verified' ) ) {
		return;
	}
	wp_enqueue_style( 'lis-directory-verified-admin', LIS_DIRECTORY_URL . 'assets/css/verified-admin.css', array(), LIS_DIRECTORY_VERSION );
}

function lis_directory_vf_queue_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=lis_listing&page=lis_verified' ) );
}

/** A published listing with the same name as this submission, or 0. */
function lis_directory_vf_dupe_id( $post ) {
	$dupe = get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'title' => $post->post_title, 'posts_per_page' => 1, 'fields' => 'ids', 'post__not_in' => array( $post->ID ) ) );
	return $dupe ? (int) $dupe[0] : 0;
}

/**
 * Whether "Verify existing listing instead" hands the existing listing to the submitter:
 * only when it has no owner or a staff owner (imported listings belong to an admin), and the
 * submitter isn't staff. The queue says so on the card and asks before doing it.
 */
function lis_directory_vf_merge_takes_over( $sub_id, $existing ) {
	$sub_uid = (int) get_post_field( 'post_author', $sub_id );
	$owner   = (int) get_post_field( 'post_author', $existing );
	return $sub_uid && $sub_uid !== $owner && ( ! $owner || user_can( $owner, 'edit_others_posts' ) ) && ! user_can( $sub_uid, 'edit_others_posts' );
}

function lis_directory_vf_checks( $post ) {
	$out   = array();
	$area  = (string) get_post_meta( $post->ID, '_lis_vf_area', true );
	$addr  = (string) get_post_meta( $post->ID, '_lis_listing_address', true );
	list( $zip, $county ) = lis_directory_vf_zip_county( $addr );
	if ( in_array( $area, array( 'cda', 'spokane' ), true ) ) {
		$out[] = array( 'warn', 'Outside Bonner and Boundary. They ticked “we serve customers up here”.' );
	} elseif ( $county ) {
		$out[] = array( 'ok', "ZIP {$zip} is in {$county}" );
	} elseif ( $zip ) {
		$out[] = array( 'warn', "ZIP {$zip} isn’t a Bonner or Boundary ZIP. Check the address." );
	} else {
		$out[] = array( 'info', 'No ZIP in the address, so the area is their word for now.' );
	}
	$dupe  = lis_directory_vf_dupe_id( $post );
	$out[] = $dupe ? array( 'warn', 'A listing with this name is already in the directory: ' . get_permalink( $dupe ) ) : array( 'ok', 'Not in the directory yet' );
	if ( $dupe && ! lis_directory_vf_can_merge( $post->ID, $dupe ) ) {
		$out[] = array( 'warn', 'That listing belongs to someone else, so this paid plan can’t move to it. Reject or take this one down instead.' );
	} elseif ( $dupe && lis_directory_vf_merge_takes_over( $post->ID, $dupe ) ) {
		$out[] = array( 'warn', 'Verify existing listing instead also makes ' . (string) get_post_meta( $post->ID, '_lis_listing_email', true ) . ' the owner of that listing' . ( lis_directory_vf_is_paid( $post->ID ) ? ' and moves their paid plan to it' : '' ) . '. Only use it if the proof shows they run it.' );
	}
	$web   = (string) get_post_meta( $post->ID, '_lis_listing_website', true );
	$email = (string) get_post_meta( $post->ID, '_lis_listing_email', true );
	if ( $web && $email ) {
		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( $web, PHP_URL_HOST ) );
		$dom  = strtolower( substr( strrchr( $email, '@' ), 1 ) );
		if ( $host && $dom === strtolower( $host ) ) {
			$out[] = array( 'ok', 'Their email matches their website, so they likely run it' );
		}
	}
	if ( ! $web ) {
		$out[] = array( 'info', 'No website.' );
	}
	return $out;
}

function lis_directory_vf_proof_html( $post ) {
	$kind  = (string) get_post_meta( $post->ID, '_lis_vf_proof_kind', true );
	$proof = (string) get_post_meta( $post->ID, '_lis_vf_proof', true );
	if ( 'gbp' === $kind ) {
		$url = lis_directory_normalize_url( $proof );
		return '<div class="q7-proof"><span class="q7-pk">Google Business Profile</span><a class="q7-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $proof ) . ' ↗</a></div>';
	}
	if ( 'photo' === $kind ) {
		$pid = (int) get_post_meta( $post->ID, '_lis_vf_proof_photo', true );
		$src = $pid ? wp_get_attachment_image_url( $pid, 'medium' ) : '';
		$out = '<div class="q7-proof"><span class="q7-pk">Storefront photo</span>' . ( $src ? '<a href="' . esc_url( wp_get_attachment_url( $pid ) ) . '" target="_blank" rel="noopener"><span class="q7-proofimg" style="background-image:url(\'' . esc_url( $src ) . '\')" role="img" aria-label="Storefront photo"></span></a>' : '<i>No photo came through</i>' ) . '</div>';
		$out .= '' !== $proof
			? '<div class="q7-proof"><span class="q7-pk">Google Business Profile</span><a class="q7-link" href="' . esc_url( lis_directory_normalize_url( $proof ) ) . '" target="_blank" rel="noopener">' . esc_html( $proof ) . ' ↗</a></div>'
			: '<div class="q7-proof"><span class="q7-pk">Google Business Profile</span><i>None given</i></div>';
		return $out;
	}
	if ( 'license' === $kind ) {
		$q = rawurlencode( $proof );
		return '<div class="q7-proof"><span class="q7-pk">License number</span><b>' . esc_html( $proof ) . '</b> <a class="q7-link" href="https://sosbiz.idaho.gov/search/business" target="_blank" rel="noopener">Idaho SOS ↗</a> <a class="q7-link" href="https://secure.dor.wa.gov/gteunauth/_/" target="_blank" rel="noopener">WA lookup ↗</a></div>';
	}
	return '<div class="q7-proof"><span class="q7-pk">Something else</span><q>' . esc_html( $proof ) . '</q></div>';
}

function lis_directory_vf_render_queue() {
	if ( ! current_user_can( lis_directory_vf_cap() ) ) {
		return;
	}
	$tabs  = array( 'pending' => 'Pending', 'waiting' => 'Waiting on them', 'approved' => 'Approved', 'rejected' => 'Rejected', 'removed' => 'Taken down' );
	$state = isset( $_GET['state'] ) && isset( $tabs[ $_GET['state'] ] ) ? sanitize_key( $_GET['state'] ) : 'pending'; // phpcs:ignore
	$subs  = get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'pending' === $state ? 'ASC' : 'DESC', 'meta_query' => array( array( 'key' => '_lis_vf_state', 'value' => $state ) ) ) );
	$areas = array( 'bonner' => 'Bonner County', 'boundary' => 'Boundary County', 'cda' => 'Coeur d’Alene area', 'spokane' => 'Spokane area' );
	$done  = isset( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : ''; // phpcs:ignore
	$msgs  = array( 'approved' => 'Approved. The card is live and the email went out.', 'approved_nl' => 'Approved, with no public listing. The email went out.', 'more' => 'Asked for more. The email went out.', 'rejected' => 'Rejected. The email went out.', 'undo' => 'Moved back to Pending. No email sent.', 'merged' => 'The existing listing is verified, the duplicate is deleted, and the email went out.', 'settings' => 'Saved.', 'approved_paid' => 'Approved. The badge is on and the email went out.', 'rejected_paid' => 'Rejected. The listing stays live without the badge, and the email went out.', 'removed' => 'Taken down. It’s unpublished and waiting on a refund decision. No email went out.', 'refund' => 'Refund decision saved.' );
	$reasons = array( 'real' => 'Couldn’t confirm it’s a real business', 'area' => 'Outside our area', 'dupe' => 'Already listed', 'notbiz' => 'Not a local business', 'other' => 'Something else' );
	?>
	<div class="wrap q7">
		<header class="q7-head"><h1>Verified queue</h1><p>Each business that asked to be verified. Check the proof, then Approve, Ask for more, or Reject. Every choice emails them. Verified is free and lets them post in the Facebook group on Wednesdays. Paid listings are already live: Approve adds the badge, Reject leaves them live without it, and Take down is for ones that are fake or not local.</p></header>
		<?php if ( isset( $msgs[ $done ] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msgs[ $done ] ); ?></p></div><?php endif; ?>
		<form class="q7-settings" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_settings' ); ?><input type="hidden" name="action" value="lis_vf_settings">
			<label for="q7-notify">Email new requests to</label> <input type="email" id="q7-notify" name="notify" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'lis_directory_vf_notify', '' ) ); ?>" placeholder="Nobody"> <button type="submit" class="button">Save</button></form>
		<nav class="q7-tabs" aria-label="Queue"><?php foreach ( $tabs as $k => $label ) : ?><a href="<?php echo esc_url( lis_directory_vf_queue_url( array( 'state' => $k ) ) ); ?>"<?php echo $k === $state ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?> <span class="q7-n">(<?php echo (int) lis_directory_vf_count( $k ); ?>)</span></a><?php endforeach; ?></nav>
		<div class="q7-grid"><div class="q7-list">
		<?php if ( ! $subs ) : ?><p class="q7-empty">Nothing here.</p><?php endif; ?>
		<?php
		foreach ( $subs as $p ) :
			$m    = function ( $k ) use ( $p ) { return (string) get_post_meta( $p->ID, $k, true ); };
			$cats = get_the_terms( $p->ID, 'lis_listing_category' );
			$img  = get_the_post_thumbnail_url( $p, 'medium' );
			$when = $m( '_lis_vf_submitted' );
			?>
			<article class="q7-card" data-id="<?php echo (int) $p->ID; ?>" aria-labelledby="q7-n<?php echo (int) $p->ID; ?>">
				<div class="q7-photo" style="background-image:url('<?php echo esc_url( $img ); ?>')"></div>
				<div class="q7-main">
					<p class="q7-when"><?php echo esc_html( $when ? human_time_diff( strtotime( $when ), current_time( 'timestamp' ) ) . ' ago' : '' ); ?> · from <?php echo esc_html( $m( '_lis_vf_contact' ) ); ?> · <?php echo esc_html( $m( '_lis_listing_email' ) ); ?></p>
					<h2 id="q7-n<?php echo (int) $p->ID; ?>"><?php echo esc_html( get_the_title( $p ) ); ?></h2>
					<p class="q7-tags"><?php if ( function_exists( 'lis_directory_listing_owner_hidden' ) && lis_directory_listing_owner_hidden( $p->ID ) ) : ?><span class="q7-hidden">Hidden by owner</span><?php endif; ?><?php if ( $cats && ! is_wp_error( $cats ) ) : ?><span><?php echo esc_html( html_entity_decode( $cats[0]->name ) ); ?></span><?php endif; ?><?php if ( isset( $areas[ $m( '_lis_vf_area' ) ] ) ) : ?><span class="q7-area"><?php echo esc_html( $areas[ $m( '_lis_vf_area' ) ] ); ?></span><?php endif; ?><?php if ( $m( '_lis_vf_serves' ) ) : ?><span>Serves customers up here</span><?php endif; ?><?php if ( $m( '_lis_vf_no_listing' ) ) : ?><span class="q7-nolist">No listing, Facebook only</span><?php endif; ?><?php if ( $m( '_lis_vf_paid' ) ) : $plan = lis_directory_vf_plan_label( $p->ID ); ?><span class="q7-paid">Paid<?php echo $plan ? ' · ' . esc_html( $plan ) : ''; ?></span><?php endif; ?><?php if ( 'needed' === $m( '_lis_vf_refund' ) ) : ?><span class="q7-refund">Refund decision needed</span><?php elseif ( $m( '_lis_vf_refund' ) ) : ?><span><?php echo 'refunded' === $m( '_lis_vf_refund' ) ? 'Refunded' : 'No refund'; ?></span><?php endif; ?></p>
					<dl class="q7-dl"><dt>About</dt><dd><?php echo esc_html( $m( '_lis_listing_tagline' ) ); ?></dd><dt>Address</dt><dd><?php echo esc_html( $m( '_lis_listing_address' ) ); ?></dd><dt>Phone</dt><dd><?php echo esc_html( $m( '_lis_listing_phone' ) ); ?></dd><dt>Website</dt><dd><?php echo $m( '_lis_listing_website' ) ? '<a href="' . esc_url( $m( '_lis_listing_website' ) ) . '" target="_blank" rel="noopener">' . esc_html( $m( '_lis_listing_website' ) ) . '</a>' : '<i>None given (optional)</i>'; ?></dd></dl>
					<?php echo lis_directory_vf_proof_html( $p ); // phpcs:ignore -- escaped inside. ?>
					<ul class="q7-checks"><?php foreach ( lis_directory_vf_checks( $p ) as $c ) : ?><li class="q7-c q7-c-<?php echo esc_attr( $c[0] ); ?>"><?php echo 'ok' === $c[0] ? '✓' : ( 'warn' === $c[0] ? '!' : 'i' ); ?><span><?php echo esc_html( $c[1] ); ?></span></li><?php endforeach; ?></ul>
					<?php if ( $m( '_lis_vf_note' ) ) : ?><p class="q7-mynote"><b>Your note:</b> <?php echo esc_html( $m( '_lis_vf_note' ) ); ?></p><?php endif; ?>
				</div>
				<div class="q7-act">
					<?php if ( in_array( $state, array( 'pending', 'waiting' ), true ) ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="approve"><input type="hidden" name="note" value="" class="q7-approve-note-in"><button type="submit" class="q7-b q7-approve">Approve</button></form>
						<?php $dupe = lis_directory_vf_dupe_id( $p ); if ( $dupe && lis_directory_vf_can_merge( $p->ID, $dupe ) ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="merge"><button type="submit" class="q7-b q7-approve" onclick="return confirm(this.dataset.ask)" data-ask="<?php echo esc_attr( 'Verify ' . get_post_field( 'post_title', $dupe ) . ' (#' . $dupe . ')' . ( lis_directory_vf_merge_takes_over( $p->ID, $dupe ) ? ', make ' . (string) get_post_meta( $p->ID, '_lis_listing_email', true ) . ' its owner' : '' ) . ( $m( '_lis_vf_paid' ) ? ', move their paid plan to it' : '' ) . ', delete this submission and email them?' ); ?>">Verify existing listing instead</button></form><?php endif; ?>
						<button type="button" class="q7-b q7-more" data-open="more" data-id="<?php echo (int) $p->ID; ?>">Ask for more</button>
						<button type="button" class="q7-b q7-reject" data-open="reject" data-id="<?php echo (int) $p->ID; ?>">Reject…</button>
						<?php if ( $m( '_lis_vf_paid' ) ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="takedown"><button type="submit" class="q7-b q7-reject" onclick="return confirm(this.dataset.ask)" data-ask="<?php echo esc_attr( 'Take down ' . get_post_field( 'post_title', $p->ID ) . '? It’s unpublished right away and moves to Taken down marked “refund decision needed”. No email is sent and no refund is made.' ); ?>">Take down</button></form><?php endif; ?>
						<button type="button" class="q7-b q7-email" data-preview="<?php echo (int) $p->ID; ?>">Preview emails</button>
						<a class="q7-b q7-editlink" href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>">Edit details</a>
					<?php else : ?>
						<p class="q7-done q7-done-<?php echo esc_attr( $state ); ?>"><?php echo esc_html( array( 'approved' => '✓ Approved', 'rejected' => 'Rejected', 'removed' => 'Taken down' )[ $state ] ); ?></p>
						<?php if ( 'approved' === $state || ( 'rejected' === $state && 'publish' === $p->post_status ) ) : ?><a class="q7-b" href="<?php echo esc_url( get_permalink( $p ) ); ?>">View listing</a><?php endif; ?>
						<?php if ( 'removed' === $state ) : foreach ( array( 'refunded' => 'Refunded', 'none' => 'No refund' ) as $rk => $rl ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="refund"><input type="hidden" name="refund" value="<?php echo esc_attr( $rk ); ?>"><button type="submit" class="q7-b"<?php echo $rk === $m( '_lis_vf_refund' ) ? ' aria-pressed="true"' : ''; ?>><?php echo esc_html( $rl ); ?></button></form><?php endforeach; endif; ?>
						<?php if ( 'rejected' === $state ) : ?><?php if ( $m( '_lis_vf_paid' ) ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="takedown"><button type="submit" class="q7-b q7-reject" onclick="return confirm(this.dataset.ask)" data-ask="<?php echo esc_attr( 'Take down ' . get_post_field( 'post_title', $p->ID ) . '? It’s unpublished right away and moves to Taken down marked “refund decision needed”. No email is sent and no refund is made.' ); ?>">Take down</button></form><?php endif; ?><?php endif; ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'lis_vf_decide_' . $p->ID ); ?><input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="id" value="<?php echo (int) $p->ID; ?>"><input type="hidden" name="do" value="undo"><button type="submit" class="q7-b">Undo</button></form>
					<?php endif; ?>
				</div>
				<?php foreach ( array( 'received' => 'Received', 'approved' => 'Approved', 'more' => 'Ask for more', 'rejected' => 'Rejected' ) as $k => $label ) : list( $sub, $body ) = lis_directory_vf_email_text( $p->ID, $k, '', 'real' ); ?>
					<template class="q7-tpl" data-id="<?php echo (int) $p->ID; ?>" data-kind="<?php echo esc_attr( $k ); ?>"><p class="q7-mail-h"><span>To: <?php echo esc_html( $m( '_lis_listing_email' ) ); ?></span><span>From: <?php echo esc_html( get_bloginfo( 'name' ) ); ?></span></p><p class="q7-mail-s"><?php echo esc_html( $sub ); ?></p><div class="q7-mail-b"><?php echo nl2br( esc_html( $body ) ); // phpcs:ignore ?></div></template>
				<?php endforeach; ?>
			</article>
		<?php endforeach; ?>
		</div>
		<aside class="q7-side" aria-label="Email preview"><div class="q7-side-h"><h2>Emails they get</h2>
			<div class="q7-etabs" role="group" aria-label="Which email"><?php foreach ( array( 'received' => 'Received', 'approved' => 'Approved', 'more' => 'Ask for more', 'rejected' => 'Rejected' ) as $k => $label ) : ?><button type="button" class="q7-et" data-kind="<?php echo esc_attr( $k ); ?>" aria-pressed="<?php echo 'approved' === $k ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button><?php endforeach; ?></div></div>
			<div class="q7-side-b"><p class="q7-for"></p><div class="q7-mail"><p class="q7-empty">Pick a business to see its emails.</p></div></div>
			<label class="q7-side-note">Your own message (optional)<textarea id="q7-approve-note" rows="3" placeholder="Goes at the top of the approval email, under the greeting"></textarea></label>
		</aside></div>

		<dialog class="q7-dlg" id="q7-reject" closedby="any" aria-labelledby="q7-rj-h"><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 id="q7-rj-h">Reject this one?</h2><p>They get an email with the reason. You can undo it from the Rejected tab.</p>
			<input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value=""><input type="hidden" name="_wpnonce" value="">
			<fieldset><legend>Reason</legend><?php foreach ( $reasons as $k => $label ) : ?><label><input type="radio" name="reason" value="<?php echo esc_attr( $k ); ?>"<?php checked( 'real', $k ); ?>> <?php echo esc_html( $label ); ?></label><?php endforeach; ?></fieldset>
			<label class="q7-note">Add a note (optional)<textarea name="note" rows="3"></textarea></label>
			<div class="q7-dlg-act"><button type="button" class="q7-b" data-close autofocus>Cancel</button><button type="submit" class="q7-b q7-reject">Reject and email them</button></div>
		</form></dialog>
		<dialog class="q7-dlg" id="q7-more" closedby="any" aria-labelledby="q7-mo-h"><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 id="q7-mo-h">What else do you need?</h2><p>They get an email asking for it, and it moves to Waiting on them.</p>
			<input type="hidden" name="action" value="lis_vf_decide"><input type="hidden" name="do" value="more"><input type="hidden" name="id" value=""><input type="hidden" name="_wpnonce" value="">
			<label class="q7-note">Your note<textarea name="note" rows="4" required>A Google Business Profile link, or a photo of your sign or storefront.</textarea></label>
			<div class="q7-dlg-act"><button type="button" class="q7-b" data-close autofocus>Cancel</button><button type="submit" class="q7-b q7-approve">Send</button></div>
		</form></dialog>
		<script>
		( function () {
			var nonces = <?php echo wp_json_encode( array_combine( wp_list_pluck( $subs, 'ID' ), array_map( function ( $p ) { return wp_create_nonce( 'lis_vf_decide_' . $p->ID ); }, $subs ) ) ?: new stdClass() ); ?>;
			var sel = 0, kind = 'approved', side = document.querySelector( '.q7-side' );
			var noteEl = document.getElementById( 'q7-approve-note' );
			noteEl.addEventListener( 'input', function () { paint(); } );
			function pick( id ) { if ( id != sel ) { noteEl.value = ''; } sel = id; paint(); }
			document.addEventListener( 'submit', function ( e ) {
				var f = e.target, n = f.querySelector( '.q7-approve-note-in' ), c = f.closest( '.q7-card' );
				if ( n ) { n.value = ( c && c.dataset.id == sel ) ? noteEl.value : ''; }
			} );
			function paint() {
				if ( ! sel ) return;
				var t = document.querySelector( '.q7-tpl[data-id="' + sel + '"][data-kind="' + kind + '"]' );
				var html = t ? t.innerHTML : '', nt = noteEl.value.trim();
				if ( 'approved' === kind && nt ) {
					var esc = document.createElement( 'div' ); esc.textContent = nt;
					html = html.replace( /(<br>\s*<br>\s*)/, '$1' + esc.innerHTML.replace( /\n/g, '<br>' ) + '<br><br>' );
				}
				side.querySelector( '.q7-mail' ).innerHTML = html;
				side.querySelector( '.q7-side-note' ).hidden = 'approved' !== kind;
				side.querySelector( '.q7-for' ).textContent = 'For ' + document.getElementById( 'q7-n' + sel ).textContent;
				document.querySelectorAll( '.q7-card' ).forEach( function ( c ) { c.classList.toggle( 'is-sel', c.dataset.id == sel ); } );
			}
			document.addEventListener( 'click', function ( e ) {
				var o = e.target.closest( '[data-open]' );
				if ( o ) { var d = document.getElementById( 'q7-' + o.dataset.open ); d.querySelector( '[name=id]' ).value = o.dataset.id; d.querySelector( '[name=_wpnonce]' ).value = nonces[ o.dataset.id ]; d.showModal(); return; }
				if ( e.target.closest( '[data-close]' ) ) { e.target.closest( 'dialog' ).close(); return; }
				var et = e.target.closest( '.q7-et' );
				if ( et ) { kind = et.dataset.kind; document.querySelectorAll( '.q7-et' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', String( b === et ) ); } ); paint(); return; }
				var pv = e.target.closest( '[data-preview]' ), card = e.target.closest( '.q7-card' );
				if ( pv ) { pick( pv.dataset.preview ); side.scrollIntoView( { block: 'nearest' } ); return; }
				if ( card && ! e.target.closest( 'button,a,form' ) ) { pick( card.dataset.id ); }
			} );
			var first = document.querySelector( '.q7-card' ); if ( first ) { sel = first.dataset.id; paint(); }
		} )();
		</script>
	</div>
	<?php
}

function lis_directory_vf_handle_decide() {
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
	check_admin_referer( 'lis_vf_decide_' . $id );
	if ( ! current_user_can( lis_directory_vf_cap() ) || 'lis_listing' !== get_post_type( $id ) ) {
		wp_die( 'Not allowed.' );
	}
	$do     = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : ''; // phpcs:ignore
	$note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : ''; // phpcs:ignore
	$reason = isset( $_POST['reason'] ) ? sanitize_key( $_POST['reason'] ) : 'real'; // phpcs:ignore
	$state  = 'pending';
	$done   = $do;
	$paid = lis_directory_vf_is_paid( $id );
	if ( 'approve' === $do && $paid ) {
		// Paid: already live from checkout. Approve only adds the badge (a free-fallback pending one publishes).
		if ( 'pending' === get_post_status( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
		delete_post_meta( $id, '_lis_verified_at' );
		lis_directory_mark_verified( $id );
		$state = 'approved';
		$done  = 'approved_paid';
		lis_directory_vf_email( $id, 'approved', $note );
	} elseif ( 'approve' === $do ) {
		// Status first: wp_update_post re-runs every save_post_lis_listing meta box (see 0.76.0 notes).
		// No-listing businesses stay private: verified for the Facebook group, never shown in the directory.
		wp_update_post( array( 'ID' => $id, 'post_status' => get_post_meta( $id, '_lis_vf_no_listing', true ) ? 'private' : 'publish' ) );
		delete_post_meta( $id, '_lis_verified_at' ); // a re-approval after Undo gets today's date.
		lis_directory_mark_verified( $id );
		update_post_meta( $id, '_lis_listing_never_expire', 1 );
		update_post_meta( $id, '_lis_listing_verified_free', 1 );
		$state = 'approved';
		$done  = get_post_meta( $id, '_lis_vf_no_listing', true ) ? 'approved_nl' : 'approved';
		lis_directory_vf_email( $id, 'approved', $note );
	} elseif ( 'merge' === $do ) {
		// Already in the directory: verify that listing, hand it to the submitter if staff own it, drop the duplicate.
		$existing = lis_directory_vf_dupe_id( get_post( $id ) );
		if ( ! $existing ) {
			wp_die( 'There is no published listing with this name any more.' );
		}
		if ( ! lis_directory_vf_can_merge( $id, $existing ) ) {
			wp_die( 'That listing belongs to someone else, so this paid plan can’t move to it.' );
		}
		if ( lis_directory_vf_merge_takes_over( $id, $existing ) ) {
			wp_update_post( array( 'ID' => $existing, 'post_author' => (int) get_post_field( 'post_author', $id ) ) );
		}
		if ( $paid ) {
			lis_directory_vf_move_plan( $id, $existing );
		}
		lis_directory_mark_verified( $existing );
		lis_directory_vf_email( $id, 'approved', '', '', $existing ); // before the delete: the address and name live on the submission.
		lis_directory_vf_delete_submission( $id );
		wp_safe_redirect( lis_directory_vf_queue_url( array( 'state' => 'pending', 'done' => 'merged' ) ) );
		exit;
	} elseif ( 'more' === $do ) {
		$state = 'waiting';
		update_post_meta( $id, '_lis_vf_note', $note );
		lis_directory_vf_email( $id, 'more', $note );
	} elseif ( 'reject' === $do ) {
		if ( $paid ) {
			delete_post_meta( $id, '_lis_listing_verified' ); // stays live, no badge.
		} else {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}
		$state = 'rejected';
		$done  = $paid ? 'rejected_paid' : 'rejected';
		update_post_meta( $id, '_lis_vf_reason', $reason );
		update_post_meta( $id, '_lis_vf_note', $note );
		lis_directory_vf_email( $id, 'rejected', $note, $reason );
	} elseif ( 'takedown' === $do && $paid ) {
		// Fake or not local: unpublish now; the refund is Chad's call (no-refund policy), never automatic.
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		delete_post_meta( $id, '_lis_listing_verified' );
		update_post_meta( $id, '_lis_vf_refund', 'needed' );
		$state = 'removed';
		$done  = 'removed';
	} elseif ( 'refund' === $do && $paid ) {
		$r = isset( $_POST['refund'] ) && 'refunded' === $_POST['refund'] ? 'refunded' : 'none'; // phpcs:ignore
		update_post_meta( $id, '_lis_vf_refund', $r );
		wp_safe_redirect( lis_directory_vf_queue_url( array( 'state' => 'removed', 'done' => 'refund' ) ) );
		exit;
	} elseif ( 'undo' === $do ) {
		if ( $paid ) {
			// Paid listings were live before review: Undo puts them back that way, badge off.
			if ( 'draft' === get_post_status( $id ) && get_post_meta( $id, '_lis_listing_paid_order_id', true ) ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			}
			delete_post_meta( $id, '_lis_vf_refund' );
		} elseif ( in_array( get_post_status( $id ), array( 'publish', 'private', 'draft' ), true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
		}
		delete_post_meta( $id, '_lis_listing_verified' );
		delete_post_meta( $id, '_lis_verified_at' );
		if ( ! $paid ) {
			delete_post_meta( $id, '_lis_listing_verified_free' );
			delete_post_meta( $id, '_lis_listing_never_expire' );
		}
	} else {
		wp_die( 'Unknown action.' );
	}
	update_post_meta( $id, '_lis_vf_state', $state );
	update_post_meta( $id, '_lis_vf_decided', current_time( 'mysql' ) );
	wp_safe_redirect( lis_directory_vf_queue_url( array( 'state' => in_array( $do, array( 'approve', 'reject', 'takedown' ), true ) ? 'pending' : $state, 'done' => $done ) ) );
	exit;
}

/** Queue page setting (0.78.25): who gets the "New verified request" email. */
function lis_directory_vf_save_settings() {
	check_admin_referer( 'lis_vf_settings' );
	if ( ! current_user_can( lis_directory_vf_cap() ) ) {
		wp_die( 'Not allowed.' );
	}
	$to = isset( $_POST['notify'] ) ? sanitize_email( wp_unslash( $_POST['notify'] ) ) : ''; // phpcs:ignore
	update_option( 'lis_directory_vf_notify', is_email( $to ) ? $to : '', false );
	wp_safe_redirect( lis_directory_vf_queue_url( array( 'done' => 'settings' ) ) );
	exit;
}
