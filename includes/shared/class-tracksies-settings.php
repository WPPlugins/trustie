<?php
/**
 * Tracksies Settings - Shared settings page for all Tracksies plugins.
 *
 * Provides a central "Settings" page with:
 * - Tracksies Features (module toggles)
 * - General settings
 * - Licenses
 *
 * Bundled in each plugin with class_exists() guard - first to load provides the base.
 *
 * @package Tracksies
 * @since 1.2.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_SETTINGS_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_SETTINGS_VERSION', '1.3.4' );
define( 'TRACKSIES_SETTINGS_LOADED', true ); // Backward compat.

/**
 * Tracksies Settings class.
 */
class Tracksies_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Settings
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ), 20 );
		add_action( 'wp_ajax_tracksies_toggle_feature', array( $this, 'ajax_toggle_feature' ) );

		// Debug AJAX handlers.
		add_action( 'wp_ajax_tracksies_toggle_debug', array( $this, 'ajax_toggle_debug' ) );
		add_action( 'wp_ajax_tracksies_get_debug_log', array( $this, 'ajax_get_debug_log' ) );
		add_action( 'wp_ajax_tracksies_get_raw_log', array( $this, 'ajax_get_raw_log' ) );
		add_action( 'wp_ajax_tracksies_get_support_log', array( $this, 'ajax_get_support_log' ) );
		add_action( 'wp_ajax_tracksies_clear_debug_log', array( $this, 'ajax_clear_debug_log' ) );

	}

	/**
	 * Register Settings and System Status submenus.
	 *
	 * Only registers if Woo's admin class isn't already providing these pages.
	 * Woo has its own more complete Settings page with additional options.
	 */
	public function register_menus() {
		// Skip if Tracksies HQ admin is already handling settings.
		// Woo's admin provides a more complete Settings page with Google Reviews, etc.
		if ( class_exists( 'Tracksies_Admin' ) ) {
			return;
		}

		$menu = tracksies_menu();

		// Settings page (includes Features, General, Licenses, Debug, Status tabs).
		$menu->add_submenu( array(
			'page_title' => __( 'Settings', 'trustie' ),
			'menu_title' => __( 'Settings', 'trustie' ),
			'capability' => 'manage_options',
			'menu_slug'  => 'tracksies-settings',
			'callback'   => array( $this, 'render_settings_page' ),
			// Configuration first — see the position scale in
			// class-tracksies-menu.php.
			'position'   => 1,
		) );
	}

	/**
	 * Render the Settings page.
	 */
	public function render_settings_page() {
		$settings = get_option( 'tracksies_settings', array() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation, no data processing.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'features';

		// Core tabs - plugin-specific settings are in each plugin's settings page.
		$tabs = array(
			'features' => __( 'Features', 'trustie' ),
			'license' => __( 'Licenses', 'trustie' ),
			'debug'    => __( 'Debug', 'trustie' ),
			'status'   => __( 'Status', 'trustie' ),
		);

		// Enqueue settings page assets.
		$settings_assets_url = plugins_url( 'admin/assets/', __FILE__ );
		wp_enqueue_style( 'tracksies-settings-page', $settings_assets_url . 'css/settings-page.css', array(), TRACKSIES_SETTINGS_VERSION );
		wp_enqueue_script( 'tracksies-settings-page', $settings_assets_url . 'js/settings-page.js', array( 'jquery' ), TRACKSIES_SETTINGS_VERSION, true );
		wp_localize_script( 'tracksies-settings-page', 'tracksiesSettingsPage', array(
			'copied'          => __( 'Copied!', 'trustie' ),
			'copyToClipboard' => __( 'Copy to Clipboard', 'trustie' ),
			'saved'           => __( 'Saved!', 'trustie' ),
			'errorSaving'     => __( 'Error saving.', 'trustie' ),
		) );
		?>
		<div class="wrap tracksies-wrap tracksies-settings">
			<h1 class="tracksies-page-title">
				<i class="fa-solid fa-cog"></i>
				<?php esc_html_e( 'Tracksies Settings', 'trustie' ); ?>
			</h1>

			<nav class="nav-tab-wrapper tracksies-tabs">
				<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=tracksies-settings&tab=' . $tab_key ) ); ?>"
					   class="nav-tab <?php echo esc_attr( $current_tab === $tab_key ? 'nav-tab-active' : '' ); ?>">
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="tracksies-settings-content">
				<?php
				switch ( $current_tab ) {
					case 'features':
						$this->render_features_tab();
						break;
					case 'license':
						$this->render_licenses_tab( $settings );
						break;
					case 'debug':
						$this->render_debug_tab();
						break;
					case 'status':
						$this->render_status_tab();
						break;
					}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Features tab with category-based grouping.
	 *
	 * Uses the shared view file for consistent rendering across all plugins.
	 */
	private function render_features_tab() {
		if ( ! function_exists( 'tracksies_features' ) ) {
			echo '<p>' . esc_html__( 'Features system not available.', 'trustie' ) . '</p>';
			return;
		}

		$features_manager = tracksies_features();
		$categories       = $features_manager->get_categories();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation, no data processing.
		$current_subtab   = isset( $_GET['subtab'] ) ? sanitize_key( $_GET['subtab'] ) : 'modules';

		// Include the shared view file.
		$shared_view = __DIR__ . '/admin/views/settings-features.php';
		if ( file_exists( $shared_view ) ) {
			include $shared_view;
		} else {
			echo '<p>' . esc_html__( 'Features view not found.', 'trustie' ) . '</p>';
		}
	}

	/**
	 * Render the Licenses tab (public access for settings views).
	 *
	 * @param array $settings Current settings.
	 */
	public function render_licenses_tab_public( $settings ) {
		$this->render_licenses_tab( $settings );
	}

	/**
	 * Render the Licenses tab.
	 */
	private function render_licenses_tab( $settings ) {
		$licenses = $this->get_appsero_licenses();

		if ( empty( $licenses ) ) {
			?>
			<div class="tracksies-card">
				<h2><?php esc_html_e( 'Licenses', 'trustie' ); ?></h2>
				<p><?php esc_html_e( 'No Tracksies products require license activation.', 'trustie' ); ?></p>
			</div>
			<?php
			return;
		}

		// Process form submissions.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified inside Appsero's license_form_submit() via the _nonce field.
		foreach ( $licenses as $slug => $entry ) {
			if ( isset( $_POST['tracksies_license_slug'] ) && sanitize_key( $_POST['tracksies_license_slug'] ) === $slug ) {
				$entry['license']->license_form_submit( array(
					'_nonce'      => isset( $_POST['_nonce'] ) ? sanitize_key( wp_unslash( $_POST['_nonce'] ) ) : '',
					'_action'     => isset( $_POST['_action'] ) ? sanitize_text_field( wp_unslash( $_POST['_action'] ) ) : '',
					'license_key' => isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : '',
				) );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		?>
		<p class="description" style="margin-bottom: 16px;">
			<?php esc_html_e( 'Enter your license keys to receive automatic updates and support.', 'trustie' ); ?>
		</p>

		<?php foreach ( $licenses as $slug => $entry ) : ?>
			<?php $this->render_license_card( $slug, $entry['name'], $entry['license'] ); ?>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Render a single Appsero license card.
	 *
	 * @param string $slug    Plugin identifier.
	 * @param string $name    Display name.
	 * @param object $license Appsero License instance.
	 */
	private function render_license_card( $slug, $name, $license ) {
		$data   = $license->get_license();
		$active = ( $data && isset( $data['status'] ) && 'activate' === $data['status'] );
		$action = $active ? 'deactive' : 'active';

		// Get the client name for the nonce.
		$client_name = '';
		try {
			$ref = new ReflectionProperty( get_class( $license ), 'client' );
			$ref->setAccessible( true );
			$client = $ref->getValue( $license );
			$client_name = $client->name ?? '';
		} catch ( \Exception $e ) {
			// Fall back gracefully.
		}
		?>
			<div class="tracksies-license-card <?php echo esc_attr( $active ? 'is-active' : 'is-inactive' ); ?>">
			<div class="tracksies-license-card__header">
				<h3><?php echo esc_html( $name ); ?></h3>
				<span class="tracksies-license-card__badge">
					<?php echo $active ? esc_html__( 'Active', 'trustie' ) : esc_html__( 'Inactive', 'trustie' ); ?>
				</span>
			</div>
			<div class="tracksies-license-card__body">
				<?php if ( $license->error ) : ?>
					<div class="tracksies-license-card__notice tracksies-license-card__notice--error">
						<p><?php echo esc_html( $license->error ); ?></p>
					</div>
				<?php endif; ?>
				<?php if ( $license->success ) : ?>
					<div class="tracksies-license-card__notice tracksies-license-card__notice--success">
						<p><?php echo esc_html( $license->success ); ?></p>
					</div>
				<?php endif; ?>

				<form method="post">
					<input type="hidden" name="tracksies_license_slug" value="<?php echo esc_attr( $slug ); ?>">
					<input type="hidden" name="_action" value="<?php echo esc_attr( $action ); ?>">
					<input type="hidden" name="_nonce" value="<?php echo esc_attr( wp_create_nonce( $client_name ) ); ?>">
					<div class="tracksies-license-card__row">
						<input type="text" name="license_key"
							   value="<?php echo esc_attr( $this->get_license_display_key( $data, $active ) ); ?>"
							   placeholder="<?php esc_attr_e( 'Enter your license key', 'trustie' ); ?>"
t						   <?php echo esc_attr( $active ? 'readonly' : '' ); ?>
							   class="tracksies-license-card__input regular-text" />
						
						<button type="submit" class="button <?php echo esc_attr( $active ? 'tracksies-license-card__deactivate' : 'button-primary' ); ?>">
							<?php echo $active ? esc_html__( 'Deactivate', 'trustie' ) : esc_html__( 'Activate', 'trustie' ); ?>
						</button>
					</div>
				</form>

				<?php if ( $active && isset( $data['remaining'] ) ) : ?>
					<div class="tracksies-license-card__info">
						<?php
						$limit  = isset( $data['activation_limit'] ) ? (int) $data['activation_limit'] : 0;
						$expiry = isset( $data['expiry_days'] ) ? (int) $data['expiry_days'] : 0;

						if ( $limit > 0 ) :
							$used = $limit - (int) $data['remaining'];
							?>
							<?php /* translators: %1$d: current activation count, %2$d: maximum activations allowed */ ?>
							<span><?php printf( esc_html__( '%1$d of %2$d activations', 'trustie' ), absint( $used ), absint( $limit ) ); ?></span>
						<?php endif; ?>

						<?php if ( $expiry > 0 ) : ?>
							<?php /* translators: %d: number of days until license expires */ ?>
							<span><?php printf( esc_html__( '%d days remaining', 'trustie' ), absint( $expiry ) ); ?></span>
						<?php elseif ( ! empty( $data['recurring'] ) ) : ?>
							<span><?php esc_html_e( 'Auto-renewing', 'trustie' ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Get all Appsero license instances from registered plugins.
	 *
	 * @return array Array of [ slug => [ 'name' => string, 'license' => object ] ].
	 */
	private function get_appsero_licenses() {
		$licenses = array();

		global $tracksies_hq_license;
		if ( $tracksies_hq_license && is_object( $tracksies_hq_license ) ) {
			$licenses['tracksies-hq'] = array(
				'name'    => 'Tracksies HQ',
				'license' => $tracksies_hq_license,
			);
		}

		global $trustie_pro_license;
		if ( $trustie_pro_license && is_object( $trustie_pro_license ) ) {
			$licenses['trustie-pro'] = array(
				'name'    => 'Trustie Pro',
				'license' => $trustie_pro_license,
			);
		}

		global $tracksies_packsie_license;
		if ( $tracksies_packsie_license && is_object( $tracksies_packsie_license ) ) {
			$licenses['packsie'] = array(
				'name'    => 'Packsie',
				'license' => $tracksies_packsie_license,
			);
		}

		global $tracksies_perkie_license;
		if ( $tracksies_perkie_license && is_object( $tracksies_perkie_license ) ) {
			$licenses['perkie'] = array(
				'name'    => 'Perkie',
				'license' => $tracksies_perkie_license,
			);
		}

		global $tracksies_squizzie_license;
		if ( ! $tracksies_squizzie_license && defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			// Fallback: create Appsero license directly — the global init may not have run.
			$sq_plugin_file = defined( 'TRACKSIES_SQUIZZIE_PLUGIN_FILE' ) ? TRACKSIES_SQUIZZIE_PLUGIN_FILE : '';
			$sq_client_file = $sq_plugin_file ? dirname( $sq_plugin_file ) . '/appsero/src/Client.php' : '';
			if ( $sq_client_file && file_exists( $sq_client_file ) ) {
				if ( ! class_exists( 'TracksiesSquizzie_Vendor\\Appsero\\Client' ) ) {
					require_once $sq_client_file;
				}
				try {
					$sq_client = new \TracksiesSquizzie_Vendor\Appsero\Client( 'd019cf39-9125-4a36-9c8f-4297073b47aa', 'Squizzie', $sq_plugin_file );
					$tracksies_squizzie_license = $sq_client->license();
				} catch ( \Exception $e ) {
					if ( class_exists( 'Tracksies_Debug' ) ) {
						Tracksies_Debug::log( 'squizzie', 'warning', 'License fallback failed: ' . $e->getMessage() );
					}
					$tracksies_squizzie_license = null;
				}
			} elseif ( class_exists( 'Tracksies_Debug' ) ) {
				Tracksies_Debug::log( 'squizzie', 'warning', 'License fallback skipped — client file not found: ' . $sq_client_file );
			}
		}
		if ( $tracksies_squizzie_license && is_object( $tracksies_squizzie_license ) ) {
			$licenses['squizzie'] = array(
				'name'    => 'Squizzie',
				'license' => $tracksies_squizzie_license,
			);
		}

		global $tracksies_pipesie_license;
		if ( $tracksies_pipesie_license && is_object( $tracksies_pipesie_license ) ) {
			$licenses['pipesie'] = array(
				'name'    => 'Pipesie',
				'license' => $tracksies_pipesie_license,
			);
		}

		global $fetchie_license;
		if ( $fetchie_license && is_object( $fetchie_license ) ) {
			$licenses['fetchie'] = array(
				'name'    => 'Fetchie',
				'license' => $fetchie_license,
			);
		}

		global $helpie_license;
		if ( $helpie_license && is_object( $helpie_license ) ) {
			$licenses['helpie'] = array(
				'name'    => 'Helpie',
				'license' => $helpie_license,
			);
		}

		// Allow plugins to register their own license tiles.
		$licenses = apply_filters( 'tracksies_appsero_licenses', $licenses );

		return $licenses;
	}

	/**
	 * Get masked license key for display.
	 *
	 * @param array|null $data   License data.
	 * @param bool       $active Whether active.
	 * @return string
	 */
	private function get_license_display_key( $data, $active ) {
		if ( ! $active || empty( $data['key'] ) ) {
			return '';
		}
		$key = $data['key'];
		if ( strlen( $key ) > 4 ) {
			return str_repeat( '*', strlen( $key ) - 4 ) . substr( $key, -4 );
		}
		return $key;
	}

	/**
	 * Render the Debug tab.
	 *
	 * Uses the shared debug view if available.
	 */
	private function render_debug_tab() {
		// Try to include the shared debug view.
		$shared_view = dirname( __FILE__ ) . '/admin/views/settings-debug.php';
		if ( file_exists( $shared_view ) ) {
			include $shared_view;
			return;
		}

		// Fallback if view not found.
		echo '<p>' . esc_html__( 'Debug settings view not available.', 'trustie' ) . '</p>';
	}

	/**
	 * Render the Status tab.
	 *
	 * Displays system status information within the Settings page.
	 */
	private function render_status_tab() {
		// Reuse the existing status page render logic.
		$this->render_status_content();
	}


	/**
	 * Render the status content (used by both tab and standalone page).
	 */
	private function render_status_content() {
		global $wpdb, $wp_version;

		$features      = function_exists( 'tracksies_features' ) ? tracksies_features() : null;
		$all_features  = $features ? $features->get_all() : array();
		$hierarchy     = $features ? $features->get_hierarchy() : array();
		$total_features = count( $all_features );
		$enabled_count  = 0;
		foreach ( $all_features as $key => $f ) {
			if ( $features && $features->is_enabled( $key ) ) {
				$enabled_count++;
			}
		}

		// Build system info array.
		$system_info = array(
			'environment' => array(
				'php_version' => array(
					'label'    => __( 'PHP Version', 'trustie' ),
					'value'    => PHP_VERSION,
					'status'   => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'pass' : 'fail',
					'required' => '7.4+',
				),
				'wp_version' => array(
					'label'    => __( 'WordPress Version', 'trustie' ),
					'value'    => $wp_version,
					'status'   => version_compare( $wp_version, '6.0', '>=' ) ? 'pass' : 'fail',
					'required' => '6.0+',
				),
				'wc_version' => array(
					'label'    => __( 'WooCommerce Version', 'trustie' ),
					'value'    => defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Not installed', 'trustie' ),
					'status'   => defined( 'WC_VERSION' ) ? ( version_compare( WC_VERSION, '8.0', '>=' ) ? 'pass' : 'warning' ) : 'info',
					'required' => '8.0+ (optional)',
				),
				'mysql_version' => array(
					'label'    => __( 'MySQL Version', 'trustie' ),
					'value'    => $wpdb->db_version(),
					'status'   => version_compare( $wpdb->db_version(), '5.7', '>=' ) ? 'pass' : 'fail',
					'required' => '5.7+',
				),
				'php_memory' => array(
					'label'    => __( 'PHP Memory Limit', 'trustie' ),
					'value'    => ini_get( 'memory_limit' ),
					'status'   => 'info',
					'required' => '128M+ recommended',
				),
				'https' => array(
					'label'    => __( 'HTTPS', 'trustie' ),
					'value'    => is_ssl() ? __( 'Yes', 'trustie' ) : __( 'No', 'trustie' ),
					'status'   => is_ssl() ? 'pass' : 'warning',
					'required' => __( 'Recommended', 'trustie' ),
				),
			),
			'tracksies' => array(),
		);

		// Add Tracksies plugins.
		if ( defined( 'TRACKSIES_PIPELINE_VERSION' ) ) {
			$system_info['tracksies']['pipeline'] = array(
				'label'  => __( 'Tracksies Pipeline', 'trustie' ),
				'value'  => 'v' . TRACKSIES_PIPELINE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$system_info['tracksies']['woo'] = array(
				'label'  => __( 'Tracksies HQ', 'trustie' ),
				'value'  => 'v' . TRACKSIES_HQ_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$system_info['tracksies']['trustie'] = array(
				'label'  => __( 'Trustie Pro', 'trustie' ),
				'value'  => 'v' . TRUSTIE_PRO_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRUSTIE_VERSION' ) && ! defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$system_info['tracksies']['trustie_free'] = array(
				'label'  => __( 'Trustie Free', 'trustie' ),
				'value'  => 'v' . TRUSTIE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'HELPIE_VERSION' ) ) {
			$system_info['tracksies']['helpie'] = array(
				'label'  => __( 'Tracksies Helpie', 'trustie' ),
				'value'  => 'v' . HELPIE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRACKSIES_PERKIE_VERSION' ) ) {
			$system_info['tracksies']['perkie'] = array(
				'label'  => __( 'Perkie', 'trustie' ),
				'value'  => 'v' . TRACKSIES_PERKIE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRACKSIES_PACKSIE_VERSION' ) ) {
			$system_info['tracksies']['packsie'] = array(
				'label'  => __( 'Packsie', 'trustie' ),
				'value'  => 'v' . TRACKSIES_PACKSIE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$system_info['tracksies']['squizzie'] = array(
				'label'  => __( 'Squizzie', 'trustie' ),
				'value'  => 'v' . TRACKSIES_SQUIZZIE_VERSION,
				'status' => 'pass',
			);
		}
		if ( defined( 'TRACKSIES_PIPESIE_VERSION' ) ) {
			$system_info['tracksies']['pipesie'] = array(
				'label'  => __( 'Pipesie', 'trustie' ),
				'value'  => 'v' . TRACKSIES_PIPESIE_VERSION,
				'status' => 'pass',
			);
		}

		// Count environment issues.
		$env_issues = 0;
		foreach ( $system_info['environment'] as $item ) {
			if ( 'fail' === $item['status'] ) {
				$env_issues++;
			}
		}
		?>
		<div class="tracksies-status-content">
			<p class="description">
				<?php esc_html_e( 'System information for troubleshooting. Click "Copy for Support" to share with our team.', 'trustie' ); ?>
			</p>

			<p>
				<button type="button" class="button" id="tracksies-copy-status-tab">
					<i class="fa-solid fa-clipboard"></i>
					<?php esc_html_e( 'Copy for Support', 'trustie' ); ?>
				</button>
			</p>

			<!-- Quick Summary -->
			<div class="tracksies-status-summary">
				<div class="summary-card summary-features">
					<div class="summary-number"><?php echo esc_html( $enabled_count ); ?><span>/<?php echo esc_html( $total_features ); ?></span></div>
					<div class="summary-label"><?php esc_html_e( 'Features Enabled', 'trustie' ); ?></div>
				</div>
				
				<div class="summary-card summary-environment <?php echo esc_attr( $env_issues > 0 ? 'has-issues' : '' ); ?>">
					<div class="summary-number">
						<?php if ( 0 === $env_issues ) : ?>
							<i class="fa-solid fa-check-circle" style="color: #2e7d32;"></i>
						<?php else : ?>
							<?php echo esc_html( $env_issues ); ?>
						<?php endif; ?>
					</div>
					<div class="summary-label">
						<?php echo 0 === $env_issues ? esc_html__( 'Environment OK', 'trustie' ) : esc_html__( 'Environment Issues', 'trustie' ); ?>
					</div>
				</div>
			</div>

			<!-- Environment -->
			<div class="tracksies-status-section">
				<h3><?php esc_html_e( 'Environment', 'trustie' ); ?></h3>
				<table class="tracksies-status-table widefat striped">
					<?php foreach ( $system_info['environment'] as $key => $item ) : ?>
						<tr class="status-<?php echo esc_attr( $item['status'] ); ?>">
							<td class="status-icon">
								<?php if ( 'pass' === $item['status'] ) : ?>
									<i class="fa-solid fa-check-circle" style="color: #2e7d32;"></i>
								<?php elseif ( 'fail' === $item['status'] ) : ?>
									<i class="fa-solid fa-times-circle" style="color: #c62828;"></i>
								<?php elseif ( 'warning' === $item['status'] ) : ?>
									<i class="fa-solid fa-exclamation-triangle" style="color: #f57c00;"></i>
								<?php else : ?>
									<i class="fa-solid fa-info-circle" style="color: #1565c0;"></i>
								<?php endif; ?>
							</td>
							<td class="status-label"><?php echo esc_html( $item['label'] ); ?></td>
							<td class="status-value"><?php echo esc_html( $item['value'] ); ?></td>
							<td class="status-required"><?php echo esc_html( $item['required'] ?? '' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>

			<!-- Tracksies Plugins -->
			<div class="tracksies-status-section">
				<h3><?php esc_html_e( 'Tracksies Plugins', 'trustie' ); ?></h3>
				<table class="tracksies-status-table widefat striped">
					<?php foreach ( $system_info['tracksies'] as $key => $item ) : ?>
						<tr>
							<td class="status-icon">
								<i class="fa-solid fa-check-circle" style="color: #2e7d32;"></i>
							</td>
							<td class="status-label"><?php echo esc_html( $item['label'] ); ?></td>
							<td class="status-value"><?php echo esc_html( $item['value'] ); ?></td>
							<td class="status-required"></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( empty( $system_info['tracksies'] ) ) : ?>
						<tr>
							<td class="status-icon"><i class="fa-solid fa-info-circle" style="color: #1565c0;"></i></td>
							<td class="status-label" colspan="3"><?php esc_html_e( 'No Tracksies plugins detected', 'trustie' ); ?></td>
						</tr>
					<?php endif; ?>
				</table>
			</div>

			<!-- Active Theme -->
			<div class="tracksies-status-section">
				<h3><?php esc_html_e( 'Theme', 'trustie' ); ?></h3>
				<?php $theme = wp_get_theme(); ?>
				<table class="tracksies-status-table widefat striped">
					<tr>
						<td class="status-icon">
							<i class="fa-solid fa-palette" style="color: #757575;"></i>
						</td>
						<td class="status-label"><?php esc_html_e( 'Active Theme', 'trustie' ); ?></td>
						<td class="status-value"><?php echo esc_html( $theme->get( 'Name' ) . ' (' . $theme->get( 'Version' ) . ')' ); ?></td>
						<td class="status-required"></td>
					</tr>
					<?php if ( $theme->parent() ) : ?>
						<tr>
							<td class="status-icon"></td>
							<td class="status-label"><?php esc_html_e( 'Parent Theme', 'trustie' ); ?></td>
							<td class="status-value"><?php echo esc_html( $theme->parent()->get( 'Name' ) ); ?></td>
							<td class="status-required"></td>
						</tr>
					<?php endif; ?>
				</table>
			</div>
		</div>

		<!-- Styles and scripts enqueued via tracksies-settings-page handles. -->
		<?php
	}

	/**
	 * Get support export data.
	 *
	 * @return string Support export text.
	 */
	private function get_support_export() {
		global $wpdb;

		$output = "=== Tracksies Support Info ===\n\n";

		// WordPress info.
		$output .= "WordPress Version: " . get_bloginfo( 'version' ) . "\n";
		$output .= "Site URL: " . get_site_url() . "\n";
		$output .= "Home URL: " . get_home_url() . "\n";
		$output .= "Multisite: " . ( is_multisite() ? 'Yes' : 'No' ) . "\n\n";

		// PHP info.
		$output .= "PHP Version: " . phpversion() . "\n";
		$output .= "MySQL Version: " . $wpdb->db_version() . "\n";
		$output .= "Max Execution Time: " . ini_get( 'max_execution_time' ) . "\n";
		$output .= "Memory Limit: " . ini_get( 'memory_limit' ) . "\n";
		$output .= "Upload Max: " . ini_get( 'upload_max_filesize' ) . "\n\n";

		// Theme info.
		$theme = wp_get_theme();
		$output .= "Theme: " . $theme->get( 'Name' ) . " v" . $theme->get( 'Version' ) . "\n";
		if ( $theme->parent() ) {
			$output .= "Parent Theme: " . $theme->parent()->get( 'Name' ) . "\n";
		}
		$output .= "\n";

		// Tracksies plugins.
		$output .= "=== Tracksies Plugins ===\n";
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$output .= "Tracksies HQ: v" . TRACKSIES_HQ_VERSION . "\n";
		}
		if ( defined( 'TRACKSIES_PIPELINE_VERSION' ) ) {
			$output .= "Tracksies Pipeline: v" . TRACKSIES_PIPELINE_VERSION . "\n";
		}
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$output .= "Trustie Pro: v" . TRUSTIE_PRO_VERSION . "\n";
		}
		$output .= "\n";

		// Active plugins.
		$output .= "=== Active Plugins ===\n";
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active_plugins = get_option( 'active_plugins', array() );
		$all_plugins    = get_plugins();
		foreach ( $active_plugins as $plugin ) {
			if ( isset( $all_plugins[ $plugin ] ) ) {
				$output .= $all_plugins[ $plugin ]['Name'] . ' v' . $all_plugins[ $plugin ]['Version'] . "\n";
			}
		}

		// Features status.
		if ( function_exists( 'tracksies_features' ) ) {
			$output .= "\n=== Features Status ===\n";
			$features = tracksies_features()->get_features();
			foreach ( $features as $key => $feature ) {
				$status = tracksies_features()->is_enabled( $key ) ? 'ON' : 'OFF';
				$output .= $feature['label'] . ": " . $status . "\n";
			}
		}

		return $output;
	}

	/**
	 * AJAX: Toggle feature.
	 */
	public function ajax_toggle_feature() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		// Sanitize feature key - allow dots for hierarchical keys like "trustie.reviews".
		$feature = isset( $_POST['feature'] ) ? sanitize_text_field( wp_unslash( $_POST['feature'] ) ) : '';
		$feature = preg_replace( '/[^a-z0-9._-]/', '', strtolower( $feature ) );

		// Handle both formats: '1'/'0' (from inline JS) and 'true'/'false' (from admin.js).
		$enabled = isset( $_POST['enabled'] ) && filter_var( wp_unslash( $_POST['enabled'] ), FILTER_VALIDATE_BOOLEAN );

		if ( empty( $feature ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid request: empty feature.', 'trustie' ),
				'debug'   => array( 'feature' => $feature, 'enabled' => $enabled ),
			) );
		}

		if ( ! function_exists( 'tracksies_features' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid request: tracksies_features() not available.', 'trustie' ),
				'debug'   => array( 'feature' => $feature ),
			) );
		}

		$features_manager = tracksies_features();

		// Get state before save for debugging.
		$before = $features_manager->get_all();
		$before_value = isset( $before[ $feature ] ) ? $before[ $feature ] : 'not set';

		$features_manager->set( $feature, $enabled );

		// Get state after save for debugging.
		// Clear internal cache first to read fresh from DB.
		$after = get_option( 'tracksies_features', array() );
		$after_value = isset( $after[ $feature ] ) ? $after[ $feature ] : 'not set';

		// Build descendant states so JS can update toggles without a page reload.
		// Collects all children, grandchildren, etc. recursively.
		$child_states = array();
		$this->collect_descendant_states( $feature, $after, $features_manager, $child_states );

		wp_send_json_success( array(
			'message'      => __( 'Feature updated.', 'trustie' ),
			'child_states' => $child_states,
			'debug'        => array(
				'feature'      => $feature,
				'requested'    => $enabled,
				'before'       => $before_value,
				'after'        => $after_value,
				'option_saved' => $before_value !== $after_value || $before_value === $enabled,
			),
		) );
	}


	/**
	 * AJAX: Toggle debug for a plugin.
	 */
	public function ajax_toggle_debug() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin  = isset( $_POST['plugin'] ) ? sanitize_key( $_POST['plugin'] ) : '';
		$enabled = ! empty( $_POST['enabled'] );

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		// Verify plugin is valid.
		$available = Tracksies_Debug::get_available_plugins();
		if ( ! isset( $available[ $plugin ] ) ) {
			wp_send_json_error( __( 'Unknown plugin.', 'trustie' ) );
		}

		if ( $enabled ) {
			Tracksies_Debug::enable( $plugin );
		} else {
			Tracksies_Debug::disable( $plugin );
		}

		wp_send_json_success( array(
			'message' => $enabled
				? __( 'Debug logging enabled.', 'trustie' )
				: __( 'Debug logging disabled and log file cleaned up.', 'trustie' ),
		) );
	}

	/**
	 * Collect all descendant feature states recursively.
	 *
	 * @param string $parent_key       Parent feature key.
	 * @param array  $saved_states     Saved feature states from DB.
	 * @param object $features_manager Features manager instance.
	 * @param array  $result           Collected states (modified by reference).
	 */
	private function collect_descendant_states( $parent_key, $saved_states, $features_manager, &$result ) {
		$definitions = $features_manager->get_definitions();
		foreach ( $definitions as $key => $definition ) {
			if ( isset( $definition['parent'] ) && $definition['parent'] === $parent_key ) {
				$result[ $key ] = ! empty( $saved_states[ $key ] );
				$this->collect_descendant_states( $key, $saved_states, $features_manager, $result );
			}
		}
	}

	/**
	 * AJAX: Get debug log entries (for refresh).
	 */
	public function ajax_get_debug_log() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		$entries = Tracksies_Debug::get_log_entries( $plugin, 200 );

		// Render HTML for the log entries.
		ob_start();
		if ( empty( $entries ) ) {
			?>
			<div class="log-empty">
				<i class="fa-solid fa-file-circle-check"></i>
				<p><?php esc_html_e( 'No log entries yet. Activity will appear here when events occur.', 'trustie' ); ?></p>
			</div>
			<?php
		} else {
			foreach ( $entries as $entry ) {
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
				<?php
			}
		}
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * AJAX: Get raw log content for copy.
	 */
	public function ajax_get_raw_log() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		$log = Tracksies_Debug::get_raw_log( $plugin );

		wp_send_json_success( array( 'log' => $log ) );
	}

	/**
	 * AJAX: Get formatted log for support.
	 */
	public function ajax_get_support_log() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		$available = Tracksies_Debug::get_available_plugins();
		$plugin_label = isset( $available[ $plugin ] ) ? $available[ $plugin ]['label'] : $plugin;

		// Build support report.
		$log = "=== Tracksies Support Report ===\n";
		$log .= "Generated: " . current_time( 'Y-m-d H:i:s' ) . "\n";
		$log .= "Plugin: {$plugin_label}\n";
		$log .= "Site URL: " . get_site_url() . "\n\n";

		$log .= "=== Environment ===\n";
		$log .= "WordPress: " . get_bloginfo( 'version' ) . "\n";
		$log .= "PHP: " . phpversion() . "\n";
		if ( defined( 'WC_VERSION' ) ) {
			$log .= "WooCommerce: " . WC_VERSION . "\n";
		}
		$theme = wp_get_theme();
		$log .= "Theme: " . $theme->get( 'Name' ) . " v" . $theme->get( 'Version' ) . "\n\n";

		$log .= "=== Tracksies Plugins ===\n";
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$log .= "Tracksies HQ: v" . TRACKSIES_HQ_VERSION . "\n";
		}
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$log .= "Trustie Pro: v" . TRUSTIE_PRO_VERSION . "\n";
		} elseif ( defined( 'TRUSTIE_VERSION' ) ) {
			$log .= "Trustie Free: v" . TRUSTIE_VERSION . "\n";
		}
		if ( defined( 'TRACKSIES_PACKSIE_VERSION' ) ) {
			$log .= "Packsie: v" . TRACKSIES_PACKSIE_VERSION . "\n";
		}
		if ( defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$log .= "Squizzie: v" . TRACKSIES_SQUIZZIE_VERSION . "\n";
		}
		if ( defined( 'TRACKSIES_PIPESIE_VERSION' ) ) {
			$log .= "Pipesie: v" . TRACKSIES_PIPESIE_VERSION . "\n";
		}

		$log .= "\n=== Debug Log ({$plugin_label}) ===\n";
		$raw = Tracksies_Debug::get_raw_log( $plugin );
		// Limit to last 100KB to avoid 503 on shared hosting.
		if ( strlen( $raw ) > 102400 ) {
			$raw = "... (truncated, showing last 100KB) ...\n" . substr( $raw, -102400 );
		}
		$log .= $raw;

		wp_send_json_success( array( 'log' => $log ) );
	}

	/**
	 * AJAX: Clear debug log.
	 */
	public function ajax_clear_debug_log() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		Tracksies_Debug::clear_log( $plugin );

		// Return empty state HTML.
		$html = '<div class="log-empty">
			<i class="fa-solid fa-file-circle-check"></i>
			<p>' . esc_html__( 'Log cleared. New activity will appear here.', 'trustie' ) . '</p>
		</div>';

		wp_send_json_success( array( 'html' => $html ) );
	}

}

// Initialize.
add_action( 'plugins_loaded', array( 'Tracksies_Settings', 'get_instance' ), 15 );
