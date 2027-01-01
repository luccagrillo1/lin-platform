<?php
/**
 * Move the Local Expert - Steve Holly page to the `lin` theme.
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/local-expert.php template. Same words, same photos, same look.
 * The two custom HTML blocks (tracked "View All Listings" button, social links)
 * are kept character for character.
 *
 *   wp eval-file 2026-12-22-local-expert.php                    dry run
 *   wp eval-file 2026-12-22-local-expert.php apply
 *   wp eval-file 2026-12-22-local-expert.php rollback [apply]   puts the old page back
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

const LIN_MIG_LE_BACKUP   = 'lin_mig_2026_12_22_local_expert_before';
const LIN_MIG_LE_TEMPLATE = 'templates/local-expert.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-expert-intro"} -->
<div class="wp-block-group alignfull lin-expert-intro"><!-- wp:group {"className":"lin-expert-intro__title"} -->
<div class="wp-block-group lin-expert-intro__title"><!-- wp:paragraph -->
<p>Local Expert</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Real Estate</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p>Sandpoint real estate has its own rhythm, and it pays to work with someone who knows it well.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-expert-bio"} -->
<div class="wp-block-group alignfull lin-expert-bio"><!-- wp:group {"className":"lin-expert-inner"} -->
<div class="wp-block-group lin-expert-inner"><!-- wp:image {"id":4063,"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="{{home}}/wp-content/uploads/2025/08/steve-holly-fishing-2-edited.jpeg" alt="steve holly fishing 2" class="wp-image-4063" title="steve holly fishing 2"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"lin-expert-bio__text"} -->
<div class="wp-block-group lin-expert-bio__text"><!-- wp:heading -->
<h2 class="wp-block-heading">Steve Holly</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Steve Holly is Living in Sandpoint’s local real estate expert. A third-generation Realtor with more than 15 years of full-time experience, he knows what it takes to help clients succeed. Steve combines solid market knowledge with a straightforward, approachable style. Don’t let his relaxed demeanor fool you, he’s a professional who knows how to represent&nbsp;<strong>you</strong>.<br>He advises on residential and luxury homes, lake and resort properties, vacant land, relocations, and off-grid or strategic properties. Clients trust him for clear communication, skilled negotiation, and real-world insight into every purchase or sale. Whether you’re a long-time local or considering a move to the Sandpoint area, you’ll be glad to have Steve on your side.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"0","bottom":"0","left":"0","right":"0"}}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group" style="padding-top:0;padding-right:0;padding-bottom:0;padding-left:0"><!-- wp:html -->
<div class="wp-block-button">
  <a
    id="partner-steveholly"
    class="wp-block-button__link wp-element-button partner-link"
    href="https://sandpt.short.gy/steveholly"
    target="_blank"
    rel="nofollow noopener noreferrer"
    data-partner-id="steveholly"
    data-partner-name="Steve Holly"
    data-partner-type="real_estate"
    onclick="try{
      if(typeof gtag==='function'){
        gtag('event','partner_referral_click',{
          partner_id: this.dataset.partnerId,
          partner_name: this.dataset.partnerName,
          partner_type: this.dataset.partnerType,
          link_url: this.href,
          wp_user_id: (window.WP_USER_ID||''),
          user_email_sha256: (window.WP_EMAIL_SHA||''),
          transport_type: 'beacon'
        });
      }
    }catch(e){}"
  >
    View All Listings
  </a>
</div>
<!-- /wp:html -->

<!-- wp:html -->
<div class="lis-social-links" data-icons="Font Awesome Free 5.15.4 (CC BY 4.0)" style="font-size:25px;overflow:hidden;padding:0"><ul style="display:flex;flex-wrap:wrap;align-items:center;list-style:none;margin:0 -.5em -.5em;padding:0"><li style="margin:0;padding:0 .5em .5em"><a href="https://www.facebook.com/hollyrealestategroup" aria-label="Facebook" style="display:inline-block;border:0;box-shadow:none;text-decoration:none;color:var(--ast-global-color-0)"><span style="display:inline-block;line-height:0;vertical-align:-.125em"><span style="display:flex;align-items:center;justify-content:center;width:1em;height:1em"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" width="0.625em" height="1em" fill="currentColor" aria-hidden="true" focusable="false"><path d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg></span></span></a></li><li style="margin:0;padding:0 .5em .5em"><a href="https://www.linkedin.com/in/stevehollyrealestate/" aria-label="LinkedIn" style="display:inline-block;border:0;box-shadow:none;text-decoration:none;color:var(--ast-global-color-0)"><span style="display:inline-block;line-height:0;vertical-align:-.125em"><span style="display:flex;align-items:center;justify-content:center;width:1em;height:1em"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="0.875em" height="1em" fill="currentColor" aria-hidden="true" focusable="false"><path d="M100.28 448H7.4V148.9h92.88zM53.79 108.1C24.09 108.1 0 83.5 0 53.8a53.79 53.79 0 0 1 107.58 0c0 29.7-24.1 54.3-53.79 54.3zM447.9 448h-92.68V302.4c0-34.7-.7-79.2-48.29-79.2-48.29 0-55.69 37.7-55.69 76.7V448h-92.78V148.9h89.08v40.8h1.3c12.4-23.5 42.69-48.3 87.88-48.3 94 0 111.28 61.9 111.28 142.3V448z"/></svg></span></span></a></li></ul></div>
<!-- /wp:html --></div>
<!-- /wp:group --></div>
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

$lis_page = get_page_by_path( 'services/real-estate/local-expert-steve-holly', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /services/real-estate/local-expert-steve-holly/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. Local Expert page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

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
	WP_CLI::success( 'The old Local Expert page is back.' );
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
if ( lin_mig_le_words( $lis_old ) !== lin_mig_le_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_le_links( $lis_old ) !== lin_mig_le_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
preg_match_all( '#wp-image-(\d+)#', $lis_new, $lis_photos );
foreach ( $lis_photos[1] as $lis_photo ) {
	if ( ! wp_attachment_is_image( (int) $lis_photo ) ) {
		WP_CLI::error( 'Photo #' . $lis_photo . ' is not in this site\'s media library. Not touching anything.' );
	}
}
preg_match_all( '#<!-- wp:html -->.*?<!-- /wp:html -->#s', $lis_new, $lis_html );
foreach ( $lis_html[0] as $lis_block ) {
	if ( substr_count( $lis_old, $lis_block ) !== 1 ) {
		WP_CLI::error( 'The page\'s custom HTML blocks differ from this script\'s. Not touching it.' );
	}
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
WP_CLI::success( 'Local Expert uses lin now. Load the page once, then compare it with the baseline.' );
