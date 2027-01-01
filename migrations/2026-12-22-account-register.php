<?php
/**
 * Move /account/register/ to the `lin` theme (plan §8).
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/account-register.php template. Same words, same links, same look.
 * Forms, shortcodes and shared blocks stay exactly as they are.
 *
 *   wp eval-file 2026-12-22-account-register.php                    dry run
 *   wp eval-file 2026-12-22-account-register.php apply
 *   wp eval-file 2026-12-22-account-register.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words, links,
 * shortcodes or shared blocks differ from the ones below (someone edited the
 * page), so no edit is overwritten, and the rollback stops if the page was
 * edited after the migration.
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

const LIN_MIG_ACRE_BACKUP   = 'lin_mig_2026_12_22_account_register_before';
const LIN_MIG_ACRE_TEMPLATE = 'templates/account-register.php';

$lis_new = <<<'HTML'
<!-- wp:group {"className":"lin-account-card-head"} -->
<div class="wp-block-group lin-account-card-head"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Register</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>New here? Create an account to unlock the full experience and start exploring.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-account-card-body"} -->
<div class="wp-block-group lin-account-card-body"><!-- wp:shortcode -->
[wpum_register]
<!-- /wp:shortcode -->

<!-- wp:paragraph -->
<p>By creating an account, you agree to our <a href="{{home}}/legal/terms-of-service/">Terms of Service</a> and <a href="{{home}}/legal/privacy-policy/">Privacy Policy</a> and confirm you are 18 or older.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_acre_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_acre_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Shortcodes, plugin blocks and shared blocks, in order. */
function lin_mig_acre_plugins( $html ) {
	preg_match_all( '#\[[a-z_]+[^\]]*\]|<!-- wp:(?:block|wpum/)[^>]*/-->#', $html, $m );
	return $m[0];
}

$lis_page = get_page_by_path( 'account/register', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /account/register/.' );
}
if ( 4370 !== $lis_page->ID ) {
	WP_CLI::error( 'The page is #' . $lis_page->ID . ', not #4370: styles and settings on this site point at 4370.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. /account/register/ page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_acre_write( $id, $content, $template ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	update_post_meta( $id, '_wp_page_template', $template );
	delete_post_meta( $id, '_uag_page_assets' );
	delete_post_meta( $id, '_uag_css_file_name' );
	delete_post_meta( $id, '_uag_js_file_name' );
	update_option( '__uagb_asset_version', time() );
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( 'The saved page differs from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_ACRE_BACKUP );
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
	lin_mig_acre_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_ACRE_BACKUP );
	WP_CLI::success( 'The old /account/register/ page is back.' );
	return;
}

if ( LIN_MIG_ACRE_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_ACRE_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_ACRE_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_ACRE_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_acre_words( $lis_old ) !== lin_mig_acre_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_acre_links( $lis_old ) !== lin_mig_acre_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( lin_mig_acre_plugins( $lis_old ) !== lin_mig_acre_plugins( $lis_new ) ) {
	WP_CLI::error( 'The page\'s shortcodes or shared blocks differ from this script\'s. Not touching it.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_acre_words( $lis_new ) ) . ') and same ' . count( lin_mig_acre_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_ACRE_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_ACRE_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_acre_write( $lis_id, $lis_new, LIN_MIG_ACRE_TEMPLATE );
WP_CLI::success( '/account/register/ uses lin now. Load it once, then compare it with the baseline.' );
