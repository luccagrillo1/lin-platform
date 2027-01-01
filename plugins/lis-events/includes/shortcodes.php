<?php
/**
 * Shortcodes: [lis_submit_event] and [lis_events]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_submit_shortcode( $atts ) {
	// v1.9.0: a signed-in account must confirm its email before submitting.
	// (includes/account-security.php; guests still submit into the review queue.)
	if ( is_user_logged_in() && function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		return lis_account_confirm_notice_html( 'events' );
	}

	ob_start();
	include LIS_EVENTS_PATH . 'templates/submission-form.php';
	return ob_get_clean();
}
add_shortcode( 'lis_submit_event', 'lis_events_submit_shortcode' );

function lis_events_list_shortcode( $atts ) {
	$atts = shortcode_atts( [
		'limit'            => 0,   // 0 = auto (see below)
		'category'         => '',
		'filters'          => 'yes',
		// Opt-in (v0.14.0): Organizer/Venue dropdowns, off by default so an
		// ordinary teaser list doesn't sprout two selects it doesn't need. Turn
		// both on for a dedicated "browse/search" page.
		'organizer_filter' => 'no',
		'venue_filter'     => 'no',
	], $atts, 'lis_events' );

	$show_filters   = filter_var( $atts['filters'], FILTER_VALIDATE_BOOLEAN );
	$show_organizer = $show_filters && filter_var( $atts['organizer_filter'], FILTER_VALIDATE_BOOLEAN );
	$show_venue     = $show_filters && filter_var( $atts['venue_filter'], FILTER_VALIDATE_BOOLEAN );

	// Filtering is client-side over what's rendered, so the pool has to be big
	// enough to be worth filtering. Teasers (filters="no") keep the old default.
	$limit = (int) $atts['limit'];
	if ( $limit <= 0 ) {
		$limit = $show_filters ? 60 : 10;
	}

	$args = [
		'post_type'      => 'lis_event',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, $limit ),
		'meta_key'       => '_lis_start_unix',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
		'meta_query'     => [
			[
				'key'     => '_lis_end_unix',
				'value'   => time(),
				'compare' => '>=',
				'type'    => 'NUMERIC',
			],
		],
	];

	if ( $atts['category'] ) {
		$args['tax_query'] = [
			[
				'taxonomy' => 'lis_event_category',
				'field'    => 'slug',
				'terms'    => sanitize_title( $atts['category'] ),
			],
		];
	}

	$q = new WP_Query( $args );

	ob_start();
	if ( $q->have_posts() ) {
		echo '<div class="lis-events-list-wrap">';

		if ( $show_filters ) {
			lis_events_render_list_filters( $show_organizer, $show_venue );
		}

		echo '<div class="lis-events-list">';
		while ( $q->have_posts() ) {
			$q->the_post();
			include LIS_EVENTS_PATH . 'templates/event-card.php';
		}
		echo '</div>';

		if ( $show_filters ) {
			echo '<p class="lis-events-empty lis-list-noresults" hidden>No events match your filters.</p>';
		}

		echo '</div>';
	} else {
		echo '<p class="lis-events-empty">No upcoming events.</p>';
	}
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'lis_events', 'lis_events_list_shortcode' );

/**
 * Filter bar for [lis_events] (v0.10.0).
 *
 * Search + top-level category pills + a date-range quick filter. All three AND
 * together and are applied client-side by assets/js/list-filter.js — no reload,
 * no fetch. Only top-level categories are offered, matching the calendar's
 * filter behaviour: child terms fold into their parent so the bar stays short
 * as the taxonomy grows.
 */
function lis_events_render_list_filters( $show_organizer = false, $show_venue = false ) {
	$terms = get_terms( [
		'taxonomy'   => 'lis_event_category',
		'hide_empty' => false,
		'parent'     => 0,
		'orderby'    => 'name',
	] );
	if ( is_wp_error( $terms ) ) {
		$terms = [];
	}

	// Range boundaries are computed server-side in Pacific time and handed to the
	// script as unix timestamps. Deriving them from the browser's clock instead
	// would put a visitor in another timezone on a different "this week".
	$now        = time();
	$week_end   = $now + ( 7 * DAY_IN_SECONDS );
	$month_end  = $now;
	try {
		$tz    = new DateTimeZone( 'America/Los_Angeles' );
		$dt    = new DateTime( 'now', $tz );
		$dt->modify( 'last day of this month' )->setTime( 23, 59, 59 );
		$month_end = $dt->getTimestamp();
	} catch ( Exception $e ) {
		$month_end = $now + ( 30 * DAY_IN_SECONDS );
	}
	?>
	<div class="lis-list-filter"
	     data-lis-list-filter
	     data-now="<?php echo esc_attr( $now ); ?>"
	     data-week-end="<?php echo esc_attr( $week_end ); ?>"
	     data-month-end="<?php echo esc_attr( $month_end ); ?>">
		<div class="lis-list-filter-search">
			<input type="search"
			       id="lis-list-search"
			       class="lis-list-search-input"
			       placeholder="Search events, venues…"
			       aria-label="Search events"
			       autocomplete="off"
			       data-lis-search>
		</div>

		<?php if ( $terms ) : ?>
			<div class="lis-list-filter-group" role="group" aria-label="Filter by category">
				<button type="button" class="lis-list-pill is-active" data-lis-cat="all">All</button>
				<?php foreach ( $terms as $term ) : ?>
					<button type="button"
					        class="lis-list-pill"
					        data-lis-cat="<?php echo esc_attr( $term->term_id ); ?>"
					        style="--lis-ev-cat-color: <?php echo esc_attr( lis_events_get_category_color( $term->term_id ) ); ?>;">
						<?php echo esc_html( lis_events_decode_entities( $term->name ) ); ?>
					</button>
				<?php endforeach; ?>
				<?php
				// "Other" collects events with no category. Id 0 is safe as a sentinel
				// because WordPress never issues a term_id of 0. Matches the calendar's
				// filter sidebar so the two views behave the same way.
				?>
				<button type="button"
				        class="lis-list-pill lis-list-pill-other"
				        data-lis-cat="0"
				        style="--lis-ev-cat-color: #9e9e9e;">
					Other
				</button>
			</div>
		<?php endif; ?>

		<?php if ( $show_organizer ) : ?>
			<?php lis_events_render_term_select( 'lis_event_organizer', 'data-lis-organizer', 'All Organizers' ); ?>
		<?php endif; ?>

		<?php if ( $show_venue ) : ?>
			<?php lis_events_render_term_select( 'lis_event_venue', 'data-lis-venue', 'All Venues' ); ?>
		<?php endif; ?>

		<div class="lis-list-filter-group" role="group" aria-label="Filter by date">
			<button type="button" class="lis-list-pill is-active" data-lis-range="all">All Upcoming</button>
			<button type="button" class="lis-list-pill" data-lis-range="week">This Week</button>
			<button type="button" class="lis-list-pill" data-lis-range="month">This Month</button>
		</div>
	</div>
	<?php
}

/**
 * A single "All X" + one-per-term <select> for the list filter bar (v0.14.0).
 *
 * Organizer/Venue use a dropdown rather than the category pill row: unlike the
 * curated top-level categories, these are auto-derived from free text and can
 * run to dozens of distinct values, where a row of pills would wrap for pages.
 *
 * $attr is a fixed literal this file controls (never user input), so it's
 * written directly as a bare data-attribute rather than passed through
 * esc_attr(), which is for escaping attribute *values*, not names.
 */
function lis_events_render_term_select( $taxonomy, $attr, $all_label ) {
	$terms = get_terms( [
		'taxonomy'   => $taxonomy,
		'hide_empty' => true,
		'orderby'    => 'name',
	] );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	?>
	<div class="lis-list-filter-select">
		<select <?php echo $attr; ?> aria-label="<?php echo esc_attr( $all_label ); ?>">
			<option value="all"><?php echo esc_html( $all_label ); ?></option>
			<?php foreach ( $terms as $term ) : ?>
				<option value="<?php echo esc_attr( $term->term_id ); ?>">
					<?php echo esc_html( lis_events_decode_entities( $term->name ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<?php
}

function lis_events_enqueue_frontend_assets() {
	global $post;
	$should_load = false;
	$has_list    = false;

	if ( is_singular( 'lis_event' ) || is_post_type_archive( 'lis_event' )
		|| is_tax( [ 'lis_event_category', 'lis_event_organizer', 'lis_event_venue' ] ) ) {
		$should_load = true;
	} elseif ( $post && ( has_shortcode( $post->post_content, 'lis_submit_event' ) || has_shortcode( $post->post_content, 'lis_events' ) || has_shortcode( $post->post_content, 'lis_my_events' ) ) ) {
		$should_load = true;
	} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
		// The "My Events" WooCommerce account tab (v1.1.0) has no post content to
		// scan for a shortcode, so it's detected by its query var instead.
		global $wp;
		if ( isset( $wp->query_vars['my-events'] ) ) {
			$should_load = true;
		}
	}

	if ( $post && has_shortcode( $post->post_content, 'lis_events' ) ) {
		$has_list = true;
	}

	if ( $should_load ) {
		wp_enqueue_style(
			'lis-events-frontend',
			LIS_EVENTS_URL . 'assets/css/frontend.css',
			[],
			LIS_EVENTS_VERSION
		);
	}

	// Only where the list shortcode actually renders. The script no-ops anyway if
	// the bar isn't present (filters="no"), but there's no reason to ship it.
	if ( $has_list ) {
		wp_enqueue_script(
			'lis-events-list-filter',
			LIS_EVENTS_URL . 'assets/js/list-filter.js',
			[],
			LIS_EVENTS_VERSION,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'lis_events_enqueue_frontend_assets' );
