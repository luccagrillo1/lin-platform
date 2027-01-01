<?php
/**
 * "Upcoming at <business>" on LIS Directory listing pages (v1.11.0, idea 13).
 *
 * Hooks LIS Directory's `lis_directory_single_listing_sections` action (0.57.0+)
 * and lists the next events (90 days, 5 at most) whose venue resolves to that
 * listing — the same match the event page uses to link its venue
 * (lis_events_find_venue_listing_id: per-event override, then loose title
 * match). Nothing prints when there are none. Filter:
 * `lis_events_listing_upcoming_limit`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upcoming events at a listing, soonest first; a weekly series appears once.
 */
function lis_events_listing_upcoming_events( $listing_id, $limit = 5 ) {
	$listing_id = (int) $listing_id;
	if ( $listing_id <= 0 || ! function_exists( 'lis_events_query_range' ) ) {
		return [];
	}
	$now    = time();
	$range  = lis_events_query_range( $now, $now + 90 * DAY_IN_SECONDS );
	$events = isset( $range['events'] ) ? (array) $range['events'] : [];
	$seen   = [];
	$out    = [];
	$match  = [];
	foreach ( $events as $ev ) {
		if ( max( (int) $ev['start_unix'], (int) $ev['end_unix'] ) < $now ) {
			continue;
		}
		$post_id = ! empty( $ev['master_id'] ) ? (int) $ev['master_id'] : (int) $ev['id'];
		if ( ! isset( $match[ $post_id ] ) ) {
			$match[ $post_id ] = lis_events_find_venue_listing_id( isset( $ev['venue'] ) ? $ev['venue'] : '', $post_id ) === $listing_id;
		}
		// Same title at the same time = a duplicate post; show it once.
		$dup = 't' . strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $ev['title'] ) ) . '@' . (int) $ev['start_unix'];
		if ( ! $match[ $post_id ] || isset( $seen[ $post_id ] ) || isset( $seen[ $dup ] ) ) {
			continue;
		}
		$seen[ $post_id ] = true;
		$seen[ $dup ]     = true;
		$out[]            = $ev;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

add_action( 'lis_directory_single_listing_sections', 'lis_events_render_listing_upcoming' );

function lis_events_render_listing_upcoming( $listing_id ) {
	$limit  = max( 1, (int) apply_filters( 'lis_events_listing_upcoming_limit', 5, $listing_id ) );
	$events = lis_events_listing_upcoming_events( $listing_id, $limit );
	if ( ! $events ) {
		lis_events_render_listing_submit_banner( $listing_id, false );
		return;
	}
	$name     = lis_events_decode_entities( get_the_title( $listing_id ) );
	$calendar = lis_events_calendar_page_url();
	$tz       = wp_timezone();
	?>
	<div class="lis-listing-section lis-listing-upcoming">
		<h2><?php echo esc_html( 'Upcoming at ' . $name ); ?></h2>
		<ul class="lis-listing-upcoming-list">
			<?php foreach ( $events as $ev ) : ?>
				<?php
				$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
				$when  = $start->format( 'D, M j' );
				if ( ! empty( $ev['all_day'] ) ) {
					$when .= ' · All day';
				} elseif ( empty( $ev['time_tbd'] ) ) {
					$when .= ' · ' . str_replace( ':00', '', $start->format( 'g:i a' ) );
				}
				if ( ! empty( $ev['recurrence_summary'] ) ) {
					$when .= ' · ' . $ev['recurrence_summary'];
				}
				?>
				<li>
					<a href="<?php echo esc_url( $ev['permalink'] ); ?>"><?php echo esc_html( $ev['title'] ); ?></a>
					<span><?php echo esc_html( $when ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php lis_events_render_listing_submit_banner( $listing_id, true ); ?>
		<?php lis_events_render_embed_code( $listing_id ); ?>
		<?php if ( $calendar ) : ?>
			<p class="lis-listing-upcoming-more"><a href="<?php echo esc_url( add_query_arg( 'q', rawurlencode( $name ), $calendar ) ); ?>">More on the event calendar &rarr;</a></p>
		<?php endif; ?>
		<style>
		.lis-listing-upcoming-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
		.lis-listing-upcoming-list li { margin: 0; display: flex; flex-direction: column; gap: 2px; }
		.lis-listing-upcoming-list a { font-weight: 600; }
		.lis-listing-upcoming-list span { font-size: 14px; opacity: .75; }
		.lis-listing-upcoming-more { margin: 12px 0 0; font-weight: 600; }
		</style>
	</div>
	<?php
}

/**
 * Venue suggestions for the submit form (v1.12.0, idea 24): published LIS
 * Directory listings as name => address. Cached 12 hours alongside the
 * listing title index (flushed when a listing is saved).
 */
function lis_events_venue_suggestions() {
	if ( ! post_type_exists( 'lis_listing' ) ) {
		return [];
	}
	$cached = get_transient( 'lis_events_venue_suggestions' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$out = [];
	$ids = get_posts( [
		'post_type'      => 'lis_listing',
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );
	foreach ( $ids as $id ) {
		$name = trim( lis_events_decode_entities( get_the_title( $id ) ) );
		if ( '' === $name || isset( $out[ $name ] ) ) {
			continue;
		}
		$out[ $name ] = trim( lis_events_decode_entities( (string) get_post_meta( $id, '_lis_listing_address', true ) ) );
	}
	set_transient( 'lis_events_venue_suggestions', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

add_action( 'save_post_lis_listing', function () {
	delete_transient( 'lis_events_venue_suggestions' );
} );

/**
 * Embeddable "Upcoming at <business>" widget (v1.13.0, idea 34).
 *
 * /?lis_events_embed=<listing id>&limit=5 is a tiny self-contained page for
 * an <iframe> on the business's own site: the same events as the listing's
 * "Upcoming at" section, each linking (new tab) to its page here, plus a
 * "More Sandpoint events" credit link. The listing's owner (and staff) see
 * the iframe code under that section. noindex; cached 30 minutes.
 */
function lis_events_embed_url( $listing_id, $limit = 5 ) {
	return add_query_arg( [ 'lis_events_embed' => (int) $listing_id, 'limit' => (int) $limit ], home_url( '/' ) );
}

add_action( 'template_redirect', function () {
	if ( empty( $_GET['lis_events_embed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$listing_id = absint( $_GET['lis_events_embed'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$limit      = isset( $_GET['limit'] ) ? min( 10, max( 1, absint( $_GET['limit'] ) ) ) : 5; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $listing_id || 'lis_listing' !== get_post_type( $listing_id ) || 'publish' !== get_post_status( $listing_id ) ) {
		status_header( 404 );
		exit;
	}
	$key  = 'lis_ev_embed_' . $listing_id . '_' . $limit . '_' . get_option( 'lis_events_ics_gen', 0 );
	$html = get_transient( $key );
	if ( false === $html ) {
		$events   = lis_events_listing_upcoming_events( $listing_id, $limit );
		$name     = lis_events_decode_entities( get_the_title( $listing_id ) );
		$calendar = lis_events_calendar_page_url();
		$tz       = wp_timezone();
		ob_start();
		?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?php echo esc_html( 'Upcoming at ' . $name ); ?></title>
<style>
body{margin:0;padding:12px;font:15px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1A1D19;background:transparent}
h2{margin:0 0 8px;font-size:16px}
ul{list-style:none;margin:0;padding:0}
li{padding:8px 0;border-top:1px solid #DEDFD8}
li:first-child{border-top:0}
a{color:#2C5240;font-weight:600;text-decoration:none}
a:hover{text-decoration:underline}
span{display:block;font-size:13px;color:#5C6159}
.credit{margin:10px 0 0;font-size:12px}
.credit a{font-weight:500}
</style></head><body>
<h2><?php echo esc_html( 'Upcoming at ' . $name ); ?></h2>
<?php if ( $events ) : ?>
<ul>
	<?php foreach ( $events as $ev ) : ?>
		<?php
		$start = ( new DateTime( '@' . (int) $ev['start_unix'] ) )->setTimezone( $tz );
		$when  = $start->format( 'D, M j' ) . ( ! empty( $ev['all_day'] ) ? ' · All day' : ( empty( $ev['time_tbd'] ) ? ' · ' . str_replace( ':00', '', $start->format( 'g:i a' ) ) : '' ) );
		?>
	<li><a href="<?php echo esc_url( $ev['permalink'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $ev['title'] ); ?></a><span><?php echo esc_html( $when ); ?></span></li>
	<?php endforeach; ?>
</ul>
<?php else : ?>
<p>Nothing on the calendar right now.</p>
<?php endif; ?>
<p class="credit"><a href="<?php echo esc_url( $calendar ? $calendar : home_url( '/' ) ); ?>" target="_blank" rel="noopener">More Sandpoint events on <?php echo esc_html( get_bloginfo( 'name' ) ); ?> &rarr;</a></p>
</body></html>
		<?php
		$html = ob_get_clean();
		set_transient( $key, $html, 30 * MINUTE_IN_SECONDS );
	}
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header_remove( 'X-Frame-Options' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
	exit;
}, 1 );

/** Iframe code for the listing's owner and staff, under "Upcoming at". */
function lis_events_render_embed_code( $listing_id ) {
	$owner = (int) get_post_field( 'post_author', $listing_id );
	if ( ! is_user_logged_in() || ( get_current_user_id() !== $owner && ! current_user_can( 'edit_others_posts' ) ) ) {
		return;
	}
	$code = '<iframe src="' . esc_url( lis_events_embed_url( $listing_id ) ) . '" title="Upcoming events" width="100%" height="360" style="border:0;max-width:480px" loading="lazy"></iframe>';
	?>
	<details class="lis-listing-embed">
		<summary>Show these events on your own website</summary>
		<p>Paste this where you want the list. It updates by itself.</p>
		<textarea readonly rows="3" onclick="this.select()"><?php echo esc_textarea( $code ); ?></textarea>
	</details>
	<style>.lis-listing-embed{margin-top:12px;font-size:14px}.lis-listing-embed summary{cursor:pointer;font-weight:600}.lis-listing-embed textarea{width:100%;font:12px/1.4 ui-monospace,Menlo,monospace}</style>
	<?php
}

/**
 * "Hosting something here? Add it to the calendar" (v1.14.0, idea 35): on
 * every listing page, inside "Upcoming at" when there are events, on its own
 * when there aren't. Links to the submit form with the venue filled in.
 */
function lis_events_render_listing_submit_banner( $listing_id, $inside ) {
	$submit = lis_events_find_submit_page_url();
	if ( ! $submit || ! apply_filters( 'lis_events_listing_submit_banner', true, $listing_id ) ) {
		return;
	}
	$name = lis_events_decode_entities( get_the_title( $listing_id ) );
	$url  = add_query_arg( 'venue', (int) $listing_id, $submit );
	if ( ! $inside ) {
		echo '<div class="lis-listing-section lis-listing-submit-event">';
	}
	?>
	<p class="lis-listing-submit-banner"><span><?php echo esc_html( 'Hosting something at ' . $name . '?' ); ?></span> <a href="<?php echo esc_url( $url ); ?>">Add it to the event calendar &rarr;</a></p>
	<style>.lis-listing-submit-banner{margin:14px 0 0;padding:10px 14px;border-radius:8px;background:rgba(44,82,64,.07);font-size:15px}.lis-listing-submit-banner a{font-weight:600;white-space:nowrap}</style>
	<?php
	if ( ! $inside ) {
		echo '</div>';
	}
}
