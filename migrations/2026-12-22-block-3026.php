<?php
/**
 * Move the shared "questions" band (wp_block 3026) from Spectra to core blocks.
 *
 * Two pages show this block: About (1324) and Creative Studio (3682). They keep
 * their reference to it, so this one change moves the band on both. Same words,
 * same link, same photo, same look. About stops loading Spectra after this: the
 * band was the last Spectra block it showed.
 *
 *   wp eval-file 2026-12-22-block-3026.php                    dry run
 *   wp eval-file 2026-12-22-block-3026.php apply
 *   wp eval-file 2026-12-22-block-3026.php rollback [apply]   puts the old band back
 *
 * Needs 2026-12-22-activate-lin first, and lin_shared_blocks_style() in the
 * theme (inc/shared-blocks.php): that is what loads assets/css/block-3026.css on
 * every page that shows the block. Without it the band would be plain text on
 * a photo, so "apply" stops. It also stops if the block's words or link differ
 * from the ones below (someone edited it), and the rollback stops if the block
 * was edited after the migration.
 *
 * The look used to come from Spectra plus three parts of the "LIS Page Skin
 * v1.1" snippet (#44: "Questions glass v1", the glass rim, "Questions text v1"),
 * all tied to Spectra's block IDs 05a4a518 and 9a97965e. Those rules stop
 * matching here and live on in block-3026.css. The snippet itself isn't touched.
 *
 * One visible change: the old "Let's Talk" button had onclick="return false;",
 * so on About and Creative Studio it did nothing. The new one opens /contact/.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip markup. The old content is kept in an option, plus a revision. Only
 * `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_B3026_BACKUP = 'lin_mig_2026_12_22_block_3026_before';
const LIN_MIG_B3026_BLOCK  = 3026;
const LIN_MIG_B3026_PAGES  = array( 1324, 3682 );
const LIN_MIG_B3026_PHOTO  = 207;

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-questions","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2021/11/footer-hero-big.jpg","id":207,"source":"file","title":"footer-hero-big"},"backgroundPosition":"50% 100%","backgroundSize":"cover","backgroundRepeat":"no-repeat"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull lin-questions"><!-- wp:group {"className":"lin-questions__inner","layout":{"type":"default"}} -->
<div class="wp-block-group lin-questions__inner"><!-- wp:group {"className":"lin-questions__box","layout":{"type":"default"}} -->
<div class="wp-block-group lin-questions__box"><!-- wp:heading {"className":"lin-questions__title"} -->
<h2 class="wp-block-heading lin-questions__title">QUESTIONS?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lin-questions__text"} -->
<p class="lin-questions__text">We're here to help. Let’s chat Sandpoint!</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"lin-questions__buttons"} -->
<div class="wp-block-buttons lin-questions__buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{{home}}/contact/">Let's Talk</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_b3026_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links in the block, in order. */
function lin_mig_b3026_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

/** Published pages that show the block, lowest ID first. */
function lin_mig_b3026_pages() {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type <> 'revision' AND ( post_content LIKE %s OR post_content LIKE %s ) ORDER BY ID",
				'%<!-- wp:block {"ref":' . LIN_MIG_B3026_BLOCK . '}%',
				'%<!-- wp:block {"ref":' . LIN_MIG_B3026_BLOCK . ',%'
			)
		)
	);
}

/** Write the block, then have Spectra rebuild the CSS of every page that shows it. */
function lin_mig_b3026_write( $content ) {
	global $wpdb;
	wp_save_post_revision( LIN_MIG_B3026_BLOCK );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => LIN_MIG_B3026_BLOCK ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	foreach ( array_merge( array( LIN_MIG_B3026_BLOCK ), lin_mig_b3026_pages() ) as $id ) {
		delete_post_meta( $id, '_uag_page_assets' );
		delete_post_meta( $id, '_uag_css_file_name' );
		delete_post_meta( $id, '_uag_js_file_name' );
		clean_post_cache( $id );
	}
	update_option( '__uagb_asset_version', time() );
	if ( get_post( LIN_MIG_B3026_BLOCK )->post_content !== $content ) {
		WP_CLI::error( 'The saved block differs from what was written. Run "rollback apply".' );
	}
}

$lis_block = get_post( LIN_MIG_B3026_BLOCK );
if ( ! $lis_block || 'wp_block' !== $lis_block->post_type ) {
	WP_CLI::error( 'No shared block #' . LIN_MIG_B3026_BLOCK . ' on this site.' );
}
$lis_old = $lis_block->post_content;
WP_CLI::log( 'Site: ' . home_url() . '. Shared block #' . LIN_MIG_B3026_BLOCK . ' "' . $lis_block->post_title . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks. Shown on: ' . implode( ', ', lin_mig_b3026_pages() ) . '.' );

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_B3026_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	if ( md5( $lis_old ) !== $lis_before['new_md5'] ) {
		WP_CLI::error( 'The block was edited after the migration. Rolling back would drop that edit, so not touching it.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'put back the old band (' . strlen( $lis_before['content'] ) . ' bytes).' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_b3026_write( $lis_before['content'] );
	delete_option( LIN_MIG_B3026_BACKUP );
	WP_CLI::success( 'The old band is back.' );
	return;
}

if ( $lis_old === $lis_new ) {
	WP_CLI::log( 'Already done: the band is core blocks.' );
	return;
}
$lis_ready = 'lin' === get_stylesheet() && function_exists( 'lin_shared_blocks_style' ) && file_exists( get_stylesheet_directory() . '/assets/css/block-3026.css' );
if ( ! $lis_ready ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active, or it does not load block-3026.css (lin_shared_blocks_style). Deploy that first.' );
	}
	WP_CLI::warning( 'The lin theme is not active, or it does not load block-3026.css yet, so "apply" would stop here.' );
}
if ( lin_mig_b3026_pages() !== LIN_MIG_B3026_PAGES ) {
	WP_CLI::error( 'The block is shown on other pages than expected (' . implode( ', ', LIN_MIG_B3026_PAGES ) . '). Check those pages first.' );
}
if ( ! wp_attachment_is_image( LIN_MIG_B3026_PHOTO ) || false === strpos( $lis_old, '"id":' . LIN_MIG_B3026_PHOTO . ',' ) ) {
	WP_CLI::error( 'Photo ' . LIN_MIG_B3026_PHOTO . ' is not in the media library, or the block no longer uses it. Not touching it.' );
}
if ( lin_mig_b3026_words( $lis_old ) !== lin_mig_b3026_words( $lis_new ) ) {
	WP_CLI::error( 'The band\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_b3026_links( $lis_old ) !== lin_mig_b3026_links( $lis_new ) ) {
	WP_CLI::error( 'The band\'s link differs from this script\'s. Not touching it.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_b3026_words( $lis_new ) ) . ') and same ' . count( lin_mig_b3026_links( $lis_new ) ) . ' link in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes).' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_B3026_BACKUP,
	array(
		'content' => $lis_old,
		'new_md5' => md5( $lis_new ),
	),
	false
);
lin_mig_b3026_write( $lis_new );
WP_CLI::success( 'The questions band is core blocks now. Load About and Creative Studio once, then compare.' );
