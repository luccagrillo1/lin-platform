<?php
/**
 * Logger — the one public entry point for recording activity.
 *
 * Usage:
 *   LIS_CL_Logger::record([
 *     'source'        => 'code_snippets',
 *     'activity_type' => 'snippet.updated',
 *     'object_type'   => 'snippet',
 *     'object_id'     => 29,
 *     'object_title'  => 'EventON REST API Meta Registration',
 *     'old_value'     => $old_code,   // optional, for text diff
 *     'new_value'     => $new_code,   // optional
 *     'meta'          => [...],        // optional, fields_changed etc.
 *     'signals'       => [...],        // optional, impact signals
 *     'visibility'    => 0,            // 0 private, 1 public-eligible
 *   ]);
 *
 * Defensive by contract: callers wrap this, but record() also swallows its own
 * failures so a logging error can never bubble into a user's save.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Logger {

	public static function record( array $args ): int {
		try {
			return self::write( $args );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( '[ChangeLog] record() failed: ' . $e->getMessage() );
			}
			return 0;
		}
	}

	private static function write( array $args ): int {
		global $wpdb;

		$activity = LIS_CL_Activator::table( 'activity' );
		$detail   = LIS_CL_Activator::table( 'detail' );

		$old_value = $args['old_value'] ?? null;
		$new_value = $args['new_value'] ?? null;
		$meta      = $args['meta'] ?? [];
		$signals   = is_array( $args['signals'] ?? null ) ? $args['signals'] : [];

		$has_text  = ( null !== $old_value || null !== $new_value );
		$has_meta  = ! empty( $meta );

		// Cold detail row first (only if there is heavy payload).
		$detail_id = null;
		if ( $has_text || $has_meta ) {
			$wpdb->insert(
				$detail,
				[
					'activity_id' => 0, // back-filled after the spine row exists
					'old_value'   => null !== $old_value ? (string) $old_value : null,
					'new_value'   => null !== $new_value ? (string) $new_value : null,
					'diff_unified'=> null,
					'meta_json'   => $has_meta ? wp_json_encode( $meta ) : null,
				],
				[ '%d', '%s', '%s', '%s', '%s' ]
			);
			$detail_id = (int) $wpdb->insert_id;
		}

		$has_diff = ( $has_text && (string) $old_value !== (string) $new_value ) ? 1 : 0;

		// Auto impact unless the caller forced a bucket.
		$impact_auto = isset( $args['impact_auto'] )
			? (int) $args['impact_auto']
			: LIS_CL_Impact::bucket_from_signals( $signals );

		$release_type_auto = LIS_CL_Impact::release_type_for_bucket( $impact_auto );

		$user        = wp_get_current_user();
		$user_id     = $user instanceof WP_User ? (int) $user->ID : 0;
		$user_name   = $user_id ? $user->display_name : 'system';

		$settings = get_option( 'lis_cl_settings', [] );
		$log_ip   = ! empty( $settings['log_ip'] );

		$data = [
			'created_at'        => current_time( 'mysql' ),
			'user_id'           => $user_id,
			'user_display'      => substr( (string) $user_name, 0, 190 ),
			'source'            => sanitize_key( (string) ( $args['source'] ?? 'manual' ) ),
			'activity_type'     => substr( sanitize_text_field( (string) ( $args['activity_type'] ?? '' ) ), 0, 60 ),
			'object_type'       => substr( sanitize_key( (string) ( $args['object_type'] ?? '' ) ), 0, 40 ),
			'object_id'         => isset( $args['object_id'] ) ? (int) $args['object_id'] : null,
			'object_title'      => substr( sanitize_text_field( (string) ( $args['object_title'] ?? '' ) ), 0, 255 ),
			'trigger_context'   => substr( sanitize_key( (string) ( $args['trigger_context'] ?? 'admin' ) ), 0, 20 ),
			'impact_auto'       => $impact_auto,
			'impact_override'   => isset( $args['impact_override'] ) ? (int) $args['impact_override'] : null,
			'release_type_auto' => $release_type_auto,
			'visibility'        => (int) ( $args['visibility'] ?? 0 ),
			'has_diff'          => $has_diff,
			'patch_id'          => isset( $args['patch_id'] ) ? (int) $args['patch_id'] : null,
			'release_id'        => isset( $args['release_id'] ) ? (int) $args['release_id'] : null,
			'public_summary'    => isset( $args['public_summary'] ) ? wp_kses_post( (string) $args['public_summary'] ) : null,
			'internal_note'     => isset( $args['internal_note'] ) ? wp_kses_post( (string) $args['internal_note'] ) : null,
			'tags'              => substr( sanitize_text_field( (string) ( $args['tags'] ?? '' ) ), 0, 255 ),
			'ip'                => $log_ip ? substr( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), 0, 45 ) : '',
			'user_agent'        => $log_ip ? substr( sanitize_text_field( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 255 ) : '',
			'detail_id'         => $detail_id,
			'updated_at'        => current_time( 'mysql' ),
		];

		// Order MUST match $data above, column for column (23 columns).
		$formats = [
			'%s', // created_at
			'%d', // user_id
			'%s', // user_display
			'%s', // source
			'%s', // activity_type
			'%s', // object_type
			'%d', // object_id (nullable)
			'%s', // object_title
			'%s', // trigger_context
			'%d', // impact_auto
			'%d', // impact_override (nullable)
			'%d', // release_type_auto
			'%d', // visibility
			'%d', // has_diff
			'%d', // patch_id (nullable)
			'%d', // release_id (nullable)
			'%s', // public_summary
			'%s', // internal_note
			'%s', // tags
			'%s', // ip
			'%s', // user_agent
			'%d', // detail_id (nullable)
			'%s', // updated_at
		];

		$wpdb->insert( $activity, $data, $formats );
		$activity_id = (int) $wpdb->insert_id;

		if ( $detail_id ) {
			$wpdb->update( $detail, [ 'activity_id' => $activity_id ], [ 'id' => $detail_id ], [ '%d' ], [ '%d' ] );
		}

		return $activity_id;
	}

	/** Effective impact bucket: override wins over auto. */
	public static function effective_impact( object $row ): int {
		return null !== $row->impact_override ? (int) $row->impact_override : (int) $row->impact_auto;
	}
}
