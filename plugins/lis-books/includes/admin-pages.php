<?php
/**
 * The "Books" admin menu: a monthly Summary dashboard, a Payouts screen that
 * turns the computed cuts into trackable payout records, and a Settings page.
 * The ledger CPTs attach themselves to this menu via `show_in_menu`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'lis_books_admin_menu' );

function lis_books_admin_menu() {
	add_menu_page(
		'LIS Books',
		'LIS Books',
		'manage_options',
		LIS_BOOKS_MENU,
		'lis_books_render_summary_page',
		'dashicons-chart-area',
		56
	);

	// First submenu shares the parent slug so "Summary" is the landing page.
	add_submenu_page( LIS_BOOKS_MENU, 'Monthly Summary', 'Summary', 'manage_options', LIS_BOOKS_MENU, 'lis_books_render_summary_page' );
	add_submenu_page( LIS_BOOKS_MENU, 'Payouts', 'Payouts', 'manage_options', 'lis-books-payouts', 'lis_books_render_payouts_page' );
	add_submenu_page( LIS_BOOKS_MENU, 'Catch-up', 'Catch-up', 'manage_options', 'lis-books-catchup', 'lis_books_render_catchup_page' );
	add_submenu_page( LIS_BOOKS_MENU, 'Reports', 'Reports', 'manage_options', 'lis-books-reports', 'lis_books_render_reports_page' );
	add_submenu_page( LIS_BOOKS_MENU, 'Import Expenses', 'Import', 'manage_options', 'lis-books-import', 'lis_books_render_import_page' );
	add_submenu_page( LIS_BOOKS_MENU, 'Settings', 'Settings', 'manage_options', 'lis-books-settings', 'lis_books_render_settings_page' );
}

add_action( 'admin_enqueue_scripts', 'lis_books_admin_assets' );
function lis_books_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'lis-books' ) ) {
		return;
	}
	wp_enqueue_style( 'lis-books-admin', LIS_BOOKS_URL . 'assets/css/admin.css', array(), LIS_BOOKS_VERSION );
}

/**
 * Shared month-picker form. Reads the ?month GET param.
 */
function lis_books_month_picker( $page, $selected ) {
	echo '<form method="get" class="lis-books-monthbar">';
	echo '<input type="hidden" name="page" value="' . esc_attr( $page ) . '" />';
	echo '<label for="lis-books-month">Month: </label>';
	echo '<select id="lis-books-month" name="month" onchange="this.form.submit()">';
	foreach ( lis_books_month_options() as $ym ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $ym ), selected( $selected, $ym, false ), esc_html( lis_books_month_label( $ym ) ) );
	}
	echo '</select> <noscript><button class="button">Go</button></noscript>';
	echo '</form>';
}

/* ============================ Summary ============================ */

function lis_books_render_summary_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$ym      = lis_books_sanitize_month( isset( $_GET['month'] ) ? wp_unslash( $_GET['month'] ) : '' );
	$summary = lis_books_month_summary( $ym );
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Monthly Summary</h1>
		<?php lis_books_month_picker( LIS_BOOKS_MENU, $ym ); ?>

		<?php if ( ! lis_books_wc_active() ) : ?>
			<div class="notice notice-warning inline"><p>WooCommerce isn't active, so store revenue shows as $0.00. Everything else still works.</p></div>
		<?php endif; ?>

		<h2><?php echo esc_html( lis_books_month_label( $ym ) ); ?></h2>

		<table class="widefat striped lis-books-summary">
			<tbody>
				<tr>
					<td>WooCommerce income <span class="description">(net of refunds, <?php echo (int) $summary['wc_order_count']; ?> orders)</span></td>
					<td class="amt"><?php echo esc_html( lis_books_money( $summary['wc_income'] ) ); ?></td>
				</tr>
				<tr>
					<td>External income</td>
					<td class="amt"><?php echo esc_html( lis_books_money( $summary['ext_income'] ) ); ?></td>
				</tr>
				<tr>
					<td>Expenses</td>
					<td class="amt">−<?php echo esc_html( lis_books_money( $summary['expenses'] ) ); ?></td>
				</tr>
				<tr class="total">
					<td><strong>Business net</strong> <span class="description">(base for payouts)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $summary['business_net'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>

		<h3>Payouts</h3>
		<?php if ( empty( $summary['payouts'] ) ) : ?>
			<p class="description">No active payees yet. Add people under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lis_payee' ) ); ?>">Payees</a>.</p>
		<?php else : ?>
			<table class="widefat striped lis-books-summary">
				<tbody>
				<?php foreach ( $summary['payouts'] as $p ) : ?>
					<tr>
						<td>
							<?php echo esc_html( $p['name'] ); ?>
							<span class="description">
								<?php
								echo 'fixed' === $p['type']
									? esc_html( lis_books_money( $p['value'] ) . ' / month' )
									: esc_html( rtrim( rtrim( number_format( $p['value'], 2 ), '0' ), '.' ) . '% of net' );
								?>
							</span>
						</td>
						<td class="amt"><?php echo esc_html( lis_books_money( $p['amount'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
					<tr class="total">
						<td><strong>Total payouts</strong></td>
						<td class="amt"><strong><?php echo esc_html( lis_books_money( $summary['payout_total'] ) ); ?></strong></td>
					</tr>
				</tbody>
			</table>
			<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=lis-books-payouts&month=' . $ym ) ); ?>">Go to Payouts →</a></p>
		<?php endif; ?>

		<h3>Lead-project paybacks <span class="description">(downstream — into the business, excluded from the payout base)</span></h3>
		<table class="widefat striped lis-books-summary">
			<tbody>
				<tr>
					<td>Your lead-project take-home this month</td>
					<td class="amt"><?php echo esc_html( lis_books_money( $summary['lead_take_home'] ) ); ?></td>
				</tr>
				<tr class="total">
					<td><strong>Payback to business</strong> <span class="description">(<?php echo esc_html( rtrim( rtrim( number_format( lis_books_payback_fraction() * 100, 2 ), '0' ), '.' ) ); ?>%)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $summary['payback'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>

		<table class="widefat lis-books-summary lis-books-bottomline">
			<tbody>
				<tr class="total">
					<td><strong>Business keeps</strong> <span class="description">(net − payouts + paybacks)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $summary['business_retained'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>
	</div>
	<?php
}

/* ============================ Payouts ============================ */

function lis_books_render_payouts_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$ym      = lis_books_sanitize_month( isset( $_GET['month'] ) ? wp_unslash( $_GET['month'] ) : '' );
	$summary = lis_books_month_summary( $ym );
	$recorded = lis_books_recorded_payouts( $ym );
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Payouts</h1>
		<?php lis_books_month_picker( 'lis-books-payouts', $ym ); ?>

		<?php if ( isset( $_GET['lisb_notice'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['lisb_notice'] ) ) ); ?></p></div>
		<?php endif; ?>

		<h2><?php echo esc_html( lis_books_month_label( $ym ) ); ?> — computed</h2>
		<p class="description">Business net this month: <strong><?php echo esc_html( lis_books_money( $summary['business_net'] ) ); ?></strong></p>

		<?php if ( empty( $summary['payouts'] ) ) : ?>
			<p>No active payees. Add people under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lis_payee' ) ); ?>">Payees</a> first.</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th>Payee</th><th>Rule</th><th class="amt">Amount</th><th>Recorded?</th></tr></thead>
				<tbody>
				<?php foreach ( $summary['payouts'] as $p ) :
					$existing = isset( $recorded[ $p['payee_id'] ] ) ? $recorded[ $p['payee_id'] ] : null; ?>
					<tr>
						<td><?php echo esc_html( $p['name'] ); ?></td>
						<td><?php echo 'fixed' === $p['type'] ? esc_html( lis_books_money( $p['value'] ) . ' / month' ) : esc_html( rtrim( rtrim( number_format( $p['value'], 2 ), '0' ), '.' ) . '% of net' ); ?></td>
						<td class="amt"><?php echo esc_html( lis_books_money( $p['amount'] ) ); ?></td>
						<td>
							<?php
							if ( $existing ) {
								$status = get_post_meta( $existing->ID, '_lisb_status', true ) ?: 'pending';
								echo esc_html( ucfirst( $status ) . ' — ' . lis_books_money( lis_books_parse_money( get_post_meta( $existing->ID, '_lisb_amount', true ) ) ) );
							} else {
								echo '—';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1em;">
				<input type="hidden" name="action" value="lis_books_record_payouts" />
				<input type="hidden" name="month" value="<?php echo esc_attr( $ym ); ?>" />
				<?php wp_nonce_field( 'lis_books_record_payouts_' . $ym ); ?>
				<button type="submit" class="button button-primary">Record these payouts for <?php echo esc_html( lis_books_month_label( $ym ) ); ?></button>
				<span class="description">Creates one payout record per payee (skips any already recorded this month).</span>
			</form>
		<?php endif; ?>

		<h2>Recorded payouts — <?php echo esc_html( lis_books_month_label( $ym ) ); ?></h2>
		<?php if ( empty( $recorded ) ) : ?>
			<p class="description">None recorded yet for this month.</p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th>Payee</th><th class="amt">Amount</th><th>Status</th><th>Action</th></tr></thead>
				<tbody>
				<?php foreach ( $recorded as $payout ) :
					$status = get_post_meta( $payout->ID, '_lisb_status', true ) ?: 'pending'; ?>
					<tr>
						<td><?php echo esc_html( get_the_title( get_post_meta( $payout->ID, '_lisb_payee_id', true ) ) ?: '(deleted payee)' ); ?></td>
						<td class="amt"><?php echo esc_html( lis_books_money( lis_books_parse_money( get_post_meta( $payout->ID, '_lisb_amount', true ) ) ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $status ) ); ?></td>
						<td>
							<?php if ( 'paid' !== $status ) :
								$url = wp_nonce_url( admin_url( 'admin-post.php?action=lis_books_mark_paid&payout=' . $payout->ID . '&month=' . $ym ), 'lis_books_mark_paid_' . $payout->ID ); ?>
								<a class="button button-small" href="<?php echo esc_url( $url ); ?>">Mark paid</a>
							<?php else : ?>
								<span class="description">Paid <?php echo esc_html( get_post_meta( $payout->ID, '_lisb_paid_date', true ) ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Recorded payouts for a month, keyed by payee_id.
 *
 * @return array<int,WP_Post>
 */
function lis_books_recorded_payouts( $ym ) {
	$posts = get_posts( array(
		'post_type'      => 'lis_payout',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_query'     => array(
			array( 'key' => '_lisb_month', 'value' => $ym, 'compare' => '=' ),
		),
	) );
	$out = array();
	foreach ( $posts as $p ) {
		$out[ (int) get_post_meta( $p->ID, '_lisb_payee_id', true ) ] = $p;
	}
	return $out;
}

add_action( 'admin_post_lis_books_record_payouts', 'lis_books_handle_record_payouts' );
function lis_books_handle_record_payouts() {
	$ym = lis_books_sanitize_month( isset( $_POST['month'] ) ? wp_unslash( $_POST['month'] ) : '' );
	check_admin_referer( 'lis_books_record_payouts_' . $ym );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}

	$summary  = lis_books_month_summary( $ym );
	$existing = lis_books_recorded_payouts( $ym );
	$created  = 0;

	foreach ( $summary['payouts'] as $p ) {
		if ( isset( $existing[ $p['payee_id'] ] ) ) {
			continue; // Already recorded — don't duplicate.
		}
		$post_id = wp_insert_post( array(
			'post_type'   => 'lis_payout',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s — %s', $p['name'], lis_books_month_label( $ym ) ),
		) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, '_lisb_month', $ym );
			update_post_meta( $post_id, '_lisb_payee_id', (int) $p['payee_id'] );
			update_post_meta( $post_id, '_lisb_amount', (string) $p['amount'] );
			update_post_meta( $post_id, '_lisb_status', 'pending' );
			$created++;
		}
	}

	$notice = $created ? sprintf( 'Recorded %d payout(s).', $created ) : 'Nothing new to record — all payees already have a payout this month.';
	wp_safe_redirect( admin_url( 'admin.php?page=lis-books-payouts&month=' . $ym . '&lisb_notice=' . rawurlencode( $notice ) ) );
	exit;
}

add_action( 'admin_post_lis_books_mark_paid', 'lis_books_handle_mark_paid' );
function lis_books_handle_mark_paid() {
	$payout_id = isset( $_GET['payout'] ) ? (int) $_GET['payout'] : 0;
	check_admin_referer( 'lis_books_mark_paid_' . $payout_id );
	if ( ! $payout_id || ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	update_post_meta( $payout_id, '_lisb_status', 'paid' );
	update_post_meta( $payout_id, '_lisb_paid_date', current_time( 'Y-m-d' ) );

	$ym = lis_books_sanitize_month( isset( $_GET['month'] ) ? wp_unslash( $_GET['month'] ) : '' );
	wp_safe_redirect( admin_url( 'admin.php?page=lis-books-payouts&month=' . $ym . '&lisb_notice=' . rawurlencode( 'Marked paid.' ) ) );
	exit;
}

/* ============================ Catch-up ============================ */

function lis_books_render_catchup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Defaults: start of the current year through today.
	$today        = current_time( 'Y-m-d' );
	$year_start   = current_time( 'Y' ) . '-01-01';
	$from         = lis_books_sanitize_date( isset( $_GET['from'] ) ? wp_unslash( $_GET['from'] ) : '' ) ?: $year_start;
	$to           = lis_books_sanitize_date( isset( $_GET['to'] ) ? wp_unslash( $_GET['to'] ) : '' ) ?: $today;
	$ran          = isset( $_GET['from'] ) || isset( $_GET['to'] );

	// Guard against a backwards range.
	if ( strtotime( $to ) < strtotime( $from ) ) {
		$tmp = $from; $from = $to; $to = $tmp;
	}
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Catch-up</h1>
		<p class="description">Pick a date range to reconstruct the whole span in one lump. This is a read-only report — it doesn't create any payout records.</p>

		<form method="get" class="lis-books-monthbar">
			<input type="hidden" name="page" value="lis-books-catchup" />
			<label for="lisb-from">From </label>
			<input type="date" id="lisb-from" name="from" value="<?php echo esc_attr( $from ); ?>" />
			<label for="lisb-to"> To </label>
			<input type="date" id="lisb-to" name="to" value="<?php echo esc_attr( $to ); ?>" />
			<button type="submit" class="button button-primary">Run catch-up</button>
		</form>

		<?php
		if ( ! $ran ) {
			echo '<p class="description">Choose a range above and run it.</p></div>';
			return;
		}

		if ( ! lis_books_wc_active() ) {
			echo '<div class="notice notice-warning inline"><p>WooCommerce isn\'t active, so store revenue shows as $0.00.</p></div>';
		}

		$s = lis_books_range_summary( $from, $to );
		?>

		<h2><?php echo esc_html( lis_books_range_label( $from, $to ) ); ?> <span class="description">(<?php echo (int) $s['months']; ?> month<?php echo $s['months'] === 1 ? '' : 's'; ?>)</span></h2>

		<table class="widefat striped lis-books-summary">
			<tbody>
				<tr>
					<td>WooCommerce income <span class="description">(net of refunds, <?php echo (int) $s['wc_order_count']; ?> orders)</span></td>
					<td class="amt"><?php echo esc_html( lis_books_money( $s['wc_income'] ) ); ?></td>
				</tr>
				<tr>
					<td>External income</td>
					<td class="amt"><?php echo esc_html( lis_books_money( $s['ext_income'] ) ); ?></td>
				</tr>
				<tr>
					<td>Expenses</td>
					<td class="amt">−<?php echo esc_html( lis_books_money( $s['expenses'] ) ); ?></td>
				</tr>
				<tr class="total">
					<td><strong>Business net</strong> <span class="description">(base for payouts)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $s['business_net'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>

		<h3>Payouts <span class="description">(computed on the whole-range net)</span></h3>
		<?php if ( empty( $s['payouts'] ) ) : ?>
			<p class="description">No active payees. Add people under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lis_payee' ) ); ?>">Payees</a>.</p>
		<?php else : ?>
			<table class="widefat striped lis-books-summary">
				<tbody>
				<?php foreach ( $s['payouts'] as $p ) : ?>
					<tr>
						<td>
							<?php echo esc_html( $p['name'] ); ?>
							<span class="description">
								<?php
								echo 'fixed' === $p['type']
									? esc_html( lis_books_money( $p['value'] ) . ' / month × ' . (int) $s['months'] )
									: esc_html( rtrim( rtrim( number_format( $p['value'], 2 ), '0' ), '.' ) . '% of net' );
								?>
							</span>
						</td>
						<td class="amt"><?php echo esc_html( lis_books_money( $p['amount'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
					<tr class="total">
						<td><strong>Total payouts</strong></td>
						<td class="amt"><strong><?php echo esc_html( lis_books_money( $s['payout_total'] ) ); ?></strong></td>
					</tr>
				</tbody>
			</table>
		<?php endif; ?>

		<h3>Lead-project paybacks <span class="description">(downstream — into the business, excluded from the payout base)</span></h3>
		<table class="widefat striped lis-books-summary">
			<tbody>
				<tr>
					<td>Your lead-project take-home over this range</td>
					<td class="amt"><?php echo esc_html( lis_books_money( $s['lead_take_home'] ) ); ?></td>
				</tr>
				<tr class="total">
					<td><strong>Payback to business</strong> <span class="description">(<?php echo esc_html( rtrim( rtrim( number_format( lis_books_payback_fraction() * 100, 2 ), '0' ), '.' ) ); ?>%)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $s['payback'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>

		<table class="widefat lis-books-summary lis-books-bottomline">
			<tbody>
				<tr class="total">
					<td><strong>Business keeps</strong> <span class="description">(net − payouts + paybacks)</span></td>
					<td class="amt"><strong><?php echo esc_html( lis_books_money( $s['business_retained'] ) ); ?></strong></td>
				</tr>
			</tbody>
		</table>
	</div>
	<?php
}

/* ============================ Settings ============================ */

function lis_books_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_POST['lis_books_settings_submit'] ) ) {
		check_admin_referer( 'lis_books_settings' );
		lis_books_save_settings( array(
			'payback_rate' => isset( $_POST['payback_rate'] ) ? wp_unslash( $_POST['payback_rate'] ) : 20,
			'wc_statuses'  => isset( $_POST['wc_statuses'] ) ? (array) wp_unslash( $_POST['wc_statuses'] ) : array(),
		) );
		echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
	}

	$settings = lis_books_get_settings();
	$all_statuses = function_exists( 'wc_get_order_statuses' )
		? wc_get_order_statuses()
		: array( 'wc-completed' => 'Completed', 'wc-processing' => 'Processing', 'wc-on-hold' => 'On hold', 'wc-refunded' => 'Refunded' );
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Settings</h1>
		<form method="post">
			<?php wp_nonce_field( 'lis_books_settings' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="payback_rate">Lead-project payback rate (%)</label></th>
					<td>
						<input type="number" step="0.01" min="0" max="100" id="payback_rate" name="payback_rate" value="<?php echo esc_attr( $settings['payback_rate'] ); ?>" class="small-text" /> %
						<p class="description">Percent of each lead project's take-home that flows back to the business.</p>
					</td>
				</tr>
				<tr>
					<th>WooCommerce order statuses counted as income</th>
					<td>
						<?php foreach ( $all_statuses as $slug => $label ) :
							$key = preg_replace( '/^wc-/', '', $slug ); ?>
							<label style="display:block;">
								<input type="checkbox" name="wc_statuses[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $settings['wc_statuses'], true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description">Revenue is counted net of refunds regardless of these.</p>
					</td>
				</tr>
			</table>
			<p><button type="submit" name="lis_books_settings_submit" class="button button-primary">Save Settings</button></p>
		</form>
	</div>
	<?php
}
