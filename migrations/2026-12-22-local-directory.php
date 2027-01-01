<?php
/**
 * Move the Local Directory page to the `lin` theme (plan §8).
 *
 * Replaces the page's Spectra and Kadence blocks with core blocks and assigns
 * the templates/local-directory.php template. Same words, same look, and every
 * shortcode stays. One shortcode setting changes: the typewriter effect finds
 * the quote by a lin class instead of the Spectra block's.
 *
 *   wp eval-file 2026-12-22-local-directory.php                    dry run
 *   wp eval-file 2026-12-22-local-directory.php apply
 *   wp eval-file 2026-12-22-local-directory.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words, links or
 * shortcodes differ from the ones below (someone edited the page), so no edit
 * is overwritten, and the rollback stops if the page was edited after the
 * migration.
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

const LIN_MIG_LD_BACKUP   = 'lin_mig_2026_12_22_local_directory_before';
const LIN_MIG_LD_TEMPLATE = 'templates/local-directory.php';

$lis_new = <<<'HTML'
<!-- wp:shortcode -->
[lis_directory_home parts="hero,tiles,doors"]
<!-- /wp:shortcode -->

<!-- wp:group {"align":"full","className":"lin-directory-vendors"} -->
<div class="wp-block-group alignfull lin-directory-vendors"><!-- wp:group {"className":"lin-directory-inner"} -->
<div class="wp-block-group lin-directory-inner"><!-- wp:shortcode -->
[lis_preferred_vendor_heading]
<!-- /wp:shortcode -->

<!-- wp:shortcode -->
[lis_preferred_vendor_ticker style="business-cards"]
<!-- /wp:shortcode -->

<!-- wp:spacer {"height":"30px"} -->
<div style="height:30px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[lis_directory_home parts="favourites" typewriter=".lin-directory-quote__text"]
<!-- /wp:shortcode -->

<!-- wp:group {"align":"full","className":"lin-directory-join","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"400% auto","backgroundPosition":"38% 16%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-directory-join"><!-- wp:group {"className":"lin-directory-inner"} -->
<div class="wp-block-group lin-directory-inner"><!-- wp:heading -->
<h2 class="wp-block-heading">Join as a Local Contributor</h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"lin-directory-join__side"} -->
<div class="wp-block-group lin-directory-join__side"><!-- wp:paragraph -->
<p>Are you a business owner, event organizer, real estate agent, community builder? Join us in shaping the future.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/local-directory/add-listing/">Join Local Directory</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-directory-quote"} -->
<div class="wp-block-group alignfull lin-directory-quote"><!-- wp:group {"className":"lin-directory-quote__card"} -->
<div class="wp-block-group lin-directory-quote__card"><!-- wp:heading {"className":"lin-directory-quote__mark"} -->
<h2 class="wp-block-heading lin-directory-quote__mark">“</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3,"className":"lin-directory-quote__text"} -->
<h3 class="wp-block-heading lin-directory-quote__text">As the owner of Talus Rock Retreat, I’ve been so impressed with the reach and effectiveness of Living in Sandpoint. We’ve used them to promote our fabulous Murder Mystery Dinners as well as our private chef services, and the results have been outstanding. Their platform doesn’t just advertise—it connects directly with the Sandpoint community in a way that truly gets the word out.<br>Not only have we seen real engagement and bookings come through their promotions, but I also love how they foster a sense of community while supporting local businesses. For anyone considering advertising, I can say firsthand that Living in Sandpoint is a valuable and effective partner in helping your business thrive.</h3>
<!-- /wp:heading -->

<!-- wp:image {"id":4977,"width":"50px","height":"50px","sizeSlug":"thumbnail","linkDestination":"none"} -->
<figure class="wp-block-image size-thumbnail is-resized"><img src="{{home}}/wp-content/uploads/2025/10/Screenshot-2025-10-23-at-10.45.44-AM-150x150.png?crop=1" alt="" class="wp-image-4977" style="width:50px;height:50px"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"lin-directory-quote__by"} -->
<p class="lin-directory-quote__by"><strong>Heather&nbsp;Pedersen,&nbsp;</strong>Steward of Talus Rock Retreat</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_ld_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_ld_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Shortcodes on the page, in order. */
function lin_mig_ld_shortcodes( $html ) {
	preg_match_all( '#\[lis_[^\]]+\]#', $html, $m );
	return $m[0];
}

$lis_page = get_page_by_path( 'services/local-directory', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/local-directory/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Local Directory page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra and ' . substr_count( $lis_old, '<!-- wp:kadence/' ) . ' Kadence blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_ld_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_LD_BACKUP );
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
	lin_mig_ld_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_LD_BACKUP );
	WP_CLI::success( 'The old Local Directory page is back.' );
	return;
}

if ( LIN_MIG_LD_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_LD_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_LD_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_LD_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
// The one intended change inside a shortcode: which element the typewriter types.
$lis_same = str_replace( '.uagb-block-cdd2b87f .uagb-ifb-title', '.lin-directory-quote__text', $lis_old, $lis_swaps );
if ( 1 !== $lis_swaps ) {
	WP_CLI::error( 'The typewriter setting is not where it was. Not touching anything.' );
}
if ( lin_mig_ld_shortcodes( $lis_same ) !== lin_mig_ld_shortcodes( $lis_new ) ) {
	WP_CLI::error( 'The page\'s shortcodes differ from this script\'s. Not touching it.' );
}
if ( lin_mig_ld_words( $lis_same ) !== lin_mig_ld_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_ld_links( $lis_old ) !== lin_mig_ld_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_ld_words( $lis_new ) ) . ') and same ' . count( lin_mig_ld_links( $lis_new ) ) . ' links and ' . count( lin_mig_ld_shortcodes( $lis_new ) ) . ' shortcodes in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra and Kadence blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_LD_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_LD_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_ld_write( $lis_id, $lis_new, LIN_MIG_LD_TEMPLATE );
WP_CLI::success( 'Local Directory uses lin now. Load /services/local-directory/ once, then compare it with the baseline.' );
