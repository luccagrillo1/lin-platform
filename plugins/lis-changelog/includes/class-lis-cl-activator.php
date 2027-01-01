<?php
/**
 * Activation + schema management for ChangeLog.
 *
 * Storage model is deliberately split:
 *  - lis_cl_activity : narrow, heavily indexed spine. Every filter/list hits this.
 *  - lis_cl_detail   : cold blobs (old/new/diff/meta_json). Read only on entry open.
 *  - lis_cl_shadow   : last-known object state, so diffs never depend on a source
 *                      plugin handing us the old value.
 *  - lis_cl_releases : public changelog version history.
 *  - lis_cl_patches  : grouping of activity entries into a release.
 *
 * Nothing is deleted on deactivate. Uninstall is intentionally a no-op.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Activator {

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'lis_cl_' . $name;
	}

	public static function activate(): void {
		self::create_tables();
		self::seed_options();
		self::seed_snippet_shadow();
		update_option( 'lis_cl_db_version', LIS_CL_DB_VERSION );
	}

	/**
	 * Runs on every load; cheap no-op unless the schema version changed.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( 'lis_cl_db_version' ) === LIS_CL_DB_VERSION ) {
			return;
		}
		self::create_tables();
		self::seed_options();
		// v0.1.5: the current version now comes from the Site Changelog; drop the stale copy.
		delete_option( 'lis_cl_current_version' );
		update_option( 'lis_cl_db_version', LIS_CL_DB_VERSION );
	}

	private static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$activity = self::table( 'activity' );
		$detail   = self::table( 'detail' );
		$shadow   = self::table( 'shadow' );
		$releases = self::table( 'releases' );
		$patches  = self::table( 'patches' );

		$sql = [];

		$sql[] = "CREATE TABLE {$activity} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_display varchar(190) NOT NULL DEFAULT '',
  source varchar(40) NOT NULL DEFAULT 'manual',
  activity_type varchar(60) NOT NULL DEFAULT '',
  object_type varchar(40) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned DEFAULT NULL,
  object_title varchar(255) NOT NULL DEFAULT '',
  trigger_context varchar(20) NOT NULL DEFAULT 'admin',
  impact_auto tinyint(3) NOT NULL DEFAULT 0,
  impact_override tinyint(3) DEFAULT NULL,
  release_type_auto tinyint(3) DEFAULT NULL,
  visibility tinyint(1) NOT NULL DEFAULT 0,
  has_diff tinyint(1) NOT NULL DEFAULT 0,
  patch_id bigint(20) unsigned DEFAULT NULL,
  release_id bigint(20) unsigned DEFAULT NULL,
  public_summary text,
  internal_note text,
  tags varchar(255) NOT NULL DEFAULT '',
  ip varchar(45) NOT NULL DEFAULT '',
  user_agent varchar(255) NOT NULL DEFAULT '',
  detail_id bigint(20) unsigned DEFAULT NULL,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY user_id (user_id),
  KEY source_created (source,created_at),
  KEY object (object_type,object_id),
  KEY activity_type (activity_type),
  KEY visibility (visibility),
  KEY patch_id (patch_id),
  KEY release_id (release_id),
  KEY impact_auto (impact_auto)
) {$charset};";

		$sql[] = "CREATE TABLE {$detail} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  activity_id bigint(20) unsigned NOT NULL DEFAULT 0,
  old_value longtext,
  new_value longtext,
  diff_unified longtext,
  meta_json longtext,
  PRIMARY KEY  (id),
  KEY activity_id (activity_id)
) {$charset};";

		$sql[] = "CREATE TABLE {$shadow} (
  object_type varchar(40) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  snapshot longtext,
  content_hash char(40) NOT NULL DEFAULT '',
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY  (object_type,object_id)
) {$charset};";

		$sql[] = "CREATE TABLE {$releases} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  version varchar(20) NOT NULL DEFAULT '',
  release_date date DEFAULT NULL,
  title varchar(255) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT 'draft',
  release_type tinyint(3) NOT NULL DEFAULT 0,
  sections_json longtext,
  created_at datetime DEFAULT NULL,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY version (version),
  KEY status (status)
) {$charset};";

		$sql[] = "CREATE TABLE {$patches} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  suggested_version varchar(20) NOT NULL DEFAULT '',
  title varchar(255) NOT NULL DEFAULT '',
  draft_summary text,
  status varchar(12) NOT NULL DEFAULT 'open',
  created_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) {$charset};";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}
	}

	private static function seed_options(): void {
		if ( false === get_option( 'lis_cl_settings', false ) ) {
			add_option( 'lis_cl_settings', LIS_CL_Activator::default_settings() );
		}
	}

	public static function default_settings(): array {
		return [
			'log_ip'               => 0,   // OFF by default (privacy).
			'public_show_internal' => 0,   // public changelog hides Internal section.
			'impact_weights'       => LIS_CL_Impact::default_weights(),
		];
	}

	/**
	 * Seed the shadow table from the Code Snippets table so the very first edit
	 * after install produces a real diff instead of a baseline-less entry.
	 */
	private static function seed_snippet_shadow(): void {
		global $wpdb;
		$snippets = $wpdb->prefix . 'snippets';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $snippets ) );
		if ( $exists !== $snippets ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( "SELECT id, name, description, code, tags, scope, priority, active FROM {$snippets}", ARRAY_A );
		if ( ! $rows ) {
			return;
		}
		foreach ( $rows as $row ) {
			$snap = [
				'name'        => (string) ( $row['name'] ?? '' ),
				'description' => (string) ( $row['description'] ?? '' ),
				'code'        => (string) ( $row['code'] ?? '' ),
				'tags'        => (string) ( $row['tags'] ?? '' ),
				'scope'       => (string) ( $row['scope'] ?? '' ),
				'priority'    => (string) ( $row['priority'] ?? '' ),
				'active'      => (string) ( $row['active'] ?? '' ),
			];
			LIS_CL_Shadow::set( 'snippet', (int) $row['id'], $snap );
		}
	}
}
