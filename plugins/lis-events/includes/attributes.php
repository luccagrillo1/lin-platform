<?php
/**
 * Event tags (v1.11.0, idea 5): Free, Family friendly, 21+, Live music, Outdoors.
 *
 * A small fixed list kept in one meta key (_lis_attributes, comma-separated
 * keys) rather than a taxonomy, so the calendar can filter on it without new
 * archive pages or term admin. Two tags also follow from the category, so old
 * events get them without anyone re-editing:
 *   family   → in "Family & Kids"
 *   outdoors → in "Outdoor & Recreation"
 * The calendar's tag chips (calendar.js) narrow the view to events that carry
 * every chip that's on. Filters: `lis_events_attribute_choices` (the list),
 * `lis_events_attribute_category_slugs` (the category → tag map),
 * `lis_events_event_attributes` (final tags for one event).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** key => label, in display order. */
function lis_events_attribute_choices() {
	return (array) apply_filters( 'lis_events_attribute_choices', [
		'free'       => 'Free',
		'family'     => 'Family friendly',
		'21plus'     => '21+',
		'live_music' => 'Live music',
		'outdoors'   => 'Outdoors',
	] );
}

/** Sanitize an array or comma list of tag keys down to known keys, as a comma list. */
function lis_events_sanitize_attributes( $value ) {
	$keys = is_array( $value ) ? $value : explode( ',', (string) $value );
	$keys = array_map( 'sanitize_key', array_map( 'strval', $keys ) );
	$keys = array_values( array_intersect( array_keys( lis_events_attribute_choices() ), $keys ) );
	return implode( ',', $keys );
}

/** Tags an editor or submitter ticked, without the ones that follow from the category. */
function lis_events_get_stored_attributes( $post_id ) {
	$raw = (string) get_post_meta( $post_id, '_lis_attributes', true );
	return '' === $raw ? [] : explode( ',', lis_events_sanitize_attributes( $raw ) );
}

/** category slug => tag key. */
function lis_events_attribute_category_slugs() {
	return (array) apply_filters( 'lis_events_attribute_category_slugs', [
		'family-kids'        => 'family',
		'outdoor-recreation' => 'outdoors',
	] );
}

/**
 * Price / cost line (v1.11.0, idea 14): free text such as "Free", "$15",
 * "$10 advance, $15 door" or "Suggested donation". 60 characters at most.
 */
function lis_events_sanitize_price( $value ) {
	return trim( mb_substr( sanitize_text_field( (string) $value ), 0, 60 ) );
}

/** "Free", "free admission", "$0", "0.00", "No cover" → true. */
function lis_events_price_is_free( $price ) {
	$price = strtolower( trim( (string) $price ) );
	if ( '' === $price ) {
		return false;
	}
	return (bool) preg_match( '/^(free\b.*|\$?\s*0+(\.0+)?|no (cover|charge))$/', $price );
}

/** Every tag for an event: ticked + implied by its category or price. */
function lis_events_get_event_attributes( $post_id ) {
	$keys  = lis_events_get_stored_attributes( $post_id );
	if ( lis_events_price_is_free( get_post_meta( $post_id, '_lis_price', true ) ) ) {
		$keys[] = 'free';
	}
	$map   = lis_events_attribute_category_slugs();
	$terms = get_the_terms( $post_id, 'lis_event_category' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( isset( $map[ $term->slug ] ) ) {
				$keys[] = $map[ $term->slug ];
			}
		}
	}
	$keys  = apply_filters( 'lis_events_event_attributes', array_values( array_unique( $keys ) ), $post_id );
	$order = array_keys( lis_events_attribute_choices() );
	return array_values( array_intersect( $order, (array) $keys ) );
}

/** Checkbox group shared by the admin meta box and the public form. */
function lis_events_render_attribute_checkboxes( $name, $checked ) {
	$checked = (array) $checked;
	echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="" />';
	foreach ( lis_events_attribute_choices() as $key => $label ) {
		printf(
			'<label class="lis-attr-check"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label> ',
			esc_attr( $name ),
			esc_attr( $key ),
			checked( in_array( $key, $checked, true ), true, false ),
			esc_html( $label )
		);
	}
}

// ---- Admin: meta box + bulk "Add tag" / Don't miss ----------------------

add_filter( 'display_post_states', function ( $states, $post ) {
	if ( 'lis_event' === $post->post_type && get_post_meta( $post->ID, '_lis_featured', true ) ) {
		$states['lis_featured'] = "Don't miss";
	}
	return $states;
}, 10, 2 );

add_action( 'add_meta_boxes_lis_event', function () {
	add_meta_box( 'lis_event_attributes', 'Tags', 'lis_events_render_attributes_box', 'lis_event', 'side', 'default' );
} );

function lis_events_render_attributes_box( $post ) {
	// lis_event_nonce is printed by the Event Details box and checked on save.
	lis_events_render_attribute_checkboxes( '_lis_attributes', lis_events_get_stored_attributes( $post->ID ) );
	echo '<p class="description">Family friendly and Outdoors are added automatically for Family &amp; Kids and Outdoor &amp; Recreation events; Free when the price says free.</p>';
	// Featured (v1.11.0, idea 9).
	printf(
		'<hr><label><input type="checkbox" name="_lis_featured" value="1" %s /> <strong>Don&rsquo;t miss</strong></label><p class="description">Featured first in the This weekend strip and in &ldquo;Don&rsquo;t miss this week&rdquo; on the calendar.</p>',
		checked( (bool) get_post_meta( $post->ID, '_lis_featured', true ), true, false )
	);
}

add_filter( 'bulk_actions-edit-lis_event', function ( $actions ) {
	$actions['lis_featured_on']  = "Mark Don't miss";
	$actions['lis_featured_off'] = "Remove Don't miss";
	foreach ( lis_events_attribute_choices() as $key => $label ) {
		$actions[ 'lis_attr_add_' . $key ] = 'Add tag: ' . $label;
	}
	return $actions;
} );

add_filter( 'handle_bulk_actions-edit-lis_event', function ( $redirect_to, $action, $post_ids ) {
	if ( 'lis_featured_on' === $action || 'lis_featured_off' === $action ) {
		$done = 0;
		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;
			if ( 'lis_event' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}
			update_post_meta( $post_id, '_lis_featured', 'lis_featured_on' === $action ? '1' : '0' );
			$done++;
		}
		return add_query_arg( 'lis_attr_tagged', $done, remove_query_arg( 'lis_attr_tagged', $redirect_to ) );
	}
	if ( 0 !== strpos( $action, 'lis_attr_add_' ) ) {
		return $redirect_to;
	}
	$key = substr( $action, strlen( 'lis_attr_add_' ) );
	if ( ! isset( lis_events_attribute_choices()[ $key ] ) ) {
		return $redirect_to;
	}
	$done = 0;
	foreach ( $post_ids as $post_id ) {
		$post_id = (int) $post_id;
		if ( 'lis_event' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$keys   = lis_events_get_stored_attributes( $post_id );
		$keys[] = $key;
		update_post_meta( $post_id, '_lis_attributes', lis_events_sanitize_attributes( $keys ) );
		clean_post_cache( $post_id );
		$done++;
	}
	return add_query_arg( 'lis_attr_tagged', $done, remove_query_arg( 'lis_attr_tagged', $redirect_to ) );
}, 10, 3 );

add_action( 'admin_notices', function () {
	if ( ! isset( $_GET['lis_attr_tagged'] ) ) {
		return;
	}
	$n = (int) $_GET['lis_attr_tagged'];
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( '%d event%s updated.', $n, 1 === $n ? '' : 's' ) ) . '</p></div>';
} );
