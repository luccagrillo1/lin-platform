<?php
/**
 * Test-only helpers for the E2E suite (tests/e2e). Loaded as a must-use plugin
 * into a local WordPress Playground; never shipped (tests/ is not in the deploy
 * artifact) and inert on any host but 127.0.0.1 / localhost.
 *
 *   /?lin_e2e=ready  200 once WooCommerce, LIS Directory and Astra are active, else 503
 *   /?lin_e2e=seed   create the pages, categories, products and test owners (safe to repeat)
 *   /?lin_e2e=reset  clear captured mail and the Get verified rate limit
 *   /?lin_e2e=mail   captured mail as JSON
 *   /?lin_e2e=post&id=N  a listing's status and key meta as JSON
 *   /?lin_e2e=search_many  12 "E2E Zebracake NN" listings, so a search has more
 *                    businesses than the results page shows before "Show all"
 *   /?lin_e2e=events&on=1|0  activate or deactivate LIS Events (mounted, off by
 *                    default so the other flows run as before; flow 11 turns it on)
 *   /?lin_e2e=worst_case  break-ui worst-case content (flow 11): a listing with a
 *                    long unbreakable name and a URL in its excerpt and
 *                    description, a one-word-titled event and a second event this
 *                    weekend, a 1-business + 2-Brief search word, and an
 *                    "All Listings" photo-grid page
 *   /?lin_e2e=long_names  flow 13 (length limits): an owner with a listing and an
 *                    event whose names are over the new limits (made before them),
 *                    and the event submit and My Events pages. Needs LIS Events on.
 *   /?lin_e2e=phone_audit  flow 17 (phone audit 2026-12-23): an [lis_events] list
 *                    page and a page on lin's Creative Studio template. Needs LIS
 *                    Events on.
 *   /?lin_e2e=is_support  the 'infinite-scroll' theme support after the theme has
 *                    changed it (Jetpack isn't installed here; this request
 *                    registers the support Astra registers on the live site first)
 *   /?lin_e2e=find&title=T[&type=lis_event]  ids of listings (or events) titled T
 *   /?lin_e2e=removed_pages  the three pages migrations/2026-12-23-remove-pages.php
 *                    removes (staging's content, lin-e2e/page-<id>.html), their
 *                    parents, the redirect targets and a Sitemap (flow 14)
 *   /?lin_e2e=remove_pages&mode=dry|apply|rollback|rollback_apply  runs that
 *                    migration here (migrations/ is mounted at wp-content/lin-migrations)
 *   /?lin_e2e=removed_state  md5 of those pages' rows and meta, the Sitemap and
 *                    the redirect option, to check a dry run writes nothing and a
 *                    rollback puts everything back
 *   /?lin_e2e=auth_block&email=E  an `authenticate` filter turns that account away (empty: nobody); flow 18
 *   /?lin_e2e=private_meta&id=N[&set=1]  the listing meta kept out of REST (set: fill it); flow 18
 *   /?lin_e2e=header&use=astra|lin  Astra with its header (default), or the
 *                    lin child theme with lin_header_enabled = '1' and menus in
 *                    its header, phone menu and footer locations
 *
 * Every wp_mail() is captured in an option instead of being sent.
 * Test accounts and passwords below exist only on this throwaway local site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lin_e2e_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', (string) $_SERVER['HTTP_HOST'] ) ) : '';
if ( ! in_array( $lin_e2e_host, array( '127.0.0.1', 'localhost' ), true ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	return;
}

const LIN_E2E_PASS = 'e2e-test-pass-1';

/* ---------- Mail capture ---------- */

add_filter( 'pre_wp_mail', function ( $null, $atts ) {
	$log   = get_option( 'lin_e2e_mail', array() );
	$log[] = array(
		'to'      => is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : (string) $atts['to'],
		'subject' => (string) $atts['subject'],
		'message' => (string) $atts['message'],
	);
	update_option( 'lin_e2e_mail', $log, false );
	return true;
}, 10, 2 );

add_filter( 'authenticate', function ( $user ) {
	$block = (string) get_option( 'lin_e2e_auth_block', '' );
	if ( '' !== $block && $user instanceof WP_User && strtolower( $user->user_email ) === strtolower( $block ) ) {
		return new WP_Error( 'lin_e2e_blocked', '<strong>Error:</strong> Blocked by the E2E authenticate filter.' );
	}
	return $user;
}, 99 );

// Flow 21: the filter that turns the security headers off.
add_filter( 'lis_directory_security_headers', function ( $headers ) {
	return get_option( 'lin_e2e_sec_headers_off' ) ? array() : $headers;
} );

/* ---------- Live-site settings the flows depend on ---------- */

// LIS's SEO plugin titles search results `"q" - Site name` (seen on livinginsandpoint.com
// 2026-12-20). The results page's live typing copies that format (flow 8).
add_filter( 'pre_get_document_title', function ( $title ) {
	return is_search() ? '"' . get_search_query( false ) . '" - ' . get_bloginfo( 'name' ) : $title;
} );

/* ---------- Endpoints ---------- */

add_action( 'init', function () {
	$do = isset( $_GET['lin_e2e'] ) ? sanitize_key( wp_unslash( $_GET['lin_e2e'] ) ) : ''; // phpcs:ignore
	if ( '' === $do ) {
		return;
	}
	nocache_headers();
	if ( 'ready' === $do ) {
		// Playground answers requests while its blueprint is still installing plugins.
		$ready = function_exists( 'WC' ) && defined( 'LIS_DIRECTORY_VERSION' ) && 'astra' === get_template();
		status_header( $ready ? 200 : 503 );
		wp_send_json( array( 'ready' => $ready ), $ready ? 200 : 503 );
	}
	if ( 'mail' === $do ) {
		wp_send_json( get_option( 'lin_e2e_mail', array() ) );
	}
	if ( 'reset' === $do ) {
		global $wpdb;
		update_option( 'lin_e2e_mail', array(), false );
		delete_option( 'lin_e2e_auth_block' );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_lis\_vf\_%' OR option_name LIKE '\_transient\_timeout\_lis\_vf\_%'" ); // phpcs:ignore
		wp_send_json( array( 'ok' => true ) );
	}
	if ( 'post' === $do ) {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		$p  = get_post( $id );
		wp_send_json( $p ? array(
			'id'       => $p->ID,
			'status'   => $p->post_status,
			'title'    => $p->post_title,
			'verified' => (bool) get_post_meta( $id, '_lis_listing_verified', true ),
			'vf_state' => (string) get_post_meta( $id, '_lis_vf_state', true ),
			'gallery'  => get_post_meta( $id, '_lis_listing_gallery', true ),
			'tagline'  => (string) get_post_meta( $id, '_lis_listing_tagline', true ),
			'hours'    => get_post_meta( $id, '_lis_listing_hours', true ),
			'services' => (string) get_post_meta( $id, '_lis_listing_services', true ),
		) : null );
	}
	if ( 'find' === $do ) {
		$title = isset( $_GET['title'] ) ? sanitize_text_field( wp_unslash( $_GET['title'] ) ) : ''; // phpcs:ignore
		$type  = isset( $_GET['type'] ) && 'lis_event' === $_GET['type'] ? 'lis_event' : 'lis_listing'; // phpcs:ignore
		$ids   = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'title' => $title, 'fields' => 'ids', 'posts_per_page' => 5 ) );
		wp_send_json( array_map( 'intval', $ids ) );
	}
	if ( 'astra' === $do ) {
		wp_send_json( array( 'desktop' => function_exists( 'astra_get_option' ) ? astra_get_option( 'header-desktop-items' ) : null, 'mobile' => function_exists( 'astra_get_option' ) ? astra_get_option( 'header-mobile-items' ) : null ) );
	}
	if ( 'submission' === $do ) {
		$title = isset( $_GET['title'] ) ? sanitize_text_field( wp_unslash( $_GET['title'] ) ) : 'E2E Submission'; // phpcs:ignore
		wp_send_json( array( 'id' => lin_e2e_submission( $title ) ) );
	}
	if ( 'search_many' === $do ) {
		wp_send_json( lin_e2e_search_many() );
	}
	if ( 'events' === $do ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$file = 'lis-events/lis-events.php';
		$err  = ! empty( $_GET['on'] ) ? activate_plugin( $file ) : deactivate_plugins( $file ); // phpcs:ignore
		// flush_rewrite_rules() waits for wp_loaded, which this exit skips; an
		// empty option makes the next request rebuild the rules instead.
		delete_option( 'rewrite_rules' );
		wp_send_json( array( 'active' => is_plugin_active( $file ), 'error' => is_wp_error( $err ) ? $err->get_error_message() : null ) );
	}
	if ( 'worst_case' === $do ) {
		wp_send_json( lin_e2e_worst_case() );
	}
	if ( 'long_names' === $do ) {
		wp_send_json( lin_e2e_long_names() );
	}
	if ( 'focus_pages' === $do ) {
		wp_send_json( lin_e2e_focus_pages() );
	}
	if ( 'phone_audit' === $do ) {
		wp_send_json( lin_e2e_phone_audit() );
	}
	if ( 'phone_headers' === $do ) {
		wp_send_json( lin_e2e_phone_headers() );
	}
	if ( 'sec_headers' === $do ) {
		// Flow 21: ?lin_e2e=sec_headers&off=1 makes lis_directory_security_headers return none.
		update_option( 'lin_e2e_sec_headers_off', empty( $_GET['off'] ) ? 0 : 1, false ); // phpcs:ignore
		wp_send_json( array( 'off' => (bool) get_option( 'lin_e2e_sec_headers_off' ) ) );
	}
	if ( 'is_support' === $do ) {
		$support = get_theme_support( 'infinite-scroll' );
		wp_send_json( array( 'stylesheet' => get_stylesheet(), 'args' => is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? array_diff_key( $support[0], array( 'render' => 1 ) ) : null ) );
	}
	if ( 'seed' === $do ) {
		wp_send_json( lin_e2e_seed() );
	}
	if ( 'removed_pages' === $do ) {
		wp_send_json( lin_e2e_removed_pages() );
	}
	if ( 'removed_state' === $do ) {
		wp_send_json( array( 'state' => lin_e2e_removed_state() ) );
	}
	if ( 'remove_pages' === $do ) {
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'dry'; // phpcs:ignore
		wp_send_json( lin_e2e_run_migration( '2026-12-23-remove-pages.php', array( 'dry' => array(), 'apply' => array( 'apply' ), 'rollback' => array( 'rollback' ), 'rollback_apply' => array( 'rollback', 'apply' ) )[ $mode ] ?? array() ) );
	}
	if ( 'auth_block' === $do ) {
		// Flow 17: an `authenticate` filter (as Jetpack Protect or a 2FA plugin adds)
		// that turns this email away, or nobody with an empty email.
		$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : ''; // phpcs:ignore
		update_option( 'lin_e2e_auth_block', $email, false );
		wp_send_json( array( 'blocked' => $email ) );
	}
	if ( 'private_meta' === $do ) {
		// Flow 17: give a listing a value in every key that must stay out of REST, and read them back.
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		$vals = array( '_lis_listing_pending_tier' => 'featured', '_lis_listing_pending_billing' => 'year', '_lis_listing_paid_order_id' => 4242, '_lis_listing_standard_active' => '1', '_lis_listing_standard_order_id' => 4243, '_lis_listing_migrated_from' => 4244, '_lis_listing_email' => 'hidden-owner@example.test' );
		$out  = array();
		foreach ( $vals as $k => $v ) {
			if ( ! empty( $_GET['set'] ) ) { // phpcs:ignore
				update_post_meta( $id, $k, $v );
			}
			$out[ $k ] = get_post_meta( $id, $k, true );
		}
		wp_send_json( array( 'meta' => $out, 'tagline' => get_post_meta( $id, '_lis_listing_tagline', true ), 'title' => get_post_field( 'post_title', $id ) ) );
	}
	if ( 'header' === $do ) {
		$use = isset( $_GET['use'] ) && 'lin' === $_GET['use'] ? 'lin' : 'astra'; // phpcs:ignore
		wp_send_json( lin_e2e_header( $use ) );
	}
}, 99 );

// Jetpack Infinite Scroll isn't installed here. On the live site Astra registers
// its theme support (container, footer, render); stand in for that on this one
// request, before the theme's priority-99 hook changes it (flow 17, M3).
add_action( 'after_setup_theme', function () {
	if ( isset( $_GET['lin_e2e'] ) && 'is_support' === $_GET['lin_e2e'] ) { // phpcs:ignore
		add_theme_support( 'infinite-scroll', array( 'container' => 'main', 'footer' => 'page', 'render' => '__return_null' ) );
	}
}, 10 );

/* ---------- Header (LIN_E2E_HEADER) ---------- */

/**
 * Astra's header, or lin's. lin's needs menus in its locations to have a phone
 * menu at all (lis-directory adds its links to that menu), so it gets a small one.
 */
function lin_e2e_header( $use ) {
	global $wpdb;
	// Called once per run: empty every saved cart, so a reused server doesn't
	// hand flow 3's buyer last run's cart ("already has Featured Listing").
	$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '\_woocommerce\_persistent\_cart\_%'" ); // phpcs:ignore
	if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}woocommerce_sessions'" ) ) { // phpcs:ignore
		$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_sessions" ); // phpcs:ignore
	}
	if ( 'lin' === $use && ! wp_get_theme( 'lin' )->exists() ) {
		return array( 'header' => 'none', 'error' => 'themes/lin is not mounted' );
	}
	if ( get_stylesheet() !== $use ) {
		switch_theme( $use );
	}
	if ( 'lin' !== $use ) {
		delete_option( 'lin_header_enabled' );
		return array( 'header' => 'astra', 'stylesheet' => get_stylesheet() );
	}
	update_option( 'lin_header_enabled', '1', true );
	$menu = wp_get_nav_menu_object( 'E2E Main' );
	$id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( 'E2E Main' );
	if ( ! wp_get_nav_menu_items( $id ) ) {
		foreach ( array( 'Services' => '/services/', 'Account' => '/account/' ) as $title => $path ) {
			wp_update_nav_menu_item( $id, 0, array( 'menu-item-title' => $title, 'menu-item-url' => home_url( $path ), 'menu-item-status' => 'publish' ) );
		}
	}
	set_theme_mod( 'nav_menu_locations', array( 'primary' => $id, 'mobile_menu' => $id, 'footer_menu' => $id ) );
	return array( 'header' => 'lin', 'stylesheet' => get_stylesheet(), 'option' => get_option( 'lin_header_enabled' ), 'menu' => $id );
}

/* ---------- Seed ---------- */

function lin_e2e_page( $path, $title, $content, $parent = 0 ) {
	$page = get_page_by_path( $path );
	if ( $page ) {
		if ( $page->post_content !== $content ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_content' => $content ) );
		}
		return (int) $page->ID;
	}
	return (int) wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => basename( $path ),
		'post_content' => $content,
		'post_parent'  => $parent,
	) );
}

/**
 * A shared (synced) block at its live ID, so lin's inc/shared-blocks.php, which
 * goes by ID, loads its block-<id>.css. The markup is staging's copy, read with
 * `wp post get <id> --field=post_content`, in lin-e2e/block-<id>.html with the
 * staging host as {{home}}.
 */
function lin_e2e_shared_block( $id, $title ) {
	$content = str_replace( '{{home}}', untrailingslashit( home_url() ), (string) file_get_contents( __DIR__ . '/lin-e2e/block-' . $id . '.html' ) );
	$post    = get_post( $id );
	if ( $post && 'wp_block' !== $post->post_type ) {
		return 0; // the ID is taken by something else; the flow reports it
	}
	$data = array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content );
	kses_remove_filters();
	$got = $post ? wp_update_post( array_merge( $data, array( 'ID' => $id ) ) ) : wp_insert_post( array_merge( $data, array( 'import_id' => $id ) ) );
	return (int) $got === $id ? $id : 0;
}

function lin_e2e_user( $login, $email, $name, $role = 'subscriber' ) {
	$u = get_user_by( 'login', $login );
	if ( $u ) {
		return (int) $u->ID;
	}
	$parts = explode( ' ', $name, 2 );
	return (int) wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => LIN_E2E_PASS, 'display_name' => $name, 'first_name' => $parts[0], 'last_name' => isset( $parts[1] ) ? $parts[1] : '', 'role' => $role ) );
}

function lin_e2e_listing( $title, $owner, $cat, array $meta ) {
	$ids = get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'title' => $title, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	$id  = $ids ? (int) $ids[0] : (int) wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => 'A test listing.', 'post_author' => $owner ) );
	// Back to a known state on every seed.
	if ( 'publish' !== get_post_status( $id ) ) {
		if ( 'trash' === get_post_status( $id ) ) {
			wp_untrash_post( $id );
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}
	delete_post_meta( $id, '_lis_owner_hidden' );
	wp_set_object_terms( $id, array( $cat ), 'lis_listing_category' );
	foreach ( array_merge( array( '_lis_listing_type' => 'local-business', '_lis_listing_address' => '1 Test St, Sandpoint', '_lis_listing_phone' => '(208) 555-0100' ), $meta ) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return $id;
}

function lin_e2e_plan_product( $name, $monthly, $yearly, $meta_key = '' ) {
	$existing = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'title' => $name, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	if ( $existing ) {
		return (int) $existing[0];
	}
	$attr = new WC_Product_Attribute();
	$attr->set_name( 'billing' );
	$attr->set_options( array( 'Monthly', 'Annually' ) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$p = new WC_Product_Variable();
	$p->set_name( $name );
	$p->set_status( 'publish' );
	$p->set_attributes( array( $attr ) );
	$pid = $p->save();
	foreach ( array( 'Monthly' => $monthly, 'Annually' => $yearly ) as $label => $price ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $pid );
		$v->set_attributes( array( 'billing' => $label ) );
		$v->set_regular_price( (string) $price );
		$v->set_status( 'publish' );
		$v->save();
	}
	WC_Product_Variable::sync( $pid );
	if ( $meta_key ) {
		update_post_meta( $pid, $meta_key, '1' );
	}
	return (int) $pid;
}

/** A pending Get verified request, as the form leaves it (without uploaded files). */
function lin_e2e_submission( $title ) {
	$owner = lin_e2e_user( 'e2e_requester', 'requester@example.test', 'Ria Requester' );
	$cat   = term_exists( 'Plumbers', 'lis_listing_category' );
	$id    = (int) wp_insert_post( array( 'post_type' => 'lis_listing', 'post_status' => 'pending', 'post_title' => $title, 'post_content' => 'Pipes.', 'post_author' => $owner ) );
	wp_set_object_terms( $id, array( (int) $cat['term_id'] ), 'lis_listing_category' );
	foreach ( array(
		'_lis_listing_type'    => 'local-business',
		'_lis_listing_address' => '2 Test St, Sandpoint',
		'_lis_listing_phone'   => '(208) 555-0101',
		'_lis_listing_email'   => 'requester@example.test',
		'_lis_listing_tagline' => 'Pipes.',
		'_lis_vf_request'      => 1,
		'_lis_vf_state'        => 'pending',
		'_lis_vf_area'         => 'bonner',
		'_lis_vf_contact'      => 'Ria Requester',
		'_lis_vf_proof_kind'   => 'photo',
		'_lis_vf_submitted'    => current_time( 'mysql' ),
	) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return $id;
}

/** Flow 8: more businesses for one query than the results page's first 8. Own category, so other searches don't change. */
function lin_e2e_search_many() {
	$t = term_exists( 'Zebracakes', 'lis_listing_category' );
	if ( ! $t ) {
		$t = wp_insert_term( 'Zebracakes', 'lis_listing_category' );
	}
	$cat   = (int) ( is_array( $t ) ? $t['term_id'] : $t );
	// Their own owner, so flow 5's dashboard (Fran's listings, one "Hide listing")
	// is the same whichever flows ran first on this server.
	$owner = lin_e2e_user( 'e2e_search_owner', 'search-owner@example.test', 'Sam Search' );
	$ids   = array();
	for ( $i = 1; $i <= 12; $i++ ) {
		$id = lin_e2e_listing( sprintf( 'E2E Zebracake %02d', $i ), $owner, $cat, array() );
		wp_update_post( array( 'ID' => $id, 'post_author' => $owner ) ); // also moves ones an older run gave Fran
		$ids[] = $id;
	}
	return $ids;
}

function lin_e2e_seed() {
	update_option( 'lis_directory_vf_notify', 'alerts@example.test' );
	update_option( 'users_can_register', 1 );

	// Astra's header search icon, as on LIS: the site search attaches to it.
	if ( function_exists( 'astra_get_option' ) ) {
		$astra = get_option( ASTRA_THEME_SETTINGS, array() );
		$items = astra_get_option( 'header-desktop-items' );
		if ( ! in_array( 'search', (array) $items['primary']['primary_right'], true ) ) {
			$items['primary']['primary_right'][] = 'search';
		}
		$astra['header-desktop-items'] = $items;
		update_option( ASTRA_THEME_SETTINGS, $astra );
	}

	// Categories.
	$cats = array();
	foreach ( array( 'Plumbers', 'Bakeries' ) as $name ) {
		$t = term_exists( $name, 'lis_listing_category' );
		if ( ! $t ) {
			$t = wp_insert_term( $name, 'lis_listing_category' );
		}
		$cats[ sanitize_title( $name ) ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
	}

	// Pages at the paths the plugin links to.
	$services = lin_e2e_page( 'services', 'Services', '' );
	$dir      = lin_e2e_page( 'services/local-directory', 'Local Directory', '', $services );
	$pages    = array(
		'get_verified' => lin_e2e_page( 'services/local-directory/get-verified', 'Get verified', '[lis_get_verified]', $dir ),
		'list'         => lin_e2e_page( 'services/local-directory/list-your-business', 'List your business', '[lis_list_your_business]', $dir ),
		'add_listing'  => lin_e2e_page( 'services/local-directory/add-listing', 'Add Listing', '[lis_listing_submit]', $dir ),
		'browse'       => lin_e2e_page( 'services/local-directory/local-business', 'Local Businesses', '[lis_directory_browse]', $dir ),
	);
	$account                = lin_e2e_page( 'account', 'Account', '[lis_account_overview]' );
	$pages['my_listings']   = lin_e2e_page( 'account/listings', 'My Listings', '[lis_listing_dashboard]', $account );
	$pages['edit_listing']  = lin_e2e_page( 'account/edit-listing', 'Edit Listing', '[lis_listing_edit]', $account );
	update_option( 'lis_directory_listing_edit_page_id', $pages['edit_listing'] );

	// The shared bands with "Let's Talk" (flow 10): 3026 "questions" (About,
	// Creative Studio) and 3266 "contact" (Home, Services), each on a page as live.
	$pages['contact'] = lin_e2e_page( 'contact', 'Contact', '<!-- wp:paragraph --><p>E2E contact page.</p><!-- /wp:paragraph -->' );
	$blocks           = array( 'questions' => lin_e2e_shared_block( 3026, 'questions' ), 'contact' => lin_e2e_shared_block( 3266, 'contact' ) );
	foreach ( $blocks as $name => $ref ) {
		$pages[ 'band_' . $name ] = lin_e2e_page( 'e2e-band-' . $name, 'E2E band ' . $name, '<!-- wp:paragraph --><p>Above the band.</p><!-- /wp:paragraph -->' . "\n\n" . '<!-- wp:block {"ref":' . $ref . '} /-->' );
	}

	// Plan products (plain variable products stand in for WooCommerce Subscriptions).
	$products = array();
	if ( class_exists( 'WC_Product_Variable' ) ) {
		$products['featured'] = lin_e2e_plan_product( 'Featured Listing', 15, 150 );
		update_option( 'lis_directory_featured_listing_product_id', $products['featured'] );
		$products['showcase'] = lin_e2e_plan_product( 'Vendor Showcase', 49, 490, '_lis_vendor_showcase_product' );
	}

	// Owners and their listings.
	$free_owner = lin_e2e_user( 'e2e_free_owner', 'free-owner@example.test', 'Fran Free' );
	$paid_owner = lin_e2e_user( 'e2e_paid_owner', 'paid-owner@example.test', 'Pat Paid' );
	$listings   = array(
		'free' => lin_e2e_listing( 'E2E Free Plumbing', $free_owner, $cats['plumbers'], array( '_lis_listing_verified' => '1', '_lis_listing_verified_free' => '1', '_lis_listing_featured' => '', '_lis_listing_tagline' => 'Seeded tagline', '_lis_listing_services' => 'Seeded services' ) ),
		'paid' => lin_e2e_listing( 'E2E Paid Bakery', $paid_owner, $cats['bakeries'], array( '_lis_listing_verified' => '1', '_lis_listing_verified_free' => '1', '_lis_listing_featured' => '1', '_lis_listing_tagline' => 'Seeded tagline', '_lis_listing_services' => 'Seeded services' ) ),
	);

	// An imported listing (owned by the admin, not verified) for "Verify existing listing instead".
	$claimer              = lin_e2e_user( 'e2e_claimer', 'claimer@example.test', 'Cam Claimer' );
	$buyer                = lin_e2e_user( 'e2e_buyer', 'buyer@example.test', 'Bo Buyer' );
	lin_e2e_user( 'e2e_editor', 'editor@example.test', 'Ed Editor', 'editor' ); // flow 18: refused by Get verified's sign-in
	$listings['imported'] = lin_e2e_listing( 'E2E Imported Cafe', 1, $cats['bakeries'], array( '_lis_listing_verified' => '' ) );
	wp_update_post( array( 'ID' => $listings['imported'], 'post_author' => 1 ) );
	foreach ( get_posts( array( 'post_type' => 'lis_listing', 'post_status' => 'any', 'author__in' => array( $claimer, $buyer ), 'fields' => 'ids', 'posts_per_page' => -1 ) ) as $old ) {
		wp_delete_post( $old, true ); // the claimer and buyer start with no listing of their own
	}

	flush_rewrite_rules( false );
	return array( 'cats' => $cats, 'pages' => $pages, 'blocks' => $blocks, 'products' => $products, 'listings' => $listings, 'users' => array( 'free' => 'e2e_free_owner', 'paid' => 'e2e_paid_owner', 'claimer' => 'e2e_claimer', 'buyer' => 'e2e_buyer', 'editor' => 'e2e_editor' ), 'pass' => LIN_E2E_PASS );
}

/* ---------- Worst case (flow 11, break-ui audit 2026-12-22) ---------- */

const LIN_E2E_ONE_WORD = 'SandpointPaddleboardAndKayakRentals.com';
const LIN_E2E_URL      = 'https://www.sandpointpaddleboardandkayakrentals.com/reservations/summer-2027?ref=lis-directory';

/** One post of a type by title, created or reset to $args. */
function lin_e2e_upsert( $type, $title, array $args ) {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'title' => $title, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	$p   = array_merge( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title ), $args );
	if ( $ids ) {
		$p['ID'] = (int) $ids[0];
		return (int) wp_update_post( $p );
	}
	return (int) wp_insert_post( $p );
}

/** An event this weekend (the "Also happening this weekend" window), $offset_h hours after the first free slot. */
function lin_e2e_weekend_event( $title, $offset_h ) {
	$now = new DateTime( 'now', wp_timezone() );
	list( $from, $to ) = lis_events_weekend_bounds( $now );
	$start = max( $from->getTimestamp() + 12 * HOUR_IN_SECONDS, time() + HOUR_IN_SECONDS ) + $offset_h * HOUR_IN_SECONDS;
	$start = min( $start, $to->getTimestamp() - 3 * HOUR_IN_SECONDS );
	$id    = lin_e2e_upsert( 'lis_event', $title, array( 'post_content' => 'A test event.' ) );
	$dt    = ( new DateTime( '@' . $start ) )->setTimezone( wp_timezone() );
	foreach ( array(
		'_lis_start_date'      => $dt->format( 'Y-m-d' ),
		'_lis_start_time'      => $dt->format( 'H:i' ),
		'_lis_location_name'   => 'Panida Theater',
		'_lis_recurrence_type' => 'none',
		'_lis_start_unix'      => $start,
		'_lis_end_unix'        => $start + 2 * HOUR_IN_SECONDS,
	) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	$t = term_exists( 'Performance & Entertainment', 'lis_event_category' );
	if ( ! $t ) {
		$t = wp_insert_term( 'Performance & Entertainment', 'lis_event_category' );
	}
	wp_set_object_terms( $id, array( (int) ( is_array( $t ) ? $t['term_id'] : $t ) ), 'lis_event_category' );
	return $id;
}

/**
 * Pages for flow 12 (keyboard focus rings): the event calendar, the Local
 * Directory home and the jobs board. Needs LIS Events on for the calendar.
 */
function lin_e2e_focus_pages() {
	$cal  = lin_e2e_page( 'e2e-calendar', 'E2E Calendar', '[lis_events_calendar]' );
	$home = lin_e2e_page( 'e2e-directory-home', 'E2E Directory Home', '[lis_directory_home]' );
	// The jobs board only shows town chips for towns that have a post.
	$job = lin_e2e_upsert( 'lis_job', 'E2E Line Cook', array( 'post_content' => 'A test job.' ) );
	update_post_meta( $job, '_lis_job_location', 'Sandpoint, ID' );
	delete_option( 'rewrite_rules' );
	return array(
		'calendar'  => get_permalink( $cal ),
		'directory' => get_permalink( $home ),
		'jobs'      => get_post_type_archive_link( 'lis_job' ),
	);
}

/** Pages for flow 17 (phone audit 2026-12-23). */
function lin_e2e_phone_audit() {
	$list = lin_e2e_page( 'e2e-events-list', 'E2E Events List', '[lis_events]' );
	$cs   = lin_e2e_page( 'e2e-creative-studio', 'E2E Creative Studio', '<p>Tell us about your project.</p>' );
	update_post_meta( $cs, '_wp_page_template', 'templates/creative-studio.php' );
	return array(
		'events_list'    => get_permalink( $list ),
		'creative_studio' => get_permalink( $cs ),
	);
}

/** Pages for flow 21 (phone audit M4/L1/L2/L6): A to Z index, weekend strip, calendar. Needs LIS Events on. */
function lin_e2e_phone_headers() {
	if ( ! function_exists( 'lis_events_weekend_bounds' ) ) {
		return array( 'error' => 'LIS Events is not active (call ?lin_e2e=events&on=1 first)' );
	}
	lin_e2e_weekend_event( 'E2E Weekend Contra Dance', 2 );
	$az   = lin_e2e_page( 'e2e-a-z', 'E2E A to Z', '[lis_directory_index]' );
	$wk   = lin_e2e_page( 'e2e-weekend', 'E2E Weekend', '<p>Above the strip.</p>[lis_events_weekend]<div style="height:1600px"></div>' );
	$cal  = lin_e2e_page( 'e2e-calendar-21', 'E2E Calendar 21', '[lis_events_calendar submit_url="/submit-event/"]' );
	delete_option( 'rewrite_rules' );
	return array(
		'az'       => get_permalink( $az ),
		'weekend'  => get_permalink( $wk ),
		'calendar' => get_permalink( $cal ),
	);
}

function lin_e2e_worst_case() {
	if ( ! function_exists( 'lis_events_weekend_bounds' ) ) {
		return array( 'error' => 'LIS Events is not active (call ?lin_e2e=events&on=1 first)' );
	}
	// Its own owner, so flow 5's dashboard (Fran's listings) is unchanged.
	$owner = lin_e2e_user( 'e2e_worst_owner', 'worst-owner@example.test', 'Wes Worst' );
	$t     = term_exists( 'Business & Professional Services', 'lis_listing_category' );
	if ( ! $t ) {
		$t = wp_insert_term( 'Business & Professional Services', 'lis_listing_category' );
	}
	$cat = (int) ( is_array( $t ) ? $t['term_id'] : $t );

	// Long unbreakable name; a URL in the excerpt (card, F3) and the description (single, F8).
	$listing = lin_e2e_listing( LIN_E2E_ONE_WORD, $owner, $cat, array() );
	wp_update_post( array(
		'ID'           => $listing,
		'post_author'  => $owner,
		'post_excerpt' => 'Licensed and insured since 1987. Book at ' . LIN_E2E_URL,
		'post_content' => '<p>Family-owned since 1987, we serve Sandpoint, Ponderay and Sagle.</p><p>Reservations and gift cards: ' . LIN_E2E_URL . '</p>',
	) );

	// Two events this weekend: the one-word one shows in the other's weekend cards (F11).
	$ev_word  = lin_e2e_weekend_event( LIN_E2E_ONE_WORD . 'WinterFestival2027', 0 );
	$ev_other = lin_e2e_weekend_event( 'E2E Weekend Bunco', 1 );

	// One business and two Sandpoint Brief articles for one word (F13). The search
	// only counts Brief posts whose title starts "Sandpoint Brief".
	$q     = lin_e2e_listing( 'E2E Quillowort Gardens', $owner, $cat, array() );
	wp_update_post( array( 'ID' => $q, 'post_author' => $owner ) );
	$brief = term_exists( 'sandpoint-brief', 'category' );
	if ( ! $brief ) {
		$brief = wp_insert_term( 'Sandpoint Brief', 'category', array( 'slug' => 'sandpoint-brief' ) );
	}
	$brief = (int) ( is_array( $brief ) ? $brief['term_id'] : $brief );
	foreach ( array( 'Sandpoint Brief: quillowort season opens', 'Sandpoint Brief: where to find quillowort' ) as $title ) {
		lin_e2e_upsert( 'post', $title, array( 'post_content' => 'A test Brief.', 'post_category' => array( $brief ) ) );
	}
	// The Local Directory "All Listings" photo grid (F14), as /services/local-directory/local-business/ on the site.
	$all = lin_e2e_page( 'e2e-all-listings', 'All Listings', '[lis_listing_grid layout="photo"]' );
	delete_option( 'rewrite_rules' ); // rebuilt on the next request (see 'events')
	if ( function_exists( 'lis_directory_site_search_flush' ) ) {
		lis_directory_site_search_flush();
	}
	return array(
		'listing'       => get_permalink( $listing ),
		'archive'       => get_post_type_archive_link( 'lis_listing' ),
		'event_word'    => get_permalink( $ev_word ),
		'event_other'   => get_permalink( $ev_other ),
		'event_term'    => get_term_link( (int) wp_get_object_terms( $ev_word, 'lis_event_category', array( 'fields' => 'ids' ) )[0] ),
		'all_listings'  => get_permalink( $all ),
	);
}

/* ---------- Length limits (flow 13, break-ui D2) ---------- */

const LIN_E2E_OLD_LONG_NAME  = 'E2E Old Long Name Heating, Cooling, Plumbing, Electrical & Septic Services of Sandpoint LLC'; // 91 characters
const LIN_E2E_OLD_LONG_TITLE = 'E2E Old Long Title: The Annual Sandpoint Winter Carnival Parade, Fireworks, Snow Sculpture Contest, Chili Cook-off and Torchlight Ski'; // 133 characters

function lin_e2e_long_names() {
	if ( ! function_exists( 'lis_events_weekend_bounds' ) ) {
		return array( 'error' => 'LIS Events is not active (call ?lin_e2e=events&on=1 first)' );
	}
	$owner = lin_e2e_user( 'e2e_long_owner', 'long-owner@example.test', 'Lou Long' );
	$t     = term_exists( 'Plumbers', 'lis_listing_category' );
	if ( ! $t ) {
		$t = wp_insert_term( 'Plumbers', 'lis_listing_category' );
	}
	$listing = lin_e2e_listing( LIN_E2E_OLD_LONG_NAME, $owner, (int) ( is_array( $t ) ? $t['term_id'] : $t ), array( '_lis_listing_verified' => '1', '_lis_listing_verified_free' => '1', '_lis_listing_featured' => '', '_lis_listing_email' => 'long-owner@example.test' ) );
	wp_update_post( array( 'ID' => $listing, 'post_author' => $owner ) );

	// A pending one-off event the owner can edit from My Events.
	$event = lin_e2e_upsert( 'lis_event', LIN_E2E_OLD_LONG_TITLE, array( 'post_status' => 'pending', 'post_author' => $owner, 'post_content' => 'A test event.' ) );
	$day   = ( new DateTime( '+20 days', wp_timezone() ) )->format( 'Y-m-d' );
	foreach ( array( '_lis_start_date' => $day, '_lis_start_time' => '18:00', '_lis_end_date' => $day, '_lis_location_name' => 'Panida Theater', '_lis_recurrence_type' => 'none', '_lis_submitter_name' => 'Lou Long', '_lis_submitter_email' => 'long-owner@example.test' ) as $k => $v ) {
		update_post_meta( $event, $k, $v );
	}
	$submit = lin_e2e_page( 'e2e-submit-event', 'E2E Submit Event', '[lis_submit_event]' );
	$mine   = lin_e2e_page( 'e2e-my-events', 'E2E My Events', '[lis_my_events]' );
	delete_option( 'rewrite_rules' );
	return array(
		'owner'        => 'e2e_long_owner',
		'pass'         => LIN_E2E_PASS,
		'listing'      => $listing,
		'listing_name' => LIN_E2E_OLD_LONG_NAME,
		'event'        => $event,
		'event_title'  => LIN_E2E_OLD_LONG_TITLE,
		'submit_event' => get_permalink( $submit ),
		'my_events'    => get_permalink( $mine ),
	);
}

/* ---------- Removed pages (flow 14) ---------- */

/** A page at $path with exactly this content and status, made if missing. */
function lin_e2e_exact_page( $path, $title, $content, $parent = 0, $status = 'publish' ) {
	global $wpdb;
	$page = get_page_by_path( $path );
	$id   = $page ? (int) $page->ID : (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => $status, 'post_title' => $title, 'post_name' => basename( $path ), 'post_parent' => $parent ) );
	// Direct write: kses on a signed-out request would change the markup, and the migration checks its md5.
	$wpdb->update( $wpdb->posts, array( 'post_content' => $content, 'post_status' => $status, 'post_title' => $title, 'post_parent' => $parent ), array( 'ID' => $id ) );
	clean_post_cache( $id );
	return $id;
}

function lin_e2e_removed_pages() {
	global $wpdb;
	// A clean start on a reused server: no backup, no saved redirects, no trashed copies.
	delete_option( 'lin_mig_2026_12_23_remove_pages_before' );
	delete_option( 'lis_directory_redirects' );
	foreach ( (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'trash' AND post_title IN ('Merchandise', 'Post a Job', 'Single Event')" ) as $old ) { // phpcs:ignore
		wp_delete_post( (int) $old, true );
	}
	$dir      = __DIR__ . '/lin-e2e/';
	$services = lin_e2e_page( 'services', 'Services', '' );
	$jobs     = lin_e2e_exact_page( 'services/job-listings', 'Job Listings — retired', '<p>Retired.</p>', $services, 'draft' ); // a draft parent, as on staging
	$calendar = lin_e2e_exact_page( 'services/event-calendar', 'Event Calendar', '<p>E2E calendar.</p>', $services );
	$pages    = array(
		'merchandise'  => lin_e2e_exact_page( 'services/merchandise', 'Merchandise', '', $services ),
		'post_a_job'   => lin_e2e_exact_page( 'services/job-listings/post-a-job', 'Post a Job', (string) file_get_contents( $dir . 'page-3653.html' ), $jobs ),
		'single_event' => lin_e2e_exact_page( 'services/event-calendar/single-event', 'Single Event', (string) file_get_contents( $dir . 'page-5784.html' ), $calendar ),
		'post_job'     => lin_e2e_exact_page( 'post-job-opening', 'Post a Job Opening', '<p>E2E job form.</p>' ),
		'calendar'     => $calendar,
		'services'     => $services,
	);
	update_post_meta( $pages['post_a_job'], '_wp_page_template', 'essential-blocks-fullwidth-template.php' );
	$home             = untrailingslashit( home_url() );
	$pages['sitemap'] = lin_e2e_exact_page(
		'sitemap',
		'Sitemap',
		"<!-- wp:html -->\n<style>.lis-sitemap a { color: #2f5d50; }</style>\n<div class=\"lis-sitemap\"><ul>\n        <li><a href=\"/jobs/\">Job Listings</a></li>\n<li><a href=\"$home/services/job-listings/post-a-job/\">Post a Job</a></li>\n        <li><a href=\"/services/creative-studio/\">Creative Studio</a></li>\n</ul></div>\n<!-- /wp:html -->"
	);
	delete_option( 'rewrite_rules' );
	return array(
		'ids'   => $pages,
		'state' => lin_e2e_removed_state(),
		'md5'   => array(
			'post_a_job'   => md5( get_post( $pages['post_a_job'] )->post_content ),
			'single_event' => md5( get_post( $pages['single_event'] )->post_content ),
		),
	);
}

/** One md5 over everything the migration may touch. */
function lin_e2e_removed_state() {
	global $wpdb;
	$ids = array();
	foreach ( array( 'Merchandise', 'Post a Job', 'Single Event', 'Sitemap' ) as $title ) {
		$ids = array_merge( $ids, array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_title = %s", $title ) ) ) );
	}
	sort( $ids );
	$data = array();
	foreach ( $ids as $id ) {
		$data[ $id ] = array(
			$wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $id ), ARRAY_A ),
		);
	}
	$data['options'] = $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name IN ('lis_directory_redirects', 'lin_mig_2026_12_23_remove_pages_before')", ARRAY_A ); // phpcs:ignore
	return md5( wp_json_encode( $data ) );
}

/**
 * Runs a migration from migrations/ (mounted at wp-content/lin-migrations) the
 * way `wp eval-file <file> <args>` does, with a stand-in WP_CLI that collects
 * its output. One run per request (the script declares functions).
 */
function lin_e2e_run_migration( $file, array $args ) {
	if ( ! class_exists( 'WP_CLI' ) ) {
		require_once __DIR__ . '/lin-e2e/wp-cli-stub.php';
	}
	$path = WP_CONTENT_DIR . '/lin-migrations/' . $file;
	if ( ! file_exists( $path ) ) {
		return array( 'error' => "$path is not mounted" );
	}
	LIN_E2E_WP_CLI::$log = array();
	$error               = null;
	try {
		( static function ( $args ) use ( $path ) {
			include $path;
		} )( $args );
	} catch ( LIN_E2E_WP_CLI_Error $e ) {
		$error = $e->getMessage();
	}
	return array( 'log' => LIN_E2E_WP_CLI::$log, 'error' => $error );
}
