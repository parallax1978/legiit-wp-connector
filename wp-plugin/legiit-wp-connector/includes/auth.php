<?php
/**
 * Authentication — pairing codes, scoped tokens, rate limiting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ────────────────────────────────────────────
 * Pairing Codes
 * ──────────────────────────────────────────── */

/**
 * Generate a pairing code. Returns the plaintext code (show once).
 */
function legiit_auth_create_pairing_code() {
	global $wpdb;

	$code      = strtoupper( substr( legiit_generate_token( 6 ), 0, 12 ) );
	$code_hash = legiit_hash_token( $code );
	$expires   = gmdate( 'Y-m-d H:i:s', time() + 600 ); // 10 minutes.

	$wpdb->insert(
		legiit_db_pairs_table(),
		array(
			'code'       => '', // Never store plaintext.
			'code_hash'  => $code_hash,
			'expires_at' => $expires,
			'used'       => 0,
		),
		array( '%s', '%s', '%s', '%d' )
	);

	return $code;
}

/**
 * Exchange a pairing code for a token.
 * Returns [ token, tokenId, scopes, expiresAt ] on success or WP_Error.
 */
function legiit_auth_exchange_pairing_code( $code ) {
	global $wpdb;

	$code      = sanitize_text_field( $code );
	$code_hash = legiit_hash_token( $code );
	$table     = legiit_db_pairs_table();
	$now       = current_time( 'mysql', true );

	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE code_hash = %s AND used = 0 AND expires_at > %s LIMIT 1",
			$code_hash,
			$now
		)
	);

	if ( ! $row ) {
		return new WP_Error( 'invalid_code', 'Pairing code is invalid or expired.', array( 'status' => 401 ) );
	}

	// Mark as used.
	$wpdb->update( $table, array( 'used' => 1 ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );

	// Create token.
	$token    = legiit_generate_token( 48 );
	$token_id = 'tok_' . legiit_generate_token( 8 );
	$scopes   = array( 'read_site', 'read_zones', 'write_zones', 'rollback', 'read_logs' );
	$expires  = gmdate( 'Y-m-d H:i:s', time() + 90 * DAY_IN_SECONDS );

	$wpdb->insert(
		legiit_db_tokens_table(),
		array(
			'token_id'   => $token_id,
			'token_hash' => legiit_hash_token( $token ),
			'scopes'     => wp_json_encode( $scopes ),
			'expires_at' => $expires,
			'revoked'    => 0,
		),
		array( '%s', '%s', '%s', '%s', '%d' )
	);

	return array(
		'token'     => $token,
		'tokenId'   => $token_id,
		'scopes'    => $scopes,
		'expiresAt' => $expires,
	);
}

/* ────────────────────────────────────────────
 * Token Validation
 * ──────────────────────────────────────────── */

/**
 * Validate the bearer token from the request.
 * Returns token row (object) on success or WP_Error.
 */
function legiit_auth_validate_token( WP_REST_Request $request, $required_scope = '' ) {
	$auth_header = $request->get_header( 'Authorization' );
	if ( empty( $auth_header ) || stripos( $auth_header, 'Bearer ' ) !== 0 ) {
		return new WP_Error( 'missing_token', 'Authorization header with Bearer token is required.', array( 'status' => 401 ) );
	}

	$token      = trim( substr( $auth_header, 7 ) );
	$token_hash = legiit_hash_token( $token );

	global $wpdb;
	$table = legiit_db_tokens_table();
	$now   = current_time( 'mysql', true );

	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE token_hash = %s AND revoked = 0 AND expires_at > %s LIMIT 1",
			$token_hash,
			$now
		)
	);

	if ( ! $row ) {
		return new WP_Error( 'invalid_token', 'Token is invalid, revoked, or expired.', array( 'status' => 401 ) );
	}

	// Check scope.
	$scopes = json_decode( $row->scopes, true );
	if ( $required_scope && ! in_array( $required_scope, $scopes, true ) ) {
		return new WP_Error( 'insufficient_scope', 'Token does not have the required scope: ' . $required_scope, array( 'status' => 403 ) );
	}

	// Rate limit for write operations.
	if ( in_array( $required_scope, array( 'write_zones', 'rollback' ), true ) ) {
		$rate_error = legiit_auth_check_rate_limit( $row->token_id );
		if ( is_wp_error( $rate_error ) ) {
			return $rate_error;
		}
	}

	// Update last_used_at.
	$wpdb->update(
		$table,
		array( 'last_used_at' => current_time( 'mysql', true ) ),
		array( 'id' => $row->id ),
		array( '%s' ),
		array( '%d' )
	);

	return $row;
}

/* ────────────────────────────────────────────
 * Rate Limiting (60 writes / min per token)
 * ──────────────────────────────────────────── */

/**
 * Check write rate limit.
 */
function legiit_auth_check_rate_limit( $token_id ) {
	$transient_key = 'legiit_rl_' . md5( $token_id );
	$window        = get_transient( $transient_key );

	if ( false === $window ) {
		set_transient( $transient_key, 1, 60 );
		return true;
	}

	if ( (int) $window >= 60 ) {
		return new WP_Error( 'rate_limit', 'Rate limit exceeded. Max 60 write requests per minute.', array( 'status' => 429 ) );
	}

	set_transient( $transient_key, (int) $window + 1, 60 );
	return true;
}

/* ────────────────────────────────────────────
 * Token Revocation
 * ──────────────────────────────────────────── */

/**
 * Revoke all tokens.
 */
function legiit_auth_revoke_all_tokens() {
	global $wpdb;
	$table = legiit_db_tokens_table();
	$wpdb->query( "UPDATE {$table} SET revoked = 1" );
}
