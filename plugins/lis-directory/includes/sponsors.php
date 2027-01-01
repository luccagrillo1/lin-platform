<?php
/**
 * Page sponsors (0.84.0): up to 3 businesses sponsor a site page (the Events
 * calendar, the Jobs board) and their business card rotates at the top of it.
 * Plan: docs/plans/LIN_Sponsorships_Plan.md, part 1.
 *
 * One `lis_sponsor` post per (listing, placement). A sponsor must point at a
 * published business listing — the card is that listing's own business-card
 * image and links to it (decision 2026-12-19).
 *
 * Status: pending → active → expired. Only `active` counts toward the cap,
 * and lis_directory_set_sponsor_status() is the one place that changes it, so
 * the cap is enforced no matter who activates (checkout, admin, a future tool).
 *
 * This file: data, cap, status, admin screens. Checkout: sponsors-checkout.php.
 * Display: sponsors-display.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lis_directory_register_sponsor_cpt' );
add_action( 'init', 'lis_directory_register_sponsor_settings' );
add_action( 'admin_menu', 'lis_directory_add_sponsor_settings_page' );
add_action( 'add_meta_boxes', 'lis_directory_add_sponsor_meta_box' );
add_action( 'save_post_lis_sponsor', 'lis_directory_save_sponsor_meta_box', 10, 2 );
add_action( 'admin_notices', 'lis_directory_sponsor_admin_notice' );
add_filter( 'manage_lis_sponsor_posts_columns', 'lis_directory_sponsor_columns' );
add_action( 'manage_lis_sponsor_posts_custom_column', 'lis_directory_sponsor_column_value', 10, 2 );

/**
 * The pages that can be sponsored: key => label. New placements (the weekly
 * brief, the newsletter — plan section 3) are added here.
 */
function lis_directory_sponsor_placements() {
	return apply_filters( 'lis_directory_sponsor_placements', array(
		'events' => 'Events calendar',
		'jobs'   => 'Jobs board',
	) );
}

function lis_directory_is_sponsor_placement( $placement ) {
	return is_string( $placement ) && array_key_exists( $placement, lis_directory_sponsor_placements() );
}

/** Paid spots per placement. */
function lis_directory_sponsor_spots( $placement = '' ) {
	return max( 1, (int) apply_filters( 'lis_directory_sponsor_spots', 3, $placement ) );
}

function lis_directory_sponsor_statuses() {
	return array(
		'pending' => 'Pending',
		'active'  => 'Active',
		'unpaid'  => 'Unpaid',
		'expired' => 'Expired',
	);
}

function lis_directory_register_sponsor_cpt() {
	register_post_type( 'lis_sponsor', array(
		'labels'          => array(
			'name'          => 'Page Sponsors',
			'singular_name' => 'Page Sponsor',
			'add_new_item'  => 'Add Page Sponsor',
			'edit_item'     => 'Edit Page Sponsor',
			'all_items'     => 'Page Sponsors',
			'not_found'     => 'No page sponsors yet.',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'edit.php?post_type=lis_preferred_vendor',
		'show_in_rest'    => false,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'map_meta_cap'    => true,
	) );
}

function lis_directory_register_sponsor_settings() {
	register_setting( 'lis_sponsor_settings_group', 'lis_directory_sponsor_slots_enabled', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) {
			return ! empty( $v ) && '0' !== (string) $v ? '1' : '0';
		},
		'default'           => '0',
	) );
	foreach ( array( 'lis_directory_sponsor_product_id', 'lis_directory_sponsor_page_id' ) as $option ) {
		register_setting( 'lis_sponsor_settings_group', $option, array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		) );
	}
}

/** Whether the sponsor slots show on the pages at all. Off by default, so a deploy changes nothing until it's switched on. */
function lis_directory_sponsor_slots_enabled() {
	return '1' === (string) get_option( 'lis_directory_sponsor_slots_enabled', '0' );
}

/* ---------- Reading sponsors ---------- */

/**
 * Whether a sponsor counts right now: status active, an end date (if any) not
 * passed, and its listing still published.
 */
function lis_directory_sponsor_is_live( $sponsor_id ) {
	if ( 'active' !== get_post_meta( $sponsor_id, '_lis_sp_status', true ) ) {
		return false;
	}
	$end = (string) get_post_meta( $sponsor_id, '_lis_sp_end', true );
	if ( '' !== $end && strtotime( $end . ' 23:59:59' ) < current_time( 'timestamp' ) ) {
		return false;
	}
	$listing_id = (int) get_post_meta( $sponsor_id, '_lis_sp_listing_id', true );
	return $listing_id && 'publish' === get_post_status( $listing_id );
}

/**
 * Active sponsor post ids for a placement, oldest first. `$live_only` also
 * drops ones whose end date passed or whose listing went down (the display
 * wants that); the cap counts every `active` one, so a sponsor whose listing
 * is briefly hidden doesn't lose its spot.
 */
function lis_directory_get_active_sponsors( $placement, $live_only = false ) {
	if ( ! lis_directory_is_sponsor_placement( $placement ) ) {
		return array();
	}
	$ids = get_posts( array(
		'post_type'      => 'lis_sponsor',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'ASC',
		'meta_query'     => array(
			array( 'key' => '_lis_sp_placement', 'value' => $placement ),
			array( 'key' => '_lis_sp_status', 'value' => 'active' ),
		),
	) );
	if ( ! $live_only ) {
		return array_map( 'intval', $ids );
	}
	return array_values( array_filter( array_map( 'intval', $ids ), 'lis_directory_sponsor_is_live' ) );
}

/** Spots still open on a placement (0 = sold out). */
function lis_directory_sponsor_spots_left( $placement ) {
	$taken = 0;
	foreach ( lis_directory_get_active_sponsors( $placement ) as $id ) {
		$end = (string) get_post_meta( $id, '_lis_sp_end', true );
		if ( '' === $end || strtotime( $end . ' 23:59:59' ) >= current_time( 'timestamp' ) ) {
			$taken++;
		}
	}
	return max( 0, lis_directory_sponsor_spots( $placement ) - $taken );
}

/** The sponsor post for a listing + placement (any status), or 0. */
function lis_directory_get_sponsor_for_listing( $listing_id, $placement ) {
	$ids = get_posts( array(
		'post_type'      => 'lis_sponsor',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array(
			array( 'key' => '_lis_sp_listing_id', 'value' => (int) $listing_id ),
			array( 'key' => '_lis_sp_placement', 'value' => $placement ),
		),
	) );
	return $ids ? (int) $ids[0] : 0;
}

/** Whether a listing is a live sponsor of a placement. */
function lis_directory_listing_is_sponsor( $listing_id, $placement ) {
	$id = lis_directory_get_sponsor_for_listing( $listing_id, $placement );
	return $id && lis_directory_sponsor_is_live( $id );
}

/** A listing's business-card attachment id, or 0. */
function lis_directory_listing_business_card_id( $listing_id ) {
	$card_id = (int) get_post_meta( (int) $listing_id, '_lis_listing_business_card_id', true );
	return ( $card_id && wp_attachment_is_image( $card_id ) ) ? $card_id : 0;
}

/**
 * Why a listing can't sponsor a placement, or '' when it can. Shared by the
 * offer page, add-to-cart and the admin screen so they all say the same thing.
 */
function lis_directory_sponsor_listing_problem( $listing_id, $placement ) {
	$listing_id = (int) $listing_id;
	if ( ! lis_directory_is_sponsor_placement( $placement ) ) {
		return 'Pick a page to sponsor.';
	}
	if ( ! $listing_id || 'lis_listing' !== get_post_type( $listing_id ) ) {
		return 'A sponsor needs a listing in the directory.';
	}
	if ( function_exists( 'lis_directory_is_business_listing' ) && ! lis_directory_is_business_listing( $listing_id ) ) {
		return 'Only business listings can sponsor a page.';
	}
	if ( 'publish' !== get_post_status( $listing_id ) ) {
		return 'The listing has to be published first.';
	}
	if ( ! lis_directory_listing_business_card_id( $listing_id ) ) {
		return 'Add a business card image to the listing first. That image is the ad.';
	}
	if ( lis_directory_listing_is_sponsor( $listing_id, $placement ) ) {
		return 'This listing already sponsors that page.';
	}
	return '';
}

/* ---------- Writing ---------- */

/**
 * Create (or reuse) the sponsor post for a listing + placement. Returns the id,
 * or 0. New posts start `pending`.
 */
function lis_directory_create_sponsor( $listing_id, $placement ) {
	if ( ! lis_directory_is_sponsor_placement( $placement ) || 'lis_listing' !== get_post_type( (int) $listing_id ) ) {
		return 0;
	}
	$existing = lis_directory_get_sponsor_for_listing( $listing_id, $placement );
	if ( $existing ) {
		return $existing;
	}
	$labels = lis_directory_sponsor_placements();
	$id     = wp_insert_post( array(
		'post_type'   => 'lis_sponsor',
		'post_status' => 'publish',
		'post_title'  => get_the_title( (int) $listing_id ) . ' · ' . $labels[ $placement ],
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_lis_sp_listing_id', (int) $listing_id );
	update_post_meta( $id, '_lis_sp_placement', $placement );
	update_post_meta( $id, '_lis_sp_status', 'pending' );
	return (int) $id;
}

/**
 * The one place a sponsor's status changes. Activating checks the cap first and
 * returns a WP_Error when the placement is full (the sponsor stays as it was).
 *
 * @return true|WP_Error
 */
function lis_directory_set_sponsor_status( $sponsor_id, $status ) {
	$sponsor_id = (int) $sponsor_id;
	if ( 'lis_sponsor' !== get_post_type( $sponsor_id ) || ! array_key_exists( $status, lis_directory_sponsor_statuses() ) ) {
		return new WP_Error( 'lis_sponsor_invalid', 'Unknown sponsor or status.' );
	}
	$old = (string) get_post_meta( $sponsor_id, '_lis_sp_status', true );
	if ( $old === $status ) {
		return true;
	}
	if ( 'active' === $status ) {
		$placement = (string) get_post_meta( $sponsor_id, '_lis_sp_placement', true );
		if ( lis_directory_sponsor_spots_left( $placement ) < 1 ) {
			return new WP_Error( 'lis_sponsor_full', sprintf( 'All %d sponsor spots on that page are taken.', lis_directory_sponsor_spots( $placement ) ) );
		}
		if ( ! get_post_meta( $sponsor_id, '_lis_sp_start', true ) ) {
			update_post_meta( $sponsor_id, '_lis_sp_start', current_time( 'Y-m-d' ) );
		}
	}
	update_post_meta( $sponsor_id, '_lis_sp_status', $status );
	do_action( 'lis_directory_sponsor_status_changed', $sponsor_id, $status, $old );
	return true;
}

/* ---------- Admin: list + edit screen ---------- */

function lis_directory_sponsor_columns( $columns ) {
	return array(
		'cb'           => $columns['cb'],
		'title'        => 'Sponsor',
		'lis_sp_page'  => 'Page',
		'lis_sp_state' => 'Status',
		'lis_sp_card'  => 'Business card',
		'lis_sp_sub'   => 'Subscription',
		'lis_sp_end'   => 'Ends',
	);
}

function lis_directory_sponsor_column_value( $column, $post_id ) {
	$labels     = lis_directory_sponsor_placements();
	$listing_id = (int) get_post_meta( $post_id, '_lis_sp_listing_id', true );
	switch ( $column ) {
		case 'lis_sp_page':
			$p = (string) get_post_meta( $post_id, '_lis_sp_placement', true );
			echo esc_html( $labels[ $p ] ?? $p );
			break;
		case 'lis_sp_state':
			$s        = (string) get_post_meta( $post_id, '_lis_sp_status', true );
			$statuses = lis_directory_sponsor_statuses();
			echo esc_html( $statuses[ $s ] ?? $s );
			if ( 'active' === $s && ! lis_directory_sponsor_is_live( $post_id ) ) {
				echo ' <em>(not showing: listing unpublished or end date passed)</em>';
			}
			break;
		case 'lis_sp_card':
			$card = lis_directory_listing_business_card_id( $listing_id );
			echo $card ? wp_get_attachment_image( $card, array( 88, 50 ) ) : '<em>None. It won\'t show.</em>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
			break;
		case 'lis_sp_sub':
			$sub = (int) get_post_meta( $post_id, '_lis_sp_sub_id', true );
			echo $sub ? '<a href="' . esc_url( get_edit_post_link( $sub ) ?: admin_url( 'post.php?action=edit&post=' . $sub ) ) . '">#' . (int) $sub . '</a>' : '—';
			break;
		case 'lis_sp_end':
			$end = (string) get_post_meta( $post_id, '_lis_sp_end', true );
			echo esc_html( $end ? $end : '—' );
			break;
	}
}

function lis_directory_add_sponsor_meta_box() {
	add_meta_box( 'lis_sponsor_details', 'Sponsor details', 'lis_directory_render_sponsor_meta_box', 'lis_sponsor', 'normal', 'high' );
}

function lis_directory_render_sponsor_meta_box( $post ) {
	wp_nonce_field( 'lis_sponsor_save_' . $post->ID, 'lis_sponsor_nonce' );
	$listing_id = (int) get_post_meta( $post->ID, '_lis_sp_listing_id', true );
	$placement  = (string) get_post_meta( $post->ID, '_lis_sp_placement', true );
	$status     = (string) get_post_meta( $post->ID, '_lis_sp_status', true );
	$end        = (string) get_post_meta( $post->ID, '_lis_sp_end', true );
	$sub        = (int) get_post_meta( $post->ID, '_lis_sp_sub_id', true );
	$card       = $listing_id ? lis_directory_listing_business_card_id( $listing_id ) : 0;
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="lis_sp_listing_id">Listing ID</label></th>
			<td>
				<input type="number" min="1" id="lis_sp_listing_id" name="lis_sp_listing_id" value="<?php echo esc_attr( $listing_id ?: '' ); ?>" class="small-text" required />
				<?php if ( $listing_id && 'lis_listing' === get_post_type( $listing_id ) ) : ?>
					<span class="description"><a href="<?php echo esc_url( get_edit_post_link( $listing_id ) ); ?>"><?php echo esc_html( get_the_title( $listing_id ) ); ?></a> (<?php echo esc_html( get_post_status( $listing_id ) ); ?>)</span>
				<?php endif; ?>
				<p class="description">The directory listing this sponsor is for. Its business card image is the ad, and the ad links to the listing.</p>
			</td>
		</tr>
		<tr>
			<th><label for="lis_sp_placement">Page</label></th>
			<td>
				<select id="lis_sp_placement" name="lis_sp_placement">
					<?php foreach ( lis_directory_sponsor_placements() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $placement, $key ); ?>><?php echo esc_html( $label . ' (' . lis_directory_sponsor_spots_left( $key ) . ' of ' . lis_directory_sponsor_spots( $key ) . ' open)' ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th><label for="lis_sp_status">Status</label></th>
			<td>
				<select id="lis_sp_status" name="lis_sp_status">
					<?php foreach ( lis_directory_sponsor_statuses() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status ?: 'pending', $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">Checkout sets this on its own. Set it here for a sponsor added by hand. Active is refused when the page's spots are full.</p>
			</td>
		</tr>
		<tr>
			<th><label for="lis_sp_end">End date</label></th>
			<td>
				<input type="date" id="lis_sp_end" name="lis_sp_end" value="<?php echo esc_attr( $end ); ?>" />
				<p class="description">Optional, for a sponsor added by hand. A paid sponsor ends when its subscription is cancelled or expires.</p>
			</td>
		</tr>
		<?php if ( $sub ) : ?>
		<tr>
			<th>Subscription</th>
			<td><a href="<?php echo esc_url( admin_url( 'post.php?action=edit&post=' . $sub ) ); ?>">#<?php echo (int) $sub; ?></a></td>
		</tr>
		<?php endif; ?>
		<tr>
			<th>Business card</th>
			<td><?php echo $card ? wp_get_attachment_image( $card, 'medium' ) : '<em>The listing has no business card image, so nothing shows.</em>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></td>
		</tr>
	</table>
	<?php
}

function lis_directory_save_sponsor_meta_box( $post_id, $post ) {
	if ( ! isset( $_POST['lis_sponsor_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lis_sponsor_nonce'] ) ), 'lis_sponsor_save_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$listing_id = isset( $_POST['lis_sp_listing_id'] ) ? absint( $_POST['lis_sp_listing_id'] ) : 0;
	$placement  = isset( $_POST['lis_sp_placement'] ) ? sanitize_key( wp_unslash( $_POST['lis_sp_placement'] ) ) : '';
	$status     = isset( $_POST['lis_sp_status'] ) ? sanitize_key( wp_unslash( $_POST['lis_sp_status'] ) ) : 'pending';
	$end        = isset( $_POST['lis_sp_end'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_sp_end'] ) ) : '';

	$old_placement = (string) get_post_meta( $post_id, '_lis_sp_placement', true );
	if ( $listing_id && 'lis_listing' === get_post_type( $listing_id ) ) {
		update_post_meta( $post_id, '_lis_sp_listing_id', $listing_id );
	}
	if ( lis_directory_is_sponsor_placement( $placement ) && $placement !== $old_placement ) {
		// Moving an active sponsor to another page has to pass that page's cap.
		if ( 'active' === get_post_meta( $post_id, '_lis_sp_status', true ) && lis_directory_sponsor_spots_left( $placement ) < 1 ) {
			set_transient( 'lis_sponsor_notice_' . get_current_user_id(), 'That page\'s sponsor spots are full, so the page was not changed.', 60 );
		} else {
			update_post_meta( $post_id, '_lis_sp_placement', $placement );
		}
	}
	if ( '' === $end || preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
		'' === $end ? delete_post_meta( $post_id, '_lis_sp_end' ) : update_post_meta( $post_id, '_lis_sp_end', $end );
	}
	if ( ! get_post_meta( $post_id, '_lis_sp_status', true ) ) {
		update_post_meta( $post_id, '_lis_sp_status', 'pending' );
	}
	$result = lis_directory_set_sponsor_status( $post_id, $status );
	if ( is_wp_error( $result ) ) {
		set_transient( 'lis_sponsor_notice_' . get_current_user_id(), $result->get_error_message() . ' The status was not changed.', 60 );
	}
}

function lis_directory_sponsor_admin_notice() {
	$key = 'lis_sponsor_notice_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
}

/* ---------- Admin: settings page ---------- */

function lis_directory_add_sponsor_settings_page() {
	add_submenu_page(
		'edit.php?post_type=lis_preferred_vendor',
		'Sponsor Settings',
		'Sponsor Settings',
		'manage_options',
		'lis_sponsor_settings',
		'lis_directory_render_sponsor_settings_page'
	);
}

function lis_directory_render_sponsor_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$product_id = lis_directory_get_sponsor_product_id();
	$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
	$page_id    = (int) get_option( 'lis_directory_sponsor_page_id' );
	$flag       = isset( $_GET['lis_sponsor_notice'] ) ? sanitize_key( wp_unslash( $_GET['lis_sponsor_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$notices    = array(
		'product_ok'    => 'Page Sponsor product created as a draft. Set the prices on its variations in WooCommerce, then publish it.',
		'product_error' => 'Could not create the product (is WooCommerce active?).',
		'page_ok'       => 'The sponsor page is set up.',
	);
	?>
	<div class="wrap">
		<h1>Sponsor Settings</h1>
		<?php if ( isset( $notices[ $flag ] ) ) : ?>
			<div class="notice notice-<?php echo 'product_error' === $flag ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $notices[ $flag ] ); ?></p></div>
		<?php endif; ?>

		<h2>Spots</h2>
		<table class="widefat striped" style="max-width:640px">
			<thead><tr><th>Page</th><th>Active</th><th>Open</th></tr></thead>
			<tbody>
			<?php foreach ( lis_directory_sponsor_placements() as $key => $label ) : ?>
				<?php $left = lis_directory_sponsor_spots_left( $key ); ?>
				<tr>
					<td><?php echo esc_html( $label ); ?></td>
					<td><?php echo (int) ( lis_directory_sponsor_spots( $key ) - $left ); ?></td>
					<td><?php echo (int) $left; ?> of <?php echo (int) lis_directory_sponsor_spots( $key ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lis_sponsor' ) ); ?>">See every sponsor &rarr;</a></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'lis_sponsor_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="lis_directory_sponsor_slots_enabled">Show on the site</label></th>
					<td>
						<input type="hidden" name="lis_directory_sponsor_slots_enabled" value="0" />
						<label><input type="checkbox" id="lis_directory_sponsor_slots_enabled" name="lis_directory_sponsor_slots_enabled" value="1" <?php checked( lis_directory_sponsor_slots_enabled() ); ?> /> Show the sponsor card on the Events calendar and the Jobs board</label>
						<p class="description">Off: nothing shows on either page. Admins always see it, so it can be checked before it goes on.</p>
					</td>
				</tr>
				<tr>
					<th><label for="lis_directory_sponsor_product_id">Page Sponsor product ID</label></th>
					<td>
						<input type="number" id="lis_directory_sponsor_product_id" name="lis_directory_sponsor_product_id" value="<?php echo esc_attr( $product_id ?: '' ); ?>" class="small-text" />
						<?php if ( $product ) : ?>
							<span class="description"><?php echo esc_html( $product->get_name() . ' (' . $product->get_status() . ')' ); ?> <a href="<?php echo esc_url( get_edit_post_link( $product_id ) ); ?>">edit</a></span>
						<?php endif; ?>
						<p class="description">A variable subscription: one variation per page and billing. While it's missing or unpublished, the sponsor page says spots aren't on sale yet.</p>
					</td>
				</tr>
				<tr>
					<th><label for="lis_directory_sponsor_page_id">Sponsor page ID</label></th>
					<td>
						<input type="number" id="lis_directory_sponsor_page_id" name="lis_directory_sponsor_page_id" value="<?php echo esc_attr( $page_id ?: '' ); ?>" class="small-text" />
						<?php if ( $page_id && get_post( $page_id ) ) : ?>
							<span class="description"><a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>"><?php echo esc_html( get_the_title( $page_id ) ); ?></a></span>
						<?php endif; ?>
						<p class="description">The page with <code>[lis_sponsor_offer]</code>. The "Sponsor this page" card links here.</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr />
		<h2>Quick setup</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:12px;">
			<input type="hidden" name="action" value="lis_directory_generate_sponsor_product" />
			<?php wp_nonce_field( 'lis_directory_generate_sponsor_product', 'lis_sponsor_gen_nonce' ); ?>
			<?php submit_button( $product ? 'Add any missing variations' : 'Create Page Sponsor product', 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
			<input type="hidden" name="action" value="lis_directory_create_sponsor_page" />
			<?php wp_nonce_field( 'lis_directory_create_sponsor_page', 'lis_sponsor_page_nonce' ); ?>
			<?php submit_button( 'Create the sponsor page', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
