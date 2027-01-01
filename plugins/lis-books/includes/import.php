<?php
/**
 * Bulk expense importer — paste one expense per line and create them all at
 * once, dated to a single day. Handy for catching up a whole period of expenses
 * without clicking through the Add Expense form repeatedly.
 *
 * Line format (pipe-delimited):  Title | Amount | Category
 *   Category is optional. Amount may include $ and commas. New categories are
 *   created automatically.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse and create expenses from the pasted block. Returns a result summary.
 *
 * @return array{created:int,total:float,skipped:array<int,string>}
 */
function lis_books_do_import( $raw, $date ) {
	$created = 0;
	$total   = 0.0;
	$skipped = array();

	$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}

		$parts = array_map( 'trim', explode( '|', $line ) );
		$title = isset( $parts[0] ) ? sanitize_text_field( $parts[0] ) : '';
		$amt   = isset( $parts[1] ) ? $parts[1] : '';
		$cat   = isset( $parts[2] ) ? sanitize_text_field( $parts[2] ) : '';

		// Need at least a title and a parseable amount.
		if ( '' === $title || '' === trim( (string) $amt ) ) {
			$skipped[] = $line;
			continue;
		}
		$amount = lis_books_parse_money( $amt );

		$post_id = wp_insert_post( array(
			'post_type'   => 'lis_expense',
			'post_status' => 'publish',
			'post_title'  => $title,
		), true );

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			$skipped[] = $line;
			continue;
		}

		update_post_meta( $post_id, '_lisb_date', $date );
		update_post_meta( $post_id, '_lisb_amount', (string) $amount );
		if ( '' !== $cat ) {
			lis_books_set_expense_category_by_name( $post_id, $cat );
		}

		$created++;
		$total += $amount;
	}

	return array(
		'created' => $created,
		'total'   => round( $total, 2 ),
		'skipped' => $skipped,
	);
}

function lis_books_render_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$result = null;
	$data   = '';
	$date   = current_time( 'Y' ) . '-01-01';

	if ( isset( $_POST['lisb_import_submit'] ) ) {
		check_admin_referer( 'lisb_import' );
		$date   = lis_books_sanitize_date( isset( $_POST['lisb_import_date'] ) ? wp_unslash( $_POST['lisb_import_date'] ) : '' );
		$date   = $date ?: ( current_time( 'Y' ) . '-01-01' );
		$raw    = isset( $_POST['lisb_import_data'] ) ? wp_unslash( $_POST['lisb_import_data'] ) : '';
		$result = lis_books_do_import( $raw, $date );
		// On success we clear the box; on partial failure keep the skipped lines
		// so they can be fixed and re-run.
		$data = empty( $result['skipped'] ) ? '' : implode( "\n", $result['skipped'] );
	}
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Import Expenses</h1>

		<?php if ( $result ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>Imported <strong><?php echo (int) $result['created']; ?></strong> expense<?php echo 1 === $result['created'] ? '' : 's'; ?> totaling <strong><?php echo esc_html( lis_books_money( $result['total'] ) ); ?></strong>, dated <?php echo esc_html( $date ); ?>.</p>
			</div>
			<?php if ( ! empty( $result['skipped'] ) ) : ?>
				<div class="notice notice-warning">
					<p><?php echo (int) count( $result['skipped'] ); ?> line<?php echo 1 === count( $result['skipped'] ) ? '' : 's'; ?> skipped (need a title and an amount). They're left in the box below to fix and re-run.</p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'lisb_import' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="lisb_import_date">Date for all rows</label></th>
					<td><input type="date" id="lisb_import_date" name="lisb_import_date" value="<?php echo esc_attr( $date ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="lisb_import_data">Expenses</label></th>
					<td>
						<textarea id="lisb_import_data" name="lisb_import_data" rows="14" class="large-text code" placeholder="Title | Amount | Category&#10;Website construction | 1000 | Website Construction&#10;2nd Ave Pizza | 70 | Entertainment"><?php echo esc_textarea( $data ); ?></textarea>
						<p class="description">One expense per line: <code>Title | Amount | Category</code>. Category is optional and is created if it doesn't exist. Amounts may include <code>$</code> and commas.</p>
					</td>
				</tr>
			</table>
			<p><button type="submit" name="lisb_import_submit" class="button button-primary">Import expenses</button></p>
		</form>
	</div>
	<?php
}
