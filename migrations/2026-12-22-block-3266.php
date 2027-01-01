<?php
/**
 * Move the shared "contact" band (wp_block 3266) from Spectra to core blocks.
 *
 * Two pages show this block: Services (2963) and Home (8708). They keep their
 * reference to it, so this one change moves the band on both. Same words, same
 * link, same photo, same look.
 *
 * Home's custom HTML blocks style the band and animate it, and they find it by
 * Spectra's block IDs (05a4a518, 9a97965e). So this script also renames those
 * selectors in Home's content (the list below; nothing else on Home changes),
 * the same way 2026-12-22-home.php did for the page's own blocks. It also moves
 * Home's smaller WebP copies of the photo into Home's CSS: they came from the
 * "LIS audit batch 3" snippet (#68), which goes by the old ID too.
 *
 * Elsewhere the look came from Spectra plus three parts of the "LIS Page Skin
 * v1.1" snippet (#44: "Questions glass v1", the glass rim, "Questions text
 * v1"). Those rules stop matching here and live on in block-3266.css. Neither
 * snippet is touched; their rules for the old IDs just stop matching.
 *
 *   wp eval-file 2026-12-22-block-3266.php                    dry run
 *   wp eval-file 2026-12-22-block-3266.php apply
 *   wp eval-file 2026-12-22-block-3266.php rollback [apply]   puts the old band and Home CSS back
 *
 * Needs 2026-12-22-activate-lin first, and lin_shared_blocks_style() in the
 * theme (inc/shared-blocks.php): that is what loads assets/css/block-3266.css on
 * every page that shows the block. Without it the band would be plain text on a
 * photo, so "apply" stops. It also stops if the block's words or link differ
 * from the ones below, or if Home's CSS doesn't hold each old name exactly as
 * often as expected (someone edited it). The rollback stops if the block or
 * Home was edited after the migration.
 *
 * Run it after 2026-12-22-home.php, and roll back in the reverse order: Home's
 * own rollback refuses once this script has changed Home.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip Home's <script> and <style>. The old content of both is kept in an
 * option, plus a revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_B3266_BACKUP = 'lin_mig_2026_12_22_block_3266_before';
const LIN_MIG_B3266_BLOCK  = 3266;
const LIN_MIG_B3266_PAGES  = array( 2963, 8708 );
const LIN_MIG_B3266_HOME   = 8708;
const LIN_MIG_B3266_PHOTOS = array( 3342, 9587, 9588 );

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-contact-cta","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2025/07/dclassic-2024-10-23-181214.960.jpg","id":3342,"source":"file","title":"dclassic 2024 10 23 181214.960"},"backgroundPosition":"100% 0%","backgroundSize":"auto","backgroundRepeat":"no-repeat"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull lin-contact-cta"><!-- wp:group {"className":"lin-contact-cta__inner","layout":{"type":"default"}} -->
<div class="wp-block-group lin-contact-cta__inner"><!-- wp:group {"className":"lin-contact-cta__box","layout":{"type":"default"}} -->
<div class="wp-block-group lin-contact-cta__box"><!-- wp:heading {"className":"lin-contact-cta__title"} -->
<h2 class="wp-block-heading lin-contact-cta__title">QUESTIONS?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lin-contact-cta__text"} -->
<p class="lin-contact-cta__text">We're here to help. Let’s chat Sandpoint!</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-contact-cta__buttons"} -->
<div class="wp-block-buttons lin-contact-cta__buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/contact/">Let's Talk</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

// The smaller photos on Home, moved from snippet #68 (front page only, same sizes and breakpoint).
$lis_webp = "/* Questions: same glass treatment as hero */\n"
	. "/* Smaller WebP copies of the band's photo (were in the \"LIS audit batch 3\" snippet). */\n"
	. ".wp-block-group.lin-contact-cta{background-image:url(/wp-content/uploads/2026/11/lis-dclassic-1600.webp)!important}\n"
	. '@media (max-width:768px){.wp-block-group.lin-contact-cta{background-image:url(/wp-content/uploads/2026/11/lis-dclassic-900.webp)!important}}';

// New names in Home's custom HTML blocks, in this order: ( old, new, how often it occurs ).
$lis_names = array(
	array( '.uagb-block-05a4a518 .uagb-block-9a97965e', '.lin-contact-cta .lin-contact-cta__box', 3 ),
	array( '.uagb-block-9a97965e .uagb-ifb-content > *', '.lin-contact-cta__box > *', 1 ),
	array( ".uagb-block-9a97965e .uagb-infobox-margin-wrapper{padding:0 !important;margin:0 !important;}\n", '', 1 ),
	array( '.uagb-block-9a97965e .uagb-ifb-title', '.lin-contact-cta__box .lin-contact-cta__title', 2 ),
	array( '.uagb-block-9a97965e .uagb-ifb-desc', '.lin-contact-cta__box .lin-contact-cta__text', 2 ),
	array( '.uagb-block-9a97965e', '.lin-contact-cta__box', 4 ),
	array( '.uagb-block-05a4a518', '.lin-contact-cta', 3 ),
	array( '.entry-content .uagb-ifb-desc{', '.entry-content .uagb-ifb-desc,.entry-content .lin-contact-cta__text{', 1 ),
	array( '/* Questions: same glass treatment as hero */', $lis_webp, 1 ),
);

/** The words a visitor reads, without markup, scripts, styles or spacing. */
function lin_mig_b3266_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<(script|style)\b.*?</\1>#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links, in order. */
function lin_mig_b3266_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Content outside <style> and <script>: must stay byte for byte the same on Home. */
function lin_mig_b3266_outside_code( $html ) {
	return preg_replace( '#<(script|style)\b.*?</\1>#s', '', $html );
}

/** Published pages that show the block, lowest ID first. */
function lin_mig_b3266_pages() {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type <> 'revision' AND ( post_content LIKE %s OR post_content LIKE %s ) ORDER BY ID",
				'%<!-- wp:block {"ref":' . LIN_MIG_B3266_BLOCK . '}%',
				'%<!-- wp:block {"ref":' . LIN_MIG_B3266_BLOCK . ',%'
			)
		)
	);
}

/** Write the block and Home, then have Spectra rebuild the CSS of every page that shows the block. */
function lin_mig_b3266_write( $block, $home ) {
	global $wpdb;
	foreach ( array( LIN_MIG_B3266_BLOCK => $block, LIN_MIG_B3266_HOME => $home ) as $id => $content ) {
		wp_save_post_revision( $id );
		if ( false === $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) ) ) {
			WP_CLI::error( 'The database refused the write to #' . $id . '. Check both posts, then run "rollback apply".' );
		}
	}
	foreach ( array_merge( array( LIN_MIG_B3266_BLOCK ), lin_mig_b3266_pages() ) as $id ) {
		delete_post_meta( $id, '_uag_page_assets' );
		delete_post_meta( $id, '_uag_css_file_name' );
		delete_post_meta( $id, '_uag_js_file_name' );
		clean_post_cache( $id );
	}
	update_option( '__uagb_asset_version', time() );
	if ( get_post( LIN_MIG_B3266_BLOCK )->post_content !== $block || get_post( LIN_MIG_B3266_HOME )->post_content !== $home ) {
		WP_CLI::error( 'What was saved differs from what was written. Run "rollback apply".' );
	}
}

$lis_block = get_post( LIN_MIG_B3266_BLOCK );
if ( ! $lis_block || 'wp_block' !== $lis_block->post_type ) {
	WP_CLI::error( 'No shared block #' . LIN_MIG_B3266_BLOCK . ' on this site.' );
}
$lis_home = get_post( LIN_MIG_B3266_HOME );
if ( ! $lis_home || 'page' !== $lis_home->post_type || (int) get_option( 'page_on_front' ) !== LIN_MIG_B3266_HOME ) {
	WP_CLI::error( 'Page #' . LIN_MIG_B3266_HOME . ' is not this site\'s front page.' );
}
$lis_old      = $lis_block->post_content;
$lis_home_old = $lis_home->post_content;
WP_CLI::log( 'Site: ' . home_url() . '. Shared block #' . LIN_MIG_B3266_BLOCK . ' "' . $lis_block->post_title . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks. Shown on: ' . implode( ', ', lin_mig_b3266_pages() ) . '. Home #' . LIN_MIG_B3266_HOME . ', ' . strlen( $lis_home_old ) . ' bytes, template "' . ( get_page_template_slug( LIN_MIG_B3266_HOME ) ? get_page_template_slug( LIN_MIG_B3266_HOME ) : 'default' ) . '".' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_B3266_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	if ( md5( $lis_old ) !== $lis_before['new_md5'] ) {
		WP_CLI::error( 'The block was edited after the migration. Rolling back would drop that edit, so not touching anything.' );
	}
	if ( md5( $lis_home_old ) !== $lis_before['home_new_md5'] ) {
		WP_CLI::error( 'Home was edited after the migration. Rolling back would drop that edit, so not touching anything.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'put back the old band (' . strlen( $lis_before['content'] ) . ' bytes) and Home\'s old CSS (' . strlen( $lis_before['home'] ) . ' bytes).' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_b3266_write( $lis_before['content'], $lis_before['home'] );
	delete_option( LIN_MIG_B3266_BACKUP );
	WP_CLI::success( 'The old band and Home\'s old CSS are back.' );
	return;
}

if ( $lis_old === $lis_new ) {
	WP_CLI::log( 'Already done: the band is core blocks.' );
	return;
}
$lis_ready = 'lin' === get_stylesheet() && function_exists( 'lin_shared_blocks_style' ) && file_exists( get_stylesheet_directory() . '/assets/css/block-3266.css' );
if ( ! $lis_ready ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active, or it does not load block-3266.css (lin_shared_blocks_style). Deploy that first.' );
	}
	WP_CLI::warning( 'The lin theme is not active, or it does not load block-3266.css yet, so "apply" would stop here.' );
}
if ( lin_mig_b3266_pages() !== LIN_MIG_B3266_PAGES ) {
	WP_CLI::error( 'The block is shown on other pages than expected (' . implode( ', ', LIN_MIG_B3266_PAGES ) . '). Check those pages first.' );
}
foreach ( LIN_MIG_B3266_PHOTOS as $lis_photo ) {
	if ( ! wp_attachment_is_image( $lis_photo ) ) {
		WP_CLI::error( 'Photo ' . $lis_photo . ' is not in this site\'s media library. Not touching anything.' );
	}
}
if ( false === strpos( $lis_old, '"id":3342,' ) ) {
	WP_CLI::error( 'The block no longer uses photo 3342. Not touching it.' );
}
if ( lin_mig_b3266_words( $lis_old ) !== lin_mig_b3266_words( $lis_new ) ) {
	WP_CLI::error( 'The band\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_b3266_links( $lis_old ) !== lin_mig_b3266_links( $lis_new ) ) {
	WP_CLI::error( 'The band\'s link differs from this script\'s. Not touching it.' );
}

// Home: the new names.
$lis_home_new = $lis_home_old;
foreach ( $lis_names as $lis_name ) {
	$lis_found = substr_count( $lis_home_new, $lis_name[0] );
	if ( $lis_found !== $lis_name[2] ) {
		WP_CLI::error( 'Home has "' . trim( $lis_name[0] ) . '" ' . $lis_found . ' times, expected ' . $lis_name[2] . ': someone edited it. Not touching anything.' );
	}
	$lis_home_new = str_replace( $lis_name[0], $lis_name[1], $lis_home_new );
}
if ( false !== strpos( $lis_home_new, '05a4a518' ) || false !== strpos( $lis_home_new, '9a97965e' ) ) {
	WP_CLI::error( 'Home still names the old block after the renames. Not touching anything.' );
}
if ( lin_mig_b3266_outside_code( $lis_home_old ) !== lin_mig_b3266_outside_code( $lis_home_new ) ) {
	WP_CLI::error( 'The renames would change Home outside its <style> and <script>. Not touching anything.' );
}

WP_CLI::log( 'Same words (' . str_word_count( lin_mig_b3266_words( $lis_new ) ) . ') and same ' . count( lin_mig_b3266_links( $lis_new ) ) . ' link in both versions of the band. Home changes only inside <style> and <script> (' . count( $lis_names ) . ' renames).' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and rename them in Home\'s CSS and motion script (' . strlen( $lis_home_old ) . ' to ' . strlen( $lis_home_new ) . ' bytes).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_B3266_BACKUP,
	array(
		'content'      => $lis_old,
		'new_md5'      => md5( $lis_new ),
		'home'         => $lis_home_old,
		'home_new_md5' => md5( $lis_home_new ),
	),
	false
);
lin_mig_b3266_write( $lis_new, $lis_home_new );
WP_CLI::success( 'The contact band is core blocks now. Load Home and Services once, then compare.' );
