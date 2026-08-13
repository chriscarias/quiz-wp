<?php
/**
 * Plugin Name: WP Lead Capture Quiz
 * Plugin URI:  https://example.com/wp-lead-capture-quiz
 * Description: A native WordPress plugin to create dynamic, interactive lead capture quizzes with gated results.
 * Version:     1.0.0
 * Author:      WP Quiz Team
 * Text Domain: wp-lead-capture-quiz
 * Domain Path: /languages
 * License:     GPLv2 or later
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP_QUIZ_VERSION', '1.0.0' );
define( 'WP_QUIZ_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_QUIZ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-activator.php';
require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-cpt.php';
require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-leads-table.php';
require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-leads-admin.php';
require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-shortcode.php';
require_once WP_QUIZ_PLUGIN_DIR . 'includes/class-wp-quiz-rest-api.php';

register_activation_hook( __FILE__, array( 'WP_Quiz_Activator', 'activate' ) );

/**
 * Initialize the plugin modules.
 */
function wp_quiz_init() {
	// Initialize CPT and Quiz Builder
	$cpt = new WP_Quiz_CPT();
	$cpt->init();

	// Initialize Admin Leads Management
	$leads_admin = new WP_Quiz_Leads_Admin();
	$leads_admin->init();

	// Initialize Shortcode
	$shortcode = new WP_Quiz_Shortcode();
	$shortcode->init();

	// Initialize REST API
	$rest_api = new WP_Quiz_REST_API();
	$rest_api->init();
}
add_action( 'plugins_loaded', 'wp_quiz_init' );
