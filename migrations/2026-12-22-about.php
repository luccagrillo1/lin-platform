<?php
/**
 * Move the About page to the `lin` theme (plan §8, step 1).
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/about.php template. Same words, same photos, same look.
 * The shared "questions" block at the bottom (wp_block 3026) stays as it is:
 * other pages use it too.
 *
 *   wp eval-file 2026-12-22-about.php                    dry run
 *   wp eval-file 2026-12-22-about.php apply
 *   wp eval-file 2026-12-22-about.php rollback [apply]   puts the old page back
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

const LIN_MIG_AB_BACKUP   = 'lin_mig_2026_12_22_about_before';
const LIN_MIG_AB_TEMPLATE = 'templates/about.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-about-hero"} -->
<div class="wp-block-group alignfull lin-about-hero"><!-- wp:html -->
<picture class="lin-about-hero__photo"><source media="(max-width: 767px)" srcset="{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1000.webp"><img src="{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp" alt="" width="1600" height="1067" fetchpriority="high" loading="eager" decoding="sync"></picture>
<!-- /wp:html -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">about us</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-about-intro"} -->
<div class="wp-block-group alignfull lin-about-intro"><!-- wp:group {"className":"lin-about-inner"} -->
<div class="wp-block-group lin-about-inner"><!-- wp:heading {"className":"lin-about-title"} -->
<h2 class="wp-block-heading lin-about-title">our journey so far</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Living In Sandpoint came from the desire to keep up to date on the happenings and available resources in Sandpoint. The genesis came from a Facebook group in 2015.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-about-story"} -->
<div class="wp-block-group alignfull lin-about-story"><!-- wp:paragraph -->
<p>Living in Sandpoint was created to fill a simple but important need: a reliable, positive space where residents and newcomers alike can find and share what it truly takes to live here.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Life in any community depends on the essentials. A home, a way to earn income, access to quality food and water, and opportunities to connect with others. When those resources are hard to find, it can feel overwhelming. This group exists to make it easier.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>From its humble beginning, Living in Sandpoint has been guided by two principles:</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Highlight the Benefits of Living Here Every post should add value by showing how it benefits people living in Sandpoint and the surrounding area. This helps us keep the group focused, constructive, and genuinely useful.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Be Kind and Courteous Respect and kindness are at the heart of our community. Debate is natural, but it must always be grounded in civility.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>What began as a place to share articles about local restaurants, food producers, and recreational opportunities has grown into a<br>trusted hub for discussion, resources, and connection. Today,<br>thousands of members use Living in Sandpoint to discover what’s happening, support each other, and celebrate everything that makes our community unique.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>To make these connections even stronger, we’ve expanded beyond social media with&nbsp;<strong><em><a href="{{home}}/" target="_blank" rel="noreferrer noopener">{{home}}</a></em></strong>&nbsp;— a dedicated community hub where locals and visitors can find business listings, events, housing, jobs, business solutions and other resources. This ensures that whether you’re on Facebook or not, you have a way to connect with the people, places, and opportunities that make Sandpoint special.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Whether you’re a lifelong local, a recent arrival, or someone considering a move, Living in Sandpoint is here to help you find the information, connections, and encouragement you need to thrive.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-about-band","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2026/11/lis-guardians-sunset-1600.webp","source":"file","title":"lis-guardians-sunset-1600"},"backgroundSize":"400% auto","backgroundPosition":"56% 20%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-about-band"><!-- wp:group {"className":"lin-about-inner"} -->
<div class="wp-block-group lin-about-inner"><!-- wp:group -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Our Mission</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Our mission is to empower everyone in Sandpoint to thrive (personally and professionally) by fostering connections that strengthen our community and enhance the quality of life for all who call Sandpoint home.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Our Values</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>At Living in Sandpoint, we value kindness in every interaction, truthfulness in every connection, and positivity in every experience. Guided by purpose, we strive to build a community that uplifts, informs, and inspires, where meaningful connections help everyone grow and thrive.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-about-team"} -->
<div class="wp-block-group alignfull lin-about-team"><!-- wp:group {"className":"lin-about-inner"} -->
<div class="wp-block-group lin-about-inner"><!-- wp:group {"className":"lin-about-team__head"} -->
<div class="wp-block-group lin-about-team__head"><!-- wp:heading {"className":"lin-about-title"} -->
<h2 class="wp-block-heading lin-about-title">meet our team</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every project starts with people. These are ours.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-about-team__people"} -->
<div class="wp-block-group lin-about-team__people"><!-- wp:group {"className":"lin-about-person"} -->
<div class="wp-block-group lin-about-person"><!-- wp:image {"id":3804,"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="{{home}}/wp-content/uploads/2025/08/chad-e1755789534264-edited.jpg" alt="Chad Inman" class="wp-image-3804"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"lin-about-person__name"} -->
<p class="lin-about-person__name">Chad Inman</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Founder</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-about-person"} -->
<div class="wp-block-group lin-about-person"><!-- wp:image {"id":3803,"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="{{home}}/wp-content/uploads/2025/08/IMG_7147-e1755789110918-edited.jpg" alt="Jill Wuthrich" class="wp-image-3803"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"lin-about-person__name"} -->
<p class="lin-about-person__name">Jill Wuthrich</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Operations Manager</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"lin-about-person"} -->
<div class="wp-block-group lin-about-person"><!-- wp:image {"id":3585,"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="{{home}}/wp-content/uploads/2025/08/farming-really-1024x1024.jpeg" alt="Lucca Grillo" class="wp-image-3585"/></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"className":"lin-about-person__name"} -->
<p class="lin-about-person__name">Lucca Grillo</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Web Designer</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"align":"center","className":"lin-about-more"} -->
<p class="has-text-align-center lin-about-more"><a href="{{home}}/history/">Read our history of Sandpoint.</a></p>
<!-- /wp:paragraph -->

<!-- wp:block {"ref":3026} /-->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_ab_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_ab_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'about', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /about/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. About page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_ab_write( $id, $content, $template ) {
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
	$lis_before = get_option( LIN_MIG_AB_BACKUP );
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
	lin_mig_ab_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_AB_BACKUP );
	WP_CLI::success( 'The old About page is back.' );
	return;
}

if ( LIN_MIG_AB_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_AB_TEMPLATE . '.' );
	return;
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_AB_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_AB_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_ab_words( $lis_old ) !== lin_mig_ab_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_ab_links( $lis_old ) !== lin_mig_ab_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:block {"ref":3026} /-->' ) !== 1 || 'wp_block' !== get_post_type( 3026 ) ) {
	WP_CLI::error( 'The shared "questions" block is not where it was. Not touching anything.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_ab_words( $lis_new ) ) . ') and same ' . count( lin_mig_ab_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_AB_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_AB_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_ab_write( $lis_id, $lis_new, LIN_MIG_AB_TEMPLATE );
WP_CLI::success( 'About uses lin now. Load /about/ once, then compare it with the baseline.' );
