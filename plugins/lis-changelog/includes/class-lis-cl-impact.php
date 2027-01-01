<?php
/**
 * Impact scoring.
 *
 * Honest framing: any automatic score is wrong often. This exists as a SORT
 * HINT and a default, not a source of truth. The manual override on an activity
 * row always wins at render time. Weights are editable in Settings so tuning
 * never requires code changes.
 *
 * Buckets: 0 Tiny / 1 Small / 2 Medium / 3 Major / 4 Critical
 * Release type: 0 Patch / 1 Minor / 2 Major
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Impact {

	public static function default_weights(): array {
		return [
			'lines_changed_cap'      => 30, // +1 per changed line, capped here
			'field_changed'          => 5,
			'public_output_changed'  => 25,
			'shortcode_changed'      => 30,
			'events_logic_changed'   => 25,
			'event_crud'             => 15,
			'setting_changed'        => 20,
			'snippet_toggled'        => 20,
			'db_migration'           => 35,
		];
	}

	private static function weights(): array {
		$settings = get_option( 'lis_cl_settings', [] );
		$w        = is_array( $settings ) && ! empty( $settings['impact_weights'] ) ? $settings['impact_weights'] : [];
		return wp_parse_args( $w, self::default_weights() );
	}

	/**
	 * @param array $signals Keys: lines_changed(int), fields_changed(int),
	 *   public_output_changed, shortcode_changed, events_logic_changed,
	 *   event_crud, setting_changed, snippet_toggled, db_migration (bool flags).
	 * @return int Raw 0..n score.
	 */
	public static function score( array $signals ): int {
		$w     = self::weights();
		$score = 0;

		$lines  = max( 0, (int) ( $signals['lines_changed'] ?? 0 ) );
		$score += min( $lines, (int) $w['lines_changed_cap'] );

		$fields = max( 0, (int) ( $signals['fields_changed'] ?? 0 ) );
		$score += $fields * (int) $w['field_changed'];

		$flags = [
			'public_output_changed' => 'public_output_changed',
			'shortcode_changed'     => 'shortcode_changed',
			'events_logic_changed'  => 'events_logic_changed',
			'event_crud'            => 'event_crud',
			'setting_changed'       => 'setting_changed',
			'snippet_toggled'       => 'snippet_toggled',
			'db_migration'          => 'db_migration',
		];
		foreach ( $flags as $signal => $weight_key ) {
			if ( ! empty( $signals[ $signal ] ) ) {
				$score += (int) $w[ $weight_key ];
			}
		}

		return (int) $score;
	}

	public static function bucket( int $score ): int {
		return match ( true ) {
			$score >= 80 => 4,
			$score >= 50 => 3,
			$score >= 25 => 2,
			$score >= 10 => 1,
			default      => 0,
		};
	}

	public static function bucket_from_signals( array $signals ): int {
		return self::bucket( self::score( $signals ) );
	}

	public static function label( int $bucket ): string {
		return [ 0 => 'Tiny', 1 => 'Small', 2 => 'Medium', 3 => 'Major', 4 => 'Critical' ][ $bucket ] ?? 'Tiny';
	}

	public static function release_type_for_bucket( int $bucket ): int {
		return match ( true ) {
			$bucket >= 3 => 2, // Major
			$bucket === 2 => 1, // Minor
			default      => 0, // Patch
		};
	}

	public static function release_type_label( ?int $type ): string {
		if ( null === $type ) {
			return '';
		}
		return [ 0 => 'Patch', 1 => 'Minor', 2 => 'Major' ][ $type ] ?? 'Patch';
	}
}
