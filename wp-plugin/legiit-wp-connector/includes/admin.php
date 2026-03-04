<?php
/**
 * WP Admin settings page: Settings → Legiit Connector.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'legiit_admin_menu' );
add_action( 'admin_init', 'legiit_admin_handle_actions' );

/**
 * Register the settings page.
 */
function legiit_admin_menu() {
	add_options_page(
		'Legiit Connector',
		'Legiit Connector',
		'manage_options',
		'legiit-connector',
		'legiit_admin_page'
	);
}

/**
 * Handle form actions (generate pairing code, revoke tokens).
 */
function legiit_admin_handle_actions() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_POST['legiit_generate_pairing'] ) && check_admin_referer( 'legiit_admin_action' ) ) {
		$code = legiit_auth_create_pairing_code();
		set_transient( 'legiit_admin_pairing_code', $code, 600 );
		add_settings_error( 'legiit_connector', 'pairing_code', 'Pairing code generated (valid 10 minutes): ' . esc_html( $code ), 'success' );
	}

	if ( isset( $_POST['legiit_revoke_tokens'] ) && check_admin_referer( 'legiit_admin_action' ) ) {
		legiit_auth_revoke_all_tokens();
		add_settings_error( 'legiit_connector', 'tokens_revoked', 'All tokens have been revoked.', 'success' );
	}
}

/**
 * Render the admin page.
 */
function legiit_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$logs = legiit_logs_get_recent( 50 );
	?>
	<div class="wrap">
		<h1>Legiit WP Connector</h1>

		<?php settings_errors( 'legiit_connector' ); ?>

		<h2>Connection Settings</h2>
		<table class="form-table">
			<tr>
				<th>Allowed SaaS Origin</th>
				<td><code><?php echo esc_html( LEGIIT_CONNECTOR_SAAS_ORIGIN ); ?></code></td>
			</tr>
			<tr>
				<th>REST API Base</th>
				<td><code><?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE ) ); ?></code></td>
			</tr>
		</table>

		<h2>Pairing &amp; Tokens</h2>
		<form method="post">
			<?php wp_nonce_field( 'legiit_admin_action' ); ?>
			<p>
				<button type="submit" name="legiit_generate_pairing" class="button button-primary">Generate Pairing Code</button>
				<button type="submit" name="legiit_revoke_tokens" class="button" onclick="return confirm('Revoke ALL tokens? Connected SaaS apps will need to re-pair.');">Revoke All Tokens</button>
			</p>
		</form>

		<?php
		$pairing_code = get_transient( 'legiit_admin_pairing_code' );
		if ( $pairing_code ) :
			?>
			<div class="notice notice-info">
				<p><strong>Active Pairing Code:</strong> <code><?php echo esc_html( $pairing_code ); ?></code></p>
				<p>Send this code to the Legiit Dashboard to complete pairing. Expires in 10 minutes.</p>
			</div>
		<?php endif; ?>

		<hr>

		<h2>Quick Start</h2>
		<ol>
			<li>Click <strong>Generate Pairing Code</strong> above.</li>
			<li>In the Legiit Dashboard, enter the pairing code and your site URL.</li>
			<li>The dashboard exchanges the code for a token via <code>POST /wp-json/legiit/v1/pair</code>.</li>
			<li>All subsequent API calls use <code>Authorization: Bearer &lt;token&gt;</code>.</li>
		</ol>

		<h3>cURL Examples</h3>
		<pre style="background:#f0f0f0;padding:12px;overflow-x:auto;">
# 1. Exchange pairing code for token
curl -X POST <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/pair' ) ); ?> \
  -H "Content-Type: application/json" \
  -d '{"pairingCode":"YOUR_CODE"}'

# 2. Get site info
curl <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/site' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN"

# 3. List all zones
curl <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/zones' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN"

# 4. Get a specific zone
curl <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/zones/ZONE_UUID' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN"

# 5. Update zone (draft)
curl -X POST <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/zones/ZONE_UUID' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"text":"New headline"},"mode":"draft"}'

# 6. Publish zone
curl -X POST <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/zones/ZONE_UUID' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data":{"text":"New headline"},"mode":"publish"}'

# 7. Rollback
curl -X POST <?php echo esc_url( rest_url( LEGIIT_CONNECTOR_API_NAMESPACE . '/zones/ZONE_UUID/rollback' ) ); ?> \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"revisionId":123}'
		</pre>

		<hr>

		<h2>Recent Changes</h2>
		<?php if ( empty( $logs ) ) : ?>
			<p>No changes logged yet.</p>
		<?php else : ?>
			<table class="widefat fixed striped">
				<thead>
					<tr>
						<th>Date</th>
						<th>Action</th>
						<th>Zone ID</th>
						<th>Zone Type</th>
						<th>Post ID</th>
						<th>Revision</th>
						<th>Token</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( $log->created_at ); ?></td>
							<td><?php echo esc_html( $log->action ); ?></td>
							<td><code><?php echo esc_html( substr( $log->zone_id, 0, 8 ) ); ?>…</code></td>
							<td><?php echo esc_html( $log->zone_type ); ?></td>
							<td><?php echo esc_html( $log->post_id ); ?></td>
							<td><?php echo esc_html( $log->revision_id ); ?></td>
							<td><code><?php echo esc_html( substr( $log->token_id, 0, 8 ) ); ?>…</code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
