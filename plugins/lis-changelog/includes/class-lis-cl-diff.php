<?php
/**
 * Diff rendering.
 *
 * Diffs are NOT computed at write time (that would tax the snippet/event save
 * path). The detail row stores old_value + new_value only. The unified diff is
 * rendered lazily the first time an entry is opened, then cached back into
 * detail.diff_unified so subsequent views are free.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Diff {

	private static function table(): string {
		return LIS_CL_Activator::table( 'detail' );
	}

	/**
	 * Return an HTML table diff for an activity's detail row, or '' if no text
	 * diff applies (e.g. a status-toggle entry with no old/new code).
	 */
	public static function render( int $activity_id ): string {
		global $wpdb;
		$detail_table   = self::table();
		$activity_table = LIS_CL_Activator::table( 'activity' );

		$detail_id = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT detail_id FROM {$activity_table} WHERE id = %d", $activity_id )
		);
		if ( ! $detail_id ) {
			return '';
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT old_value, new_value, diff_unified FROM {$detail_table} WHERE id = %d", $detail_id ),
			ARRAY_A
		);
		if ( ! $row ) {
			return '';
		}

		if ( null !== $row['diff_unified'] && '' !== $row['diff_unified'] ) {
			return (string) $row['diff_unified'];
		}

		$old = (string) ( $row['old_value'] ?? '' );
		$new = (string) ( $row['new_value'] ?? '' );
		if ( '' === $old && '' === $new ) {
			return '';
		}

		if ( ! function_exists( 'wp_text_diff' ) ) {
			require_once ABSPATH . 'wp-includes/wp-diff.php';
		}
		$html = wp_text_diff(
			$old,
			$new,
			[
				'title_left'  => __( 'Before', 'lis-changelog' ),
				'title_right' => __( 'After', 'lis-changelog' ),
			]
		);
		$html = is_string( $html ) ? $html : '';

		// Cache the rendered diff.
		$wpdb->update( $detail_table, [ 'diff_unified' => $html ], [ 'id' => $detail_id ], [ '%s' ], [ '%d' ] );

		return $html;
	}

	/** Count changed lines between two strings — feeds impact scoring. */
	public static function changed_line_count( string $old, string $new ): int {
		if ( $old === $new ) {
			return 0;
		}
		$old_lines = explode( "\n", str_replace( "\r\n", "\n", $old ) );
		$new_lines = explode( "\n", str_replace( "\r\n", "\n", $new ) );
		$max       = max( count( $old_lines ), count( $new_lines ) );
		$same      = 0;
		// Cheap symmetric line comparison; good enough for an impact signal.
		$old_set = array_count_values( $old_lines );
		foreach ( $new_lines as $line ) {
			if ( ! empty( $old_set[ $line ] ) ) {
				$same++;
				$old_set[ $line ]--;
			}
		}
		return max( 0, $max - $same );
	}
}
