<?php
/**
 * Zone scanning, reading, and writing using parse_blocks / serialize_blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scan all posts/pages for legiit/zone blocks.
 * Returns an array of zone descriptors.
 */
function legiit_zones_scan_all() {
	$post_types = array( 'post', 'page' );
	$zones      = array();

	$query = new WP_Query(
		array(
			'post_type'      => $post_types,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
		)
	);

	foreach ( $query->posts as $post_id ) {
		$post   = get_post( $post_id );
		$blocks = parse_blocks( $post->post_content );
		$found  = legiit_zones_extract_from_blocks( $blocks );

		foreach ( $found as $zone ) {
			$zones[] = array(
				'zoneId'        => $zone['zoneId'],
				'zoneType'      => $zone['zoneType'],
				'postId'        => (int) $post_id,
				'postType'      => $post->post_type,
				'postTitle'     => $post->post_title,
				'postStatus'    => $post->post_status,
				'permalink'     => get_permalink( $post_id ),
				'lastUpdated'   => isset( $zone['lastUpdated'] ) ? $zone['lastUpdated'] : null,
				'lastUpdatedBy' => isset( $zone['lastUpdatedBy'] ) ? $zone['lastUpdatedBy'] : '',
			);
		}
	}

	return $zones;
}

/**
 * Recursively extract legiit/zone blocks from parsed blocks.
 */
function legiit_zones_extract_from_blocks( $blocks ) {
	$results = array();
	foreach ( $blocks as $block ) {
		if ( 'legiit/zone' === $block['blockName'] ) {
			$attrs     = $block['attrs'];
			$results[] = array(
				'zoneId'        => isset( $attrs['zoneId'] ) ? $attrs['zoneId'] : '',
				'zoneType'      => isset( $attrs['zoneType'] ) ? $attrs['zoneType'] : '',
				'data'          => isset( $attrs['data'] ) ? $attrs['data'] : array(),
				'lastUpdated'   => isset( $attrs['lastUpdated'] ) ? $attrs['lastUpdated'] : null,
				'lastUpdatedBy' => isset( $attrs['lastUpdatedBy'] ) ? $attrs['lastUpdatedBy'] : '',
			);
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$results = array_merge( $results, legiit_zones_extract_from_blocks( $block['innerBlocks'] ) );
		}
	}
	return $results;
}

/**
 * Find a zone by zoneId across all posts.
 * Returns [ 'post' => WP_Post, 'zone' => zone_attrs, 'block_index_path' => [...] ] or null.
 */
function legiit_zones_find( $zone_id ) {
	$post_types = array( 'post', 'page' );

	$query = new WP_Query(
		array(
			'post_type'      => $post_types,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
		)
	);

	foreach ( $query->posts as $post_id ) {
		$post   = get_post( $post_id );
		$blocks = parse_blocks( $post->post_content );
		$path   = legiit_zones_find_block_path( $blocks, $zone_id );

		if ( $path !== false ) {
			$block = legiit_zones_get_block_at_path( $blocks, $path );
			return array(
				'post'             => $post,
				'zone'             => $block['attrs'],
				'block_index_path' => $path,
			);
		}
	}

	return null;
}

/**
 * Find the index path to a zone block with the given zoneId.
 * Returns array of indices or false.
 */
function legiit_zones_find_block_path( $blocks, $zone_id, $prefix = array() ) {
	foreach ( $blocks as $i => $block ) {
		if ( 'legiit/zone' === $block['blockName'] && isset( $block['attrs']['zoneId'] ) && $block['attrs']['zoneId'] === $zone_id ) {
			return array_merge( $prefix, array( $i ) );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$found = legiit_zones_find_block_path( $block['innerBlocks'], $zone_id, array_merge( $prefix, array( $i ) ) );
			if ( $found !== false ) {
				return $found;
			}
		}
	}
	return false;
}

/**
 * Get a block reference at a nested path.
 */
function legiit_zones_get_block_at_path( $blocks, $path ) {
	$current = $blocks;
	foreach ( $path as $depth => $index ) {
		if ( $depth === count( $path ) - 1 ) {
			return $current[ $index ];
		}
		$current = $current[ $index ]['innerBlocks'];
	}
	return null;
}

/**
 * Update the zone block attributes at the given path within post content.
 * Returns the new serialized post_content.
 */
function legiit_zones_update_block_at_path( $post_content, $path, $new_attrs ) {
	$blocks = parse_blocks( $post_content );
	$blocks = legiit_zones_set_block_attrs( $blocks, $path, 0, $new_attrs );
	return serialize_blocks( $blocks );
}

/**
 * Recursively set block attrs at a given path depth.
 */
function legiit_zones_set_block_attrs( $blocks, $path, $depth, $new_attrs ) {
	$index = $path[ $depth ];

	if ( $depth === count( $path ) - 1 ) {
		// Merge new attrs into existing.
		$blocks[ $index ]['attrs'] = array_merge( $blocks[ $index ]['attrs'], $new_attrs );
		return $blocks;
	}

	// Go deeper.
	$blocks[ $index ]['innerBlocks'] = legiit_zones_set_block_attrs(
		$blocks[ $index ]['innerBlocks'],
		$path,
		$depth + 1,
		$new_attrs
	);

	return $blocks;
}
