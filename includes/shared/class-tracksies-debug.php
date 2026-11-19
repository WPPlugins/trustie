<?php
/**
 * Per-plugin debug logging system.
 *
 * Human-readable logs with automatic cleanup when disabled.
 *
 * @package Tracksies
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_DEBUG_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_DEBUG_VERSION', '1.4.4' );
define( 'TRACKSIES_DEBUG_LOADED', true ); // Backward compat.

/**
 * Debug logging class.
 */
class Tracksies_Debug {

	/**
	 * Log directory path.
	 *
	 * @var string
	 */
	private static $log_dir = null;

	/**
	 * Maximum log file size in bytes (5MB).
	 */
	const MAX_FILE_SIZE = 5242880;

	/**
	 * Maximum log age in seconds (7 days).
	 */
	const MAX_AGE = 604800;

	/**
	 * Log level constants.
	 */
	const LEVEL_DEBUG   = 'debug';
	const LEVEL_INFO    = 'info';
	const LEVEL_WARNING = 'warning';
	const LEVEL_ERROR   = 'error';

	/**
	 * Get WP_Filesystem instance.
	 *
	 * @return WP_Filesystem_Base|false
	 */
	private static function get_filesystem() {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}
		return $wp_filesystem;
	}

	/**
	 * Level colors for display.
	 *
	 * @var array
	 */
	private static $level_styles = array(
		'debug'   => array( 'icon' => 'fa-bug', 'color' => '#6b7280' ),
		'info'    => array( 'icon' => 'fa-info-circle', 'color' => '#3b82f6' ),
		'warning' => array( 'icon' => 'fa-exclamation-triangle', 'color' => '#f59e0b' ),
		'error'   => array( 'icon' => 'fa-times-circle', 'color' => '#ef4444' ),
	);

	/**
	 * Get the log directory path.
	 *
	 * @return string
	 */
	public static function get_log_dir() {
		if ( null === self::$log_dir ) {
			$upload_dir    = wp_upload_dir();
			self::$log_dir = trailingslashit( $upload_dir['basedir'] ) . 'tracksies-logs';
		}
		return self::$log_dir;
	}

	/**
	 * Get log file path for a plugin.
	 *
	 * @param string $plugin Plugin slug (e.g., 'woo', 'trustie', 'packsie').
	 * @return string
	 */
	public static function get_log_file( $plugin ) {
		$plugin = sanitize_file_name( $plugin );
		return self::get_log_dir() . '/tracksies-' . $plugin . '.log';
	}

	/**
	 * Check if debug is enabled for a plugin.
	 *
	 * @param string $plugin Plugin slug.
	 * @return bool
	 */
	public static function is_enabled( $plugin ) {
		$option = get_option( 'tracksies_debug', array() );
		return ! empty( $option[ $plugin ] );
	}

	/**
	 * Enable debug for a plugin.
	 *
	 * @param string $plugin Plugin slug.
	 */
	public static function enable( $plugin ) {
		$option             = get_option( 'tracksies_debug', array() );
		$option[ $plugin ]  = true;
		update_option( 'tracksies_debug', $option );

		// Create log directory if needed.
		self::ensure_log_dir();

		// Log that debug was enabled.
		self::log( $plugin, self::LEVEL_INFO, 'Debug logging enabled' );
	}

	/**
	 * Disable debug for a plugin and clean up log file.
	 *
	 * @param string $plugin Plugin slug.
	 */
	public static function disable( $plugin ) {
		$option = get_option( 'tracksies_debug', array() );
		unset( $option[ $plugin ] );
		update_option( 'tracksies_debug', $option );

		// Delete log file + rotation backup to clean up. Without removing
		// the .old companion the dir can never go empty, so cleanup_empty_dir
		// would always leave a leftover folder behind for sites that have
		// hit the 5MB / 7-day rotation threshold.
		$log_file   = self::get_log_file( $plugin );
		$filesystem = self::get_filesystem();
		if ( $filesystem ) {
			if ( $filesystem->exists( $log_file ) ) {
				$filesystem->delete( $log_file );
			}
			if ( $filesystem->exists( $log_file . '.old' ) ) {
				$filesystem->delete( $log_file . '.old' );
			}
		}

		// If no more logs, remove directory.
		self::cleanup_empty_dir();
	}

	/**
	 * Ensure log directory exists with security files.
	 */
	private static function ensure_log_dir() {
		$dir = self::get_log_dir();

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$filesystem = self::get_filesystem();
		if ( ! $filesystem ) {
			return;
		}

		// Add .htaccess to prevent direct access (Apache).
		// SECURITY 2026-05-15: Old content was just "deny from all" — Apache 2.2
		// syntax. Apache 2.4 without mod_access_compat ignores that and the log
		// files become world-readable. New content uses both syntaxes for cross-
		// version compatibility AND adds a FilesMatch belt-and-braces rule.
		$desired_htaccess = "# Tracksies log directory - deny all direct access.\n"
			. "<IfModule mod_authz_core.c>\n"
			. "\tRequire all denied\n"
			. "</IfModule>\n"
			. "<IfModule !mod_authz_core.c>\n"
			. "\tOrder allow,deny\n"
			. "\tDeny from all\n"
			. "</IfModule>\n"
			. "<FilesMatch \"\\.(log|txt|html?|sql|json|xml)$\">\n"
			. "\t<IfModule mod_authz_core.c>\n"
			. "\t\tRequire all denied\n"
			. "\t</IfModule>\n"
			. "\t<IfModule !mod_authz_core.c>\n"
			. "\t\tOrder allow,deny\n"
			. "\t\tDeny from all\n"
			. "</IfModule>\n"
			. "</FilesMatch>\n";
		$htaccess = $dir . '/.htaccess';
		// Always write (idempotent string compare avoids disk I/O when content matches).
		// Upgrades existing installs that wrote the old single-line content.
		$existing = $filesystem->exists( $htaccess ) ? $filesystem->get_contents( $htaccess ) : '';
		if ( $existing !== $desired_htaccess ) {
			$filesystem->put_contents( $htaccess, $desired_htaccess, FS_CHMOD_FILE );
		}

		// Add web.config for IIS — .htaccess is Apache-only, so IIS needs
		// its own rule to refuse direct requests for .log files.
		$webconfig = $dir . '/web.config';
		if ( ! $filesystem->exists( $webconfig ) ) {
			$webconfig_xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n";
			$filesystem->put_contents( $webconfig, $webconfig_xml, FS_CHMOD_FILE );
		}

		// Add index.php — prevents directory listing if the server ignores
		// .htaccess (e.g. nginx). Logs on nginx are still reachable by direct
		// filename; the log contents are redacted of free-text PII so the
		// residual exposure is customer IDs + status transitions. Nginx
		// hosts should add a location block for wp-content/uploads/
		// tracksies-logs/ in their site config — noted in the admin Debug tab.
		$index = $dir . '/index.php';
		if ( ! $filesystem->exists( $index ) ) {
			$filesystem->put_contents( $index, '<?php // Silence is golden', FS_CHMOD_FILE );
		}
	}

	/**
	 * Clean up empty log directory.
	 */
	private static function cleanup_empty_dir() {
		$dir = self::get_log_dir();
		if ( ! file_exists( $dir ) ) {
			return;
		}

		// Only remove the dir if no plugin still has logs (current OR rotated).
		// Without checking .log.old too, a rotation-backup leftover would
		// silently block rmdir while leaving the security/index files behind.
		$log_files = array_merge(
			glob( $dir . '/*.log' ) ?: array(),
			glob( $dir . '/*.log.old' ) ?: array()
		);
		if ( ! empty( $log_files ) ) {
			return;
		}

		$filesystem = self::get_filesystem();
		if ( ! $filesystem ) {
			return;
		}

		// Remove all files seeded by ensure_log_dir before rmdir. web.config
		// was added in def56732 for IIS hardening; keep this list in sync with
		// ensure_log_dir() above so rmdir doesn't fail with a stale companion.
		foreach ( array( '.htaccess', 'index.php', 'web.config' ) as $file ) {
			$path = $dir . '/' . $file;
			if ( $filesystem->exists( $path ) ) {
				$filesystem->delete( $path );
			}
		}
		$filesystem->rmdir( $dir );
	}

	/**
	 * Write a log entry.
	 *
	 * @param string $plugin  Plugin slug.
	 * @param string $level   Log level (debug, info, warning, error).
	 * @param string $message Human-readable message.
	 * @param array  $context Optional context data.
	 */
	public static function log( $plugin, $level, $message, $context = array() ) {
		// Only log if debug is enabled for this plugin.
		if ( ! self::is_enabled( $plugin ) ) {
			return;
		}

		// Ensure directory exists.
		self::ensure_log_dir();

		$log_file = self::get_log_file( $plugin );

		// Rotate if needed.
		self::maybe_rotate( $log_file );

		// Format timestamp.
		$timestamp = current_time( 'Y-m-d H:i:s' );

		// Format level.
		$level = strtoupper( $level );

		// Build log line.
		$line = sprintf(
			"[%s] [%s] %s",
			$timestamp,
			$level,
			$message
		);

		// Add context if present.
		if ( ! empty( $context ) ) {
			$line .= ' | ' . wp_json_encode( $context, JSON_UNESCAPED_SLASHES );
		}

		$line .= "\n";

		// Write to file — append to existing content.
		$filesystem = self::get_filesystem();
		if ( $filesystem ) {
			$existing = $filesystem->exists( $log_file ) ? $filesystem->get_contents( $log_file ) : '';
			$filesystem->put_contents( $log_file, $existing . $line, FS_CHMOD_FILE );
		}
	}

	/**
	 * Rotate log file if too large or too old.
	 *
	 * @param string $log_file Log file path.
	 */
	private static function maybe_rotate( $log_file ) {
		if ( ! file_exists( $log_file ) ) {
			return;
		}

		$size = filesize( $log_file );
		$age  = time() - filemtime( $log_file );

		// Rotate if over 5MB or older than 7 days.
		if ( $size > self::MAX_FILE_SIZE || $age > self::MAX_AGE ) {
			$filesystem = self::get_filesystem();
			if ( $filesystem ) {
				// Keep one backup.
				$backup = $log_file . '.old';
				if ( $filesystem->exists( $backup ) ) {
					$filesystem->delete( $backup );
				}
				$filesystem->move( $log_file, $backup );
			}
		}
	}

	/**
	 * Get log contents for display.
	 *
	 * @param string $plugin    Plugin slug.
	 * @param int    $max_lines Maximum lines to return.
	 * @return array Array of parsed log entries.
	 */
	public static function get_log_entries( $plugin, $max_lines = 200 ) {
		$log_file = self::get_log_file( $plugin );

		if ( ! file_exists( $log_file ) ) {
			return array();
		}

		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return array();
		}
		$content = $wp_filesystem->get_contents( $log_file );
		if ( false === $content ) {
			return array();
		}
		$lines = explode( "\n", trim( $content ) );

		// Get last N lines (most recent first).
		$lines = array_slice( $lines, -$max_lines );
		$lines = array_reverse( $lines );

		$entries = array();
		foreach ( $lines as $line ) {
			if ( empty( trim( $line ) ) ) {
				continue;
			}

			// Parse log line.
			if ( preg_match( '/^\[([^\]]+)\] \[([^\]]+)\] (.*)$/', $line, $matches ) ) {
				$message = $matches[3];
				$context = null;

				// Check for context JSON.
				if ( strpos( $message, ' | ' ) !== false ) {
					$parts   = explode( ' | ', $message, 2 );
					$message = $parts[0];
					$context = isset( $parts[1] ) ? json_decode( $parts[1], true ) : null;
				}

				$entries[] = array(
					'timestamp' => $matches[1],
					'level'     => strtolower( $matches[2] ),
					'message'   => $message,
					'context'   => $context,
				);
			} else {
				// Unparseable line, show as-is.
				$entries[] = array(
					'timestamp' => '',
					'level'     => 'info',
					'message'   => $line,
					'context'   => null,
				);
			}
		}

		return $entries;
	}

	/**
	 * Get log file size.
	 *
	 * @param string $plugin Plugin slug.
	 * @return int File size in bytes, 0 if not exists.
	 */
	public static function get_log_size( $plugin ) {
		$log_file = self::get_log_file( $plugin );
		return file_exists( $log_file ) ? filesize( $log_file ) : 0;
	}

	/**
	 * Get raw log content for download/copy.
	 *
	 * @param string $plugin Plugin slug.
	 * @return string
	 */
	public static function get_raw_log( $plugin ) {
		$log_file = self::get_log_file( $plugin );
		if ( ! file_exists( $log_file ) ) {
			return '';
		}
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return '';
		}
		return $wp_filesystem->get_contents( $log_file );
	}

	/**
	 * Clear log file.
	 *
	 * @param string $plugin Plugin slug.
	 */
	public static function clear_log( $plugin ) {
		$log_file   = self::get_log_file( $plugin );
		$filesystem = self::get_filesystem();
		if ( $filesystem && $filesystem->exists( $log_file ) ) {
			$filesystem->put_contents( $log_file, '', FS_CHMOD_FILE );
		}
		self::log( $plugin, self::LEVEL_INFO, 'Log cleared' );
	}

	/**
	 * Get available plugins for debug.
	 *
	 * @return array
	 */
	public static function get_available_plugins() {
		$plugins = array();

		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$plugins['woo'] = array(
				'label' => __( 'Tracksies HQ', 'tracksies' ),
				'icon'  => 'fa-cart-shopping',
				'color' => '#3E7CB1',
			);
		}

		if ( defined( 'TRUSTIE_PRO_VERSION' ) || defined( 'TRUSTIE_VERSION' ) ) {
			$plugins['trustie'] = array(
				'label' => __( 'Trustie', 'tracksies' ),
				'icon'  => 'fa-star',
				'color' => '#F4AF30',
			);
		}

		if ( defined( 'TRACKSIES_PACKSIE_VERSION' ) ) {
			$plugins['packsie'] = array(
				'label' => __( 'Packsie', 'tracksies' ),
				'icon'  => 'fa-gift',
				'color' => '#deb6d8',
			);
		}

		if ( defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$plugins['squizzie'] = array(
				'label' => __( 'Squizzie', 'tracksies' ),
				'icon'  => 'fa-chart-pie',
				'color' => '#BB528A',
			);
		}

		if ( defined( 'TRACKSIES_PIPESIE_VERSION' ) ) {
			$plugins['pipesie'] = array(
				'label' => __( 'Pipesie', 'tracksies' ),
				'icon'  => 'fa-flag',
				'color' => '#7EB77F',
			);
		}

		if ( defined( 'TRACKSIES_PERKIE_VERSION' ) ) {
			$plugins['perkie'] = array(
				'label' => __( 'Perkie', 'tracksies' ),
				'icon'  => 'fa-heart',
				'color' => '#E7722F',
			);
		}

		if ( defined( 'HELPIE_VERSION' ) ) {
			$plugins['helpie'] = array(
				'label' => __( 'Helpie', 'tracksies' ),
				'icon'  => 'fa-message',
				'color' => '#2AA9A9',
			);
		}

		if ( defined( 'FETCHIE_VERSION' ) ) {
			$plugins['fetchie'] = array(
				'label' => __( 'Fetchie', 'tracksies' ),
				'icon'  => 'fa-magnifying-glass',
				'color' => '#5B6ABF',
			);
		}

		return $plugins;
	}

	/**
	 * Get level style (icon and color).
	 *
	 * @param string $level Log level.
	 * @return array
	 */
	public static function get_level_style( $level ) {
		return self::$level_styles[ $level ] ?? self::$level_styles['info'];
	}

	// =========================================================================
	// Convenience logging methods
	// =========================================================================

	/**
	 * Log a debug message.
	 *
	 * @param string $plugin  Plugin slug.
	 * @param string $message Message.
	 * @param array  $context Context data.
	 */
	public static function debug( $plugin, $message, $context = array() ) {
		self::log( $plugin, self::LEVEL_DEBUG, $message, $context );
	}

	/**
	 * Log an info message.
	 *
	 * @param string $plugin  Plugin slug.
	 * @param string $message Message.
	 * @param array  $context Context data.
	 */
	public static function info( $plugin, $message, $context = array() ) {
		self::log( $plugin, self::LEVEL_INFO, $message, $context );
	}

	/**
	 * Log a warning message.
	 *
	 * @param string $plugin  Plugin slug.
	 * @param string $message Message.
	 * @param array  $context Context data.
	 */
	public static function warning( $plugin, $message, $context = array() ) {
		self::log( $plugin, self::LEVEL_WARNING, $message, $context );
	}

	/**
	 * Log an error message.
	 *
	 * @param string $plugin  Plugin slug.
	 * @param string $message Message.
	 * @param array  $context Context data.
	 */
	public static function error( $plugin, $message, $context = array() ) {
		self::log( $plugin, self::LEVEL_ERROR, $message, $context );
	}
}

// =========================================================================
// Global helper functions
// =========================================================================

if ( ! function_exists( 'tracksies_debug' ) ) {
	/**
	 * Get the Tracksies Debug instance.
	 *
	 * @return string Class name for static calls.
	 */
	function tracksies_debug() {
		return 'Tracksies_Debug';
	}
}

if ( ! function_exists( 'tracksies_log' ) ) {
	/**
	 * Log a message for a plugin.
	 *
	 * @param string $plugin  Plugin slug (woo, trustie, packsie, etc.).
	 * @param string $message Human-readable message.
	 * @param string $level   Log level (debug, info, warning, error).
	 * @param array  $context Optional context data.
	 */
	function tracksies_log( $plugin, $message, $level = 'info', $context = array() ) {
		Tracksies_Debug::log( $plugin, $level, $message, $context );
	}
}
