<?php
/**
 * Admin controller: top-level "ChangeLog" menu and all page renders.
 *
 * Forms POST back to their own page and are processed at the top of the page
 * callback after a nonce + capability check. Phase 1 keeps page renders here to
 * hold the file count down; they can be split out later without API changes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Admin {

	public static function init(): void {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'ChangeLog', 'lis-changelog' ),
			__( 'ChangeLog', 'lis-changelog' ),
			LIS_CL_CAP,
			'lis-cl',
			[ __CLASS__, 'page_dashboard' ],
			'dashicons-backup',
			58
		);
		$pages = [
			'lis-cl'                 => [ __( 'Dashboard', 'lis-changelog' ), 'page_dashboard' ],
			'lis-changelog-activity' => [ __( 'Activity Log', 'lis-changelog' ), 'page_activity' ],
			'lis-changelog-patches'  => [ __( 'Patch Builder', 'lis-changelog' ), 'page_patches' ],
			'lis-changelog-releases' => [ __( 'Releases', 'lis-changelog' ), 'page_releases' ],
			'lis-changelog-manual'   => [ __( 'Manual Entry', 'lis-changelog' ), 'page_manual' ],
			'lis-changelog-version'  => [ __( 'Version', 'lis-changelog' ), 'page_version' ],
			'lis-changelog-import'   => [ __( 'Import', 'lis-changelog' ), 'page_import' ],
			'lis-changelog-settings' => [ __( 'Settings', 'lis-changelog' ), 'page_settings' ],
		];
		foreach ( $pages as $slug => $def ) {
			add_submenu_page( 'lis-cl', $def[0], $def[0], LIS_CL_CAP, $slug, [ __CLASS__, $def[1] ] );
		}
	}

	public static function assets( string $hook ): void {
		if ( ! str_contains( $hook, 'lis-cl' ) ) {
			return;
		}
		wp_enqueue_style( 'lis-cl-admin', LIS_CL_URL . 'assets/admin.css', [], LIS_CL_VERSION );
	}

	private static function guard(): void {
		if ( ! current_user_can( LIS_CL_CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'lis-changelog' ) );
		}
	}

	private static function notice( string $msg, string $type = 'success' ): void {
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $msg )
		);
	}

	private static function header( string $title ): void {
		$cur   = LIS_CL_Releases::current_version();
		$badge = '' !== $cur ? ' <span class="lis-cl-ver">v' . esc_html( $cur ) . '</span>' : '';
		echo '<div class="wrap lis-cl-wrap"><h1>' . esc_html( $title ) . $badge . '</h1>';
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard                                                          */
	/* ------------------------------------------------------------------ */
	public static function page_dashboard(): void {
		self::guard();
		global $wpdb;
		$at = LIS_CL_Activator::table( 'activity' );

		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$at}" );
		$by_src  = $wpdb->get_results( "SELECT source, COUNT(*) c FROM {$at} GROUP BY source ORDER BY c DESC", ARRAY_A );
		$rel     = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . LIS_CL_Releases::table() . " WHERE status='published'" );
		$recent  = $wpdb->get_results( "SELECT * FROM {$at} ORDER BY created_at DESC LIMIT 10" );

		self::header( __( 'ChangeLog Dashboard', 'lis-changelog' ) );
		echo '<div class="lis-cl-cards">';
		echo '<div class="lis-cl-card"><span class="n">' . esc_html( (string) $total ) . '</span>' . esc_html__( 'Activity entries', 'lis-changelog' ) . '</div>';
		echo '<div class="lis-cl-card"><span class="n">' . esc_html( (string) $rel ) . '</span>' . esc_html__( 'Published releases', 'lis-changelog' ) . '</div>';
		echo '<div class="lis-cl-card"><span class="n">' . esc_html( '' !== LIS_CL_Releases::current_version() ? 'v' . LIS_CL_Releases::current_version() : '—' ) . '</span>' . esc_html__( 'Current version', 'lis-changelog' ) . '</div>';
		echo '</div>';

		echo '<h2>' . esc_html__( 'By source', 'lis-changelog' ) . '</h2><ul class="lis-cl-srclist">';
		foreach ( $by_src as $r ) {
			echo '<li><code>' . esc_html( $r['source'] ) . '</code> — ' . esc_html( $r['c'] ) . '</li>';
		}
		echo '</ul>';

		echo '<h2>' . esc_html__( 'Recent activity', 'lis-changelog' ) . '</h2><table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'When', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Source', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Type', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Object', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Impact', 'lis-changelog' ) . '</th></tr></thead><tbody>';
		foreach ( $recent as $r ) {
			echo '<tr><td>' . esc_html( mysql2date( 'M j, g:i a', $r->created_at ) ) . '</td><td><code>' . esc_html( $r->source ) . '</code></td><td>' . esc_html( $r->activity_type ) . '</td><td>' . esc_html( $r->object_title ) . '</td><td>' . esc_html( LIS_CL_Impact::label( LIS_CL_Logger::effective_impact( $r ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Activity Log + detail view                                         */
	/* ------------------------------------------------------------------ */
	public static function page_activity(): void {
		self::guard();

		// Save edits to a single entry.
		if ( isset( $_POST['lis_cl_save_entry'] ) && check_admin_referer( 'lis_cl_save_entry' ) ) {
			self::save_entry_edits();
		}
		// Bulk visibility actions.
		if ( isset( $_POST['action'] ) && ! empty( $_POST['activity'] ) && check_admin_referer( 'bulk-activities' ) ) {
			self::handle_bulk();
		}

		// Detail view of one entry.
		if ( isset( $_GET['view'] ) ) {
			$id = (int) $_GET['view'];
			if ( check_admin_referer( 'lis_cl_view_' . $id ) ) {
				self::render_entry( $id );
				return;
			}
		}

		self::header( __( 'Activity Log', 'lis-changelog' ) );
		if ( ! class_exists( 'LIS_CL_Activity_Table' ) ) {
			require_once LIS_CL_DIR . 'admin/class-lis-cl-activity-table.php';
		}
		$table = new LIS_CL_Activity_Table();
		$table->prepare_items();
		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="lis-changelog-activity" />';
		$table->search_box( __( 'Search', 'lis-changelog' ), 'lis-cl-search' );
		$table->display();
		echo '</form></div>';
	}

	private static function render_entry( int $id ): void {
		global $wpdb;
		$at  = LIS_CL_Activator::table( 'activity' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$at} WHERE id = %d", $id ) );
		if ( ! $row ) {
			self::header( __( 'Activity', 'lis-changelog' ) );
			self::notice( __( 'Entry not found.', 'lis-changelog' ), 'error' );
			echo '</div>';
			return;
		}

		self::header( __( 'Activity entry', 'lis-changelog' ) . ' #' . $id );
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=lis-changelog-activity' ) ) . '">&larr; ' . esc_html__( 'Back to log', 'lis-changelog' ) . '</a></p>';

		echo '<table class="widefat lis-cl-kv"><tbody>';
		$fields = [
			__( 'When', 'lis-changelog' )    => mysql2date( 'M j, Y g:i a', $row->created_at ),
			__( 'Source', 'lis-changelog' )  => $row->source,
			__( 'Type', 'lis-changelog' )    => $row->activity_type,
			__( 'Object', 'lis-changelog' )  => $row->object_title . ( $row->object_id ? ' (#' . (int) $row->object_id . ')' : '' ),
			__( 'Context', 'lis-changelog' ) => $row->trigger_context,
			__( 'By', 'lis-changelog' )      => $row->user_display,
			__( 'Impact (auto)', 'lis-changelog' ) => LIS_CL_Impact::label( (int) $row->impact_auto ),
		];
		foreach ( $fields as $k => $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( (string) $v ) . '</td></tr>';
		}
		echo '</tbody></table>';

		// fields_changed from meta_json.
		$meta = self::entry_meta( (int) $row->detail_id );
		if ( ! empty( $meta['fields_changed'] ) ) {
			echo '<h2>' . esc_html__( 'Fields changed', 'lis-changelog' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Field', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Before', 'lis-changelog' ) . '</th><th>' . esc_html__( 'After', 'lis-changelog' ) . '</th></tr></thead><tbody>';
			foreach ( $meta['fields_changed'] as $c ) {
				echo '<tr><td>' . esc_html( $c['label'] ?? $c['field'] ?? '' ) . '</td><td><code>' . esc_html( (string) ( $c['old'] ?? '' ) ) . '</code></td><td><code>' . esc_html( (string) ( $c['new'] ?? '' ) ) . '</code></td></tr>';
			}
			echo '</tbody></table>';
		}

		// Code diff.
		if ( $row->has_diff ) {
			$diff = LIS_CL_Diff::render( $id );
			if ( $diff ) {
				echo '<h2>' . esc_html__( 'Diff', 'lis-changelog' ) . '</h2><div class="lis-cl-diff">' . wp_kses_post( $diff ) . '</div>';
			}
		}

		// Editable: impact override, visibility, summaries, tags.
		echo '<h2>' . esc_html__( 'Curate this entry', 'lis-changelog' ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'lis_cl_save_entry' );
		echo '<input type="hidden" name="entry_id" value="' . (int) $id . '" />';
		echo '<table class="form-table"><tbody>';

		echo '<tr><th>' . esc_html__( 'Visibility', 'lis-changelog' ) . '</th><td><select name="visibility">';
		printf( '<option value="0"%s>%s</option>', selected( (int) $row->visibility, 0, false ), esc_html__( 'Private', 'lis-changelog' ) );
		printf( '<option value="1"%s>%s</option>', selected( (int) $row->visibility, 1, false ), esc_html__( 'Public-eligible', 'lis-changelog' ) );
		echo '</select></td></tr>';

		echo '<tr><th>' . esc_html__( 'Impact override', 'lis-changelog' ) . '</th><td><select name="impact_override">';
		echo '<option value="">' . esc_html__( '(use auto)', 'lis-changelog' ) . '</option>';
		for ( $i = 0; $i <= 4; $i++ ) {
			printf( '<option value="%d"%s>%s</option>', $i, selected( (string) $row->impact_override, (string) $i, false ), esc_html( LIS_CL_Impact::label( $i ) ) );
		}
		echo '</select></td></tr>';

		echo '<tr><th>' . esc_html__( 'Public summary', 'lis-changelog' ) . '</th><td><textarea name="public_summary" rows="2" class="large-text">' . esc_textarea( (string) $row->public_summary ) . '</textarea><p class="description">' . esc_html__( 'User-facing wording. This is what the public changelog shows — never the snippet number.', 'lis-changelog' ) . '</p></td></tr>';
		echo '<tr><th>' . esc_html__( 'Internal note', 'lis-changelog' ) . '</th><td><textarea name="internal_note" rows="2" class="large-text">' . esc_textarea( (string) $row->internal_note ) . '</textarea></td></tr>';
		echo '<tr><th>' . esc_html__( 'Tags', 'lis-changelog' ) . '</th><td><input type="text" name="tags" class="regular-text" value="' . esc_attr( (string) $row->tags ) . '" /></td></tr>';
		echo '</tbody></table>';
		submit_button( __( 'Save entry', 'lis-changelog' ), 'primary', 'lis_cl_save_entry' );
		echo '</form></div>';
	}

	private static function entry_meta( int $detail_id ): array {
		if ( ! $detail_id ) {
			return [];
		}
		global $wpdb;
		$json = $wpdb->get_var( $wpdb->prepare( 'SELECT meta_json FROM ' . LIS_CL_Activator::table( 'detail' ) . ' WHERE id = %d', $detail_id ) );
		$dec  = json_decode( (string) $json, true );
		return is_array( $dec ) ? $dec : [];
	}

	private static function save_entry_edits(): void {
		global $wpdb;
		$id = (int) ( $_POST['entry_id'] ?? 0 );
		if ( ! $id ) {
			return;
		}
		$override = ( '' === ( $_POST['impact_override'] ?? '' ) ) ? null : (int) $_POST['impact_override'];
		$wpdb->update(
			LIS_CL_Activator::table( 'activity' ),
			[
				'visibility'      => (int) ( $_POST['visibility'] ?? 0 ),
				'impact_override' => $override,
				'public_summary'  => wp_kses_post( wp_unslash( (string) ( $_POST['public_summary'] ?? '' ) ) ),
				'internal_note'   => wp_kses_post( wp_unslash( (string) ( $_POST['internal_note'] ?? '' ) ) ),
				'tags'            => sanitize_text_field( wp_unslash( (string) ( $_POST['tags'] ?? '' ) ) ),
				'updated_at'      => current_time( 'mysql' ),
			],
			[ 'id' => $id ],
			[ '%d', $override === null ? '%s' : '%d', '%s', '%s', '%s', '%s' ],
			[ '%d' ]
		);
		self::notice( __( 'Entry updated.', 'lis-changelog' ) );
	}

	private static function handle_bulk(): void {
		global $wpdb;
		$action = sanitize_key( (string) $_POST['action'] );
		$ids    = array_map( 'intval', (array) $_POST['activity'] );
		$ids    = array_filter( $ids );
		if ( empty( $ids ) ) {
			return;
		}
		$vis = ( 'make_public' === $action ) ? 1 : ( ( 'make_private' === $action ) ? 0 : null );
		if ( null === $vis ) {
			return;
		}
		$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query( $wpdb->prepare(
			'UPDATE ' . LIS_CL_Activator::table( 'activity' ) . " SET visibility = %d WHERE id IN ($in)",
			array_merge( [ $vis ], $ids )
		) );
		self::notice( sprintf( /* translators: %d count */ __( 'Updated %d entries.', 'lis-changelog' ), count( $ids ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Patch Builder                                                      */
	/* ------------------------------------------------------------------ */
	public static function page_patches(): void {
		self::guard();
		global $wpdb;
		$pt = LIS_CL_Activator::table( 'patches' );
		$at = LIS_CL_Activator::table( 'activity' );

		if ( isset( $_POST['lis_cl_group'] ) && check_admin_referer( 'lis_cl_group' ) ) {
			$ids = array_filter( array_map( 'intval', (array) ( $_POST['activity'] ?? [] ) ) );
			if ( $ids ) {
				$wpdb->insert( $pt, [ 'title' => sanitize_text_field( wp_unslash( (string) ( $_POST['patch_title'] ?? 'Untitled patch' ) ) ), 'draft_summary' => '', 'status' => 'open', 'created_at' => current_time( 'mysql' ) ] );
				$pid = (int) $wpdb->insert_id;
				$in  = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				$wpdb->query( $wpdb->prepare( "UPDATE {$at} SET patch_id = %d WHERE id IN ($in)", array_merge( [ $pid ], $ids ) ) );
				self::notice( sprintf( __( 'Grouped %d entries into a patch.', 'lis-changelog' ), count( $ids ) ) );
			}
		}
		if ( isset( $_POST['lis_cl_promote'] ) && check_admin_referer( 'lis_cl_promote' ) ) {
			self::promote_patch( (int) $_POST['patch_id'] );
		}
		if ( isset( $_POST['lis_cl_ignore'] ) && check_admin_referer( 'lis_cl_ignore' ) ) {
			$wpdb->update( $pt, [ 'status' => 'ignored' ], [ 'id' => (int) $_POST['patch_id'] ], [ '%s' ], [ '%d' ] );
			self::notice( __( 'Patch ignored.', 'lis-changelog' ) );
		}

		self::header( __( 'Patch Builder', 'lis-changelog' ) );
		echo '<p class="description">' . esc_html__( 'Phase 1: manual grouping. Select ungrouped entries, group them, then promote a group into a draft release. Auto-suggested grouping arrives in Phase 2.', 'lis-changelog' ) . '</p>';

		// Open patches.
		$patches = $wpdb->get_results( "SELECT * FROM {$pt} WHERE status='open' ORDER BY id DESC" );
		if ( $patches ) {
			echo '<h2>' . esc_html__( 'Open patches', 'lis-changelog' ) . '</h2>';
			foreach ( $patches as $p ) {
				$members = $wpdb->get_results( $wpdb->prepare( "SELECT id, activity_type, object_title, public_summary FROM {$at} WHERE patch_id = %d ORDER BY created_at", (int) $p->id ) );
				echo '<div class="lis-cl-patch"><h3>' . esc_html( $p->title ) . ' <span class="lis-cl-objid">#' . (int) $p->id . '</span></h3><ul>';
				foreach ( $members as $m ) {
					echo '<li>' . esc_html( $m->activity_type ) . ' — ' . esc_html( $m->object_title ) . ( $m->public_summary ? ' <em>(' . esc_html( $m->public_summary ) . ')</em>' : '' ) . '</li>';
				}
				echo '</ul>';
				echo '<form method="post" style="display:inline">';
				wp_nonce_field( 'lis_cl_promote' );
				echo '<input type="hidden" name="patch_id" value="' . (int) $p->id . '" />';
				echo '<input type="text" name="version" placeholder="' . esc_attr__( 'e.g. 2.4.1', 'lis-changelog' ) . '" required /> ';
				submit_button( __( 'Promote to draft release', 'lis-changelog' ), 'primary', 'lis_cl_promote', false );
				echo '</form> ';
				echo '<form method="post" style="display:inline">';
				wp_nonce_field( 'lis_cl_ignore' );
				echo '<input type="hidden" name="patch_id" value="' . (int) $p->id . '" />';
				submit_button( __( 'Ignore', 'lis-changelog' ), 'delete', 'lis_cl_ignore', false );
				echo '</form>';
				echo '</div>';
			}
		}

		// Ungrouped entries to group.
		$ungrouped = $wpdb->get_results( "SELECT * FROM {$at} WHERE patch_id IS NULL AND release_id IS NULL ORDER BY created_at DESC LIMIT 100" );
		echo '<h2>' . esc_html__( 'Ungrouped entries', 'lis-changelog' ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'lis_cl_group' );
		echo '<p><input type="text" name="patch_title" placeholder="' . esc_attr__( 'Patch title', 'lis-changelog' ) . '" class="regular-text" /></p>';
		echo '<table class="widefat striped"><thead><tr><th></th><th>' . esc_html__( 'When', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Source', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Type', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Object', 'lis-changelog' ) . '</th></tr></thead><tbody>';
		foreach ( $ungrouped as $r ) {
			echo '<tr><td><input type="checkbox" name="activity[]" value="' . (int) $r->id . '" /></td><td>' . esc_html( mysql2date( 'M j, g:i a', $r->created_at ) ) . '</td><td><code>' . esc_html( $r->source ) . '</code></td><td>' . esc_html( $r->activity_type ) . '</td><td>' . esc_html( $r->object_title ) . '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button( __( 'Group selected into a patch', 'lis-changelog' ), 'primary', 'lis_cl_group' );
		echo '</form></div>';
	}

	private static function promote_patch( int $patch_id ): void {
		global $wpdb;
		$at      = LIS_CL_Activator::table( 'activity' );
		$pt      = LIS_CL_Activator::table( 'patches' );
		$version = LIS_CL_Releases::clean_version( (string) ( $_POST['version'] ?? '' ) );
		if ( ! $patch_id || '' === $version ) {
			return;
		}
		$members = $wpdb->get_results( $wpdb->prepare( "SELECT activity_type, public_summary FROM {$at} WHERE patch_id = %d", $patch_id ) );

		$sections = LIS_CL_Releases::default_sections();
		foreach ( $members as $m ) {
			$line = trim( (string) $m->public_summary );
			if ( '' === $line ) {
				continue;
			}
			$key = str_contains( $m->activity_type, 'fix' ) || str_contains( $m->activity_type, 'deleted' ) ? 'fixed' : 'added';
			$sections[ $key ][] = $line;
		}

		$rid = LIS_CL_Releases::save( [
			'version'      => $version,
			'release_date' => current_time( 'Y-m-d' ),
			'title'        => '',
			'status'       => 'draft',
			'sections'     => $sections,
		] );

		$wpdb->update( $at, [ 'release_id' => $rid ], [ 'patch_id' => $patch_id ], [ '%d' ], [ '%d' ] );
		$wpdb->update( $pt, [ 'status' => 'promoted' ], [ 'id' => $patch_id ], [ '%s' ], [ '%d' ] );

		self::notice( sprintf( __( 'Created draft release v%s from patch. Edit and publish it under Releases.', 'lis-changelog' ), $version ) );
	}

	/* ------------------------------------------------------------------ */
	/* Releases                                                           */
	/* ------------------------------------------------------------------ */
	public static function page_releases(): void {
		self::guard();
		global $wpdb;

		if ( isset( $_POST['lis_cl_save_release'] ) && check_admin_referer( 'lis_cl_save_release' ) ) {
			self::save_release();
		}
		if ( isset( $_GET['delete'] ) && check_admin_referer( 'lis_cl_del_release_' . (int) $_GET['delete'] ) ) {
			LIS_CL_Releases::delete( (int) $_GET['delete'] );
			self::notice( __( 'Release deleted.', 'lis-changelog' ) );
		}

		$edit = isset( $_GET['edit'] ) ? LIS_CL_Releases::get( (int) $_GET['edit'] ) : null;

		self::header( __( 'Releases', 'lis-changelog' ) );

		// Edit / new form.
		$sections = $edit ? json_decode( (string) $edit['sections_json'], true ) : LIS_CL_Releases::default_sections();
		$sections = is_array( $sections ) ? wp_parse_args( $sections, LIS_CL_Releases::default_sections() ) : LIS_CL_Releases::default_sections();

		echo '<h2>' . ( $edit ? esc_html__( 'Edit release', 'lis-changelog' ) : esc_html__( 'New release', 'lis-changelog' ) ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'lis_cl_save_release' );
		echo '<input type="hidden" name="release_id" value="' . ( $edit ? (int) $edit['id'] : 0 ) . '" />';
		echo '<table class="form-table"><tbody>';
		echo '<tr><th>' . esc_html__( 'Version', 'lis-changelog' ) . '</th><td><input type="text" name="version" value="' . esc_attr( $edit['version'] ?? '' ) . '" placeholder="2.4.1" required /> <span class="description">' . esc_html__( 'No leading "v".', 'lis-changelog' ) . '</span></td></tr>';
		echo '<tr><th>' . esc_html__( 'Date', 'lis-changelog' ) . '</th><td><input type="date" name="release_date" value="' . esc_attr( $edit['release_date'] ?? current_time( 'Y-m-d' ) ) . '" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Title', 'lis-changelog' ) . '</th><td><input type="text" name="title" class="regular-text" value="' . esc_attr( $edit['title'] ?? '' ) . '" /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Status', 'lis-changelog' ) . '</th><td><select name="status">';
		$st = $edit['status'] ?? 'draft';
		printf( '<option value="draft"%s>%s</option>', selected( $st, 'draft', false ), esc_html__( 'Draft', 'lis-changelog' ) );
		printf( '<option value="published"%s>%s</option>', selected( $st, 'published', false ), esc_html__( 'Published', 'lis-changelog' ) );
		echo '</select></td></tr>';
		foreach ( [ 'added' => 'Added', 'fixed' => 'Fixed', 'changed' => 'Changed', 'internal' => 'Internal (hidden publicly)' ] as $key => $label ) {
			$val = implode( "\n", (array) ( $sections[ $key ] ?? [] ) );
			echo '<tr><th>' . esc_html( $label ) . '</th><td><textarea name="sections[' . esc_attr( $key ) . ']" rows="4" class="large-text" placeholder="' . esc_attr__( 'One item per line', 'lis-changelog' ) . '">' . esc_textarea( $val ) . '</textarea></td></tr>';
		}
		echo '</tbody></table>';
		submit_button( $edit ? __( 'Update release', 'lis-changelog' ) : __( 'Create release', 'lis-changelog' ), 'primary', 'lis_cl_save_release' );
		echo '</form>';

		// List.
		$rows = $wpdb->get_results( 'SELECT * FROM ' . LIS_CL_Releases::table() . ' ORDER BY release_date DESC, id DESC LIMIT 200' );
		echo '<h2>' . esc_html__( 'All releases', 'lis-changelog' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Version', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Date', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Title', 'lis-changelog' ) . '</th><th>' . esc_html__( 'Status', 'lis-changelog' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$edit_url = admin_url( 'admin.php?page=lis-changelog-releases&edit=' . (int) $r->id );
			$del_url  = wp_nonce_url( admin_url( 'admin.php?page=lis-changelog-releases&delete=' . (int) $r->id ), 'lis_cl_del_release_' . (int) $r->id );
			echo '<tr><td>v' . esc_html( $r->version ) . '</td><td>' . esc_html( $r->release_date ) . '</td><td>' . esc_html( $r->title ) . '</td><td>' . esc_html( $r->status ) . '</td><td><a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'lis-changelog' ) . '</a> | <a href="' . esc_url( $del_url ) . '" onclick="return confirm(\'Delete?\')">' . esc_html__( 'Delete', 'lis-changelog' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function save_release(): void {
		$id   = (int) ( $_POST['release_id'] ?? 0 );
		$data = [
			'version'      => (string) ( $_POST['version'] ?? '' ),
			'release_date' => (string) ( $_POST['release_date'] ?? '' ),
			'title'        => (string) ( $_POST['title'] ?? '' ),
			'status'       => (string) ( $_POST['status'] ?? 'draft' ),
			'sections'     => array_map( static fn( $v ) => wp_unslash( (string) $v ), (array) ( $_POST['sections'] ?? [] ) ),
		];
		$rid = LIS_CL_Releases::save( $data, $id ?: null );
		self::notice( sprintf( __( 'Release v%s saved.', 'lis-changelog' ), LIS_CL_Releases::clean_version( $data['version'] ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Manual Entry                                                       */
	/* ------------------------------------------------------------------ */
	public static function page_manual(): void {
		self::guard();
		if ( isset( $_POST['lis_cl_manual'] ) && check_admin_referer( 'lis_cl_manual' ) ) {
			self::save_manual();
		}
		self::header( __( 'Manual Entry', 'lis-changelog' ) );
		echo '<form method="post"><table class="form-table"><tbody>';
		wp_nonce_field( 'lis_cl_manual' );
		echo '<tr><th>' . esc_html__( 'Title / object', 'lis-changelog' ) . '</th><td><input type="text" name="object_title" class="regular-text" required /></td></tr>';
		echo '<tr><th>' . esc_html__( 'Internal note', 'lis-changelog' ) . '</th><td><textarea name="internal_note" rows="3" class="large-text"></textarea></td></tr>';
		echo '<tr><th>' . esc_html__( 'Public summary', 'lis-changelog' ) . '</th><td><textarea name="public_summary" rows="2" class="large-text"></textarea></td></tr>';
		echo '<tr><th>' . esc_html__( 'Impact', 'lis-changelog' ) . '</th><td><select name="impact_override">';
		for ( $i = 0; $i <= 4; $i++ ) {
			printf( '<option value="%d"%s>%s</option>', $i, selected( $i, 1, false ), esc_html( LIS_CL_Impact::label( $i ) ) );
		}
		echo '</select></td></tr>';
		echo '<tr><th>' . esc_html__( 'What to do', 'lis-changelog' ) . '</th><td>';
		$modes = [
			'private'      => __( 'Private activity note only', 'lis-changelog' ),
			'public_draft' => __( 'Public changelog draft (mark public-eligible)', 'lis-changelog' ),
			'add_version'  => __( 'Append to an existing release', 'lis-changelog' ),
			'publish_now'  => __( 'Publish now to current version', 'lis-changelog' ),
		];
		foreach ( $modes as $k => $v ) {
			printf( '<label style="display:block"><input type="radio" name="mode" value="%s"%s /> %s</label>', esc_attr( $k ), checked( $k, 'private', false ), esc_html( $v ) );
		}
		// Existing release picker for add_version.
		global $wpdb;
		$rels = $wpdb->get_results( 'SELECT id, version, title FROM ' . LIS_CL_Releases::table() . ' ORDER BY release_date DESC LIMIT 50' );
		echo '<p>' . esc_html__( 'Release to append to:', 'lis-changelog' ) . ' <select name="release_id"><option value="0">—</option>';
		foreach ( $rels as $r ) {
			echo '<option value="' . (int) $r->id . '">v' . esc_html( $r->version ) . ( $r->title ? ' — ' . esc_html( $r->title ) : '' ) . '</option>';
		}
		echo '</select> ' . esc_html__( 'into section', 'lis-changelog' ) . ' <select name="section"><option value="added">Added</option><option value="fixed">Fixed</option><option value="changed">Changed</option><option value="internal">Internal</option></select></p>';
		echo '</td></tr>';
		echo '</tbody></table>';
		submit_button( __( 'Save manual entry', 'lis-changelog' ), 'primary', 'lis_cl_manual' );
		echo '</form></div>';
	}

	private static function save_manual(): void {
		$mode      = sanitize_key( (string) ( $_POST['mode'] ?? 'private' ) );
		$public    = wp_unslash( (string) ( $_POST['public_summary'] ?? '' ) );
		$visible   = in_array( $mode, [ 'public_draft', 'publish_now', 'add_version' ], true ) ? 1 : 0;

		$activity_id = LIS_CL_Logger::record( [
			'source'          => 'manual',
			'activity_type'   => 'manual.note',
			'object_type'     => 'manual',
			'object_title'    => sanitize_text_field( wp_unslash( (string) ( $_POST['object_title'] ?? '' ) ) ),
			'trigger_context' => 'admin',
			'visibility'      => $visible,
			'impact_override' => (int) ( $_POST['impact_override'] ?? 1 ),
			'public_summary'  => $public,
			'internal_note'   => wp_unslash( (string) ( $_POST['internal_note'] ?? '' ) ),
		] );

		if ( in_array( $mode, [ 'add_version', 'publish_now' ], true ) && '' !== trim( $public ) ) {
			$section = in_array( ( $_POST['section'] ?? 'added' ), [ 'added', 'fixed', 'changed', 'internal' ], true ) ? $_POST['section'] : 'added';
			if ( 'publish_now' === $mode ) {
				$rid = self::ensure_current_release();
			} else {
				$rid = (int) ( $_POST['release_id'] ?? 0 );
			}
			if ( $rid ) {
				self::append_to_release( $rid, (string) $section, $public );
			}
		}

		self::notice( __( 'Manual entry saved.', 'lis-changelog' ) );
	}

	private static function ensure_current_release(): int {
		global $wpdb;
		$version = LIS_CL_Releases::current_version();
		if ( '' === $version ) {
			return 0;
		}
		$rid     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . LIS_CL_Releases::table() . ' WHERE version = %s ORDER BY id DESC LIMIT 1', $version ) );
		if ( $rid ) {
			return $rid;
		}
		return LIS_CL_Releases::save( [
			'version'      => $version,
			'release_date' => current_time( 'Y-m-d' ),
			'status'       => 'published',
			'sections'     => LIS_CL_Releases::default_sections(),
		] );
	}

	private static function append_to_release( int $rid, string $section, string $line ): void {
		$rel = LIS_CL_Releases::get( $rid );
		if ( ! $rel ) {
			return;
		}
		$sections = json_decode( (string) $rel['sections_json'], true );
		$sections = is_array( $sections ) ? wp_parse_args( $sections, LIS_CL_Releases::default_sections() ) : LIS_CL_Releases::default_sections();
		$sections[ $section ][] = $line;
		LIS_CL_Releases::save( [
			'version'      => $rel['version'],
			'release_date' => $rel['release_date'],
			'title'        => $rel['title'],
			'status'       => $rel['status'],
			'sections'     => $sections,
		], $rid );
	}

	/* ------------------------------------------------------------------ */
	/* Version                                                            */
	/* ------------------------------------------------------------------ */
	public static function page_version(): void {
		self::guard();
		$cur = LIS_CL_Releases::current_version();
		self::header( __( 'Version', 'lis-changelog' ) );
		echo '<p>' . esc_html__( 'Current public site version:', 'lis-changelog' ) . ' <strong>' . esc_html( '' !== $cur ? 'v' . $cur : '—' ) . '</strong></p>';
		echo '<p class="description">' . esc_html__( 'Read from the Site Changelog (newest entry). To change it, log a new entry in Tools → Site Changelog.', 'lis-changelog' ) . '</p>';
		echo '<p class="description" style="margin-top:1em">' . esc_html__( 'Use [lis_version] to print this anywhere, and [lis_changelog] for the public release list.', 'lis-changelog' ) . '</p></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Import                                                             */
	/* ------------------------------------------------------------------ */
	public static function page_import(): void {
		self::guard();
		if ( isset( $_POST['lis_cl_import'] ) && check_admin_referer( 'lis_cl_import' ) ) {
			$count = self::do_import( wp_unslash( (string) ( $_POST['data'] ?? '' ) ) );
			self::notice( sprintf( __( 'Imported %d releases.', 'lis-changelog' ), $count ) );
		}
		self::header( __( 'Import', 'lis-changelog' ) );
		echo '<p class="description">' . esc_html__( 'Paste the old changelog, one row per line, columns separated by TAB or | (pipe): version | date | type | description | snippets | by. Lines without a leading version are appended to the previous row\'s description.', 'lis-changelog' ) . '</p>';
		echo '<form method="post">';
		wp_nonce_field( 'lis_cl_import' );
		echo '<textarea name="data" rows="14" class="large-text code" placeholder="2.4.0&#9;2026-06-12&#9;Feature&#9;LIS Events v0.8.0 — ...&#9;LIS Events&#9;Lucca"></textarea>';
		submit_button( __( 'Import', 'lis-changelog' ), 'primary', 'lis_cl_import' );
		echo '</form></div>';
	}

	private static function do_import( string $data ): int {
		$lines = preg_split( '/\r\n|\r|\n/', $data );
		$count = 0;
		$last  = null;
		foreach ( $lines as $line ) {
			$line = rtrim( $line );
			if ( '' === trim( $line ) ) {
				continue;
			}
			$parts = ( str_contains( $line, "\t" ) ) ? explode( "\t", $line ) : explode( '|', $line );
			$parts = array_map( 'trim', $parts );
			$ver   = LIS_CL_Releases::clean_version( $parts[0] ?? '' );

			// Continuation line (no version-looking first column).
			if ( ! preg_match( '/^\d+(\.\d+){1,3}$/', $ver ) ) {
				if ( $last ) {
					$rel = LIS_CL_Releases::get( $last );
					if ( $rel ) {
						$sections = json_decode( (string) $rel['sections_json'], true ) ?: LIS_CL_Releases::default_sections();
						$sections['changed'][] = sanitize_text_field( $line );
						LIS_CL_Releases::save( [ 'version' => $rel['version'], 'release_date' => $rel['release_date'], 'title' => $rel['title'], 'status' => $rel['status'], 'sections' => $sections ], $last );
					}
				}
				continue;
			}

			$date = $parts[1] ?? '';
			$type = strtolower( $parts[2] ?? 'changed' );
			$desc = $parts[3] ?? '';
			$by   = $parts[5] ?? '';

			$key = str_contains( $type, 'fix' ) ? 'fixed' : ( str_contains( $type, 'refactor' ) || str_contains( $type, 'breaking' ) ? 'changed' : 'added' );
			$sections = LIS_CL_Releases::default_sections();
			if ( '' !== $desc ) {
				$sections[ $key ][] = sanitize_text_field( $desc );
			}

			$last = LIS_CL_Releases::save( [
				'version'      => $ver,
				'release_date' => $date,
				'title'        => '',
				'status'       => 'published',
				'sections'     => $sections,
			] );
			$count++;
		}
		return $count;
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                           */
	/* ------------------------------------------------------------------ */
	public static function page_settings(): void {
		self::guard();
		if ( isset( $_POST['lis_cl_settings_save'] ) && check_admin_referer( 'lis_cl_settings' ) ) {
			$weights = [];
			foreach ( array_keys( LIS_CL_Impact::default_weights() ) as $k ) {
				$weights[ $k ] = (int) ( $_POST['w'][ $k ] ?? 0 );
			}
			update_option( 'lis_cl_settings', [
				'log_ip'               => ! empty( $_POST['log_ip'] ) ? 1 : 0,
				'public_show_internal' => ! empty( $_POST['public_show_internal'] ) ? 1 : 0,
				'impact_weights'       => $weights,
			] );
			self::notice( __( 'Settings saved.', 'lis-changelog' ) );
		}
		$s = get_option( 'lis_cl_settings', LIS_CL_Activator::default_settings() );
		$w = wp_parse_args( $s['impact_weights'] ?? [], LIS_CL_Impact::default_weights() );

		self::header( __( 'Settings', 'lis-changelog' ) );
		echo '<form method="post">';
		wp_nonce_field( 'lis_cl_settings' );
		echo '<table class="form-table"><tbody>';
		echo '<tr><th>' . esc_html__( 'Log IP / user agent', 'lis-changelog' ) . '</th><td><label><input type="checkbox" name="log_ip" value="1" ' . checked( ! empty( $s['log_ip'] ), true, false ) . ' /> ' . esc_html__( 'Store IP and user agent on activity entries (off by default).', 'lis-changelog' ) . '</label></td></tr>';
		echo '<tr><th>' . esc_html__( 'Public Internal section', 'lis-changelog' ) . '</th><td><label><input type="checkbox" name="public_show_internal" value="1" ' . checked( ! empty( $s['public_show_internal'] ), true, false ) . ' /> ' . esc_html__( 'Show the Internal section in the public changelog by default.', 'lis-changelog' ) . '</label></td></tr>';
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'Impact weights', 'lis-changelog' ) . '</h2><p class="description">' . esc_html__( 'These bias the auto impact suggestion only. The per-entry override always wins.', 'lis-changelog' ) . '</p>';
		echo '<table class="form-table"><tbody>';
		foreach ( $w as $key => $val ) {
			echo '<tr><th>' . esc_html( $key ) . '</th><td><input type="number" name="w[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $val ) . '" /></td></tr>';
		}
		echo '</tbody></table>';
		submit_button( __( 'Save settings', 'lis-changelog' ), 'primary', 'lis_cl_settings_save' );
		echo '</form></div>';
	}
}
