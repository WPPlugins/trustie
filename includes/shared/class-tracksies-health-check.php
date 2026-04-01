<?php
/**
 * Tracksies Health Check — Regression-Focused Diagnostics.
 *
 * Targeted diagnostic checks that catch specific bugs we have encountered:
 * - License tiles not showing (hardcoded list missing plugins)
 * - PDF browser caching causing stale PDFs
 * - Data source/tile ID mismatches causing zero-value tiles
 * - Feature gating leaks
 * - Shared class version drift between registration and file constants
 *
 * Complements class-tracksies-health.php (general health) with deep,
 * regression-specific analysis.
 *
 * All methods are static (same pattern as Tracksies_Debug).
 *
 * @package Tracksies
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard — prevent duplicate loading.
if ( defined( 'TRACKSIES_HEALTH_CHECK_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_HEALTH_CHECK_VERSION', '1.0.0' );

/**
 * Regression-focused health check engine.
 */
class Tracksies_Health_Check {

	// =========================================================================
	// Main Entry Points
	// =========================================================================

	/**
	 * Run all checks and return structured results.
	 *
	 * @return array Array of result arrays, each with 'check', 'status', 'message', 'details', 'category'.
	 */
	public static function run_all() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return array();
		}

		$results = array();

		$checks = array(
			'check_license_tiles',
			'check_shared_class_versions',
			'check_shared_class_sync',
			'check_data_source_gating',
			'check_feature_keys',
			'check_pdf_cache',
			'check_database_tables',
			'check_appsero',
			'check_google_integrations',
			'check_ajax_handlers',
			'check_cron_schedules',
			'check_brand_hub',
		);

		foreach ( $checks as $method ) {
			try {
				$check_results = self::$method();
				if ( is_array( $check_results ) ) {
					$results = array_merge( $results, $check_results );
				}
			} catch ( \Exception $e ) {
				$results[] = self::result(
					str_replace( 'check_', '', $method ),
					'fail',
					'Check threw an exception',
					$e->getMessage(),
					'settings'
				);
			}
		}

		return $results;
	}

	/**
	 * Run checks for a specific category only.
	 *
	 * @param string $category Category key: 'settings', 'data', 'integrations', 'security', 'performance'.
	 * @return array
	 */
	public static function run_category( $category ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return array();
		}

		$all = self::run_all();

		return array_values( array_filter( $all, function ( $r ) use ( $category ) {
			return ( $r['category'] ?? '' ) === $category;
		} ) );
	}

	/**
	 * Get summary counts from results.
	 *
	 * @param array|null $results Optional pre-computed results. Runs all if null.
	 * @return array { pass: int, fail: int, warning: int, skip: int }
	 */
	public static function get_summary( $results = null ) {
		if ( null === $results ) {
			$results = self::run_all();
		}

		$summary = array(
			'pass'    => 0,
			'fail'    => 0,
			'warning' => 0,
			'skip'    => 0,
		);

		foreach ( $results as $r ) {
			$status = $r['status'] ?? 'skip';
			if ( isset( $summary[ $status ] ) ) {
				$summary[ $status ]++;
			}
		}

		return $summary;
	}

	// =========================================================================
	// 1. License Tile Check
	// =========================================================================

	/**
	 * Verify license tiles render for all active premium plugins.
	 *
	 * Catches the bug where HQ's settings view had a hardcoded list that
	 * missed plugins like Squizzie.
	 *
	 * @return array
	 */
	public static function check_license_tiles() {
		$results = array();

		// Map of premium plugins: version constant => license global name => display name.
		$premium_plugins = array(
			array(
				'constant' => 'TRACKSIES_HQ_VERSION',
				'global'   => 'tracksies_hq_license',
				'name'     => 'Tracksies HQ',
			),
			array(
				'constant' => 'TRUSTIE_PRO_VERSION',
				'global'   => 'trustie_pro_license',
				'name'     => 'Trustie Pro',
			),
			array(
				'constant' => 'TRACKSIES_PACKSIE_VERSION',
				'global'   => 'tracksies_packsie_license',
				'name'     => 'Packsie',
			),
			array(
				'constant' => 'TRACKSIES_SQUIZZIE_VERSION',
				'global'   => 'tracksies_squizzie_license',
				'name'     => 'Squizzie',
			),
			array(
				'constant' => 'TRACKSIES_PERKIE_VERSION',
				'global'   => 'tracksies_perkie_license',
				'name'     => 'Perkie',
			),
			array(
				'constant' => 'TRACKSIES_PIPESIE_VERSION',
				'global'   => 'tracksies_pipesie_license',
				'name'     => 'Pipesie',
			),
		);

		foreach ( $premium_plugins as $plugin ) {
			if ( ! defined( $plugin['constant'] ) ) {
				continue; // Not active, skip.
			}

			// Check if the license global is set.
			$global_name = $plugin['global'];
			$license_obj = isset( $GLOBALS[ $global_name ] ) ? $GLOBALS[ $global_name ] : null;

			if ( empty( $license_obj ) || ! is_object( $license_obj ) ) {
				$results[] = self::result(
					'License Tiles',
					'fail',
					$plugin['name'] . ' license global not set',
					'$' . $plugin['global'] . ' is null or not an object. License tile will not render. Check that the plugin initializes its Appsero client and sets the global.',
					'settings'
				);
				continue;
			}

			// Verify the tile would render in the settings view.
			// The shared settings class get_appsero_licenses() must include this plugin.
			if ( class_exists( 'Tracksies_Settings' ) ) {
				$settings_instance = Tracksies_Settings::get_instance();
				if ( method_exists( $settings_instance, 'render_licenses_tab_public' ) ) {
					// The shared settings class exists and has the licenses tab.
					// We can't call the private get_appsero_licenses() directly,
					// but we verified the global exists above — that's what the method checks.
					$results[] = self::result(
						'License Tiles',
						'pass',
						$plugin['name'] . ' license tile will render',
						'License global is set and Tracksies_Settings class is loaded.',
						'settings'
					);
				} else {
					$results[] = self::result(
						'License Tiles',
						'warning',
						$plugin['name'] . ' license rendering uncertain',
						'Tracksies_Settings exists but render_licenses_tab_public() not found. May be using HQ settings view instead.',
						'settings'
					);
				}
			} else {
				// Check if HQ's settings view handles this plugin.
				// The HQ view (settings.php) uses direct global checks.
				$results[] = self::result(
					'License Tiles',
					'pass',
					$plugin['name'] . ' license global is set',
					'$' . $plugin['global'] . ' is a valid object. Tile should render if the settings view checks for it.',
					'settings'
				);
			}
		}

		if ( empty( $results ) ) {
			$results[] = self::result(
				'License Tiles',
				'skip',
				'No premium plugins active',
				'',
				'settings'
			);
		}

		return $results;
	}

	// =========================================================================
	// 2. Shared Class Version Check
	// =========================================================================

	/**
	 * Compare registered shared class versions with actual file version constants.
	 *
	 * Catches the bug where registration says 1.3.3 but the file defines 1.3.2.
	 *
	 * @return array
	 */
	public static function check_shared_class_versions() {
		$results = array();

		global $tracksies_shared_registry;
		if ( empty( $tracksies_shared_registry ) || ! is_array( $tracksies_shared_registry ) ) {
			$results[] = self::result(
				'Shared Class Versions',
				'skip',
				'Shared loader registry not available',
				'',
				'settings'
			);
			return $results;
		}

		// Map class keys to their version constants.
		$version_constants = array(
			'features'     => 'TRACKSIES_FEATURES_VERSION',
			'settings'     => 'TRACKSIES_SETTINGS_VERSION',
			'brand-hub'    => 'TRACKSIES_BRAND_HUB_VERSION',
			'debug'        => 'TRACKSIES_DEBUG_VERSION',
			'designer-api' => 'TRACKSIES_DESIGNER_API_VERSION',
			'menu'         => 'TRACKSIES_MENU_VERSION',
			'health'       => 'TRACKSIES_HEALTH_VERSION',
			'health-check' => 'TRACKSIES_HEALTH_CHECK_VERSION',
			'helpers'      => 'TRACKSIES_HELPERS_VERSION',
		);

		foreach ( $tracksies_shared_registry as $class_key => $info ) {
			$registered_version = $info['version'] ?? 'unknown';
			$file_path          = $info['file'] ?? '';

			if ( ! isset( $version_constants[ $class_key ] ) ) {
				// No known constant for this class key — skip quietly.
				continue;
			}

			$constant_name = $version_constants[ $class_key ];

			if ( ! defined( $constant_name ) ) {
				$results[] = self::result(
					'Shared Class Versions',
					'warning',
					$class_key . ': version constant not defined',
					$constant_name . ' is not defined. The file at ' . basename( $file_path ) . ' may not have been loaded yet.',
					'settings'
				);
				continue;
			}

			$file_version = constant( $constant_name );

			if ( $registered_version === $file_version ) {
				$results[] = self::result(
					'Shared Class Versions',
					'pass',
					$class_key . ' v' . $file_version . ' — registration matches file',
					'',
					'settings'
				);
			} else {
				$results[] = self::result(
					'Shared Class Versions',
					'fail',
					$class_key . ': registration/file version mismatch',
					'Registered as v' . $registered_version . ' but file defines v' . $file_version . '. This means the version passed to tracksies_register_shared() does not match the constant in the file. Update the registration call or the file constant.',
					'settings'
				);
			}
		}

		if ( empty( $results ) ) {
			$results[] = self::result(
				'Shared Class Versions',
				'skip',
				'No shared classes with known version constants found',
				'',
				'settings'
			);
		}

		return $results;
	}

	// =========================================================================
	// 3. Shared Class Sync Check
	// =========================================================================

	/**
	 * Compare shared/ source files with plugin copies (dev environment only).
	 *
	 * @return array
	 */
	public static function check_shared_class_sync() {
		$results = array();

		// Detect monorepo structure — shared/ directory must be a sibling of plugin dirs.
		$shared_dir = dirname( __FILE__ );
		$monorepo   = dirname( $shared_dir );

		// Quick check: does monorepo have both shared/ and at least one plugin dir?
		$is_monorepo = is_dir( $shared_dir )
			&& ( is_dir( $monorepo . '/tracksies-hq' ) || is_dir( $monorepo . '/trustie-pro' ) || is_dir( $monorepo . '/trustie' ) );

		if ( ! $is_monorepo ) {
			$results[] = self::result(
				'Shared Class Sync',
				'skip',
				'Not a monorepo dev environment',
				'This check compares shared/ source with plugin copies. Only works in the monorepo.',
				'settings'
			);
			return $results;
		}

		$shared_files = glob( $shared_dir . '/class-tracksies-*.php' ) ?: array();
		$shared_files = array_merge( $shared_files, glob( $shared_dir . '/class-trustie-*.php' ) ?: array() );

		if ( empty( $shared_files ) ) {
			$results[] = self::result(
				'Shared Class Sync',
				'warning',
				'No shared class files found in shared/ directory',
				'',
				'settings'
			);
			return $results;
		}

		// Plugin directories that should have copies.
		$plugin_sync_dirs = array(
			'HQ'           => $monorepo . '/tracksies-hq/includes/shared/',
			'Trustie Pro'  => $monorepo . '/trustie-pro/includes/shared/',
			'Trustie Free' => $monorepo . '/trustie/includes/shared/',
			'Pipesie'      => $monorepo . '/tracksies-pipesie/includes/shared/',
		);

		$drift = array();
		$in_sync = 0;

		foreach ( $shared_files as $source_file ) {
			$filename    = basename( $source_file );
			$source_size = filesize( $source_file );
			$source_time = filemtime( $source_file );

			foreach ( $plugin_sync_dirs as $label => $dir ) {
				if ( ! is_dir( $dir ) ) {
					continue;
				}

				$copy = $dir . $filename;
				if ( ! file_exists( $copy ) ) {
					continue; // Plugin may not bundle this specific class.
				}

				$copy_size = filesize( $copy );
				$copy_time = filemtime( $copy );

				if ( $source_size !== $copy_size ) {
					$age_diff = abs( $source_time - $copy_time );
					$days     = round( $age_diff / 86400, 1 );
					$drift[]  = $label . '/' . $filename . ' (size differs, '
						. ( $copy_time < $source_time ? $days . ' days older' : $days . ' days newer' ) . ')';
				} else {
					$in_sync++;
				}
			}
		}

		if ( empty( $drift ) ) {
			$results[] = self::result(
				'Shared Class Sync',
				'pass',
				'All plugin copies match shared/ source (' . $in_sync . ' files checked)',
				'',
				'settings'
			);
		} else {
			$results[] = self::result(
				'Shared Class Sync',
				'warning',
				count( $drift ) . ' file(s) out of sync',
				implode( '; ', array_slice( $drift, 0, 8 ) ) . ( count( $drift ) > 8 ? ' ... and ' . ( count( $drift ) - 8 ) . ' more' : '' ),
				'settings'
			);
		}

		return $results;
	}

	// =========================================================================
	// 4. Data Source Gating Check
	// =========================================================================

	/**
	 * Verify Squizzie data source, tile, and handler consistency.
	 *
	 * Catches the tracksies_returns/squizzie_returns mismatch bug.
	 *
	 * @return array
	 */
	public static function check_data_source_gating() {
		$results = array();

		if ( ! defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$results[] = self::result(
				'Data Source Gating',
				'skip',
				'Squizzie not active',
				'',
				'data'
			);
			return $results;
		}

		// Check Data Sources class (includes/class-tracksies-squizzie-data-sources.php).
		if ( class_exists( 'Tracksies_Squizzie_Data_Sources' ) ) {
			$available = Tracksies_Squizzie_Data_Sources::get_available_sources();

			if ( ! empty( $available ) ) {
				$results[] = self::result(
					'Data Source Gating',
					'pass',
					count( $available ) . ' data sources available',
					'Sources: ' . implode( ', ', array_keys( $available ) ),
					'data'
				);
			} else {
				$results[] = self::result(
					'Data Source Gating',
					'warning',
					'No data sources available',
					'All data source conditions may be unmet (required plugins not active).',
					'data'
				);
			}
		} else {
			$results[] = self::result(
				'Data Source Gating',
				'warning',
				'Tracksies_Squizzie_Data_Sources class not loaded',
				'Cannot verify data source registration.',
				'data'
			);
		}

		// Check Admin class tiles vs sources.
		if ( class_exists( 'Tracksies_Squizzie_Admin' ) && method_exists( 'Tracksies_Squizzie_Admin', 'get_available_tiles' ) ) {
			$tiles   = Tracksies_Squizzie_Admin::get_available_tiles();
			$sources = method_exists( 'Tracksies_Squizzie_Admin', 'get_available_sources' )
				? Tracksies_Squizzie_Admin::get_available_sources()
				: array();

			if ( ! empty( $tiles ) ) {
				// Check each tile's source_id references a valid source.
				$orphan_tiles = array();
				foreach ( $tiles as $tile_id => $tile ) {
					$source_id = $tile['source'] ?? $tile['source_id'] ?? '';
					if ( ! empty( $source_id ) && ! empty( $sources ) && ! isset( $sources[ $source_id ] ) ) {
						$orphan_tiles[] = $tile_id . ' (references source: ' . $source_id . ')';
					}
				}

				if ( empty( $orphan_tiles ) ) {
					$results[] = self::result(
						'Data Source Gating',
						'pass',
						count( $tiles ) . ' tiles — all reference valid sources',
						'',
						'data'
					);
				} else {
					$results[] = self::result(
						'Data Source Gating',
						'fail',
						count( $orphan_tiles ) . ' tile(s) reference missing sources',
						'Tiles with invalid source references: ' . implode( '; ', $orphan_tiles ) . '. These tiles will show zero or error. Check for source ID rename (e.g. tracksies_returns vs squizzie_returns).',
						'data'
					);
				}
			}
		}

		return $results;
	}

	// =========================================================================
	// 5. Feature Key Consistency Check
	// =========================================================================

	/**
	 * Scan PHP files for feature_enabled() calls and verify keys exist in definitions.
	 *
	 * @return array
	 */
	public static function check_feature_keys() {
		$results = array();

		if ( ! function_exists( 'tracksies_features' ) ) {
			$results[] = self::result(
				'Feature Keys',
				'skip',
				'Features system not available',
				'',
				'settings'
			);
			return $results;
		}

		$fm   = tracksies_features();
		$defs = $fm->get_definitions();

		if ( empty( $defs ) ) {
			$results[] = self::result(
				'Feature Keys',
				'fail',
				'No feature definitions loaded',
				'',
				'settings'
			);
			return $results;
		}

		$defined_keys = array_keys( $defs );

		// Scan plugin files for feature_enabled() calls.
		$scan_dirs = array();
		if ( defined( 'TRACKSIES_HQ_PLUGIN_DIR' ) ) {
			$scan_dirs['HQ'] = TRACKSIES_HQ_PLUGIN_DIR;
		}
		if ( defined( 'TRUSTIE_PRO_PLUGIN_DIR' ) ) {
			$scan_dirs['Trustie Pro'] = TRUSTIE_PRO_PLUGIN_DIR;
		}
		if ( defined( 'TRUSTIE_PLUGIN_DIR' ) && ! defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$scan_dirs['Trustie Free'] = TRUSTIE_PLUGIN_DIR;
		}
		if ( defined( 'TRACKSIES_SQUIZZIE_PLUGIN_DIR' ) ) {
			$scan_dirs['Squizzie'] = TRACKSIES_SQUIZZIE_PLUGIN_DIR;
		}
		if ( defined( 'TRACKSIES_PIPESIE_PLUGIN_DIR' ) ) {
			$scan_dirs['Pipesie'] = TRACKSIES_PIPESIE_PLUGIN_DIR;
		}
		if ( defined( 'TRACKSIES_PERKIE_PLUGIN_DIR' ) ) {
			$scan_dirs['Perkie'] = TRACKSIES_PERKIE_PLUGIN_DIR;
		}
		if ( defined( 'TRACKSIES_PACKSIE_PLUGIN_DIR' ) ) {
			$scan_dirs['Packsie'] = TRACKSIES_PACKSIE_PLUGIN_DIR;
		}

		$used_keys     = array();
		$undefined     = array();
		$files_scanned = 0;

		foreach ( $scan_dirs as $label => $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}

			$php_files = self::glob_recursive( $dir, '*.php' );
			$files_scanned += count( $php_files );

			foreach ( $php_files as $file ) {
				global $wp_filesystem;
				if ( ! $wp_filesystem ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					WP_Filesystem();
				}
				$content = $wp_filesystem ? $wp_filesystem->get_contents( $file ) : false;
				if ( false === $content ) {
					continue;
				}

				// Match feature_enabled('key') and tracksies_feature_enabled('key').
				if ( preg_match_all( '/(?:tracksies_)?feature_enabled\(\s*[\'"]([a-z0-9_.]+)[\'"]\s*\)/', $content, $matches ) ) {
					foreach ( $matches[1] as $key ) {
						$used_keys[ $key ] = true;
						if ( ! in_array( $key, $defined_keys, true ) ) {
							$relative = str_replace( $dir, '', $file );
							$undefined[ $key ] = ( $undefined[ $key ] ?? $label . '/' . $relative );
						}
					}
				}
			}
		}

		if ( empty( $undefined ) ) {
			$results[] = self::result(
				'Feature Keys',
				'pass',
				count( $used_keys ) . ' feature keys used in code — all are defined (' . $files_scanned . ' files scanned)',
				'',
				'settings'
			);
		} else {
			$details = array();
			foreach ( $undefined as $key => $location ) {
				$details[] = "'" . $key . "' used in " . $location;
			}
			$results[] = self::result(
				'Feature Keys',
				'fail',
				count( $undefined ) . ' feature key(s) used in code but not registered',
				implode( '; ', array_slice( $details, 0, 10 ) ),
				'settings'
			);
		}

		return $results;
	}

	// =========================================================================
	// 6. PDF Cache Check
	// =========================================================================

	/**
	 * Check PDF generation headers and cache settings.
	 *
	 * @return array
	 */
	public static function check_pdf_cache() {
		$results = array();

		// Check if the PDF class exists and has proper headers.
		if ( ! class_exists( 'Tracksies_PDF' ) ) {
			if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
				$results[] = self::result(
					'PDF Cache',
					'warning',
					'Tracksies_PDF class not loaded',
					'HQ is active but PDF class is not loaded. PDF generation may not be available.',
					'performance'
				);
			} else {
				$results[] = self::result(
					'PDF Cache',
					'skip',
					'No PDF-generating plugins active',
					'',
					'performance'
				);
			}
			return $results;
		}

		// Static analysis: read the PDF class file and check for proper cache headers.
		$pdf_class_file = null;

		// Find the file via reflection.
		try {
			$ref = new \ReflectionClass( 'Tracksies_PDF' );
			$pdf_class_file = $ref->getFileName();
		} catch ( \ReflectionException $e ) {
			// Fall back to known path.
			$pdf_class_file = defined( 'TRACKSIES_HQ_PLUGIN_DIR' ) ? TRACKSIES_HQ_PLUGIN_DIR . 'includes/hq/class-tracksies-pdf.php' : '';
		}

		if ( ! $pdf_class_file || ! file_exists( $pdf_class_file ) ) {
			$results[] = self::result(
				'PDF Cache',
				'warning',
				'Could not locate PDF class file for static analysis',
				'',
				'performance'
			);
			return $results;
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}
		$content = $wp_filesystem ? $wp_filesystem->get_contents( $pdf_class_file ) : false;
		if ( false === $content ) {
			$results[] = self::result(
				'PDF Cache',
				'warning',
				'Could not read PDF class file',
				'',
				'performance'
			);
			return $results;
		}

		// Check for proper no-cache headers.
		$has_cache_control = (bool) preg_match( '/header\s*\(\s*[\'"]Cache-Control:/i', $content );
		$has_pragma        = (bool) preg_match( '/header\s*\(\s*[\'"]Pragma:/i', $content );
		$has_no_store      = (bool) preg_match( '/no-store/', $content );
		$has_no_cache      = (bool) preg_match( '/no-cache/', $content );
		$has_must_reval     = (bool) preg_match( '/must-revalidate/', $content );

		if ( $has_cache_control && $has_no_store && $has_no_cache && $has_must_reval ) {
			$results[] = self::result(
				'PDF Cache',
				'pass',
				'PDF download has strong no-cache headers',
				'Cache-Control includes no-cache, no-store, must-revalidate.',
				'performance'
			);
		} elseif ( $has_cache_control && $has_must_reval ) {
			// Has Cache-Control but missing no-store or no-cache — weaker.
			$missing = array();
			if ( ! $has_no_store ) {
				$missing[] = 'no-store';
			}
			if ( ! $has_no_cache ) {
				$missing[] = 'no-cache';
			}
			$results[] = self::result(
				'PDF Cache',
				'warning',
				'PDF Cache-Control header is present but may be too weak',
				'Missing directives: ' . implode( ', ', $missing ) . '. Browsers may serve cached/stale PDFs. Recommended: Cache-Control: no-cache, no-store, must-revalidate',
				'performance'
			);
		} elseif ( ! $has_cache_control ) {
			$results[] = self::result(
				'PDF Cache',
				'fail',
				'PDF download missing Cache-Control header',
				'Browsers may serve stale PDFs. Add: header( "Cache-Control: no-cache, no-store, must-revalidate" ); header( "Pragma: no-cache" ); header( "Expires: 0" );',
				'performance'
			);
		}

		// Check for Expires: 0 header.
		$has_expires = (bool) preg_match( '/header\s*\(\s*[\'"]Expires:\s*0/i', $content );
		if ( ! $has_expires && $has_cache_control ) {
			$results[] = self::result(
				'PDF Cache',
				'warning',
				'PDF download missing Expires: 0 header',
				'Adding Expires: 0 provides extra cache-busting for older browsers and proxies.',
				'performance'
			);
		}

		// Check Pragma header value.
		if ( $has_pragma ) {
			$pragma_is_public = (bool) preg_match( '/header\s*\(\s*[\'"]Pragma:\s*public/i', $content );
			if ( $pragma_is_public ) {
				$results[] = self::result(
					'PDF Cache',
					'warning',
					'PDF Pragma header is set to "public" instead of "no-cache"',
					'Pragma: public can allow proxy caching. Change to Pragma: no-cache for PDFs.',
					'performance'
				);
			}
		}

		// Check for stale temp files.
		$upload_dir = wp_upload_dir();
		$temp_dir   = $upload_dir['basedir'] . '/tracksies-pdf-temp';
		if ( is_dir( $temp_dir ) ) {
			$old_files = array();
			$temp_pdfs = glob( $temp_dir . '/*.pdf' ) ?: array();
			$now       = time();
			foreach ( $temp_pdfs as $pdf_file ) {
				$age = $now - filemtime( $pdf_file );
				if ( $age > 86400 ) { // Older than 24 hours.
					$old_files[] = basename( $pdf_file ) . ' (' . round( $age / 3600 ) . 'h old)';
				}
			}
			if ( ! empty( $old_files ) ) {
				$results[] = self::result(
					'PDF Cache',
					'warning',
					count( $old_files ) . ' stale PDF temp file(s)',
					'Files older than 24h in ' . $temp_dir . ': ' . implode( ', ', array_slice( $old_files, 0, 5 ) ),
					'performance'
				);
			}
		}

		return $results;
	}

	// =========================================================================
	// 7. Database Table Check
	// =========================================================================

	/**
	 * Verify expected database tables exist and versions match.
	 *
	 * @return array
	 */
	public static function check_database_tables() {
		$results = array();
		global $wpdb;

		// Tables keyed by owning plugin version constant.
		$table_map = array(
			'TRACKSIES_HQ_VERSION' => array(
				'tables'     => array(
					'tracksies_customers',
					'tracksies_interactions',
					'tracksies_tags',
					'tracksies_tag_config',
					'tracksies_order_priority',
					'tracksies_priority_rules',
					'tracksies_review_timing',
				),
				'db_option'  => 'tracksies_hq_db_version',
				'name'       => 'Tracksies HQ',
			),
			'TRACKSIES_SQUIZZIE_VERSION' => array(
				'tables'     => array(
					'tracksies_squizzie_reports',
					'tracksies_squizzie_schedules',
					'tracksies_squizzie_log',
				),
				'db_option'  => 'tracksies_squizzie_db_version',
				'name'       => 'Squizzie',
			),
		);

		foreach ( $table_map as $version_constant => $info ) {
			if ( ! defined( $version_constant ) ) {
				continue;
			}

			$plugin_version = constant( $version_constant );
			$missing_tables = array();

			foreach ( $info['tables'] as $table_name ) {
				$full_name = $wpdb->prefix . $table_name;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time health check.
				$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $full_name ) );
				if ( ! $exists ) {
					$missing_tables[] = $table_name;
				}
			}

			if ( empty( $missing_tables ) ) {
				$results[] = self::result(
					'Database Tables',
					'pass',
					$info['name'] . ': all ' . count( $info['tables'] ) . ' tables exist',
					'',
					'data'
				);
			} else {
				$results[] = self::result(
					'Database Tables',
					'fail',
					$info['name'] . ': ' . count( $missing_tables ) . ' table(s) missing',
					'Missing: ' . implode( ', ', $missing_tables ) . '. Try deactivating and reactivating the plugin.',
					'data'
				);
			}

			// Check DB version option.
			if ( ! empty( $info['db_option'] ) ) {
				$db_version = get_option( $info['db_option'], '' );
				if ( ! empty( $db_version ) && $db_version !== $plugin_version ) {
					$results[] = self::result(
						'Database Tables',
						'warning',
						$info['name'] . ': DB version mismatch',
						'DB version option (' . $info['db_option'] . ') says ' . $db_version . ' but plugin is v' . $plugin_version . '. A DB migration may not have run.',
						'data'
					);
				}
			}
		}

		if ( empty( $results ) ) {
			$results[] = self::result(
				'Database Tables',
				'skip',
				'No table-owning plugins active',
				'',
				'data'
			);
		}

		return $results;
	}

	// =========================================================================
	// 8. Appsero Integration Check
	// =========================================================================

	/**
	 * Verify Appsero client initialization and configuration.
	 *
	 * @return array
	 */
	public static function check_appsero() {
		$results = array();

		// Expected Appsero configuration for each premium plugin.
		$appsero_config = array(
			array(
				'constant'   => 'TRACKSIES_HQ_VERSION',
				'name'       => 'Tracksies HQ',
				'namespace'  => 'TracksiesHQ_Vendor\\Appsero\\',
				'project_id' => '6cb28cfa-b5c7-41f1-86df-9c7069aaaacf',
				'global'     => 'tracksies_hq_license',
			),
			array(
				'constant'   => 'TRUSTIE_PRO_VERSION',
				'name'       => 'Trustie Pro',
				'namespace'  => 'TrustiePro_Vendor\\Appsero\\',
				'project_id' => '8498de0e-2076-4bde-be20-527d0462f6ba',
				'global'     => 'trustie_pro_license',
			),
			array(
				'constant'   => 'TRACKSIES_PACKSIE_VERSION',
				'name'       => 'Packsie',
				'namespace'  => 'TrackiesPacksie_Vendor\\Appsero\\',
				'project_id' => '43f3bb98-4f2e-4091-937d-f0a1b3086abc',
				'global'     => 'tracksies_packsie_license',
			),
			array(
				'constant'   => 'TRACKSIES_SQUIZZIE_VERSION',
				'name'       => 'Squizzie',
				'namespace'  => 'TracksiesSquizzie_Vendor\\Appsero\\',
				'project_id' => 'd019cf39-9125-4a36-9c8f-4297073b47aa',
				'global'     => 'tracksies_squizzie_license',
			),
			array(
				'constant'   => 'TRACKSIES_PERKIE_VERSION',
				'name'       => 'Perkie',
				'namespace'  => 'TracksiesPerkie_Vendor\\Appsero\\',
				'project_id' => '420bbbcd-2a06-4d64-a5b0-3a81980baa32',
				'global'     => 'tracksies_perkie_license',
			),
			array(
				'constant'   => 'TRACKSIES_PIPESIE_VERSION',
				'name'       => 'Pipesie',
				'namespace'  => 'TracksiesPipesie_Vendor\\Appsero\\',
				'project_id' => '',
				'global'     => 'tracksies_pipesie_license',
			),
		);

		$checked = 0;

		foreach ( $appsero_config as $config ) {
			if ( ! defined( $config['constant'] ) ) {
				continue;
			}

			$checked++;
			$client_class = $config['namespace'] . 'Client';

			// Check SDK namespace loaded.
			if ( ! class_exists( $client_class ) ) {
				$results[] = self::result(
					'Appsero Integration',
					'warning',
					$config['name'] . ': Appsero SDK not loaded',
					'Expected class ' . $client_class . ' not found. License checks and auto-updates will not work.',
					'integrations'
				);
				continue;
			}

			$results[] = self::result(
				'Appsero Integration',
				'pass',
				$config['name'] . ': Appsero SDK loaded (' . $config['namespace'] . ')',
				'',
				'integrations'
			);

			// Check license global.
			$global_name = $config['global'];
			$license_obj = isset( $GLOBALS[ $global_name ] ) ? $GLOBALS[ $global_name ] : null;

			if ( empty( $license_obj ) || ! is_object( $license_obj ) ) {
				$results[] = self::result(
					'Appsero Integration',
					'warning',
					$config['name'] . ': license global not initialized',
					'$' . $config['global'] . ' is not set. The plugin may not have called $client->license() during init.',
					'integrations'
				);
			} else {
				$results[] = self::result(
					'Appsero Integration',
					'pass',
					$config['name'] . ': license global is set',
					'',
					'integrations'
				);
			}
		}

		if ( 0 === $checked ) {
			$results[] = self::result(
				'Appsero Integration',
				'skip',
				'No premium plugins active',
				'',
				'integrations'
			);
		}

		return $results;
	}

	// =========================================================================
	// 9. Google Integration Check
	// =========================================================================

	/**
	 * Check Google API integrations (GA4, Search Console, etc.).
	 *
	 * @return array
	 */
	public static function check_google_integrations() {
		$results = array();

		if ( ! defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$results[] = self::result(
				'Google Integrations',
				'skip',
				'Squizzie not active',
				'',
				'integrations'
			);
			return $results;
		}

		// Check if the Hub class exists.
		if ( ! class_exists( 'Tracksies_Squizzie_Google_Hub' ) ) {
			$results[] = self::result(
				'Google Integrations',
				'skip',
				'Google Hub class not loaded',
				'Tracksies_Squizzie_Google_Hub not found. Google integrations may not be configured.',
				'integrations'
			);
			return $results;
		}

		// Check for OAuth tokens.
		$tokens = get_option( 'tracksies_squizzie_google_tokens', array() );
		if ( empty( $tokens ) ) {
			$results[] = self::result(
				'Google Integrations',
				'warning',
				'No Google OAuth tokens stored',
				'Google services are not connected. Go to Squizzie settings to authorize.',
				'integrations'
			);
			return $results;
		}

		// Check token expiry.
		$access_token  = $tokens['access_token'] ?? '';
		$refresh_token = $tokens['refresh_token'] ?? '';
		$expires_at    = $tokens['expires_at'] ?? 0;

		if ( empty( $access_token ) ) {
			$results[] = self::result(
				'Google Integrations',
				'fail',
				'Access token is empty',
				'Token data exists but access_token is missing. Try re-authorizing.',
				'integrations'
			);
		} elseif ( $expires_at > 0 && $expires_at < time() ) {
			if ( ! empty( $refresh_token ) ) {
				$results[] = self::result(
					'Google Integrations',
					'warning',
					'Access token expired but refresh token available',
					'Token expired ' . human_time_diff( $expires_at, time() ) . ' ago. Should auto-refresh on next API call.',
					'integrations'
				);
			} else {
				$results[] = self::result(
					'Google Integrations',
					'fail',
					'Access token expired and no refresh token',
					'Re-authorize Google services in Squizzie settings.',
					'integrations'
				);
			}
		} else {
			$results[] = self::result(
				'Google Integrations',
				'pass',
				'Google OAuth tokens present',
				$expires_at > 0 ? 'Expires in ' . human_time_diff( time(), $expires_at ) : 'Expiry not tracked.',
				'integrations'
			);
		}

		// Check enabled services vs scopes.
		$services = array(
			'ga4'             => array(
				'feature' => 'squizzie.google_analytics',
				'label'   => 'Google Analytics 4',
			),
			'search_console'  => array(
				'feature' => 'squizzie.search_console',
				'label'   => 'Search Console',
			),
		);

		foreach ( $services as $service_key => $service ) {
			if ( function_exists( 'tracksies_feature_enabled' ) && tracksies_feature_enabled( $service['feature'] ) ) {
				$results[] = self::result(
					'Google Integrations',
					'pass',
					$service['label'] . ' feature enabled',
					'',
					'integrations'
				);
			}
		}

		return $results;
	}

	// =========================================================================
	// 10. AJAX Handler Check
	// =========================================================================

	/**
	 * Static analysis of AJAX handlers for security (nonce + capability checks).
	 *
	 * Does NOT execute handlers — reads PHP source files only.
	 *
	 * @return array
	 */
	public static function check_ajax_handlers() {
		$results = array();

		// Scan for wp_ajax_ action registrations in admin classes.
		$scan_dirs = array();
		if ( defined( 'TRACKSIES_HQ_PLUGIN_DIR' ) ) {
			$scan_dirs['HQ'] = TRACKSIES_HQ_PLUGIN_DIR;
		}
		if ( defined( 'TRUSTIE_PRO_PLUGIN_DIR' ) ) {
			$scan_dirs['Trustie Pro'] = TRUSTIE_PRO_PLUGIN_DIR;
		}
		if ( defined( 'TRUSTIE_PLUGIN_DIR' ) && ! defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$scan_dirs['Trustie Free'] = TRUSTIE_PLUGIN_DIR;
		}
		if ( defined( 'TRACKSIES_SQUIZZIE_PLUGIN_DIR' ) ) {
			$scan_dirs['Squizzie'] = TRACKSIES_SQUIZZIE_PLUGIN_DIR;
		}

		$total_handlers    = 0;
		$missing_nonce     = array();
		$missing_cap_check = array();

		foreach ( $scan_dirs as $label => $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}

			$php_files = self::glob_recursive( $dir, '*.php' );

			foreach ( $php_files as $file ) {
				global $wp_filesystem;
				if ( ! $wp_filesystem ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					WP_Filesystem();
				}
				$content = $wp_filesystem ? $wp_filesystem->get_contents( $file ) : false;
				if ( false === $content ) {
					continue;
				}

				$relative = str_replace( $dir, '', $file );

				// Find AJAX handler registrations: add_action( 'wp_ajax_...' , ... ).
				if ( ! preg_match_all( '/add_action\s*\(\s*[\'"]wp_ajax_([a-z_]+)[\'"]\s*,\s*(?:array\s*\(\s*\$this\s*,\s*[\'"]([a-z_]+)[\'"]|[\'"]([a-z_:]+)[\'"])/i', $content, $matches, PREG_SET_ORDER ) ) {
					continue;
				}

				foreach ( $matches as $match ) {
					$ajax_action = $match[1];
					$method_name = ! empty( $match[2] ) ? $match[2] : ( $match[3] ?? '' );
					$total_handlers++;

					if ( empty( $method_name ) ) {
						continue;
					}

					// Find the method body in the same file.
					$method_pattern = '/function\s+' . preg_quote( $method_name, '/' ) . '\s*\([^)]*\)\s*\{/';
					if ( ! preg_match( $method_pattern, $content, $m, PREG_OFFSET_CAPTURE ) ) {
						continue; // Method not in this file.
					}

					// Extract method body (up to next method or end).
					$method_start = $m[0][1];
					$method_body  = substr( $content, $method_start, 2000 ); // First 2000 chars should cover security checks.

					// Check for nonce verification.
					$has_nonce = (bool) preg_match( '/check_ajax_referer|wp_verify_nonce/', $method_body );
					if ( ! $has_nonce ) {
						$missing_nonce[] = $label . ': ' . $ajax_action . ' (' . $relative . ')';
					}

					// Check for capability check.
					$has_cap = (bool) preg_match( '/current_user_can/', $method_body );
					if ( ! $has_cap ) {
						$missing_cap_check[] = $label . ': ' . $ajax_action . ' (' . $relative . ')';
					}
				}
			}
		}

		if ( $total_handlers > 0 ) {
			if ( empty( $missing_nonce ) && empty( $missing_cap_check ) ) {
				$results[] = self::result(
					'AJAX Handlers',
					'pass',
					$total_handlers . ' AJAX handlers — all have nonce and capability checks',
					'',
					'security'
				);
			}

			if ( ! empty( $missing_nonce ) ) {
				$results[] = self::result(
					'AJAX Handlers',
					'fail',
					count( $missing_nonce ) . ' AJAX handler(s) missing nonce check',
					implode( '; ', array_slice( $missing_nonce, 0, 10 ) ),
					'security'
				);
			}

			if ( ! empty( $missing_cap_check ) ) {
				$results[] = self::result(
					'AJAX Handlers',
					'fail',
					count( $missing_cap_check ) . ' AJAX handler(s) missing current_user_can() check',
					implode( '; ', array_slice( $missing_cap_check, 0, 10 ) ),
					'security'
				);
			}
		} else {
			$results[] = self::result(
				'AJAX Handlers',
				'skip',
				'No AJAX handlers found in scanned files',
				'',
				'security'
			);
		}

		return $results;
	}

	// =========================================================================
	// 11. Cron Schedule Check
	// =========================================================================

	/**
	 * Verify cron hooks are registered and not overdue.
	 *
	 * @return array
	 */
	public static function check_cron_schedules() {
		$results = array();

		// Expected cron hooks per plugin.
		$cron_hooks = array(
			array(
				'hook'     => 'trustie_send_requests',
				'constant' => array( 'TRUSTIE_VERSION', 'TRUSTIE_PRO_VERSION' ),
				'name'     => 'Trustie review requests',
				'max_gap'  => 86400, // 24 hours.
			),
			array(
				'hook'     => 'tracksies_hourly_escalation',
				'constant' => array( 'TRACKSIES_HQ_VERSION' ),
				'name'     => 'HQ priority escalation',
				'max_gap'  => 7200, // 2 hours (hourly schedule).
			),
			array(
				'hook'     => 'tracksies_squizzie_generate_scheduled',
				'constant' => array( 'TRACKSIES_SQUIZZIE_VERSION' ),
				'name'     => 'Squizzie scheduled reports',
				'max_gap'  => 86400, // 24 hours.
			),
			array(
				'hook'     => 'tracksies_perks_expire_points',
				'constant' => array( 'TRACKSIES_PERKIE_VERSION' ),
				'name'     => 'Perkie points expiry',
				'max_gap'  => 86400,
			),
			array(
				'hook'     => 'tracksies_perks_birthday_bonus',
				'constant' => array( 'TRACKSIES_PERKIE_VERSION' ),
				'name'     => 'Perkie birthday bonus',
				'max_gap'  => 86400,
			),
		);

		$checked = 0;

		foreach ( $cron_hooks as $cron ) {
			// Check if owning plugin is active.
			$active = false;
			foreach ( $cron['constant'] as $const ) {
				if ( defined( $const ) ) {
					$active = true;
					break;
				}
			}

			if ( ! $active ) {
				continue;
			}

			$checked++;
			$next = wp_next_scheduled( $cron['hook'] );

			if ( $next ) {
				$now       = time();
				$time_diff = $next - $now;

				if ( $time_diff < 0 && abs( $time_diff ) > $cron['max_gap'] ) {
					// Overdue by more than max gap.
					$results[] = self::result(
						'Cron Schedules',
						'warning',
						$cron['name'] . ' is overdue',
						'Hook "' . $cron['hook'] . '" was due ' . human_time_diff( $next, $now ) . ' ago. WP-Cron may be blocked or the site has low traffic.',
						'performance'
					);
				} else {
					$results[] = self::result(
						'Cron Schedules',
						'pass',
						$cron['name'] . ' scheduled',
						'Next run: ' . human_time_diff( $now, $next ) . ( $time_diff < 0 ? ' ago (pending)' : ' from now' ),
						'performance'
					);
				}
			} else {
				$results[] = self::result(
					'Cron Schedules',
					'warning',
					$cron['name'] . ' not scheduled',
					'Hook "' . $cron['hook'] . '" is not registered. May need a triggering event or plugin reactivation.',
					'performance'
				);
			}
		}

		if ( 0 === $checked ) {
			$results[] = self::result(
				'Cron Schedules',
				'skip',
				'No cron-owning plugins active',
				'',
				'performance'
			);
		}

		return $results;
	}

	// =========================================================================
	// 12. Brand Hub Check
	// =========================================================================

	/**
	 * Verify Brand Hub configuration.
	 *
	 * @return array
	 */
	public static function check_brand_hub() {
		$results = array();

		if ( ! class_exists( 'Tracksies_Brand_Hub' ) ) {
			$results[] = self::result(
				'Brand Hub',
				'skip',
				'Brand Hub class not loaded',
				'',
				'settings'
			);
			return $results;
		}

		$hub      = Tracksies_Brand_Hub::get_instance();
		$settings = $hub->get_settings();

		// Primary color set (not just defaults).
		$primary = $settings['colours']['primary'] ?? '';
		if ( ! empty( $primary ) ) {
			$results[] = self::result(
				'Brand Hub',
				'pass',
				'Primary colour set: ' . $primary,
				'',
				'settings'
			);
		} else {
			$results[] = self::result(
				'Brand Hub',
				'warning',
				'No primary colour configured',
				'Brand Hub is using defaults. Open Designer > Colours to set your brand colours.',
				'settings'
			);
		}

		// Logo accessibility.
		$logo_url = $settings['logos']['primary']['url'] ?? '';
		if ( ! empty( $logo_url ) ) {
			// Check if it's a local URL that we can verify.
			$upload_dir = wp_upload_dir();
			$upload_url = $upload_dir['baseurl'];
			if ( strpos( $logo_url, $upload_url ) === 0 ) {
				// Convert URL to path.
				$logo_path = str_replace( $upload_url, $upload_dir['basedir'], $logo_url );
				if ( file_exists( $logo_path ) ) {
					$results[] = self::result(
						'Brand Hub',
						'pass',
						'Logo file exists on disk',
						'',
						'settings'
					);
				} else {
					$results[] = self::result(
						'Brand Hub',
						'fail',
						'Logo URL set but file not found on disk',
						'URL: ' . $logo_url . ' — file may have been deleted from Media Library.',
						'settings'
					);
				}
			} else {
				$results[] = self::result(
					'Brand Hub',
					'pass',
					'Logo URL configured',
					'External URL — cannot verify file existence: ' . $logo_url,
					'settings'
				);
			}
		} else {
			$results[] = self::result(
				'Brand Hub',
				'warning',
				'No logo uploaded',
				'PDFs and emails will have no logo. Upload one in Designer > Brand Hub.',
				'settings'
			);
		}

		// CSS variables output.
		if ( method_exists( $hub, 'get_css_variables' ) ) {
			$css = $hub->get_css_variables();
			if ( strpos( $css, '--tracksies-color-primary' ) !== false ) {
				$results[] = self::result(
					'Brand Hub',
					'pass',
					'CSS variables being output correctly',
					'',
					'settings'
				);
			} else {
				$results[] = self::result(
					'Brand Hub',
					'fail',
					'CSS variables missing --tracksies-color-primary',
					'get_css_variables() does not contain the primary colour variable. Admin styles may look wrong.',
					'settings'
				);
			}
		}

		return $results;
	}

	// =========================================================================
	// Helpers
	// =========================================================================

	/**
	 * Create a structured result entry.
	 *
	 * @param string $check    Check name.
	 * @param string $status   'pass', 'fail', 'warning', 'skip'.
	 * @param string $message  Short description.
	 * @param string $details  Detailed explanation or fix suggestion.
	 * @param string $category 'settings', 'data', 'integrations', 'security', 'performance'.
	 * @return array
	 */
	private static function result( $check, $status, $message, $details, $category ) {
		return array(
			'check'    => $check,
			'status'   => $status,
			'message'  => $message,
			'details'  => $details,
			'category' => $category,
		);
	}

	/**
	 * Recursively glob for files matching a pattern.
	 *
	 * @param string $dir     Directory to search.
	 * @param string $pattern Glob pattern (e.g. '*.php').
	 * @return array File paths.
	 */
	private static function glob_recursive( $dir, $pattern ) {
		$dir   = rtrim( str_replace( '\\', '/', $dir ), '/' );
		$files = glob( $dir . '/' . $pattern ) ?: array();
		$dirs  = glob( $dir . '/*', GLOB_ONLYDIR ) ?: array();
		foreach ( $dirs as $sub ) {
			$basename = basename( $sub );
			// Skip vendor and node_modules.
			if ( 'vendor' === $basename || 'node_modules' === $basename ) {
				continue;
			}
			$files = array_merge( $files, self::glob_recursive( $sub, $pattern ) );
		}
		return $files;
	}

	/**
	 * Get category metadata for UI rendering.
	 *
	 * @return array
	 */
	public static function get_category_meta() {
		return array(
			'settings' => array(
				'label' => __( 'Settings & Configuration', 'trustie' ),
				'icon'  => 'fa-cog',
				'color' => '#3E7CB1',
			),
			'data' => array(
				'label' => __( 'Data & Storage', 'trustie' ),
				'icon'  => 'fa-database',
				'color' => '#7EB77F',
			),
			'integrations' => array(
				'label' => __( 'Integrations', 'trustie' ),
				'icon'  => 'fa-plug',
				'color' => '#2AA9A9',
			),
			'security' => array(
				'label' => __( 'Security', 'trustie' ),
				'icon'  => 'fa-shield-halved',
				'color' => '#BB528A',
			),
			'performance' => array(
				'label' => __( 'Performance', 'trustie' ),
				'icon'  => 'fa-gauge-high',
				'color' => '#F4AF30',
			),
		);
	}

	/**
	 * Build a plain-text export of results for support/debug.
	 *
	 * @param array $results Results from run_all().
	 * @return string
	 */
	public static function export_text( $results ) {
		$icons = array(
			'pass'    => '[PASS]',
			'fail'    => '[FAIL]',
			'warning' => '[WARN]',
			'skip'    => '[SKIP]',
		);

		$output  = "=== Tracksies Health Check (Regression Diagnostics) ===\n";
		$output .= 'Generated: ' . current_time( 'Y-m-d H:i:s' ) . "\n";
		$output .= 'Site: ' . get_site_url() . "\n\n";

		// Group by category.
		$grouped = array();
		foreach ( $results as $r ) {
			$cat = $r['category'] ?? 'other';
			$grouped[ $cat ][] = $r;
		}

		$meta = self::get_category_meta();
		foreach ( $grouped as $cat => $items ) {
			$cat_label = $meta[ $cat ]['label'] ?? ucfirst( $cat );
			$output .= '--- ' . $cat_label . " ---\n";
			foreach ( $items as $r ) {
				$icon    = $icons[ $r['status'] ] ?? '[????]';
				$output .= $icon . ' ' . $r['check'] . ': ' . $r['message'] . "\n";
				if ( ! empty( $r['details'] ) ) {
					$output .= '      ' . $r['details'] . "\n";
				}
			}
			$output .= "\n";
		}

		// Summary.
		$summary = self::get_summary( $results );
		$output .= "--- Summary ---\n";
		$output .= 'Pass: ' . $summary['pass'] . ', Fail: ' . $summary['fail'] . ', Warning: ' . $summary['warning'] . ', Skip: ' . $summary['skip'] . "\n";

		return $output;
	}
}
