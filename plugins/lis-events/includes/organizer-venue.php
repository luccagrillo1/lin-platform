<?php
/**
 * Organizer + Venue taxonomies (v0.14.0).
 *
 * _lis_organizer_name and _lis_location_name have always been free text — fine
 * for display, but "show me every event this organizer runs" needs something
 * less prone to fragmenting on "Panida Theater" vs "The Panida" than a raw
 * string match. These two non-hierarchical taxonomies are kept in sync with
 * those free-text fields automatically: nobody tags a post directly here, the
 * term is derived from whatever the admin or submitter typed into the name
 * field, reusing the same encoding/case-tolerant matching v0.12.8 built for
 * categories (see lis_events_find_term_by_name() in meta.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_register_org_venue_taxonomies() {
	register_taxonomy( 'lis_event_organizer', [ 'lis_event' ], [
		'labels' => [
			'name'          => 'Organizers',
			'singular_name' => 'Organizer',
			'search_items'  => 'Search Organizers',
			'all_items'     => 'All Organizers',
			'edit_item'     => 'Edit Organizer',
			'update_item'   => 'Update Organizer',
			'add_new_item'  => 'Add New Organizer',
			'new_item_name' => 'New Organizer Name',
			'menu_name'     => 'Organizers',
			'not_found'     => 'No organizers found.',
		],
		'hierarchical'      => false,
		'public'            => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'query_var'         => true,
		'rewrite'           => [ 'slug' => 'organizer' ],
		// Auto-derived from _lis_organizer_name on save (see the sync functions
		// below) — no manual tagging box on the post editor. Showing one would
		// invite a manual edit that gets silently overwritten on the next save.
		'meta_box_cb'       => false,
	] );

	register_taxonomy( 'lis_event_venue', [ 'lis_event' ], [
		'labels' => [
			'name'          => 'Venues',
			'singular_name' => 'Venue',
			'search_items'  => 'Search Venues',
			'all_items'     => 'All Venues',
			'edit_item'     => 'Edit Venue',
			'update_item'   => 'Update Venue',
			'add_new_item'  => 'Add New Venue',
			'new_item_name' => 'New Venue Name',
			'menu_name'     => 'Venues',
			'not_found'     => 'No venues found.',
		],
		'hierarchical'      => false,
		'public'            => true,
		'show_ui'           => true,
		// includes/admin.php already has a text "Venue" list column reading
		// _lis_location_name directly; a second, term-based column would just
		// duplicate it.
		'show_admin_column' => false,
		'show_in_rest'      => true,
		'query_var'         => true,
		'rewrite'           => [ 'slug' => 'venue' ],
		'meta_box_cb'       => false,
	] );
}
add_action( 'init', 'lis_events_register_org_venue_taxonomies' );

/**
 * Keep lis_event_organizer / lis_event_venue in sync with the free-text
 * _lis_organizer_name / _lis_location_name fields.
 *
 * Hooked to the GENERIC 'save_post', not 'save_post_lis_event' — matching the
 * precedent already set by lis_events_calculate_timestamps() in meta.php. A
 * frontend submission's meta is written via update_post_meta() calls AFTER
 * wp_insert_post() returns, so the automatic save_post_lis_event/save_post pair
 * fired from inside wp_insert_post() itself sees empty fields. submission.php
 * re-fires the GENERIC 'save_post' action manually once all meta is in place —
 * that second, generic-only firing is the one this needs to catch. On an admin
 * edit, generic 'save_post' fires once, after save_post_lis_event has already
 * written the field from $_POST, so it sees the correct value the only time it
 * runs. Either way, a blank name is a no-op rather than a clear (see
 * lis_events_sync_single_term()), so the harmless empty-meta first pass on a
 * frontend submission can't accidentally wipe anything.
 */
function lis_events_sync_org_venue_terms( $post_id, $post ) {
	if ( $post->post_type !== 'lis_event' ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	lis_events_sync_single_term( $post_id, get_post_meta( $post_id, '_lis_organizer_name', true ), 'lis_event_organizer' );
	lis_events_sync_single_term( $post_id, get_post_meta( $post_id, '_lis_location_name', true ), 'lis_event_venue' );
}
add_action( 'save_post', 'lis_events_sync_org_venue_terms', 20, 2 );

/**
 * Resolve $name to a single term in $taxonomy and assign it to $post_id,
 * creating the term if it doesn't already exist under a matching name.
 *
 * wp_set_post_terms() with the default append=false REPLACES any previous
 * assignment, so renaming an organizer on an event moves it to the new term
 * rather than leaving it tagged under both the old and new name.
 *
 * A blank $name is a no-op, not a clear — see lis_events_sync_org_venue_terms()
 * for why an empty first pass during frontend submission must not be read as
 * "no organizer".
 */
function lis_events_sync_single_term( $post_id, $name, $taxonomy ) {
	$name = trim( (string) $name );
	if ( $name === '' ) {
		return;
	}

	$existing = lis_events_find_term_by_name( $name, $taxonomy );
	if ( $existing ) {
		wp_set_post_terms( $post_id, [ (int) $existing->term_id ], $taxonomy );
		return;
	}

	$result = wp_insert_term( $name, $taxonomy );
	if ( is_wp_error( $result ) ) {
		// Same defensive fallback as the category-approval flow: a term_exists
		// error still carries the existing id, e.g. on an exact-string race that
		// the normalized search above didn't need to catch but the DB layer did.
		$existing_id = $result->get_error_data( 'term_exists' );
		if ( $existing_id ) {
			wp_set_post_terms( $post_id, [ (int) $existing_id ], $taxonomy );
		}
		return;
	}

	wp_set_post_terms( $post_id, [ (int) $result['term_id'] ], $taxonomy );
}

/**
 * One-time backfill for events that already existed before this version, plus
 * a rewrite-rules flush so /organizer/... and /venue/... don't 404.
 *
 * New taxonomy rewrite rules only take effect after a flush. The plugin's
 * activation hook normally handles that, but activation hooks do not re-run on
 * an in-place plugin update (upload → Replace, or the GitHub auto-updater) —
 * only on a fresh Activate — so an update that adds a new rewrite slug needs
 * its own one-time flush.
 */
function lis_events_maybe_migrate_org_venue_terms() {
	if ( get_option( 'lis_events_org_venue_migrated_v1' ) ) {
		return;
	}

	$post_ids = get_posts( [
		'post_type'      => 'lis_event',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	] );

	foreach ( $post_ids as $post_id ) {
		lis_events_sync_single_term( $post_id, get_post_meta( $post_id, '_lis_organizer_name', true ), 'lis_event_organizer' );
		lis_events_sync_single_term( $post_id, get_post_meta( $post_id, '_lis_location_name', true ), 'lis_event_venue' );
	}

	flush_rewrite_rules();
	update_option( 'lis_events_org_venue_migrated_v1', 1 );
}
add_action( 'admin_init', 'lis_events_maybe_migrate_org_venue_terms' );

/**
 * Route Organizer/Venue term archives to a dedicated template — same pattern as
 * includes/template.php's single_template filter for individual events. Falls
 * back to a theme override (taxonomy-lis_event_organizer.php /
 * taxonomy-lis_event_venue.php) if the active theme provides one.
 */
function lis_events_taxonomy_template( $template ) {
	// Categories too since v1.13.0 (idea 32): upcoming-only list, calendar +
	// subscribe links, search-friendly title and description.
	if ( ! is_tax( [ 'lis_event_organizer', 'lis_event_venue', 'lis_event_category' ] ) ) {
		return $template;
	}

	$taxonomy       = get_queried_object()->taxonomy;
	$theme_template = locate_template( [ 'taxonomy-' . $taxonomy . '.php' ] );
	if ( $theme_template ) {
		return $theme_template;
	}

	return LIS_EVENTS_PATH . 'templates/term-events.php';
}
add_filter( 'taxonomy_template', 'lis_events_taxonomy_template' );

/**
 * Organizer, venue and category pages draw their own event list (above), not
 * the main loop, so Jetpack Infinite Scroll has nothing to append and its
 * script threw "Cannot read properties of null (reading 'children')" there
 * (production flows audit L6). Turn it off on these pages and the events archive.
 *
 * @param bool $supported Whether Infinite Scroll runs on this page.
 * @return bool
 */
function lis_events_disable_infinite_scroll( $supported ) {
	if ( is_post_type_archive( 'lis_event' ) || is_tax( [ 'lis_event_organizer', 'lis_event_venue', 'lis_event_category' ] ) ) {
		return false;
	}
	return $supported;
}
add_filter( 'infinite_scroll_archive_supported', 'lis_events_disable_infinite_scroll', 99 );

/**
 * Category pages for search (v1.13.0, idea 32): "Arts & Culture events in
 * Sandpoint" as the heading, and — unless the category has its own SEOPress
 * title/description — a matching title and a factual description naming the
 * next few events. Filter: lis_events_category_place (default "Sandpoint").
 */
function lis_events_category_place() {
	return (string) apply_filters( 'lis_events_category_place', 'Sandpoint' );
}

function lis_events_category_heading( $term ) {
	return lis_events_decode_entities( $term->name ) . ' events in ' . lis_events_category_place();
}

function lis_events_category_upcoming_titles( $term, $limit = 3, $taxonomy = 'lis_event_category' ) {
	$q = new WP_Query( [
		'post_type'      => 'lis_event',
		'post_status'    => 'publish',
		'posts_per_page' => 60,
		'fields'         => 'ids',
		'meta_key'       => '_lis_start_unix',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
		'no_found_rows'  => true,
		'meta_query'     => [ [ 'key' => '_lis_end_unix', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC' ] ],
		'tax_query'      => [ [ 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $term->term_id, 'include_children' => true ] ],
	] );
	$titles = [];
	foreach ( $q->posts as $id ) {
		$t = lis_events_decode_entities( get_the_title( $id ) );
		if ( ! in_array( $t, $titles, true ) ) {
			$titles[] = $t;
		}
	}
	return [ count( $q->posts ), array_slice( $titles, 0, $limit ) ];
}

add_filter( 'seopress_titles_title', function ( $title ) {
	if ( ! is_tax( 'lis_event_category' ) ) {
		return $title;
	}
	$term = get_queried_object();
	if ( get_term_meta( $term->term_id, '_seopress_titles_title', true ) ) {
		return $title;
	}
	return lis_events_category_heading( $term ) . ' | ' . get_bloginfo( 'name' );
}, 20 );

add_filter( 'seopress_titles_desc', function ( $desc ) {
	if ( ! is_tax( 'lis_event_category' ) ) {
		return $desc;
	}
	$term = get_queried_object();
	if ( get_term_meta( $term->term_id, '_seopress_titles_desc', true ) ) {
		return $desc;
	}
	list( $count, $titles ) = lis_events_category_upcoming_titles( $term );
	$name = strtolower( lis_events_decode_entities( $term->name ) );
	if ( ! $count ) {
		return 'Upcoming ' . $name . ' events in ' . lis_events_category_place() . ', Idaho, with dates, times and venues.';
	}
	return sprintf( '%d upcoming %s event%s in %s, Idaho, including %s. Dates, times and venues.', $count, $name, 1 === $count ? '' : 's', lis_events_category_place(), implode( ', ', $titles ) );
}, 20 );

/**
 * Organizer and venue pages ("Events by Sandi", "Events at Barrel 33") had no
 * meta or og description (SEO audit 2026-12-23, F3). Unless the term has its
 * own SEOPress description, SEOPress gets a factual one naming the next few
 * events; SEOPress builds og:description from it. Without SEOPress the same
 * text is printed in wp_head, once.
 */
function lis_events_org_venue_meta_desc() {
	if ( ! is_tax( [ 'lis_event_organizer', 'lis_event_venue' ] ) ) {
		return '';
	}
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || '' !== trim( (string) get_term_meta( $term->term_id, '_seopress_titles_desc', true ) ) ) {
		return '';
	}
	$name  = lis_events_decode_entities( $term->name );
	$place = lis_events_category_place();
	$lead  = 'lis_event_venue' === $term->taxonomy ? 'at ' . $name . ' in ' . $place : 'by ' . $name . ' in ' . $place;
	list( $count, $titles ) = lis_events_category_upcoming_titles( $term, 3, $term->taxonomy );
	if ( ! $count ) {
		$desc = 'Events ' . $lead . ', Idaho, on the Living in Sandpoint event calendar, with dates, times and venues.';
	} else {
		$desc = sprintf( '%d upcoming event%s %s, Idaho, including %s. Dates, times and venues.', $count, 1 === $count ? '' : 's', $lead, implode( ', ', $titles ) );
	}
	if ( mb_strlen( $desc ) > 158 ) {
		$cut  = mb_substr( $desc, 0, 155 );
		$sp   = mb_strrpos( $cut, ' ' );
		$desc = rtrim( $sp > 100 ? mb_substr( $cut, 0, $sp ) : $cut, ' ,.;:-' ) . '…';
	}
	return $desc;
}

$GLOBALS['lis_events_org_venue_desc_done'] = false;

add_filter( 'seopress_titles_desc', function ( $desc ) {
	$GLOBALS['lis_events_org_venue_desc_done'] = true;
	if ( '' === trim( (string) $desc ) ) {
		$ours = lis_events_org_venue_meta_desc();
		if ( '' !== $ours ) {
			return $ours;
		}
	}
	return $desc;
}, 20 );

add_action( 'wp_head', function () {
	if ( $GLOBALS['lis_events_org_venue_desc_done'] || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}
	$desc = lis_events_org_venue_meta_desc();
	if ( '' !== $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped.
	}
}, 99 );
