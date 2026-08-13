<?php
/**
 * Fired during plugin activation.
 *
 * @package WP_Lead_Capture_Quiz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Quiz_Activator {

	/**
	 * Create custom database table on activation.
	 */
	public static function activate() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'quiz_leads';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			quiz_id BIGINT(20) UNSIGNED NOT NULL,
			name VARCHAR(255) NOT NULL,
			email VARCHAR(255) NOT NULL,
			score INT NOT NULL DEFAULT 0,
			result_id VARCHAR(255) NOT NULL,
			consent_given TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
			PRIMARY KEY  (id),
			KEY quiz_id (quiz_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		add_option( 'wp_quiz_db_version', '1.0.0' );
	}
}
