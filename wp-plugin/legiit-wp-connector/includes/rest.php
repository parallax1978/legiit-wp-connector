<?php
/**
 * REST API endpoints under /wp-json/legiit/v1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'legiit_rest_register_routes' );

function legiit_rest_register_routes() {
	$ns = LEGIIT_CONNECTOR_API_NAMESPACE;

	/* POST /pair — exchange pairing code for token (no auth required). */
	register_rest_route(
		$ns,
		'/pair',
		array(
			'methods'             => 'POST',
			'callback'            => 'legiit_rest_pair',
			'permission_callback' => '__return_true',
		)
	);

	/* GET /site */
	register_rest_route(
		$ns,
		'/site',
		array(
			'methods'             => 'GET',
			'callback'            => 'legiit_rest_site',
			'permission_callback' => '__return_true',
		)
	);

	/* GET /zones */
	register_rest_route(
		$ns,
		'/zones',
		array(
			'methods'             => 'GET',
			'callback'            => 'legiit_rest_zones_list',
			'permission_callback' => '__return_true',
		)
	);

	/* GET /zones/{zoneId} */
	register_rest_route(
		$ns,
		'/zones/(?P<zoneId>[a-f0-9\-]+)',
		array(
			'methods'             => 'GET',
			'callback'            => 'legiit_rest_zone_get',
			'permission_callback' => '__return_true',
		)
	);

	/* POST /zones/{zoneId} */
	register_rest_route(
		$ns,
		'/zones/(?P<zoneId>[a-f0-9\-]+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'legiit_rest_zone_update',
			'permission_callback' => '__return_true',
		)
	);

	/* POST /zones/{zoneId}/rollback */
	register_rest_route(
		$ns,
		'/zones/(?P<zoneId>[a-f0-9\-]+)/rollback',
		array(
			'methods'             => 'POST',
			'callback'            => 'legiit_rest_zone_rollback',
			'permission_callback' => '__return_true',
		)
	);

	/* GET /logs */
	register_rest_route(
		$ns,
		'/logs',
		array(
			'methods'             => 'GET',
			'callback'            => 'legiit_rest_logs',
			'permission_callback' => '__return_true',
		)
	);
}

/* ================================================================
 * POST /pair
 * ================================================================ */
function legiit_rest_pair( WP_REST_Request $request ) {
	$body = $request->get_json_params();

	if ( empty( $body['pairingCode'] ) ) {
		return legiit_rest_error( 'pairingCode is required.', 400 );
	}

	$result = legiit_auth_exchange_pairing_code( $body['pairingCode'] );

	if ( is_wp_error( $result ) ) {
		return legiit_rest_error(
			$result->get_error_message(),
			$result->get_error_data()['status'] ?? 401
		);
	}

	return legiit_rest_success( $result );
}

/* ================================================================
 * GET /site
 * ================================================================ */
function legiit_rest_site( WP_REST_Request $request ) {
	$token = legiit_auth_validate_token( $request, 'read_site' );
	if ( is_wp_error( $token ) ) {
		return legiit_rest_error( $token->get_error_message(), $token->get_error_data()['status'] ?? 401 );
	}

	$theme = wp_get_theme();

	return legiit_rest_success(
		array(
			'homeUrl'     => home_url(),
			'siteName'    => get_bloginfo( 'name' ),
			'wpVersion'   => get_bloginfo( 'version' ),
			'theme'       => array(
				'name'    => $theme->get( 'Name' ),
				'version' => $theme->get( 'Version' ),
			),
			'isGutenberg' => true,
		)
	);
}

/* ================================================================
 * GET /zones
 * ================================================================ */
function legiit_rest_zones_list( WP_REST_Request $request ) {
	$token = legiit_auth_validate_token( $request, 'read_zones' );
	if ( is_wp_error( $token ) ) {
		return legiit_rest_error( $token->get_error_message(), $token->get_error_data()['status'] ?? 401 );
	}

	$zones = legiit_zones_scan_all();

	return legiit_rest_success( $zones );
}

/* ================================================================
 * GET /zones/{zoneId}
 * ================================================================ */
function legiit_rest_zone_get( WP_REST_Request $request ) {
	$token = legiit_auth_validate_token( $request, 'read_zones' );
	if ( is_wp_error( $token ) ) {
		return legiit_rest_error( $token->get_error_message(), $token->get_error_data()['status'] ?? 401 );
	}

	$zone_id = sanitize_text_field( $request->get_param( 'zoneId' ) );
	$found   = legiit_zones_find( $zone_id );

	if ( ! $found ) {
		return legiit_rest_error( 'Zone not found.', 404 );
	}

	$post = $found['post'];
	$zone = $found['zone'];

	return legiit_rest_success(
		array(
			'zoneId'        => $zone['zoneId'],
			'zoneType'      => isset( $zone['zoneType'] ) ? $zone['zoneType'] : '',
			'postId'        => (int) $post->ID,
			'postTitle'     => $post->post_title,
			'postStatus'    => $post->post_status,
			'permalink'     => get_permalink( $post->ID ),
			'data'          => isset( $zone['data'] ) ? $zone['data'] : new stdClass(),
			'lastUpdated'   => isset( $zone['lastUpdated'] ) ? $zone['lastUpdated'] : null,
			'lastUpdatedBy' => isset( $zone['lastUpdatedBy'] ) ? $zone['lastUpdatedBy'] : '',
		)
	);
}

/* ================================================================
 * POST /zones/{zoneId}  — draft or publish
 * ================================================================ */
function legiit_rest_zone_update( WP_REST_Request $request ) {
	$token_row = legiit_auth_validate_token( $request, 'write_zones' );
	if ( is_wp_error( $token_row ) ) {
		return legiit_rest_error( $token_row->get_error_message(), $token_row->get_error_data()['status'] ?? 401 );
	}

	$zone_id = sanitize_text_field( $request->get_param( 'zoneId' ) );
	$body    = $request->get_json_params();

	if ( ! isset( $body['data'] ) ) {
		return legiit_rest_error( 'data is required.', 400 );
	}

	$mode = isset( $body['mode'] ) ? sanitize_text_field( $body['mode'] ) : 'draft';
	if ( ! in_array( $mode, array( 'draft', 'publish' ), true ) ) {
		return legiit_rest_error( 'mode must be "draft" or "publish".', 400 );
	}

	// Find the original zone.
	$found = legiit_zones_find( $zone_id );
	if ( ! $found ) {
		return legiit_rest_error( 'Zone not found.', 404 );
	}

	$post      = $found['post'];
	$zone_attrs = $found['zone'];
	$zone_type = isset( $zone_attrs['zoneType'] ) ? $zone_attrs['zoneType'] : '';

	// Sanitize incoming data.
	$sanitized_data = legiit_sanitize_zone_data( $body['data'], $zone_type );

	$before_hash = md5( wp_json_encode( isset( $zone_attrs['data'] ) ? $zone_attrs['data'] : array() ) );
	$after_hash  = md5( wp_json_encode( $sanitized_data ) );

	$new_attrs = array(
		'data'          => $sanitized_data,
		'lastUpdated'   => time(),
		'lastUpdatedBy' => $token_row->token_id,
	);

	if ( 'draft' === $mode ) {
		return legiit_rest_zone_draft( $post, $zone_id, $zone_type, $found['block_index_path'], $new_attrs, $before_hash, $after_hash, $token_row );
	}

	return legiit_rest_zone_publish( $post, $zone_id, $zone_type, $found['block_index_path'], $new_attrs, $before_hash, $after_hash, $token_row );
}

/**
 * Draft mode: create a draft clone of the original post and apply changes there.
 */
function legiit_rest_zone_draft( $post, $zone_id, $zone_type, $path, $new_attrs, $before_hash, $after_hash, $token_row ) {
	// Create draft clone.
	$clone_id = wp_insert_post(
		array(
			'post_type'    => $post->post_type,
			'post_status'  => 'draft',
			'post_title'   => $post->post_title . ' [Legiit Draft]',
			'post_content' => $post->post_content,
			'post_author'  => $post->post_author,
		)
	);

	if ( is_wp_error( $clone_id ) || ! $clone_id ) {
		return legiit_rest_error( 'Failed to create draft clone.', 500 );
	}

	update_post_meta( $clone_id, '_legiit_clone_of', $post->ID );
	update_post_meta( $clone_id, '_legiit_zone_id', $zone_id );

	// Apply zone update on the clone.
	$new_content = legiit_zones_update_block_at_path( get_post( $clone_id )->post_content, $path, $new_attrs );

	wp_update_post(
		array(
			'ID'           => $clone_id,
			'post_content' => $new_content,
		)
	);

	// Build preview URL.
	$preview_url = get_preview_post_link( $clone_id );

	// Create revision on original for safety.
	$revision_id = legiit_revisions_create( $post->ID );

	// Log.
	legiit_logs_insert(
		array(
			'token_id'    => $token_row->token_id,
			'zone_id'     => $zone_id,
			'zone_type'   => $zone_type,
			'post_id'     => $post->ID,
			'action'      => 'update_draft',
			'revision_id' => $revision_id,
			'before_hash' => $before_hash,
			'after_hash'  => $after_hash,
			'meta'        => array( 'draftPostId' => $clone_id ),
		)
	);

	return legiit_rest_success(
		array(
			'success'     => true,
			'postId'      => (int) $post->ID,
			'draftPostId' => (int) $clone_id,
			'revisionId'  => (int) $revision_id,
			'previewUrl'  => $preview_url,
			'published'   => false,
		)
	);
}

/**
 * Publish mode: copy draft clone changes to original, or apply directly.
 */
function legiit_rest_zone_publish( $post, $zone_id, $zone_type, $path, $new_attrs, $before_hash, $after_hash, $token_row ) {
	// Create a revision BEFORE modifying.
	$revision_id = legiit_revisions_create( $post->ID );

	// Check for existing draft clone.
	$clone = legiit_rest_find_draft_clone( $post->ID, $zone_id );

	if ( $clone ) {
		// Copy the updated zone block from clone into original.
		$clone_blocks = parse_blocks( $clone->post_content );
		$clone_path   = legiit_zones_find_block_path( $clone_blocks, $zone_id );

		if ( $clone_path !== false ) {
			$clone_block = legiit_zones_get_block_at_path( $clone_blocks, $clone_path );
			$new_attrs   = $clone_block['attrs'];
		}

		// Delete the clone.
		wp_delete_post( $clone->ID, true );
	}

	// Apply to original.
	$new_content = legiit_zones_update_block_at_path( $post->post_content, $path, $new_attrs );

	wp_update_post(
		array(
			'ID'           => $post->ID,
			'post_content' => $new_content,
		)
	);

	// Log.
	legiit_logs_insert(
		array(
			'token_id'    => $token_row->token_id,
			'zone_id'     => $zone_id,
			'zone_type'   => $zone_type,
			'post_id'     => $post->ID,
			'action'      => 'publish',
			'revision_id' => $revision_id,
			'before_hash' => $before_hash,
			'after_hash'  => $after_hash,
		)
	);

	return legiit_rest_success(
		array(
			'success'    => true,
			'postId'     => (int) $post->ID,
			'revisionId' => (int) $revision_id,
			'previewUrl' => get_permalink( $post->ID ),
			'published'  => true,
		)
	);
}

/**
 * Find a draft clone post for a given original + zoneId.
 */
function legiit_rest_find_draft_clone( $original_post_id, $zone_id ) {
	$query = new WP_Query(
		array(
			'post_type'      => 'any',
			'post_status'    => 'draft',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => '_legiit_clone_of',
					'value' => $original_post_id,
				),
				array(
					'key'   => '_legiit_zone_id',
					'value' => $zone_id,
				),
			),
		)
	);

	if ( $query->have_posts() ) {
		return $query->posts[0];
	}

	return null;
}

/* ================================================================
 * POST /zones/{zoneId}/rollback
 * ================================================================ */
function legiit_rest_zone_rollback( WP_REST_Request $request ) {
	$token_row = legiit_auth_validate_token( $request, 'rollback' );
	if ( is_wp_error( $token_row ) ) {
		return legiit_rest_error( $token_row->get_error_message(), $token_row->get_error_data()['status'] ?? 401 );
	}

	$zone_id = sanitize_text_field( $request->get_param( 'zoneId' ) );
	$body    = $request->get_json_params();

	if ( empty( $body['revisionId'] ) ) {
		return legiit_rest_error( 'revisionId is required.', 400 );
	}

	$revision_id = absint( $body['revisionId'] );

	// Find the zone to get the post.
	$found = legiit_zones_find( $zone_id );
	if ( ! $found ) {
		return legiit_rest_error( 'Zone not found.', 404 );
	}

	$post = $found['post'];

	// Rollback.
	$result = legiit_revisions_rollback( $post->ID, $revision_id );
	if ( is_wp_error( $result ) ) {
		return legiit_rest_error( $result->get_error_message(), $result->get_error_data()['status'] ?? 500 );
	}

	// Log.
	legiit_logs_insert(
		array(
			'token_id'    => $token_row->token_id,
			'zone_id'     => $zone_id,
			'zone_type'   => isset( $found['zone']['zoneType'] ) ? $found['zone']['zoneType'] : '',
			'post_id'     => $post->ID,
			'action'      => 'rollback',
			'revision_id' => $revision_id,
		)
	);

	return legiit_rest_success(
		array(
			'success' => true,
		)
	);
}

/* ================================================================
 * GET /logs
 * ================================================================ */
function legiit_rest_logs( WP_REST_Request $request ) {
	$token = legiit_auth_validate_token( $request, 'read_logs' );
	if ( is_wp_error( $token ) ) {
		return legiit_rest_error( $token->get_error_message(), $token->get_error_data()['status'] ?? 401 );
	}

	$logs = legiit_logs_get_recent( 100 );

	// Decode meta JSON.
	foreach ( $logs as &$log ) {
		$log->meta = $log->meta ? json_decode( $log->meta, true ) : null;
	}

	return legiit_rest_success( $logs );
}
