<?php
/**
 * Releases + public version.
 *
 * The current public version is NOT stored by this plugin. It is read from the
 * Site Changelog option (lis_changelog, owned by Code Snippet #20): the newest
 * entry is $log[0]. Read-only here; this plugin never writes that option.
 * Release rows are the history.
 * sections_json holds { added:[], fixed:[], changed:[], internal:[] }.
 * The Internal section is hidden from the public render unless explicitly shown.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Releases {

	public static function table(): string {
		return LIS_CL_Activator::table( 'releases' );
	}

	/**
	 * Current site version, read from the Site Changelog (newest entry is $log[0]).
	 * Returns '' when the log is empty or unreadable. Never write to that option.
	 */
	public static function current_version(): string {
		$log = get_option( 'lis_changelog', [] );
		if ( ! is_array( $log ) || empty( $log[0] ) || ! is_array( $log[0] ) || empty( $log[0]['version'] ) ) {
			return '';
		}
		return ltrim( (string) $log[0]['version'], 'vV' );
	}

	/** Strip a leading "v" — the field stores "2.4.0", display adds the v. */
	public static function clean_version( string $v ): string {
		$v = trim( $v );
		$v = ltrim( $v, 'vV' );
		return sanitize_text_field( $v );
	}

	public static function default_sections(): array {
		return [ 'added' => [], 'fixed' => [], 'changed' => [], 'internal' => [] ];
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);
		return $row ?: null;
	}

	/**
	 * @param array $data version, release_date, title, status, release_type, sections (array)
	 * @return int Release ID.
	 */
	public static function save( array $data, ?int $id = null ): int {
		global $wpdb;
		$now      = current_time( 'mysql' );
		$sections = is_array( $data['sections'] ?? null ) ? $data['sections'] : self::default_sections();

		$fields = [
			'version'      => self::clean_version( (string) ( $data['version'] ?? '' ) ),
			'release_date' => self::clean_date( (string) ( $data['release_date'] ?? '' ) ),
			'title'        => sanitize_text_field( (string) ( $data['title'] ?? '' ) ),
			'status'       => in_array( ( $data['status'] ?? 'draft' ), [ 'draft', 'published' ], true ) ? $data['status'] : 'draft',
			'release_type' => (int) ( $data['release_type'] ?? 0 ),
			'sections_json'=> wp_json_encode( self::sanitize_sections( $sections ) ),
			'updated_at'   => $now,
		];

		if ( $id ) {
			$wpdb->update( self::table(), $fields, [ 'id' => $id ], null, [ '%d' ] );
			return $id;
		}
		$fields['created_at'] = $now;
		$wpdb->insert( self::table(), $fields );
		return (int) $wpdb->insert_id;
	}

	private static function sanitize_sections( array $sections ): array {
		$out = self::default_sections();
		foreach ( $out as $key => $_ ) {
			$lines = $sections[ $key ] ?? [];
			if ( is_string( $lines ) ) {
				$lines = preg_split( '/\r\n|\r|\n/', $lines );
			}
			$lines = array_values( array_filter( array_map(
				static fn( $l ) => sanitize_text_field( (string) $l ),
				(array) $lines
			), static fn( $l ) => '' !== $l ) );
			$out[ $key ] = $lines;
		}
		return $out;
	}

	private static function clean_date( string $date ): ?string {
		$date = trim( $date );
		if ( '' === $date ) {
			return current_time( 'Y-m-d' );
		}
		$ts = strtotime( $date );
		return $ts ? gmdate( 'Y-m-d', $ts ) : current_time( 'Y-m-d' );
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
	}

	/**
	 * @return array<int,array> Published releases, newest first.
	 */
	public static function published( array $args = [] ): array {
		global $wpdb;
		$limit   = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 50;
		$version = isset( $args['version'] ) ? self::clean_version( (string) $args['version'] ) : '';

		$sql    = 'SELECT * FROM ' . self::table() . " WHERE status = 'published'";
		$params = [];
		if ( '' !== $version ) {
			$sql     .= ' AND version = %s';
			$params[] = $version;
		}
		$sql     .= ' ORDER BY release_date DESC, id DESC LIMIT %d';
		$params[] = $limit;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		return $rows ?: [];
	}

	/** Render published releases to HTML. Internal hidden unless $show_internal. */
	public static function render_public( array $args = [] ): string {
		$settings      = get_option( 'lis_cl_settings', [] );
		$show_internal = isset( $args['show_internal'] )
			? (bool) $args['show_internal']
			: ! empty( $settings['public_show_internal'] );

		$rows = self::published( $args );
		if ( empty( $rows ) ) {
			return '<div class="lis-cl-changelog lis-cl-empty">' . esc_html__( 'No releases yet.', 'lis-changelog' ) . '</div>';
		}

		$labels = [ 'added' => __( 'Added', 'lis-changelog' ), 'fixed' => __( 'Fixed', 'lis-changelog' ), 'changed' => __( 'Changed', 'lis-changelog' ), 'internal' => __( 'Internal', 'lis-changelog' ) ];

		$out = '<div class="lis-cl-changelog">';
		foreach ( $rows as $r ) {
			$sections = json_decode( (string) $r['sections_json'], true );
			$sections = is_array( $sections ) ? $sections : self::default_sections();
			$date     = $r['release_date'] ? date_i18n( get_option( 'date_format' ), strtotime( $r['release_date'] ) ) : '';

			$out .= '<section class="lis-cl-release">';
			$out .= '<h3 class="lis-cl-release-head">v' . esc_html( $r['version'] );
			if ( $r['title'] ) {
				$out .= ' <span class="lis-cl-release-title">' . esc_html( $r['title'] ) . '</span>';
			}
			if ( $date ) {
				$out .= ' <span class="lis-cl-release-date">· ' . esc_html( $date ) . '</span>';
			}
			$out .= '</h3>';

			foreach ( $labels as $key => $label ) {
				if ( 'internal' === $key && ! $show_internal ) {
					continue;
				}
				$lines = $sections[ $key ] ?? [];
				if ( empty( $lines ) ) {
					continue;
				}
				$out .= '<div class="lis-cl-section lis-cl-' . esc_attr( $key ) . '"><h4>' . esc_html( $label ) . '</h4><ul>';
				foreach ( $lines as $line ) {
					$out .= '<li>' . esc_html( $line ) . '</li>';
				}
				$out .= '</ul></div>';
			}
			$out .= '</section>';
		}
		$out .= '</div>';
		return $out;
	}
}
