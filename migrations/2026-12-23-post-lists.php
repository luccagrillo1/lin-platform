<?php
/**
 * Two fixes on the post-list pages from the flow audit
 * (docs/theme/audits/2026-12-23-production-flows.md):
 *
 *  L1  Hidden Gems: the intro line "One gem, once a month…" is Pine 100 on the
 *      page's cream, about 1.1:1, so nobody can read it. Its paragraph loses the
 *      colour and takes the page's text colour, as the other two pages' intros do.
 *  L3  LIS Up: "LIS Up" shows twice, as two H1s: the page title the template
 *      prints, then the heading in the page. The page's own "Disable Title"
 *      setting (Astra's `site-post-title` = disabled) is turned on, as Sandpoint
 *      Brief has it, so only the heading in the page is left.
 *
 * The empty-category line under Hidden Gems is in themes/lin/templates/all-posts.php,
 * not here.
 *
 *   wp eval-file 2026-12-23-post-lists.php                    dry run
 *   wp eval-file 2026-12-23-post-lists.php apply
 *   wp eval-file 2026-12-23-post-lists.php rollback [apply]   puts both back
 *
 * Needs 2026-12-22-all-posts first (both pages on templates/all-posts.php).
 * Both pages are checked before either is written. It stops if Hidden Gems'
 * intro isn't the one 2026-12-22-all-posts wrote, or if LIS Up doesn't have
 * exactly one H1 heading of its own. The rollback stops if Hidden Gems was edited
 * after this ran. The old content and setting are kept in an option, plus a
 * revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_PL_BACKUP   = 'lin_mig_2026_12_23_post_lists_before';
const LIN_MIG_PL_TEMPLATE = 'templates/all-posts.php';
const LIN_MIG_PL_OLD_P    = "<!-- wp:paragraph {\"textColor\":\"pine-100\"} -->\n<p class=\"has-pine-100-color has-text-color\">";
const LIN_MIG_PL_NEW_P    = "<!-- wp:paragraph -->\n<p>";

/** Write a page's content directly (kses would strip markup from WP-CLI), with a revision. */
function lin_mig_pl_write( $id, $content ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( "The database refused the write to page #$id. Run \"rollback apply\"." );
	}
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( "Saved page #$id differs from what was written. Run \"rollback apply\"." );
	}
}

/** The page at $path, on the post-list template, or stop. */
function lin_mig_pl_page( $path ) {
	$page = get_page_by_path( $path, OBJECT, 'page' );
	if ( ! $page ) {
		WP_CLI::error( "No page at /$path/. Not touching anything." );
	}
	if ( LIN_MIG_PL_TEMPLATE !== get_post_meta( $page->ID, '_wp_page_template', true ) ) {
		WP_CLI::error( "/$path/ is not on " . LIN_MIG_PL_TEMPLATE . '. Run 2026-12-22-all-posts first. Not touching anything.' );
	}
	return $page;
}

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_PL_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	$lis_gem = get_post( $lis_before['gems']['id'] );
	$lis_up  = get_post( $lis_before['up']['id'] );
	if ( ! $lis_gem || ! $lis_up ) {
		WP_CLI::error( 'A page this script changed is gone. Not touching anything.' );
	}
	$lis_gem_back = $lis_gem->post_content !== $lis_before['gems']['content'];
	if ( $lis_gem_back && md5( $lis_gem->post_content ) !== $lis_before['gems']['new_md5'] ) {
		WP_CLI::error( "Hidden Gems (#{$lis_gem->ID}) was edited after the migration. Rolling back would drop that edit, so not touching anything." );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . ( $lis_gem_back ? "put back Hidden Gems' Pine 100 intro (#{$lis_gem->ID})." : "Hidden Gems (#{$lis_gem->ID}) already has its old content." ) );
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back LIS Up's title setting (#{$lis_up->ID}): " . ( $lis_before['up']['had'] ? '"' . $lis_before['up']['value'] . '"' : 'none' ) . '.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	if ( $lis_gem_back ) {
		lin_mig_pl_write( $lis_gem->ID, $lis_before['gems']['content'] );
	}
	if ( $lis_before['up']['had'] ) {
		update_post_meta( $lis_up->ID, 'site-post-title', $lis_before['up']['value'] );
	} else {
		delete_post_meta( $lis_up->ID, 'site-post-title' );
	}
	clean_post_cache( $lis_up->ID );
	delete_option( LIN_MIG_PL_BACKUP );
	WP_CLI::success( 'Both pages are back as they were.' );
	return;
}

$lis_gem = lin_mig_pl_page( 'all-posts/hidden-gems' );
$lis_up  = lin_mig_pl_page( 'all-posts/lis-up' );

// L1: the intro paragraph, exactly as 2026-12-22-all-posts wrote it.
$lis_old      = $lis_gem->post_content;
$lis_gem_done = 0 === substr_count( $lis_old, LIN_MIG_PL_OLD_P ) && 1 === substr_count( $lis_old, '<div class="wp-block-group lin-posts-intro">' );
if ( ! $lis_gem_done && 1 !== substr_count( $lis_old, LIN_MIG_PL_OLD_P ) ) {
	WP_CLI::error( "Hidden Gems (#{$lis_gem->ID}) doesn't have the one Pine 100 intro this script changes: someone edited it. Not touching anything." );
}
$lis_new = $lis_gem_done ? $lis_old : str_replace( LIN_MIG_PL_OLD_P, LIN_MIG_PL_NEW_P, $lis_old );
if ( ! $lis_gem_done && wp_strip_all_tags( $lis_new ) !== wp_strip_all_tags( $lis_old ) ) {
	WP_CLI::error( "Hidden Gems' words would change. Not touching anything." );
}

// L3: LIS Up keeps exactly one H1, its own heading.
$lis_h1 = 0;
foreach ( parse_blocks( $lis_up->post_content ) as $lis_b ) {
	foreach ( array_merge( array( $lis_b ), $lis_b['innerBlocks'] ) as $lis_x ) {
		if ( 'core/heading' === $lis_x['blockName'] && 1 === (int) ( $lis_x['attrs']['level'] ?? 2 ) ) {
			++$lis_h1;
		}
	}
}
if ( 1 !== $lis_h1 ) {
	WP_CLI::error( "LIS Up (#{$lis_up->ID}) has $lis_h1 H1 headings of its own, not 1, so turning its title off could leave it with none. Not touching anything." );
}
$lis_had     = metadata_exists( 'post', $lis_up->ID, 'site-post-title' );
$lis_value   = (string) get_post_meta( $lis_up->ID, 'site-post-title', true );
$lis_up_done = 'disabled' === $lis_value;

if ( $lis_gem_done && $lis_up_done ) {
	WP_CLI::log( 'Already done: Hidden Gems has no Pine 100 intro and LIS Up has its title turned off.' );
	return;
}
if ( $lis_gem_done || $lis_up_done ) {
	WP_CLI::error( 'Half done: one page is changed and the other not. Run "rollback apply" first.' );
}

WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "Hidden Gems (#{$lis_gem->ID}): drop the Pine 100 colour from the intro (" . strlen( $lis_old ) . ' to ' . strlen( $lis_new ) . ' bytes, same words).' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "LIS Up (#{$lis_up->ID}): turn the page title off (site-post-title " . ( $lis_had ? '"' . $lis_value . '"' : 'unset' ) . ' to "disabled"); its own H1 stays.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_PL_BACKUP,
	array(
		'gems' => array( 'id' => $lis_gem->ID, 'content' => $lis_old, 'new_md5' => md5( $lis_new ) ),
		'up'   => array( 'id' => $lis_up->ID, 'had' => $lis_had, 'value' => $lis_value ),
	),
	false
);
lin_mig_pl_write( $lis_gem->ID, $lis_new );
update_post_meta( $lis_up->ID, 'site-post-title', 'disabled' );
clean_post_cache( $lis_up->ID );
WP_CLI::success( 'Hidden Gems intro is readable and LIS Up has one H1. Load both once and compare them with their baselines.' );
