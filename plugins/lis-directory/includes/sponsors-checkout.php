<?php
/**
 * Page sponsors: buying a spot through WooCommerce (0.84.0). Sold through
 * WooCommerce from launch (decision 2026-12-19). Plan: docs/plans/LIN_Sponsorships_Plan.md.
 *
 * One variable subscription product, "Page Sponsor", with a variation per page
 * and billing (Events/Jobs × Monthly/Annually). The generator leaves prices
 * empty, so nothing is for sale until someone sets prices and publishes it.
 *
 * Kept apart from the listing tiers (listings-pricing.php) and job posts
 * (jobs-pricing.php): own product, own cart key (`lis_sponsor_listing_id`),
 * own order-item meta (`_lis_sponsor_listing_id`), own hooks.
 *
 * Buying starts on the sponsor page ([lis_sponsor_offer]), which posts to
 * admin-post.php?action=lis_directory_sponsor_checkout. That handler checks the
 * listing and the spots and puts the item in the cart. Adding the product any
 * other way (an add-to-cart URL) is refused.
 *
 * The 3-spot cap is checked when the item is added, again by WooCommerce at
 * checkout (a full page's variations stop being purchasable), and once more on
 * payment, when lis_directory_set_sponsor_status() refuses to activate a 4th.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'plugins_loaded', 'lis_directory_init_sponsor_woocommerce' );
add_action( 'admin_post_lis_directory_generate_sponsor_product', 'lis_directory_handle_generate_sponsor_product' );
add_action( 'admin_post_lis_directory_create_sponsor_page', 'lis_directory_handle_create_sponsor_page' );
add_action( 'admin_post_lis_directory_sponsor_checkout', 'lis_directory_handle_sponsor_checkout' );
add_action( 'admin_post_nopriv_lis_directory_sponsor_checkout', 'lis_directory_handle_sponsor_checkout' );
add_shortcode( 'lis_sponsor_offer', 'lis_directory_sponsor_offer_shortcode' );

function lis_directory_init_sponsor_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	add_filter( 'woocommerce_add_to_cart_validation', 'lis_directory_validate_sponsor_add_to_cart', 10, 4 );
	add_action( 'woocommerce_check_cart_items', 'lis_directory_drop_untagged_sponsor_items' );
	add_filter( 'woocommerce_variation_is_purchasable', 'lis_directory_sponsor_variation_purchasable', 10, 2 );
	add_filter( 'woocommerce_get_item_data', 'lis_directory_show_sponsor_in_cart_item_data', 10, 2 );
	add_action( 'woocommerce_checkout_create_order_line_item', 'lis_directory_persist_sponsor_to_order_item', 10, 4 );
	add_action( 'woocommerce_order_status_processing', 'lis_directory_handle_sponsor_order' );
	add_action( 'woocommerce_order_status_completed', 'lis_directory_handle_sponsor_order' );
	// After the listing tiers' own auto-complete (priority 99), which leaves orders it doesn't recognise alone.
	add_action( 'woocommerce_order_status_processing', 'lis_directory_autocomplete_sponsor_order', 100 );
	add_action( 'woocommerce_thankyou', 'lis_directory_sponsor_order_thankyou' );
	if ( class_exists( 'WC_Subscriptions' ) ) {
		add_action( 'woocommerce_subscription_status_cancelled', 'lis_directory_handle_sponsor_subscription_ended' );
		add_action( 'woocommerce_subscription_status_expired', 'lis_directory_handle_sponsor_subscription_ended' );
		add_action( 'woocommerce_subscription_status_on-hold', 'lis_directory_handle_sponsor_subscription_unpaid' );
		add_action( 'woocommerce_subscription_status_active', 'lis_directory_handle_sponsor_subscription_reactivated' );
	}
}

/* ---------- Product ---------- */

function lis_directory_get_sponsor_product_id() {
	$id = (int) get_option( 'lis_directory_sponsor_product_id' );
	if ( $id && 'product' === get_post_type( $id ) ) {
		return $id;
	}
	$ids = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_lis_sponsor_product', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return $ids ? (int) $ids[0] : 0;
}

function lis_directory_is_sponsor_product( $product_id ) {
	$sponsor = lis_directory_get_sponsor_product_id();
	return $sponsor && (int) $product_id === $sponsor;
}

/** Attribute labels used on the product. */
function lis_directory_sponsor_billing_labels() {
	return array( 'month' => 'Monthly', 'year' => 'Annually' );
}

/** The variation for a placement + billing ('month'|'year'), or 0. */
function lis_directory_get_sponsor_variation( $placement, $billing ) {
	$product_id = lis_directory_get_sponsor_product_id();
	$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		return 0;
	}
	foreach ( $product->get_children() as $vid ) {
		if ( get_post_meta( $vid, '_lis_sp_placement', true ) === $placement && get_post_meta( $vid, '_lis_sp_billing_period', true ) === $billing ) {
			return (int) $vid;
		}
	}
	return 0;
}

/**
 * Whether a placement + billing can be bought right now: product published,
 * variation priced and purchasable, and a spot open.
 */
function lis_directory_sponsor_is_on_sale( $placement, $billing ) {
	$product_id = lis_directory_get_sponsor_product_id();
	$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return false;
	}
	$vid = lis_directory_get_sponsor_variation( $placement, $billing );
	$var = $vid ? wc_get_product( $vid ) : null;
	return $var && '' !== (string) $var->get_price() && $var->is_purchasable() && lis_directory_sponsor_spots_left( $placement ) > 0;
}

/** "$50 / month" for a placement + billing, or ''. */
function lis_directory_sponsor_price_text( $placement, $billing ) {
	$vid = lis_directory_get_sponsor_variation( $placement, $billing );
	$var = ( $vid && function_exists( 'wc_get_product' ) ) ? wc_get_product( $vid ) : null;
	if ( ! $var || '' === (string) $var->get_price() ) {
		return '';
	}
	$price = wp_strip_all_tags( wc_price( $var->get_price() ) );
	return $price . ( 'year' === $billing ? ' / year' : ' / month' );
}

/** A full page's variations, and unpriced ones, can't be bought. */
function lis_directory_sponsor_variation_purchasable( $purchasable, $variation ) {
	if ( ! $purchasable || ! lis_directory_is_sponsor_product( $variation->get_parent_id() ) ) {
		return $purchasable;
	}
	// A sponsor paying a renewal by hand holds one of the spots already, so a full page must not block it.
	if ( ( function_exists( 'wcs_cart_contains_renewal' ) && wcs_cart_contains_renewal() )
		|| ( function_exists( 'wcs_cart_contains_resubscribe' ) && wcs_cart_contains_resubscribe() ) ) {
		return $purchasable;
	}
	$placement = (string) get_post_meta( $variation->get_id(), '_lis_sp_placement', true );
	if ( ! lis_directory_is_sponsor_placement( $placement ) || '' === (string) $variation->get_price() ) {
		return false;
	}
	return lis_directory_sponsor_spots_left( $placement ) > 0;
}

/**
 * Create the Page Sponsor product (draft, no prices), or add whichever
 * page/billing variations it's missing.
 *
 * @return array|WP_Error { product_id, added }
 */
function lis_directory_generate_sponsor_product() {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Variable' ) ) {
		return new WP_Error( 'no_wc', 'WooCommerce is not active.' );
	}
	$use_sub    = class_exists( 'WC_Subscriptions' ) && class_exists( 'WC_Product_Variable_Subscription' );
	$placements = lis_directory_sponsor_placements();
	$billings   = lis_directory_sponsor_billing_labels();

	$attr_page = new WC_Product_Attribute();
	$attr_page->set_name( 'Page' );
	$attr_page->set_options( array_values( $placements ) );
	$attr_page->set_visible( true );
	$attr_page->set_variation( true );

	$attr_bill = new WC_Product_Attribute();
	$attr_bill->set_name( 'Billing' );
	$attr_bill->set_options( array_values( $billings ) );
	$attr_bill->set_visible( true );
	$attr_bill->set_variation( true );

	$product_id = lis_directory_get_sponsor_product_id();
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		$product = $use_sub ? new WC_Product_Variable_Subscription() : new WC_Product_Variable();
		$product->set_name( 'Page Sponsor' );
		$product->set_status( 'draft' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->update_meta_data( '_lis_sponsor_product', '1' );
	}
	// Re-set on every run so a new placement shows up in the Page attribute.
	$product->set_attributes( array( $attr_page, $attr_bill ) );
	$product_id = $product->save();
	if ( ! $product_id ) {
		return new WP_Error( 'save_failed', 'Could not save the Page Sponsor product.' );
	}
	update_option( 'lis_directory_sponsor_product_id', (int) $product_id );

	$added = 0;
	foreach ( $placements as $placement => $page_label ) {
		foreach ( $billings as $period => $bill_label ) {
			if ( lis_directory_get_sponsor_variation( $placement, $period ) ) {
				continue;
			}
			$var = ( $use_sub && class_exists( 'WC_Product_Subscription_Variation' ) ) ? new WC_Product_Subscription_Variation() : new WC_Product_Variation();
			$var->set_parent_id( $product_id );
			$var->set_attributes( array( 'page' => $page_label, 'billing' => $bill_label ) );
			$var->set_virtual( true );
			$var->update_meta_data( '_lis_sp_placement', $placement );
			$var->update_meta_data( '_lis_sp_billing_period', $period );
			if ( $use_sub ) {
				$var->update_meta_data( '_subscription_period', $period );
				$var->update_meta_data( '_subscription_period_interval', '1' );
				$var->update_meta_data( '_subscription_length', '0' );
				$var->update_meta_data( '_subscription_sign_up_fee', '0' );
				$var->update_meta_data( '_subscription_trial_length', '0' );
				$var->update_meta_data( '_subscription_trial_period', 'day' );
			}
			$var->save();
			$added++;
		}
	}

	WC_Product_Variable::sync( $product_id );
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients( $product_id );
	}
	return array( 'product_id' => (int) $product_id, 'added' => $added );
}

function lis_directory_handle_generate_sponsor_product() {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You do not have permission to do this.' );
	}
	check_admin_referer( 'lis_directory_generate_sponsor_product', 'lis_sponsor_gen_nonce' );
	$result = lis_directory_generate_sponsor_product();
	wp_safe_redirect( add_query_arg( 'lis_sponsor_notice', is_wp_error( $result ) ? 'product_error' : 'product_ok', admin_url( 'edit.php?post_type=lis_preferred_vendor&page=lis_sponsor_settings' ) ) );
	exit;
}

function lis_directory_handle_create_sponsor_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You do not have permission to do this.' );
	}
	check_admin_referer( 'lis_directory_create_sponsor_page', 'lis_sponsor_page_nonce' );
	$current = (int) get_option( 'lis_directory_sponsor_page_id' );
	if ( ! $current || 'publish' !== get_post_status( $current ) ) {
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Sponsor a Page',
			'post_name'    => 'sponsor',
			'post_content' => '[lis_sponsor_offer]',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'lis_directory_sponsor_page_id', (int) $id );
		}
	}
	wp_safe_redirect( add_query_arg( 'lis_sponsor_notice', 'page_ok', admin_url( 'edit.php?post_type=lis_preferred_vendor&page=lis_sponsor_settings' ) ) );
	exit;
}

/* ---------- Cart ---------- */

/** Whether the current user may buy a sponsorship for this listing: its owner, or staff. */
function lis_directory_user_can_sponsor_listing( $listing_id ) {
	$listing = get_post( (int) $listing_id );
	if ( ! is_user_logged_in() || ! $listing || 'lis_listing' !== $listing->post_type ) {
		return false;
	}
	return (int) $listing->post_author === get_current_user_id() || current_user_can( 'edit_post', $listing->ID );
}

/** Set while lis_directory_handle_sponsor_checkout() adds the item, so only that path can. */
function lis_directory_sponsor_adding( $set = null ) {
	static $adding = false;
	if ( null !== $set ) {
		$adding = (bool) $set;
	}
	return $adding;
}

function lis_directory_validate_sponsor_add_to_cart( $passed, $product_id, $quantity = 1, $variation_id = 0 ) {
	if ( lis_directory_sponsor_adding() ) {
		return $passed;
	}
	// An add-to-cart link can name the variation itself (?add-to-cart=<variation id>);
	// WooCommerce then passes the variation id here, so check its parent too.
	$is_sponsor = false;
	foreach ( array( (int) $product_id, (int) $variation_id ) as $id ) {
		if ( $id && ( lis_directory_is_sponsor_product( $id ) || lis_directory_is_sponsor_product( wp_get_post_parent_id( $id ) ) ) ) {
			$is_sponsor = true;
		}
	}
	if ( ! $is_sponsor ) {
		return $passed;
	}
	$url = lis_directory_sponsor_page_url();
	wc_add_notice( 'Sponsor spots are bought from the sponsor page' . ( $url ? ': ' . esc_url( $url ) : '.' ), 'error' );
	return false;
}

/**
 * admin-post: check the choice and put it in the cart, then go to checkout.
 * Problems go back to the sponsor page as ?lis_sp_error=.
 */
function lis_directory_handle_sponsor_checkout() {
	$placement  = isset( $_POST['lis_sp_placement'] ) ? sanitize_key( wp_unslash( $_POST['lis_sp_placement'] ) ) : '';
	$listing_id = isset( $_POST['lis_sp_listing_id'] ) ? absint( $_POST['lis_sp_listing_id'] ) : 0;
	$billing    = ( isset( $_POST['lis_sp_billing'] ) && 'year' === $_POST['lis_sp_billing'] ) ? 'year' : 'month';
	$back       = lis_directory_sponsor_page_url( $placement ) ?: home_url( '/' );

	$fail = function ( $msg ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'lis_sp_error', rawurlencode( $msg ), $back ) . '#lis-sponsor-offer' );
		exit;
	};

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( $back ) );
		exit;
	}
	if ( ! isset( $_POST['lis_sp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lis_sp_nonce'] ) ), 'lis_sponsor_checkout' ) ) {
		$fail( 'That form expired. Please try again.' );
	}
	if ( ! function_exists( 'WC' ) ) {
		$fail( 'Checkout isn\'t available right now.' );
	}
	if ( ! lis_directory_user_can_sponsor_listing( $listing_id ) ) {
		$fail( 'Pick one of your own listings.' );
	}
	$problem = lis_directory_sponsor_listing_problem( $listing_id, $placement );
	if ( $problem ) {
		$fail( $problem );
	}
	if ( lis_directory_sponsor_spots_left( $placement ) < 1 ) {
		$fail( 'All the spots on that page are taken.' );
	}
	if ( ! lis_directory_sponsor_is_on_sale( $placement, $billing ) ) {
		$fail( 'That option isn\'t on sale right now.' );
	}

	if ( function_exists( 'wc_load_cart' ) && ( ! WC()->cart ) ) {
		wc_load_cart();
	}
	$product_id = lis_directory_get_sponsor_product_id();
	$vid        = lis_directory_get_sponsor_variation( $placement, $billing );
	$labels     = lis_directory_sponsor_placements();
	$bills      = lis_directory_sponsor_billing_labels();

	// One sponsor line at a time: a subscription product can't sit in the cart twice.
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( lis_directory_is_sponsor_product( $item['product_id'] ) ) {
			WC()->cart->remove_cart_item( $key );
		}
	}

	lis_directory_sponsor_adding( true );
	$added = WC()->cart->add_to_cart(
		$product_id,
		1,
		$vid,
		array( 'attribute_page' => $labels[ $placement ], 'attribute_billing' => $bills[ $billing ] ),
		array( 'lis_sponsor_listing_id' => $listing_id )
	);
	lis_directory_sponsor_adding( false );

	if ( ! $added ) {
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}

/**
 * Second guard: a sponsor line that isn't tied to a listing (it got in some
 * way other than the sponsor page) is removed before checkout, so nobody pays
 * for a spot that could never go live.
 */
function lis_directory_drop_untagged_sponsor_items() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( lis_directory_is_sponsor_product( $item['product_id'] ?? 0 ) && empty( $item['lis_sponsor_listing_id'] ) ) {
			WC()->cart->remove_cart_item( $key );
			wc_add_notice( 'A sponsor spot was removed from your cart. Sponsor spots are bought from the sponsor page.', 'error' );
		}
	}
}

function lis_directory_show_sponsor_in_cart_item_data( $item_data, $cart_item ) {
	if ( ! empty( $cart_item['lis_sponsor_listing_id'] ) ) {
		$item_data[] = array( 'name' => 'Business', 'value' => get_the_title( (int) $cart_item['lis_sponsor_listing_id'] ) );
	}
	return $item_data;
}

function lis_directory_persist_sponsor_to_order_item( $item, $cart_item_key, $values, $order ) {
	if ( ! empty( $values['lis_sponsor_listing_id'] ) ) {
		$item->add_meta_data( '_lis_sponsor_listing_id', (int) $values['lis_sponsor_listing_id'], true );
	}
}

/* ---------- Order → sponsor ---------- */

/** The subscription an order started for a given line item, or the order id when there isn't one. */
function lis_directory_sponsor_subscription_for_item( $order_id, $item ) {
	if ( ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
		return (int) $order_id;
	}
	$want = (int) $item->get_variation_id();
	foreach ( (array) wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => array( 'parent', 'resubscribe' ) ) ) as $sub ) {
		foreach ( $sub->get_items() as $sub_item ) {
			if ( (int) $sub_item->get_variation_id() === $want ) {
				return (int) $sub->get_id();
			}
		}
	}
	return (int) $order_id;
}

/**
 * On payment: create the sponsor and activate it. Runs on processing and
 * completed, so each item is stamped `_lis_sp_applied` and handled once.
 * If the page filled up in the meantime the sponsor stays pending, the order
 * gets a note and the site admin gets an email, so someone refunds or waits.
 */
/**
 * Whether an order is a subscription renewal. Filterable so the checks can
 * stand in for WooCommerce Subscriptions, which isn't installable there.
 */
function lis_directory_order_is_renewal( $order ) {
	$is = function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $order );
	return (bool) apply_filters( 'lis_directory_order_is_renewal', $is, $order );
}

function lis_directory_handle_sponsor_order( $order_id ) {
	$order = $order_id ? wc_get_order( $order_id ) : null;
	if ( ! $order ) {
		return;
	}
	// 0.87.6: a renewal order leaves the sponsor alone. Its items carry the
	// listing id too, and before this a paid renewal re-linked the sponsor to
	// the renewal order instead of the subscription, so a later on-hold or
	// cancel no longer took the card down (seen on staging, 2026-12-21). The
	// subscription's own status hooks handle renewals.
	if ( lis_directory_order_is_renewal( $order ) ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$listing_id = (int) $item->get_meta( '_lis_sponsor_listing_id' );
		if ( ! $listing_id || ! lis_directory_is_sponsor_product( $item->get_product_id() ) || $item->get_meta( '_lis_sp_applied' ) ) {
			continue;
		}
		$placement = (string) get_post_meta( (int) $item->get_variation_id(), '_lis_sp_placement', true );
		$sponsor   = lis_directory_create_sponsor( $listing_id, $placement );
		if ( ! $sponsor ) {
			$order->add_order_note( 'Page sponsor: could not create the sponsor record (listing #' . $listing_id . ', page "' . $placement . '"). Set it up by hand under Page Sponsors.' );
			continue;
		}
		update_post_meta( $sponsor, '_lis_sp_sub_id', lis_directory_sponsor_subscription_for_item( $order_id, $item ) );
		update_post_meta( $sponsor, '_lis_sp_order_id', (int) $order_id );
		delete_post_meta( $sponsor, '_lis_sp_end' );

		$result = lis_directory_set_sponsor_status( $sponsor, 'active' );
		if ( is_wp_error( $result ) ) {
			$msg = 'Page sponsor: paid, but ' . $result->get_error_message() . ' "' . get_the_title( $sponsor ) . '" is pending. Refund it, or activate it under Page Sponsors when a spot opens.';
			$order->add_order_note( $msg );
			wp_mail( get_option( 'admin_email' ), 'Sponsor paid for a full page', $msg . "\n\n" . admin_url( 'post.php?action=edit&post=' . $sponsor ) );
		} else {
			$order->add_order_note( 'Page sponsor: "' . get_the_title( $sponsor ) . '" is live.' );
		}
		$item->update_meta_data( '_lis_sp_applied', 1 );
		$item->save();
	}
}

/** Complete an order once everything on it is a sponsor spot that went live. */
function lis_directory_autocomplete_sponsor_order( $order_id ) {
	if ( ! apply_filters( 'lis_directory_autocomplete_orders', true, $order_id ) ) {
		return;
	}
	$order = $order_id ? wc_get_order( $order_id ) : null;
	if ( ! $order || 'processing' !== $order->get_status() || ! $order->get_items() ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$listing_id = (int) $item->get_meta( '_lis_sponsor_listing_id' );
		if ( ! $listing_id || ! lis_directory_is_sponsor_product( $item->get_product_id() ) ) {
			return; // Something else is on the order. Leave it to the code (or person) that delivers that.
		}
		$placement = (string) get_post_meta( (int) $item->get_variation_id(), '_lis_sp_placement', true );
		if ( ! lis_directory_listing_is_sponsor( $listing_id, $placement ) ) {
			return;
		}
	}
	$order->update_status( 'completed', 'Auto-completed: the sponsor spot is live.' );
}

/** The sponsor posts linked to a subscription. */
function lis_directory_get_sponsors_for_subscription( $subscription_id ) {
	return array_map( 'intval', get_posts( array(
		'post_type'      => 'lis_sponsor',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_lis_sp_sub_id', 'value' => (int) $subscription_id ) ),
	) ) );
}

/** Cancelled or expired: the sponsor ends and the spot opens. */
function lis_directory_handle_sponsor_subscription_ended( $subscription ) {
	foreach ( lis_directory_get_sponsors_for_subscription( $subscription->get_id() ) as $sponsor ) {
		lis_directory_set_sponsor_status( $sponsor, 'expired' );
	}
}

/**
 * On hold (a renewal failed or wasn't paid): the card comes off and the spot
 * opens until it's paid (decision 2026-12-20). Unlike a listing, which keeps
 * showing while on hold (owner-visibility.php).
 */
function lis_directory_handle_sponsor_subscription_unpaid( $subscription ) {
	foreach ( lis_directory_get_sponsors_for_subscription( $subscription->get_id() ) as $sponsor ) {
		if ( 'active' === get_post_meta( $sponsor, '_lis_sp_status', true ) ) {
			lis_directory_set_sponsor_status( $sponsor, 'unpaid' );
		}
	}
}

/** A subscription that comes back (reactivated, or paid after failing) brings its sponsor back, if there's room. */
function lis_directory_handle_sponsor_subscription_reactivated( $subscription ) {
	foreach ( lis_directory_get_sponsors_for_subscription( $subscription->get_id() ) as $sponsor ) {
		if ( in_array( get_post_meta( $sponsor, '_lis_sp_status', true ), array( 'expired', 'unpaid' ), true ) ) {
			$result = lis_directory_set_sponsor_status( $sponsor, 'active' );
			if ( is_wp_error( $result ) ) {
				$subscription->add_order_note( 'Page sponsor: subscription is active again, but ' . $result->get_error_message() . ' Activate it by hand when a spot opens.' );
			}
		}
	}
}

function lis_directory_sponsor_order_thankyou( $order_id ) {
	$order = $order_id ? wc_get_order( $order_id ) : null;
	if ( ! $order ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$listing_id = (int) $item->get_meta( '_lis_sponsor_listing_id' );
		if ( ! $listing_id || ! lis_directory_is_sponsor_product( $item->get_product_id() ) ) {
			continue;
		}
		$placement = (string) get_post_meta( (int) $item->get_variation_id(), '_lis_sp_placement', true );
		$labels    = lis_directory_sponsor_placements();
		$live      = lis_directory_listing_is_sponsor( $listing_id, $placement );
		echo '<div class="woocommerce-message lis-sponsor-thanks">';
		echo '<strong>' . esc_html( get_the_title( $listing_id ) ) . '</strong> ';
		echo $live
			? esc_html( 'now sponsors the ' . ( $labels[ $placement ] ?? 'page' ) . '.' )
			: esc_html( 'will show on the ' . ( $labels[ $placement ] ?? 'page' ) . ' once the payment finishes processing.' );
		echo '</div>';
	}
}

/* ---------- [lis_sponsor_offer] ---------- */

/** The current user's business listings, published first. */
function lis_directory_sponsor_user_listings() {
	if ( ! is_user_logged_in() ) {
		return array();
	}
	$listings = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'author'         => get_current_user_id(),
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	$listings = array_values( array_filter( $listings, function ( $l ) {
		return ! function_exists( 'lis_directory_is_business_listing' ) || lis_directory_is_business_listing( $l->ID );
	} ) );
	usort( $listings, function ( $a, $b ) {
		return ( 'publish' === $b->post_status ) <=> ( 'publish' === $a->post_status );
	} );
	return $listings;
}

/**
 * A listing problem as a next step for the owner: the sentence after the
 * listing's name, a button label ('' = no button) and where it goes.
 *
 * 0.87.7: a free listing can't add a business card (a paid field, decision
 * 2026-12-19), so its card step points to the paid plans instead of an edit
 * form where the field is locked (decision 2026-12-21).
 */
function lis_directory_sponsor_problem_step( $problem, $listing_id = 0 ) {
	$edit  = ( $listing_id && function_exists( 'lis_directory_get_listing_edit_url' ) ) ? lis_directory_get_listing_edit_url( $listing_id ) : '';
	$card  = 'Add a business card image to the listing first. That image is the ad.';
	if ( $card === $problem && $listing_id && lis_directory_sponsor_card_locked( $listing_id ) ) {
		return array(
			'text'   => 'needs a business card image, which comes with a paid plan. That image is your ad.',
			'button' => 'See paid plans',
			'url'    => function_exists( 'lis_directory_vf_url' ) ? lis_directory_vf_url( 'plans' ) : '',
		);
	}
	$steps = array(
		$card                                     => array( 'needs a business card image first. That image is your ad.', 'Add a business card image' ),
		'The listing has to be published first.'  => array( 'has to be published before it can sponsor a page.', 'Finish your listing' ),
		'This listing already sponsors that page.' => array( 'already sponsors this page.', '' ),
	);
	if ( isset( $steps[ $problem ] ) ) {
		return array( 'text' => $steps[ $problem ][0], 'button' => $steps[ $problem ][1], 'url' => $edit );
	}
	return array( 'text' => '— ' . $problem, 'button' => 'Edit listing', 'url' => $edit );
}

/** Whether this owner can't add a business card to the listing (a free listing). */
function lis_directory_sponsor_card_locked( $listing_id ) {
	return function_exists( 'lis_directory_edit_profile_locked' ) && lis_directory_edit_profile_locked( (int) $listing_id );
}

/**
 * [lis_sponsor_offer] — the sponsor page: each page's open spots and prices,
 * and a form to buy one for one of your listings.
 */
function lis_directory_sponsor_offer_shortcode() {
	$placements = lis_directory_sponsor_placements();
	$want       = isset( $_GET['placement'] ) ? sanitize_key( wp_unslash( $_GET['placement'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$error      = isset( $_GET['lis_sp_error'] ) ? sanitize_text_field( wp_unslash( $_GET['lis_sp_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$listings   = lis_directory_sponsor_user_listings();
	$here       = get_permalink();

	ob_start();
	?>
	<div class="lis-sponsor-offer" id="lis-sponsor-offer">
		<div class="lis-sponsor-offer__intro">
			<div class="lis-sponsor-offer__intro-copy">
				<?php // A real headline in the Events / Jobs header style (0.87.4); the page's own title is hidden by CSS. ?>
				<p class="lis-sponsor-offer__kick">Sponsor a page</p>
				<h1 class="lis-sponsor-offer__h1">Get seen by<br>the whole <em>town</em>.</h1>
				<p class="lis-sponsor-offer__dek">Put your business in front of everyone checking what&rsquo;s on and who&rsquo;s hiring in Sandpoint. Your card sits in the header of the page you pick, one of up to <?php echo (int) lis_directory_sponsor_spots(); ?> local sponsors, shown one at a time.</p>
			</div>
			<div class="lis-sponsor-offer__preview" aria-hidden="true">
				<span class="lis-sponsor-offer__preview-ghost"></span>
				<span class="lis-sponsor-offer__preview-card">
					<span class="lis-sponsor-offer__preview-kicker">Sponsor</span>
					<span class="lis-sponsor-offer__preview-title">Your business card here</span>
					<span class="lis-sponsor-offer__preview-line">Links to your listing</span>
				</span>
			</div>
		</div>
		<?php if ( $error ) : ?>
			<p class="lis-sponsor-offer__error" role="alert"><?php echo esc_html( $error ); ?></p>
		<?php endif; ?>

		<div class="lis-sponsor-offer__pages">

		<?php foreach ( $placements as $placement => $label ) : ?>
			<?php
			$left    = lis_directory_sponsor_spots_left( $placement );
			$total   = lis_directory_sponsor_spots( $placement );
			$on_sale = array();
			foreach ( lis_directory_sponsor_billing_labels() as $period => $bill_label ) {
				if ( lis_directory_sponsor_is_on_sale( $placement, $period ) ) {
					$on_sale[ $period ] = lis_directory_sponsor_price_text( $placement, $period );
				}
			}
			?>
			<section id="lis-sp-<?php echo esc_attr( $placement ); ?>" class="lis-sponsor-offer__page<?php echo $want === $placement ? ' is-picked' : ''; ?>" aria-labelledby="lis-sp-h-<?php echo esc_attr( $placement ); ?>">
				<h2 id="lis-sp-h-<?php echo esc_attr( $placement ); ?>"><?php echo esc_html( $label ); ?></h2>
				<p class="lis-sponsor-offer__spots">
					<?php
					echo esc_html( $left > 0
						? sprintf( '%1$d of %2$d spots open', $left, $total )
						: sprintf( 'All %d spots are taken', $total ) );
					?>
				</p>

				<?php
				// 0.87.3: what you get and the price always show while a spot is on sale;
				// the form shows prices itself, so the list is left out when it's there.
				$ready    = array();
				$problems = array();
				if ( $left > 0 && $on_sale && $listings ) {
					foreach ( $listings as $l ) {
						$p = lis_directory_sponsor_listing_problem( $l->ID, $placement );
						if ( '' === $p ) {
							$ready[] = $l;
						} else {
							$problems[] = array( $l, $p );
						}
					}
				}
				$add_url = function_exists( 'lis_directory_add_listing_url' ) ? lis_directory_add_listing_url() : '';
				?>
				<?php if ( $left < 1 ) : ?>
					<?php // Sold out: nothing to buy. ?>
				<?php elseif ( ! $on_sale ) : ?>
					<p>Spots on this page aren't on sale yet.</p>
				<?php else : ?>
					<p class="lis-sponsor-offer__what">Your business card in the <?php echo esc_html( $label ); ?> header, linking to your directory listing.</p>
					<?php if ( ! $ready ) : ?>
						<ul class="lis-sponsor-offer__prices">
							<?php foreach ( $on_sale as $price ) : ?>
								<li><?php echo esc_html( $price ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( ! is_user_logged_in() ) : ?>
						<?php // Signed out (0.87.1): a real button. Log in returns to this page's box. ?>
						<a class="lis-sponsor-offer__buy" href="<?php echo esc_url( wp_login_url( add_query_arg( 'placement', $placement, $here ) . '#lis-sp-' . $placement ) ); ?>">Log in to sponsor</a>
						<?php if ( $add_url ) : ?>
							<p class="lis-sponsor-offer__alt">No listing yet? <a href="<?php echo esc_url( $add_url ); ?>">Add your business</a></p>
						<?php endif; ?>
					<?php elseif ( ! $listings ) : ?>
						<div class="lis-sponsor-offer__step">
							<p>A sponsor needs a business listing in the directory.</p>
							<?php if ( $add_url ) : ?>
								<a class="lis-sponsor-offer__buy" href="<?php echo esc_url( $add_url ); ?>">Add your business &rarr;</a>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<?php if ( $ready ) : ?>
							<form class="lis-sponsor-offer__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="lis_directory_sponsor_checkout" />
								<input type="hidden" name="lis_sp_placement" value="<?php echo esc_attr( $placement ); ?>" />
								<?php wp_nonce_field( 'lis_sponsor_checkout', 'lis_sp_nonce' ); ?>
								<label class="lis-sponsor-offer__label" for="lis-sp-listing-<?php echo esc_attr( $placement ); ?>">Listing</label>
								<select id="lis-sp-listing-<?php echo esc_attr( $placement ); ?>" name="lis_sp_listing_id">
									<?php foreach ( $ready as $l ) : ?>
										<option value="<?php echo (int) $l->ID; ?>"><?php echo esc_html( get_the_title( $l ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<fieldset class="lis-sponsor-offer__billing">
									<legend class="lis-sponsor-offer__label">Billing</legend>
									<?php $first = true; ?>
									<?php foreach ( $on_sale as $period => $price ) : ?>
										<label><input type="radio" name="lis_sp_billing" value="<?php echo esc_attr( $period ); ?>" <?php checked( $first ); ?> /> <?php echo esc_html( $price ); ?></label>
										<?php $first = false; ?>
									<?php endforeach; ?>
								</fieldset>
								<button type="submit" class="lis-sponsor-offer__buy">Sponsor the <?php echo esc_html( $label ); ?></button>
							</form>
							<?php if ( $problems ) : ?>
								<ul class="lis-sponsor-offer__problems">
									<?php foreach ( $problems as $pair ) : ?>
										<?php $step = lis_directory_sponsor_problem_step( $pair[1], $pair[0]->ID ); ?>
										<li><strong><?php echo esc_html( get_the_title( $pair[0] ) ); ?>:</strong> <?php echo esc_html( $pair[1] ); ?><?php if ( $step['url'] && $step['button'] ) : ?> <a href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( 'See paid plans' === $step['button'] ? 'See paid plans' : 'Edit listing' ); ?></a><?php endif; ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						<?php else : ?>
							<?php // No listing can sponsor yet (0.87.3): each one is a next step with a button. ?>
							<?php foreach ( $problems as $pair ) : ?>
								<?php
								$step = lis_directory_sponsor_problem_step( $pair[1], $pair[0]->ID );
								?>
								<div class="lis-sponsor-offer__step">
									<p><strong><?php echo esc_html( get_the_title( $pair[0] ) ); ?></strong> <?php echo esc_html( $step['text'] ); ?></p>
									<?php if ( $step['url'] && $step['button'] ) : ?>
										<a class="lis-sponsor-offer__buy" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['button'] ); ?> &rarr;</a>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
		</div>
	</div>
	<?php
	return lis_directory_get_sponsor_slot_styles_once() . ob_get_clean();
}
