<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id    = get_the_ID();
$start_unix = (int) get_post_meta( $post_id, '_lis_start_unix', true );
$end_unix   = (int) get_post_meta( $post_id, '_lis_end_unix', true );
$all_day    = get_post_meta( $post_id, '_lis_all_day', true );
$venue      = get_post_meta( $post_id, '_lis_location_name', true );
$event_url  = get_post_meta( $post_id, '_lis_event_url', true );

$excerpt_str = wp_trim_words( lis_events_strip_source_lines( get_the_excerpt() ?: get_the_content() ), 30 );

// Filter payload for assets/js/list-filter.js (v0.10.0).
// Categories resolve to their top-level ancestor so a card tagged "Jazz" is
// matched by the "Music" pill — same folding the calendar's filters use.
$card_cat_ids = [];
$card_terms   = get_the_terms( $post_id, 'lis_event_category' );
if ( ! is_wp_error( $card_terms ) && $card_terms ) {
	foreach ( $card_terms as $card_term ) {
		$card_cat_ids[] = lis_events_get_top_ancestor_id( $card_term->term_id );
	}
}
$card_cat_ids = array_values( array_unique( $card_cat_ids ) );

// An event with no category is filed under the "Other" pill, which uses 0 as its
// id (WordPress never issues term_id 0). Without this it would only ever appear
// under "All" — reachable, but not filterable to.
if ( empty( $card_cat_ids ) ) {
	$card_cat_ids = [ 0 ];
}

$search_blob = strtolower( wp_strip_all_tags( get_the_title() . ' ' . $venue . ' ' . $excerpt_str ) );
$search_blob = lis_events_decode_entities( $search_blob );

// Organizer/Venue terms (v0.14.0) — single term each, auto-derived from the
// free-text name fields. Used for the search-page filter selects and to link
// the venue text to its "everything at this venue" archive page.
$card_org_term  = null;
$card_org_terms = get_the_terms( $post_id, 'lis_event_organizer' );
if ( ! is_wp_error( $card_org_terms ) && $card_org_terms ) {
	$card_org_term = $card_org_terms[0];
}

$card_venue_term  = null;
$card_venue_terms = get_the_terms( $post_id, 'lis_event_venue' );
if ( ! is_wp_error( $card_venue_terms ) && $card_venue_terms ) {
	$card_venue_term = $card_venue_terms[0];
}

$date_str = $start_unix ? wp_date( 'l, F j, Y', $start_unix ) : '';
$time_str = '';

// A date_list ("Multi-day event") master's own start_unix/end_unix are just the
// outer bounding span, not a real continuous time range — show the per-date
// summary instead (v0.15.0), same reasoning as templates/single-event.php.
$is_multiday_master = ( get_post_meta( $post_id, '_lis_recurrence_type', true ) === 'date_list' );

if ( $is_multiday_master ) {
	$time_str = lis_events_recurrence_summary( $post_id );
} elseif ( $start_unix ) {
	if ( $all_day ) {
		$time_str = 'All day';
	} elseif ( lis_events_is_time_tbd( $start_unix, $end_unix ) ) {
		$time_str = 'Time TBD';
	} else {
		$time_str = wp_date( 'g:i a', $start_unix );
		if ( $end_unix && $end_unix > $start_unix && wp_date( 'Y-m-d', $end_unix ) === wp_date( 'Y-m-d', $start_unix ) ) {
			$time_str .= ' – ' . wp_date( 'g:i a', $end_unix );
		}
	}
}
?>
<article class="lis-event-card"
	data-start="<?php echo esc_attr( $start_unix ); ?>"
	data-cats="<?php echo esc_attr( implode( ',', $card_cat_ids ) ); ?>"
	data-organizer="<?php echo esc_attr( $card_org_term ? $card_org_term->term_id : '' ); ?>"
	data-venue="<?php echo esc_attr( $card_venue_term ? $card_venue_term->term_id : '' ); ?>"
	data-search="<?php echo esc_attr( $search_blob ); ?>">
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>" class="lis-event-thumb">
			<?php the_post_thumbnail( 'medium_large' ); ?>
		</a>
	<?php endif; ?>
	<div class="lis-event-body">
		<h3 class="lis-event-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>
		<div class="lis-event-meta">
			<?php if ( $date_str ) : ?><span class="lis-event-date">📅 <?php echo esc_html( $date_str ); ?></span><?php endif; ?>
			<?php if ( $time_str ) : ?><span class="lis-event-time">🕒 <?php echo esc_html( $time_str ); ?></span><?php endif; ?>
			<?php if ( $venue ) : ?>
				<span class="lis-event-venue">📍
					<?php if ( $card_venue_term ) : ?>
						<a href="<?php echo esc_url( get_term_link( $card_venue_term ) ); ?>"><?php echo esc_html( $venue ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $venue ); ?>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="lis-event-excerpt">
			<?php echo wp_kses_post( $excerpt_str ); ?>
		</div>
		<p class="lis-event-actions">
			<a href="<?php the_permalink(); ?>" class="lis-btn lis-btn-secondary">Details</a>
			<?php if ( $event_url ) : ?>
				<a href="<?php echo esc_url( $event_url ); ?>" class="lis-btn lis-btn-outline" rel="noopener" target="_blank">Event Website</a>
			<?php endif; ?>
		</p>
	</div>
</article>
