<?php
/**
 * Reports — a visual read on the business over time.
 *
 * The centerpiece is a break-even chart: monthly income vs. expenses plotted as
 * two lines. Where the income line sits above expenses, the business is
 * profitable that month; where they cross is break-even. Rendered as inline SVG
 * so it needs no charting library and works entirely offline in wp-admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Monthly income / expenses / net series for the last N months (oldest first).
 *
 * @return array<int,array{month:string,label:string,income:float,expenses:float,net:float}>
 */
function lis_books_monthly_series( $months = 12 ) {
	$months = max( 1, min( 36, (int) $months ) );
	$series = array();
	$ts     = strtotime( lis_books_current_month() . '-01' );

	for ( $i = $months - 1; $i >= 0; $i-- ) {
		$ym       = gmdate( 'Y-m', strtotime( "-$i month", $ts ) );
		$income   = round( lis_books_wc_income_for_month( $ym ) + lis_books_ext_income_for_month( $ym ), 2 );
		$expenses = lis_books_expenses_for_month( $ym );
		$series[] = array(
			'month'    => $ym,
			'label'    => gmdate( 'M', strtotime( $ym . '-01' ) ),
			'income'   => $income,
			'expenses' => $expenses,
			'net'      => round( $income - $expenses, 2 ),
		);
	}
	return $series;
}

/**
 * Round a value to a "nice" 1/2/2.5/5/10 × 10^n number, for axis ticks.
 */
function lis_books_nice_num( $x ) {
	$x = max( 1.0, (float) $x );
	$mag = pow( 10, floor( log10( $x ) ) );
	$f   = $x / $mag; // 1..10
	if ( $f <= 1 )      { $nf = 1; }
	elseif ( $f <= 2 )  { $nf = 2; }
	elseif ( $f <= 2.5 ){ $nf = 2.5; }
	elseif ( $f <= 5 )  { $nf = 5; }
	else                { $nf = 10; }
	return $nf * $mag;
}

/**
 * Compact money for axis labels: 12345 => "$12.3k", 900 => "$900".
 */
function lis_books_money_short( $n ) {
	$n = (float) $n;
	if ( abs( $n ) >= 1000 ) {
		return '$' . rtrim( rtrim( number_format( $n / 1000, 1 ), '0' ), '.' ) . 'k';
	}
	return '$' . number_format( $n, 0 );
}

/**
 * Turn a monthly series into a cumulative (running-total) one: each point's
 * income/expenses are the sum of every month up to and including it, and net is
 * the running income minus running expenses. Where the two cumulative lines
 * cross is the true break-even point for the whole window.
 *
 * @param array<int,array{month:string,label:string,income:float,expenses:float,net:float}> $series
 * @return array<int,array{month:string,label:string,income:float,expenses:float,net:float}>
 */
function lis_books_cumulative_series( array $series ) {
	$run_income = 0.0;
	$run_exp    = 0.0;
	$out        = array();
	foreach ( $series as $p ) {
		$run_income += $p['income'];
		$run_exp    += $p['expenses'];
		$out[] = array(
			'month'    => $p['month'],
			'label'    => $p['label'],
			'income'   => round( $run_income, 2 ),
			'expenses' => round( $run_exp, 2 ),
			'net'      => round( $run_income - $run_exp, 2 ),
		);
	}
	return $out;
}

/**
 * Render the break-even chart as an inline SVG string. When $cumulative is true
 * the series holds running totals, so the tooltip/label wording says "total …".
 */
function lis_books_breakeven_svg( array $series, $cumulative = false ) {
	$w = 920; $h = 380;
	$ml = 64; $mr = 20; $mt = 20; $mb = 70;
	$plot_w = $w - $ml - $mr;
	$plot_h = $h - $mt - $mb;
	$base_y = $mt + $plot_h; // y for value 0

	$max = 1.0;
	foreach ( $series as $p ) {
		$max = max( $max, $p['income'], $p['expenses'] );
	}
	// Choose a "nice" tick step (~5 ticks) so the lines fill the chart height,
	// then round the axis max up to a whole number of steps.
	$tick  = lis_books_nice_num( $max / 5 );
	$ticks = (int) max( 1, ceil( $max / $tick ) );
	$nice  = $tick * $ticks;

	$n = count( $series );
	$step = $n > 1 ? $plot_w / ( $n - 1 ) : 0;
	$x = function ( $i ) use ( $ml, $step, $n, $plot_w ) {
		return $n > 1 ? $ml + $i * $step : $ml + $plot_w / 2;
	};
	$y = function ( $v ) use ( $base_y, $plot_h, $nice ) {
		return $base_y - ( max( 0.0, (float) $v ) / $nice ) * $plot_h;
	};

	$aria = $cumulative ? 'Cumulative income vs expenses' : 'Monthly income vs expenses';
	$svg  = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="lisb-chart" role="img" aria-label="' . esc_attr( $aria ) . '" preserveAspectRatio="xMidYMid meet">';

	// Gridlines + y labels, one per tick step.
	for ( $g = 0; $g <= $ticks; $g++ ) {
		$val = $tick * $g;
		$gy  = $base_y - ( $val / $nice ) * $plot_h;
		$svg .= '<line x1="' . $ml . '" y1="' . round( $gy, 1 ) . '" x2="' . ( $w - $mr ) . '" y2="' . round( $gy, 1 ) . '" class="lisb-grid" />';
		$svg .= '<text x="' . ( $ml - 8 ) . '" y="' . round( $gy + 4, 1 ) . '" class="lisb-axis lisb-axis-y">' . esc_html( lis_books_money_short( $val ) ) . '</text>';
	}

	// X labels.
	foreach ( $series as $i => $p ) {
		$svg .= '<text x="' . round( $x( $i ), 1 ) . '" y="' . ( $base_y + 20 ) . '" class="lisb-axis lisb-axis-x">' . esc_html( $p['label'] ) . '</text>';
	}

	// Build polyline point strings.
	$inc_pts = array();
	$exp_pts = array();
	foreach ( $series as $i => $p ) {
		$inc_pts[] = round( $x( $i ), 1 ) . ',' . round( $y( $p['income'] ), 1 );
		$exp_pts[] = round( $x( $i ), 1 ) . ',' . round( $y( $p['expenses'] ), 1 );
	}

	$svg .= '<polyline class="lisb-line lisb-line-exp" points="' . esc_attr( implode( ' ', $exp_pts ) ) . '" />';
	$svg .= '<polyline class="lisb-line lisb-line-inc" points="' . esc_attr( implode( ' ', $inc_pts ) ) . '" />';

	// Markers with tooltips. In cumulative mode the values are running totals, so
	// the wording reflects "total … through <month>".
	foreach ( $series as $i => $p ) {
		$cx = round( $x( $i ), 1 );
		$exp_txt = $cumulative
			? ( 'Through ' . $p['label'] . ' — total expenses: ' . lis_books_money( $p['expenses'] ) )
			: ( $p['label'] . ' expenses: ' . lis_books_money( $p['expenses'] ) );
		$inc_txt = $cumulative
			? ( 'Through ' . $p['label'] . ' — total income: ' . lis_books_money( $p['income'] ) . ' · net: ' . lis_books_money( $p['net'] ) )
			: ( $p['label'] . ' income: ' . lis_books_money( $p['income'] ) . ' · net: ' . lis_books_money( $p['net'] ) );
		$svg .= '<circle cx="' . $cx . '" cy="' . round( $y( $p['expenses'] ), 1 ) . '" r="3" class="lisb-dot lisb-dot-exp"><title>' . esc_html( $exp_txt ) . '</title></circle>';
		$svg .= '<circle cx="' . $cx . '" cy="' . round( $y( $p['income'] ), 1 ) . '" r="3" class="lisb-dot lisb-dot-inc"><title>' . esc_html( $inc_txt ) . '</title></circle>';
	}

	$svg .= '</svg>';
	return $svg;
}

function lis_books_render_reports_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$months = isset( $_GET['months'] ) ? (int) $_GET['months'] : 12;
	$months = in_array( $months, array( 6, 12, 24 ), true ) ? $months : 12;
	$view   = ( isset( $_GET['view'] ) && 'cumulative' === $_GET['view'] ) ? 'cumulative' : 'monthly';
	$series = lis_books_monthly_series( $months );

	// The chart can plot either the raw monthly series or a running-total version;
	// the stat tiles and monthly-detail table always use the raw monthly numbers.
	$is_cumulative = ( 'cumulative' === $view );
	$chart_series  = $is_cumulative ? lis_books_cumulative_series( $series ) : $series;

	$tot_income = 0.0; $tot_exp = 0.0; $profitable = 0;
	foreach ( $series as $p ) {
		$tot_income += $p['income'];
		$tot_exp    += $p['expenses'];
		if ( $p['net'] > 0 ) { $profitable++; }
	}
	$tot_net = round( $tot_income - $tot_exp, 2 );
	?>
	<div class="wrap lis-books">
		<h1>LIS Books — Reports</h1>

		<form method="get" class="lis-books-monthbar">
			<input type="hidden" name="page" value="lis-books-reports" />
			<label for="lisb-months">Window: </label>
			<select id="lisb-months" name="months" onchange="this.form.submit()">
				<?php foreach ( array( 6, 12, 24 ) as $opt ) : ?>
					<option value="<?php echo $opt; ?>" <?php selected( $months, $opt ); ?>>Last <?php echo $opt; ?> months</option>
				<?php endforeach; ?>
			</select>
			<label for="lisb-view" style="margin-left:12px;">Chart: </label>
			<select id="lisb-view" name="view" onchange="this.form.submit()">
				<option value="monthly" <?php selected( $view, 'monthly' ); ?>>Monthly</option>
				<option value="cumulative" <?php selected( $view, 'cumulative' ); ?>>Cumulative (running total)</option>
			</select>
			<noscript><button class="button">Go</button></noscript>
		</form>

		<?php if ( ! lis_books_wc_active() ) : ?>
			<div class="notice notice-warning inline"><p>WooCommerce isn't active, so store revenue shows as $0.00.</p></div>
		<?php endif; ?>

		<div class="lisb-stats">
			<div class="lisb-stat"><div class="lisb-stat-label">Income</div><div class="lisb-stat-val"><?php echo esc_html( lis_books_money( $tot_income ) ); ?></div></div>
			<div class="lisb-stat"><div class="lisb-stat-label">Expenses</div><div class="lisb-stat-val"><?php echo esc_html( lis_books_money( $tot_exp ) ); ?></div></div>
			<div class="lisb-stat"><div class="lisb-stat-label">Net</div><div class="lisb-stat-val <?php echo $tot_net >= 0 ? 'pos' : 'neg'; ?>"><?php echo esc_html( lis_books_money( $tot_net ) ); ?></div></div>
			<div class="lisb-stat"><div class="lisb-stat-label">Profitable months</div><div class="lisb-stat-val"><?php echo (int) $profitable; ?> / <?php echo (int) $months; ?></div></div>
		</div>

		<h2>Break-even chart</h2>
		<p class="description">
			<span class="lisb-key lisb-key-inc">Income</span>
			<span class="lisb-key lisb-key-exp">Expenses</span>
			<?php if ( $is_cumulative ) : ?>
				— running totals over the window; where the cumulative income line rises above expenses and stays there, the business has broken even overall.
			<?php else : ?>
				— where income sits above expenses, the month is profitable; where the lines cross is break-even.
			<?php endif; ?>
		</p>
		<div class="lisb-chart-wrap">
			<?php echo lis_books_breakeven_svg( $chart_series, $is_cumulative ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — SVG built from escaped parts. ?>
		</div>

		<h2>Monthly detail</h2>
		<table class="widefat striped" style="max-width:640px;">
			<thead><tr><th>Month</th><th class="amt">Income</th><th class="amt">Expenses</th><th class="amt">Net</th></tr></thead>
			<tbody>
			<?php foreach ( array_reverse( $series ) as $p ) : ?>
				<tr>
					<td><?php echo esc_html( lis_books_month_label( $p['month'] ) ); ?></td>
					<td class="amt"><?php echo esc_html( lis_books_money( $p['income'] ) ); ?></td>
					<td class="amt"><?php echo esc_html( lis_books_money( $p['expenses'] ) ); ?></td>
					<td class="amt <?php echo $p['net'] >= 0 ? 'pos' : 'neg'; ?>"><?php echo esc_html( lis_books_money( $p['net'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
