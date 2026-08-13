<?php
/**
 * Class WP_Quiz_Leads_Admin
 * Registers Admin Leads Management page, handles WP_List_Table rendering, and CSV exports.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Quiz_Leads_Admin {

	/**
	 * Hook into WordPress admin actions.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_leads_menu_page' ) );
		add_action( 'admin_init', array( $this, 'handle_csv_export' ) );
	}

	/**
	 * Register the leads page under Quizzes CPT menu.
	 */
	public function add_leads_menu_page() {
		add_submenu_page(
			'edit.php?post_type=wp_quiz',
			__( 'Quiz Leads', 'wp-lead-capture-quiz' ),
			__( 'Leads', 'wp-lead-capture-quiz' ),
			'manage_options',
			'wp-quiz-leads',
			array( $this, 'render_leads_page' )
		);
	}

	/**
	 * Render Leads page with WP_List_Table.
	 */
	public function render_leads_page() {
		$table = new WP_Quiz_Leads_Table();
		$table->prepare_items();

		// Build current URL for filter/search form actions
		$page_url = admin_url( 'edit.php?post_type=wp_quiz&page=wp-quiz-leads' );
		$csv_export_url = add_query_arg(
			array(
				'action'         => 'wp_quiz_export_csv',
				'filter_quiz_id' => isset( $_REQUEST['filter_quiz_id'] ) ? intval( $_REQUEST['filter_quiz_id'] ) : 0,
				's'              => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
				'_wpnonce'       => wp_create_nonce( 'wp_quiz_csv_nonce' ),
			),
			admin_url( 'admin-post.php' )
		);
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Quiz Leads', 'wp-lead-capture-quiz' ); ?></h1>
			<a href="<?php echo esc_url( $csv_export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Download CSV', 'wp-lead-capture-quiz' ); ?></a>
			<hr class="wp-header-end">

			<form id="quiz-leads-table-form" method="get" action="edit.php">
				<!-- Keep default page parameters in get request -->
				<input type="hidden" name="post_type" value="wp_quiz" />
				<input type="hidden" name="page" value="wp-quiz-leads" />

				<?php
				$table->search_box( __( 'Search Leads', 'wp-lead-capture-quiz' ), 'lead_search' );
				$table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle CSV Export via admin-post trigger.
	 */
	public function handle_csv_export() {
		if ( ! isset( $_GET['action'] ) || 'wp_quiz_export_csv' !== $_GET['action'] ) {
			return;
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wp_quiz_csv_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-lead-capture-quiz' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized user.', 'wp-lead-capture-quiz' ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'quiz_leads';

		$where = array('1=1');
		$where_values = array();

		if ( ! empty( $_GET['filter_quiz_id'] ) ) {
			$where[]        = 'quiz_id = %d';
			$where_values[] = intval( $_GET['filter_quiz_id'] );
		}

		if ( ! empty( $_GET['s'] ) ) {
			$search         = '%' . $wpdb->esc_like( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) . '%';
			$where[]        = '(name LIKE %s OR email LIKE %s OR result_id LIKE %s)';
			$where_values[] = $search;
			$where_values[] = $search;
			$where_values[] = $search;
		}

		$where_sql = implode( ' AND ', $where );
		$query     = "SELECT * FROM {$table_name} WHERE {$where_sql} ORDER BY id DESC";

		if ( ! empty( $where_values ) ) {
			$leads = $wpdb->get_results( $wpdb->prepare( $query, $where_values ) );
		} else {
			$leads = $wpdb->get_results( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		// Set headers to trigger file download
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=quiz_leads_' . date( 'Y-m-d' ) . '.csv' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Header columns
		fputcsv(
			$output,
			array(
				__( 'Lead ID', 'wp-lead-capture-quiz' ),
				__( 'Quiz ID', 'wp-lead-capture-quiz' ),
				__( 'Quiz Title', 'wp-lead-capture-quiz' ),
				__( 'Name', 'wp-lead-capture-quiz' ),
				__( 'Email', 'wp-lead-capture-quiz' ),
				__( 'Score', 'wp-lead-capture-quiz' ),
				__( 'Result Bracket ID/Title', 'wp-lead-capture-quiz' ),
				__( 'GDPR Consent Given', 'wp-lead-capture-quiz' ),
				__( 'Created At', 'wp-lead-capture-quiz' ),
			)
		);

		if ( ! empty( $leads ) ) {
			foreach ( $leads as $lead ) {
				$quiz_title = get_the_title( $lead->quiz_id );
				if ( ! $quiz_title ) {
					$quiz_title = sprintf( __( 'Quiz #%d', 'wp-lead-capture-quiz' ), $lead->quiz_id );
				}

				fputcsv(
					$output,
					array(
						$lead->id,
						$lead->quiz_id,
						$quiz_title,
						$lead->name,
						$lead->email,
						$lead->score,
						$lead->result_id,
						$lead->consent_given ? 'Yes' : 'No',
						$lead->created_at,
					)
				);
			}
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
