<?php
/**
 * Move the Real Estate page to the `lin` theme.
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/real-estate.php template. Same words, same photos, same look.
 * The hero photo was a CSS background; it is an image now, so phones get a
 * smaller file.
 *
 *   wp eval-file 2026-12-22-real-estate.php                    dry run
 *   wp eval-file 2026-12-22-real-estate.php apply
 *   wp eval-file 2026-12-22-real-estate.php rollback [apply]   puts the old page back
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

const LIN_MIG_RE_BACKUP   = 'lin_mig_2026_12_22_real_estate_before';
const LIN_MIG_RE_TEMPLATE = 'templates/real-estate.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-re-hero"} -->
<div class="wp-block-group alignfull lin-re-hero"><!-- wp:html -->
<img class="wp-image-4315" src="{{home}}/wp-content/uploads/2025/09/pexels-wmbjacobs-28964486.jpg" alt="" aria-hidden="true" width="4633" height="3148" fetchpriority="high" loading="eager" decoding="sync">
<!-- /wp:html -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">real estate</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-re-expert"} -->
<div class="wp-block-group alignfull lin-re-expert"><!-- wp:group {"className":"lin-re-inner"} -->
<div class="wp-block-group lin-re-inner"><!-- wp:group {"className":"lin-re-expert__text"} -->
<div class="wp-block-group lin-re-expert__text"><!-- wp:paragraph {"className":"lin-re-expert__label"} -->
<p class="lin-re-expert__label">LOCAL EXPERT</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">Sandpoint real estate isn’t simple… but it doesn’t have to be complicated.</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>That’s why Living in Sandpoint partners with Steve Holly, a licensed broker based right here in Sandpoint with 15 years of full-time experience.<br>Whether it’s a lakefront residence, an in-town home, rural acreage, buildable land, or a condo near the Schweitzer lifts, Steve knows the quirks of this market and how to help buyers and sellers make confident decisions.<br>Whether you’re ready to move, just exploring options, or simply curious about what’s available, Steve is here as your local real estate guide.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-re-buttons"} -->
<div class="wp-block-buttons lin-re-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/local-expert-steve-holly/">Meet Our Real Estate Expert</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:image {"id":3941,"sizeSlug":"full","linkDestination":"none","className":"lin-re-expert__photo"} -->
<figure class="wp-block-image size-full lin-re-expert__photo"><img src="{{home}}/wp-content/uploads/2025/08/steve-holly.jpeg" alt="steve holly" class="wp-image-3941" title="steve holly"/><figcaption class="wp-element-caption">Steve Holly</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-re-listings"} -->
<div class="wp-block-group alignfull lin-re-listings"><!-- wp:group {"className":"lin-re-inner"} -->
<div class="wp-block-group lin-re-inner"><!-- wp:group {"className":"lin-re-head"} -->
<div class="wp-block-group lin-re-head"><!-- wp:heading -->
<h2 class="wp-block-heading">real estate in sandpoint</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Discover homes for rent or sale by owner, all in one place. Whether you're buying, selling, or renting, find your perfect fit in North Idaho.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-re-cards"} -->
<div class="wp-block-group lin-re-cards"><!-- wp:group {"className":"lin-re-card lin-re-card--rent"} -->
<div class="wp-block-group lin-re-card lin-re-card--rent"><!-- wp:image {"id":4350,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-ivan-samkov-8962254-1024x683.jpg" alt="pexels ivan samkov 8962254" class="wp-image-4350" title="pexels ivan samkov 8962254"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><strong>For <em>Rent</em> by Owner</strong></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Browse rental listings in and around Sandpoint. From cozy apartments to family homes, find your next place to live.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-re-buttons"} -->
<div class="wp-block-buttons lin-re-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/for-rent/">View Rental Listings</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-re-card lin-re-card--sale"} -->
<div class="wp-block-group lin-re-card lin-re-card--sale"><!-- wp:image {"id":4353,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-thirdman-8469940-1024x683.jpg" alt="pexels thirdman 8469940" class="wp-image-4353" title="pexels thirdman 8469940"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><strong>For <em>Sale</em> by Owner</strong></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Skip the middleman, connect directly with homeowners and explore local properties listed without an agent.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-re-buttons"} -->
<div class="wp-block-buttons lin-re-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/for-sale/">View Sale Listings</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-re-band","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"400% auto","backgroundPosition":"38% 16%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-re-band"><!-- wp:group {"className":"lin-re-inner"} -->
<div class="wp-block-group lin-re-inner"><!-- wp:heading -->
<h2 class="wp-block-heading">Have a listing?</h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"lin-re-band__text"} -->
<div class="wp-block-group lin-re-band__text"><!-- wp:paragraph -->
<p>No agent? No problem. Post your listing and connect directly with local buyers. Sell faster, stress less.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-re-buttons"} -->
<div class="wp-block-buttons lin-re-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/list-a-property/?type=rent">Rental Listing</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/list-a-property/?type=sale">Sale Listing</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_re_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_re_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'services/real-estate', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/real-estate/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Real Estate page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_re_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_RE_BACKUP );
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
	lin_mig_re_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_RE_BACKUP );
	WP_CLI::success( 'The old Real Estate page is back.' );
	return;
}

if ( LIN_MIG_RE_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_RE_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_RE_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_RE_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_re_words( $lis_old ) !== lin_mig_re_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_re_links( $lis_old ) !== lin_mig_re_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
preg_match_all( '#wp-image-(\d+)#', $lis_new, $lis_photos );
foreach ( $lis_photos[1] as $lis_photo ) {
	if ( ! wp_attachment_is_image( (int) $lis_photo ) ) {
		WP_CLI::error( 'Photo #' . $lis_photo . ' is not in this site\'s media library. Not touching anything.' );
	}
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_re_words( $lis_new ) ) . ') and same ' . count( lin_mig_re_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_RE_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_RE_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_re_write( $lis_id, $lis_new, LIN_MIG_RE_TEMPLATE );
WP_CLI::success( 'Real Estate uses lin now. Load /services/real-estate/ once, then compare it with the baseline.' );
