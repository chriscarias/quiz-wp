<?php
/**
 * Class WP_Quiz_CPT
 * Handles CPT registration and Quiz Builder meta box.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Quiz_CPT {

	/**
	 * Hook into WordPress actions.
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_quiz_builder_metabox' ) );
		add_action( 'save_post_wp_quiz', array( $this, 'save_quiz_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Register 'wp_quiz' Custom Post Type.
	 */
	public function register_cpt() {
		$labels = array(
			'name'               => __( 'Quizzes', 'wp-lead-capture-quiz' ),
			'singular_name'      => __( 'Quiz', 'wp-lead-capture-quiz' ),
			'add_new'            => __( 'Add New Quiz', 'wp-lead-capture-quiz' ),
			'add_new_item'       => __( 'Add New Quiz', 'wp-lead-capture-quiz' ),
			'edit_item'          => __( 'Edit Quiz', 'wp-lead-capture-quiz' ),
			'new_item'           => __( 'New Quiz', 'wp-lead-capture-quiz' ),
			'all_items'          => __( 'All Quizzes', 'wp-lead-capture-quiz' ),
			'view_item'          => __( 'View Quiz', 'wp-lead-capture-quiz' ),
			'search_items'       => __( 'Search Quizzes', 'wp-lead-capture-quiz' ),
			'not_found'          => __( 'No quizzes found', 'wp-lead-capture-quiz' ),
			'not_found_in_trash' => __( 'No quizzes found in Trash', 'wp-lead-capture-quiz' ),
			'menu_name'          => __( 'Quizzes', 'wp-lead-capture-quiz' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'query_var'           => true,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => 20,
			'menu_icon'           => 'dashicons-welcome-learn-more',
			'supports'            => array( 'title' ),
		);

		register_post_type( 'wp_quiz', $args );
	}

	/**
	 * Enqueue admin scripts & styles on wp_quiz edit screen.
	 *
	 * @param string $hook
	 */
	public function enqueue_admin_scripts( $hook ) {
		global $post;

		if ( ( 'post-new.php' === $hook || 'post.php' === $hook ) && isset( $post->post_type ) && 'wp_quiz' === $post->post_type ) {
			wp_enqueue_media();

			wp_enqueue_style(
				'wp-quiz-admin-style',
				WP_QUIZ_PLUGIN_URL . 'admin/css/admin-quiz-builder.css',
				array(),
				WP_QUIZ_VERSION
			);

			wp_enqueue_script(
				'wp-quiz-admin-script',
				WP_QUIZ_PLUGIN_URL . 'admin/js/admin-quiz-builder.js',
				array( 'jquery' ),
				WP_QUIZ_VERSION,
				true
			);
		}
	}

	/**
	 * Add Meta Box to wp_quiz post type.
	 */
	public function add_quiz_builder_metabox() {
		add_meta_box(
			'wp_quiz_builder_meta',
			__( 'Quiz Builder Configuration', 'wp-lead-capture-quiz' ),
			array( $this, 'render_quiz_builder_metabox' ),
			'wp_quiz',
			'normal',
			'high'
		);
	}

	/**
	 * Render Quiz Builder Meta Box HTML.
	 *
	 * @param WP_Post $post
	 */
	public function render_quiz_builder_metabox( $post ) {
		wp_nonce_field( 'wp_quiz_save_meta', 'wp_quiz_nonce' );

		$config = get_post_meta( $post->ID, '_wp_quiz_config', true );
		if ( empty( $config ) || ! is_array( $config ) ) {
			$config = array(
				'questions' => array(),
				'results'   => array(),
			);
		}

		$questions = ! empty( $config['questions'] ) ? $config['questions'] : array();
		$results   = ! empty( $config['results'] ) ? $config['results'] : array();

		?>
		<div class="wp-quiz-builder-container">
			<?php if ( 'publish' === $post->post_status ) : ?>
				<div class="wp-quiz-shortcode-notice">
					<strong>Shortcode:</strong> Use <code>[lead_quiz id="<?php echo esc_attr( $post->ID ); ?>"]</code> to embed this quiz in any page or post.
				</div>
			<?php endif; ?>

			<!-- QUESTIONS SECTION -->
			<div class="wp-quiz-section">
				<h3><?php esc_html_e( 'Questions & Answers', 'wp-lead-capture-quiz' ); ?></h3>
				<div id="wp-quiz-questions-wrapper">
					<?php
					if ( ! empty( $questions ) ) {
						foreach ( $questions as $q_idx => $question ) {
							$this->render_question_card( $q_idx, $question );
						}
					}
					?>
				</div>
				<button type="button" id="wp-quiz-add-question-btn" class="button button-primary">
					+ <?php esc_html_e( 'Add Question', 'wp-lead-capture-quiz' ); ?>
				</button>
			</div>

			<!-- RESULTS SECTION -->
			<div class="wp-quiz-section">
				<h3><?php esc_html_e( 'Result Brackets', 'wp-lead-capture-quiz' ); ?></h3>
				<div id="wp-quiz-results-wrapper">
					<?php
					if ( ! empty( $results ) ) {
						foreach ( $results as $r_idx => $result ) {
							$this->render_result_card( $r_idx, $result );
						}
					}
					?>
				</div>
				<button type="button" id="wp-quiz-add-result-btn" class="button button-primary">
					+ <?php esc_html_e( 'Add Result Bracket', 'wp-lead-capture-quiz' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render single question card.
	 */
	private function render_question_card( $q_idx, $question ) {
		$q_id    = isset( $question['id'] ) ? $question['id'] : 'id_' . wp_generate_password( 8, false );
		$q_text  = isset( $question['text'] ) ? $question['text'] : '';
		$answers = isset( $question['answers'] ) ? $question['answers'] : array();
		?>
		<div class="wp-quiz-card wp-quiz-question-card" data-q-index="<?php echo esc_attr( $q_idx ); ?>">
			<div class="wp-quiz-card-header">
				<h4><?php printf( esc_html__( 'Question #%d', 'wp-lead-capture-quiz' ), $q_idx + 1 ); ?></h4>
				<button type="button" class="wp-quiz-remove-btn wp-quiz-remove-question"><?php esc_html_e( 'Remove Question', 'wp-lead-capture-quiz' ); ?></button>
			</div>
			<div class="wp-quiz-field-group">
				<label><?php esc_html_e( 'Question Text', 'wp-lead-capture-quiz' ); ?></label>
				<input type="text" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][text]" value="<?php echo esc_attr( $q_text ); ?>" required placeholder="<?php esc_attr_e( 'Enter question...', 'wp-lead-capture-quiz' ); ?>" />
				<input type="hidden" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][id]" value="<?php echo esc_attr( $q_id ); ?>" />
			</div>

			<div class="wp-quiz-answers-list">
				<label><?php esc_html_e( 'Answers', 'wp-lead-capture-quiz' ); ?></label>
				<div class="wp-quiz-answers-container">
					<?php
					if ( ! empty( $answers ) ) {
						foreach ( $answers as $a_idx => $answer ) {
							$this->render_answer_item( $q_idx, $a_idx, $answer );
						}
					}
					?>
				</div>
				<button type="button" class="button wp-quiz-add-answer-btn" data-q-index="<?php echo esc_attr( $q_idx ); ?>">
					+ <?php esc_html_e( 'Add Answer', 'wp-lead-capture-quiz' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render single answer item.
	 */
	private function render_answer_item( $q_idx, $a_idx, $answer ) {
		$a_id     = isset( $answer['id'] ) ? $answer['id'] : 'id_' . wp_generate_password( 8, false );
		$a_text   = isset( $answer['text'] ) ? $answer['text'] : '';
		$a_weight = isset( $answer['weight'] ) ? intval( $answer['weight'] ) : 1;
		$a_image  = isset( $answer['image'] ) ? $answer['image'] : '';
		?>
		<div class="wp-quiz-answer-item" data-a-index="<?php echo esc_attr( $a_idx ); ?>">
			<input type="hidden" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][answers][<?php echo esc_attr( $a_idx ); ?>][id]" value="<?php echo esc_attr( $a_id ); ?>" />
			<div class="wp-quiz-answer-grid">
				<div>
					<label style="font-size:11px;"><?php esc_html_e( 'Answer Text', 'wp-lead-capture-quiz' ); ?></label>
					<input type="text" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][answers][<?php echo esc_attr( $a_idx ); ?>][text]" value="<?php echo esc_attr( $a_text ); ?>" required placeholder="<?php esc_attr_e( 'Option text...', 'wp-lead-capture-quiz' ); ?>" />
				</div>
				<div>
					<label style="font-size:11px;"><?php esc_html_e( 'Weight (Points)', 'wp-lead-capture-quiz' ); ?></label>
					<input type="number" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][answers][<?php echo esc_attr( $a_idx ); ?>][weight]" value="<?php echo esc_attr( $a_weight ); ?>" step="1" required />
				</div>
				<div class="wp-quiz-media-container">
					<label style="font-size:11px;"><?php esc_html_e( 'Image (Optional)', 'wp-lead-capture-quiz' ); ?></label>
					<input type="hidden" name="wp_quiz_data[questions][<?php echo esc_attr( $q_idx ); ?>][answers][<?php echo esc_attr( $a_idx ); ?>][image]" class="wp-quiz-media-url" value="<?php echo esc_url( $a_image ); ?>" />
					<div class="wp-quiz-media-preview" style="display:inline-block;">
						<?php if ( ! empty( $a_image ) ) : ?>
							<img src="<?php echo esc_url( $a_image ); ?>" style="max-width:40px; max-height:40px;" />
						<?php endif; ?>
					</div>
					<button type="button" class="button button-small wp-quiz-upload-media-btn">Img</button>
					<button type="button" class="button button-small wp-quiz-remove-media-btn">X</button>
				</div>
				<div>
					<button type="button" class="wp-quiz-remove-btn wp-quiz-remove-answer" style="margin-top:18px;"><?php esc_html_e( 'Remove', 'wp-lead-capture-quiz' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render single result bracket card.
	 */
	private function render_result_card( $r_idx, $result ) {
		$r_id          = isset( $result['id'] ) ? $result['id'] : 'id_' . wp_generate_password( 8, false );
		$r_title       = isset( $result['title'] ) ? $result['title'] : '';
		$r_description = isset( $result['description'] ) ? $result['description'] : '';
		$min_score     = isset( $result['min_score'] ) ? intval( $result['min_score'] ) : 0;
		$max_score     = isset( $result['max_score'] ) ? intval( $result['max_score'] ) : 10;
		$r_image       = isset( $result['image'] ) ? $result['image'] : '';
		?>
		<div class="wp-quiz-card wp-quiz-result-card" data-r-index="<?php echo esc_attr( $r_idx ); ?>">
			<div class="wp-quiz-card-header">
				<h4><?php printf( esc_html__( 'Result Bracket #%d', 'wp-lead-capture-quiz' ), $r_idx + 1 ); ?></h4>
				<button type="button" class="wp-quiz-remove-btn wp-quiz-remove-result"><?php esc_html_e( 'Remove Result', 'wp-lead-capture-quiz' ); ?></button>
			</div>
			<input type="hidden" name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][id]" value="<?php echo esc_attr( $r_id ); ?>" />

			<div class="wp-quiz-field-group">
				<label><?php esc_html_e( 'Result Title', 'wp-lead-capture-quiz' ); ?></label>
				<input type="text" name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][title]" value="<?php echo esc_attr( $r_title ); ?>" required placeholder="e.g. Expert Marketer" />
			</div>

			<div class="wp-quiz-field-group">
				<label><?php esc_html_e( 'Description', 'wp-lead-capture-quiz' ); ?></label>
				<textarea name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][description]" rows="3" placeholder="Result summary/description..."><?php echo esc_textarea( $r_description ); ?></textarea>
			</div>

			<div class="wp-quiz-flex-row">
				<div class="wp-quiz-field-group">
					<label><?php esc_html_e( 'Min Score', 'wp-lead-capture-quiz' ); ?></label>
					<input type="number" name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][min_score]" value="<?php echo esc_attr( $min_score ); ?>" step="1" required />
				</div>
				<div class="wp-quiz-field-group">
					<label><?php esc_html_e( 'Max Score', 'wp-lead-capture-quiz' ); ?></label>
					<input type="number" name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][max_score]" value="<?php echo esc_attr( $max_score ); ?>" step="1" required />
				</div>
			</div>

			<div class="wp-quiz-field-group wp-quiz-media-container">
				<label><?php esc_html_e( 'Optional Image', 'wp-lead-capture-quiz' ); ?></label>
				<input type="hidden" name="wp_quiz_data[results][<?php echo esc_attr( $r_idx ); ?>][image]" class="wp-quiz-media-url" value="<?php echo esc_url( $r_image ); ?>" />
				<div class="wp-quiz-image-preview wp-quiz-media-preview">
					<?php if ( ! empty( $r_image ) ) : ?>
						<img src="<?php echo esc_url( $r_image ); ?>" style="max-width:60px; max-height:60px;" />
					<?php endif; ?>
				</div>
				<button type="button" class="button wp-quiz-upload-media-btn"><?php esc_html_e( 'Select Image', 'wp-lead-capture-quiz' ); ?></button>
				<button type="button" class="button wp-quiz-remove-media-btn"><?php esc_html_e( 'Remove Image', 'wp-lead-capture-quiz' ); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Save Quiz meta box data.
	 *
	 * @param int     $post_id
	 * @param WP_Post $post
	 */
	public function save_quiz_meta( $post_id, $post ) {
		if ( ! isset( $_POST['wp_quiz_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wp_quiz_nonce'] ) ), 'wp_quiz_save_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$config = array(
			'questions' => array(),
			'results'   => array(),
		);

		if ( isset( $_POST['wp_quiz_data'] ) && is_array( $_POST['wp_quiz_data'] ) ) {
			$raw_data = $_POST['wp_quiz_data']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			// Process Questions
			if ( isset( $raw_data['questions'] ) && is_array( $raw_data['questions'] ) ) {
				foreach ( $raw_data['questions'] as $q_item ) {
					if ( empty( $q_item['text'] ) ) {
						continue;
					}

					$answers = array();
					if ( isset( $q_item['answers'] ) && is_array( $q_item['answers'] ) ) {
						foreach ( $q_item['answers'] as $a_item ) {
							if ( empty( $a_item['text'] ) ) {
								continue;
							}
							$answers[] = array(
								'id'     => ! empty( $a_item['id'] ) ? sanitize_text_field( $a_item['id'] ) : 'id_' . wp_generate_password( 8, false ),
								'text'   => sanitize_text_field( $a_item['text'] ),
								'weight' => isset( $a_item['weight'] ) ? intval( $a_item['weight'] ) : 0,
								'image'  => ! empty( $a_item['image'] ) ? esc_url_raw( $a_item['image'] ) : '',
							);
						}
					}

					$config['questions'][] = array(
						'id'      => ! empty( $q_item['id'] ) ? sanitize_text_field( $q_item['id'] ) : 'id_' . wp_generate_password( 8, false ),
						'text'    => sanitize_text_field( $q_item['text'] ),
						'answers' => $answers,
					);
				}
			}

			// Process Results
			if ( isset( $raw_data['results'] ) && is_array( $raw_data['results'] ) ) {
				foreach ( $raw_data['results'] as $r_item ) {
					if ( empty( $r_item['title'] ) ) {
						continue;
					}

					$config['results'][] = array(
						'id'          => ! empty( $r_item['id'] ) ? sanitize_text_field( $r_item['id'] ) : 'id_' . wp_generate_password( 8, false ),
						'title'       => sanitize_text_field( $r_item['title'] ),
						'description' => isset( $r_item['description'] ) ? sanitize_textarea_field( $r_item['description'] ) : '',
						'min_score'   => isset( $r_item['min_score'] ) ? intval( $r_item['min_score'] ) : 0,
						'max_score'   => isset( $r_item['max_score'] ) ? intval( $r_item['max_score'] ) : 0,
						'image'       => ! empty( $r_item['image'] ) ? esc_url_raw( $r_item['image'] ) : '',
					);
				}
			}
		}

		update_post_meta( $post_id, '_wp_quiz_config', $config );
	}
}
