<?php
/**
 * Move the three post-list pages to the `lin` theme (plan §8): Hidden Gems,
 * Sandpoint Brief and LIS Up.
 *
 * Replaces each page's Spectra heading and Kadence post grid with core blocks
 * (a Query Loop with the same category, order and count) and assigns
 * templates/all-posts.php. Same words, same posts, same look.
 *
 * /all-posts/ itself is not here: it is WordPress's posts page, so visitors see
 * the theme's post archive, not that page's content or template.
 *
 *   wp eval-file 2026-12-22-all-posts.php                    dry run
 *   wp eval-file 2026-12-22-all-posts.php apply
 *   wp eval-file 2026-12-22-all-posts.php rollback [apply]   puts the old pages back
 *
 * Needs 2026-12-22-activate-lin first. All three pages are checked before any
 * is written. It stops if one was edited (other words, other grid settings) or
 * if the old and new versions link to different posts. The rollback stops if a
 * page was edited after the migration.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip markup. The old content and templates are kept in an option, plus a
 * revision each. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_AP_BACKUP   = 'lin_mig_2026_12_22_all_posts_before';
const LIN_MIG_AP_TEMPLATE = 'templates/all-posts.php';

// Path => title, intro, intro color (palette slug, '' = the page's own), category ID (Kadence and core use the same one).
$lis_pages = array(
	'all-posts/hidden-gems' => array( 'hidden gems', 'One gem, once a month. Discover it, visit it, and help it thrive.', 'pine-100', 1642 ),
	'all-posts/latest-from-living-in-sandpoint-facebook' => array( 'sandpoint brief', 'Missed the LIS Facebook group this week? Catch the highlights from Living in Sandpoint: top posts, local happenings, helpful threads, and what the community’s talking about.', '', 1643 ),
	'all-posts/lis-up' => array( 'LIS Up', 'LIS Up is the Living in Sandpoint User Perk. Catch every clue drop and update here.', '', 2410 ),
);

$lis_new = <<<'HTML'
<!-- wp:group {"className":"lin-posts-intro"} -->
<div class="wp-block-group lin-posts-intro"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">{{title}}</h1>
<!-- /wp:heading -->

{{intro}}
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":1,"query":{"perPage":6,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"ignore","inherit":false,"taxQuery":{"category":[{{cat}}]}}} -->
<div class="wp-block-query"><!-- wp:post-template -->
<!-- wp:group {"tagName":"article","className":"lin-posts-card"} -->
<article class="wp-block-group lin-posts-card"><!-- wp:post-featured-image {"isLink":true,"sizeSlug":"medium_large"} /-->

<!-- wp:group {"className":"lin-posts-card__body"} -->
<div class="wp-block-group lin-posts-card__body"><!-- wp:post-terms {"term":"category","separator":" | "} /-->

<!-- wp:post-title {"isLink":true} /-->

<!-- wp:group {"className":"lin-posts-card__meta"} -->
<div class="wp-block-group lin-posts-card__meta"><!-- wp:post-author {"showAvatar":false,"byline":"By"} /-->

<!-- wp:post-date /--></div>
<!-- /wp:group -->

<!-- wp:post-excerpt /-->

<!-- wp:read-more {"content":"Read More"} /--></div>
<!-- /wp:group --></article>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
HTML;

/** The words a visitor reads, without markup or spacing. */
function lin_mig_ap_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the rendered page, in order: the posts the grid really shows. */
function lin_mig_ap_links( $content ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', do_blocks( $content ), $m );
	return $m[1];
}

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_ap_write( $id, $content, $template ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( "The database refused the write to page #$id. Run \"rollback apply\"." );
	}
	if ( '' === $template ) {
		delete_post_meta( $id, '_wp_page_template' );
	} else {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	delete_post_meta( $id, '_uag_page_assets' );
	delete_post_meta( $id, '_uag_css_file_name' );
	update_option( '__uagb_asset_version', time() );
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( "Saved page #$id differs from what was written. Run \"rollback apply\"." );
	}
}

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_AP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	$lis_todo = array();
	foreach ( $lis_before as $lis_id => $lis_old ) {
		$lis_page = get_post( $lis_id );
		if ( ! $lis_page ) {
			WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
		}
		if ( $lis_page->post_content === $lis_old['content'] ) {
			WP_CLI::log( "#$lis_id already has its old content." );
		} elseif ( md5( $lis_page->post_content ) !== $lis_old['new_md5'] ) {
			WP_CLI::error( "Page #$lis_id was edited after the migration. Rolling back would drop that edit, so not touching anything." );
		}
		$lis_todo[ $lis_id ] = $lis_old;
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's old content (" . strlen( $lis_old['content'] ) . ' bytes) and template.' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_todo as $lis_id => $lis_old ) {
		lin_mig_ap_write( $lis_id, $lis_old['content'], $lis_old['template'] );
	}
	delete_option( LIN_MIG_AP_BACKUP );
	WP_CLI::success( 'The old pages are back.' );
	return;
}

if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_AP_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_AP_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}

$lis_backup = array();
$lis_write  = array();
$lis_done   = 0;
foreach ( $lis_pages as $lis_path => $lis_spec ) {
	list( $lis_title, $lis_intro, $lis_color, $lis_cat ) = $lis_spec;

	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page ) {
		WP_CLI::error( "No page at /$lis_path/. Not touching anything." );
	}
	$lis_id       = $lis_page->ID;
	$lis_old      = $lis_page->post_content;
	$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
	if ( LIN_MIG_AP_TEMPLATE === $lis_template ) {
		++$lis_done;
		continue;
	}

	// Exactly one Spectra heading and one Kadence grid, with the settings this script rebuilds.
	$lis_blocks = array_values( array_filter( parse_blocks( $lis_old ), static fn( $b ) => null !== $b['blockName'] ) );
	if ( array( 'uagb/info-box', 'kadence/posts' ) !== array_column( $lis_blocks, 'blockName' ) ) {
		WP_CLI::error( "/$lis_path/ is not the heading and grid this script expects. Not touching anything." );
	}
	$lis_grid = $lis_blocks[1]['attrs'];
	$lis_cats = array_map( 'intval', array_column( $lis_grid['categories'] ?? array(), 'value' ) );
	if ( array_diff( array_keys( $lis_grid ), array( 'uniqueID', 'categories' ) ) || array( $lis_cat ) !== $lis_cats ) {
		WP_CLI::error( "/$lis_path/'s grid has other settings than this script expects. Not touching anything." );
	}
	if ( ! term_exists( $lis_cat, 'category' ) ) {
		WP_CLI::error( "Category $lis_cat does not exist here. Not touching anything." );
	}
	if ( lin_mig_ap_words( $lis_old ) !== $lis_title . ' ' . $lis_intro ) {
		WP_CLI::error( "/$lis_path/'s words differ from this script's: someone edited it. Not touching anything." );
	}

	$lis_p       = $lis_color
		? '<!-- wp:paragraph {"textColor":"' . $lis_color . '"} -->' . "\n" . '<p class="has-' . $lis_color . '-color has-text-color">' . $lis_intro . '</p>'
		: '<!-- wp:paragraph -->' . "\n" . '<p>' . $lis_intro . '</p>';
	$lis_content = strtr(
		$lis_new,
		array(
			'{{title}}' => $lis_title,
			'{{intro}}' => $lis_p,
			'{{cat}}'   => (string) $lis_cat,
		)
	);
	$lis_links   = lin_mig_ap_links( $lis_old );
	if ( lin_mig_ap_links( $lis_content ) !== $lis_links ) {
		WP_CLI::error( "/$lis_path/'s old and new grids link to different posts. Not touching anything." );
	}

	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "/$lis_path/ (#$lis_id): " . strlen( $lis_old ) . ' to ' . strlen( $lis_content ) . ' bytes, same ' . str_word_count( $lis_title . ' ' . $lis_intro ) . ' words, same ' . count( $lis_links ) . ' links in the grid.' );
	$lis_backup[ $lis_id ] = array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_content ),
	);
	$lis_write[ $lis_id ]  = $lis_content;
}

if ( count( $lis_pages ) === $lis_done ) {
	WP_CLI::log( 'Already done: all ' . $lis_done . ' pages use ' . LIN_MIG_AP_TEMPLATE . '.' );
	return;
}
if ( $lis_done ) {
	WP_CLI::error( "$lis_done of " . count( $lis_pages ) . ' pages are already moved, the rest are not. Run "rollback apply" first.' );
}
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option( LIN_MIG_AP_BACKUP, $lis_backup, false );
foreach ( $lis_write as $lis_id => $lis_content ) {
	lin_mig_ap_write( $lis_id, $lis_content, LIN_MIG_AP_TEMPLATE );
}
WP_CLI::success( 'The three post-list pages use lin now. Load each once, then compare it with its baseline.' );
