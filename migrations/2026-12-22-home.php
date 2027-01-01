<?php
/**
 * Move the Home page to the `lin` theme (plan §8, step 1).
 *
 * Replaces the page's own Spectra blocks with core blocks and assigns the
 * templates/home.php template. Same words, same photos, same look.
 *
 * Kept as they are: the shortcodes, the shared testimonial and "questions"
 * blocks (wp_block 4953 and 3266, still Spectra), and the page's seven custom
 * HTML blocks. Those hold the hero, sheet and motion scripts and styles, which
 * find the sections by Spectra's class names, so only the names of the
 * replaced blocks change in them (the list below). The hero photo's smaller
 * copies used to come from the "LIS Hero LCP Fix - CSS Override" snippet,
 * which also goes by the old name; they move into the page's sheet CSS.
 *
 *   wp eval-file 2026-12-22-home.php                    dry run
 *   wp eval-file 2026-12-22-home.php apply
 *   wp eval-file 2026-12-22-home.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words, links,
 * photo descriptions or scripts aren't the ones it expects (someone edited the
 * page), so no edit is overwritten, and the rollback stops if the page was
 * edited after the migration.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip the page's <script> and <style>. The old content and template are kept
 * in an option, plus a revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_HM_BACKUP   = 'lin_mig_2026_12_22_home_before';
const LIN_MIG_HM_TEMPLATE = 'templates/home.php';

$lis_new = <<<'HTML'
{{html:0}}

{{html:1}}

{{html:2}}

<!-- wp:group {"align":"full","className":"lin-home-hero","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"cover","backgroundPosition":"50% 50%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-home-hero"><!-- wp:group {"className":"lin-home-inner"} -->
<div class="wp-block-group lin-home-inner">{{html:3}}

<!-- wp:paragraph {"className":"lin-home-hero__desc"} -->
<p class="lin-home-hero__desc">Your Guide to Community, Culture, and Connection.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/services/local-directory/">Local Directory</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/services/event-calendar/">Event Calendar</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

{{html:4}}

<!-- wp:group {"align":"full","className":"lin-home-services"} -->
<div class="wp-block-group alignfull lin-home-services"><!-- wp:group {"className":"lin-home-inner"} -->
<div class="wp-block-group lin-home-inner"><!-- wp:group {"className":"lin-home-services__head"} -->
<div class="wp-block-group lin-home-services__head"><!-- wp:heading {"className":"lin-home-services__title"} -->
<h2 class="wp-block-heading lin-home-services__title">our services</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lin-home-services__lead"} -->
<p class="lin-home-services__lead">search. find. done.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-home-cards"} -->
<div class="wp-block-group lin-home-cards"><!-- wp:group {"className":"lin-home-card"} -->
<div class="wp-block-group lin-home-card"><!-- wp:image {"id":4168,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-diego-ortiz-72152225-16243157-1024x683.jpg" alt="Welder grinding steel in a workshop as sparks fly" class="wp-image-4168" title="pexels diego ortiz 72152225 16243157"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Local Directory</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Explore and connect with the best Sandpoint has to offer. Find new favorites and support the heart of our community.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/local-directory/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-home-card"} -->
<div class="wp-block-group lin-home-card"><!-- wp:image {"id":4124,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/dexp-2024-01-20-224618.531-576x1024.jpg" alt="Panida Theater marquee lit up at night with a crowd outside" class="wp-image-4124" title="dexp 2024 01 20 224618.531"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Event Calendar</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Find things to do around Sandpoint! Browse concerts, markets, classes, family activities, outdoor meetups, and more.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/event-calendar/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-home-card"} -->
<div class="wp-block-group lin-home-card"><!-- wp:image {"id":5284,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/07/bdbarber-1024x768.jpg" alt="Barbers and customers inside a classic downtown Sandpoint barbershop" class="wp-image-5284" title="B&amp;D Barber"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Jobs</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Find local jobs and odd jobs, see who is available for work, or post an opening for free.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/jobs/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

{{html:5}}

<!-- wp:shortcode -->
[lis_verified_band]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-home-vendors"} -->
<div class="wp-block-group alignfull lin-home-vendors"><!-- wp:group {"className":"lin-home-inner"} -->
<div class="wp-block-group lin-home-inner"><!-- wp:shortcode -->
[lis_preferred_vendor_heading]
<!-- /wp:shortcode -->

<!-- wp:group {"className":"lin-home-vendors__logos"} -->
<div class="wp-block-group lin-home-vendors__logos"><!-- wp:shortcode -->
[lis_preferred_vendor_ticker style="logos"]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:block {"ref":4953} /-->

<!-- wp:group {"align":"full","className":"lin-home-about"} -->
<div class="wp-block-group alignfull lin-home-about"><!-- wp:group {"className":"lin-home-inner"} -->
<div class="wp-block-group lin-home-inner"><!-- wp:group {"className":"lin-home-about__copy"} -->
<div class="wp-block-group lin-home-about__copy"><!-- wp:heading {"level":3,"className":"lin-home-about__kicker"} -->
<h3 class="wp-block-heading lin-home-about__kicker">About Us</h3>
<!-- /wp:heading -->

<!-- wp:heading {"level":3,"className":"lin-home-about__title"} -->
<h3 class="wp-block-heading lin-home-about__title">A resource dedicated to celebrating the people, places, and stories that make Sandpoint unique.</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lin-home-about__text"} -->
<p class="lin-home-about__text">Originally created over a decade ago by Chad Inman, our mission remains to connect residents and visitors alike with everything that shapes life in this beautiful corner of Idaho. From local businesses and events to history and lifestyle, we strive to provide an authentic, engaging, and up-to-date perspective on what it means to live, work, and play in Sandpoint.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/about/">Find Out More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:image {"id":9591,"sizeSlug":"full","linkDestination":"none","className":"lin-home-about__photo"} -->
<figure class="wp-block-image size-full lin-home-about__photo"><img src="{{home}}/wp-content/uploads/2026/11/lis-img4315-1000.webp" alt="Hazy sunset over the lake from a sandy beach, with sailboats moored at the marina" class="wp-image-9591" title="img 4315"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-home-brief"} -->
<div class="wp-block-group alignfull lin-home-brief"><!-- wp:group {"className":"lin-home-inner"} -->
<div class="wp-block-group lin-home-inner">{{html:6}}</div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:block {"ref":3266} /-->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

// The smaller hero photos, ahead of the page's own rule for sharp screens.
$lis_photo = <<<'CSS'
/* Smaller copies of the hero photo. The block itself has the 1600 px one. */
@media (max-width:1200px){.wp-block-group.lin-home-hero{background-image:url(/wp-content/uploads/2025/08/Guardians-at-sunset-1536x1024.jpg)!important}}
@media (max-width:768px){.wp-block-group.lin-home-hero{background-image:url(/wp-content/uploads/2025/08/Guardians-at-sunset-768x512.jpg)!important}}
@media (min-width:768px) and (min-resolution:1.5dppx){.wp-block-group.lin-home-hero
CSS;

// New names in the custom HTML blocks: block => ( old, new, how often it occurs ).
$lis_names = array(
	0 => array(
		array( '.wp-block-uagb-container.uagb-block-494c42c4', '.wp-block-group.lin-home-hero', 5 ),
		array( ".uagb-block-494c42c4 .uagb-block-4d3d728f img{width:min(470px,74vw) !important;height:auto !important;}\n", '', 1 ),
		array( '.uagb-block-494c42c4 .uagb-ifb-desc', '.lin-home-hero .lin-home-hero__desc', 5 ),
		array( '.uagb-block-494c42c4 > .uagb-container-inner-blocks-wrap', '.lin-home-hero > .lin-home-inner', 9 ),
		array( ':scope > .uagb-container-inner-blocks-wrap', ':scope > .lin-home-inner', 1 ),
		array( '.uagb-block-494c42c4', '.lin-home-hero', 20 ),
		array( '.uagb-block-5fcee4f8 .uagb-block-2b5f3149 .uagb-heading-text', '.lin-home-services .lin-home-services__head .lin-home-services__title', 1 ),
		array( '.uagb-block-5fcee4f8 .uagb-block-2b5f3149 .uagb-desc-text', '.lin-home-services .lin-home-services__head .lin-home-services__lead', 2 ),
		array( '.uagb-block-4a8e1942 .wp-block-uagb-container', '.lin-home-cards .lin-home-card', 3 ),
		array( '.uagb-block-4a8e1942 .wp-block-uagb-image', '.lin-home-cards .wp-block-image', 1 ),
		array( '.uagb-block-4a8e1942 .uagb-buttons-repeater,.uagb-block-4a8e1942 .uagb-button__link', '.lin-home-cards .wp-block-button__link', 1 ),
		array( '.uagb-block-4a8e1942 .wp-block-uagb-buttons', '.lin-home-cards .wp-block-buttons', 1 ),
		array( ".uagb-block-4a8e1942 .uagb-buttons__wrap{padding:0 !important;margin:0 !important;justify-content:flex-start !important;}\n", '', 1 ),
		array( ".uagb-block-4a8e1942 .uagb-button__wrapper{margin:0 !important;}\n", '', 1 ),
		array( '.uagb-block-4a8e1942 .uagb-buttons-repeater:hover svg', '.lin-home-cards .wp-block-button__link:hover::after', 1 ),
		array( '.uagb-block-4a8e1942 .uagb-buttons-repeater svg', '.lin-home-cards .wp-block-button__link::after', 1 ),
		array( '.uagb-block-4a8e1942 .uagb-buttons-repeater', '.lin-home-cards .wp-block-button__link', 2 ),
		array( '.uagb-block-yiexwzil', '.lin-home-vendors', 1 ),
		array( '.uagb-block-0186287e', '.lin-home-about', 1 ),
		array( '.uagb-block-03550eeb', '.lin-home-about__copy', 2 ),
		array( '.uagb-block-vga4ome8 > .uagb-container-inner-blocks-wrap', '.lin-home-brief > .lin-home-inner', 2 ),
		array( '.uagb-block-vga4ome8', '.lin-home-brief', 17 ),
	),
	1 => array(
		array( '@media (min-width:768px) and (min-resolution:1.5dppx){.wp-block-uagb-container.uagb-block-494c42c4', $lis_photo, 1 ),
		array( '.uagb-block-494c42c4', '.lin-home-hero', 2 ),
		array( '.uagb-block-5fcee4f8 .uagb-block-2b5f3149 .uagb-heading-text', '.lin-home-services .lin-home-services__head .lin-home-services__title', 1 ),
		array( '.uagb-block-5fcee4f8 .uagb-block-2b5f3149 .uagb-desc-text', '.lin-home-services .lin-home-services__head .lin-home-services__lead', 1 ),
		array( '.uagb-block-5fcee4f8', '.lin-home-services', 1 ),
	),
	2 => array(
		array( '.uagb-block-494c42c4>.uagb-container-inner-blocks-wrap', '.lin-home-hero>.lin-home-inner', 11 ),
		array( '.uagb-block-494c42c4', '.lin-home-hero', 1 ),
		array( '.uagb-block-4a8e1942 .wp-block-uagb-image figure,.uagb-block-37933192 figure', '.lin-home-cards .wp-block-image,.lin-home-about__photo', 1 ),
		array( '\'.uagb-block-2b5f3149\'', '\'.lin-home-services__head\'', 1 ),
		array( '.uagb-block-4a8e1942 > .wp-block-uagb-container', '.lin-home-cards > .lin-home-card', 1 ),
		array( '.uagb-block-4a8e1942 .wp-block-uagb-image img', '.lin-home-cards .wp-block-image img', 1 ),
		array( '.uagb-block-yiexwzil', '.lin-home-vendors', 2 ),
		array( '.uagb-block-03550eeb .uagb-ifb-title-prefix', '.lin-home-about__copy .lin-home-about__kicker', 1 ),
		array( '.uagb-block-03550eeb .uagb-ifb-title', '.lin-home-about__copy .lin-home-about__title', 1 ),
		array( '.uagb-block-03550eeb .uagb-ifb-desc', '.lin-home-about__copy .lin-home-about__text', 1 ),
		array( '.uagb-block-03550eeb .uagb-ifb-button-wrapper', '.lin-home-about__copy .wp-block-buttons', 1 ),
		array( '\'.uagb-block-37933192 figure\'', '\'.lin-home-about__photo\'', 1 ),
		array( '.uagb-block-37933192 img', '.lin-home-about__photo img', 1 ),
	),
	5 => array(
		array( '.wp-block-uagb-container:has(', '.lin-home-cards:has(', 1 ),
	),
);

/** The words a visitor reads, without markup, scripts, styles or spacing. */
function lin_mig_hm_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<(script|style)\b.*?</\1>#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_hm_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Photo descriptions on the page, in order. */
function lin_mig_hm_alts( $html ) {
	preg_match_all( '#<img\s[^>]*alt="([^"]*)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = 'page' === get_option( 'show_on_front' ) ? get_post( (int) get_option( 'page_on_front' ) ) : null;
if ( ! $lis_page || 'page' !== $lis_page->post_type ) {
	WP_CLI::error( 'This site has no front page set.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Home page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_hm_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_HM_BACKUP );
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
	lin_mig_hm_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_HM_BACKUP );
	WP_CLI::success( 'The old Home page is back.' );
	return;
}

if ( LIN_MIG_HM_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_HM_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_HM_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_HM_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}

// Carry the custom HTML blocks over, with the new names.
preg_match_all( '#<!-- wp:html -->.*?<!-- /wp:html -->#s', $lis_old, $lis_html );
$lis_html = $lis_html[0];
if ( 7 !== count( $lis_html ) ) {
	WP_CLI::error( 'Expected 7 custom HTML blocks on the page, found ' . count( $lis_html ) . '. Not touching it.' );
}
foreach ( $lis_names as $lis_i => $lis_list ) {
	foreach ( $lis_list as $lis_name ) {
		$lis_found = substr_count( $lis_html[ $lis_i ], $lis_name[0] );
		if ( $lis_found !== $lis_name[2] ) {
			WP_CLI::error( 'Custom HTML block ' . ( $lis_i + 1 ) . ' has "' . trim( $lis_name[0] ) . '" ' . $lis_found . ' times, expected ' . $lis_name[2] . ': someone edited it. Not touching it.' );
		}
		$lis_html[ $lis_i ] = str_replace( $lis_name[0], $lis_name[1], $lis_html[ $lis_i ] );
	}
}
foreach ( $lis_html as $lis_i => $lis_block ) {
	$lis_new = str_replace( '{{html:' . $lis_i . '}}', $lis_block, $lis_new );
}

if ( lin_mig_hm_words( $lis_old ) !== lin_mig_hm_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_hm_links( $lis_old ) !== lin_mig_hm_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( lin_mig_hm_alts( $lis_old ) !== lin_mig_hm_alts( $lis_new ) ) {
	WP_CLI::error( 'The page\'s photo descriptions differ from this script\'s. Not touching it.' );
}
foreach ( array( 4953, 3266 ) as $lis_ref ) {
	if ( substr_count( $lis_old, '<!-- wp:block {"ref":' . $lis_ref . '} /-->' ) !== 1 || 'wp_block' !== get_post_type( $lis_ref ) ) {
		WP_CLI::error( 'Shared block ' . $lis_ref . ' is not where it was. Not touching anything.' );
	}
}
foreach ( array( 4168, 4124, 5284, 9591 ) as $lis_photo_id ) {
	if ( ! wp_attachment_is_image( $lis_photo_id ) ) {
		WP_CLI::error( 'Photo ' . $lis_photo_id . ' is not in this site\'s media library. Not touching anything.' );
	}
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_hm_words( $lis_new ) ) . ') and same ' . count( lin_mig_hm_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the page\'s own Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_HM_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_HM_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_hm_write( $lis_id, $lis_new, LIN_MIG_HM_TEMPLATE );
WP_CLI::success( 'Home uses lin now. Load / once, then compare it with the baseline.' );
