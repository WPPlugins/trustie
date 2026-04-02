<?php
/**
 * Plugin Name: Trustie
 * Plugin URI: https://docs.tracksies.com/docs/trustie-free/
 * Description: Reviews, testimonials, and Google reviews for WordPress. Display star ratings, collect testimonials, show Google Business reviews, and add a floating reviews widget — with or without WooCommerce.
 * Version: 1.1.9
 * Author: Tracksies
 * Author URI: https://tracksies.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: trustie
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * WC requires at least: 7.0
 * WC tested up to: 9.0
 *
 * @package Trustie
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// If Trustie Pro is active, Free should not load.
// Pro includes all Free functionality — running both causes conflicts.
$trustie_free_blocked = false;
if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
	$trustie_free_blocked = true;
} else {
	$trustie_active_plugins = get_option( 'active_plugins', array() );
	foreach ( $trustie_active_plugins as $trustie_p ) {
		if ( false !== strpos( $trustie_p, 'trustie-pro/' ) ) {
			$trustie_free_blocked = true;
			break;
		}
	}
	unset( $trustie_active_plugins, $trustie_p );
}

if ( $trustie_free_blocked ) {
	// Self-deactivate Free and show a notice so both don't linger as "active".
	add_action( 'admin_init', function () {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		if ( ! get_transient( 'trustie_free_blocked_by_pro' ) ) {
			set_transient( 'trustie_free_blocked_by_pro', true, 30 );
		}
	} );
	add_action( 'admin_notices', function () {
		if ( get_transient( 'trustie_free_blocked_by_pro' ) ) {
			delete_transient( 'trustie_free_blocked_by_pro' );
			echo '<div class="notice notice-warning is-dismissible"><p>';
			echo '<strong>' . esc_html__( 'Trustie Free was deactivated.', 'trustie' ) . '</strong> ';
			echo esc_html__( 'Trustie Pro is already active and includes all Free features. Your settings have been preserved.', 'trustie' );
			echo '</p></div>';
		}
	} );
	return;
}

/**
 * Plugin constants.
 */
if ( ! defined( 'TRUSTIE_VERSION' ) ) {
	define( 'TRUSTIE_VERSION', '1.1.9' );
}
if ( ! defined( 'TRUSTIE_PLUGIN_FILE' ) ) {
	define( 'TRUSTIE_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'TRUSTIE_PLUGIN_DIR' ) ) {
	define( 'TRUSTIE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'TRUSTIE_PLUGIN_URL' ) ) {
	define( 'TRUSTIE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'TRUSTIE_PLUGIN_BASENAME' ) ) {
	define( 'TRUSTIE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}

/**
 * Capability registry - simple "this plugin provides X" declarations.
 * Shared with other Tracksies plugins for efficient conditional display.
 */
global $tracksies_capabilities;
if ( ! isset( $tracksies_capabilities ) ) {
	$tracksies_capabilities = array();
}

if ( ! function_exists( 'tracksies_register_capability' ) ) {
	function tracksies_register_capability( $capability ) {
		global $tracksies_capabilities;
		$tracksies_capabilities[ $capability ] = true;
	}
}

if ( ! function_exists( 'tracksies_has_capability' ) ) {
	function tracksies_has_capability( $capability ) {
		global $tracksies_capabilities;
		return ! empty( $tracksies_capabilities[ $capability ] );
	}
}

// Register Trustie capabilities.
tracksies_register_capability( 'rating' );
tracksies_register_capability( 'widget' );

// Register shared classes with the version-aware loader.
// The loader picks the highest version across all active plugins and loads at plugins_loaded priority 4.
require_once TRUSTIE_PLUGIN_DIR . 'includes/shared/tracksies-shared-loader.php';
tracksies_register_shared( 'brand-hub',       '1.7.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-brand-hub.php' );
tracksies_register_shared( 'features',        '2.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-features.php' );
tracksies_register_shared( 'debug',           '1.4.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-debug.php' );
tracksies_register_shared( 'designer-api',    '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-designer-api.php' );
tracksies_register_shared( 'widget',          '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-trustie-widget.php' );
tracksies_register_shared( 'card-renderer',   '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-trustie-card-renderer.php' );
tracksies_register_shared( 'google',          '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-trustie-google.php' );
tracksies_register_shared( 'schema',          '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-trustie-schema.php' );
tracksies_register_shared( 'helpers',         '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-helpers.php' );
tracksies_register_shared( 'menu',            '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-menu.php' );
tracksies_register_shared( 'settings',        '1.3.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/class-tracksies-settings.php' );
tracksies_register_shared( 'email-style',     '1.0.0', TRUSTIE_PLUGIN_DIR . 'includes/shared/email-templates/class-tracksies-email-style.php' );

// Register Trustie Free features with the shared features system.
// Loaded at file-load time so action hooks are registered before the features class fires them.
require_once TRUSTIE_PLUGIN_DIR . 'includes/trustie-free-features.php';

/**
 * Initialize the plugin.
 */
function trustie_init() {
	// Translations are automatically loaded from wp-content/languages/plugins/ since WordPress 4.6.
	// No need to call load_plugin_textdomain() manually.

	// Shared classes are already loaded by the version-aware loader at plugins_loaded priority 4.

	// Initialize Brand Hub to output CSS variables on frontend.
	if ( class_exists( 'Tracksies_Brand_Hub' ) ) {
		Tracksies_Brand_Hub::get_instance();
	}

	// Debug class is now loaded from shared/ folder (synced from Tracksies HQ).
	// Log plugin initialization if debug function is available.
	// Only log if Pro is NOT active (to avoid duplicate messages).
	if ( function_exists( 'trustie_log' ) && ! defined( 'TRUSTIE_PRO_VERSION' ) ) {
		trustie_log( 'Trustie Free initialized', 'info', array(
			'version'     => TRUSTIE_VERSION,
			'woocommerce' => class_exists( 'WooCommerce' ) ? WC()->version : 'not installed',
		) );
	}

	// Load testimonials (works without WooCommerce).
	require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-testimonials.php';
	Trustie_Testimonials::get_instance();

	// Load Google Reviews (works without WooCommerce).
	// Class loaded by shared loader at plugins_loaded priority 4.
	Trustie_Google::get_instance();

	// Card renderer loaded by shared loader at plugins_loaded priority 4.

	// Load display features (reviews page, floating widget, shortcodes).
	// This must load even without WooCommerce for Google reviews and testimonials.
	require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-display.php';
	Trustie_Display::get_instance();

	// Load reviews page (tabs, AJAX load more, filtering).
	require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-reviews-page.php';
	Trustie_Reviews_Page::get_instance();

	// Load review request emails (must load outside is_admin for cron to work).
	if ( class_exists( 'WooCommerce' ) ) {
		require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-requests.php';
		Trustie_Requests::get_instance();
	}

	// Load admin settings - Trustie Free always has its own settings page
	// with Testimonials, Product Reviews, Google Reviews, and Floating Widget tabs.
	if ( is_admin() ) {
		require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-settings.php';
		Trustie_Settings::get_instance();

		// Load Designer integration (registers previews with shared Designer API).
		// This only activates when another plugin provides the Designer (Woo, Pro, Pipesie).
		require_once TRUSTIE_PLUGIN_DIR . 'admin/class-trustie-designer.php';

		// Load reviews admin list (basic approve/reject - Woo has advanced moderation queue).
		if ( class_exists( 'WooCommerce' ) ) {
			require_once TRUSTIE_PLUGIN_DIR . 'includes/class-trustie-admin.php';
			Trustie_Admin::get_instance();
		}
	}
}
// Priority 15 to ensure WooCommerce is loaded first (WC loads at priority 10).
add_action( 'plugins_loaded', 'trustie_init', 15 );

/**
 * Initialize the Appsero tracker.
 *
 * @return void
 */
function appsero_init_tracker_trustie() {

	if ( ! class_exists( 'Appsero\Client' ) ) {
		require_once __DIR__ . '/appsero/src/Client.php';
	}

	$client = new Appsero\Client( '0caaf649-5f48-45e4-bb70-7c28c4984aab', 'Trustie Free', __FILE__ );

	// Active insights — limited to environment data only.
	$client->insights()
		->notice( sprintf(
			/* translators: %s: plugin name */
			__( 'Help improve %s by sharing basic environment info (WordPress version, PHP version, active theme). No personal data is collected.', 'trustie' ),
			'<strong>Trustie</strong>'
		) )
		->init();

	// Strip tracking data down to environment essentials only.
	add_filter( 'trustie_tracker_data', function ( $data ) {
		return array(
			'url'              => $data['url'] ?? '',
			'hash'             => $data['hash'] ?? '',
			'server'           => $data['server'] ?? array(),
			'wp'               => $data['wp'] ?? array(),
			'project_version'  => $data['project_version'] ?? '',
			'tracking_skipped' => $data['tracking_skipped'] ?? false,
			'is_local'         => $data['is_local'] ?? false,
		);
	} );

}

appsero_init_tracker_trustie();

/**
 * Check if parent plugin (Tracksies HQ) is providing settings.
 *
 * When Tracksies HQ is active, it provides Brand Hub settings,
 * so we don't need our own settings page.
 *
 * @return bool True if parent settings are available.
 */
function trustie_has_parent_settings() {
	// Check if Tracksies HQ plugin is active (definitive check).
	// Note: We check the constant, not Tracksies_Brand_Hub class, because
	// Trustie Pro provides a fallback Tracksies_Brand_Hub for compatibility
	// when running standalone. Only the real HQ defines TRACKSIES_PLUGIN_FILE.
	if ( defined( 'TRACKSIES_PLUGIN_FILE' ) ) {
		return true;
	}

	return false;
}

/**
 * Check if this is Trustie Pro.
 *
 * @return bool True if Pro version.
 */
function trustie_is_pro() {
	return defined( 'TRUSTIE_PRO_VERSION' ) || class_exists( 'Trustie_Pro' );
}

/**
 * Declare HPOS compatibility.
 */
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
} );

/**
 * Plugin activation hook.
 */
function trustie_activate() {
	// Set default options if not already set.
	if ( false === get_option( 'trustie_settings' ) ) {
		update_option( 'trustie_settings', array(
			'star_color'       => '#FFB800',
			'star_empty_color' => '#E0E0E0',
			'star_size'        => 16,
			'show_count'       => true,
			'primary_color'    => '#332927',
		) );
	}

	// Flush rewrite rules on activation so any new rules take effect.
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'trustie_activate' );

/**
 * Plugin deactivation - clean up cron jobs.
 */
function trustie_deactivate() {
	$timestamp = wp_next_scheduled( 'trustie_send_requests' );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, 'trustie_send_requests' );
	}

	// Clean up rewrite rules so /reviews/ doesn't persist after deactivation.
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'trustie_deactivate' );

/**
 * Get plugin settings.
 *
 * Checks for Brand Hub settings (from Tracksies HQ) and uses those
 * as defaults for backwards compatibility when downgrading.
 *
 * @return array Settings array.
 */
if ( ! function_exists( 'trustie_get_settings' ) ) :
function trustie_get_settings() {
	$defaults = array(
		'star_color'              => '#FFB800',
		'star_empty_color'        => '#E0E0E0',
		'star_size'               => 16,
		'show_count'              => true,
		'primary_color'           => '#332927',
		'auto_approve_threshold'  => 4,
		'floating_widget_enabled' => true,
		'enable_shadows'          => true,
		'enable_hover'            => true,
		'border_radius'           => 'medium',
	);

	// Check for Brand Hub settings (backwards compatibility with Tracksies HQ).
	$brand_hub = get_option( 'tracksies_brand_hub', array() );
	if ( ! empty( $brand_hub ) ) {
		// Import rating settings from Brand Hub.
		if ( ! empty( $brand_hub['rating'] ) ) {
			if ( ! empty( $brand_hub['rating']['star_color'] ) ) {
				$defaults['star_color'] = $brand_hub['rating']['star_color'];
			}
			if ( ! empty( $brand_hub['rating']['star_empty_color'] ) ) {
				$defaults['star_empty_color'] = $brand_hub['rating']['star_empty_color'];
			}
			if ( ! empty( $brand_hub['rating']['star_size'] ) ) {
				$defaults['star_size'] = $brand_hub['rating']['star_size'];
			}
			if ( isset( $brand_hub['rating']['show_count'] ) ) {
				$defaults['show_count'] = $brand_hub['rating']['show_count'];
			}
		}
		// Also check colours.stars as Brand Hub uses that.
		if ( ! empty( $brand_hub['colours']['stars'] ) ) {
			$defaults['star_color'] = $brand_hub['colours']['stars'];
		}
		if ( ! empty( $brand_hub['colours']['primary'] ) ) {
			$defaults['primary_color'] = $brand_hub['colours']['primary'];
		}
		// Import UI styles from Brand Hub (shadows, animations, border radius).
		if ( isset( $brand_hub['ui_styles'] ) ) {
			// Shadows: 'none' = disabled, 'subtle'/'visible' = enabled.
			$shadows = $brand_hub['ui_styles']['shadows'] ?? 'subtle';
			$defaults['enable_shadows'] = ( 'none' !== $shadows );

			// Animations: boolean.
			$defaults['enable_hover'] = ! empty( $brand_hub['ui_styles']['animations'] );

			// Border radius.
			if ( ! empty( $brand_hub['ui_styles']['border_radius'] ) ) {
				$defaults['border_radius'] = $brand_hub['ui_styles']['border_radius'];
			}
		}
	}

	$settings = get_option( 'trustie_settings', array() );

	return wp_parse_args( $settings, $defaults );
}
endif;

/**
 * Apply auto-approve threshold to new reviews.
 *
 * When running standalone (not with Tracksies HQ), this hooks into the
 * comment approval process to auto-approve reviews that meet the star threshold.
 *
 * @param int|string $approved    Current approval status.
 * @param array      $commentdata Comment data.
 * @return int|string Modified approval status.
 */
function trustie_auto_approve( $approved, $commentdata ) {
	// Only apply when running standalone (Tracksies HQ has its own moderation).
	if ( trustie_has_parent_settings() ) {
		return $approved;
	}

	// Only apply to product reviews.
	if ( empty( $commentdata['comment_type'] ) || 'review' !== $commentdata['comment_type'] ) {
		return $approved;
	}

	// Check if this is a product.
	$post_type = get_post_type( $commentdata['comment_post_ID'] );
	if ( 'product' !== $post_type ) {
		return $approved;
	}

	// Get the rating from POST data (WooCommerce sends it as 'rating').
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WordPress core in wp_handle_comment_submission().
	$rating = isset( $_POST['rating'] ) ? absint( wp_unslash( $_POST['rating'] ) ) : 0;

	if ( $rating < 1 || $rating > 5 ) {
		return $approved;
	}

	// Get threshold setting.
	$settings  = trustie_get_settings();
	$threshold = isset( $settings['auto_approve_threshold'] ) ? absint( $settings['auto_approve_threshold'] ) : 4;

	// Auto-approve if rating meets threshold, otherwise hold for moderation.
	if ( $rating >= $threshold ) {
		return 1; // Approved.
	}

	return 0; // Hold for moderation.
}
add_filter( 'pre_comment_approved', 'trustie_auto_approve', 20, 2 );
