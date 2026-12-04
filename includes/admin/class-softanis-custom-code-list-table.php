<?php

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Softanis_Custom_Code_List_Table' ) ) {
	class Softanis_Custom_Code_List_Table extends WP_List_Table {
		private int $per_page = 20;

		public function __construct() {
			parent::__construct(
				array(
					'singular' => 'softanis_custom_code',
					'plural'   => 'softanis_custom_codes',
					'ajax'     => false,
				)
			);
		}

		public function get_columns(): array {
			return array(
				'name'       => __( 'Name', 'softanis-custom-code' ),
				'location'   => __( 'Location', 'softanis-custom-code' ),
				'created_at' => __( 'Created Date', 'softanis-custom-code' ),
				'created_by' => __( 'Added By', 'softanis-custom-code' ),
				'actions'    => __( 'Action', 'softanis-custom-code' ),
			);
		}

		protected function get_sortable_columns(): array {
			return array(
				'name'       => array( 'name', false ),
				'location'   => array( 'location', false ),
				'created_at' => array( 'created_at', true ),
			);
		}

		public function no_items(): void {
			echo esc_html__( 'No custom code found.', 'softanis-custom-code' );
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_default( $item, $column_name ) {
			if ( isset( $item[ $column_name ] ) ) {
				return esc_html( (string) $item[ $column_name ] );
			}
			return '';
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_name( $item ): string {
			$name = isset( $item['name'] ) ? (string) $item['name'] : '';
			if ( '' === $name ) {
				$name = __( '(no title)', 'softanis-custom-code' );
			}

			return sprintf(
				'<strong>%s</strong>',
				esc_html( $name )
			);
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_location( $item ): string {
			$placement = isset( $item['placement'] ) ? (string) $item['placement'] : 'header';
			$type      = isset( $item['location_type'] ) ? (string) $item['location_type'] : 'everywhere';
			$value     = isset( $item['location_value'] ) ? (string) $item['location_value'] : '';

			$placement_label = ( 'footer' === $placement ) ? __( 'Footer', 'softanis-custom-code' ) : __( 'Header', 'softanis-custom-code' );
			$target_label    = $this->format_location_target( $type, $value );

			return esc_html( $placement_label . ' — ' . $target_label );
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_created_at( $item ): string {
			$raw = isset( $item['created_at'] ) ? (string) $item['created_at'] : '';
			if ( '' === $raw ) {
				return '&mdash;';
			}

			$timestamp = strtotime( $raw );
			if ( ! $timestamp ) {
				return esc_html( $raw );
			}

			return esc_html( date_i18n( get_option( 'date_format' ), $timestamp ) );
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_created_by( $item ): string {
			$user_id = isset( $item['created_by'] ) ? absint( $item['created_by'] ) : 0;
			if ( ! $user_id ) {
				return '&mdash;';
			}
			$user = get_user_by( 'id', $user_id );
			if ( ! $user ) {
				return '&mdash;';
			}
			return esc_html( $user->display_name );
		}

		/**
		 * @param array<string, mixed> $item
		 */
		public function column_actions( $item ): string {
			$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( ! $id ) {
				return '&mdash;';
			}

			$edit_url = add_query_arg(
				array(
					'page' => 'softanis-custom-code-add',
					'id'   => $id,
				),
				admin_url( 'admin.php' )
			);

			$delete_url = wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'softanis_custom_code_delete',
						'id'     => $id,
					),
					admin_url( 'admin-post.php' )
				),
				'softanis_custom_code_delete_' . $id
			);

			$actions = array(
				sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), esc_html__( 'Edit', 'softanis-custom-code' ) ),
				sprintf( '<a href="%s" class="submitdelete">%s</a>', esc_url( $delete_url ), esc_html__( 'Delete', 'softanis-custom-code' ) ),
			);

			return implode( ' | ', $actions );
		}

		public function prepare_items(): void {
			$this->per_page = $this->get_items_per_page( 'softanis_custom_code_per_page', 20 );

			$columns  = $this->get_columns();
			$hidden   = array();
			$sortable = $this->get_sortable_columns();
			$this->_column_headers = array( $columns, $hidden, $sortable );

			$current_page = $this->get_pagenum();
			$search        = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';

			$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : 'created_at';
			$order   = isset( $_REQUEST['order'] ) ? strtoupper( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) : 'DESC';
			$order   = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'DESC';

			$allowed_orderby = array( 'name', 'location', 'created_at' );
			if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
				$orderby = 'created_at';
			}

			$result = $this->query_items(
				array(
					'search'   => $search,
					'orderby'  => $orderby,
					'order'    => $order,
					'page'     => $current_page,
					'per_page' => $this->per_page,
				)
			);

			$this->items = $result['items'];

			$this->set_pagination_args(
				array(
					'total_items' => $result['total'],
					'per_page'    => $this->per_page,
					'total_pages' => (int) ceil( $result['total'] / $this->per_page ),
				)
			);
		}

		/**
		 * @param array{search:string,orderby:string,order:string,page:int,per_page:int} $args
		 * @return array{items:array<int,array<string,mixed>>,total:int}
		 */
		private function query_items( array $args ): array {
			global $wpdb;

			$table = Softanis_Custom_Code::table_name();

			$where  = '1=1';
			$params = array();

			if ( '' !== $args['search'] ) {
				$like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where .= ' AND (name LIKE %s OR location LIKE %s OR conditions LIKE %s)';
				$params[] = $like;
				$params[] = $like;
				$params[] = $like;
			}

			$offset = max( 0, ( $args['page'] - 1 ) * $args['per_page'] );
			$limit  = max( 1, $args['per_page'] );

			$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
			if ( ! empty( $params ) ) {
				$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
			} else {
				$total = (int) $wpdb->get_var( $count_sql );
			}

			$data_sql = "SELECT id, name, placement, location, location_type, location_value, conditions, created_at, created_by
				FROM {$table}
				WHERE {$where}
				ORDER BY {$args['orderby']} {$args['order']}
				LIMIT %d OFFSET %d";

			$data_params   = array_merge( $params, array( $limit, $offset ) );
			$prepared_data = $wpdb->prepare( $data_sql, $data_params );
			$items         = (array) $wpdb->get_results( $prepared_data, ARRAY_A );

			return array(
				'items' => $items,
				'total' => $total,
			);
		}

		private function format_location_target( string $type, string $value ): string {
			switch ( $type ) {
				case 'every_page':
					return __( 'Every page', 'softanis-custom-code' );
				case 'specific_page':
					$title = $value ? get_the_title( (int) $value ) : '';
					return $title ? sprintf( __( 'Page: %s', 'softanis-custom-code' ), $title ) : __( 'Specific page', 'softanis-custom-code' );
				case 'every_post':
					return __( 'Every post', 'softanis-custom-code' );
				case 'specific_post':
					$title = $value ? get_the_title( (int) $value ) : '';
					return $title ? sprintf( __( 'Post: %s', 'softanis-custom-code' ), $title ) : __( 'Specific post', 'softanis-custom-code' );
				case 'specific_category':
					$term = $value ? get_term( (int) $value, 'category' ) : null;
					return ( $term && ! is_wp_error( $term ) ) ? sprintf( __( 'Category: %s', 'softanis-custom-code' ), $term->name ) : __( 'Specific category', 'softanis-custom-code' );
				case 'everywhere':
				default:
					return __( 'Everywhere', 'softanis-custom-code' );
			}
		}
	}
}

