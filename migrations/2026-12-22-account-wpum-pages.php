<?php
/**
 * Move the two WP User Manager account pages to the `lin` theme (plan §8), the
 * same way as 2026-12-22-more-plain-pages.php: each gets
 * templates/page-plain.php, and nothing else changes.
 *
 *   Profile         /account/profile/          (block 4439 + [wpum_profile])
 *   Password reset  /account/password-reset/   (block wpum/password-recovery-form)
 *
 * Both are plain WPUM output inside Astra's page.php markup, which
 * page-plain.php prints the same way. WPUM's CSS (wpum.min.css) doesn't use
 * any Astra class, and neither page has its own CSS. The reset email's link
 * lands back on /account/password-reset/ and the same block draws the second
 * step, so it uses the same template.
 *
 * Profile is never drawn today: lis-directory's
 * lis_directory_redirect_public_profiles() sends everyone away before the
 * template loads (signed in to /account/, signed out to home). The template
 * only matters if public profiles are switched back on.
 *
 *   wp eval-file 2026-12-22-account-wpum-pages.php                    dry run
 *   wp eval-file 2026-12-22-account-wpum-pages.php apply
 *   wp eval-file 2026-12-22-account-wpum-pages.php rollback [apply]   puts the old templates back
 *
 * Needs 2026-12-22-activate-lin first, and lin with templates/page-plain.php.
 * Pages are found by path (IDs differ between copies) and must be the pages
 * WPUM's settings point at. Both are checked before either is written. It
 * stops if a page has a template, other blocks or shortcodes than expected, a
 * password, open comments, a featured image, or Astra page settings that hide
 * the title, header or footer (page-plain.php always prints Astra's title,
 * header and footer).
 *
 * Only the `_wp_page_template` meta is written; content is not touched. The old
 * templates are kept in an option for the rollback. Only `apply` writes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_AWP_BACKUP   = 'lin_mig_2026_12_22_account_wpum_pages_before';
const LIN_MIG_AWP_TEMPLATE = 'templates/page-plain.php';
const LIN_MIG_AWP_TABS     = 4439;

// Path => blocks allowed (none = classic content), the exact shortcodes it
// holds, and the WP User Manager page setting that must point at it.
$lis_pages = array(
	'account/profile'        => array( array( 'core/block', 'core/shortcode' ), array( 'wpum_profile' ), 'profile' ),
	'account/password-reset' => array( array( 'wpum/password-recovery-form' ), array(), 'password' ),
);

// Astra page settings page-plain.php can't follow: a value here means "hidden".
$lis_astra_off = array( 'site-post-title', 'ast-banner-title-visibility', 'ast-global-header-display', 'ast-main-header-display', 'footer-sml-layout', 'ast-breadcrumbs-content', 'theme-transparent-header-meta' );

/** Every block name in the content, nested ones too (comments only). */
function lin_mig_awp_blocks( $html ) {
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
function lin_mig_awp_shortcodes( $html ) {
	preg_match_all( '#\[([a-z_][a-z0-9_-]*)[\s\]]#i', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	$names = array_values( array_unique( $m[1] ) );
	sort( $names );
	return $names;
}

/** Set or clear the page template, the way it was stored. */
function lin_mig_awp_template( $id, $template, $had_meta ) {
	if ( $had_meta ) {
		update_post_meta( $id, '_wp_page_template', $template );
	} else {
		delete_post_meta( $id, '_wp_page_template' );
	}
	clean_post_cache( $id );
}

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_AWP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		if ( ! get_post( $lis_id ) ) {
			WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
		}
		$lis_now = (string) get_post_meta( $lis_id, '_wp_page_template', true );
		if ( LIN_MIG_AWP_TEMPLATE !== $lis_now && $lis_old['template'] !== $lis_now ) {
			WP_CLI::error( "Page #$lis_id now uses template \"$lis_now\", set after the migration. Not touching anything." );
		}
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's template (\"" . ( $lis_old['had_meta'] ? $lis_old['template'] : 'none' ) . '").' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		lin_mig_awp_template( $lis_id, $lis_old['template'], $lis_old['had_meta'] );
	}
	delete_option( LIN_MIG_AWP_BACKUP );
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
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_AWP_TEMPLATE ) ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'lin/' . LIN_MIG_AWP_TEMPLATE . ' is not on this site. Deploy the theme first.' );
	}
	WP_CLI::warning( 'lin/' . LIN_MIG_AWP_TEMPLATE . ' is not on this site yet, so "apply" would stop here. Checking the pages anyway.' );
	$lis_ready = false;
}

$lis_backup = array();
$lis_done   = 0;
foreach ( $lis_pages as $lis_path => $lis_shape ) {
	list( $lis_allowed, $lis_codes, $lis_wpum ) = $lis_shape;

	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page || 'publish' !== $lis_page->post_status ) {
		WP_CLI::error( "No published page at /$lis_path/. Not touching anything." );
	}
	$lis_id       = $lis_page->ID;
	if ( function_exists( 'wpum_get_core_page_id' ) && $lis_id !== (int) wpum_get_core_page_id( $lis_wpum ) ) {
		WP_CLI::error( "/$lis_path/ (#$lis_id) is not WP User Manager's \"$lis_wpum\" page (#" . (int) wpum_get_core_page_id( $lis_wpum ) . '). Not touching anything.' );
	}
	$lis_content  = $lis_page->post_content;
	$lis_had_meta = metadata_exists( 'post', $lis_id, '_wp_page_template' );
	$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
	if ( LIN_MIG_AWP_TEMPLATE === $lis_template ) {
		++$lis_done;
		WP_CLI::log( "/$lis_path/ (#$lis_id) already uses " . LIN_MIG_AWP_TEMPLATE . '.' );
		continue;
	}
	if ( '' !== $lis_template && 'default' !== $lis_template ) {
		WP_CLI::error( "/$lis_path/ uses template \"$lis_template\", not the default. Not touching anything." );
	}

	// Only the blocks and shortcodes this script expects.
	$lis_blocks = lin_mig_awp_blocks( $lis_content );
	if ( array_diff( $lis_blocks, $lis_allowed ) || ( $lis_allowed && ! $lis_blocks ) || ( ! $lis_allowed && $lis_blocks ) ) {
		WP_CLI::error( "/$lis_path/ has other blocks than this script expects (" . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'none' ) . '). Not touching anything.' );
	}
	if ( in_array( 'core/block', $lis_blocks, true ) ) {
		preg_match_all( '#<!-- wp:block \{"ref":(\d+)#', $lis_content, $lis_refs );
		if ( array( LIN_MIG_AWP_TABS ) !== array_values( array_unique( array_map( 'intval', $lis_refs[1] ) ) ) ) {
			WP_CLI::error( "/$lis_path/ shows another shared block than the account tabs (" . LIN_MIG_AWP_TABS . '). Not touching anything.' );
		}
	}
	$lis_found = lin_mig_awp_shortcodes( $lis_content );
	$lis_want  = $lis_codes;
	sort( $lis_want );
	if ( $lis_found !== $lis_want ) {
		WP_CLI::error( "/$lis_path/ holds shortcodes [" . implode( '], [', $lis_found ) . '], not [' . implode( '], [', $lis_want ) . ']. Not touching anything.' );
	}
	if ( false !== strpos( $lis_content, '--ast-' ) ) {
		WP_CLI::error( "/$lis_path/ uses an Astra variable (--ast-). Not touching anything." );
	}

	// What Astra's page.php shows that page-plain.php doesn't, or hides that it prints.
	if ( '' !== $lis_page->post_password ) {
		WP_CLI::error( "/$lis_path/ has a password. Not touching anything." );
	}
	if ( 'closed' !== $lis_page->comment_status || get_comments_number( $lis_id ) ) {
		WP_CLI::error( "/$lis_path/ has comments open or comments, which page-plain.php doesn't show. Not touching anything." );
	}
	if ( has_post_thumbnail( $lis_id ) ) {
		WP_CLI::error( "/$lis_path/ has a featured image, which page-plain.php doesn't show. Not touching anything." );
	}
	foreach ( $lis_astra_off as $lis_key ) {
		$lis_value = (string) get_post_meta( $lis_id, $lis_key, true );
		if ( '' !== $lis_value && 'default' !== $lis_value ) {
			WP_CLI::error( "/$lis_path/ sets Astra's \"$lis_key\" to \"$lis_value\", which page-plain.php doesn't follow. Not touching anything." );
		}
	}

	WP_CLI::log(
		( $lis_apply ? 'Doing: ' : 'Would: ' ) . "/$lis_path/ (#$lis_id): template \"" . ( $lis_had_meta ? $lis_template : 'none' ) . '" to ' . LIN_MIG_AWP_TEMPLATE
		. '; content unchanged (' . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'classic' ) . '; [' . implode( '], [', $lis_found ) . ']).'
	);

	$lis_backup[ $lis_id ] = array(
		'path'     => $lis_path,
		'template' => $lis_template,
		'had_meta' => $lis_had_meta,
	);
}

if ( count( $lis_pages ) === $lis_done ) {
	WP_CLI::log( 'Already done: all ' . $lis_done . ' pages use ' . LIN_MIG_AWP_TEMPLATE . '.' );
	return;
}
if ( $lis_done ) {
	WP_CLI::error( "$lis_done of " . count( $lis_pages ) . ' pages are already moved, the rest are not. Run "rollback apply" first.' );
}
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. ' . ( $lis_ready ? 'Run again with "apply".' : 'Fix the warnings above, then run again with "apply".' ) );
	return;
}

update_option( LIN_MIG_AWP_BACKUP, $lis_backup, false );
foreach ( array_keys( $lis_backup ) as $lis_id ) {
	lin_mig_awp_template( $lis_id, LIN_MIG_AWP_TEMPLATE, true );
}
WP_CLI::success( 'The ' . count( $lis_backup ) . ' pages use lin now. Load each once, then compare it with its baseline.' );
