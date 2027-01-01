<?php
/**
 * Move the simple pages without builder blocks to the `lin` theme (plan §8):
 * Terms of Service, Privacy Policy, Security, Refund Policy, Data Deletion
 * Instructions, Sitemap and Vendor Showcase.
 *
 * Assigns templates/page-plain.php to each. The pages keep their own content
 * (classic text, core blocks, the vendor shortcode), so nothing a visitor reads
 * changes. One content change: the Sitemap's HTML block uses Astra's
 * `--ast-global-color-0` for its link hover, which goes when Astra goes, so it
 * is replaced by the color Astra gives that variable on this site.
 *
 * Merchandise (3298), Post a Job (3653) and Single Event (5784) are not here:
 * they wait for Lucca's decision.
 *
 *   wp eval-file 2026-12-22-plain-pages.php                    dry run
 *   wp eval-file 2026-12-22-plain-pages.php apply
 *   wp eval-file 2026-12-22-plain-pages.php rollback [apply]   puts the old templates (and Sitemap) back
 *
 * Needs 2026-12-22-activate-lin first. Pages are found by path (IDs differ
 * between copies). All seven are checked before any is written. It stops if a
 * page has a template, builder blocks or other content than expected. The
 * rollback stops if the Sitemap was edited after the migration.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip the Sitemap's <style>. The old templates and the old Sitemap content
 * are kept in an option, plus a Sitemap revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_PP_BACKUP   = 'lin_mig_2026_12_22_plain_pages_before';
const LIN_MIG_PP_TEMPLATE = 'templates/page-plain.php';
const LIN_MIG_PP_VAR      = 'var(--ast-global-color-0, #0073aa)';

// Path => what the content must be: classic (no blocks), blocks (core only), sitemap, shortcode.
$lis_pages = array(
	'legal/terms-of-service'                  => 'classic',
	'legal/privacy-policy'                    => 'classic',
	'legal/security'                          => 'classic',
	'legal/refund-policy'                     => 'classic',
	'legal/data-deletion-instructions'        => 'blocks',
	'sitemap'                                 => 'sitemap',
	'services/local-directory/vendor-showcase' => 'shortcode',
);

/** The words a visitor reads, without markup, CSS or spacing. */
function lin_mig_pp_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<style\b.*?</style>#is', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_pp_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Set or clear the page template, the way it was stored. */
function lin_mig_pp_template( $id, $template, $had_meta ) {
	if ( $had_meta ) {
		update_post_meta( $id, '_wp_page_template', $template );
	} else {
		delete_post_meta( $id, '_wp_page_template' );
	}
	clean_post_cache( $id );
}

/** Write the Sitemap's content, then have Spectra rebuild this page's CSS. */
function lin_mig_pp_content( $id, $content ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( "The database refused the write to page #$id. Run \"rollback apply\"." );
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
	$lis_before = get_option( LIN_MIG_PP_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		$lis_page = get_post( $lis_id );
		if ( ! $lis_page ) {
			WP_CLI::error( "Page #$lis_id is gone. Not touching anything." );
		}
		if ( isset( $lis_old['content'] ) && $lis_page->post_content !== $lis_old['content'] && md5( $lis_page->post_content ) !== $lis_old['new_md5'] ) {
			WP_CLI::error( "Page #$lis_id was edited after the migration. Rolling back would drop that edit, so not touching anything." );
		}
		$lis_now = (string) get_post_meta( $lis_id, '_wp_page_template', true );
		if ( LIN_MIG_PP_TEMPLATE !== $lis_now && $lis_old['template'] !== $lis_now ) {
			WP_CLI::error( "Page #$lis_id now uses template \"$lis_now\", set after the migration. Not touching anything." );
		}
		WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . "put back #$lis_id's template (\"" . ( $lis_old['had_meta'] ? $lis_old['template'] : 'none' ) . '")' . ( isset( $lis_old['content'] ) ? ' and old content (' . strlen( $lis_old['content'] ) . ' bytes)' : '' ) . '.' );
	}
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	foreach ( $lis_before as $lis_id => $lis_old ) {
		if ( isset( $lis_old['content'] ) && get_post( $lis_id )->post_content !== $lis_old['content'] ) {
			lin_mig_pp_content( $lis_id, $lis_old['content'] );
		}
		lin_mig_pp_template( $lis_id, $lis_old['template'], $lis_old['had_meta'] );
	}
	delete_option( LIN_MIG_PP_BACKUP );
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
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_PP_TEMPLATE ) ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'lin/' . LIN_MIG_PP_TEMPLATE . ' is not on this site. Deploy the theme first.' );
	}
	WP_CLI::warning( 'lin/' . LIN_MIG_PP_TEMPLATE . ' is not on this site yet, so "apply" would stop here. Checking the pages anyway.' );
	$lis_ready = false;
}

// The color Astra prints for --ast-global-color-0 on this site.
$lis_settings = get_option( 'astra-settings' );
$lis_color    = $lis_settings['global-color-palette']['palette'][0] ?? '';
if ( ! preg_match( '/^#[0-9A-Fa-f]{6}$/', (string) $lis_color ) ) {
	WP_CLI::error( 'Astra\'s first palette color is not set here, so the Sitemap\'s link color is unknown. Not touching anything.' );
}

$lis_backup = array();
$lis_write  = array();
$lis_done   = 0;
foreach ( $lis_pages as $lis_path => $lis_kind ) {
	$lis_page = get_page_by_path( $lis_path, OBJECT, 'page' );
	if ( ! $lis_page || 'publish' !== $lis_page->post_status ) {
		WP_CLI::error( "No published page at /$lis_path/. Not touching anything." );
	}
	$lis_id       = $lis_page->ID;
	$lis_old      = $lis_page->post_content;
	$lis_had_meta = metadata_exists( 'post', $lis_id, '_wp_page_template' );
	$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
	if ( LIN_MIG_PP_TEMPLATE === $lis_template ) {
		++$lis_done;
		WP_CLI::log( "/$lis_path/ (#$lis_id) already uses " . LIN_MIG_PP_TEMPLATE . '.' );
		continue;
	}
	if ( '' !== $lis_template && 'default' !== $lis_template ) {
		WP_CLI::error( "/$lis_path/ uses template \"$lis_template\", not the default. Not touching anything." );
	}

	// No builder blocks or shared blocks anywhere, and the content this script expects.
	$lis_blocks = array_values( array_unique( array_filter( array_column( parse_blocks( $lis_old ), 'blockName' ) ) ) );
	$lis_shape  = array(
		'classic'   => array(),
		'blocks'    => array( 'core/heading', 'core/paragraph', 'core/separator', 'core/list' ),
		'sitemap'   => array( 'core/html' ),
		'shortcode' => array(),
	);
	if ( preg_match( '#<!-- wp:(?!heading|paragraph|separator|list|list-item|html)[a-z]#', $lis_old ) || array_diff( $lis_blocks, $lis_shape[ $lis_kind ] ) || ( 'classic' !== $lis_kind && 'shortcode' !== $lis_kind && ! $lis_blocks ) ) {
		WP_CLI::error( "/$lis_path/ has other blocks than this script expects (" . ( $lis_blocks ? implode( ', ', $lis_blocks ) : 'none' ) . '). Not touching anything.' );
	}
	if ( 'shortcode' === $lis_kind && '[lis_preferred_vendor_directory]' !== trim( $lis_old ) ) {
		WP_CLI::error( "/$lis_path/ is not just [lis_preferred_vendor_directory]. Not touching anything." );
	}

	$lis_new = $lis_old;
	if ( 'sitemap' === $lis_kind ) {
		if ( 1 !== substr_count( $lis_old, LIN_MIG_PP_VAR ) ) {
			WP_CLI::error( "/$lis_path/ does not hold " . LIN_MIG_PP_VAR . ' exactly once. Not touching anything.' );
		}
		$lis_new = str_replace( LIN_MIG_PP_VAR, $lis_color, $lis_old );
	}
	if ( false !== strpos( $lis_new, '--ast-' ) ) {
		WP_CLI::error( "/$lis_path/ still uses an Astra variable (--ast-). Not touching anything." );
	}
	if ( lin_mig_pp_words( $lis_old ) !== lin_mig_pp_words( $lis_new ) || lin_mig_pp_links( $lis_old ) !== lin_mig_pp_links( $lis_new ) ) {
		WP_CLI::error( "/$lis_path/: the words or links would change. Not touching anything." );
	}

	$lis_words = str_word_count( lin_mig_pp_words( do_shortcode( $lis_new ) ) );
	$lis_links = count( lin_mig_pp_links( do_shortcode( $lis_new ) ) );
	WP_CLI::log(
		( $lis_apply ? 'Doing: ' : 'Would: ' ) . "/$lis_path/ (#$lis_id, $lis_kind): template \"" . ( $lis_had_meta ? $lis_template : 'none' ) . '" to ' . LIN_MIG_PP_TEMPLATE
		. ( $lis_new !== $lis_old ? ', and ' . LIN_MIG_PP_VAR . " to $lis_color in its HTML block" : ', content unchanged' )
		. "; same $lis_words words and $lis_links links."
	);

	$lis_backup[ $lis_id ] = array(
		'template' => $lis_template,
		'had_meta' => $lis_had_meta,
	);
	if ( $lis_new !== $lis_old ) {
		$lis_backup[ $lis_id ]['content'] = $lis_old;
		$lis_backup[ $lis_id ]['new_md5'] = md5( $lis_new );
		$lis_write[ $lis_id ]             = $lis_new;
	}
}

if ( count( $lis_pages ) === $lis_done ) {
	WP_CLI::log( 'Already done: all ' . $lis_done . ' pages use ' . LIN_MIG_PP_TEMPLATE . '.' );
	return;
}
if ( $lis_done ) {
	WP_CLI::error( "$lis_done of " . count( $lis_pages ) . ' pages are already moved, the rest are not. Run "rollback apply" first.' );
}
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. ' . ( $lis_ready ? 'Run again with "apply".' : 'Fix the warnings above, then run again with "apply".' ) );
	return;
}

update_option( LIN_MIG_PP_BACKUP, $lis_backup, false );
foreach ( $lis_write as $lis_id => $lis_content ) {
	lin_mig_pp_content( $lis_id, $lis_content );
}
foreach ( array_keys( $lis_backup ) as $lis_id ) {
	lin_mig_pp_template( $lis_id, LIN_MIG_PP_TEMPLATE, true );
}
WP_CLI::success( 'The ' . count( $lis_backup ) . ' plain pages use lin now. Load each once, then compare it with its baseline.' );
