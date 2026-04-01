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
			<div class="tracksies-debug-plugin-card <?php echo esc_attr( $is_enabled ? 'is-enabled' : '' ); ?>" data-plugin="<?php echo esc_attr( $plugin_key ); ?>">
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
