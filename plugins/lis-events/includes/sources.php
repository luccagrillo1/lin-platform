<?php
/**
 * "Source:" lines → a private field (v1.12.0, idea 29).
 *
 * Imported events carry their provenance as a "Source: https://…" line in the
 * description. 1.9.0 hid it on the front end; this moves it out of the
 * description into _lis_source (private, never in REST or on the site), shown
 * and editable in the Admin Notes box.
 *
 * - Every save from now on moves any Source line it finds.
 * - LIS Events → Move Sources runs it once over existing events (any status).
 *   The description is written directly, so "Updated" dates don't change; the
 *   original text is kept in _lis_content_before_source_move for a while.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [ text without Source lines, [ 'Source: …', … ] ]. */
function lis_events_split_source_lines( $content ) {
	$content = (string) $content;
	if ( false === stripos( $content, 'source:' ) ) {
		return [ $content, [] ];
	}
	$plain = wp_strip_all_tags( str_replace( [ '<br>', '<br/>', '<br />', '</p>' ], "\n", $content ) );
	preg_match_all( '/^[ \t]*(Source:.*)$/mi', lis_events_decode_entities( $plain ), $m );
	$sources = array_values( array_filter( array_map( 'trim', $m[1] ) ) );
	if ( ! $sources ) {
		return [ $content, [] ];
	}
	return [ lis_events_strip_source_lines( $content ), $sources ];
}

/** Move one event's Source lines; returns true if anything moved. */
function lis_events_move_sources( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'lis_event' !== $post->post_type ) {
		return false;
	}
	list( $clean, $sources ) = lis_events_split_source_lines( $post->post_content );
	if ( ! $sources || $clean === $post->post_content ) {
		return false;
	}
	$existing = trim( (string) get_post_meta( $post_id, '_lis_source', true ) );
	$lines    = array_unique( array_filter( array_merge( $existing ? preg_split( '/\r?\n/', $existing ) : [], $sources ) ) );
	update_post_meta( $post_id, '_lis_source', implode( "\n", $lines ) );
	if ( ! get_post_meta( $post_id, '_lis_content_before_source_move', true ) ) {
		update_post_meta( $post_id, '_lis_content_before_source_move', wp_slash( $post->post_content ) );
	}
	global $wpdb;
	$wpdb->update( $wpdb->posts, [ 'post_content' => $clean ], [ 'ID' => $post_id ] );
	clean_post_cache( $post_id );
	return true;
}

// Going forward: after every save (late, so meta boxes have written).
add_action( 'save_post_lis_event', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	lis_events_move_sources( $post_id );
}, 50 );

// One-time tool.
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=lis_event', 'Move Source lines', 'Move Sources', 'edit_others_posts', 'lis-events-move-sources', 'lis_events_render_move_sources_page' );
} );

function lis_events_count_source_lines() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'lis_event' AND post_status NOT IN ('auto-draft','inherit') AND post_content LIKE '%source:%'" );
}

function lis_events_render_move_sources_page() {
	$left  = lis_events_count_source_lines();
	$moved = isset( $_GET['lis_moved'] ) ? (int) $_GET['lis_moved'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1>Move Source lines</h1>
		<?php if ( null !== $moved ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( 'Moved Source lines out of %d event descriptions.', $moved ) ); ?></p></div>
		<?php endif; ?>
		<p>Takes each event's &ldquo;Source: &hellip;&rdquo; line out of the description and keeps it in the private Source field (Admin Notes box). Descriptions on the site don&rsquo;t change &mdash; those lines were already hidden there. New saves do this automatically.</p>
		<p><strong><?php echo esc_html( $left ); ?></strong> event<?php echo 1 === $left ? '' : 's'; ?> still have a Source line in the description.</p>
		<?php if ( $left ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lis_events_move_sources">
				<?php wp_nonce_field( 'lis_events_move_sources' ); ?>
				<?php submit_button( 'Move them now', 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_lis_events_move_sources', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'lis_events_move_sources' );
	global $wpdb;
	$ids   = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'lis_event' AND post_status NOT IN ('auto-draft','inherit') AND post_content LIKE '%source:%' LIMIT 1000" );
	$moved = 0;
	foreach ( $ids as $id ) {
		if ( lis_events_move_sources( (int) $id ) ) {
			$moved++;
		}
	}
	wp_safe_redirect( add_query_arg( [ 'post_type' => 'lis_event', 'page' => 'lis-events-move-sources', 'lis_moved' => $moved ], admin_url( 'edit.php' ) ) );
	exit;
} );
