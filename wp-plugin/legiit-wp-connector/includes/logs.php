<?php
/**
 * Audit logging to the legiit_zone_logs table.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Insert a log entry.
 *
 * @param array $args {
 *     @type string $token_id
 *     @type string $zone_id
 *     @type string $zone_type
 *     @type int    $post_id
 *     @type string $action      update_draft|publish|rollback
 *     @type int    $revision_id
 *     @type string $before_hash
 *     @type string $after_hash
 *     @type array  $meta        Optional JSON-serializable data.
 * }
 */
function legiit_logs_insert( $args ) {
	global $wpdb;

	$defaults = array(
		'token_id'    => '',
		'zone_id'     => '',
		'zone_type'   => '',
		'post_id'     => 0,
		'action'      => '',
		'revision_id' => 0,
		'before_hash' => '',
		'after_hash'  => '',
		'meta'        => null,
	);

	$args = wp_parse_args( $args, $defaults );

	$wpdb->insert(
		legiit_db_logs_table(),
		array(
			'created_at'  => current_time( 'mysql', true ),
			'token_id'    => sanitize_text_field( $args['token_id'] ),
			'zone_id'     => sanitize_text_field( $args['zone_id'] ),
			'zone_type'   => sanitize_text_field( $args['zone_type'] ),
			'post_id'     => absint( $args['post_id'] ),
			'action'      => sanitize_text_field( $args['action'] ),
			'revision_id' => absint( $args['revision_id'] ),
			'before_hash' => sanitize_text_field( $args['before_hash'] ),
			'after_hash'  => sanitize_text_field( $args['after_hash'] ),
			'meta'        => $args['meta'] ? wp_json_encode( $args['meta'] ) : null,
		),
		array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s' )
	);
}

/**
 * Fetch the most recent log entries.
 */
function legiit_logs_get_recent( $limit = 100 ) {
	global $wpdb;

	$table = legiit_db_logs_table();
	$limit = absint( $limit );

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is safe.
	return $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d", $limit )
	);
}
