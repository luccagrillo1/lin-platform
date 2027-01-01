<?php
/**
 * Search descriptions for three sales pages that have none (SEO audit
 * 2026-12-23, F3). Each page's content is one of our shortcodes, so SEOPress
 * finds no text to build a description from, and the page has no meta or
 * og:description. This sets the page's SEOPress description
 * (`_seopress_titles_desc`); SEOPress builds og:description from it.
 *
 *   /sponsor/                                      [lis_sponsor_offer]
 *   /services/local-directory/list-your-business/  [lis_list_your_business]
 *   /services/local-directory/get-verified/        [lis_get_verified]
 *
 * The text is drafted from each page's own copy (the shortcode's headline and
 * lines). Not here: /services/merchandise/ (empty, and removed with a 301 by
 * 2026-12-23-remove-pages.php).
 *
 *   wp eval-file 2026-12-23-page-descriptions.php                    dry run
 *   wp eval-file 2026-12-23-page-descriptions.php apply
 *   wp eval-file 2026-12-23-page-descriptions.php rollback [apply]   takes them off again
 *
 * Pages are found by path (IDs differ between copies). All three are checked
 * before any is written. It stops if a page isn't published or doesn't hold its
 * shortcode. A page that already has a description is left alone (reported).
 * Before writing, what each page had is saved in option
 * lin_mig_2026_12_23_page_descriptions_before (the backup the rollback reads);
 * the rollback only takes off a description that is still the one written
 * here. Only `apply` writes; the dry run reads only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_PD_BACKUP = 'lin_mig_2026_12_23_page_descriptions_before';
const LIN_MIG_PD_KEY    = '_seopress_titles_desc';

// Path => the shortcode it must hold, and its description (≤ 160 characters).
$lis_pages = array(
	'sponsor'                                     => array( 'lis_sponsor_offer', "Sponsor a page on Living in Sandpoint and put your business in front of everyone checking what's on and who's hiring in Sandpoint, Idaho." ),
	'services/local-directory/list-your-business' => array( 'lis_list_your_business', 'Verified is free, visibility is extra. Every real local business can get verified and a card in the Living in Sandpoint directory. Paid plans reach more people.' ),
	'services/local-directory/get-verified'       => array( 'lis_get_verified', "Get your Sandpoint business verified on Living in Sandpoint. It's free: fill this in and watch your directory card take shape." ),
);

WP_CLI::log( 'Site: ' . home_url() );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_PD_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		if ( ! get_post( $lis_id ) ) {
			WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
		}
		$lis_now = (string) get_post_meta( $lis_id, LIN_MIG_PD_KEY, true );
		if ( $lis_now !== $lis_old['new'] ) {
			WP_CLI::error( "Page #$lis_id's description was changed after the migration (\"$lis_now\"). Not touching anything." );
		}
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "take the description off #$lis_id" . ( $lis_old['had'] ? ' and put back "' . $lis_old['old'] . '"' : '' ) . '.' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		if ( $lis_old['had'] ) {
			update_post_meta( $lis_id, LIN_MIG_PD_KEY, $lis_old['old'] );
		} else {
			delete_post_meta( $lis_id, LIN_MIG_PD_KEY );
		}
		clean_post_cache( $lis_id );
	}
	delete_option( LIN_MIG_PD_BACKUP );
	WP_CLI::success( 'The descriptions are off again.' );
	return;
}

if ( get_option( LIN_MIG_PD_BACKUP ) ) {
	WP_CLI::error( 'This migration already ran here (option ' . LIN_MIG_PD_BACKUP . ' exists). Roll it back first to run it again.' );
}

// Check every page before writing any.
$lis_todo = array();
foreach ( $lis_pages as $lis_path => $lis_shape ) {
	list( $lis_code, $lis_desc ) = $lis_shape;
	if ( mb_strlen( $lis_desc ) > 160 ) {
		WP_CLI::error( "The description for /$lis_path/ is over 160 characters." );
	}
	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page || 'publish' !== $lis_page->post_status ) {
		WP_CLI::error( "No published page at /$lis_path/. Not touching anything." );
	}
	if ( ! has_shortcode( $lis_page->post_content, $lis_code ) ) {
		WP_CLI::error( "/$lis_path/ doesn't hold [$lis_code]. Not touching anything." );
	}
	$lis_had = metadata_exists( 'post', $lis_page->ID, LIN_MIG_PD_KEY );
	$lis_old = (string) get_post_meta( $lis_page->ID, LIN_MIG_PD_KEY, true );
	if ( '' !== trim( $lis_old ) ) {
		WP_CLI::log( "/$lis_path/ (#{$lis_page->ID}) already has a description, left alone: \"$lis_old\"" );
		continue;
	}
	$lis_todo[ $lis_page->ID ] = array( 'path' => $lis_path, 'had' => $lis_had, 'old' => $lis_old, 'new' => $lis_desc );
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "set /$lis_path/ (#{$lis_page->ID}) to \"$lis_desc\"" );
}

if ( ! $lis_todo ) {
	WP_CLI::success( 'Nothing to do.' );
	return;
}
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option( LIN_MIG_PD_BACKUP, $lis_todo, false );
foreach ( $lis_todo as $lis_id => $lis_row ) {
	update_post_meta( $lis_id, LIN_MIG_PD_KEY, $lis_row['new'] );
	clean_post_cache( $lis_id );
}
WP_CLI::success( count( $lis_todo ) . ' description(s) set. Roll back with "rollback apply".' );
