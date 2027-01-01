<?php
/**
 * Single event template.
 *
 * Used for is_singular('lis_event') unless the active theme provides its own
 * single-lis_event.php. Routed from includes/template.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function_exists( 'lin_get_header' ) ? lin_get_header() : get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$start_unix = (int) get_post_meta( $post_id, '_lis_start_unix', true );
	$end_unix   = (int) get_post_meta( $post_id, '_lis_end_unix', true );
	$all_day    = get_post_meta( $post_id, '_lis_all_day', true );
	$venue      = get_post_meta( $post_id, '_lis_location_name', true );
	$address    = get_post_meta( $post_id, '_lis_location_address', true );
	$org_name   = get_post_meta( $post_id, '_lis_organizer_name', true );
	$org_email  = get_post_meta( $post_id, '_lis_organizer_email', true );
	$org_phone  = get_post_meta( $post_id, '_lis_organizer_phone', true );
	$event_url  = get_post_meta( $post_id, '_lis_event_url', true );
	$ticket_url = get_post_meta( $post_id, '_lis_ticket_url', true );
	$price      = lis_events_decode_entities( get_post_meta( $post_id, '_lis_price', true ) );

	$recurrence = lis_events_recurrence_summary( $post_id );

	// A date_list ("Multi-day event") master's own start/end is just an outer
	// bounding span (earliest day's start through latest day's end) — showing it
	// as a single time range would misleadingly imply the event runs
	// continuously across every day in between. The recurrence summary below
	// (v0.15.0: per-date hours when they were set) is the accurate source for
	// this shape of event, so the generic time line is suppressed in its favour.
	$is_multiday_master = ( get_post_meta( $post_id, '_lis_recurrence_type', true ) === 'date_list' );

	// Date/time display. Multi-day events show a range; same-day shows one date.
	$same_day  = $start_unix && $end_unix && wp_date( 'Y-m-d', $start_unix ) === wp_date( 'Y-m-d', $end_unix );
	$date_line = '';
	$time_line = '';

	if ( $start_unix ) {
		if ( $same_day || ! $end_unix ) {
			$date_line = wp_date( 'l, F j, Y', $start_unix );
		} else {
			$date_line = wp_date( 'F j', $start_unix ) . ' – ' . wp_date( 'F j, Y', $end_unix );
		}

		if ( $is_multiday_master ) {
			$time_line = '';
		} elseif ( $all_day ) {
			$time_line = 'All day';
		} elseif ( lis_events_is_time_tbd( $start_unix, $end_unix ) ) {
			$time_line = 'Time TBD';
		} else {
			$time_line = wp_date( 'g:i a', $start_unix );
			if ( $end_unix && $end_unix > $start_unix && $same_day ) {
				$time_line .= ' – ' . wp_date( 'g:i a', $end_unix );
			}
		}
	}

	$terms = get_the_terms( $post_id, 'lis_event_category' );
	$terms = ( is_wp_error( $terms ) || ! $terms ) ? [] : $terms;

	// Organizer/Venue terms (v0.14.0) — single term each, auto-derived from the
	// free-text name fields above. Link the name to "everything by/at this one"
	// when a matching term exists.
	$org_terms = get_the_terms( $post_id, 'lis_event_organizer' );
	$org_term  = ( ! is_wp_error( $org_terms ) && $org_terms ) ? $org_terms[0] : null;

	$venue_terms = get_the_terms( $post_id, 'lis_event_venue' );
	$venue_term  = ( ! is_wp_error( $venue_terms ) && $venue_terms ) ? $venue_terms[0] : null;

	// Directions (v1.9.0): Google Maps search on venue + address. Shown when
	// either is set (was address-only, labelled "View on map").
	$map_query = trim( lis_events_decode_entities( $venue . ' ' . str_replace( [ "\r", "\n" ], ' ', $address ) ) );
	$map_url   = $map_query
		? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $map_query )
		: '';

	// Venue → its LIS Directory listing: per-event override, else a loose title
	// match (v1.9.1; exact-title only in v1.9.0).
	$venue_listing_id = lis_events_find_venue_listing_id( $venue, $post_id );
	?>

	<div class="lis-single-event">
		<article id="event-<?php echo esc_attr( $post_id ); ?>" <?php post_class( 'lis-single-event-article' . ( lis_events_ended_at( $post_id ) ? ' lis-event-ended' : '' ) ); ?>>

			<?php if ( $terms ) : ?>
				<div class="lis-single-cats">
					<?php foreach ( $terms as $term ) :
						$color = lis_events_get_category_color( $term->term_id );
						?>
						<a class="lis-single-cat"
						   href="<?php echo esc_url( get_term_link( $term ) ); ?>"
						   style="--lis-ev-cat-color: <?php echo esc_attr( $color ); ?>;">
							<?php echo esc_html( lis_events_decode_entities( $term->name ) ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<h1 class="lis-single-title"><?php the_title(); ?></h1>

			<?php echo lis_events_ended_note_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

			<?php
			$attr_labels = lis_events_attribute_choices();
			$attr_keys   = lis_events_get_event_attributes( $post_id );
			if ( $attr_keys ) :
				?>
				<ul class="lis-single-attrs" aria-label="Good to know">
					<?php foreach ( $attr_keys as $attr_key ) : ?>
						<li><?php echo esc_html( $attr_labels[ $attr_key ] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="lis-single-thumb">
					<?php the_post_thumbnail( 'large' ); ?>
				</div>
			<?php endif; ?>

			<div class="lis-single-layout">

				<aside class="lis-single-facts">
					<?php if ( $date_line ) : ?>
						<div class="lis-fact">
							<span class="lis-fact-label">When</span>
							<span class="lis-fact-value">
								<?php echo esc_html( $date_line ); ?>
								<?php if ( $time_line ) : ?>
									<br><span class="lis-fact-sub"><?php echo esc_html( $time_line ); ?></span>
								<?php endif; ?>
								<?php if ( $recurrence ) : ?>
									<br><span class="lis-fact-recurring">↻ <?php echo esc_html( $recurrence ); ?></span>
								<?php endif; ?>
							</span>
						</div>
					<?php endif; ?>

					<?php if ( $price ) : ?>
						<div class="lis-fact">
							<span class="lis-fact-label">Cost</span>
							<span class="lis-fact-value"><?php echo esc_html( $price ); ?></span>
						</div>
					<?php endif; ?>

					<?php if ( $venue || $address ) : ?>
						<div class="lis-fact">
							<span class="lis-fact-label">Where</span>
							<span class="lis-fact-value">
								<?php if ( $venue ) : ?>
									<?php if ( $venue_listing_id ) : ?>
										<strong><a class="lis-fact-link" href="<?php echo esc_url( get_permalink( $venue_listing_id ) ); ?>"><?php echo esc_html( $venue ); ?></a></strong>
									<?php elseif ( $venue_term ) : ?>
										<strong><a class="lis-fact-link" href="<?php echo esc_url( get_term_link( $venue_term ) ); ?>"><?php echo esc_html( $venue ); ?></a></strong>
									<?php else : ?>
										<strong><?php echo esc_html( $venue ); ?></strong>
									<?php endif; ?>
								<?php endif; ?>
								<?php if ( $address ) : ?>
									<br><span class="lis-fact-sub"><?php echo nl2br( esc_html( $address ) ); ?></span>
								<?php endif; ?>
								<?php if ( $map_url ) : ?>
									<br><a class="lis-fact-link" href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener">Directions →</a>
								<?php endif; ?>
								<?php if ( $venue_listing_id && $venue_term ) : ?>
									<br><a class="lis-fact-link" href="<?php echo esc_url( get_term_link( $venue_term ) ); ?>">More events here →</a>
								<?php endif; ?>
							</span>
						</div>
					<?php endif; ?>

					<?php if ( $org_name || $org_email || $org_phone ) : ?>
						<div class="lis-fact">
							<span class="lis-fact-label">Organizer</span>
							<span class="lis-fact-value">
								<?php if ( $org_name ) : ?>
									<?php if ( $org_term ) : ?>
										<a class="lis-fact-link" href="<?php echo esc_url( get_term_link( $org_term ) ); ?>"><?php echo esc_html( $org_name ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $org_name ); ?>
									<?php endif; ?>
								<?php endif; ?>
								<?php if ( $org_email ) : ?>
									<br><a class="lis-fact-link" href="mailto:<?php echo esc_attr( $org_email ); ?>"><?php echo esc_html( $org_email ); ?></a>
								<?php endif; ?>
								<?php if ( $org_phone ) : ?>
									<br><a class="lis-fact-link" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $org_phone ) ); ?>"><?php echo esc_html( $org_phone ); ?></a>
								<?php endif; ?>
							</span>
						</div>
					<?php endif; ?>

					<div class="lis-single-actions">
						<?php $gcal_url = lis_events_google_calendar_url( lis_events_single_event_payload( $post_id ) ); ?>
						<div class="lis-ics lis-single-ics" data-lis-ics>
							<button type="button" class="lis-btn lis-btn-primary" id="lis-single-ics" data-ics-toggle aria-expanded="false" aria-haspopup="true">
								+ Add to calendar
							</button>
							<div class="lis-ics-menu" hidden>
								<?php if ( $gcal_url ) : ?>
									<a class="lis-ics-item" href="<?php echo esc_url( $gcal_url ); ?>" target="_blank" rel="noopener">Google Calendar</a>
								<?php endif; ?>
								<button type="button" class="lis-ics-item" data-ics-download>Apple / Outlook (.ics)</button>
								<span class="lis-ics-status" aria-live="polite"></span>
							</div>
						</div>
						<?php if ( $ticket_url ) : ?>
							<a class="lis-btn lis-btn-outline lis-btn-tickets" href="<?php echo esc_url( $ticket_url ); ?>" target="_blank" rel="noopener" data-lis-tickets>
								Tickets
							</a>
						<?php endif; ?>
						<?php if ( $event_url && $event_url !== $ticket_url ) : ?>
							<a class="lis-btn lis-btn-outline" href="<?php echo esc_url( $event_url ); ?>" target="_blank" rel="noopener">
								Learn more
							</a>
						<?php endif; ?>
						<button type="button" class="lis-btn lis-btn-outline" id="lis-single-share"
							data-share-url="<?php echo esc_url( get_permalink( $post_id ) ); ?>"
							data-share-title="<?php echo esc_attr( lis_events_decode_entities( get_the_title( $post_id ) ) ); ?>">
							Share
						</button>
						<?php echo lis_events_render_save_button( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
						<span class="lis-share-status" id="lis-single-share-status" aria-live="polite"></span>
					</div>
				</aside>

				<div class="lis-single-content">
					<?php the_content(); ?>
					<?php
					// "Updated" line (v1.11.0, idea 17): only when the event was edited
					// at least an hour after it was published.
					$published_ts = (int) get_post_time( 'U', true, $post_id );
					$modified_ts  = (int) get_post_modified_time( 'U', true, $post_id );
					if ( $published_ts && $modified_ts - $published_ts > HOUR_IN_SECONDS ) :
						?>
						<p class="lis-single-updated">
							Updated <time datetime="<?php echo esc_attr( get_post_modified_time( 'c', false, $post_id ) ); ?>"><?php echo esc_html( get_post_modified_time( get_option( 'date_format' ), false, $post_id, true ) ); ?></time>
						</p>
					<?php endif; ?>
				</div>

			</div>

			<?php
			// More this weekend (v1.11.0, idea 16): up to 3 other events this
			// weekend, nothing when there are none.
			echo lis_events_weekend_shortcode( [ // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				'limit'      => 3,
				'title'      => 'Also happening this weekend',
				'more'       => 'Everything this weekend',
				'exclude'    => $post_id,
				'hide_empty' => '1',
			] );
			?>

			<?php
			$archive_url = lis_events_calendar_page_url();
			if ( $archive_url ) :
				?>
				<p class="lis-single-back">
					<a href="<?php echo esc_url( $archive_url ); ?>">← All events</a>
				</p>
			<?php endif; ?>

		</article>
	</div>

	<?php
endwhile;

function_exists( 'lin_get_footer' ) ? lin_get_footer() : get_footer();
