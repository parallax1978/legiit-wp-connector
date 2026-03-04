<?php
/**
 * CORS handling — locked to LEGIIT_CONNECTOR_SAAS_ORIGIN.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'legiit_cors_register', 1 );
add_filter( 'rest_pre_serve_request', 'legiit_cors_headers', 10, 4 );

/**
 * Handle OPTIONS preflight for our namespace.
 */
function legiit_cors_register() {
	// Remove default WP CORS headers for our namespace; we set our own.
	remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
}

/**
 * Inject CORS headers on every response within our namespace.
 */
function legiit_cors_headers( $served, $result, $request, $server ) {
	$route = $request->get_route();

	// Only apply to our namespace.
	if ( strpos( $route, '/' . LEGIIT_CONNECTOR_API_NAMESPACE ) !== 0 ) {
		// Re-apply default headers for other namespaces.
		rest_send_cors_headers( $served, $result, $request, $server );
		return $served;
	}

	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : '';

	// If there's an Origin and it's not our SaaS, reject.
	if ( $origin !== '' && $origin !== LEGIIT_CONNECTOR_SAAS_ORIGIN ) {
		header( 'HTTP/1.1 403 Forbidden' );
		echo wp_json_encode( array( 'error' => 'Origin not allowed.' ) );
		exit;
	}

	header( 'Access-Control-Allow-Origin: ' . LEGIIT_CONNECTOR_SAAS_ORIGIN );
	header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-Legiit-Site' );
	header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
	header( 'Access-Control-Allow-Credentials: true' );
	header( 'Vary: Origin' );

	// Handle preflight.
	if ( $request->get_method() === 'OPTIONS' ) {
		header( 'Access-Control-Max-Age: 86400' );
		header( 'Content-Length: 0' );
		header( 'Content-Type: text/plain' );
		exit;
	}

	return $served;
}
