<?php
/**
 * Class WP_Quiz_REST_API
 * Handles quiz submission REST API endpoint.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Quiz_REST_API {

	/**
	 * Hook into WordPress REST API initialization.
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API route for quiz submission.
	 */
	public function register_routes() {
		register_rest_route(
			'wp-quiz/v1',
			'/submit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'submit_quiz' ),
				'permission_callback' => array( $this, 'submit_quiz_permissions' ),
			)
		);
	}

	/**
	 * Permissions callback for submitting a quiz (publicly allowed but validated).
	 *
	 * @return bool
	 */
	public function submit_quiz_permissions() {
		return true; // The endpoint is accessible to any visitor, nonce is verified via standard WP-REST header validation
	}

	/**
	 * Callback handler for submitting a quiz.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function submit_quiz( $request ) {
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_params', __( 'No parameters provided.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		$quiz_id       = isset( $params['quiz_id'] ) ? intval( $params['quiz_id'] ) : 0;
		$name          = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';
		$email         = isset( $params['email'] ) ? sanitize_email( $params['email'] ) : '';
		$consent_given = isset( $params['consent_given'] ) ? (bool) $params['consent_given'] : false;
		$user_answers  = isset( $params['answers'] ) ? $params['answers'] : array();

		// Validation
		if ( ! $quiz_id ) {
			return new WP_Error( 'invalid_quiz_id', __( 'Invalid or missing Quiz ID.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		$post = get_post( $quiz_id );
		if ( ! $post || 'wp_quiz' !== $post->post_type ) {
			return new WP_Error( 'invalid_quiz', __( 'Quiz not found.', 'wp-lead-capture-quiz' ), array( 'status' => 404 ) );
		}

		if ( empty( $name ) ) {
			return new WP_Error( 'missing_name', __( 'Name is required.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		if ( empty( $email ) || ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'A valid email is required.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		if ( ! $consent_given ) {
			return new WP_Error( 'missing_consent', __( 'GDPR Consent is required.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		// Retrieve stored quiz configuration
		$config = get_post_meta( $quiz_id, '_wp_quiz_config', true );
		if ( empty( $config ) || empty( $config['questions'] ) ) {
			return new WP_Error( 'malformed_quiz', __( 'This quiz is not configured properly.', 'wp-lead-capture-quiz' ), array( 'status' => 400 ) );
		}

		// Format user answers to map question_id -> answer_id for fast lookup
		$answers_map = array();
		if ( is_array( $user_answers ) ) {
			foreach ( $user_answers as $ans ) {
				if ( isset( $ans['question_id'] ) && isset( $ans['answer_id'] ) ) {
					$answers_map[ $ans['question_id'] ] = $ans['answer_id'];
				}
			}
		}

		// Calculate total score
		$total_score = 0;
		$questions   = $config['questions'];

		foreach ( $questions as $question ) {
			$q_id = isset( $question['id'] ) ? $question['id'] : '';
			if ( empty( $q_id ) || ! isset( $answers_map[ $q_id ] ) ) {
				continue;
			}

			$selected_a_id = $answers_map[ $q_id ];
			$answers_list  = isset( $question['answers'] ) ? $question['answers'] : array();

			// Find matched answer and add its weight
			foreach ( $answers_list as $ans ) {
				if ( isset( $ans['id'] ) && $ans['id'] === $selected_a_id ) {
					$total_score += isset( $ans['weight'] ) ? intval( $ans['weight'] ) : 0;
					break;
				}
			}
		}

		// Match total score against Result Brackets
		$results = isset( $config['results'] ) ? $config['results'] : array();
		$matched_result = null;

		foreach ( $results as $res ) {
			$min = isset( $res['min_score'] ) ? intval( $res['min_score'] ) : 0;
			$max = isset( $res['max_score'] ) ? intval( $res['max_score'] ) : 0;

			if ( $total_score >= $min && $total_score <= $max ) {
				$matched_result = $res;
				break;
			}
		}

		// Fallback if no matching bracket found (e.g., match closest outcome or use first bracket)
		if ( ! $matched_result && ! empty( $results ) ) {
			$matched_result = $results[0]; // default to first
		}

		$result_title = $matched_result ? $matched_result['title'] : __( 'Completed', 'wp-lead-capture-quiz' );
		$result_id    = $matched_result && ! empty( $matched_result['id'] ) ? $matched_result['id'] : 'default_result';

		// Save Lead to Custom DB Table
		global $wpdb;
		$table_name = $wpdb->prefix . 'quiz_leads';

		$inserted = $wpdb->insert(
			$table_name,
			array(
				'quiz_id'       => $quiz_id,
				'name'          => $name,
				'email'         => $email,
				'score'         => $total_score,
				'result_id'     => $result_title, // As per requirements, we can log the bracket Title/ID
				'consent_given' => 1,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%d', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'db_error', __( 'Failed to save lead information.', 'wp-lead-capture-quiz' ), array( 'status' => 500 ) );
		}

		// Render and return HTML result block
		$html = $this->render_result_html( $matched_result, $total_score );

		return new WP_REST_Response(
			array(
				'success' => true,
				'score'   => $total_score,
				'result'  => $result_title,
				'html'    => $html,
			),
			200
		);
	}

	/**
	 * Helper function to render result block HTML.
	 *
	 * @param array $result Bracket details
	 * @param int   $score Computed score
	 * @return string HTML contents
	 */
	private function render_result_html( $result, $score ) {
		ob_start();
		?>
		<div class="wp-quiz-result">
			<?php if ( $result ) : ?>
				<?php if ( ! empty( $result['image'] ) ) : ?>
					<img src="<?php echo esc_url( $result['image'] ); ?>" alt="<?php echo esc_attr( $result['title'] ); ?>" />
				<?php endif; ?>
				<div class="wp-quiz-result-title"><?php echo esc_html( $result['title'] ); ?></div>
				<div class="wp-quiz-result-description">
					<?php echo wp_kses_post( wpautop( $result['description'] ) ); ?>
				</div>
			<?php else : ?>
				<div class="wp-quiz-result-title"><?php esc_html_e( 'Thank you for participating!', 'wp-lead-capture-quiz' ); ?></div>
				<div class="wp-quiz-result-description">
					<p><?php esc_html_e( 'We have successfully saved your results.', 'wp-lead-capture-quiz' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
