<?php
/**
 * Class WP_Quiz_Shortcode
 * Registers and renders the [lead_quiz id="123"] shortcode.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Quiz_Shortcode {

	/**
	 * Hook into WordPress shortcode registration.
	 */
	public function init() {
		add_shortcode( 'lead_quiz', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_frontend_assets' ) );
	}

	/**
	 * Register frontend assets.
	 */
	public function register_frontend_assets() {
		wp_register_style(
			'wp-quiz-public-style',
			WP_QUIZ_PLUGIN_URL . 'public/css/public-quiz.css',
			array(),
			WP_QUIZ_VERSION
		);

		wp_register_script(
			'wp-quiz-public-script',
			WP_QUIZ_PLUGIN_URL . 'public/js/public-quiz.js',
			array(),
			WP_QUIZ_VERSION,
			true
		);
	}

	/**
	 * Render the quiz shortcode.
	 *
	 * @param array $atts
	 * @return string HTML output
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'lead_quiz'
		);

		$quiz_id = intval( $atts['id'] );
		if ( ! $quiz_id ) {
			return '<p>' . esc_html__( 'Error: Quiz ID is missing.', 'wp-lead-capture-quiz' ) . '</p>';
		}

		$post = get_post( $quiz_id );
		if ( ! $post || 'wp_quiz' !== $post->post_type || 'publish' !== $post->post_status ) {
			return '<p>' . esc_html__( 'Error: Quiz not found or not published.', 'wp-lead-capture-quiz' ) . '</p>';
		}

		$config = get_post_meta( $quiz_id, '_wp_quiz_config', true );
		if ( empty( $config ) || empty( $config['questions'] ) ) {
			return '<p>' . esc_html__( 'Error: This quiz has no questions configured yet.', 'wp-lead-capture-quiz' ) . '</p>';
		}

		// Enqueue the registered public styles and scripts
		wp_enqueue_style( 'wp-quiz-public-style' );
		wp_enqueue_script( 'wp-quiz-public-script' );

		// Localize parameters for the REST API
		wp_localize_script(
			'wp-quiz-public-script',
			'wpQuizParams',
			array(
				'rest_url' => esc_url_raw( rest_url() ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);

		$questions = $config['questions'];

		ob_start();
		?>
		<div class="wp-quiz-container" data-quiz-id="<?php echo esc_attr( $quiz_id ); ?>">
			<!-- Progress Indicator -->
			<div class="wp-quiz-progress-bar-container">
				<div class="wp-quiz-progress-bar"></div>
			</div>

			<!-- Error Box -->
			<div class="wp-quiz-error-message"></div>

			<!-- Steps Wrapper -->
			<div class="wp-quiz-steps-wrapper">
				<?php
				foreach ( $questions as $q_idx => $question ) :
					$q_id     = isset( $question['id'] ) ? $question['id'] : '';
					$q_text   = isset( $question['text'] ) ? $question['text'] : '';
					$answers  = isset( $question['answers'] ) ? $question['answers'] : array();
					$active_cl = ( 0 === $q_idx ) ? 'wp-quiz-active' : '';
					?>
					<div class="wp-quiz-step <?php echo esc_attr( $active_cl ); ?>" data-step-type="question" data-q-id="<?php echo esc_attr( $q_id ); ?>">
						<h3 class="wp-quiz-question-title"><?php echo esc_html( $q_text ); ?></h3>
						
						<div class="wp-quiz-answers-grid">
							<?php
							foreach ( $answers as $answer ) :
								$a_id    = isset( $answer['id'] ) ? $answer['id'] : '';
								$a_text  = isset( $answer['text'] ) ? $answer['text'] : '';
								$a_image = isset( $answer['image'] ) ? $answer['image'] : '';
								?>
								<div class="wp-quiz-answer-option" data-q-id="<?php echo esc_attr( $q_id ); ?>" data-a-id="<?php echo esc_attr( $a_id ); ?>">
									<?php if ( ! empty( $a_image ) ) : ?>
										<img src="<?php echo esc_url( $a_image ); ?>" alt="<?php echo esc_attr( $a_text ); ?>" />
									<?php endif; ?>
									<span class="wp-quiz-answer-text"><?php echo esc_html( $a_text ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>

				<!-- Gated Lead Capture Form (Final Step) -->
				<div class="wp-quiz-step" data-step-type="form-gate">
					<h3 class="wp-quiz-question-title"><?php esc_html_e( 'See Your Results!', 'wp-lead-capture-quiz' ); ?></h3>
					<p><?php esc_html_e( 'Enter your information below to unlock and receive your customized quiz report immediately.', 'wp-lead-capture-quiz' ); ?></p>
					
					<form class="wp-quiz-lead-form">
						<div class="wp-quiz-form-group">
							<label for="wp_quiz_lead_name"><?php esc_html_e( 'Your Name', 'wp-lead-capture-quiz' ); ?></label>
							<input type="text" id="wp_quiz_lead_name" name="name" required placeholder="<?php esc_attr_e( 'John Doe', 'wp-lead-capture-quiz' ); ?>" />
						</div>

						<div class="wp-quiz-form-group">
							<label for="wp_quiz_lead_email"><?php esc_html_e( 'Your Email', 'wp-lead-capture-quiz' ); ?></label>
							<input type="email" id="wp_quiz_lead_email" name="email" required placeholder="<?php esc_attr_e( 'john.doe@example.com', 'wp-lead-capture-quiz' ); ?>" />
						</div>

						<div class="wp-quiz-form-consent">
							<input type="checkbox" id="wp_quiz_lead_consent" name="consent" required />
							<label for="wp_quiz_lead_consent">
								<span><?php esc_html_e( 'I agree to receive communications and consent to the processing of my personal details in line with GDPR guidelines.', 'wp-lead-capture-quiz' ); ?></span>
							</label>
						</div>

						<button type="submit" class="wp-quiz-btn"><?php esc_html_e( 'Submit & Show Results', 'wp-lead-capture-quiz' ); ?></button>
					</form>
				</div>
			</div>

			<!-- Loader / Spinner -->
			<div class="wp-quiz-loader">
				<div class="wp-quiz-spinner"></div>
				<p><?php esc_html_e( 'Calculating your results...', 'wp-lead-capture-quiz' ); ?></p>
			</div>

			<!-- Navigation Buttons -->
			<div class="wp-quiz-nav-buttons">
				<button type="button" class="wp-quiz-btn wp-quiz-btn-prev wp-quiz-hidden"><?php esc_html_e( 'Back', 'wp-lead-capture-quiz' ); ?></button>
				<button type="button" class="wp-quiz-btn wp-quiz-btn-next"><?php esc_html_e( 'Next', 'wp-lead-capture-quiz' ); ?></button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
