<?php
/**
 * Remove three pages, each with a 301 to its closest page (decision
 * 2026-12-23, "6&7&8 remove"; rule 7: no URL goes away without its 301 in the
 * same release).
 *
 *   /services/merchandise/                 Merchandise (3298), empty          -> /services/
 *   /services/job-listings/post-a-job/     Post a Job (3653), old SureForms   -> /post-job-opening/
 *                                          form; the real one is 9433
 *   /services/event-calendar/single-event/ "Single Event" (5784), only        -> /services/event-calendar/
 *                                          [lis_events]: an event list
 *
 * `apply`:
 *   1. adds the three redirects to option `lis_directory_redirects`, which
 *      lis-directory 0.88.5 (includes/redirects.php) reads on every request;
 *   2. moves the three pages to the trash (not a permanent delete);
 *   3. points the Sitemap's "Post a Job" link (page /sitemap/) at
 *      /post-job-opening/ instead of the old page. No other published page,
 *      menu, shared block, snippet, widget or Astra setting links to the
 *      three pages on staging (2026-12-23).
 *
 *   wp eval-file 2026-12-23-remove-pages.php                    dry run
 *   wp eval-file 2026-12-23-remove-pages.php apply
 *   wp eval-file 2026-12-23-remove-pages.php rollback [apply]   puts everything back
 *
 * Needs lis-directory 0.88.5 or later on the site first (apply stops without
 * it, so a page can't go away before its redirect works). Pages are found by
 * path. Everything is checked before anything is written. It stops if a page's
 * title or content differs from what was seen on staging on 2026-12-23 (the
 * md5 below), if a page has child pages, a menu item, or is a WordPress,
 * WooCommerce or WP User Manager setting page, if a target page isn't
 * published, or if the redirect option already sends one of the paths
 * somewhere else. Other published links to the old URLs are listed (the 301
 * covers them) but not changed.
 *
 * Backup: before writing, option lin_mig_2026_12_23_remove_pages_before keeps
 * each page's whole wp_posts row and every postmeta row, the redirect option's
 * old entries, and the Sitemap's old content (plus a Sitemap revision). The
 * rollback untrashes the pages and writes those rows back as they were (slug,
 * status, dates, meta), takes out only this script's redirects, and puts the
 * Sitemap back if nobody edited it since. WordPress empties the trash after
 * EMPTY_TRASH_DAYS (30 by default); if that happened, the rollback re-creates
 * the pages from the backup instead. Only `apply` writes; the dry run reads
 * only.
 *
 * Content is written directly (not wp_update_post) where it changes: from
 * WP-CLI kses would strip the Sitemap's <style>. Trash and untrash run with
 * kses off, and the content is checked to be unchanged after each.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_RP_BACKUP   = 'lin_mig_2026_12_23_remove_pages_before';
const LIN_MIG_RP_REDIRECT = 'lis_directory_redirects';

// Path => staging ID (only reported if different), title, md5 of the content
// on staging 2026-12-23, redirect target. tests/e2e/flows/13-removed-pages
// reads these lines.
$lis_pages = array(
	'services/merchandise'                 => array( 3298, 'Merchandise', 'd41d8cd98f00b204e9800998ecf8427e', '/services/' ),
	'services/job-listings/post-a-job'     => array( 3653, 'Post a Job', '97f9d22a743c426df5135642b499c5c2', '/post-job-opening/' ),
	'services/event-calendar/single-event' => array( 5784, 'Single Event', 'e55cab2e8aa5c3c3165d172c88af7003', '/services/event-calendar/' ),
);

// The one internal link this script changes: the Sitemap's "Post a Job".
const LIN_MIG_RP_SITEMAP     = 'sitemap';
const LIN_MIG_RP_SITEMAP_NEW = '<a href="/post-job-opening/">Post a Job</a>';

/** The Sitemap's link to the old Post a Job page, as a regex (absolute on this site's host, or relative). */
function lin_mig_rp_sitemap_pattern() {
	$home = preg_quote( (string) preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) ), '#' );
	return '#<a href="(?:https?://' . $home . ')?/services/job-listings/post-a-job/">Post a Job</a>#';
}

/** Every postmeta row of a post, by meta_id. */
function lin_mig_rp_meta_rows( $id ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $id ), ARRAY_A );
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ (int) $row['meta_id'] ] = array( $row['meta_key'], $row['meta_value'] );
	}
	return $out;
}

/** The post's wp_posts row, raw. */
function lin_mig_rp_post_row( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A );
}

/** Write a post row and its meta rows back exactly as saved. */
function lin_mig_rp_restore_rows( $id, $row, $meta ) {
	global $wpdb;
	$fields = $row;
	unset( $fields['ID'] );
	if ( false === $wpdb->update( $wpdb->posts, $fields, array( 'ID' => $id ) ) ) {
		WP_CLI::error( "The database refused to write page #$id back. Run \"rollback apply\" again." );
	}
	$now = lin_mig_rp_meta_rows( $id );
	foreach ( $now as $meta_id => $pair ) {
		if ( ! isset( $meta[ $meta_id ] ) ) {
			$wpdb->delete( $wpdb->postmeta, array( 'meta_id' => $meta_id ) );
		} elseif ( $meta[ $meta_id ] !== $pair ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $meta[ $meta_id ][0], 'meta_value' => $meta[ $meta_id ][1] ), array( 'meta_id' => $meta_id ) );
		}
	}
	foreach ( $meta as $meta_id => $pair ) {
		if ( ! isset( $now[ $meta_id ] ) ) {
			$wpdb->insert( $wpdb->postmeta, array( 'meta_id' => $meta_id, 'post_id' => $id, 'meta_key' => $pair[0], 'meta_value' => $pair[1] ) );
		}
	}
	wp_cache_delete( $id, 'post_meta' );
	clean_post_cache( $id );
	if ( lin_mig_rp_post_row( $id ) !== $row || lin_mig_rp_meta_rows( $id ) !== $meta ) {
		WP_CLI::error( "Page #$id differs from its backup after writing it back. Look at it before running anything else." );
	}
}

/** Write the Sitemap's content directly, with a revision first. */
function lin_mig_rp_sitemap_write( $id, $content ) {
	global $wpdb;
	wp_save_post_revision( $id );
	if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) ) ) {
		WP_CLI::error( 'The database refused the Sitemap write.' );
	}
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( 'The saved Sitemap differs from what was written. Run "rollback apply".' );
	}
}

/** Published things (not this script's pages) whose content holds `/path/`. */
function lin_mig_rp_links_to( $path, $skip ) {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( '/' . $path . '/' ) . '%';
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_type, post_status, post_title FROM {$wpdb->posts}
			 WHERE post_content LIKE %s AND post_type NOT IN ('revision', 'customize_changeset') AND post_status NOT IN ('trash', 'auto-draft', 'inherit')",
			$like
		)
	);
	return array_values(
		array_filter(
			(array) $rows,
			static function ( $r ) use ( $skip ) {
				return ! in_array( (int) $r->ID, $skip, true );
			}
		)
	);
}

WP_CLI::log( 'Site: ' . home_url() );

/* ------------------------------------------------------------------ */
/* Rollback                                                             */
/* ------------------------------------------------------------------ */

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_RP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here (or was rolled back already).' );
		return;
	}
	$lis_map = get_option( LIN_MIG_RP_REDIRECT, array() );
	$lis_map = is_array( $lis_map ) ? $lis_map : array();

	foreach ( $lis_before['pages'] as $lis_id => $lis_old ) {
		$lis_post = get_post( $lis_id );
		if ( ! $lis_post ) {
			// Emptied from the trash (WordPress does that after EMPTY_TRASH_DAYS): the backup has the whole row and meta.
			WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "re-create #$lis_id \"{$lis_old['row']['post_title']}\" from the backup (it was emptied from the trash; its old revisions stay gone)." );
		} elseif ( 'trash' !== $lis_post->post_status ) {
			WP_CLI::error( "Page #$lis_id is \"{$lis_post->post_status}\", not in the trash: someone restored or changed it after the migration. Not touching anything." );
		}
		if ( $lis_post && md5( $lis_post->post_content ) !== md5( $lis_old['row']['post_content'] ) ) {
			WP_CLI::error( "Page #$lis_id's content changed in the trash. Not touching anything." );
		}
		$lis_clash = get_page_by_path( $lis_old['path'], OBJECT, 'page' );
		if ( $lis_clash && (int) $lis_clash->ID !== (int) $lis_id ) {
			WP_CLI::error( "/{$lis_old['path']}/ is now page #{$lis_clash->ID}. Not touching anything." );
		}
		if ( isset( $lis_map[ $lis_old['path'] ] ) && $lis_map[ $lis_old['path'] ] !== $lis_old['to'] ) {
			WP_CLI::error( "The redirect for /{$lis_old['path']}/ now goes to {$lis_map[ $lis_old['path'] ]}, changed after the migration. Not touching anything." );
		}
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "untrash #$lis_id \"{$lis_old['row']['post_title']}\" and write back its row and " . count( $lis_old['meta'] ) . " meta rows (slug {$lis_old['row']['post_name']}, status {$lis_old['row']['post_status']}); remove the redirect /{$lis_old['path']}/ -> {$lis_old['to']}" . ( isset( $lis_before['redirects_before'][ $lis_old['path'] ] ) ? ' (back to the old entry ' . $lis_before['redirects_before'][ $lis_old['path'] ] . ')' : '' ) . '.' );
	}

	$lis_sm = isset( $lis_before['sitemap'] ) ? $lis_before['sitemap'] : null;
	if ( $lis_sm ) {
		$lis_sm_post = get_post( $lis_sm['id'] );
		if ( ! $lis_sm_post ) {
			WP_CLI::error( "The Sitemap (#{$lis_sm['id']}) is gone. Not touching anything." );
		}
		if ( $lis_sm_post->post_content === $lis_sm['content'] ) {
			$lis_sm = null;
			WP_CLI::log( 'The Sitemap already has its old content.' );
		} elseif ( md5( $lis_sm_post->post_content ) !== $lis_sm['new_md5'] ) {
			WP_CLI::error( 'The Sitemap was edited after the migration. Rolling back would drop that edit, so not touching anything.' );
		} else {
			WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back the Sitemap's old content (#{$lis_sm['id']}, " . strlen( $lis_sm['content'] ) . ' bytes; its "Post a Job" link goes to /services/job-listings/post-a-job/ again).' );
		}
	}

	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}

	global $wpdb;
	kses_remove_filters();
	add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
	foreach ( $lis_before['pages'] as $lis_id => $lis_old ) {
		if ( ! get_post( $lis_id ) ) {
			if ( ! $wpdb->insert( $wpdb->posts, $lis_old['row'] ) ) {
				WP_CLI::error( "The database refused to re-create #$lis_id. Pages before it are back; run \"rollback apply\" again after fixing it." );
			}
			lin_mig_rp_restore_rows( $lis_id, $lis_old['row'], $lis_old['meta'] );
			continue;
		}
		if ( ! wp_untrash_post( $lis_id ) ) {
			WP_CLI::error( "WordPress refused to untrash #$lis_id. Pages before it are back; run \"rollback apply\" again after fixing it." );
		}
		lin_mig_rp_restore_rows( $lis_id, $lis_old['row'], $lis_old['meta'] );
	}

	// Redirects: take out only this script's entries.
	$lis_map = get_option( LIN_MIG_RP_REDIRECT, array() );
	$lis_map = is_array( $lis_map ) ? $lis_map : array();
	foreach ( $lis_before['pages'] as $lis_old ) {
		unset( $lis_map[ $lis_old['path'] ] );
		if ( isset( $lis_before['redirects_before'][ $lis_old['path'] ] ) ) {
			$lis_map[ $lis_old['path'] ] = $lis_before['redirects_before'][ $lis_old['path'] ];
		}
	}
	if ( ! $lis_map && ! $lis_before['redirects_existed'] ) {
		delete_option( LIN_MIG_RP_REDIRECT );
	} else {
		update_option( LIN_MIG_RP_REDIRECT, $lis_map, true );
	}

	if ( $lis_sm ) {
		lin_mig_rp_sitemap_write( $lis_sm['id'], $lis_sm['content'] );
	}

	foreach ( $lis_before['pages'] as $lis_id => $lis_old ) {
		$lis_back = get_page_by_path( $lis_old['path'], OBJECT, 'page' );
		if ( ! $lis_back || (int) $lis_back->ID !== (int) $lis_id ) {
			WP_CLI::error( "/{$lis_old['path']}/ does not resolve to #$lis_id after the rollback. Look at it." );
		}
	}
	delete_option( LIN_MIG_RP_BACKUP );
	WP_CLI::success( 'The three pages, their redirects and the Sitemap are back as they were. Load each old URL once with ?nc= to check it answers 200.' );
	return;
}

/* ------------------------------------------------------------------ */
/* Checks (dry run and apply)                                           */
/* ------------------------------------------------------------------ */

$lis_ready = true;
if ( ! EMPTY_TRASH_DAYS ) {
	WP_CLI::error( 'EMPTY_TRASH_DAYS is 0 here, so WordPress would delete the pages for good instead of trashing them. Not touching anything.' );
}
if ( ! function_exists( 'lis_directory_saved_redirects' ) ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'lis-directory 0.88.5 (includes/redirects.php) is not running here, so the redirects would not work. Deploy it first.' );
	}
	WP_CLI::warning( 'lis-directory 0.88.5 (includes/redirects.php) is not running here yet, so "apply" would stop here. Checking the pages anyway.' );
	$lis_ready = false;
}

$lis_map = get_option( LIN_MIG_RP_REDIRECT, array() );
if ( false !== get_option( LIN_MIG_RP_REDIRECT, false ) && ! is_array( $lis_map ) ) {
	WP_CLI::error( LIN_MIG_RP_REDIRECT . ' holds something other than a list. Not touching anything.' );
}
$lis_map = is_array( $lis_map ) ? $lis_map : array();

$lis_saved = get_option( LIN_MIG_RP_BACKUP );
$lis_found = array();
$lis_gone  = 0;
foreach ( $lis_pages as $lis_path => $lis_shape ) {
	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page ) {
		++$lis_gone;
		continue;
	}
	$lis_found[ $lis_path ] = $lis_page;
}
if ( count( $lis_pages ) === $lis_gone && is_array( $lis_saved ) ) {
	WP_CLI::log( 'Already done: none of the three pages is at its old path, and this script\'s backup is here.' );
	return;
}
if ( $lis_gone ) {
	WP_CLI::error( "$lis_gone of " . count( $lis_pages ) . ' pages are not at their old path. ' . ( is_array( $lis_saved ) ? 'Run "rollback apply" first.' : 'Not touching anything.' ) );
}
if ( is_array( $lis_saved ) ) {
	WP_CLI::error( 'This script\'s backup option exists but the pages are still here. Look at ' . LIN_MIG_RP_BACKUP . ' before running anything.' );
}

$lis_ids = wp_list_pluck( $lis_found, 'ID' );
$lis_ids = array_map( 'intval', $lis_ids );

// Setting pages: WordPress, WooCommerce, WP User Manager.
$lis_settings = array(
	'page_on_front'              => get_option( 'page_on_front' ),
	'page_for_posts'             => get_option( 'page_for_posts' ),
	'wp_page_for_privacy_policy' => get_option( 'wp_page_for_privacy_policy' ),
);
global $wpdb;
foreach ( (array) $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'woocommerce\\_%\\_page\\_id'" ) as $lis_row ) {
	$lis_settings[ $lis_row->option_name ] = $lis_row->option_value;
}
foreach ( (array) get_option( 'wpum_settings', array() ) as $lis_key => $lis_value ) {
	if ( is_array( $lis_value ) && 1 === count( $lis_value ) && is_numeric( reset( $lis_value ) ) ) {
		$lis_settings[ 'wpum_settings.' . $lis_key ] = reset( $lis_value );
	}
}

$lis_backup = array(
	'pages'             => array(),
	'redirects_existed' => false !== get_option( LIN_MIG_RP_REDIRECT, false ),
	'redirects_before'  => array(),
	'sitemap'           => null,
);
$lis_new_map = $lis_map;

foreach ( $lis_pages as $lis_path => $lis_shape ) {
	list( $lis_staging_id, $lis_title, $lis_md5, $lis_to ) = $lis_shape;
	$lis_page = $lis_found[ $lis_path ];
	$lis_id   = (int) $lis_page->ID;

	if ( 'publish' !== $lis_page->post_status ) {
		WP_CLI::error( "/$lis_path/ (#$lis_id) is \"{$lis_page->post_status}\", not published. Not touching anything." );
	}
	if ( $lis_title !== $lis_page->post_title ) {
		WP_CLI::error( "/$lis_path/ (#$lis_id) is titled \"{$lis_page->post_title}\", not \"$lis_title\". Not touching anything." );
	}
	if ( md5( $lis_page->post_content ) !== $lis_md5 ) {
		WP_CLI::error( "/$lis_path/ (#$lis_id) has other content than on staging on 2026-12-23 (" . strlen( $lis_page->post_content ) . ' bytes, md5 ' . md5( $lis_page->post_content ) . "). Someone edited it; not touching anything." );
	}
	if ( $lis_staging_id !== $lis_id ) {
		WP_CLI::log( "Note: /$lis_path/ is #$lis_id here (#$lis_staging_id on staging); same title and content." );
	}

	$lis_kids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_parent = %d AND post_type NOT IN ('revision', 'attachment', 'nav_menu_item') AND post_status NOT IN ('trash', 'auto-draft')", $lis_id ) );
	if ( $lis_kids ) {
		WP_CLI::error( "/$lis_path/ has child pages (#" . implode( ', #', $lis_kids ) . '). Their URLs would change. Not touching anything.' );
	}

	$lis_menu = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
			 WHERE p.post_type = 'nav_menu_item' AND p.post_status <> 'trash'
			 AND ( ( m.meta_key = '_menu_item_object_id' AND m.meta_value = %s AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} t WHERE t.post_id = m.post_id AND t.meta_key = '_menu_item_object' AND t.meta_value = 'page' ) )
			    OR ( m.meta_key = '_menu_item_url' AND m.meta_value LIKE %s ) )",
			(string) $lis_id,
			'%' . $wpdb->esc_like( '/' . $lis_path . '/' ) . '%'
		)
	);
	if ( $lis_menu ) {
		WP_CLI::error( "/$lis_path/ is in a menu (menu item #" . implode( ', #', $lis_menu ) . '). Take it out of the menu first; not touching anything.' );
	}

	foreach ( $lis_settings as $lis_key => $lis_value ) {
		if ( (int) $lis_value === $lis_id ) {
			WP_CLI::error( "/$lis_path/ (#$lis_id) is the $lis_key page. Not touching anything." );
		}
	}
	$lis_dir = get_option( 'atbdp_option', array() );
	foreach ( is_array( $lis_dir ) ? $lis_dir : array() as $lis_key => $lis_value ) {
		if ( is_scalar( $lis_value ) && (string) $lis_id === (string) $lis_value ) {
			WP_CLI::log( "Note: Directorist's saved setting \"$lis_key\" points at #$lis_id. Directorist is " . ( in_array( 'directorist/directorist-base.php', (array) get_option( 'active_plugins', array() ), true ) ? 'ACTIVE, look at this first' : 'inactive, so nothing reads it' ) . '; left as it is.' );
		}
	}

	// The target: a published page, not one of the three.
	$lis_target = get_page_by_path( trim( $lis_to, '/' ), OBJECT, 'page' );
	if ( ! $lis_target || 'publish' !== $lis_target->post_status ) {
		WP_CLI::error( "The redirect target $lis_to is not a published page here. Not touching anything." );
	}
	if ( isset( $lis_pages[ trim( $lis_to, '/' ) ] ) ) {
		WP_CLI::error( "The redirect target $lis_to is one of the pages being removed. Not touching anything." );
	}

	if ( isset( $lis_map[ $lis_path ] ) ) {
		if ( $lis_map[ $lis_path ] !== $lis_to ) {
			WP_CLI::error( "The redirect option already sends /$lis_path/ to {$lis_map[ $lis_path ]}, not $lis_to. Not touching anything." );
		}
		$lis_backup['redirects_before'][ $lis_path ] = $lis_map[ $lis_path ];
	}
	$lis_new_map[ $lis_path ] = $lis_to;

	// Other links: listed, not changed (the 301 covers them).
	$lis_skip = $lis_ids;
	$lis_sm   = get_page_by_path( LIN_MIG_RP_SITEMAP, OBJECT, 'page' );
	if ( $lis_sm && 'services/job-listings/post-a-job' === $lis_path ) {
		$lis_skip[] = (int) $lis_sm->ID;
	}
	foreach ( lin_mig_rp_links_to( $lis_path, $lis_skip ) as $lis_link ) {
		WP_CLI::log( "Note: {$lis_link->post_type} #{$lis_link->ID} \"{$lis_link->post_title}\" ({$lis_link->post_status}) links to /$lis_path/. Left as it is; the 301 covers it." );
	}

	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "trash /$lis_path/ (#$lis_id \"$lis_title\", " . strlen( $lis_page->post_content ) . " bytes) and 301 it to $lis_to (#{$lis_target->ID} \"{$lis_target->post_title}\")." );

	$lis_backup['pages'][ $lis_id ] = array(
		'path' => $lis_path,
		'to'   => $lis_to,
		'row'  => lin_mig_rp_post_row( $lis_id ),
		'meta' => lin_mig_rp_meta_rows( $lis_id ),
	);
}

// The Sitemap's "Post a Job" link.
$lis_sm_new = null;
$lis_sm     = get_page_by_path( LIN_MIG_RP_SITEMAP, OBJECT, 'page' );
if ( ! $lis_sm || 'publish' !== $lis_sm->post_status ) {
	WP_CLI::log( 'Note: no published /sitemap/ page here; no link to change.' );
} else {
	$lis_hits = preg_match_all( lin_mig_rp_sitemap_pattern(), $lis_sm->post_content );
	if ( 0 === $lis_hits ) {
		WP_CLI::log( "Note: the Sitemap (#{$lis_sm->ID}) has no \"Post a Job\" link to the old page; left as it is." );
	} elseif ( 1 !== $lis_hits ) {
		WP_CLI::error( "The Sitemap (#{$lis_sm->ID}) links to the old Post a Job page $lis_hits times. Not touching anything." );
	} elseif ( false !== strpos( $lis_sm->post_content, '/post-job-opening/' ) ) {
		WP_CLI::error( "The Sitemap (#{$lis_sm->ID}) already links to /post-job-opening/ as well; which link to keep is Lucca's call. Not touching anything." );
	} else {
		$lis_sm_new = preg_replace( lin_mig_rp_sitemap_pattern(), LIN_MIG_RP_SITEMAP_NEW, $lis_sm->post_content, 1 );
		$lis_backup['sitemap'] = array(
			'id'      => (int) $lis_sm->ID,
			'content' => $lis_sm->post_content,
			'new_md5' => md5( $lis_sm_new ),
		);
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "point the Sitemap's (#{$lis_sm->ID}) \"Post a Job\" link at /post-job-opening/; nothing else in it changes." );
	}
}

if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. ' . ( $lis_ready ? 'Run again with "apply".' : 'Fix the warnings above, then run again with "apply".' ) );
	return;
}

/* ------------------------------------------------------------------ */
/* Apply                                                                */
/* ------------------------------------------------------------------ */

update_option( LIN_MIG_RP_BACKUP, $lis_backup, false );

// Redirects first, so no old URL is ever a 404.
update_option( LIN_MIG_RP_REDIRECT, $lis_new_map, true );

kses_remove_filters();
foreach ( $lis_backup['pages'] as $lis_id => $lis_old ) {
	if ( ! wp_trash_post( $lis_id ) ) {
		WP_CLI::error( "WordPress refused to trash #$lis_id. Pages before it are in the trash; run \"rollback apply\"." );
	}
	$lis_now = get_post( $lis_id );
	if ( 'trash' !== $lis_now->post_status || $lis_now->post_content !== $lis_old['row']['post_content'] ) {
		WP_CLI::error( "#$lis_id is not in the trash as it was. Run \"rollback apply\"." );
	}
}

if ( null !== $lis_sm_new ) {
	lin_mig_rp_sitemap_write( $lis_backup['sitemap']['id'], $lis_sm_new );
}

WP_CLI::success(
	'Trashed ' . count( $lis_backup['pages'] ) . ' pages and saved their 301s'
	. ( null !== $lis_sm_new ? '; the Sitemap links to /post-job-opening/' : '' )
	. '. Check: curl -sI ' . home_url( '/services/merchandise/' ) . ' (and the other two) answers 301 with the right Location.'
);
