<?php
/**
 * Move the Services page to the `lin` theme (plan §8, step 1).
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/services.php template. Same words, same photos, same look.
 * The shared "questions" block at the bottom (wp_block 3266) stays as it is.
 * The three cards that are switched off in the editor (real estate, creative
 * studio, job listings) stay in the page and stay switched off.
 *
 *   wp eval-file 2026-12-22-services.php                    dry run
 *   wp eval-file 2026-12-22-services.php apply
 *   wp eval-file 2026-12-22-services.php rollback [apply]   puts the old page back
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

const LIN_MIG_SV_BACKUP   = 'lin_mig_2026_12_22_services_before';
const LIN_MIG_SV_TEMPLATE = 'templates/services.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-services-explore"} -->
<div class="wp-block-group alignfull lin-services-explore"><!-- wp:group {"className":"lin-services-inner"} -->
<div class="wp-block-group lin-services-inner"><!-- wp:group {"className":"lin-services-intro"} -->
<div class="wp-block-group lin-services-intro"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Explore Living in Sandpoint</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Our services are designed to strengthen community ties, support local business, and highlight the best of Sandpoint.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-cards"} -->
<div class="wp-block-group lin-services-cards"><!-- wp:group {"className":"lin-services-card"} -->
<div class="wp-block-group lin-services-card"><!-- wp:image {"id":4168,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-diego-ortiz-72152225-16243157-1024x683.jpg" alt="pexels diego ortiz 72152225 16243157" class="wp-image-4168" title="pexels diego ortiz 72152225 16243157"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Local Directory</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Find the right person for the right job</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/local-directory/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-card"} -->
<div class="wp-block-group lin-services-card"><!-- wp:image {"id":4124,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/dexp-2024-01-20-224618.531-576x1024.jpg" alt="dexp 2024 01 20 224618.531" class="wp-image-4124" title="dexp 2024 01 20 224618.531"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Event Calendar</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The Sandpoint scene</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/event-calendar/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-card lin-services-card--soon"} -->
<div class="wp-block-group lin-services-card lin-services-card--soon"><!-- wp:image {"id":3337,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/07/IMG_1881-1024x768.png" alt="img 1881" class="wp-image-3337" title="img 1881"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">More services<br>coming soon...</h3>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-card","metadata":{"blockVisibility":false}} -->
<div class="wp-block-group lin-services-card"><!-- wp:image {"id":4315,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-wmbjacobs-28964486-1024x696.jpg" alt="pexels wmbjacobs 28964486" class="wp-image-4315" title="pexels wmbjacobs 28964486"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">real estate</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>buy-sell-rent</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/real-estate/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-card","metadata":{"blockVisibility":false}} -->
<div class="wp-block-group lin-services-card"><!-- wp:image {"id":4173,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-brunomassao-2095594-683x1024.jpg" alt="pexels brunomassao 2095594" class="wp-image-4173" title="pexels brunomassao 2095594"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">creative studio</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>create and collaborate</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/creative-studio/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-services-card","metadata":{"blockVisibility":false}} -->
<div class="wp-block-group lin-services-card"><!-- wp:image {"id":4187,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/09/pexels-photo-5230933-5230933-edited-1024x1024.jpg" alt="A gardener in casual attire transporting potted plants with a trolley in an outdoor nursery." class="wp-image-4187" title="pexels photo 5230933 5230933"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">job listings</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>local jobs and gigs</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/rental-listings/">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-services-join","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"400% auto","backgroundPosition":"38% 16%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-services-join"><!-- wp:group {"className":"lin-services-inner"} -->
<div class="wp-block-group lin-services-inner"><!-- wp:heading -->
<h2 class="wp-block-heading">Join as a Local Contributor</h2>
<!-- /wp:heading -->

<!-- wp:group -->
<div class="wp-block-group"><!-- wp:paragraph -->
<p>Are you a business owner, event organizer, real estate agent, community builder? Join us in shaping the future.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/services/local-directory/add-listing/">Join Local Directory</a></div>
<!-- /wp:button -->

<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/services/event-calendar/submit-an-event/">Submit an Event</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:block {"ref":3266} /-->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_sv_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Media-library ids of the photos, in order. */
function lin_mig_sv_images( $html ) {
	preg_match_all( '#class="(?:uag|wp)-image-(\d+)"#', $html, $m );
	return $m[1];
}

/** Links on the page, in order. */
function lin_mig_sv_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'services', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Services page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_sv_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_SV_BACKUP );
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
	lin_mig_sv_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_SV_BACKUP );
	WP_CLI::success( 'The old Services page is back.' );
	return;
}

if ( LIN_MIG_SV_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_SV_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_SV_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_SV_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_sv_words( $lis_old ) !== lin_mig_sv_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_sv_links( $lis_old ) !== lin_mig_sv_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( lin_mig_sv_images( $lis_old ) !== lin_mig_sv_images( $lis_new ) ) {
	WP_CLI::error( 'The page\'s photos differ from this script\'s. Not touching it.' );
}
// Same words either way, so check it separately: someone may have switched a card on.
if ( 3 !== substr_count( $lis_old, '"blockVisibility":false' ) ) {
	WP_CLI::error( 'The page no longer has exactly three switched-off cards. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:block {"ref":3266} /-->' ) !== 1 || 'wp_block' !== get_post_type( 3266 ) ) {
	WP_CLI::error( 'The shared "questions" block is not where it was. Not touching anything.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_sv_words( $lis_new ) ) . ') and same ' . count( lin_mig_sv_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_SV_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_SV_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_sv_write( $lis_id, $lis_new, LIN_MIG_SV_TEMPLATE );
WP_CLI::success( 'Services uses lin now. Load /services/ once, then compare it with the baseline.' );
