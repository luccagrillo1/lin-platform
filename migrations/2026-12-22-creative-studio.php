<?php
/**
 * Move the Creative Studio page to the `lin` theme (plan §8).
 *
 * Replaces the page's Spectra blocks and its one Kadence block with core blocks
 * and assigns the templates/creative-studio.php template. Same words, same photo,
 * same look. The project form (SureForms 3694) and the shared "questions" block
 * at the bottom (wp_block 3026, used by other pages too) stay as they are.
 *
 *   wp eval-file 2026-12-22-creative-studio.php                    dry run
 *   wp eval-file 2026-12-22-creative-studio.php apply
 *   wp eval-file 2026-12-22-creative-studio.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words or links
 * differ from the ones below (someone edited the page), so no edit is
 * overwritten, and the rollback stops if the page was edited after the migration.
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

const LIN_MIG_CS_BACKUP   = 'lin_mig_2026_12_22_creative_studio_before';
const LIN_MIG_CS_TEMPLATE = 'templates/creative-studio.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-creative-studio-hero","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2025/09/pexels-brunomassao-2095594.jpg","id":4173,"source":"file","title":"pexels-brunomassao-2095594"},"backgroundSize":"cover","backgroundPosition":"50% 50%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-creative-studio-hero"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">creative studio</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-creative-studio-services"} -->
<div class="wp-block-group alignfull lin-creative-studio-services"><!-- wp:group {"className":"lin-creative-studio-intro"} -->
<div class="wp-block-group lin-creative-studio-intro"><!-- wp:paragraph {"className":"lin-creative-studio-eyebrow"} -->
<p class="lin-creative-studio-eyebrow">MEDIA SERVICES</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Elevate your brand</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-creative-studio-services__list"} -->
<div class="wp-block-group lin-creative-studio-services__list"><!-- wp:group {"className":"lin-creative-studio-service"} -->
<div class="wp-block-group lin-creative-studio-service"><!-- wp:paragraph {"className":"lin-creative-studio-service__number"} -->
<p class="lin-creative-studio-service__number">01</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Video Production</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Services include brand features, promotional campaigns, event highlights, and social-ready clips, crafted to capture attention, build connection, and deliver lasting impact.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-creative-studio-service"} -->
<div class="wp-block-group lin-creative-studio-service"><!-- wp:paragraph {"className":"lin-creative-studio-service__number"} -->
<p class="lin-creative-studio-service__number">02</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Web Design</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Custom, mobile-optimized websites that reflect brand identity, engage visitors, and support business goals, each designed for seamless navigation and user experience.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-creative-studio-service"} -->
<div class="wp-block-group lin-creative-studio-service"><!-- wp:paragraph {"className":"lin-creative-studio-service__number"} -->
<p class="lin-creative-studio-service__number">03</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Graphic Design</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>From social media ads to eye-catching signs for your business, we design modern visuals that stand out, communicate clearly, and leave a lasting impression.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-creative-studio-form","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|80","right":"var:preset|spacing|80"},"margin":{"top":"0","bottom":"0"},"blockGap":"0"}},"layout":{"type":"constrained","contentSize":"","wideSize":""}} -->
<div class="wp-block-group lin-creative-studio-form" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--80);padding-right:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--80)"><!-- wp:group {"className":"lin-creative-studio-form__head"} -->
<div class="wp-block-group lin-creative-studio-form__head"><!-- wp:heading -->
<h2 class="wp-block-heading">Start a Project</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Media services tailored for businesses in Sandpoint.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:srfm/form {"id":3694} /--></div>
<!-- /wp:group -->

<!-- wp:block {"ref":3026} /-->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_cs_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_cs_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'services/creative-studio', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/creative-studio/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Creative Studio page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_cs_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_CS_BACKUP );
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
	lin_mig_cs_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_CS_BACKUP );
	WP_CLI::success( 'The old Creative Studio page is back.' );
	return;
}

if ( LIN_MIG_CS_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_CS_TEMPLATE . '.' );
	return;
}
if ( '' !== $lis_template && 'default' !== $lis_template ) {
	WP_CLI::error( 'The page uses another template (' . $lis_template . '). Not touching it.' );
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_CS_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_CS_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_cs_words( $lis_old ) !== lin_mig_cs_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_cs_links( $lis_old ) !== lin_mig_cs_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:uagb/' ) !== 7 || substr_count( $lis_old, '<!-- wp:kadence/' ) !== 1 ) {
	WP_CLI::error( 'The page is not built the way this script expects. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:srfm/form {"id":3694} /-->' ) !== 1 || 'sureforms_form' !== get_post_type( 3694 ) ) {
	WP_CLI::error( 'The project form is not where it was. Not touching anything.' );
}
if ( substr_count( $lis_old, '<!-- wp:block {"ref":3026} /-->' ) !== 1 || 'wp_block' !== get_post_type( 3026 ) ) {
	WP_CLI::error( 'The shared "questions" block is not where it was. Not touching anything.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_cs_words( $lis_new ) ) . ') and same ' . count( lin_mig_cs_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra and Kadence blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_CS_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_CS_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_cs_write( $lis_id, $lis_new, LIN_MIG_CS_TEMPLATE );
WP_CLI::success( 'Creative Studio uses lin now. Load /services/creative-studio/ once, then compare it with the baseline.' );
