<?php
/**
 * Debug tab view for Tracksies Settings.
 *
 * Shows per-plugin debug toggles and log viewers.
 *
 * @package Tracksies
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

// Ensure debug class is loaded.
if ( ! class_exists( 'Tracksies_Debug' ) ) {
	echo '<p>' . esc_html__( 'Debug system not available.', 'trustie' ) . '</p>';
	return;
}

$available_plugins = Tracksies_Debug::get_available_plugins();
$active_plugin     = '';
if ( isset( $_GET['plugin'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'tracksies_debug_view' ) ) {
	$active_plugin = sanitize_key( wp_unslash( $_GET['plugin'] ) );
}

// Default to first enabled plugin, or first available.
if ( empty( $active_plugin ) || ! isset( $available_plugins[ $active_plugin ] ) ) {
	foreach ( $available_plugins as $key => $info ) {
		if ( Tracksies_Debug::is_enabled( $key ) ) {
			$active_plugin = $key;
			break;
		}
	}
	if ( empty( $active_plugin ) ) {
		$active_plugin = key( $available_plugins );
	}
}
?>

<div class="tracksies-debug-panel">
	<div class="tracksies-debug-intro">
		<div class="tracksies-debug-icon">
			<i class="fa-solid fa-bug"></i>
		</div>
		<div class="tracksies-debug-text">
			<h3><?php esc_html_e( 'Debug Logging', 'trustie' ); ?></h3>
			<p><?php esc_html_e( 'Enable debug logging to troubleshoot issues. Logs are written per-plugin and automatically cleaned up when disabled.', 'trustie' ); ?></p>
		</div>
	</div>

	<!-- Plugin Debug Toggles -->
	<div class="tracksies-debug-plugins">
		<?php foreach ( $available_plugins as $plugin_key => $plugin_info ) :
			$is_enabled = Tracksies_Debug::is_enabled( $plugin_key );
			$log_size   = Tracksies_Debug::get_log_size( $plugin_key );
			?>
			<div class="tracksies-debug-plugin-card <?php echo $is_enabled ? 'is-enabled' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" data-plugin="<?php echo esc_attr( $plugin_key ); ?>">
				<div class="plugin-header" style="--plugin-color: <?php echo esc_attr( $plugin_info['color'] ); ?>;">
					<i class="fa-solid <?php echo esc_attr( $plugin_info['icon'] ); ?>"></i>
					<span class="plugin-name"><?php echo esc_html( $plugin_info['label'] ); ?></span>
					<label class="tracksies-toggle">
						<input type="checkbox" class="tracksies-debug-toggle" data-plugin="<?php echo esc_attr( $plugin_key ); ?>" <?php checked( $is_enabled ); ?>>
						<span class="tracksies-toggle-slider"></span>
					</label>
				</div>
				<?php if ( $is_enabled ) : ?>
					<div class="plugin-status">
						<span class="status-badge status-active">
							<i class="fa-solid fa-circle"></i> <?php esc_html_e( 'Logging', 'trustie' ); ?>
						</span>
						<?php if ( $log_size > 0 ) : ?>
							<span class="log-size"><?php echo esc_html( size_format( $log_size ) ); ?></span>
						<?php endif; ?>
						<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'plugin', $plugin_key ), 'tracksies_debug_view' ) ); ?>" class="view-log-link">
							<?php esc_html_e( 'View Log', 'trustie' ); ?> <i class="fa-solid fa-arrow-right"></i>
						</a>
					</div>
				<?php else : ?>
					<div class="plugin-status">
						<span class="status-badge status-inactive">
							<i class="fa-regular fa-circle"></i> <?php esc_html_e( 'Disabled', 'trustie' ); ?>
						</span>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

	<!-- Log Viewer -->
	<?php if ( isset( $available_plugins[ $active_plugin ] ) && Tracksies_Debug::is_enabled( $active_plugin ) ) :
		$plugin_info = $available_plugins[ $active_plugin ];
		$entries     = Tracksies_Debug::get_log_entries( $active_plugin, 200 );
		?>
		<div class="tracksies-log-viewer" data-plugin="<?php echo esc_attr( $active_plugin ); ?>">
			<div class="log-viewer-header">
				<h3>
					<i class="fa-solid <?php echo esc_attr( $plugin_info['icon'] ); ?>" style="color: <?php echo esc_attr( $plugin_info['color'] ); ?>;"></i>
					<?php echo esc_html( $plugin_info['label'] ); ?> <?php esc_html_e( 'Debug Log', 'trustie' ); ?>
				</h3>
				<div class="log-actions">
					<button type="button" class="button button-primary button-small tracksies-copy-support" data-plugin="<?php echo esc_attr( $active_plugin ); ?>">
						<i class="fa-solid fa-headset"></i> <?php esc_html_e( 'Copy for Support', 'trustie' ); ?>
					</button>
					<button type="button" class="button button-small tracksies-refresh-log" data-plugin="<?php echo esc_attr( $active_plugin ); ?>">
						<i class="fa-solid fa-sync-alt"></i> <?php esc_html_e( 'Refresh', 'trustie' ); ?>
					</button>
					<button type="button" class="button button-small tracksies-copy-log" data-plugin="<?php echo esc_attr( $active_plugin ); ?>">
						<i class="fa-solid fa-copy"></i> <?php esc_html_e( 'Copy All', 'trustie' ); ?>
					</button>
					<button type="button" class="button button-small tracksies-clear-log" data-plugin="<?php echo esc_attr( $active_plugin ); ?>">
						<i class="fa-solid fa-trash"></i> <?php esc_html_e( 'Clear', 'trustie' ); ?>
					</button>
				</div>
			</div>

			<!-- Log Legend -->
			<div class="log-legend">
				<span class="legend-title"><?php esc_html_e( 'Reading the log:', 'trustie' ); ?></span>
				<span class="legend-item legend-info"><i class="fa-solid fa-info-circle"></i> <?php esc_html_e( 'Normal activity', 'trustie' ); ?></span>
				<span class="legend-item legend-warning"><i class="fa-solid fa-exclamation-triangle"></i> <?php esc_html_e( 'Something unusual happened', 'trustie' ); ?></span>
				<span class="legend-item legend-error"><i class="fa-solid fa-times-circle"></i> <?php esc_html_e( 'Something went wrong', 'trustie' ); ?></span>
				<span class="legend-item legend-debug"><i class="fa-solid fa-bug"></i> <?php esc_html_e( 'Technical details', 'trustie' ); ?></span>
			</div>

			<div class="log-entries" id="log-entries-<?php echo esc_attr( $active_plugin ); ?>">
				<?php if ( empty( $entries ) ) : ?>
					<div class="log-empty">
						<i class="fa-solid fa-file-circle-check"></i>
						<p><?php esc_html_e( 'No log entries yet. Activity will appear here when events occur.', 'trustie' ); ?></p>
					</div>
				<?php else : ?>
					<?php foreach ( $entries as $entry ) :
						$style = Tracksies_Debug::get_level_style( $entry['level'] );
						?>
						<div class="log-entry log-level-<?php echo esc_attr( $entry['level'] ); ?>">
							<span class="log-time"><?php echo esc_html( $entry['timestamp'] ); ?></span>
							<span class="log-level" style="color: <?php echo esc_attr( $style['color'] ); ?>;">
								<i class="fa-solid <?php echo esc_attr( $style['icon'] ); ?>"></i>
							</span>
							<span class="log-message"><?php echo esc_html( $entry['message'] ); ?></span>
							<?php if ( ! empty( $entry['context'] ) ) : ?>
								<details class="log-context">
									<summary><?php esc_html_e( 'Details', 'trustie' ); ?></summary>
									<pre><?php echo esc_html( wp_json_encode( $entry['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>
								</details>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	<?php elseif ( ! empty( $available_plugins ) ) : ?>
		<div class="tracksies-log-placeholder">
			<i class="fa-solid fa-file-lines"></i>
			<p><?php esc_html_e( 'Enable debug logging for a plugin above to view its log.', 'trustie' ); ?></p>
		</div>
	<?php endif; ?>
</div>

<style>
.tracksies-debug-panel {
	max-width: 1000px;
}

.tracksies-debug-intro {
	display: flex;
	gap: 16px;
	padding: 20px;
	background: linear-gradient(135deg, #f0f6ff, #fff);
	border: 1px solid #c3d9f8;
	border-radius: 8px;
	margin-bottom: 24px;
}
.tracksies-debug-icon {
	width: 48px;
	height: 48px;
	background: #3b82f6;
	border-radius: 10px;
	display: flex;
	align-items: center;
	justify-content: center;
	color: #fff;
	font-size: 20px;
	flex-shrink: 0;
}
.tracksies-debug-text h3 {
	margin: 0 0 6px;
	font-size: 16px;
}
.tracksies-debug-text p {
	margin: 0;
	color: #64748b;
	font-size: 13px;
}

/* Plugin Cards */
.tracksies-debug-plugins {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
	gap: 16px;
	margin-bottom: 24px;
}
.tracksies-debug-plugin-card {
	background: #fff;
	border: 1px solid #ddd;
	border-radius: 8px;
	overflow: hidden;
	transition: border-color 0.2s, box-shadow 0.2s;
}
.tracksies-debug-plugin-card:hover {
	border-color: #aaa;
}
.tracksies-debug-plugin-card.is-enabled {
	border-color: var(--plugin-color, #3b82f6);
	box-shadow: 0 0 0 1px var(--plugin-color, #3b82f6);
}
.tracksies-debug-plugin-card .plugin-header {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 12px 14px;
	background: linear-gradient(135deg, color-mix(in srgb, var(--plugin-color) 10%, transparent), transparent);
}
.tracksies-debug-plugin-card .plugin-header i {
	color: var(--plugin-color);
	font-size: 16px;
}
.tracksies-debug-plugin-card .plugin-name {
	flex: 1;
	font-weight: 600;
	font-size: 14px;
}
.tracksies-debug-plugin-card .plugin-status {
	padding: 10px 14px;
	border-top: 1px solid #eee;
	display: flex;
	align-items: center;
	gap: 10px;
	font-size: 12px;
}
.status-badge {
	display: flex;
	align-items: center;
	gap: 4px;
	padding: 3px 8px;
	border-radius: 12px;
	font-size: 11px;
	font-weight: 500;
}
.status-badge.status-active {
	background: #dcfce7;
	color: #15803d;
}
.status-badge.status-active i {
	animation: pulse 2s infinite;
}
.status-badge.status-inactive {
	background: #f3f4f6;
	color: #6b7280;
}
@keyframes pulse {
	0%, 100% { opacity: 1; }
	50% { opacity: 0.5; }
}
.log-size {
	color: #6b7280;
}
.view-log-link {
	margin-left: auto;
	text-decoration: none;
	color: #2271b1;
	font-weight: 500;
}
.view-log-link:hover {
	color: #135e96;
}

/* Log Viewer */
.tracksies-log-viewer {
	background: #fff;
	border: 1px solid #ddd;
	border-radius: 8px;
	overflow: hidden;
}
.log-viewer-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 12px 16px;
	background: #f9fafb;
	border-bottom: 1px solid #eee;
}
.log-viewer-header h3 {
	margin: 0;
	font-size: 14px;
	display: flex;
	align-items: center;
	gap: 8px;
}
.log-actions {
	display: flex;
	gap: 6px;
}
.log-actions .button {
	display: flex;
	align-items: center;
	gap: 4px;
}

.log-entries {
	max-height: 500px;
	overflow-y: auto;
	font-family: 'SF Mono', Monaco, 'Cascadia Code', Consolas, monospace;
	font-size: 12px;
	background: #1e1e1e;
	color: #d4d4d4;
}
.log-entry {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	padding: 8px 12px;
	border-bottom: 1px solid #2d2d2d;
}
.log-entry:last-child {
	border-bottom: none;
}
.log-time {
	color: #6b7280;
	white-space: nowrap;
	flex-shrink: 0;
}
.log-level {
	flex-shrink: 0;
	width: 16px;
	text-align: center;
}
.log-message {
	flex: 1;
	word-break: break-word;
}
.log-level-error .log-message {
	color: #f87171;
}
.log-level-warning .log-message {
	color: #fbbf24;
}
.log-context {
	margin-top: 4px;
}
.log-context summary {
	cursor: pointer;
	color: #60a5fa;
	font-size: 11px;
}
.log-context pre {
	margin: 6px 0 0;
	padding: 8px;
	background: #2d2d2d;
	border-radius: 4px;
	font-size: 11px;
	color: #9ca3af;
	overflow-x: auto;
}

/* Log Legend */
.log-legend {
	display: flex;
	align-items: center;
	gap: 16px;
	padding: 10px 16px;
	background: #f1f5f9;
	border-bottom: 1px solid #e2e8f0;
	font-size: 12px;
	flex-wrap: wrap;
}
.legend-title {
	font-weight: 600;
	color: #475569;
}
.legend-item {
	display: flex;
	align-items: center;
	gap: 5px;
	color: #64748b;
}
.legend-item i {
	font-size: 11px;
}
.legend-info i { color: #3b82f6; }
.legend-warning i { color: #f59e0b; }
.legend-error i { color: #ef4444; }
.legend-debug i { color: #6b7280; }

.log-empty {
	padding: 40px;
	text-align: center;
	color: #6b7280;
	background: #1e1e1e;
}
.log-empty i {
	font-size: 32px;
	margin-bottom: 12px;
	color: #3b82f6;
}
.log-empty p {
	margin: 0;
}

/* Placeholder */
.tracksies-log-placeholder {
	padding: 60px 20px;
	text-align: center;
	background: #f9fafb;
	border: 1px dashed #d1d5db;
	border-radius: 8px;
	color: #6b7280;
}
.tracksies-log-placeholder i {
	font-size: 40px;
	margin-bottom: 16px;
	color: #9ca3af;
}
.tracksies-log-placeholder p {
	margin: 0;
}
</style>

<script>
jQuery(document).ready(function($) {
	var debugNonce = '<?php echo esc_js( wp_create_nonce( 'tracksies_admin' ) ); ?>';

	// Toggle debug for a plugin.
	$('.tracksies-debug-toggle').on('change', function() {
		var $toggle = $(this);
		var plugin = $toggle.data('plugin');
		var enabled = $toggle.is(':checked') ? 1 : 0;
		var $card = $toggle.closest('.tracksies-debug-plugin-card');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_toggle_debug',
				nonce: debugNonce,
				plugin: plugin,
				enabled: enabled
			},
			success: function(response) {
				if (response.success) {
					// Reload page to update UI.
					window.location.href = window.location.href.split('?')[0] + '?page=tracksies-settings&tab=debug&plugin=' + plugin + '&_wpnonce=<?php echo esc_js( wp_create_nonce( 'tracksies_debug_view' ) ); ?>';
				} else {
					$toggle.prop('checked', !enabled);
					alert(response.data || 'Error toggling debug.');
				}
			},
			error: function() {
				$toggle.prop('checked', !enabled);
				alert('Error toggling debug.');
			}
		});
	});

	// Refresh log.
	$('.tracksies-refresh-log').on('click', function() {
		var plugin = $(this).data('plugin');
		var $container = $('#log-entries-' + plugin);
		var $btn = $(this);

		$btn.prop('disabled', true);
		$btn.find('i').addClass('fa-spin');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_debug_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success) {
					$container.html(response.data.html);
				}
				$btn.prop('disabled', false);
				$btn.find('i').removeClass('fa-spin');
			},
			error: function() {
				$btn.prop('disabled', false);
				$btn.find('i').removeClass('fa-spin');
			}
		});
	});

	// Copy log (raw).
	$('.tracksies-copy-log').on('click', function() {
		var plugin = $(this).data('plugin');
		var $btn = $(this);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_raw_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success && response.data.log) {
					navigator.clipboard.writeText(response.data.log).then(function() {
						var originalHtml = $btn.html();
						$btn.html('<i class="fa-solid fa-check"></i> <?php echo esc_js( __( 'Copied!', 'trustie' ) ); ?>');
						setTimeout(function() {
							$btn.html(originalHtml);
						}, 2000);
					});
				}
			}
		});
	});

	// Copy for Support - formatted with system info.
	$('.tracksies-copy-support').on('click', function() {
		var plugin = $(this).data('plugin');
		var $btn = $(this);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_support_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success && response.data.log) {
					navigator.clipboard.writeText(response.data.log).then(function() {
						var originalHtml = $btn.html();
						$btn.html('<i class="fa-solid fa-check"></i> <?php echo esc_js( __( 'Copied!', 'trustie' ) ); ?>');
						setTimeout(function() {
							$btn.html(originalHtml);
						}, 2000);
					});
				}
			}
		});
	});

	// Clear log.
	$('.tracksies-clear-log').on('click', function() {
		if (!confirm('<?php echo esc_js( __( 'Clear all log entries?', 'trustie' ) ); ?>')) {
			return;
		}

		var plugin = $(this).data('plugin');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_clear_debug_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success) {
					window.location.reload();
				}
			}
		});
	});
});
</script>
