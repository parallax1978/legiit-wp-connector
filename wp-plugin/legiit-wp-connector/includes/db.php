<?php
/**
 * Database table creation and helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create custom tables on plugin activation.
 */
function legiit_db_create_tables() {
	global $wpdb;

	$charset_collate = $wpdb->get_charset_collate();

	$logs_table   = $wpdb->prefix . 'legiit_zone_logs';
	$tokens_table = $wpdb->prefix . 'legiit_tokens';
	$pairs_table  = $wpdb->prefix . 'legiit_pairing_codes';

	$sql = "CREATE TABLE {$logs_table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		token_id varchar(64) NOT NULL DEFAULT '',
		zone_id varchar(64) NOT NULL DEFAULT '',
		zone_type varchar(64) NOT NULL DEFAULT '',
		post_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(32) NOT NULL DEFAULT '',
		revision_id bigint(20) unsigned NOT NULL DEFAULT 0,
		before_hash varchar(64) NOT NULL DEFAULT '',
		after_hash varchar(64) NOT NULL DEFAULT '',
		meta longtext,
		PRIMARY KEY  (id),
		KEY zone_id (zone_id),
		KEY post_id (post_id),
		KEY created_at (created_at)
	) {$charset_collate};

	CREATE TABLE {$tokens_table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		token_id varchar(64) NOT NULL,
		token_hash varchar(128) NOT NULL,
		scopes text NOT NULL,
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		expires_at datetime NOT NULL,
		last_used_at datetime DEFAULT NULL,
		revoked tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY token_id (token_id),
		KEY token_hash (token_hash)
	) {$charset_collate};

	CREATE TABLE {$pairs_table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		code varchar(64) NOT NULL,
		code_hash varchar(128) NOT NULL,
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		expires_at datetime NOT NULL,
		used tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY code_hash (code_hash)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	update_option( 'legiit_connector_db_version', '1.0.0' );
}

/**
 * Get the logs table name.
 */
function legiit_db_logs_table() {
	global $wpdb;
	return $wpdb->prefix . 'legiit_zone_logs';
}

/**
 * Get the tokens table name.
 */
function legiit_db_tokens_table() {
	global $wpdb;
	return $wpdb->prefix . 'legiit_tokens';
}

/**
 * Get the pairing codes table name.
 */
function legiit_db_pairs_table() {
	global $wpdb;
	return $wpdb->prefix . 'legiit_pairing_codes';
}
