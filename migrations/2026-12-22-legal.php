<?php
/**
 * Move the Legal page to the `lin` theme (plan §8).
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/legal.php template. Same words, same links, same look.
 * The five policy pages it links to are not part of this script.
 *
 *   wp eval-file 2026-12-22-legal.php                    dry run
 *   wp eval-file 2026-12-22-legal.php apply
 *   wp eval-file 2026-12-22-legal.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words differ
 * from the ones below (someone edited the page), so no edit is overwritten,
 * and the rollback stops if the page was edited after the migration.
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

const LIN_MIG_LE_BACKUP   = 'lin_mig_2026_12_22_legal_before';
const LIN_MIG_LE_TEMPLATE = 'templates/legal.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-legal-intro"} -->
<div class="wp-block-group alignfull lin-legal-intro"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Legal</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Transparency lives here. Learn what we collect, why we use it, how we protect it, and how to handle data requests and account closure.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-legal-list"} -->
<div class="wp-block-group alignfull lin-legal-list"><!-- wp:group {"className":"lin-legal-inner"} -->
<div class="wp-block-group lin-legal-inner"><!-- wp:group {"className":"lin-legal-item"} -->
<div class="wp-block-group lin-legal-item"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><a href="{{home}}/legal/terms-of-service/">Terms of Service</a></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The rules of using our product, rights, and limits.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-legal-item"} -->
<div class="wp-block-group lin-legal-item"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><a href="{{home}}/legal/privacy-policy/">Privacy Policy</a></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>What we collect, why, and how we protect it.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-legal-item"} -->
<div class="wp-block-group lin-legal-item"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><a href="{{home}}/legal/data-deletion-instructions/">Data Deletion Instructions</a></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Delete your account and see what data is removed.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-legal-item"} -->
<div class="wp-block-group lin-legal-item"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><a href="{{home}}/legal/refund-policy/">Refund Policy</a></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Read our refund policy.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-legal-item"} -->
<div class="wp-block-group lin-legal-item"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><a href="{{home}}/legal/security/">Security</a></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>How we protect your information and how to report a security issue.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_le_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_le_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'legal', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /legal/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Legal page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_le_write( $id, $content, $template ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	update_post_meta( $id, '_wp_page_template', $template );
	delete_post_meta( $id, '_uag_page_assets' );
	delete_post_meta( $id, '_uag_css_file_name' );
	update_option( '__uagb_asset_version', time() );
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( 'The saved page differs from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_LE_BACKUP );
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
	lin_mig_le_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_LE_BACKUP );
	WP_CLI::success( 'The old Legal page is back.' );
	return;
}

if ( LIN_MIG_LE_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_LE_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_LE_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_LE_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( 8 !== substr_count( $lis_old, '<!-- wp:uagb/' ) ) {
	WP_CLI::error( 'The page is not the Spectra version this script expects. Not touching it.' );
}
if ( lin_mig_le_words( $lis_old ) !== lin_mig_le_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_le_links( $lis_old ) !== lin_mig_le_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_le_words( $lis_new ) ) . ') and same ' . count( lin_mig_le_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_LE_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_LE_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_le_write( $lis_id, $lis_new, LIN_MIG_LE_TEMPLATE );
WP_CLI::success( 'Legal uses lin now. Load /legal/ once, then compare it with the baseline.' );
