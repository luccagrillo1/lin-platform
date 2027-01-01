<?php
/**
 * Single events and the organizer, venue and event category pages, made independent of
 * Astra's CSS. The calendar page is templates/event-calendar.php.
 *
 * The lis-events plugin draws these pages itself
 * (plugins/lis-events/templates/single-event.php and term-events.php, routed
 * by its single_template and taxonomy_template filters) between the theme's
 * header and footer, and its frontend.css styles them. What they still take
 * from Astra is the base CSS underneath: body type and colors, links, headings,
 * buttons, images and the content container. lin carries those rules in
 * assets/css/single-event.css and event-term.css, scoped to a body class, so
 * the pages keep their look when Astra's CSS goes. Nothing is drawn by lin, so
 * the markup, the words and the Event schema (plugins/lis-events/includes/
 * event-seo.php, Code Snippet #50) are the plugin's, unchanged.
 *
 * Off until switched on, per view, in the same option as News
 * (`lin_blog_lists`, see inc/news.php):
 *   event       a single event (post type lis_event)
 *   event-term      an organizer or venue page (/organizer/<slug>/, /venue/<slug>/).
 *   event-category  an event category page (/event-category/<slug>/). Same
 *                   plugin template and the same CSS file (event-term.css)
 *                   as event-term, but its own switch.
 * Set only by migrations/2026-12-22-events.php (event, event-term) and
 * 2026-12-22-event-categories.php (event-category), each with a dry run and a
 * rollback. lis_event has no archive page of its own to cover: the plugin
 * 301s /events/ to the calendar page (includes/calendar.php).
 *
 * Preview on staging and local hosts (never production), per request:
 *   ?lin_event=1      / ?lin_event=0        a single event with / without lin
 *   ?lin_event_term=1 / ?lin_event_term=0   an organizer or venue page
 *   ?lin_event_category=1 / =0              an event category page
 *
 * There is deliberately no single-lis_event.php or taxonomy-lis_event_*.php
 * in the theme: the plugin looks for those with locate_template() and would
 * hand every visitor to them the moment they deploy. Events have no comments
 * (the plugin template doesn't call comments_template()).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/news.php';

/**
 * Which lin view of this file this request is: 'event', 'event-term',
 * 'event-category' or ''.
 *
 * @return string
 */
function lin_events_view() {
	if ( is_singular( 'lis_event' ) ) {
		return 'event';
	}
	if ( is_tax( array( 'lis_event_organizer', 'lis_event_venue' ) ) ) {
		return 'event-term';
	}
	if ( is_tax( 'lis_event_category' ) ) {
		return 'event-category';
	}
	return '';
}

/**
 * The preview flag for a view on this request: '1', '0', or '' for none.
 * Only on staging and local hosts (lin_news_test_host()).
 *
 * @param string $view 'event', 'event-term' or 'event-category'.
 * @return string
 */
function lin_events_preview( $view ) {
	if ( ! lin_news_test_host() ) {
		return '';
	}
	$key = 'lin_' . str_replace( '-', '_', $view );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only switch.
	if ( isset( $_GET[ $key ] ) && in_array( $_GET[ $key ], array( '0', '1' ), true ) ) {
		return (string) $_GET[ $key ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return '';
}

/**
 * Whether a view is on for this request.
 *
 * @param string $view 'event', 'event-term' or 'event-category'; '' for the
 *                     current request's view.
 * @return bool
 */
function lin_events_on( $view = '' ) {
	$current = lin_events_view();
	$view    = '' === $view ? $current : $view;
	if ( '' === $view || $view !== $current ) {
		return false;
	}
	$preview = lin_events_preview( $view );
	if ( '' !== $preview ) {
		return '1' === $preview;
	}
	return in_array( $view, (array) get_option( LIN_NEWS_OPTION, array() ), true );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( lin_events_on() ) {
			$classes[] = 'lin-' . lin_events_view();
		}
		return $classes;
	}
);

/*
 * Priority 9, before the plugin enqueues frontend.css (10), so the file prints
 * before it, where Astra's CSS sits. Its rules weigh what Astra's did, and
 * where the two tie the plugin's still win.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! lin_events_on() ) {
			return;
		}
		// event-category shares event-term's file (same template, same handle).
		$name = 'event' === lin_events_view() ? 'single-event' : 'event-term';
		$file = '/assets/css/' . $name . '.css';
		if ( ! file_exists( get_stylesheet_directory() . $file ) ) {
			return;
		}
		wp_enqueue_style(
			'lin-' . $name,
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	},
	9
);
