<?php
/**
 * Plugin Name: Legiit WP Connector
 * Plugin URI:  https://legiitdashboard.com
 * Description: Connects your WordPress site to Legiit Dashboard for safe, scoped editing of Gutenberg "Safe Edit Zones."
 * Version:     1.0.0
 * Author:      Legiit
 * Author URI:  https://legiitdashboard.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: legiit-wp-connector
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LEGIIT_CONNECTOR_VERSION', '1.0.0' );
define( 'LEGIIT_CONNECTOR_FILE', __FILE__ );
define( 'LEGIIT_CONNECTOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'LEGIIT_CONNECTOR_URL', plugin_dir_url( __FILE__ ) );
define( 'LEGIIT_CONNECTOR_SAAS_ORIGIN', 'https://legiitdashboard.com' );
define( 'LEGIIT_CONNECTOR_API_NAMESPACE', 'legiit/v1' );

/* ─── Includes ─────────────────────────────────────── */
require_once LEGIIT_CONNECTOR_DIR . 'includes/db.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/utils.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/cors.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/auth.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/zones.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/revisions.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/logs.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/rest.php';
require_once LEGIIT_CONNECTOR_DIR . 'includes/admin.php';

/* ─── Activation / Deactivation ────────────────────── */
register_activation_hook( __FILE__, 'legiit_connector_activate' );
register_deactivation_hook( __FILE__, 'legiit_connector_deactivate' );

function legiit_connector_activate() {
	legiit_db_create_tables();
}

function legiit_connector_deactivate() {
	// Intentionally left empty — tables are kept so data is not lost.
}

/* ─── Register Gutenberg Block ─────────────────────── */
add_action( 'init', 'legiit_connector_register_block' );

function legiit_connector_register_block() {
	$block_dir = LEGIIT_CONNECTOR_DIR . 'blocks/legiit-zone';
	if ( file_exists( $block_dir . '/block.json' ) ) {
		register_block_type( $block_dir );
	}
}
