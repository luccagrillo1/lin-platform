<?php
/**
 * CSS for shared (synced) blocks rebuilt from Spectra.
 *
 * A shared block can sit on any page, also pages still on Astra's template, so
 * its CSS can't ride on a page template. Each one gets assets/css/block-<id>.css,
 * loaded on every singular page whose content shows that block. The CSS only
 * styles the block's own lin-* classes, so it does nothing until the block's
 * migration (migrations/2026-12-22-block-<id>.php) swaps its Spectra markup.
 *
 * The account tabs (4439) predate this file and load from inc/templates.php.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared block IDs that have a block-<id>.css.
 *
 * 3026 "questions" (About, Creative Studio), 3266 "contact" (Home, Services).
 *
 * @return int[]
 */
function lin_shared_blocks() {
	return array( 3026, 3266 );
}

/**
 * Load block-<id>.css for each shared block the current page shows.
 */
function lin_shared_blocks_style() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_post( get_queried_object_id() );
	if ( ! $post || false === strpos( $post->post_content, '<!-- wp:block {"ref":' ) ) {
		return;
	}
	foreach ( lin_shared_blocks() as $ref ) {
		$file = '/assets/css/block-' . $ref . '.css';
		if ( ! preg_match( '/<!-- wp:block \{"ref":' . $ref . '[,}]/', $post->post_content ) || ! file_exists( get_stylesheet_directory() . $file ) ) {
			continue;
		}
		// Versioned by content: the CDN keeps old copies of an unchanged address.
		wp_enqueue_style(
			'lin-block-' . $ref,
			get_stylesheet_directory_uri() . $file,
			array(),
			substr( md5_file( get_stylesheet_directory() . $file ), 0, 10 )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'lin_shared_blocks_style', 30 );
