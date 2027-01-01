<?php
/**
 * Generic custom-post-type tracker. Drives LIS Events tracking in Phase 1, but
 * works for any post type registered via LIS_CL_Objects::register().
 *
 * KEY DESIGN DECISION (the fix flagged by the v0.10.0 source review):
 * We do NOT hook updated_post_meta/added_post_meta per key. LIS Events'
 * lis_events_calculate_timestamps() rewrites derived fields on every save, so
 * per-key hooks would emit phantom "End date changed" entries when someone only
 * touched the start time. Instead we hook save_post at a LATE priority (after
 * the recalc has run), snapshot the watched fields once, diff against the
 * shadow, and emit ONE coalesced "updated" entry listing exactly what changed.
 *
 * Creation is logged via transition_post_status, not save_post, so we never
 * double-log a new event as both "created" and "all fields changed".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_CPT_Tracker {

	/** Set by the admin_post hooks so a frontend submission can be stamped. */
	private static bool $frontend_submit = false;

	/** Post IDs already handled by on_save() in this request (dedupe guard). */
	private static array $saved_this_request = [];

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'attach' ], 20 );
	}

	public static function attach(): void {
		$types = LIS_CL_Objects::post_types();
		if ( empty( $types ) ) {
			return;
		}

		foreach ( $types as $pt ) {
			// Late priority: derived meta (timestamps) is final by now.
			add_action( "save_post_{$pt}", [ __CLASS__, 'on_save' ], 99, 3 );
		}

		add_action( 'transition_post_status', [ __CLASS__, 'on_transition' ], 99, 3 );
		add_action( 'before_delete_post', [ __CLASS__, 'on_delete' ], 10, 1 );

		// Stamp the request as a frontend submission BEFORE the plugin's own
		// admin_post handler (default priority 10) runs wp_insert_post().
		foreach ( LIS_CL_Objects::all() as $args ) {
			$action = (string) $args['frontend_action'];
			if ( '' === $action ) {
				continue;
			}
			add_action( "admin_post_{$action}", [ __CLASS__, 'flag_frontend' ], 1 );
			add_action( "admin_post_nopriv_{$action}", [ __CLASS__, 'flag_frontend' ], 1 );
		}
	}

	public static function flag_frontend(): void {
		self::$frontend_submit = true;
	}

	private static function context(): string {
		if ( self::$frontend_submit ) {
			return 'frontend';
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return 'cron';
		}
		return 'admin';
	}

	/** Build a snapshot of the watched meta + title for a post. */
	private static function snapshot( int $post_id, array $cfg ): array {
		$snap = [ '__title' => (string) get_the_title( $post_id ) ];
		foreach ( array_keys( $cfg['watch_meta'] ) as $key ) {
			$snap[ $key ] = (string) get_post_meta( $post_id, $key, true );
		}
		$img        = (string) get_post_meta( $post_id, $cfg['image_meta_key'], true );
		$snap['__image'] = $img;
		return $snap;
	}

	private static function labels( array $cfg ): array {
		$labels            = $cfg['watch_meta'];
		$labels['__title'] = 'Title';
		$labels['__image'] = 'Featured image';
		return $labels;
	}

	public static function on_save( int $post_id, $post, bool $update ): void {
		try {
			if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
				return;
			}
			// Opening "Add New" creates an auto-draft via a non-REST save_post. If we
			// process it we seed the shadow with empty meta, and the later real save
			// then diffs against that empty baseline and logs a spurious "updated" on
			// top of the creation. Ignore auto-drafts entirely — shadow gets seeded by
			// the first real (published/draft/pending) save instead.
			if ( 'auto-draft' === get_post_status( $post_id ) ) {
				return;
			}
			// Gutenberg saves in two phases: a REST request for post content, then
			// a separate (non-REST) POST to post.php carrying the meta box fields.
			// Only the meta box POST has the final _lis_* meta, so we ignore the
			// REST phase entirely — otherwise every edit logs twice.
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return;
			}
			// Belt-and-suspenders: never log the same post's save twice per request.
			if ( ! empty( self::$saved_this_request[ $post_id ] ) ) {
				return;
			}
			self::$saved_this_request[ $post_id ] = true;

			$cfg = LIS_CL_Objects::for_post_type( get_post_type( $post_id ) );
			if ( null === $cfg ) {
				return;
			}

			$new = self::snapshot( $post_id, $cfg );
			$old = LIS_CL_Shadow::get( $cfg['post_type'], $post_id );

			// First time we have seen this post: seed shadow, emit nothing.
			// Creation is the job of on_transition().
			if ( null === $old ) {
				LIS_CL_Shadow::set( $cfg['post_type'], $post_id, $new );
				return;
			}

			$changes = LIS_CL_Shadow::diff_fields( $old, $new, self::labels( $cfg ) );
			if ( empty( $changes ) ) {
				return;
			}

			$signals = [
				'fields_changed'       => count( $changes ),
				'events_logic_changed' => false,
				'event_crud'           => true,
			];

			LIS_CL_Logger::record( [
				'source'         => (string) $cfg['source'],
				'activity_type'  => 'event.updated',
				'object_type'    => 'event',
				'object_id'      => $post_id,
				'object_title'   => $new['__title'],
				'trigger_context'=> self::context(),
				'meta'           => [ 'fields_changed' => $changes ],
				'signals'        => $signals,
			] );

			LIS_CL_Shadow::set( $cfg['post_type'], $post_id, $new );
		} catch ( \Throwable $e ) {
			self::fail( $e );
		}
	}

	public static function on_transition( string $new_status, string $old_status, $post ): void {
		try {
			if ( ! $post instanceof WP_Post ) {
				return;
			}
			$cfg = LIS_CL_Objects::for_post_type( $post->post_type );
			if ( null === $cfg ) {
				return;
			}
			if ( $new_status === $old_status ) {
				return;
			}
			// Never log the transient creation statuses WordPress assigns before a
			// real save (opening "Add New" creates an auto-draft). These are noise.
			if ( in_array( $new_status, [ 'auto-draft', 'inherit', 'new' ], true ) ) {
				return;
			}

			$map      = $cfg['status_map'];
			$is_new   = in_array( $old_status, [ 'new', 'auto-draft', '' ], true );
			$ctx      = self::context();

			// Determine the semantic event.
			$type  = '';
			$label = $map[ $new_status ] ?? $new_status;

			if ( 'pending' === $new_status && $is_new ) {
				$type = 'event.submitted';
			} elseif ( 'publish' === $new_status && 'publish' !== $old_status ) {
				$type = $is_new ? 'event.created' : 'event.approved';
			} elseif ( 'trash' === $new_status ) {
				$type = 'event.trashed';
			} elseif ( $is_new && 'pending' !== $new_status ) {
				$type = 'event.created';
			} else {
				$type = 'event.status_changed';
			}

			$signals = [
				'event_crud'           => true,
				'events_logic_changed' => false,
				'public_output_changed'=> ( 'publish' === $new_status || 'publish' === $old_status ),
			];

			LIS_CL_Logger::record( [
				'source'          => (string) $cfg['source'],
				'activity_type'   => $type,
				'object_type'     => 'event',
				'object_id'       => (int) $post->ID,
				'object_title'    => (string) get_the_title( $post->ID ),
				'trigger_context' => $ctx,
				'meta'            => [ 'from' => $old_status, 'to' => $new_status, 'label' => $label ],
				'signals'         => $signals,
			] );

			// Shadow is intentionally NOT seeded here. on_save() owns the shadow:
			// on the first non-REST save (the meta box POST) it seeds from the
			// final meta and emits nothing, so a creation logs exactly one entry.
		} catch ( \Throwable $e ) {
			self::fail( $e );
		}
	}

	public static function on_delete( int $post_id ): void {
		try {
			$cfg = LIS_CL_Objects::for_post_type( get_post_type( $post_id ) );
			if ( null === $cfg ) {
				return;
			}
			LIS_CL_Logger::record( [
				'source'         => (string) $cfg['source'],
				'activity_type'  => 'event.deleted',
				'object_type'    => 'event',
				'object_id'      => $post_id,
				'object_title'   => (string) get_the_title( $post_id ),
				'trigger_context'=> self::context(),
				'signals'        => [ 'event_crud' => true ],
			] );
			LIS_CL_Shadow::delete( $cfg['post_type'], $post_id );
		} catch ( \Throwable $e ) {
			self::fail( $e );
		}
	}

	private static function fail( \Throwable $e ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[ChangeLog/CPT] ' . $e->getMessage() );
		}
	}
}
