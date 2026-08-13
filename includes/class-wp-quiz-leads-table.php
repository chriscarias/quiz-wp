<?php
/**
 * Class WP_Quiz_Leads_Table
 * Extends WP_List_Table for displaying quiz leads.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WP_Quiz_Leads_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => __( 'Lead', 'wp-lead-capture-quiz' ),
				'plural'   => __( 'Leads', 'wp-lead-capture-quiz' ),
				'ajax'     => false,
			)
		);
	}

	/**
	 * Define table columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'            => '<input type="checkbox" />',
			'id'            => __( 'ID', 'wp-lead-capture-quiz' ),
			'quiz_id'       => __( 'Quiz', 'wp-lead-capture-quiz' ),
			'name'          => __( 'Name', 'wp-lead-capture-quiz' ),
			'email'         => __( 'Email', 'wp-lead-capture-quiz' ),
			'score'         => __( 'Score', 'wp-lead-capture-quiz' ),
			'result_id'     => __( 'Result', 'wp-lead-capture-quiz' ),
			'consent_given' => __( 'GDPR Consent', 'wp-lead-capture-quiz' ),
			'created_at'    => __( 'Date', 'wp-lead-capture-quiz' ),
		);
	}

	/**
	 * Define sortable columns.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'id'         => array( 'id', true ),
			'name'       => array( 'name', false ),
			'email'      => array( 'email', false ),
			'score'      => array( 'score', false ),
			'created_at' => array( 'created_at', false ),
		);
	}

	/**
	 * Column default handler.
	 *
	 * @param object $item
	 * @param string $column_name
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return esc_html( $item->id );
			case 'quiz_id':
				$quiz_title = get_the_title( $item->quiz_id );
				if ( ! $quiz_title ) {
					$quiz_title = sprintf( __( 'Quiz #%d', 'wp-lead-capture-quiz' ), $item->quiz_id );
				}
				$edit_link = get_edit_post_link( $item->quiz_id );
				return $edit_link ? '<a href="' . esc_url( $edit_link ) . '">' . esc_html( $quiz_title ) . '</a>' : esc_html( $quiz_title );
			case 'name':
				return esc_html( $item->name );
			case 'email':
				return '<a href="' . esc_url( 'mailto:' . $item->email ) . '">' . esc_html( $item->email ) . '</a>';
			case 'score':
				return esc_html( $item->score );
			case 'result_id':
				return esc_html( $item->result_id );
			case 'consent_given':
				return $item->consent_given ? '<span style="color:green;">&#10004; Yes</span>' : '<span style="color:red;">&#10008; No</span>';
			case 'created_at':
				return esc_html( $item->created_at );
			default:
				return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
		}
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="lead_id[]" value="%d" />', $item->id );
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		return array(
			'bulk-delete' => __( 'Delete', 'wp-lead-capture-quiz' ),
		);
	}

	/**
	 * Extra table navigation (Filter controls).
	 *
	 * @param string $which
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		global $wpdb;
		$quizzes = get_posts(
			array(
				'post_type'      => 'wp_quiz',
				'posts_per_page' => -1,
				'post_status'    => 'any',
			)
		);

		$selected_quiz = isset( $_REQUEST['filter_quiz_id'] ) ? intval( $_REQUEST['filter_quiz_id'] ) : 0;
		?>
		<div class="alignleft actions">
			<select name="filter_quiz_id" id="filter_quiz_id">
				<option value="0"><?php esc_html_e( 'All Quizzes', 'wp-lead-capture-quiz' ); ?></option>
				<?php foreach ( $quizzes as $quiz ) : ?>
					<option value="<?php echo esc_attr( $quiz->ID ); ?>" <?php selected( $selected_quiz, $quiz->ID ); ?>>
						<?php echo esc_html( $quiz->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', 'wp-lead-capture-quiz' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * Prepare table items.
	 */
	public function prepare_items() {
		global $wpdb;

		$table_name  = $wpdb->prefix . 'quiz_leads';
		$per_page    = 20;
		$current_page = $this->get_pagenum();

		// Handle bulk actions
		$this->process_bulk_action();

		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		// Build WHERE clause
		$where = array('1=1');
		$where_values = array();

		if ( ! empty( $_REQUEST['filter_quiz_id'] ) ) {
			$where[]        = 'quiz_id = %d';
			$where_values[] = intval( $_REQUEST['filter_quiz_id'] );
		}

		if ( ! empty( $_REQUEST['s'] ) ) {
			$search         = '%' . $wpdb->esc_like( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) . '%';
			$where[]        = '(name LIKE %s OR email LIKE %s OR result_id LIKE %s)';
			$where_values[] = $search;
			$where_values[] = $search;
			$where_values[] = $search;
		}

		$where_sql = implode( ' AND ', $where );

		// Ordering
		$orderby = ! empty( $_REQUEST['orderby'] ) ? sanitize_sql_orderby( wp_unslash( $_REQUEST['orderby'] ) ) : 'id';
		$order   = ! empty( $_REQUEST['order'] ) && 'asc' === strtolower( sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) ) ? 'ASC' : 'DESC';

		$allowed_orderby = array( 'id', 'name', 'email', 'score', 'created_at' );
		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = 'id';
		}

		// Count total items
		$count_query = "SELECT COUNT(*) FROM {$table_name} WHERE {$where_sql}";
		if ( ! empty( $where_values ) ) {
			$count_query = $wpdb->prepare( $count_query, $where_values );
		}
		$total_items = $wpdb->get_var( $count_query );

		// Pagination offset
		$offset = ( $current_page - 1 ) * $per_page;

		// Fetch items
		$query = "SELECT * FROM {$table_name} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$where_values[] = $per_page;
		$where_values[] = $offset;

		$this->items = $wpdb->get_results( $wpdb->prepare( $query, $where_values ) );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Process bulk action.
	 */
	public function process_bulk_action() {
		if ( 'bulk-delete' === $this->current_action() ) {
			if ( isset( $_REQUEST['lead_id'] ) && is_array( $_REQUEST['lead_id'] ) ) {
				check_admin_referer( 'bulk-' . $this->_args['plural'] );

				global $wpdb;
				$lead_ids   = array_map( 'intval', $_REQUEST['lead_id'] );
				$table_name = $wpdb->prefix . 'quiz_leads';

				if ( ! empty( $lead_ids ) ) {
					$ids_format = implode( ',', array_fill( 0, count( $lead_ids ), '%d' ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$table_name} WHERE id IN ({$ids_format})", $lead_ids ) );
				}
			}
		}
	}
}
