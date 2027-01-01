<?php
/**
 * Move the shared account tabs (wp_block 4439) from Spectra to core blocks.
 *
 * Seven pages show this block: 4361, 4363, 4364, 4366, 4368, 4861 and 9449.
 * They keep their reference to it, so this one change moves the tabs on all of
 * them. Same words, same links, same look.
 *
 *   wp eval-file 2026-12-22-account-tabs.php                    dry run
 *   wp eval-file 2026-12-22-account-tabs.php apply
 *   wp eval-file 2026-12-22-account-tabs.php rollback [apply]   puts the old tabs back
 *
 * Needs 2026-12-22-activate-lin first, and lin_account_tabs_style() in the theme:
 * that is what loads assets/css/account-tabs.css on all seven pages, also the ones
 * still on Astra's template. Without it the tabs would be plain buttons, so
 * "apply" stops. It also stops if the block's words or links differ from the ones
 * below (someone edited it), and the rollback stops if the block was edited after
 * the migration.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip markup. The old content is kept in an option, plus a revision. Only
 * `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_TABS_BACKUP = 'lin_mig_2026_12_22_account_tabs_before';
const LIN_MIG_TABS_BLOCK  = 4439;
const LIN_MIG_TABS_PAGES  = array( 4361, 4363, 4364, 4366, 4368, 4861, 9449 );

$lis_new = <<<'HTML'
<!-- wp:buttons {"className":"lin-account-tabs"} -->
<div class="wp-block-buttons lin-account-tabs"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/account">Overview</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/account/listings/">Listings</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/account/events/">Events</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/account/saved/">Saved</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/account/settings/">Settings</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_tabs_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_tabs_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Published pages that show the block, lowest ID first. */
function lin_mig_tabs_pages() {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type <> 'revision' AND post_content LIKE %s ORDER BY ID",
				'%<!-- wp:block {"ref":' . LIN_MIG_TABS_BLOCK . '}%'
			)
		)
	);
}

/** Write the block, then have Spectra rebuild the CSS of every page that shows it. */
function lin_mig_tabs_write( $content ) {
	global $wpdb;
	wp_save_post_revision( LIN_MIG_TABS_BLOCK );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => LIN_MIG_TABS_BLOCK ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	foreach ( array_merge( array( LIN_MIG_TABS_BLOCK ), lin_mig_tabs_pages() ) as $id ) {
		delete_post_meta( $id, '_uag_page_assets' );
		delete_post_meta( $id, '_uag_css_file_name' );
		delete_post_meta( $id, '_uag_js_file_name' );
		clean_post_cache( $id );
	}
	update_option( '__uagb_asset_version', time() );
	if ( get_post( LIN_MIG_TABS_BLOCK )->post_content !== $content ) {
		WP_CLI::error( 'The saved block differs from what was written. Run "rollback apply".' );
	}
}

$lis_block = get_post( LIN_MIG_TABS_BLOCK );
if ( ! $lis_block || 'wp_block' !== $lis_block->post_type ) {
	WP_CLI::error( 'No shared block #' . LIN_MIG_TABS_BLOCK . ' on this site.' );
}
$lis_old = $lis_block->post_content;
WP_CLI::log( 'Site: ' . home_url() . '. Shared block #' . LIN_MIG_TABS_BLOCK . ', ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks. Shown on: ' . implode( ', ', lin_mig_tabs_pages() ) . '.' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_TABS_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	if ( md5( $lis_old ) !== $lis_before['new_md5'] ) {
		WP_CLI::error( 'The block was edited after the migration. Rolling back would drop that edit, so not touching it.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'put back the old tabs (' . strlen( $lis_before['content'] ) . ' bytes).' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_tabs_write( $lis_before['content'] );
	delete_option( LIN_MIG_TABS_BACKUP );
	WP_CLI::success( 'The old tabs are back.' );
	return;
}

if ( $lis_old === $lis_new ) {
	WP_CLI::log( 'Already done: the tabs are core blocks.' );
	return;
}
$lis_ready = 'lin' === get_stylesheet() && function_exists( 'lin_account_tabs_style' ) && file_exists( get_stylesheet_directory() . '/assets/css/account-tabs.css' );
if ( ! $lis_ready ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active, or it does not load account-tabs.css (lin_account_tabs_style). Deploy that first.' );
	}
	WP_CLI::warning( 'The lin theme is not active, or it does not load account-tabs.css yet, so "apply" would stop here.' );
}
if ( lin_mig_tabs_pages() !== LIN_MIG_TABS_PAGES ) {
	WP_CLI::error( 'The block is shown on other pages than expected (' . implode( ', ', LIN_MIG_TABS_PAGES ) . '). Check those pages first.' );
}
if ( lin_mig_tabs_words( $lis_old ) !== lin_mig_tabs_words( $lis_new ) ) {
	WP_CLI::error( 'The tabs\' words differ from this script\'s: someone edited them. Not touching them.' );
}
if ( lin_mig_tabs_links( $lis_old ) !== lin_mig_tabs_links( $lis_new ) ) {
	WP_CLI::error( 'The tabs\' links differ from this script\'s. Not touching them.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_tabs_words( $lis_new ) ) . ') and same ' . count( lin_mig_tabs_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_TABS_BACKUP,
	array(
		'content' => $lis_old,
		'new_md5' => md5( $lis_new ),
	),
	false
);
lin_mig_tabs_write( $lis_new );
WP_CLI::success( 'The account tabs are core blocks now. Load each page once, then compare.' );
