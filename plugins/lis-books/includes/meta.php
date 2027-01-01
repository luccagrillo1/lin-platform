<?php
/**
 * Meta boxes for the ledger CPTs, driven by a single field registry so adding a
 * field is a one-line change. All meta keys use the `_lisb_` prefix and are
 * sanitised per type on save.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field registry: post_type => [ meta_key => [ label, type, (choices) ] ].
 * Supported types: date, money, text, textarea, email, number, select, checkbox.
 */
function lis_books_field_registry() {
	return array(
		'lis_expense' => array(
			'_lisb_date'     => array( 'label' => 'Date', 'type' => 'date' ),
			'_lisb_amount'   => array( 'label' => 'Amount', 'type' => 'money' ),
			'_lisb_category' => array( 'label' => 'Category', 'type' => 'expense_cat' ),
			'_lisb_notes'    => array( 'label' => 'Notes', 'type' => 'textarea' ),
		),
		'lis_ext_income' => array(
			'_lisb_date'   => array( 'label' => 'Date', 'type' => 'date' ),
			'_lisb_amount' => array( 'label' => 'Amount', 'type' => 'money' ),
			'_lisb_source' => array( 'label' => 'Source', 'type' => 'text' ),
			'_lisb_notes'  => array( 'label' => 'Notes', 'type' => 'textarea' ),
		),
		'lis_lead_project' => array(
			'_lisb_date'      => array( 'label' => 'Date', 'type' => 'date' ),
			'_lisb_take_home' => array( 'label' => 'My take-home on this project', 'type' => 'money' ),
			'_lisb_client'    => array( 'label' => 'Client', 'type' => 'text' ),
			'_lisb_notes'     => array( 'label' => 'Notes', 'type' => 'textarea' ),
		),
		'lis_payee' => array(
			'_lisb_rule_type'  => array(
				'label'   => 'Payout rule',
				'type'    => 'select',
				'choices' => array(
					'percent' => 'Percent of monthly business net',
					'fixed'   => 'Fixed amount per month',
				),
			),
			'_lisb_rule_value' => array( 'label' => 'Rule value (e.g. 20 for 20%, or a dollar amount)', 'type' => 'number' ),
			'_lisb_email'      => array( 'label' => 'Email', 'type' => 'email' ),
			'_lisb_active'     => array( 'label' => 'Active (include in monthly payouts)', 'type' => 'checkbox' ),
		),
	);
}

add_action( 'add_meta_boxes', 'lis_books_add_meta_boxes' );

function lis_books_add_meta_boxes() {
	foreach ( lis_books_field_registry() as $post_type => $fields ) {
		add_meta_box(
			'lis_books_details',
			'Details',
			'lis_books_render_meta_box',
			$post_type,
			'normal',
			'high'
		);
	}

	// Lead projects show the computed payback as a read-only helper.
	add_meta_box(
		'lis_books_payback',
		'Business payback',
		'lis_books_render_payback_box',
		'lis_lead_project',
		'side',
		'default'
	);
}

function lis_books_render_meta_box( $post ) {
	$registry = lis_books_field_registry();
	if ( ! isset( $registry[ $post->post_type ] ) ) {
		return;
	}
	wp_nonce_field( 'lis_books_save_meta', 'lis_books_meta_nonce' );

	echo '<table class="form-table"><tbody>';
	foreach ( $registry[ $post->post_type ] as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		if ( 'expense_cat' === $field['type'] ) {
			lis_books_render_expense_cat_field( $post, $value );
		} else {
			lis_books_render_field( $key, $field, $value );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

function lis_books_render_field( $key, $field, $value ) {
	$id   = esc_attr( $key );
	$name = esc_attr( $key );

	switch ( $field['type'] ) {
		case 'textarea':
			printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', $id, $name, esc_textarea( $value ) );
			break;

		case 'select':
			echo '<select id="' . $id . '" name="' . $name . '">';
			foreach ( $field['choices'] as $opt_val => $opt_label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $opt_val ), selected( $value, $opt_val, false ), esc_html( $opt_label ) );
			}
			echo '</select>';
			break;

		case 'checkbox':
			printf( '<input type="checkbox" id="%s" name="%s" value="1" %s />', $id, $name, checked( $value, '1', false ) );
			break;

		case 'date':
			$value = $value ? $value : current_time( 'Y-m-d' );
			printf( '<input type="date" id="%s" name="%s" value="%s" />', $id, $name, esc_attr( $value ) );
			break;

		case 'money':
		case 'number':
			printf( '<input type="text" inputmode="decimal" id="%s" name="%s" value="%s" class="regular-text" />', $id, $name, esc_attr( $value ) );
			break;

		case 'email':
			printf( '<input type="email" id="%s" name="%s" value="%s" class="regular-text" />', $id, $name, esc_attr( $value ) );
			break;

		default: // text
			printf( '<input type="text" id="%s" name="%s" value="%s" class="regular-text" />', $id, $name, esc_attr( $value ) );
	}
}

/**
 * Category control for expenses: a single-select dropdown of existing
 * categories, plus an "Add new…" option that reveals a text field. Selection is
 * stored as a `lis_expense_cat` term (so it's reusable); the name is also
 * mirrored into `_lisb_category` meta for the list column and any older reads.
 */
function lis_books_render_expense_cat_field( $post, $legacy_value ) {
	$terms   = get_terms( array( 'taxonomy' => 'lis_expense_cat', 'hide_empty' => false ) );
	$terms   = is_wp_error( $terms ) ? array() : $terms;
	$current = wp_get_object_terms( $post->ID, 'lis_expense_cat', array( 'fields' => 'ids' ) );
	$current = ( ! is_wp_error( $current ) && ! empty( $current ) ) ? (int) $current[0] : 0;
	?>
	<select id="lisb-expcat" name="_lisb_category">
		<option value="">— Select —</option>
		<?php foreach ( $terms as $term ) : ?>
			<option value="<?php echo (int) $term->term_id; ?>" <?php selected( $current, $term->term_id ); ?>>
				<?php echo esc_html( $term->name ); ?>
			</option>
		<?php endforeach; ?>
		<option value="__new__">➕ Add new…</option>
	</select>
	<input type="text" id="lisb-expcat-new" name="_lisb_category_new" value="" placeholder="New category name" class="regular-text" style="display:none;margin-top:6px;" />
	<?php if ( ! $current && $legacy_value ) : ?>
		<p class="description">Previously: <?php echo esc_html( $legacy_value ); ?> — pick or re-add it above to convert it.</p>
	<?php endif; ?>
	<script>
	( function () {
		var sel = document.getElementById( 'lisb-expcat' ),
			nw  = document.getElementById( 'lisb-expcat-new' );
		if ( ! sel || ! nw ) { return; }
		function toggle() {
			var isNew = ( '__new__' === sel.value );
			nw.style.display = isNew ? '' : 'none';
			if ( isNew ) { nw.focus(); }
		}
		sel.addEventListener( 'change', toggle );
		toggle();
	} )();
	</script>
	<?php
}

function lis_books_render_payback_box( $post ) {
	$take_home = lis_books_parse_money( get_post_meta( $post->ID, '_lisb_take_home', true ) );
	$fraction  = lis_books_payback_fraction();
	$payback   = round( $take_home * $fraction, 2 );
	echo '<p>' . esc_html( sprintf( '%s%% of take-home flows back to the business:', rtrim( rtrim( number_format( $fraction * 100, 2 ), '0' ), '.' ) ) ) . '</p>';
	echo '<p style="font-size:1.4em;font-weight:600;margin:0;">' . esc_html( lis_books_money( $payback ) ) . '</p>';
	echo '<p class="description">Recalculated live from the take-home and the payback rate in Books &rarr; Settings.</p>';
}

/**
 * Save handler — one per registered CPT so save_post fires narrowly.
 */
add_action( 'save_post', 'lis_books_save_meta', 10, 2 );

function lis_books_save_meta( $post_id, $post ) {
	$registry = lis_books_field_registry();
	if ( ! isset( $registry[ $post->post_type ] ) ) {
		return;
	}
	if ( ! isset( $_POST['lis_books_meta_nonce'] ) || ! wp_verify_nonce( $_POST['lis_books_meta_nonce'], 'lis_books_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( $registry[ $post->post_type ] as $key => $field ) {
		if ( 'expense_cat' === $field['type'] ) {
			lis_books_save_expense_cat( $post_id );
			continue;
		}

		$clean = lis_books_sanitize_field_value( $field, isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : null );

		if ( 'checkbox' === $field['type'] ) {
			// Checkboxes need explicit clear when unchecked (absent from POST).
			if ( '1' === $clean ) {
				update_post_meta( $post_id, $key, '1' );
			} else {
				delete_post_meta( $post_id, $key );
			}
			continue;
		}

		if ( null === $clean || '' === $clean ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $clean );
		}
	}
}

/**
 * Resolve the expense-category control on save: an existing term id, a new term
 * name ("Add new…"), or empty. Assigns the term and mirrors its name into
 * `_lisb_category` meta.
 */
function lis_books_save_expense_cat( $post_id ) {
	$choice = isset( $_POST['_lisb_category'] ) ? sanitize_text_field( wp_unslash( $_POST['_lisb_category'] ) ) : '';
	$new    = isset( $_POST['_lisb_category_new'] ) ? sanitize_text_field( wp_unslash( $_POST['_lisb_category_new'] ) ) : '';

	$name = '';

	if ( '__new__' === $choice ) {
		$name = trim( $new );
	} elseif ( ctype_digit( $choice ) && (int) $choice > 0 ) {
		$term = get_term( (int) $choice, 'lis_expense_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$name = $term->name;
		}
	}

	lis_books_set_expense_category_by_name( $post_id, $name );
}

/**
 * Assign an expense category by name: find or create the `lis_expense_cat` term,
 * attach it to the post, and mirror the name into `_lisb_category` meta. An empty
 * name clears the category. Shared by the edit screen and the importer.
 */
function lis_books_set_expense_category_by_name( $post_id, $name ) {
	$name = trim( (string) $name );

	if ( '' === $name ) {
		wp_set_object_terms( $post_id, array(), 'lis_expense_cat', false );
		delete_post_meta( $post_id, '_lisb_category' );
		return;
	}

	$existing = get_term_by( 'name', $name, 'lis_expense_cat' );
	if ( $existing ) {
		$term_id = (int) $existing->term_id;
	} else {
		$created = wp_insert_term( $name, 'lis_expense_cat' );
		$term_id = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
	}

	if ( $term_id ) {
		wp_set_object_terms( $post_id, array( $term_id ), 'lis_expense_cat', false );
		update_post_meta( $post_id, '_lisb_category', $name );
	}
}

function lis_books_sanitize_field_value( $field, $raw ) {
	switch ( $field['type'] ) {
		case 'checkbox':
			return ( '1' === (string) $raw ) ? '1' : '';
		case 'money':
		case 'number':
			return ( null === $raw || '' === $raw ) ? '' : (string) lis_books_parse_money( $raw );
		case 'email':
			return sanitize_email( (string) $raw );
		case 'textarea':
			return sanitize_textarea_field( (string) $raw );
		case 'date':
			$raw = (string) $raw;
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
		case 'select':
			$raw = sanitize_key( (string) $raw );
			return isset( $field['choices'][ $raw ] ) ? $raw : '';
		default:
			return sanitize_text_field( (string) $raw );
	}
}
