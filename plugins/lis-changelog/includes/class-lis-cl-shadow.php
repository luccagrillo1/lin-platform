<?php
/**
 * Shadow store: the last-known state of every tracked object.
 *
 * Why this exists: the Code Snippets `code_snippets/update_snippet` hook has a
 * documented history of passing inconsistent payloads (snippet ID vs object).
 * Rather than trust the hook to hand us the OLD value, we keep our own copy and
 * diff the freshly-fetched current state against it. Same approach for events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Shadow {

	private static function table(): string {
		return LIS_CL_Activator::table( 'shadow' );
	}

	/** @return array|null Decoded snapshot, or null if none stored. */
	public static function get( string $object_type, int $object_id ): ?array {
		global $wpdb;
		$row = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT snapshot FROM ' . self::table() . ' WHERE object_type = %s AND object_id = %d',
				$object_type,
				$object_id
			)
		);
		if ( null === $row ) {
			return null;
		}
		$decoded = json_decode( (string) $row, true );
		return is_array( $decoded ) ? $decoded : null;
	}

	public static function set( string $object_type, int $object_id, array $snapshot ): void {
		global $wpdb;
		$json = wp_json_encode( $snapshot );
		$hash = sha1( (string) $json );
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO ' . self::table() . ' (object_type, object_id, snapshot, content_hash, updated_at)
				 VALUES (%s, %d, %s, %s, %s)
				 ON DUPLICATE KEY UPDATE snapshot = VALUES(snapshot), content_hash = VALUES(content_hash), updated_at = VALUES(updated_at)',
				$object_type,
				$object_id,
				$json,
				$hash,
				current_time( 'mysql' )
			)
		);
	}

	public static function delete( string $object_type, int $object_id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'object_type' => $object_type, 'object_id' => $object_id ], [ '%s', '%d' ] );
	}

	/**
	 * Compare two snapshots and return the human-meaningful field changes.
	 *
	 * @param array $old    Previous snapshot (may be empty).
	 * @param array $new    Current snapshot.
	 * @param array $labels field_key => Human Label. Keys absent here are still
	 *                      compared but labelled by their raw key.
	 * @return array<int,array{field:string,label:string,old:string,new:string}>
	 */
	public static function diff_fields( array $old, array $new, array $labels = [] ): array {
		$changes = [];
		$keys    = array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) );
		foreach ( $keys as $key ) {
			$o = (string) ( $old[ $key ] ?? '' );
			$n = (string) ( $new[ $key ] ?? '' );
			if ( $o === $n ) {
				continue;
			}
			$changes[] = [
				'field' => $key,
				'label' => $labels[ $key ] ?? $key,
				'old'   => $o,
				'new'   => $n,
			];
		}
		return $changes;
	}
}
