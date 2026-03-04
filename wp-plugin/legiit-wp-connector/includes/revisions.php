<?php
/**
 * Revision management — create revisions, rollback.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create a revision of a post BEFORE making changes.
 * Returns the revision ID or 0 on failure.
 */
function legiit_revisions_create( $post_id ) {
	// WordPress auto-revision creation.
	$revision_id = wp_save_post_revision( $post_id );
	return $revision_id ? $revision_id : 0;
}

/**
 * Rollback a post to a specific revision.
 * Returns true on success, WP_Error on failure.
 */
function legiit_revisions_rollback( $post_id, $revision_id ) {
	$revision = wp_get_post_revision( $revision_id );

	if ( ! $revision ) {
		return new WP_Error( 'revision_not_found', 'Revision not found.', array( 'status' => 404 ) );
	}

	if ( (int) $revision->post_parent !== (int) $post_id ) {
		return new WP_Error( 'revision_mismatch', 'Revision does not belong to this post.', array( 'status' => 400 ) );
	}

	$result = wp_restore_post_revision( $revision_id );

	if ( ! $result ) {
		return new WP_Error( 'rollback_failed', 'Could not restore revision.', array( 'status' => 500 ) );
	}

	return true;
}
