<?php
/**
 * Code Snippets capture.
 *
 * Confirmed: Code Snippets exposes code_snippets/update_snippet and related
 * action hooks. Confirmed: that hook historically passed an inconsistent
 * payload (snippet ID vs object). So we NEVER read the change from the hook
 * payload — we re-read authoritative state from the snippets table and diff it
 * against our shadow copy. Deletes are caught by reconciliation (a tracked ID
 * that vanished) rather than trusting delete_snippet to fire on every build.
 *
 * Every callback is wrapped so a logging failure cannot break a snippet save.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_CodeSnippets {

	public static function init(): void {
		if ( ! self::is_active() ) {
			return;
		}

		add_action( 'code_snippets/update_snippet', [ __CLASS__, 'on_update' ], 10, 1 );
		add_action( 'code_snippets/create_snippet', [ __CLASS__, 'on_create' ], 10, 1 );
		add_action( 'code_snippets/activate_snippet', [ __CLASS__, 'on_activate' ], 10, 1 );
		add_action( 'code_snippets/deactivate_snippet', [ __CLASS__, 'on_deactivate' ], 10, 1 );
		add_action( 'code_snippets/delete_snippet', [ __CLASS__, 'on_delete' ], 10, 1 );

		// Fallback delete detection when viewing the snippets manager.
		add_action( 'admin_init', [ __CLASS__, 'reconcile_deletes' ] );
	}

	private static function is_active(): bool {
		return defined( 'CODE_SNIPPETS_VERSION' )
			|| function_exists( 'get_snippets' )
			|| function_exists( 'get_snippet' );
	}

	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snippets';
	}

	/** Resolve a snippet ID from whatever the hook handed us. */
	private static function resolve_id( $arg ): int {
		if ( is_numeric( $arg ) ) {
			return (int) $arg;
		}
		if ( is_object( $arg ) && isset( $arg->id ) ) {
			return (int) $arg->id;
		}
		if ( is_array( $arg ) && isset( $arg['id'] ) ) {
			return (int) $arg['id'];
		}
		return 0;
	}

	/** Authoritative current snapshot, read straight from the snippets table. */
	private static function snapshot( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT id, name, description, code, tags, scope, priority, active FROM ' . self::table() . ' WHERE id = %d',
				$id
			),
			ARRAY_A
		);
		if ( ! $row ) {
			return null;
		}
		return [
			'name'        => (string) ( $row['name'] ?? '' ),
			'description' => (string) ( $row['description'] ?? '' ),
			'code'        => (string) ( $row['code'] ?? '' ),
			'tags'        => is_array( $row['tags'] ?? null ) ? implode( ',', $row['tags'] ) : (string) ( $row['tags'] ?? '' ),
			'scope'       => (string) ( $row['scope'] ?? '' ),
			'priority'    => (string) ( $row['priority'] ?? '' ),
			'active'      => (string) ( $row['active'] ?? '' ),
		];
	}

	public static function on_update( $arg ): void {
		try {
			$id = self::resolve_id( $arg );
			if ( ! $id ) {
				return;
			}
			$new = self::snapshot( $id );
			if ( null === $new ) {
				return;
			}
			$old = LIS_CL_Shadow::get( 'snippet', $id ) ?? [];

			$labels  = [
				'name'        => 'Title',
				'description' => 'Description',
				'code'        => 'Code',
				'tags'        => 'Tags',
				'scope'       => 'Scope',
				'priority'    => 'Priority',
				'active'      => 'Active',
			];
			$changes = LIS_CL_Shadow::diff_fields( $old, $new, $labels );

			// No real change (e.g. a no-op re-save) — refresh shadow, log nothing.
			if ( empty( $changes ) ) {
				LIS_CL_Shadow::set( 'snippet', $id, $new );
				return;
			}

			$old_code = (string) ( $old['code'] ?? '' );
			$new_code = (string) ( $new['code'] ?? '' );
			$lines    = LIS_CL_Diff::changed_line_count( $old_code, $new_code );

			$signals = [
				'lines_changed'     => $lines,
				'fields_changed'    => count( $changes ),
				'shortcode_changed' => self::touches_shortcode( $old_code, $new_code ),
				'db_migration'      => self::touches_db( $new_code ) && ! self::touches_db( $old_code ),
			];

			LIS_CL_Logger::record( [
				'source'        => 'code_snippets',
				'activity_type' => 'snippet.updated',
				'object_type'   => 'snippet',
				'object_id'     => $id,
				'object_title'  => $new['name'],
				'old_value'     => $old_code,
				'new_value'     => $new_code,
				'meta'          => [ 'fields_changed' => $changes ],
				'signals'       => $signals,
			] );

			LIS_CL_Shadow::set( 'snippet', $id, $new );
		} catch ( \Throwable $e ) {
			self::log_failure( $e );
		}
	}

	public static function on_create( $arg ): void {
		try {
			$id = self::resolve_id( $arg );
			if ( ! $id ) {
				return;
			}
			$new = self::snapshot( $id );
			if ( null === $new ) {
				return;
			}
			LIS_CL_Logger::record( [
				'source'        => 'code_snippets',
				'activity_type' => 'snippet.created',
				'object_type'   => 'snippet',
				'object_id'     => $id,
				'object_title'  => $new['name'],
				'new_value'     => $new['code'],
				'signals'       => [ 'fields_changed' => 1 ],
			] );
			LIS_CL_Shadow::set( 'snippet', $id, $new );
		} catch ( \Throwable $e ) {
			self::log_failure( $e );
		}
	}

	public static function on_activate( $arg ): void {
		self::toggle( $arg, 'snippet.activated' );
	}

	public static function on_deactivate( $arg ): void {
		self::toggle( $arg, 'snippet.deactivated' );
	}

	private static function toggle( $arg, string $type ): void {
		try {
			$id = self::resolve_id( $arg );
			if ( ! $id ) {
				return;
			}
			$snap  = self::snapshot( $id );
			$title = $snap['name'] ?? ( 'Snippet #' . $id );
			LIS_CL_Logger::record( [
				'source'        => 'code_snippets',
				'activity_type' => $type,
				'object_type'   => 'snippet',
				'object_id'     => $id,
				'object_title'  => $title,
				'signals'       => [ 'snippet_toggled' => true ],
			] );
			if ( $snap ) {
				LIS_CL_Shadow::set( 'snippet', $id, $snap );
			}
		} catch ( \Throwable $e ) {
			self::log_failure( $e );
		}
	}

	public static function on_delete( $arg ): void {
		try {
			$id = self::resolve_id( $arg );
			if ( ! $id ) {
				return;
			}
			$old   = LIS_CL_Shadow::get( 'snippet', $id ) ?? [];
			$title = $old['name'] ?? ( 'Snippet #' . $id );
			LIS_CL_Logger::record( [
				'source'        => 'code_snippets',
				'activity_type' => 'snippet.deleted',
				'object_type'   => 'snippet',
				'object_id'     => $id,
				'object_title'  => $title,
				'old_value'     => (string) ( $old['code'] ?? '' ),
				'signals'       => [ 'snippet_toggled' => true ],
			] );
			LIS_CL_Shadow::delete( 'snippet', $id );
		} catch ( \Throwable $e ) {
			self::log_failure( $e );
		}
	}

	/**
	 * Reconcile shadow against live snippet IDs. Catches deletions the
	 * delete_snippet hook may not fire for (notably some Pro/bulk paths).
	 * Runs only on the Code Snippets admin screens to stay cheap.
	 */
	public static function reconcile_deletes(): void {
		try {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( ! str_contains( $page, 'snippet' ) ) {
				return;
			}
			global $wpdb;
			$live = $wpdb->get_col( 'SELECT id FROM ' . self::table() );
			$live = array_map( 'intval', (array) $live );

			$shadow_table = LIS_CL_Activator::table( 'shadow' );
			$tracked      = $wpdb->get_col(
				$wpdb->prepare( "SELECT object_id FROM {$shadow_table} WHERE object_type = %s", 'snippet' )
			);
			$tracked = array_map( 'intval', (array) $tracked );

			$gone = array_diff( $tracked, $live );
			foreach ( $gone as $id ) {
				self::on_delete( $id );
			}
		} catch ( \Throwable $e ) {
			self::log_failure( $e );
		}
	}

	private static function touches_shortcode( string $old, string $new ): bool {
		$a = substr_count( $old, 'add_shortcode' );
		$b = substr_count( $new, 'add_shortcode' );
		return $a !== $b;
	}

	private static function touches_db( string $code ): bool {
		foreach ( [ 'dbDelta', 'CREATE TABLE', 'ALTER TABLE', '->query(' ] as $needle ) {
			if ( str_contains( $code, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	private static function log_failure( \Throwable $e ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[ChangeLog/CodeSnippets] ' . $e->getMessage() );
		}
	}
}
