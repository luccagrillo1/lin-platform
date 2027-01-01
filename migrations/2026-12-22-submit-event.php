<?php
/**
 * Move Submit an Event (/services/event-calendar/submit-an-event/, 4848 on
 * staging and production) to the `lin` theme (plan §8): it gets
 * templates/page-plain-notitle.php, and nothing else changes.
 *
 * It can't use page-plain.php: Astra's page setting `site-post-title` is
 * `disabled` here, because the content has its own H1 ("Submit an Event",
 * `.lis-submit-intro-title`), and page-plain.php always prints the title.
 * page-plain-notitle.php prints Astra's empty title header instead, and
 * assets/css/page-plain-notitle.css carries a copy of Snippet #46's
 * "[Submit Event v1]" rules. The form is the lis-events plugin's shortcode.
 *
 *   wp eval-file 2026-12-22-submit-event.php                    dry run
 *   wp eval-file 2026-12-22-submit-event.php apply
 *   wp eval-file 2026-12-22-submit-event.php rollback [apply]   puts the old template back
 *
 * Needs 2026-12-22-activate-lin first, and lin with templates/page-plain-notitle.php.
 * The page is found by path. It stops if the page has a template, other blocks
 * or shortcodes than expected, no H1 of its own, a password, open comments, a
 * featured image, the title switched on, or Astra page settings that hide the
 * header or footer (the template always prints Astra's header and footer).
 *
 * Only the `_wp_page_template` meta is written; content is not touched. The old
 * template is kept in an option for the rollback. Only `apply` writes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SE_BACKUP   = 'lin_mig_2026_12_22_submit_event_before';
const LIN_MIG_SE_TEMPLATE = 'templates/page-plain-notitle.php';
const LIN_MIG_SE_PATH     = 'services/event-calendar/submit-an-event';

// The page as it is today: these blocks (nested ones too) and only this shortcode.
$lis_blocks_want = array( 'core/group', 'core/heading', 'core/paragraph', 'core/shortcode' );
$lis_codes_want  = array( 'lis_submit_event' );

// Astra page settings the template can't follow: a value here means "hidden".
$lis_astra_off = array( 'ast-banner-title-visibility', 'ast-global-header-display', 'ast-main-header-display', 'footer-sml-layout', 'ast-breadcrumbs-content', 'theme-transparent-header-meta' );

/** Every block name in the content, nested ones too (comments only), sorted. */
function lin_mig_se_blocks( $html ) {
	preg_match_all( '#<!-- wp:([a-z0-9-]+(?:/[a-z0-9-]+)?)[\s/]#', $html, $m );
	$names = array_map(
		static function ( $n ) {
			return false === strpos( $n, '/' ) ? 'core/' . $n : $n;
		},
		$m[1]
	);
	$names = array_values( array_unique( $names ) );
	sort( $names );
	return $names;
}

/** Shortcode names outside block comments, sorted. */
function lin_mig_se_shortcodes( $html ) {
	preg_match_all( '#\[([a-z_][a-z0-9_-]*)[\s\]]#i', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	$names = array_values( array_unique( $m[1] ) );
	sort( $names );
	return $names;
}

/** Set or clear the page template, the way it was stored. */
function lin_mig_se_template( $id, $template, $had_meta ) {
	if ( $had_meta ) {
		update_post_meta( $id, '_wp_page_template', $template );
	} else {
		delete_post_meta( $id, '_wp_page_template' );
	}
	clean_post_cache( $id );
}

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_SE_BACKUP );
	if ( ! is_array( $lis_before ) || empty( $lis_before['id'] ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	$lis_id = (int) $lis_before['id'];
	if ( ! get_post( $lis_id ) ) {
		WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
	}
	$lis_now = (string) get_post_meta( $lis_id, '_wp_page_template', true );
	if ( LIN_MIG_SE_TEMPLATE !== $lis_now && $lis_before['template'] !== $lis_now ) {
		WP_CLI::error( "Page #$lis_id now uses template \"$lis_now\", set after the migration. Not touching anything." );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's template (\"" . ( $lis_before['had_meta'] ? $lis_before['template'] : 'none' ) . '").' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_se_template( $lis_id, $lis_before['template'], $lis_before['had_meta'] );
	delete_option( LIN_MIG_SE_BACKUP );
	WP_CLI::success( 'The old template is back.' );
	return;
}

$lis_ready = true;
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
	$lis_ready = false;
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_SE_TEMPLATE ) ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'lin/' . LIN_MIG_SE_TEMPLATE . ' is not on this site. Deploy the theme first.' );
	}
	WP_CLI::warning( 'lin/' . LIN_MIG_SE_TEMPLATE . ' is not on this site yet, so "apply" would stop here. Checking the page anyway.' );
	$lis_ready = false;
}

$lis_page = get_page_by_path( LIN_MIG_SE_PATH, OBJECT, 'page' );
if ( ! $lis_page || 'publish' !== $lis_page->post_status ) {
	WP_CLI::error( 'No published page at /' . LIN_MIG_SE_PATH . '/. Not touching anything.' );
}
$lis_id       = $lis_page->ID;
$lis_content  = $lis_page->post_content;
$lis_had_meta = metadata_exists( 'post', $lis_id, '_wp_page_template' );
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
$lis_where    = '/' . LIN_MIG_SE_PATH . "/ (#$lis_id)";

if ( LIN_MIG_SE_TEMPLATE === $lis_template ) {
	WP_CLI::log( "Already done: $lis_where uses " . LIN_MIG_SE_TEMPLATE . '.' );
	return;
}
if ( '' !== $lis_template && 'default' !== $lis_template ) {
	WP_CLI::error( "$lis_where uses template \"$lis_template\", not the default. Not touching anything." );
}

// Content: only the blocks and shortcode this script expects, and its own H1.
$lis_blocks = lin_mig_se_blocks( $lis_content );
if ( $lis_blocks !== $lis_blocks_want ) {
	WP_CLI::error( "$lis_where has blocks " . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'none' ) . ', not ' . implode( ', ', $lis_blocks_want ) . '. Not touching anything.' );
}
$lis_codes = lin_mig_se_shortcodes( $lis_content );
if ( $lis_codes !== $lis_codes_want ) {
	WP_CLI::error( "$lis_where holds shortcodes [" . implode( '], [', $lis_codes ) . '], not [' . implode( '], [', $lis_codes_want ) . ']. Not touching anything.' );
}
if ( 1 !== preg_match_all( '#<h1[\s>]#i', $lis_content ) || false === strpos( $lis_content, 'lis-submit-intro-title' ) ) {
	WP_CLI::error( "$lis_where doesn't have exactly one H1 of its own (.lis-submit-intro-title); the template prints no title. Not touching anything." );
}
if ( false !== strpos( $lis_content, '--ast-' ) ) {
	WP_CLI::error( "$lis_where uses an Astra variable (--ast-). Not touching anything." );
}

// What Astra's page.php shows that the template doesn't, or hides that it prints.
if ( '' !== $lis_page->post_password ) {
	WP_CLI::error( "$lis_where has a password. Not touching anything." );
}
if ( 'closed' !== $lis_page->comment_status || get_comments_number( $lis_id ) ) {
	WP_CLI::error( "$lis_where has comments open or comments, which the template doesn't show. Not touching anything." );
}
if ( has_post_thumbnail( $lis_id ) ) {
	WP_CLI::error( "$lis_where has a featured image, which the template doesn't show. Not touching anything." );
}
$lis_title = (string) get_post_meta( $lis_id, 'site-post-title', true );
if ( 'disabled' !== $lis_title ) {
	WP_CLI::error( "$lis_where shows Astra's title (site-post-title \"$lis_title\"), which the template doesn't print. Use page-plain.php. Not touching anything." );
}
foreach ( $lis_astra_off as $lis_key ) {
	$lis_value = (string) get_post_meta( $lis_id, $lis_key, true );
	if ( '' !== $lis_value && 'default' !== $lis_value ) {
		WP_CLI::error( "$lis_where sets Astra's \"$lis_key\" to \"$lis_value\", which the template doesn't follow. Not touching anything." );
	}
}

WP_CLI::log(
	( $lis_apply ? 'Doing: ' : 'Would: ' ) . "$lis_where: template \"" . ( $lis_had_meta ? $lis_template : 'none' ) . '" to ' . LIN_MIG_SE_TEMPLATE
	. '; content unchanged (' . implode( ', ', $lis_blocks ) . '; [' . implode( '], [', $lis_codes ) . ']).'
);

if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. ' . ( $lis_ready ? 'Run again with "apply".' : 'Fix the warnings above, then run again with "apply".' ) );
	return;
}

update_option(
	LIN_MIG_SE_BACKUP,
	array(
		'id'       => $lis_id,
		'path'     => LIN_MIG_SE_PATH,
		'template' => $lis_template,
		'had_meta' => $lis_had_meta,
	),
	false
);
lin_mig_se_template( $lis_id, LIN_MIG_SE_TEMPLATE, true );
WP_CLI::success( "$lis_where uses lin now. Load it once with ?nc=, then compare it with docs/theme/baselines/submit-event/." );
