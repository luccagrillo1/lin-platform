<?php
/**
 * Move the directory sales pages and the sponsor page to the `lin` theme
 * (plan §8), the same way as 2026-12-22-more-plain-pages.php: each gets a lin
 * plain template, and nothing else changes. Their content is one of our
 * plugins' shortcodes, so nothing a visitor reads changes.
 *
 *   Get verified        /services/local-directory/get-verified/          page-plain
 *   List your business  /services/local-directory/list-your-business/   page-plain
 *   How it works        .../list-your-business/how-it-works/             page-plain (never drawn:
 *                       lis-directory 301s it to List your business before the template loads)
 *   Sponsor a Page      /sponsor/                                         page-plain (two H1s today,
 *                       Astra's title and the offer's own; kept as they are)
 *   Add Listing         /services/local-directory/add-listing/           page-plain-noheader
 *                       (Astra's title banner is off there, so Astra prints no entry header)
 *   Edit Listing        /services/local-directory/edit-listing/          page-plain
 *
 * On the three Verified pages lis-directory's verified.css hides Astra's title
 * and breadcrumb and #primary's top spacing (`body.lis-vf-page`, a body class
 * from the plugin, not the template), so they keep looking the same.
 *
 * Not here (docs/theme/page-inventory.md): cart, checkout and account/orders
 * (WooCommerce money flows come last, plan §8).
 *
 *   wp eval-file 2026-12-23-sales-pages.php                    dry run
 *   wp eval-file 2026-12-23-sales-pages.php apply
 *   wp eval-file 2026-12-23-sales-pages.php rollback [apply]   puts the old templates back
 *
 * Needs 2026-12-22-activate-lin first, and lin with templates/page-plain.php
 * and templates/page-plain-noheader.php. Pages are found by path (IDs differ
 * between copies). All six are checked before any is written. It stops if a
 * page has a template, other blocks or shortcodes than expected, a password,
 * open comments, a featured image, or Astra page settings other than the ones
 * listed for it (the templates always print Astra's header and footer, and
 * page-plain.php always prints the title).
 *
 * Only the `_wp_page_template` meta is written; content is not touched. Before
 * writing, the old templates are saved in option
 * lin_mig_2026_12_23_sales_pages_before (the backup the rollback reads). Only
 * `apply` writes; the dry run reads only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_SP_BACKUP = 'lin_mig_2026_12_23_sales_pages_before';

// Path => template, blocks allowed (none = classic content), the exact
// shortcodes it holds, and the Astra page settings it must have (key => value).
$lis_pages = array(
	'services/local-directory/get-verified'                    => array( 'templates/page-plain.php', array( 'core/shortcode' ), array( 'lis_get_verified' ), array() ),
	'services/local-directory/list-your-business'              => array( 'templates/page-plain.php', array( 'core/shortcode' ), array( 'lis_list_your_business' ), array() ),
	'services/local-directory/list-your-business/how-it-works' => array( 'templates/page-plain.php', array( 'core/shortcode' ), array( 'lis_verified_story' ), array() ),
	'sponsor'                                                  => array( 'templates/page-plain.php', array(), array( 'lis_sponsor_offer' ), array() ),
	'services/local-directory/add-listing'                     => array( 'templates/page-plain-noheader.php', array(), array( 'lis_listing_submit' ), array( 'ast-banner-title-visibility' => 'disabled' ) ),
	'services/local-directory/edit-listing'                    => array( 'templates/page-plain.php', array(), array( 'lis_listing_edit' ), array() ),
);

// Astra page settings the templates can't follow: a value here means "hidden".
$lis_astra_off = array( 'site-post-title', 'ast-banner-title-visibility', 'ast-global-header-display', 'ast-main-header-display', 'footer-sml-layout', 'ast-breadcrumbs-content', 'theme-transparent-header-meta' );

/** Every block name in the content, nested ones too (comments only). */
function lin_mig_sp_blocks( $html ) {
	preg_match_all( '#<!-- wp:([a-z0-9-]+(?:/[a-z0-9-]+)?)[\s/]#', $html, $m );
	$names = array_map(
		static function ( $n ) {
			return false === strpos( $n, '/' ) ? 'core/' . $n : $n;
		},
		$m[1]
	);
	return array_values( array_unique( $names ) );
}

/** Shortcode names outside block comments, sorted. */
function lin_mig_sp_shortcodes( $html ) {
	preg_match_all( '#\[([a-z_][a-z0-9_-]*)[\s\]]#i', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	$names = array_values( array_unique( $m[1] ) );
	sort( $names );
	return $names;
}

/** Set or clear the page template, the way it was stored. */
function lin_mig_sp_template( $id, $template, $had_meta ) {
	if ( $had_meta ) {
		update_post_meta( $id, '_wp_page_template', $template );
	} else {
		delete_post_meta( $id, '_wp_page_template' );
	}
	clean_post_cache( $id );
}

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_SP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		if ( ! get_post( $lis_id ) ) {
			WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
		}
		$lis_now = (string) get_post_meta( $lis_id, '_wp_page_template', true );
		if ( $lis_old['new'] !== $lis_now && $lis_old['template'] !== $lis_now ) {
			WP_CLI::error( "Page #$lis_id now uses template \"$lis_now\", set after the migration. Not touching anything." );
		}
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's template (\"" . ( $lis_old['had_meta'] ? $lis_old['template'] : 'none' ) . '").' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		lin_mig_sp_template( $lis_id, $lis_old['template'], $lis_old['had_meta'] );
	}
	delete_option( LIN_MIG_SP_BACKUP );
	WP_CLI::success( 'The old templates are back.' );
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
foreach ( array_unique( wp_list_pluck( $lis_pages, 0 ) ) as $lis_file ) {
	if ( ! file_exists( get_theme_root() . '/lin/' . $lis_file ) ) {
		if ( $lis_apply ) {
			WP_CLI::error( "lin/$lis_file is not on this site. Deploy the theme first." );
		}
		WP_CLI::warning( "lin/$lis_file is not on this site yet, so \"apply\" would stop here. Checking the pages anyway." );
		$lis_ready = false;
	}
}

$lis_backup = array();
$lis_done   = 0;
foreach ( $lis_pages as $lis_path => $lis_shape ) {
	list( $lis_new, $lis_allowed, $lis_codes, $lis_astra_want ) = $lis_shape;

	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page || 'publish' !== $lis_page->post_status ) {
		WP_CLI::error( "No published page at /$lis_path/. Not touching anything." );
	}
	$lis_id       = $lis_page->ID;
	$lis_content  = $lis_page->post_content;
	$lis_had_meta = metadata_exists( 'post', $lis_id, '_wp_page_template' );
	$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
	if ( $lis_new === $lis_template ) {
		++$lis_done;
		WP_CLI::log( "/$lis_path/ (#$lis_id) already uses $lis_new." );
		continue;
	}
	if ( '' !== $lis_template && 'default' !== $lis_template ) {
		WP_CLI::error( "/$lis_path/ uses template \"$lis_template\", not the default. Not touching anything." );
	}

	// Only the blocks and shortcodes this script expects.
	$lis_blocks = lin_mig_sp_blocks( $lis_content );
	if ( array_diff( $lis_blocks, $lis_allowed ) || ( $lis_allowed && ! $lis_blocks ) || ( ! $lis_allowed && $lis_blocks ) ) {
		WP_CLI::error( "/$lis_path/ has other blocks than this script expects (" . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'none' ) . '). Not touching anything.' );
	}
	$lis_found = lin_mig_sp_shortcodes( $lis_content );
	$lis_want  = $lis_codes;
	sort( $lis_want );
	if ( $lis_found !== $lis_want ) {
		WP_CLI::error( "/$lis_path/ holds shortcodes [" . implode( '], [', $lis_found ) . '], not [' . implode( '], [', $lis_want ) . ']. Not touching anything.' );
	}
	if ( false !== strpos( $lis_content, '--ast-' ) ) {
		WP_CLI::error( "/$lis_path/ uses an Astra variable (--ast-). Not touching anything." );
	}

	// What Astra's page.php shows that the templates don't, or hides that they print.
	if ( '' !== $lis_page->post_password ) {
		WP_CLI::error( "/$lis_path/ has a password. Not touching anything." );
	}
	if ( 'closed' !== $lis_page->comment_status || get_comments_number( $lis_id ) ) {
		WP_CLI::error( "/$lis_path/ has comments open or comments, which the templates don't show. Not touching anything." );
	}
	if ( has_post_thumbnail( $lis_id ) ) {
		WP_CLI::error( "/$lis_path/ has a featured image, which the templates don't show. Not touching anything." );
	}
	foreach ( $lis_astra_off as $lis_key ) {
		$lis_value = (string) get_post_meta( $lis_id, $lis_key, true );
		$lis_need  = isset( $lis_astra_want[ $lis_key ] ) ? $lis_astra_want[ $lis_key ] : '';
		if ( '' === $lis_need && ( '' === $lis_value || 'default' === $lis_value ) ) {
			continue;
		}
		if ( $lis_need !== $lis_value ) {
			WP_CLI::error( "/$lis_path/ sets Astra's \"$lis_key\" to \"$lis_value\"" . ( '' !== $lis_need ? ", not \"$lis_need\"" : '' ) . ", which $lis_new doesn't follow. Not touching anything." );
		}
	}

	WP_CLI::log(
		( $lis_apply ? 'Doing: ' : 'Would: ' ) . "/$lis_path/ (#$lis_id): template \"" . ( $lis_had_meta ? $lis_template : 'none' ) . "\" to $lis_new"
		. '; content unchanged (' . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'classic' ) . '; [' . implode( '], [', $lis_found ) . ']).'
	);

	$lis_backup[ $lis_id ] = array(
		'path'     => $lis_path,
		'template' => $lis_template,
		'had_meta' => $lis_had_meta,
		'new'      => $lis_new,
	);
}

if ( count( $lis_pages ) === $lis_done ) {
	WP_CLI::log( 'Already done: all ' . $lis_done . ' pages use their lin template.' );
	return;
}
if ( $lis_done ) {
	WP_CLI::error( "$lis_done of " . count( $lis_pages ) . ' pages are already moved, the rest are not. Run "rollback apply" first.' );
}
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. ' . ( $lis_ready ? 'Run again with "apply".' : 'Fix the warnings above, then run again with "apply".' ) );
	return;
}

update_option( LIN_MIG_SP_BACKUP, $lis_backup, false );
foreach ( $lis_backup as $lis_id => $lis_old ) {
	lin_mig_sp_template( $lis_id, $lis_old['new'], true );
}
WP_CLI::success( 'The ' . count( $lis_backup ) . ' pages use lin now. Load each once with ?nc=, then compare it with its baseline.' );
