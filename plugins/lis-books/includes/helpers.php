<?php
/**
 * Shared helpers — money parsing/formatting and month math.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse a user-entered money string ("$1,234.50", "1234.5") into a float.
 */
function lis_books_parse_money( $raw ) {
	$clean = preg_replace( '/[^0-9.\-]/', '', (string) $raw );
	if ( '' === $clean || '-' === $clean || '.' === $clean ) {
		return 0.0;
	}
	return round( (float) $clean, 2 );
}

/**
 * Format a float as a dollar amount for display, e.g. -1234.5 => "-$1,234.50".
 */
function lis_books_money( $amount ) {
	$amount = (float) $amount;
	$sign   = $amount < 0 ? '-' : '';
	return $sign . '$' . number_format( abs( $amount ), 2 );
}

/**
 * Current month key in YYYY-MM, using the site's timezone.
 */
function lis_books_current_month() {
	return current_time( 'Y-m' );
}

/**
 * Validate a YYYY-MM string; fall back to the current month if malformed.
 */
function lis_books_sanitize_month( $ym ) {
	$ym = is_string( $ym ) ? trim( $ym ) : '';
	if ( preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
		$month = (int) substr( $ym, 5, 2 );
		if ( $month >= 1 && $month <= 12 ) {
			return $ym;
		}
	}
	return lis_books_current_month();
}

/**
 * First and last calendar day of a YYYY-MM month, as Y-m-d strings.
 *
 * @return array{0:string,1:string} [ first_day, last_day ]
 */
function lis_books_month_bounds( $ym ) {
	$ym    = lis_books_sanitize_month( $ym );
	$first = $ym . '-01';
	$last  = gmdate( 'Y-m-t', strtotime( $first ) );
	return array( $first, $last );
}

/**
 * Human label for a YYYY-MM month, e.g. "August 2026".
 */
function lis_books_month_label( $ym ) {
	$ym = lis_books_sanitize_month( $ym );
	return gmdate( 'F Y', strtotime( $ym . '-01' ) );
}

/**
 * Validate a Y-m-d date string; return '' if malformed.
 */
function lis_books_sanitize_date( $d ) {
	$d = is_string( $d ) ? trim( $d ) : '';
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
}

/**
 * Number of calendar months a Y-m-d..Y-m-d range touches (inclusive).
 * e.g. 2026-06-15 .. 2026-08-02 spans June, July, August = 3.
 */
function lis_books_month_count( $from, $to ) {
	$f = strtotime( substr( $from, 0, 7 ) . '-01' );
	$t = strtotime( substr( $to, 0, 7 ) . '-01' );
	if ( ! $f || ! $t || $t < $f ) {
		return 1;
	}
	$months = ( (int) gmdate( 'Y', $t ) - (int) gmdate( 'Y', $f ) ) * 12
		+ ( (int) gmdate( 'n', $t ) - (int) gmdate( 'n', $f ) ) + 1;
	return max( 1, $months );
}

/**
 * Human label for a date range, e.g. "Jun 1, 2026 – Aug 9, 2026".
 */
function lis_books_range_label( $from, $to ) {
	return gmdate( 'M j, Y', strtotime( $from ) ) . ' – ' . gmdate( 'M j, Y', strtotime( $to ) );
}

/**
 * A list of recent months (YYYY-MM) for the month picker, newest first.
 */
function lis_books_month_options( $count = 18 ) {
	$out = array();
	$ts  = strtotime( lis_books_current_month() . '-01' );
	for ( $i = 0; $i < $count; $i++ ) {
		$out[] = gmdate( 'Y-m', $ts );
		$ts    = strtotime( '-1 month', $ts );
	}
	return $out;
}
