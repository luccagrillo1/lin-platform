<?php
/**
 * Activity Log list table. Reads only the spine table (lis_cl_activity) for the
 * list view; the heavy detail/diff is loaded separately when an entry is opened.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class LIS_CL_Activity_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( [
			'singular' => 'activity',
			'plural'   => 'activities',
			'ajax'     => false,
		] );
	}

	public function get_columns(): array {
		return [
			'cb'            => '<input type="checkbox" />',
			'created_at'    => __( 'When', 'lis-changelog' ),
			'source'        => __( 'Source', 'lis-changelog' ),
			'activity_type' => __( 'Type', 'lis-changelog' ),
			'object_title'  => __( 'Object', 'lis-changelog' ),
			'impact'        => __( 'Impact', 'lis-changelog' ),
			'visibility'    => __( 'Visibility', 'lis-changelog' ),
			'user_display'  => __( 'By', 'lis-changelog' ),
		];
	}

	protected function get_sortable_columns(): array {
		return [
			'created_at' => [ 'created_at', true ],
			'source'     => [ 'source', false ],
			'impact'     => [ 'impact_auto', false ],
		];
	}

	protected function column_cb( $item ): string {
		return sprintf( '<input type="checkbox" name="activity[]" value="%d" />', (int) $item->id );
	}

	protected function column_created_at( $item ): string {
		$when = mysql2date( 'M j, Y g:i a', $item->created_at );
		$view = wp_nonce_url(
			add_query_arg( [ 'page' => 'lis-changelog-activity', 'view' => (int) $item->id ], admin_url( 'admin.php' ) ),
			'lis_cl_view_' . (int) $item->id
		);
		$actions = [
			'view' => '<a href="' . esc_url( $view ) . '">' . esc_html__( 'View', 'lis-changelog' ) . '</a>',
		];
		return '<strong>' . esc_html( $when ) . '</strong>' . $this->row_actions( $actions );
	}

	protected function column_source( $item ): string {
		return '<code>' . esc_html( $item->source ) . '</code>';
	}

	protected function column_activity_type( $item ): string {
		$diff = $item->has_diff ? ' <span title="' . esc_attr__( 'Has diff', 'lis-changelog' ) . '">◧</span>' : '';
		return esc_html( $item->activity_type ) . $diff;
	}

	protected function column_object_title( $item ): string {
		$id = $item->object_id ? ' <span class="lis-cl-objid">#' . (int) $item->object_id . '</span>' : '';
		return esc_html( $item->object_title ) . $id;
	}

	protected function column_impact( $item ): string {
		$bucket = LIS_CL_Logger::effective_impact( $item );
		$label  = LIS_CL_Impact::label( $bucket );
		$over   = ( null !== $item->impact_override ) ? ' *' : '';
		return '<span class="lis-cl-impact lis-cl-impact-' . (int) $bucket . '">' . esc_html( $label . $over ) . '</span>';
	}

	protected function column_visibility( $item ): string {
		return $item->visibility
			? '<span class="lis-cl-vis-public">' . esc_html__( 'Public-eligible', 'lis-changelog' ) . '</span>'
			: '<span class="lis-cl-vis-private">' . esc_html__( 'Private', 'lis-changelog' ) . '</span>';
	}

	protected function column_user_display( $item ): string {
		return esc_html( $item->user_display );
	}

	protected function column_default( $item, $column_name ): string {
		return isset( $item->$column_name ) ? esc_html( (string) $item->$column_name ) : '';
	}

	protected function get_bulk_actions(): array {
		return [
			'make_private' => __( 'Mark private', 'lis-changelog' ),
			'make_public'  => __( 'Mark public-eligible', 'lis-changelog' ),
		];
	}

	/** Build WHERE from request filters; returns [where_sql, params]. */
	private function build_where(): array {
		$where  = [ '1=1' ];
		$params = [];

		$map = [
			'source'        => 'source',
			'activity_type' => 'activity_type',
			'trigger_context' => 'trigger_context',
		];
		foreach ( $map as $req => $col ) {
			$val = isset( $_REQUEST[ $req ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $req ] ) ) : '';
			if ( '' !== $val ) {
				$where[]  = "$col = %s";
				$params[] = $val;
			}
		}

		if ( isset( $_REQUEST['visibility'] ) && '' !== $_REQUEST['visibility'] && 'all' !== $_REQUEST['visibility'] ) {
			$where[]  = 'visibility = %d';
			$params[] = (int) $_REQUEST['visibility'];
		}
		if ( ! empty( $_REQUEST['has_diff'] ) ) {
			$where[] = 'has_diff = 1';
		}
		if ( ! empty( $_REQUEST['object_id'] ) ) {
			$where[]  = 'object_id = %d';
			$params[] = (int) $_REQUEST['object_id'];
		}
		if ( ! empty( $_REQUEST['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) . ' 00:00:00';
		}
		if ( ! empty( $_REQUEST['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) . ' 23:59:59';
		}
		if ( ! empty( $_REQUEST['s'] ) ) {
			$s        = '%' . $GLOBALS['wpdb']->esc_like( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) . '%';
			$where[]  = '(object_title LIKE %s OR public_summary LIKE %s OR internal_note LIKE %s)';
			$params[] = $s;
			$params[] = $s;
			$params[] = $s;
		}

		return [ implode( ' AND ', $where ), $params ];
	}

	public function prepare_items(): void {
		global $wpdb;
		$table = LIS_CL_Activator::table( 'activity' );

		$this->_column_headers = [ $this->get_columns(), [], $this->get_sortable_columns() ];

		[ $where, $params ] = $this->build_where();

		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : 'created_at';
		$allowed = [ 'created_at', 'source', 'impact_auto' ];
		if ( ! in_array( $orderby, $allowed, true ) ) {
			$orderby = 'created_at';
		}
		$order = ( isset( $_REQUEST['order'] ) && 'asc' === strtolower( (string) $_REQUEST['order'] ) ) ? 'ASC' : 'DESC';

		$per_page = 30;
		$paged    = max( 1, (int) ( $_REQUEST['paged'] ?? 1 ) );
		$offset   = ( $paged - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		$total     = (int) ( $params
			? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) )
			: $wpdb->get_var( $count_sql ) );

		$data_sql      = "SELECT * FROM {$table} WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$data_params   = array_merge( $params, [ $per_page, $offset ] );
		$this->items   = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ) );

		$this->set_pagination_args( [
			'total_items' => $total,
			'per_page'    => $per_page,
			'total_pages' => (int) ceil( $total / $per_page ),
		] );
	}

	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}
		$source  = isset( $_REQUEST['source'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['source'] ) ) : '';
		$vis     = isset( $_REQUEST['visibility'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['visibility'] ) ) : '';
		$context = isset( $_REQUEST['trigger_context'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['trigger_context'] ) ) : '';
		$from    = isset( $_REQUEST['date_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_from'] ) ) : '';
		$to      = isset( $_REQUEST['date_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date_to'] ) ) : '';
		$has_diff= ! empty( $_REQUEST['has_diff'] );

		$sources = [ 'code_snippets' => 'Code Snippets', 'lis_events' => 'LIS Events', 'manual' => 'Manual', 'settings' => 'Settings', 'import' => 'Import' ];
		echo '<div class="alignleft actions">';
		echo '<select name="source"><option value="">' . esc_html__( 'All sources', 'lis-changelog' ) . '</option>';
		foreach ( $sources as $k => $v ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $source, $k, false ), esc_html( $v ) );
		}
		echo '</select>';

		echo '<select name="visibility"><option value="">' . esc_html__( 'Any visibility', 'lis-changelog' ) . '</option>';
		printf( '<option value="0"%s>%s</option>', selected( $vis, '0', false ), esc_html__( 'Private', 'lis-changelog' ) );
		printf( '<option value="1"%s>%s</option>', selected( $vis, '1', false ), esc_html__( 'Public-eligible', 'lis-changelog' ) );
		echo '</select>';

		echo '<select name="trigger_context"><option value="">' . esc_html__( 'Any context', 'lis-changelog' ) . '</option>';
		foreach ( [ 'admin', 'frontend', 'cron', 'system', 'import' ] as $c ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $c ), selected( $context, $c, false ), esc_html( $c ) );
		}
		echo '</select>';

		echo '<input type="date" name="date_from" value="' . esc_attr( $from ) . '" />';
		echo '<input type="date" name="date_to" value="' . esc_attr( $to ) . '" />';
		echo '<label style="margin:0 6px;"><input type="checkbox" name="has_diff" value="1" ' . checked( $has_diff, true, false ) . ' /> ' . esc_html__( 'Has diff', 'lis-changelog' ) . '</label>';

		submit_button( __( 'Filter', 'lis-changelog' ), '', 'filter_action', false );
		echo '</div>';
	}
}
