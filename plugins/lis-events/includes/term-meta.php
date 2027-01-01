<?php
/**
 * Term meta: per-category color.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_get_color_palette() {
	return [
		'#433663', // Indigo
		'#5E7F39', // Olive
		'#9A4F3C', // Rust
		'#2A686F', // Teal
		'#8C742C', // Ochre
		'#39597F', // Slate blue
		'#39744D', // Moss
		'#96547E', // Plum
	];
}

function lis_events_get_category_color( $term_id ) {
	$color = get_term_meta( $term_id, 'lis_event_color', true );
	if ( $color && preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
		return $color;
	}
	$palette = lis_events_get_color_palette();
	return $palette[ (int) $term_id % count( $palette ) ];
}

/**
 * Enqueue core wp-color-picker on the category add/edit screens (v1.5.0).
 *
 * A native <input type="color"> can't represent "no color chosen" — an empty
 * value silently coerces to #000000 in the browser, so there is no way to
 * distinguish "the admin picked black" from "the admin picked nothing." A
 * plain text input enhanced with WordPress's own bundled color picker can be
 * genuinely empty, which is what "use the palette" needs to mean.
 */
function lis_events_enqueue_color_picker( $hook ) {
	if ( $hook !== 'edit-tags.php' && $hook !== 'term.php' ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || $screen->taxonomy !== 'lis_event_category' ) {
		return;
	}

	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script( 'wp-color-picker', '
		jQuery( function ( $ ) {
			$( ".lis-event-color-field" ).wpColorPicker( { defaultColor: false } );
		} );
	' );
}
add_action( 'admin_enqueue_scripts', 'lis_events_enqueue_color_picker' );

function lis_events_term_color_add_field() {
	?>
	<div class="form-field term-color-wrap">
		<label for="lis_event_color">Color</label>
		<input type="text" name="lis_event_color" id="lis_event_color" class="lis-event-color-field" value="" />
		<p>Optional. Leave blank to auto-assign a color from the palette. Set one to override it for this category.</p>
	</div>
	<?php
}
add_action( 'lis_event_category_add_form_fields', 'lis_events_term_color_add_field' );

function lis_events_term_color_edit_field( $term ) {
	// Raw meta only — no fallback to the resolved/palette color here. Pre-filling
	// the computed fallback is what caused the original bug: saving the form
	// unchanged wrote that fallback back as an explicit, permanent override, so
	// nearly every category ended up "colored" without anyone deliberately
	// choosing a color. An empty field must stay empty until someone picks one.
	$current = get_term_meta( $term->term_id, 'lis_event_color', true );
	?>
	<tr class="form-field">
		<th><label for="lis_event_color">Color</label></th>
		<td>
			<input type="text" name="lis_event_color" id="lis_event_color" class="lis-event-color-field" value="<?php echo esc_attr( $current ); ?>" />
			<p class="description">Optional. Leave blank (or use the picker's Clear button) to use the auto-assigned palette color instead.</p>
		</td>
	</tr>
	<?php
}
add_action( 'lis_event_category_edit_form_fields', 'lis_events_term_color_edit_field' );

function lis_events_save_term_color( $term_id ) {
	if ( ! isset( $_POST['lis_event_color'] ) ) {
		return;
	}
	$color = trim( sanitize_text_field( wp_unslash( $_POST['lis_event_color'] ) ) );

	// A blank field means "no override" — delete the meta rather than saving an
	// empty string, since an empty string can still read as "set" depending on
	// how a getter checks for presence.
	if ( $color === '' ) {
		delete_term_meta( $term_id, 'lis_event_color' );
		return;
	}

	if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
		update_term_meta( $term_id, 'lis_event_color', $color );
	}
}
add_action( 'created_lis_event_category', 'lis_events_save_term_color' );
add_action( 'edited_lis_event_category', 'lis_events_save_term_color' );

function lis_events_term_color_column( $columns ) {
	$new = [];
	foreach ( $columns as $key => $label ) {
		if ( $key === 'name' ) {
			$new[ $key ]   = $label;
			$new['color']  = 'Color';
		} else {
			$new[ $key ] = $label;
		}
	}
	return $new;
}
add_filter( 'manage_edit-lis_event_category_columns', 'lis_events_term_color_column' );

function lis_events_term_color_column_content( $content, $column, $term_id ) {
	if ( $column === 'color' ) {
		$color = lis_events_get_category_color( $term_id );
		$content = '<span style="display:inline-block;width:20px;height:20px;border-radius:3px;background:' . esc_attr( $color ) . ';border:1px solid #ccc;vertical-align:middle;"></span> <code style="margin-left:4px;">' . esc_html( $color ) . '</code>';
	}
	return $content;
}
add_filter( 'manage_lis_event_category_custom_column', 'lis_events_term_color_column_content', 10, 3 );
