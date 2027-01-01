<?php
/**
 * Weekly "This weekend in Sandpoint" email (1.24.0).
 *
 * - Sign up: [lis_weekend_email] form (signed out: email + confirm link;
 *   signed in: one click, the account email is already confirmed) and the
 *   account Settings toggle (lis-directory calls lis_events_weekly_account_row()).
 * - Sending: OFF until an admin turns it on under Events → Weekly email. Then
 *   every Thursday from 7 AM (site time; filterable) cron mails this weekend's
 *   events, picked like the homepage strip, in batches of 40.
 * - Leaving: every email has an unsubscribe link and List-Unsubscribe headers
 *   (one-click POST supported). WordPress's personal-data eraser removes rows.
 *
 * Subscribers live in {prefix}lis_weekly_subs: email, user_id, token, status
 * (pending | active | unsub), created, confirmed. No email ever goes in a URL;
 * links carry the row's random token only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIS_EVENTS_WEEKLY_DB = '1';
const LIS_EVENTS_WEEKLY_BATCH = 40;

function lis_events_weekly_table() {
	global $wpdb;
	return $wpdb->prefix . 'lis_weekly_subs';
}

/** Settings, with defaults. */
function lis_events_weekly_settings() {
	$s = get_option( 'lis_events_weekly', array() );
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'enabled'   => false,
			'day'       => 4, // 0 Sun … 6 Sat; Thursday.
			'hour'      => 7,
			'last_sent' => '', // Friday (Y-m-d) of the last weekend mailed.
			'run'       => null,
		)
	);
}

/** The next send time (today's if it hasn't passed yet), site time. */
function lis_events_weekly_next_send( $s = null ) {
	$s    = $s ? $s : lis_events_weekly_settings();
	$now  = new DateTime( 'now', wp_timezone() );
	$when = new DateTime( $now->format( 'Y-m-d' ) . sprintf( ' %02d:00:00', (int) $s['hour'] ), wp_timezone() );
	$add  = ( (int) $s['day'] - (int) $now->format( 'w' ) + 7 ) % 7;
	if ( $add ) {
		$when->modify( '+' . $add . ' days' );
	} elseif ( $when < $now ) {
		$when = clone $now; // Today is send day and it's past the hour: what goes out now.
	}
	return $when;
}

function lis_events_weekly_save_settings( $s ) {
	update_option( 'lis_events_weekly', $s, false );
}

/* ---------------------------------------------------------------- table */

add_action( 'plugins_loaded', 'lis_events_weekly_maybe_install' );
function lis_events_weekly_maybe_install() {
	if ( get_option( 'lis_events_weekly_db' ) === LIS_EVENTS_WEEKLY_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t       = lis_events_weekly_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			token varchar(64) NOT NULL,
			status varchar(10) NOT NULL DEFAULT 'pending',
			created datetime NOT NULL,
			confirmed datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY token (token),
			KEY status (status)
		) $charset;"
	);
	update_option( 'lis_events_weekly_db', LIS_EVENTS_WEEKLY_DB, false );
}

function lis_events_weekly_get( $field, $value ) {
	global $wpdb;
	$t = lis_events_weekly_table();
	if ( 'token' === $field ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE token = %s", $value ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE email = %s", strtolower( $value ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Add or update a subscriber. $status 'active' (confirmed already, e.g. a
 * signed-in account) or 'pending' (needs the confirm link).
 *
 * @return object|null The row.
 */
function lis_events_weekly_upsert( $email, $status, $user_id = 0 ) {
	global $wpdb;
	$email = strtolower( trim( $email ) );
	$t     = lis_events_weekly_table();
	$row   = lis_events_weekly_get( 'email', $email );
	$now   = current_time( 'mysql', true );
	if ( $row ) {
		$data = array( 'status' => $status );
		if ( $user_id ) {
			$data['user_id'] = $user_id;
		}
		if ( 'active' === $status && 'active' !== $row->status ) {
			$data['confirmed'] = $now;
		}
		if ( 'pending' === $status ) {
			$data['token'] = wp_generate_password( 32, false );
		}
		$wpdb->update( $t, $data, array( 'id' => $row->id ) );
	} else {
		$wpdb->insert(
			$t,
			array(
				'email'     => $email,
				'user_id'   => (int) $user_id,
				'token'     => wp_generate_password( 32, false ),
				'status'    => $status,
				'created'   => $now,
				'confirmed' => 'active' === $status ? $now : null,
			)
		);
	}
	return lis_events_weekly_get( 'email', $email );
}

function lis_events_weekly_is_subscribed( $email ) {
	$row = $email ? lis_events_weekly_get( 'email', $email ) : null;
	return $row && 'active' === $row->status;
}

function lis_events_weekly_counts() {
	global $wpdb;
	$t    = lis_events_weekly_table();
	$rows = $wpdb->get_results( "SELECT status, COUNT(*) n FROM $t GROUP BY status" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$out  = array( 'active' => 0, 'pending' => 0, 'unsub' => 0 );
	foreach ( (array) $rows as $r ) {
		$out[ $r->status ] = (int) $r->n;
	}
	return $out;
}

/* ---------------------------------------------------------------- links */

function lis_events_weekly_link( $kind, $token ) {
	return add_query_arg( 'lis_weekly_' . $kind, rawurlencode( $token ), home_url( '/' ) );
}

/** Where people land after confirming / leaving: the calendar's weekend view. */
function lis_events_weekly_landing( $status ) {
	$cal = function_exists( 'lis_events_calendar_page_url' ) ? lis_events_calendar_page_url() : '';
	$url = $cal ? add_query_arg( 'when', 'weekend', $cal ) : home_url( '/' );
	return add_query_arg( 'lis_weekly', $status, $url );
}

/* ---------------------------------------------------------------- sign up */

add_shortcode( 'lis_weekend_email', 'lis_events_weekly_form_shortcode' );
function lis_events_weekly_form_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'title' => 'This weekend in Sandpoint, every Thursday',
			'text'  => 'A short email with the weekend’s events. Free, and you can stop it anytime.',
		),
		$atts,
		'lis_weekend_email'
	);
	$user   = wp_get_current_user();
	$signed = $user && $user->exists();
	$on     = $signed && lis_events_weekly_is_subscribed( $user->user_email );
	ob_start();
	lis_events_weekly_form_css();
	?>
	<div class="lis-wkm">
		<p class="lis-wkm-title"><?php echo esc_html( $atts['title'] ); ?></p>
		<?php if ( $on ) : ?>
			<p class="lis-wkm-text">You&rsquo;re on the list. It goes to <?php echo esc_html( $user->user_email ); ?>.</p>
		<?php else : ?>
			<p class="lis-wkm-text"><?php echo esc_html( $atts['text'] ); ?></p>
			<form class="lis-wkm-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lis_events_weekly_signup">
				<input type="hidden" name="back" value="<?php echo esc_attr( remove_query_arg( 'lis_weekly', wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ) ); ?>">
				<?php if ( $signed ) : ?>
					<?php wp_nonce_field( 'lis_events_weekly_signup', 'lis_weekly_nonce' ); ?>
					<button type="submit" class="lis-wkm-btn">Send it to <?php echo esc_html( $user->user_email ); ?></button>
				<?php else : ?>
					<label class="screen-reader-text" for="lis-wkm-email">Email address</label>
					<input id="lis-wkm-email" type="email" name="email" required autocomplete="email" inputmode="email" placeholder="you@example.com">
					<span class="lis-wkm-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></span>
					<button type="submit" class="lis-wkm-btn">Sign me up</button>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

function lis_events_weekly_form_css() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style id="lis-wkm-css">
	.lis-wkm{max-width:560px;margin:0 auto;padding:20px;border:1px solid rgba(22,40,31,.12);border-radius:14px;background:#fff;font-family:'Source Sans 3',system-ui,sans-serif;color:#16281F}
	.lis-wkm-title{margin:0 0 4px;font-size:18px;font-weight:600;line-height:1.3}
	.lis-wkm-text{margin:0 0 12px;font-size:15px;line-height:1.45;color:#4a5a51}
	.lis-wkm-form{display:flex;gap:8px;flex-wrap:wrap}
	.lis-wkm-form input[type=email]{flex:1 1 220px;min-height:44px;padding:0 14px;border:1px solid rgba(22,40,31,.25);border-radius:10px;font:inherit;font-size:16px;background:#fff;color:inherit}
	.lis-wkm-btn{min-height:44px;padding:0 18px;border:0;border-radius:999px;background:#a94f2c;color:#fff;font:inherit;font-size:15px;font-weight:600;cursor:pointer}
	.lis-wkm-btn:hover,.lis-wkm-btn:focus-visible{background:#8c3e20}
	.lis-wkm-hp{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}
	</style>
	<?php
}

add_action( 'admin_post_lis_events_weekly_signup', 'lis_events_weekly_handle_signup' );
add_action( 'admin_post_nopriv_lis_events_weekly_signup', 'lis_events_weekly_handle_signup' );
function lis_events_weekly_handle_signup() {
	$back = isset( $_POST['back'] ) ? wp_validate_redirect( home_url( wp_unslash( $_POST['back'] ) ), home_url( '/' ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$go   = function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'lis_weekly', $status, $back ) );
		exit;
	};
	$user = wp_get_current_user();
	if ( $user && $user->exists() ) {
		check_admin_referer( 'lis_events_weekly_signup', 'lis_weekly_nonce' );
		lis_events_weekly_upsert( $user->user_email, 'active', $user->ID );
		$go( 'on' );
	}
	// Signed out: no nonce (pages are cached); a honeypot and a per-IP limit instead.
	if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$go( 'check' );
	}
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! is_email( $email ) ) {
		$go( 'bad' );
	}
	$ip  = 'lis_wkm_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 20 );
	$hit = (int) get_transient( $ip );
	if ( $hit >= 5 ) {
		$go( 'slow' );
	}
	set_transient( $ip, $hit + 1, HOUR_IN_SECONDS );

	$row = lis_events_weekly_get( 'email', $email );
	// Already on the list: say the same thing as a new sign-up, so the form
	// can't be used to find out who's subscribed.
	if ( ! $row || 'active' !== $row->status ) {
		$row = lis_events_weekly_upsert( $email, 'pending' );
		lis_events_weekly_send_confirm( $row );
	}
	$go( 'check' );
}

function lis_events_weekly_send_confirm( $row ) {
	$url  = lis_events_weekly_link( 'confirm', $row->token );
	$body = lis_events_weekly_shell(
		'Confirm your weekly email',
		'<p style="margin:0 0 16px">Tap the button to start getting <strong>This weekend in Sandpoint</strong> every Thursday morning.</p>'
		. lis_events_weekly_button( $url, 'Yes, send it to me' )
		. '<p style="margin:16px 0 0;font-size:13px;color:#6b776f">Didn’t ask for this? Ignore this email and nothing happens.</p>',
		''
	);
	return lis_events_weekly_mail( $row->email, 'Confirm your weekly Sandpoint email', $body, "Confirm your weekly email:\n$url\n\nDidn't ask for this? Ignore this email.", array() );
}

/* ---------------------------------------------------------------- confirm / leave */

add_action( 'template_redirect', 'lis_events_weekly_links', 1 );
function lis_events_weekly_links() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['lis_weekly_confirm'] ) ) {
		$row = lis_events_weekly_get( 'token', sanitize_text_field( wp_unslash( $_GET['lis_weekly_confirm'] ) ) );
		if ( $row && 'unsub' !== $row->status ) {
			lis_events_weekly_upsert( $row->email, 'active' );
			nocache_headers();
			wp_safe_redirect( lis_events_weekly_landing( 'confirmed' ) );
			exit;
		}
		wp_safe_redirect( lis_events_weekly_landing( 'expired' ) );
		exit;
	}
	if ( isset( $_GET['lis_weekly_unsub'] ) ) {
		$token = sanitize_text_field( wp_unslash( $_GET['lis_weekly_unsub'] ) );
		$row   = lis_events_weekly_get( 'token', $token );
		nocache_headers();
		// One-click (RFC 8058) or the button below: POST does it.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			if ( $row ) {
				global $wpdb;
				$wpdb->update( lis_events_weekly_table(), array( 'status' => 'unsub' ), array( 'id' => $row->id ) );
			}
			if ( ! empty( $_POST['List-Unsubscribe'] ) ) {
				status_header( 200 );
				exit;
			}
			wp_safe_redirect( lis_events_weekly_landing( 'off' ) );
			exit;
		}
		// GET shows a button, so link scanners in mail apps can't unsubscribe people.
		$msg = $row && 'unsub' !== $row->status
			? '<h1 style="font-size:24px">Stop the weekly email?</h1><p>You won’t get <strong>This weekend in Sandpoint</strong> anymore.</p><form method="post"><button type="submit" style="min-height:44px;padding:0 20px;border:0;border-radius:999px;background:#a94f2c;color:#fff;font-size:16px;font-weight:600;cursor:pointer">Unsubscribe</button></form><p style="margin-top:18px"><a href="' . esc_url( home_url( '/' ) ) . '">Never mind, take me to the site</a></p>'
			: '<h1 style="font-size:24px">You’re not on the list</h1><p>This email address doesn’t get the weekly email.</p><p><a href="' . esc_url( home_url( '/' ) ) . '">Go to Living in Sandpoint</a></p>';
		wp_die( $msg, 'Weekly email', array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	// phpcs:enable
}

/** Small toast after sign-up / confirm / leave (?lis_weekly=…). */
add_action( 'wp_footer', 'lis_events_weekly_toast', 40 );
function lis_events_weekly_toast() {
	$s    = isset( $_GET['lis_weekly'] ) ? sanitize_key( wp_unslash( $_GET['lis_weekly'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msgs = array(
		'check'     => 'Almost done: check your inbox for a confirm link.',
		'confirmed' => 'You’re on the list. See you Thursday morning.',
		'on'        => 'You’re on the list. See you Thursday morning.',
		'off'       => 'Done. You won’t get the weekly email anymore.',
		'bad'       => 'That email address doesn’t look right. Try again?',
		'slow'      => 'Too many tries. Please wait a bit and try again.',
		'expired'   => 'That link has expired. Sign up again to get a new one.',
	);
	if ( ! isset( $msgs[ $s ] ) ) {
		return;
	}
	?>
	<div class="lis-wkm-toast" role="status"><?php echo esc_html( $msgs[ $s ] ); ?></div>
	<style>.lis-wkm-toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));transform:translateX(-50%);z-index:99999;max-width:calc(100vw - 32px);padding:12px 18px;border-radius:12px;background:#16281F;color:#fff;font:600 15px/1.35 'Source Sans 3',system-ui,sans-serif;box-shadow:0 14px 40px -14px rgba(0,0,0,.5);animation:lisWkmT .3s ease-out}@media (max-width:767px){.lis-wkm-toast{bottom:calc(96px + env(safe-area-inset-bottom))}}@keyframes lisWkmT{from{opacity:0;transform:translate(-50%,8px)}}</style>
	<script>setTimeout(function(){var t=document.querySelector('.lis-wkm-toast');if(t)t.remove()},6000);try{var u=new URL(location.href);u.searchParams.delete('lis_weekly');history.replaceState(null,'',u)}catch(e){}</script>
	<?php
}

/* ---------------------------------------------------------------- account settings row */

/**
 * The checkbox row for Account → Settings (printed by lis-directory when this
 * function exists). Ticking it saves right away.
 */
function lis_events_weekly_account_row() {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return '';
	}
	$on = lis_events_weekly_is_subscribed( $user->user_email );
	ob_start();
	?>
	<form class="lis-account-settings-check-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lis_events_weekly_account">
		<input type="hidden" name="back" value="<?php echo esc_attr( remove_query_arg( 'lis_weekly', wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ) ); ?>">
		<input type="hidden" name="weekly" value="0">
		<?php wp_nonce_field( 'lis_events_weekly_account', 'lis_weekly_nonce' ); ?>
		<label class="lis-account-settings-check">
			<input type="checkbox" name="weekly" value="1" <?php checked( $on ); ?> onchange="this.form.submit()">
			<span>Weekly &ldquo;This weekend in Sandpoint&rdquo; email, Thursday mornings</span>
		</label>
		<noscript><button type="submit">Save</button></noscript>
	</form>
	<?php
	return ob_get_clean();
}

add_action( 'admin_post_lis_events_weekly_account', 'lis_events_weekly_handle_account' );
function lis_events_weekly_handle_account() {
	check_admin_referer( 'lis_events_weekly_account', 'lis_weekly_nonce' );
	$user = wp_get_current_user();
	$back = isset( $_POST['back'] ) ? wp_validate_redirect( home_url( wp_unslash( $_POST['back'] ) ), home_url( '/account/settings/' ) ) : home_url( '/account/settings/' );
	$on   = ! empty( $_POST['weekly'] );
	if ( $on ) {
		lis_events_weekly_upsert( $user->user_email, 'active', $user->ID );
	} else {
		$row = lis_events_weekly_get( 'email', $user->user_email );
		if ( $row ) {
			global $wpdb;
			$wpdb->update( lis_events_weekly_table(), array( 'status' => 'unsub' ), array( 'id' => $row->id ) );
		}
	}
	wp_safe_redirect( add_query_arg( 'lis_weekly', $on ? 'on' : 'off', $back ) );
	exit;
}

/* ---------------------------------------------------------------- the email */

/**
 * The weekly email for the weekend after $now.
 *
 * @return array|null array( subject, html, text, count ) or null when the weekend has nothing.
 */
function lis_events_weekly_build( ?DateTime $now = null ) {
	$now    = $now ? $now : new DateTime( 'now', wp_timezone() );
	$events = lis_events_weekend_events( $now );
	if ( ! $events ) {
		return null;
	}
	$days = lis_events_weekend_days( $events, $now, (int) apply_filters( 'lis_events_weekly_per_day', 6 ) );
	list( $start, $end ) = lis_events_weekend_bounds( $now );
	$utm   = array( 'utm_source' => 'weekly-email', 'utm_medium' => 'email', 'utm_campaign' => 'weekend-' . $start->format( 'Y-m-d' ) );
	if ( $start->format( 'Y-m-d' ) === $end->format( 'Y-m-d' ) ) {
		$range = $start->format( 'M j' );
	} else {
		$range = $start->format( 'M j' ) . '–' . ( $start->format( 'M' ) === $end->format( 'M' ) ? $end->format( 'j' ) : $end->format( 'M j' ) );
	}
	$html  = '';
	$text  = "This weekend in Sandpoint · $range\n\n";
	$shown = 0;
	foreach ( $days as $day ) {
		if ( ! $day['events'] ) {
			continue;
		}
		$label = $day['date']->format( 'l' ) . ' · ' . $day['date']->format( 'M j' );
		$html .= '<h2 style="margin:28px 0 8px;font:600 13px/1.2 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#a94f2c">' . esc_html( $label ) . '</h2>';
		$text .= strtoupper( $label ) . "\n";
		foreach ( $day['events'] as $ev ) {
			$shown++;
			$time  = lis_events_weekend_time( $ev, $day['start'] );
			$url   = add_query_arg( $utm, $ev['permalink'] );
			$venue = trim( (string) ( $ev['venue'] ?? '' ) );
			$meta  = esc_html( $time ) . ( $venue ? ' · ' . esc_html( $venue ) : '' );
			$star  = ! empty( $ev['featured'] ) ? '<span style="display:inline-block;margin:0 0 4px;padding:2px 8px;border-radius:999px;background:#f6e8df;color:#8c3e20;font-size:12px;font-weight:600">Don’t miss</span><br>' : '';
			$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse"><tr><td style="padding:12px 0;border-top:1px solid #ece8df">'
				. $star
				. '<a href="' . esc_url( $url ) . '" style="font:600 17px/1.35 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#16281F;text-decoration:none">' . esc_html( $ev['title'] ) . '</a>'
				. '<div style="margin-top:3px;font:400 14px/1.4 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#5b675f">' . $meta . '</div>'
				. '</td></tr></table>';
			$text .= '- ' . $ev['title'] . ' (' . $time . ( $venue ? ', ' . $venue : '' ) . ")\n  " . $url . "\n";
		}
		$text .= "\n";
	}
	$all   = function_exists( 'lis_events_calendar_page_url' ) && lis_events_calendar_page_url() ? lis_events_calendar_page_url() : home_url( '/' );
	$all   = add_query_arg( array_merge( array( 'when' => 'weekend' ), $utm ), $all );
	$total = count( $events );
	$more  = $total > $shown ? 'See all ' . $total . ' events this weekend' : 'See the whole weekend';
	$html .= '<div style="margin-top:28px">' . lis_events_weekly_button( $all, $more ) . '</div>';
	$text .= "$more: $all\n";

	$first   = $days ? array_values( array_filter( $days, function ( $d ) { return ! empty( $d['events'] ); } ) ) : array();
	$lead    = $first ? $first[0]['events'][0]['title'] : '';
	$subject = apply_filters(
		'lis_events_weekly_subject',
		$lead ? 'This weekend in Sandpoint: ' . wp_html_excerpt( $lead, 60, '…' ) . ( $total > 1 ? ' + ' . ( $total - 1 ) . ' more' : '' ) : 'This weekend in Sandpoint',
		$events
	);
	$intro = '<p style="margin:0;font:400 16px/1.5 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#3d4a42">' . esc_html( $total . ( 1 === $total ? ' event' : ' events' ) . ' around town, ' . $range . '.' ) . '</p>';
	return array(
		'subject' => $subject,
		'title'   => 'This weekend in Sandpoint',
		'html'    => $intro . $html,
		'text'    => $text,
		'count'   => $total,
		'weekend' => $start->format( 'Y-m-d' ),
	);
}

function lis_events_weekly_button( $url, $label ) {
	return '<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="border-radius:999px;background:#a94f2c"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:13px 22px;font:600 15px/1 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#ffffff;text-decoration:none;border-radius:999px">' . esc_html( $label ) . '</a></td></tr></table>';
}

/** The branded wrapper. $unsub = unsubscribe URL ('' for the confirm email). */
function lis_events_weekly_shell( $title, $inner, $unsub ) {
	$foot = $unsub
		? 'You get this because you signed up at livinginsandpoint.com. <a href="' . esc_url( $unsub ) . '" style="color:#6b776f">Unsubscribe</a>'
		: 'Living in Sandpoint · livinginsandpoint.com';
	return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . esc_html( $title ) . '</title></head>'
		. '<body style="margin:0;padding:0;background:#f4f1ea">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea"><tr><td align="center" style="padding:24px 12px">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FBFAF6;border-radius:16px;overflow:hidden">'
		. '<tr><td style="padding:22px 28px;background:#16281F"><a href="' . esc_url( home_url( '/' ) ) . '" style="font:600 13px/1 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;color:#FBFAF6;text-decoration:none">Living in Sandpoint</a>'
		. '<div style="margin-top:10px;font:600 26px/1.2 Georgia,\'Times New Roman\',serif;color:#ffffff">' . esc_html( $title ) . '</div></td></tr>'
		. '<tr><td style="padding:24px 28px 32px;font:400 16px/1.5 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#16281F">' . $inner . '</td></tr>'
		. '</table>'
		. '<p style="max-width:600px;margin:16px auto 0;font:400 12px/1.5 -apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#6b776f">' . $foot . '</p>'
		. '</td></tr></table></body></html>';
}

/** Send one HTML email with a plain-text part. */
function lis_events_weekly_mail( $to, $subject, $html, $text, $headers ) {
	$alt = function ( $phpmailer ) use ( $text ) {
		$phpmailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	};
	$name = function () {
		return 'Living in Sandpoint';
	};
	add_action( 'phpmailer_init', $alt );
	add_filter( 'wp_mail_from_name', $name, 99 );
	$ok = wp_mail( $to, $subject, $html, array_merge( array( 'Content-Type: text/html; charset=UTF-8' ), $headers ) );
	remove_action( 'phpmailer_init', $alt );
	remove_filter( 'wp_mail_from_name', $name, 99 );
	return $ok;
}

function lis_events_weekly_send_one( $row, $mail ) {
	$unsub = lis_events_weekly_link( 'unsub', $row->token );
	return lis_events_weekly_mail(
		$row->email,
		$mail['subject'],
		lis_events_weekly_shell( $mail['title'], $mail['html'], $unsub ),
		$mail['text'] . "\nUnsubscribe: $unsub\n",
		array( 'List-Unsubscribe: <' . $unsub . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' )
	);
}

/* ---------------------------------------------------------------- schedule */

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'lis_events_weekly_tick' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'lis_events_weekly_tick' );
	}
} );
add_action( 'lis_events_weekly_tick', 'lis_events_weekly_tick' );
add_action( 'lis_events_weekly_batch', 'lis_events_weekly_batch' );

function lis_events_weekly_tick() {
	global $wpdb;
	// Unconfirmed sign-ups older than a week are dropped.
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . lis_events_weekly_table() . " WHERE status = 'pending' AND created < %s", gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$s = lis_events_weekly_settings();
	if ( empty( $s['enabled'] ) ) {
		return;
	}
	if ( ! empty( $s['run'] ) ) {
		lis_events_weekly_batch();
		return;
	}
	$now = new DateTime( 'now', wp_timezone() );
	if ( (int) $now->format( 'w' ) !== (int) $s['day'] || (int) $now->format( 'G' ) < (int) $s['hour'] ) {
		return;
	}
	list( $start ) = lis_events_weekend_bounds( $now );
	if ( $s['last_sent'] === $start->format( 'Y-m-d' ) ) {
		return;
	}
	$mail = lis_events_weekly_build( $now );
	if ( ! $mail ) {
		$s['last_sent'] = $start->format( 'Y-m-d' );
		lis_events_weekly_save_settings( $s );
		return;
	}
	set_transient( 'lis_events_weekly_mail', $mail, DAY_IN_SECONDS );
	$s['run'] = array( 'weekend' => $mail['weekend'], 'after' => 0, 'sent' => 0, 'failed' => 0, 'started' => time() );
	lis_events_weekly_save_settings( $s );
	lis_events_weekly_batch();
}

function lis_events_weekly_batch() {
	global $wpdb;
	$s    = lis_events_weekly_settings();
	$run  = $s['run'];
	$mail = get_transient( 'lis_events_weekly_mail' );
	if ( empty( $run ) || ! $mail ) {
		$s['run'] = null;
		lis_events_weekly_save_settings( $s );
		return;
	}
	$t    = lis_events_weekly_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = 'active' AND id > %d ORDER BY id LIMIT %d", (int) $run['after'], LIS_EVENTS_WEEKLY_BATCH ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $rows as $row ) {
		if ( lis_events_weekly_send_one( $row, $mail ) ) {
			$run['sent']++;
		} else {
			$run['failed']++;
		}
		$run['after'] = (int) $row->id;
	}
	if ( count( $rows ) < LIS_EVENTS_WEEKLY_BATCH ) {
		$s['last_sent'] = $run['weekend'];
		$s['last_run']  = array_merge( $run, array( 'finished' => time() ) );
		$s['run']       = null;
		delete_transient( 'lis_events_weekly_mail' );
	} else {
		$s['run'] = $run;
		wp_schedule_single_event( time() + 60, 'lis_events_weekly_batch' );
	}
	lis_events_weekly_save_settings( $s );
}

/* ---------------------------------------------------------------- admin */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=lis_event', 'Weekly email', 'Weekly email', 'manage_options', 'lis-weekly-email', 'lis_events_weekly_admin_page' );
} );

add_action( 'admin_post_lis_events_weekly_admin', 'lis_events_weekly_admin_save' );
function lis_events_weekly_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'lis_events_weekly_admin' );
	$s    = lis_events_weekly_settings();
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$back = admin_url( 'edit.php?post_type=lis_event&page=lis-weekly-email' );
	if ( 'save' === $do ) {
		$s['enabled'] = ! empty( $_POST['enabled'] );
		$s['day']     = max( 0, min( 6, (int) ( $_POST['day'] ?? 4 ) ) );
		$s['hour']    = max( 0, min( 23, (int) ( $_POST['hour'] ?? 7 ) ) );
		lis_events_weekly_save_settings( $s );
		$back = add_query_arg( 'msg', 'saved', $back );
	} elseif ( 'test' === $do ) {
		$user = wp_get_current_user();
		$mail = lis_events_weekly_build( lis_events_weekly_next_send( $s ) );
		if ( ! $mail ) {
			$back = add_query_arg( 'msg', 'empty', $back );
		} else {
			$row  = lis_events_weekly_get( 'email', $user->user_email );
			$fake = $row ? $row : (object) array( 'email' => $user->user_email, 'token' => 'test' );
			$mail['subject'] = '[Test] ' . $mail['subject'];
			$back = add_query_arg( 'msg', lis_events_weekly_send_one( $fake, $mail ) ? 'test' : 'fail', $back );
		}
	}
	wp_safe_redirect( $back );
	exit;
}

function lis_events_weekly_admin_page() {
	$s      = lis_events_weekly_settings();
	$c      = lis_events_weekly_counts();
	$next   = lis_events_weekly_next_send( $s );
	$mail   = lis_events_weekly_build( $next );
	$msg    = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$notes  = array(
		'saved' => 'Saved.',
		'test'  => 'Test sent to ' . wp_get_current_user()->user_email . '.',
		'fail'  => 'WordPress couldn’t send the test email.',
		'empty' => 'Nothing is on the calendar for that weekend yet, so there’s nothing to send.',
	);
	$days   = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
	$last   = ! empty( $s['last_run'] ) ? $s['last_run'] : null;
	?>
	<div class="wrap">
		<h1>Weekly email</h1>
		<?php if ( isset( $notes[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo 'fail' === $msg ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $notes[ $msg ] ); ?></p></div>
		<?php endif; ?>
		<p><strong><?php echo (int) $c['active']; ?></strong> subscribed · <?php echo (int) $c['pending']; ?> waiting to confirm · <?php echo (int) $c['unsub']; ?> unsubscribed.
			<?php if ( $last ) : ?>
				Last sent <?php echo esc_html( wp_date( 'M j, g:i a', (int) $last['finished'] ) ); ?> to <?php echo (int) $last['sent']; ?><?php echo $last['failed'] ? ' (' . (int) $last['failed'] . ' failed)' : ''; ?>.
			<?php endif; ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lis_events_weekly_admin">
			<?php wp_nonce_field( 'lis_events_weekly_admin' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Sending</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>> Send the email to subscribers every week</label>
					<p class="description">Off by default. Sign-ups work either way.</p></td></tr>
				<tr><th>When</th><td>
					<select name="day"><?php foreach ( $days as $i => $d ) : ?><option value="<?php echo (int) $i; ?>" <?php selected( (int) $s['day'], $i ); ?>><?php echo esc_html( $d ); ?></option><?php endforeach; ?></select>
					from <select name="hour"><?php for ( $h = 0; $h < 24; $h++ ) : ?><option value="<?php echo (int) $h; ?>" <?php selected( (int) $s['hour'], $h ); ?>><?php echo esc_html( ( $h % 12 ? $h % 12 : 12 ) . ( $h < 12 ? ' AM' : ' PM' ) ); ?></option><?php endfor; ?></select>
					<p class="description">Site time. Choose Thursday or Friday so the email covers the coming weekend.</p></td></tr>
			</table>
			<p>
				<button class="button button-primary" name="do" value="save">Save</button>
				<button class="button" name="do" value="test">Send me a test</button>
			</p>
		</form>
		<p>Sign-up form shortcode: <code>[lis_weekend_email]</code>. Signed-in people can also turn it on under Account → Settings.</p>
		<h2>Next email: <?php echo esc_html( $next->format( 'l, M j, g A' ) ); ?></h2>
		<p class="description">Built from what’s on the calendar right now; it’s rebuilt when it sends.</p>
		<?php if ( $mail ) : ?>
			<p><strong>Subject:</strong> <?php echo esc_html( $mail['subject'] ); ?></p>
			<iframe title="Email preview" style="width:100%;max-width:680px;height:900px;border:1px solid #dcdcde;background:#fff" srcdoc="<?php echo esc_attr( lis_events_weekly_shell( $mail['title'], $mail['html'], home_url( '/' ) ) ); ?>"></iframe>
		<?php else : ?>
			<p>Nothing on the calendar this weekend.</p>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------------------------------------------------------------- privacy */

add_filter( 'wp_privacy_personal_data_erasers', function ( $erasers ) {
	$erasers['lis-weekly-email'] = array(
		'eraser_friendly_name' => 'Weekly email sign-up',
		'callback'             => function ( $email ) {
			global $wpdb;
			$n = $wpdb->delete( lis_events_weekly_table(), array( 'email' => strtolower( $email ) ) );
			return array( 'items_removed' => (bool) $n, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $erasers;
} );

add_action( 'delete_user', function ( $user_id ) {
	$user = get_userdata( $user_id );
	if ( $user ) {
		global $wpdb;
		$wpdb->delete( lis_events_weekly_table(), array( 'email' => strtolower( $user->user_email ) ) );
	}
} );
