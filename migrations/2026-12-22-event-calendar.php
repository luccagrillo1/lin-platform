<?php
/**
 * Move the Event Calendar page to the `lin` theme (plan §8, step 1).
 *
 * Replaces the page's 8 Spectra blocks with core blocks and assigns the
 * templates/event-calendar.php template. Same words, same photo, same look.
 * The group holding [lis_events_calendar] is copied as it is, so the calendar,
 * its header, scripts and JSON-LD keep coming from the lis-events plugin.
 *
 *   wp eval-file 2026-12-22-event-calendar.php                    dry run
 *   wp eval-file 2026-12-22-event-calendar.php apply
 *   wp eval-file 2026-12-22-event-calendar.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words or links
 * differ from the ones below (someone edited the page), so no edit is
 * overwritten, and the rollback stops if the page was edited afterwards.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip markup. The old content and template are kept in an option, plus a
 * revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_EC_BACKUP   = 'lin_mig_2026_12_22_event_calendar_before';
const LIN_MIG_EC_TEMPLATE = 'templates/event-calendar.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-event-calendar-banner","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2025/09/dexp-2024-01-20-224618.531.jpg","id":4124,"source":"file","title":"dexp 2024 01 20 224618.531"},"backgroundSize":"cover","backgroundPosition":"50% 50%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-event-calendar-banner"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">event calendar</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"margin":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|80"},"padding":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="margin-top:var(--wp--preset--spacing--20);margin-bottom:var(--wp--preset--spacing--80);padding-top:0;padding-bottom:0"><!-- wp:shortcode -->
[lis_events_calendar]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-event-calendar-band","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"400% auto","backgroundPosition":"38% 16%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-event-calendar-band"><!-- wp:group {"className":"lin-event-calendar-band__inner"} -->
<div class="wp-block-group lin-event-calendar-band__inner"><!-- wp:heading -->
<h2 class="wp-block-heading">Join as a Local Contributor</h2>
<!-- /wp:heading -->

<!-- wp:group -->
<div class="wp-block-group"><!-- wp:paragraph -->
<p>Are you hosting something in Sandpoint? Join us in shaping what’s happening. Post your event and reach locals fast.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/event-calendar/submit-an-event/">Submit an Event</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_ec_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_ec_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'services/event-calendar', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/event-calendar/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Event Calendar page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_ec_write( $id, $content, $template ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	update_post_meta( $id, '_wp_page_template', $template );
	delete_post_meta( $id, '_uag_page_assets' );
	delete_post_meta( $id, '_uag_css_file_name' );
	update_option( '__uagb_asset_version', time() );
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( 'The saved page differs from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_EC_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	if ( md5( $lis_old ) !== $lis_before['new_md5'] ) {
		WP_CLI::error( 'The page was edited after the migration. Rolling back would drop that edit, so not touching it.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'put back the old content (' . strlen( $lis_before['content'] ) . ' bytes) and template.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_ec_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_EC_BACKUP );
	WP_CLI::success( 'The old Event Calendar page is back.' );
	return;
}

if ( LIN_MIG_EC_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_EC_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_EC_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_EC_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_ec_words( $lis_old ) !== lin_mig_ec_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_ec_links( $lis_old ) !== lin_mig_ec_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:uagb/' ) !== 8 || substr_count( $lis_old, "<!-- wp:shortcode -->\n[lis_events_calendar]\n<!-- /wp:shortcode -->" ) !== 1 ) {
	WP_CLI::error( 'Expected 8 Spectra blocks around one calendar shortcode. Not touching anything.' );
}
if ( ! shortcode_exists( 'lis_events_calendar' ) ) {
	WP_CLI::error( 'The lis-events plugin is not active, so the calendar would not show. Not touching anything.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_ec_words( $lis_new ) ) . ') and same ' . count( lin_mig_ec_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_EC_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_EC_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_ec_write( $lis_id, $lis_new, LIN_MIG_EC_TEMPLATE );
WP_CLI::success( 'Event Calendar uses lin now. Load /services/event-calendar/ once, then compare it with the baseline.' );
