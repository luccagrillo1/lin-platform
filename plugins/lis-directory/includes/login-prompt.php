<?php
/**
 * Sign-in card and its REST sign-in (0.88.11).
 *
 * Moved from two Code Snippets that lived only in the database:
 *   #18 "LIS REST API Login Endpoint v2.1": POST /wp-json/lis/v1/login and the
 *       `lisAjax` { url, nonce } the card posts to;
 *   #45 "LIS Login Prompt v3.2": the frosted sign-in card (#lis-login-card),
 *       logged-out only, not on the home page. It opens on clicks to gated
 *       links, window.lisOpenLoginCard(url) (assets/js/listing-actions.js uses
 *       it) or a `lis:login-required` event. On WP User Manager's login page it
 *       replaces WPUM's form inline (the form stays as the no-JS fallback).
 *       Admin preview: ?lis_prompt_preview=1.
 *
 * Behaviour, markup, ids and the response shape are the snippets' own, so the
 * page skin (snippet #46, which styles #lis-login-card.is-inline) still applies.
 * Three changes: "Remember me" now works (the card sends 1, snippet #18 only
 * took true); the form says method="post" (flows audit M3, belt and braces:
 * the card is hidden until its script has attached the submit handler), and
 * `lisAjax` prints only where the card does (snippet #18 printed it on every
 * logged-out page; nothing else reads it).
 *
 * Handover: while snippet #18 is still active (its lis_rest_login_handler()
 * exists, snippets run on plugins_loaded), this file does nothing, so a deploy
 * never shows two cards or registers the route twice. The migration
 * migrations/2026-12-24-login-prompt.php turns #18 and #45 off together; from
 * the next request this file takes over. Filter lis_directory_login_prompt_enabled
 * turns it off.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when the snippets are gone and this file should run. */
function lis_directory_login_prompt_owned() {
	$on = ! function_exists( 'lis_rest_login_handler' );
	return (bool) apply_filters( 'lis_directory_login_prompt_enabled', $on );
}

/* ------------------------------------------------------------------ */
/* REST sign-in (was snippet #18)                                       */
/* ------------------------------------------------------------------ */

add_action( 'rest_api_init', function () {
	if ( ! lis_directory_login_prompt_owned() ) {
		return;
	}
	register_rest_route(
		'lis/v1',
		'/login',
		array(
			'methods'             => 'POST',
			'callback'            => 'lis_directory_rest_login',
			'permission_callback' => '__return_true',
		)
	);
} );

/**
 * POST /wp-json/lis/v1/login { username, password, remember, lis_nonce }.
 * Answers 200 with { success, data: { message[, redirect] } }, 403 on a bad nonce.
 * wp_signon() runs the usual authenticate filters (Jetpack's brute-force
 * protection included).
 */
function lis_directory_rest_login( WP_REST_Request $request ) {
	if ( ! wp_verify_nonce( (string) $request->get_param( 'lis_nonce' ), 'lis_ajax_login' ) ) {
		return new WP_Error( 'invalid_nonce', 'Security check failed', array( 'status' => 403 ) );
	}

	$username = sanitize_text_field( (string) $request->get_param( 'username' ) );
	$password = (string) $request->get_param( 'password' );
	// The card sends 1 or 0; snippet #18 only took true/'true', so "Remember me" never stuck.
	$remember = in_array( $request->get_param( 'remember' ), array( true, 1, '1', 'true' ), true );

	if ( '' === $username || '' === $password ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'data'    => array( 'message' => 'Username and password are required.' ),
			),
			200
		);
	}

	$user = wp_signon(
		array(
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'data'    => array( 'message' => 'Invalid username or password.' ),
			),
			200
		);
	}

	return new WP_REST_Response(
		array(
			'success' => true,
			'data'    => array(
				'message'  => 'Login successful!',
				'redirect' => home_url(),
			),
		),
		200
	);
}

/* ------------------------------------------------------------------ */
/* Sign-in card (was snippet #45)                                       */
/* ------------------------------------------------------------------ */

/** Admin preview of the card: ?lis_prompt_preview=1. */
function lis_directory_login_prompt_preview() {
	return isset( $_GET['lis_prompt_preview'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/** Whether this page gets the card (logged out, not the home page; or the admin preview). */
function lis_directory_login_prompt_shown() {
	if ( ! lis_directory_login_prompt_owned() || is_admin() || is_feed() || is_embed() ) {
		return false;
	}
	if ( lis_directory_login_prompt_preview() ) {
		return true;
	}
	return ! is_user_logged_in() && ! is_front_page();
}

/** True on WP User Manager's login page, where the card sits inline. */
function lis_directory_login_prompt_inline() {
	if ( ! function_exists( 'wpum_get_core_page_id' ) ) {
		return false;
	}
	$id = (int) wpum_get_core_page_id( 'login' );
	return $id && is_page( $id );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! lis_directory_login_prompt_shown() ) {
		return;
	}
	wp_enqueue_style( 'lis-login-prompt', LIS_DIRECTORY_URL . 'assets/css/login-prompt.css', array(), LIS_DIRECTORY_VERSION );
	wp_enqueue_script( 'lis-login-prompt', LIS_DIRECTORY_URL . 'assets/js/login-prompt.js', array(), LIS_DIRECTORY_VERSION, true );
	wp_add_inline_script(
		'lis-login-prompt',
		'var lisAjax = ' . wp_json_encode(
			array(
				'url'   => rest_url( 'lis/v1/login' ),
				'nonce' => wp_create_nonce( 'lis_ajax_login' ),
			)
		) . ';',
		'before'
	);
} );

// Priority 5: the card has to be in the page before the footer scripts (priority 20) run.
add_action( 'wp_footer', function () {
	if ( ! lis_directory_login_prompt_shown() ) {
		return;
	}
	$preview = lis_directory_login_prompt_preview();
	$inline  = lis_directory_login_prompt_inline();
	?>
<div id="lis-login-card" data-preview="<?php echo $preview ? '1' : '0'; ?>" data-inline="<?php echo $inline ? '1' : '0'; ?>" role="dialog" aria-modal="false" aria-labelledby="lis-lc-title" hidden>
<button type="button" class="lis-lc-close" aria-label="Close">&times;</button>
<p class="lis-lc-eyebrow">Living in Sandpoint</p>
<h2 id="lis-lc-title">Sign in or create a free account.</h2>
<p class="lis-lc-sub">You&rsquo;ll need an account to post listings, add events, and save places. It&rsquo;s free.</p>
<form class="lis-lc-form" method="post" novalidate>
<label class="lis-lc-field">Username or email<input name="username" type="text" autocomplete="username" required></label>
<label class="lis-lc-field">Password<input name="password" type="password" autocomplete="current-password" required></label>
<div class="lis-lc-row"><label class="lis-lc-check"><input type="checkbox" name="remember" value="1"> Remember me</label><a href="/account/password-reset/">Forgot password?</a></div>
<p class="lis-lc-msg" role="alert" aria-live="polite"></p>
<button type="submit" class="lis-lc-submit">Sign in</button>
</form>
<p class="lis-lc-foot"><span>New here? <a class="lis-lc-register" href="/account/register/">Create a free account</a></span><button type="button" class="lis-lc-later">Maybe later</button></p>
</div>
	<?php
}, 5 );
