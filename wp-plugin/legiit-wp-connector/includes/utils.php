<?php
/**
 * Shared utility functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generate a cryptographically-secure random token string.
 */
function legiit_generate_token( $length = 48 ) {
	return bin2hex( random_bytes( $length ) );
}

/**
 * Generate a UUID v4.
 */
function legiit_generate_uuid() {
	$data    = random_bytes( 16 );
	$data[6] = chr( ord( $data[6] ) & 0x0f | 0x40 );
	$data[8] = chr( ord( $data[8] ) & 0x3f | 0x80 );
	return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
}

/**
 * Hash a token for storage.
 */
function legiit_hash_token( $token ) {
	return hash( 'sha256', $token );
}

/**
 * Return a WP_REST_Response with a JSON error.
 */
function legiit_rest_error( $message, $status = 400, $extra = array() ) {
	$body = array_merge( array( 'error' => $message ), $extra );
	return new WP_REST_Response( $body, $status );
}

/**
 * Return a success response.
 */
function legiit_rest_success( $data, $status = 200 ) {
	return new WP_REST_Response( $data, $status );
}

/**
 * Validate that a value is one of the allowed zone types.
 */
function legiit_valid_zone_types() {
	return array(
		'hero_headline',
		'hero_subheadline',
		'primary_cta',
		'trust_strip',
		'faq_block',
		'testimonials_block',
		'service_h1',
		'service_intro',
		'service_steps',
	);
}

/**
 * Check if a zone type is valid.
 */
function legiit_is_valid_zone_type( $type ) {
	return in_array( $type, legiit_valid_zone_types(), true );
}

/**
 * Sanitize zone data based on zone type.
 */
function legiit_sanitize_zone_data( $data, $zone_type ) {
	if ( ! is_array( $data ) && ! is_object( $data ) ) {
		return array();
	}

	$data = (array) $data;

	switch ( $zone_type ) {
		case 'hero_headline':
		case 'service_h1':
			return array(
				'text' => isset( $data['text'] ) ? sanitize_text_field( $data['text'] ) : '',
			);

		case 'hero_subheadline':
		case 'service_intro':
			return array(
				'text' => isset( $data['text'] ) ? wp_kses_post( $data['text'] ) : '',
			);

		case 'primary_cta':
			return array(
				'buttonText' => isset( $data['buttonText'] ) ? sanitize_text_field( $data['buttonText'] ) : '',
				'buttonUrl'  => isset( $data['buttonUrl'] ) ? esc_url_raw( $data['buttonUrl'] ) : '',
			);

		case 'trust_strip':
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
			$items = array_slice( $items, 0, 5 );
			return array(
				'items' => array_map( 'sanitize_text_field', $items ),
			);

		case 'faq_block':
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
			$items = array_slice( $items, 0, 10 );
			return array(
				'items' => array_map(
					function ( $item ) {
						$item = (array) $item;
						return array(
							'q' => isset( $item['q'] ) ? sanitize_text_field( $item['q'] ) : '',
							'a' => isset( $item['a'] ) ? wp_kses_post( $item['a'] ) : '',
						);
					},
					$items
				),
			);

		case 'testimonials_block':
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
			$items = array_slice( $items, 0, 8 );
			return array(
				'items' => array_map(
					function ( $item ) {
						$item = (array) $item;
						return array(
							'name'  => isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '',
							'role'  => isset( $item['role'] ) ? sanitize_text_field( $item['role'] ) : '',
							'quote' => isset( $item['quote'] ) ? wp_kses_post( $item['quote'] ) : '',
						);
					},
					$items
				),
			);

		case 'service_steps':
			$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
			$items = array_slice( $items, 0, 8 );
			return array(
				'items' => array_map(
					function ( $item ) {
						$item = (array) $item;
						return array(
							'title'       => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
							'description' => isset( $item['description'] ) ? wp_kses_post( $item['description'] ) : '',
						);
					},
					$items
				),
			);

		default:
			return array();
	}
}
