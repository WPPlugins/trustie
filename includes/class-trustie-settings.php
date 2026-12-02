<?php
/**
 * Settings page for Trustie (FREE).
 *
 * Provides standalone settings when running without Tracksies HQ/Woo.
 *
 * @package Trustie
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Prevent class redeclaration if already defined (Pro may load first).
if ( class_exists( 'Trustie_Settings' ) ) {
	return;
}

/**
 * Trustie Settings class.
 */
class Trustie_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Settings
	 */
	private static $instance = null;

	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	private $option_name = 'trustie_settings';

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Settings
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
		// Use priority 20 to ensure we run after Woo's menu registration (priority 10).
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . TRUSTIE_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );

		// AJAX handler for Designer save (both action names for shared JS compatibility).
		add_action( 'wp_ajax_trustie_save_designer', array( $this, 'ajax_save_designer' ) );
		add_action( 'wp_ajax_tracksies_save_designer', array( $this, 'ajax_save_designer' ) );
		add_action( 'wp_ajax_tracksies_get_preview', array( $this, 'ajax_get_preview' ) );

		// AJAX handlers for email queue.
		add_action( 'wp_ajax_trustie_free_send_email_now', array( $this, 'ajax_send_email_now' ) );
		add_action( 'wp_ajax_trustie_free_cancel_email', array( $this, 'ajax_cancel_email' ) );

		// AJAX handler for Google Reviews test.
		add_action( 'wp_ajax_trustie_test_google_connection', array( $this, 'ajax_test_google_connection' ) );

		// AJAX handlers for Features and Debug tabs.
		// Register both trustie and tracksies action names for compatibility with shared views.
		add_action( 'wp_ajax_trustie_toggle_feature', array( $this, 'ajax_toggle_feature' ) );
		add_action( 'wp_ajax_tracksies_toggle_feature', array( $this, 'ajax_toggle_feature' ) );
		add_action( 'wp_ajax_trustie_toggle_debug', array( $this, 'ajax_toggle_debug' ) );
		add_action( 'wp_ajax_tracksies_toggle_debug', array( $this, 'ajax_toggle_debug' ) );
		add_action( 'wp_ajax_trustie_clear_debug_log', array( $this, 'ajax_clear_debug_log' ) );
		add_action( 'wp_ajax_tracksies_clear_debug_log', array( $this, 'ajax_clear_debug_log' ) );
		add_action( 'wp_ajax_tracksies_get_debug_log', array( $this, 'ajax_get_debug_log' ) );
		add_action( 'wp_ajax_tracksies_get_raw_log', array( $this, 'ajax_get_raw_log' ) );
		add_action( 'wp_ajax_tracksies_get_support_log', array( $this, 'ajax_get_support_log' ) );
	}

	/**
	 * Add admin menu.
	 *
	 * When Tracksies HQ is active: No separate menu - uses Tracksies Designer, Features, etc.
	 * When Trustie Pro is active: Pro owns the Trustie admin page entirely; this class
	 * registers no menu, only its always-on AJAX handlers (which fire from the constructor).
	 * When standalone: Create own Trustie top-level menu with Designer and Settings.
	 */
	public function add_admin_menu() {
		// Trustie Pro registers its own Trustie admin page (Trustie_Pro_Admin_Page).
		// Letting this class also add `tracksies-trustie` submenu causes a duplicate
		// Settings UI to render alongside Pro's. AJAX handlers registered in the
		// constructor are unaffected by this early return. Note: while Free + Pro
		// are mutually exclusive at the plugin level, Pro bundles this class via
		// includes/testimonials/, so this code path DOES run inside Pro and the
		// gate is load-bearing — without it the sync from Free reintroduces the
		// duplicate UI (regression caught 2026-05-08, fa25a721 originally fixed it
		// in Pro's bundle, lost on a subsequent Free→Pro sync).
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			return;
		}

		// Check if any other Tracksies family plugin is already registering
		// the parent "Tracksies" menu (either via direct add_menu_page or
		// via the shared tracksies_menu()->maybe_register_parent() helper).
		// Without this list including every family plugin, Trustie Free
		// re-registers the 'tracksies' slug and WordPress renders TWO
		// top-level "Tracksies" menus side by side (caught 2026-05-25 on
		// docs.tracksies.com when Helpie was added alongside Trustie Free).
		$tracksies_menu_exists = defined( 'TRACKSIES_PLUGIN_FILE' )
			|| defined( 'TRUSTIE_PRO_VERSION' )
			|| defined( 'TRACKSIES_PIPESIE_VERSION' )
			|| defined( 'HELPIE_VERSION' )
			|| defined( 'TRACKSIES_PACKSIE_VERSION' )
			|| defined( 'TRACKSIES_PERKIE_VERSION' )
			|| defined( 'TRACKSIES_SQUIZZIE_VERSION' );

		if ( $tracksies_menu_exists ) {
			// Menu already exists - just add Trustie submenu for Trustie-specific settings.
			add_submenu_page(
				'tracksies',
				__( 'Trustie', 'trustie' ),
				__( 'Trustie', 'trustie' ),
				'manage_options',
				'tracksies-trustie',
				array( $this, 'render_trustie_settings_page' )
			);

			// Fallback Designer + Settings registration. The original deferred
			// branch assumed the detected sibling would provide these — which
			// is true for HQ / Trustie Pro / Pipesie. Helpie, Packsie, Perkie,
			// and Squizzie don't carry the standalone Designer/Settings pages.
			// Without this hook, Trustie Free + Helpie alone leaves the
			// "Tracksies" parent menu with no Designer item (regression caught
			// 2026-05-25 on docs.tracksies.com).
			//
			// Hooked at admin_menu priority 99 so any sibling that DOES
			// register Designer (at the default priority) wins the slug. Only
			// adds entries the global $submenu doesn't already contain.
			add_action( 'admin_menu', array( $this, 'maybe_register_fallback_submenus' ), 99 );
			return;
		}

		// Standalone: Create the Tracksies menu structure.
		// Uses same menu name and slugs as premium plugins for consistent UX.
		// When user adds any premium plugin, menu stays the same - just more features.
		add_menu_page(
			__( 'Tracksies', 'trustie' ),
			__( 'Tracksies', 'trustie' ),
			'manage_options',
			'tracksies',
			array( $this, 'render_designer_page' ),
			$this->get_menu_icon(),
			30
		);

		// Designer - main landing page.
		add_submenu_page(
			'tracksies',
			__( 'Designer', 'trustie' ),
			__( 'Designer', 'trustie' ),
			'manage_options',
			'tracksies',
			array( $this, 'render_designer_page' )
		);

		// Settings - Features, Debug tabs.
		add_submenu_page(
			'tracksies',
			__( 'Settings', 'trustie' ),
			__( 'Settings', 'trustie' ),
			'manage_options',
			'tracksies-settings',
			array( $this, 'render_settings_page' )
		);

		// Trustie - Trustie-specific settings (testimonials, reviews, etc.).
		add_submenu_page(
			'tracksies',
			__( 'Trustie', 'trustie' ),
			__( 'Trustie', 'trustie' ),
			'manage_options',
			'tracksies-trustie',
			array( $this, 'render_trustie_settings_page' )
		);
	}

	/**
	 * Fill in Designer + Settings submenus when no sibling registered them.
	 *
	 * Runs at admin_menu priority 99 — after every sibling has had a chance
	 * to register their own. Inspects the global $submenu to see what's
	 * already attached to the 'tracksies' parent and only adds the missing
	 * pieces. Trustie Free's own Designer + Settings pages provide the
	 * standalone-mode fallback; this method just makes them available when
	 * the parent menu was registered by a sibling that doesn't carry them
	 * (Helpie, Packsie, Perkie, Squizzie).
	 */
	public function maybe_register_fallback_submenus() {
		global $submenu;

		$existing_slugs = array();
		if ( isset( $submenu['tracksies'] ) && is_array( $submenu['tracksies'] ) ) {
			foreach ( $submenu['tracksies'] as $item ) {
				// Each item: [menu_title, capability, menu_slug, page_title, ...].
				if ( isset( $item[2] ) ) {
					$existing_slugs[] = (string) $item[2];
				}
			}
		}

		// Designer — the family's Designer slug is tracksies-designer (HQ,
		// Trustie Pro, and Pipesie all register it there). Deliberately NOT
		// the parent slug 'tracksies': WordPress auto-clones the parent into
		// $submenu['tracksies'] when a sibling adds its first submenu (so a
		// parent-slug existence check always "finds" one and skips the
		// fallback), Tracksies_Menu::remove_duplicate_submenu() strips slug
		// 'tracksies' again at priority 999, and the parent page hook renders
		// the menu helper's redirecting dashboard — three independent reasons
		// a parent-slug fallback can never actually appear.
		if ( ! in_array( 'tracksies-designer', $existing_slugs, true ) ) {
			add_submenu_page(
				'tracksies',
				__( 'Designer', 'trustie' ),
				__( 'Designer', 'trustie' ),
				'manage_options',
				'tracksies-designer',
				array( $this, 'render_designer_page' )
			);
		}

		// Settings — Features, Debug tabs.
		if ( ! in_array( 'tracksies-settings', $existing_slugs, true ) ) {
			add_submenu_page(
				'tracksies',
				__( 'Settings', 'trustie' ),
				__( 'Settings', 'trustie' ),
				'manage_options',
				'tracksies-settings',
				array( $this, 'render_settings_page' )
			);
		}
	}

	/**
	 * Get menu icon SVG.
	 *
	 * Uses the Trustie brand star icon.
	 *
	 * @return string Base64 encoded SVG icon.
	 */
	private function get_menu_icon() {
		// Trustie brand star - simplified for menu display.
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#f4af30" d="M19.1,7.77l-5.32-1.62-1.68-5.3c-.3-.94-1.56-1.15-2.14-.32l-3.18,4.56-5.56-.03c-1,0-1.57,1.14-.97,1.93l3.35,4.43-1.75,5.28c-.32.95.6,1.84,1.54,1.52l5.26-1.82,4.48,3.3c.79.59,1.94.01,1.92-.99l-.11-5.56,4.52-3.24c.81-.58.6-1.84-.35-2.13Z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Add settings link to plugins page.
	 *
	 * @param array $links Plugin action links.
	 * @return array Modified links.
	 */
	public function add_settings_link( $links ) {
		// Always point to Trustie settings under Tracksies menu.
		// Same slug whether standalone or with other plugins.
		$url = admin_url( 'admin.php?page=tracksies-trustie' );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . __( 'Settings', 'trustie' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register settings.
	 */
	public function register_settings() {
		register_setting(
			'trustie_settings',
			$this->option_name,
			array( $this, 'sanitize_settings' )
		);

		// Note: trustie_request_settings is saved manually via POST handler
		// in process_form_submissions(). Do NOT register it here — the
		// Appearance tab submits to options.php which processes ALL settings
		// in the group, resetting request settings to defaults.

		add_settings_section(
			'trustie_appearance',
			__( 'Appearance Settings', 'trustie' ),
			array( $this, 'render_section_description' ),
			'trustie'
		);

		add_settings_field(
			'star_color',
			__( 'Star Color', 'trustie' ),
			array( $this, 'render_color_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for' => 'star_color',
				'default'   => '#FFB800',
			)
		);

		add_settings_field(
			'star_empty_color',
			__( 'Empty Star Color', 'trustie' ),
			array( $this, 'render_color_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for' => 'star_empty_color',
				'default'   => '#E0E0E0',
			)
		);

		add_settings_field(
			'star_size',
			__( 'Star Size (px)', 'trustie' ),
			array( $this, 'render_number_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for' => 'star_size',
				'default'   => 16,
				'min'       => 10,
				'max'       => 48,
			)
		);

		add_settings_field(
			'primary_color',
			__( 'Primary Color', 'trustie' ),
			array( $this, 'render_color_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for'   => 'primary_color',
				'default'     => '#0073aa',
				'description' => __( 'Used for buttons and links.', 'trustie' ),
			)
		);

		add_settings_field(
			'show_count',
			__( 'Show Review Count', 'trustie' ),
			array( $this, 'render_checkbox_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for'   => 'show_count',
				'default'     => true,
				'description' => __( 'Display the number of reviews next to star ratings.', 'trustie' ),
			)
		);

		add_settings_field(
			'enable_shadows',
			__( 'Drop Shadows', 'trustie' ),
			array( $this, 'render_checkbox_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for'   => 'enable_shadows',
				'default'     => false,
				'description' => __( 'Add subtle shadows to review cards.', 'trustie' ),
			)
		);

		add_settings_field(
			'enable_hover',
			__( 'Hover Effects', 'trustie' ),
			array( $this, 'render_checkbox_field' ),
			'trustie',
			'trustie_appearance',
			array(
				'label_for'   => 'enable_hover',
				'default'     => false,
				'description' => __( 'Add lift effect when hovering over review cards.', 'trustie' ),
			)
		);

		// Moderation section.
		add_settings_section(
			'trustie_moderation',
			__( 'Moderation', 'trustie' ),
			array( $this, 'render_moderation_section_description' ),
			'trustie'
		);

		add_settings_field(
			'auto_approve_threshold',
			__( 'Auto-Approve Threshold', 'trustie' ),
			array( $this, 'render_threshold_field' ),
			'trustie',
			'trustie_moderation',
			array(
				'label_for' => 'auto_approve_threshold',
				'default'   => 4,
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Raw input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		// Preserve unknown keys so other settings tabs (widget, trustpilot,
		// etc.) can save their own keys to trustie_settings without being
		// silently stripped by the sanitize_option_trustie_settings filter
		// chain that register_setting() installs. The previous
		// rebuild-from-scratch pattern silently dropped every key not in
		// the 8-key Brand-Hub list, even when those keys were already
		// sanitized at the calling save handler's level.
		$sanitized = is_array( $input ) ? $input : array();

		$sanitized['star_color'] = isset( $input['star_color'] )
			? sanitize_hex_color( $input['star_color'] )
			: '#FFB800';

		$sanitized['star_empty_color'] = isset( $input['star_empty_color'] )
			? sanitize_hex_color( $input['star_empty_color'] )
			: '#E0E0E0';

		$sanitized['star_size'] = isset( $input['star_size'] )
			? absint( $input['star_size'] )
			: 16;
		$sanitized['star_size'] = max( 10, min( 48, $sanitized['star_size'] ) );

		$sanitized['primary_color'] = isset( $input['primary_color'] )
			? sanitize_hex_color( $input['primary_color'] )
			: '#0073aa';

		$sanitized['show_count'] = ! empty( $input['show_count'] );

		$sanitized['enable_shadows'] = ! empty( $input['enable_shadows'] );
		$sanitized['enable_hover'] = ! empty( $input['enable_hover'] );

		$sanitized['auto_approve_threshold'] = isset( $input['auto_approve_threshold'] )
			? absint( $input['auto_approve_threshold'] )
			: 4;
		$sanitized['auto_approve_threshold'] = max( 1, min( 5, $sanitized['auto_approve_threshold'] ) );

		return $sanitized;
	}

	/**
	 * Sanitize review request settings.
	 *
	 * @param array $input Raw input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_request_settings( $input ) {
		return array(
			'enabled'       => ! empty( $input['enabled'] ),
			'days_after'    => max( 1, min( 60, absint( $input['days_after'] ?? 7 ) ) ),
			'email_subject' => sanitize_text_field( $input['email_subject'] ?? '' ),
			'email_heading' => sanitize_text_field( $input['email_heading'] ?? '' ),
			'email_body'    => sanitize_textarea_field( $input['email_body'] ?? '' ),
			'button_text'   => sanitize_text_field( $input['button_text'] ?? '' ),
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Check for our pages.
		// Note: page slugs are 'tracksies', 'tracksies-settings', 'tracksies-trustie'
		// even in standalone mode (consistent with premium plugins).
		$our_pages = array(
			'toplevel_page_tracksies',           // Designer (standalone).
			'tracksies_page_tracksies',          // Designer (when other plugin adds menu).
			'tracksies_page_tracksies-settings', // Settings page.
			'tracksies_page_tracksies-trustie',  // Trustie-specific settings.
		);

		if ( ! in_array( $hook, $our_pages, true ) ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		// FontAwesome for icons (bundled locally for WordPress.org compliance).
		$fa_url = apply_filters( 'trustie_fontawesome_url', TRUSTIE_PLUGIN_URL . 'assets/css/fontawesome.css' );
		wp_enqueue_style(
			'trustie-fontawesome',
			$fa_url,
			array(),
			'6.5.1'
		);

		wp_enqueue_style(
			'trustie-admin',
			TRUSTIE_PLUGIN_URL . 'assets/css/admin.css',
			array( 'trustie-fontawesome' ),
			TRUSTIE_VERSION
		);

		// Admin settings-specific CSS (feature disabled, field mapping, redirects, etc.).
		wp_enqueue_style(
			'trustie-admin-settings',
			TRUSTIE_PLUGIN_URL . 'assets/css/trustie-admin.css',
			array( 'trustie-admin' ),
			TRUSTIE_VERSION
		);

		// Admin settings JS (CPT toggle, email queue, Google reviews).
		wp_enqueue_script(
			'trustie-admin-settings',
			TRUSTIE_PLUGIN_URL . 'assets/js/trustie-admin-settings.js',
			array( 'jquery' ),
			TRUSTIE_VERSION,
			true
		);

		wp_localize_script( 'trustie-admin-settings', 'trustieAdminSettings', array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'emailQueue' => array(
				'nonce'           => wp_create_nonce( 'trustie_email_queue' ),
				'sending'         => __( 'Sending...', 'trustie' ),
				'sendNow'         => __( 'Send Now', 'trustie' ),
				'sendFailed'      => __( 'Failed to send.', 'trustie' ),
				'cancelling'      => __( 'Cancelling...', 'trustie' ),
				'cancel'          => __( 'Cancel', 'trustie' ),
				'cancelConfirm'   => __( 'Cancel this email?', 'trustie' ),
				'cancelFailed'    => __( 'Failed to cancel.', 'trustie' ),
				'connectionError' => __( 'Connection error.', 'trustie' ),
			),
			'google'     => array(
				'nonce'            => wp_create_nonce( 'trustie_google_test' ),
				'testing'          => __( 'Testing...', 'trustie' ),
				'connected'        => __( 'Connected!', 'trustie' ),
				'stars'            => __( 'stars', 'trustie' ),
				'reviews'          => __( 'reviews', 'trustie' ),
				'saveReminder'     => __( 'These details aren\'t saved yet. Click Save Google Settings to keep them.', 'trustie' ),
				'connectionFailed' => __( 'Connection failed.', 'trustie' ),
				'connectionError'  => __( 'Connection error.', 'trustie' ),
			),
		) );

		// Shared HQ CSS variables (required for toggles, cards, etc.).
		wp_enqueue_style(
			'tracksies-variables',
			TRUSTIE_PLUGIN_URL . 'includes/shared/admin/assets/css/variables.css',
			array(),
			TRUSTIE_VERSION
		);

		// Shared components CSS (toggles, cards, etc.).
		wp_enqueue_style(
			'tracksies-components',
			TRUSTIE_PLUGIN_URL . 'includes/shared/admin/assets/css/components.css',
			array( 'tracksies-variables' ),
			TRUSTIE_VERSION
		);

		// Designer-specific assets (only on Designer page).
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page navigation, no data processing.
		if ( 'tracksies' === $page ) {
			// HQ Designer CSS (registered by Brand Hub).
			wp_enqueue_style( 'tracksies-hq-designer' );

			// Media uploader for logo upload.
			wp_enqueue_media();

			// Shared Designer JS.
			wp_enqueue_script(
				'tracksies-designer',
				TRUSTIE_PLUGIN_URL . 'admin/assets/js/designer.js',
				array( 'jquery', 'wp-color-picker' ),
				TRUSTIE_VERSION,
				true
			);

			wp_localize_script( 'tracksies-designer', 'tracksiesDesigner', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'trustie_designer' ),
				'strings' => array(
					'saving'      => __( 'Saving...', 'trustie' ),
					'saved'       => __( 'Settings saved!', 'trustie' ),
					'error'       => __( 'Error saving settings.', 'trustie' ),
					'colorCopied' => __( 'Color copied!', 'trustie' ),
					'uploadLogo'  => __( 'Select Logo', 'trustie' ),
					'useLogo'     => __( 'Use this logo', 'trustie' ),
				),
			) );
		}
	}

	/**
	 * Render Designer page.
	 *
	 * Modern Designer interface matching Trustie Pro's look.
	 */
	public function render_designer_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		include TRUSTIE_PLUGIN_DIR . 'admin/views/designer.php';
	}

	/**
	 * AJAX: Save Designer settings.
	 *
	 * Saves to both tracksies_brand_hub (for Pro compatibility)
	 * and trustie_settings (for backward compatibility).
	 */
	public function ajax_save_designer() {
		// Accept nonce from both form field and JS-appended param.
		if ( ! check_ajax_referer( 'trustie_designer', 'trustie_designer_nonce', false ) ) {
			check_ajax_referer( 'trustie_designer', 'nonce' );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		// Get current brand hub settings.
		$brand_hub = get_option( 'tracksies_brand_hub', array() );

		// Get posted brand hub data.
		if ( isset( $_POST['brand_hub'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Existence check only, data sanitized below.
			$posted = wp_unslash( $_POST['brand_hub'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			if ( ! is_array( $posted ) ) {
				$posted = array();
			}

			// Business info.
			if ( isset( $posted['business'] ) && is_array( $posted['business'] ) ) {
				if ( ! isset( $brand_hub['business'] ) ) {
					$brand_hub['business'] = array();
				}
				if ( isset( $posted['business']['name'] ) ) {
					$brand_hub['business']['name'] = sanitize_text_field( $posted['business']['name'] );
				}
				if ( isset( $posted['business']['tagline'] ) ) {
					$brand_hub['business']['tagline'] = sanitize_text_field( $posted['business']['tagline'] );
				}
			}

			// Logos.
			if ( isset( $posted['logos'] ) && is_array( $posted['logos'] ) ) {
				if ( ! isset( $brand_hub['logos'] ) ) {
					$brand_hub['logos'] = array();
				}
				foreach ( $posted['logos'] as $variant => $logo_data ) {
					$variant = sanitize_key( $variant );
					if ( is_array( $logo_data ) ) {
						$brand_hub['logos'][ $variant ] = array(
							'url'   => isset( $logo_data['url'] ) ? esc_url_raw( $logo_data['url'] ) : '',
							'width' => isset( $logo_data['width'] ) ? absint( $logo_data['width'] ) : 200,
						);
					}
				}
			}

			// Colours.
			if ( isset( $posted['colours'] ) && is_array( $posted['colours'] ) ) {
				if ( ! isset( $brand_hub['colours'] ) ) {
					$brand_hub['colours'] = array();
				}
				foreach ( $posted['colours'] as $key => $value ) {
					$brand_hub['colours'][ sanitize_key( $key ) ] = sanitize_hex_color( $value );
				}
			}

			// Rating settings.
			if ( isset( $posted['rating'] ) && is_array( $posted['rating'] ) ) {
				if ( ! isset( $brand_hub['rating'] ) ) {
					$brand_hub['rating'] = array();
				}
				if ( isset( $posted['rating']['star_size'] ) ) {
					$brand_hub['rating']['star_size'] = max( 12, min( 48, absint( $posted['rating']['star_size'] ) ) );
				}
				if ( isset( $posted['rating']['star_color'] ) ) {
					$brand_hub['rating']['star_color'] = sanitize_hex_color( $posted['rating']['star_color'] );
				}
				if ( isset( $posted['rating']['star_empty_color'] ) ) {
					$brand_hub['rating']['star_empty_color'] = sanitize_hex_color( $posted['rating']['star_empty_color'] );
				}
				$brand_hub['rating']['show_count'] = ! empty( $posted['rating']['show_count'] );
			}

			// UI Styles.
			if ( isset( $posted['ui_styles'] ) ) {
				if ( ! isset( $brand_hub['ui_styles'] ) ) {
					$brand_hub['ui_styles'] = array();
				}
				// Shadows: select dropdown with values none/subtle/visible.
				// Previously coerced via ! empty() which always evaluated true for any
				// non-empty string ('none', 'subtle', 'visible'), so the saved value
				// collapsed to 'subtle' regardless of user choice.
				if ( isset( $posted['ui_styles']['shadows'] ) ) {
					$valid_shadows = array( 'none', 'subtle', 'visible' );
					$shadow_val = sanitize_key( $posted['ui_styles']['shadows'] );
					$brand_hub['ui_styles']['shadows'] = in_array( $shadow_val, $valid_shadows, true ) ? $shadow_val : 'none';
				}
				// Animations/hover.
				$brand_hub['ui_styles']['animations'] = ! empty( $posted['ui_styles']['animations'] );
				// Border radius: select dropdown with values none/subtle/medium/rounded.
				// Previously whitelisted small/large which weren't in the form options,
				// so 'subtle' and 'rounded' selections silently fell back to 'medium'.
				if ( isset( $posted['ui_styles']['border_radius'] ) ) {
					$valid_radii = array( 'none', 'subtle', 'medium', 'rounded' );
					$radius = sanitize_key( $posted['ui_styles']['border_radius'] );
					$brand_hub['ui_styles']['border_radius'] = in_array( $radius, $valid_radii, true ) ? $radius : 'medium';
				}
			}
		}

		// Save brand hub settings.
		update_option( 'tracksies_brand_hub', $brand_hub );

		// Also update trustie_settings for backward compatibility.
		$trustie = get_option( 'trustie_settings', array() );

		// Map brand hub values to trustie_settings keys.
		if ( ! empty( $brand_hub['colours']['stars'] ) ) {
			$trustie['star_color'] = $brand_hub['colours']['stars'];
		}
		if ( ! empty( $brand_hub['colours']['rating_bar_bg'] ) ) {
			$trustie['star_empty_color'] = $brand_hub['colours']['rating_bar_bg'];
		}
		if ( ! empty( $brand_hub['colours']['primary'] ) ) {
			$trustie['primary_color'] = $brand_hub['colours']['primary'];
		}
		if ( isset( $brand_hub['rating']['star_size'] ) ) {
			$trustie['star_size'] = $brand_hub['rating']['star_size'];
		}
		if ( isset( $brand_hub['rating']['show_count'] ) ) {
			$trustie['show_count'] = $brand_hub['rating']['show_count'];
		}
		if ( isset( $brand_hub['ui_styles']['shadows'] ) ) {
			$trustie['enable_shadows'] = ( 'none' !== $brand_hub['ui_styles']['shadows'] );
		}
		if ( isset( $brand_hub['ui_styles']['animations'] ) ) {
			$trustie['enable_hover'] = $brand_hub['ui_styles']['animations'];
		}
		if ( isset( $brand_hub['ui_styles']['border_radius'] ) ) {
			$trustie['border_radius'] = $brand_hub['ui_styles']['border_radius'];
		}

		// Sync widget colors to trustie_settings for Pro downgrade compatibility.
		if ( ! empty( $brand_hub['colours']['widget_header_bg'] ) ) {
			$trustie['widget_header_bg'] = $brand_hub['colours']['widget_header_bg'];
		}
		if ( ! empty( $brand_hub['colours']['widget_header_text'] ) ) {
			$trustie['widget_header_text'] = $brand_hub['colours']['widget_header_text'];
		}
		if ( ! empty( $brand_hub['colours']['button_bg'] ) ) {
			$trustie['button_bg'] = $brand_hub['colours']['button_bg'];
		}
		if ( ! empty( $brand_hub['colours']['button_text'] ) ) {
			$trustie['button_text'] = $brand_hub['colours']['button_text'];
		}

		// Get Trustie-specific settings (like auto_approve_threshold).
		if ( isset( $_POST['trustie'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Existence check only, data sanitized below.
			$posted_trustie = wp_unslash( $_POST['trustie'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			if ( ! is_array( $posted_trustie ) ) {
				$posted_trustie = array();
			}
			if ( isset( $posted_trustie['auto_approve_threshold'] ) ) {
				$trustie['auto_approve_threshold'] = max( 1, min( 5, absint( $posted_trustie['auto_approve_threshold'] ) ) );
			}
		}

		update_option( 'trustie_settings', $trustie );

		wp_send_json_success( array( 'message' => __( 'Settings saved!', 'trustie' ) ) );
	}

	/**
	 * AJAX: Get Designer preview HTML.
	 *
	 * Returns preview content for the Designer preview iframe.
	 */
	public function ajax_get_preview() {
		check_ajax_referer( 'trustie_designer', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'trustie' ) );
		}

		$preview_type = isset( $_GET['preview_type'] ) ? sanitize_key( $_GET['preview_type'] ) : '';
		$brand_hub    = Tracksies_Brand_Hub::get_instance();
		$settings     = $brand_hub->get_settings();
		$css_vars     = $brand_hub->get_css_variables();

		// Check for API-registered preview callbacks.
		if ( function_exists( 'tracksies_designer_api' ) ) {
			$designer_api = tracksies_designer_api();
			$previews     = $designer_api->get_previews();

			$callback = null;
			foreach ( $previews as $group => $group_previews ) {
				if ( isset( $group_previews[ $preview_type ] ) && isset( $group_previews[ $preview_type ]['callback'] ) ) {
					$callback = $group_previews[ $preview_type ]['callback'];
					break;
				}
			}
		}

		// Captured theme font data (font family, stylesheet URLs, @font-face CSS).
		$captured_fonts = $brand_hub->get_captured_theme_fonts();

		// Block theme global styles (WordPress 5.9+ — includes @font-face from theme.json).
		$global_styles_css = '';
		if ( function_exists( 'wp_get_global_stylesheet' ) ) {
			$global_styles_css = wp_get_global_stylesheet( array( 'variables', 'presets' ) );
		}

		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title><?php esc_html_e( 'Preview', 'trustie' ); ?></title>
			<?php
			// Inline FontAwesome CSS for WP.org compliance (no <link> tags in standalone docs).
			// Filterable so Pro can point at the shared full-FA file on disk.
			$fa_path = apply_filters( 'trustie_fontawesome_dir', TRUSTIE_PLUGIN_DIR . 'assets/css/fontawesome.css' );
			if ( file_exists( $fa_path ) ) :
				global $wp_filesystem;
				if ( ! function_exists( 'WP_Filesystem' ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
				}
				if ( WP_Filesystem() && $wp_filesystem ) :
					$fa_css = $wp_filesystem->get_contents( $fa_path );
					if ( $fa_css ) :
						// Rewrite relative webfont URLs to absolute (inline CSS resolves against page URL, not CSS file).
						$fa_css = str_replace( 'url(./webfonts/', 'url(' . TRUSTIE_PLUGIN_URL . 'assets/css/webfonts/', $fa_css );
			?>
			<style id="fontawesome-inline"><?php echo wp_kses( $fa_css, array() ); ?></style>
			<?php
					endif;
				endif;
			endif;
			// Theme font @font-face CSS is inlined in the <style> block below
			// via $captured_fonts['font_face_css'] — no external <link> tags needed.
			?>
			<style>
				<?php if ( $captured_fonts && ! empty( $captured_fonts['font_face_css'] ) ) : ?>
					<?php echo wp_kses( $captured_fonts['font_face_css'], array() ); ?>
				<?php endif; ?>
				<?php if ( ! empty( $global_styles_css ) ) : ?>
					<?php echo wp_kses( $global_styles_css, array() ); ?>
				<?php endif; ?>
				<?php echo wp_kses( $css_vars, array() ); ?>
				* { box-sizing: border-box; }
				body {
					font-size: var(--tracksies-font-size-base, 16px);
					line-height: 1.5;
					margin: 0;
					padding: 20px;
					background: var(--tracksies-color-background, #f9fafb);
					color: var(--tracksies-color-text, #1f2937);
				}
				/* Preview component styles - matches Brand Hub get_base_styles(site). */
				.preview-card {
					background: var(--tracksies-color-surface, #f9fafb);
					border: 1px solid var(--tracksies-color-border, #e5e7eb);
					border-radius: var(--tracksies-radius-medium, 8px);
					padding: 20px;
					margin-bottom: 16px;
				}
				.preview-card h3, .preview-card h4 {
					margin: 0 0 10px;
					font-family: var(--tracksies-font-heading, system-ui);
					color: var(--tracksies-color-text, #1f2937);
				}
				.preview-card h3 { font-size: 1.125em; }
				.preview-card h4 { font-size: 1em; }
				.preview-card p { margin: 0; color: var(--tracksies-color-text-light, #6b7280); }
				.preview-stars {
					color: var(--tracksies-rating-star-color, #f59e0b);
					font-size: var(--tracksies-rating-star-size, 18px);
				}
				.preview-stars .empty,
				.preview-stars .fa-star-half-stroke { color: var(--tracksies-rating-star-empty, #e5e7eb); }
				.preview-btn {
					display: inline-block; padding: 10px 20px;
					background: var(--tracksies-color-primary, #3b82f6); color: #fff;
					border-radius: var(--tracksies-radius-small, 6px);
					text-decoration: none; font-weight: 500;
				}
				.preview-btn:hover { opacity: 0.9; }
				.preview-avatar {
					width: 48px; height: 48px; border-radius: 50%;
					background: var(--tracksies-color-primary, #3b82f6); color: #fff;
					display: flex; align-items: center; justify-content: center;
					font-weight: 600; font-size: 18px; overflow: hidden;
				}
				.preview-avatar img { width: 100%; height: 100%; object-fit: cover; }
				.reviewer-name { font-weight: 600; color: var(--tracksies-color-text, #1f2937); }
				.reviewer-badge { font-size: 13px; color: var(--tracksies-color-text-light, #6b7280); }
				.review-meta { font-size: 12px; color: var(--tracksies-color-text-light, #6b7280); }
				.preview-empty { text-align: center; padding: 40px 20px; color: var(--tracksies-color-text-light, #6b7280); }
			</style>
		</head>
		<body>
			<?php
			if ( ! empty( $callback ) && is_callable( $callback ) ) {
				echo wp_kses_post( call_user_func( $callback, $settings ) );
			} else {
				// Default preview: review card.
				$this->render_default_preview( $settings );
			}
			?>
		</body>
		</html>
		<?php
		wp_die();
	}

	/**
	 * Render default preview content for the Designer.
	 *
	 * @param array $settings Brand Hub settings.
	 */
	private function render_default_preview( $settings ) {
		$colours = isset( $settings['colours'] ) ? $settings['colours'] : array();
		$primary = ! empty( $colours['primary'] ) ? $colours['primary'] : '#3b82f6';
		$stars   = ! empty( $colours['stars'] ) ? $colours['stars'] : '#f59e0b';
		$surface = ! empty( $colours['surface'] ) ? $colours['surface'] : '#ffffff';
		$border  = ! empty( $colours['border'] ) ? $colours['border'] : '#e5e7eb';
		$text    = ! empty( $colours['text'] ) ? $colours['text'] : '#1f2937';
		$text_lt = ! empty( $colours['text_light'] ) ? $colours['text_light'] : '#6b7280';
		?>
		<?php
		$preview_css = '.preview-card {'
			. 'background:' . esc_attr( $surface ) . ';'
			. 'border:1px solid ' . esc_attr( $border ) . ';'
			. 'border-radius:var(--tracksies-radius-medium,8px);'
			. 'padding:20px;margin-bottom:20px;}'
			. '.preview-stars{color:' . esc_attr( $stars ) . ';font-size:18px;margin-bottom:8px;}'
			. '.preview-text{color:' . esc_attr( $text ) . ';margin-bottom:8px;font-style:italic;}'
			. '.preview-author{color:' . esc_attr( $text_lt ) . ';font-size:13px;}'
			. '.preview-btn{display:inline-block;background:' . esc_attr( $primary ) . ';color:#fff;'
			. 'padding:10px 20px;border-radius:var(--tracksies-radius-small,4px);'
			. 'text-decoration:none;font-weight:600;margin-top:16px;}'
			. '.preview-section{margin-bottom:24px;}'
			. '.preview-label{font-size:11px;text-transform:uppercase;letter-spacing:0.5px;'
			. 'color:' . esc_attr( $text_lt ) . ';margin-bottom:8px;font-weight:600;}';
		wp_register_style( 'trustie-preview-colors', false, array(), TRUSTIE_VERSION );
		wp_enqueue_style( 'trustie-preview-colors' );
		wp_add_inline_style( 'trustie-preview-colors', wp_kses( $preview_css, array() ) );
		?>

		<div class="preview-section">
			<div class="preview-label"><?php esc_html_e( 'Review Card', 'trustie' ); ?></div>
			<div class="preview-card">
				<div class="preview-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
				<div class="preview-text">"Great product, exactly what I needed! Fast shipping and excellent quality."</div>
				<div class="preview-author">&mdash; Sarah M. &bull; <?php esc_html_e( 'Verified Purchase', 'trustie' ); ?></div>
			</div>
		</div>

		<div class="preview-section">
			<div class="preview-label"><?php esc_html_e( 'Button', 'trustie' ); ?></div>
			<a href="#" class="preview-btn" onclick="return false;"><?php esc_html_e( 'Write a Review', 'trustie' ); ?></a>
		</div>

		<div class="preview-section">
			<div class="preview-label"><?php esc_html_e( 'Review Card', 'trustie' ); ?></div>
			<div class="preview-card">
				<div class="preview-stars">&#9733;&#9733;&#9733;&#9733;&#9734;</div>
				<div class="preview-text">"Really happy with my purchase. Would recommend!"</div>
				<div class="preview-author">&mdash; John D.</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler to send a review request email immediately.
	 */
	public function ajax_send_email_now() {
		check_ajax_referer( 'trustie_email_queue', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		if ( ! $order_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'trustie' ) ) );
		}

		// Get the requests instance and send the email.
		$requests = Trustie_Requests::get_instance();
		$result   = $requests->send_email_now( $order_id );

		if ( $result ) {
			Tracksies_Debug::info( 'trustie', 'Review request email manually sent for order #' . $order_id );
			wp_send_json_success( array( 'message' => __( 'Email sent successfully.', 'trustie' ) ) );
		} else {
			Tracksies_Debug::error( 'trustie', 'Manual review request email failed for order #' . $order_id );
			wp_send_json_error( array( 'message' => __( 'Failed to send email.', 'trustie' ) ) );
		}
	}

	/**
	 * AJAX handler to cancel a pending review request email.
	 */
	public function ajax_cancel_email() {
		check_ajax_referer( 'trustie_email_queue', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		if ( ! $order_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid order ID.', 'trustie' ) ) );
		}

		// Get the requests instance and cancel the email.
		$requests = Trustie_Requests::get_instance();
		$result   = $requests->cancel_email( $order_id );

		if ( $result ) {
			Tracksies_Debug::info( 'trustie', 'Review request email manually cancelled for order #' . $order_id );
			wp_send_json_success( array( 'message' => __( 'Email cancelled.', 'trustie' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to cancel email.', 'trustie' ) ) );
		}
	}

	/**
	 * AJAX handler to test Google Places API connection.
	 */
	public function ajax_test_google_connection() {
		check_ajax_referer( 'trustie_google_test', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		// Test the details as typed when the screen sends them, so a key can be
		// checked before it is saved; fall back to the saved ones. Matches the
		// shared Trustie_Google handler, which answers this same action.
		$settings = get_option( 'tracksies_settings', array() );
		$api_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : ( $settings['google_places_api_key'] ?? '' );
		$place_id = isset( $_POST['place_id'] ) ? sanitize_text_field( wp_unslash( $_POST['place_id'] ) ) : ( $settings['google_place_id'] ?? '' );

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter an API key first.', 'trustie' ) ) );
		}

		if ( empty( $place_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a Place ID first.', 'trustie' ) ) );
		}

		// Test the API connection using Places API (New).
		$url = 'https://places.googleapis.com/v1/places/' . $place_id;

		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'headers' => array(
				'Content-Type'     => 'application/json',
				'X-Goog-Api-Key'   => $api_key,
				'X-Goog-FieldMask' => 'displayName,rating,userRatingCount',
			),
		) );

		if ( is_wp_error( $response ) ) {
			Tracksies_Debug::error( 'trustie', 'Google Places API connection test failed — ' . $response->get_error_message() );
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		// Check for API errors (new API returns error object).
		if ( empty( $body ) || isset( $body['error'] ) ) {
			$error = $body['error']['message'] ?? __( 'Unknown error. Check your API key and Place ID.', 'trustie' );
			Tracksies_Debug::error( 'trustie', 'Google Places API connection test error — ' . $error );
			wp_send_json_error( array( 'message' => $error ) );
		}

		$place_name = $body['displayName']['text'] ?? '';
		Tracksies_Debug::info( 'trustie', 'Google Places API connection test successful — "' . $place_name . '" (' . ( $body['userRatingCount'] ?? 0 ) . ' reviews)' );

		wp_send_json_success(
			array(
				'message' => __( 'Connected successfully!', 'trustie' ),
				'name'    => $place_name,
				'rating'  => $body['rating'] ?? 0,
				'reviews' => $body['userRatingCount'] ?? 0,
				'count'   => $body['userRatingCount'] ?? 0,
			)
		);
	}

	/**
	 * Get Trustie settings.
	 *
	 * @return array Settings array.
	 */
	private function get_settings() {
		return get_option( $this->option_name, array() );
	}

	/**
	 * Render message when a feature is disabled.
	 *
	 * @param string $feature_name Human-readable feature name.
	 */
	private function render_feature_disabled_message( $feature_name ) {
		?>
		<div class="trustie-feature-disabled">
			<div class="disabled-icon">
				<i class="fa-solid fa-toggle-off"></i>
			</div>
			<div class="disabled-text">
				<h3><?php echo esc_html( $feature_name ); ?></h3>
				<p><?php esc_html_e( 'This feature is currently disabled. Enable it in the Features tab to access these settings.', 'trustie' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=tracksies-trustie&tab=settings&section=features' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Go to Features', 'trustie' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Check if a feature is enabled.
	 *
	 * @param string $feature Feature key (e.g., 'trustie_free.google_reviews').
	 * @return bool True if enabled.
	 */
	private function is_feature_enabled( $feature ) {
		// If shared Tracksies_Features class is available (Woo active), use it.
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			return tracksies_feature_enabled( $feature );
		}

		// Otherwise, check local settings.
		$settings = $this->get_settings();
		$local_key = str_replace( 'trustie_free.', '', $feature );
		$features = isset( $settings['features'] ) ? $settings['features'] : array();

		// Default to true for most features.
		$defaults = array(
			'testimonials'    => true,
			'reviews'         => true,
			'google_reviews'  => true,
			'floating_widget' => true,
		);

		return isset( $features[ $local_key ] ) ? (bool) $features[ $local_key ] : ( $defaults[ $local_key ] ?? true );
	}

	/**
	 * AJAX handler to toggle a feature on/off.
	 */
	public function ajax_toggle_feature() {
		// Accept both trustie_admin and tracksies_admin nonces for compatibility with shared views.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'trustie_admin' ) && ! wp_verify_nonce( $nonce, 'tracksies_admin' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Security check failed.', 'trustie' ),
				'debug'   => 'nonce_failed',
			) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permission denied.', 'trustie' ),
				'debug'   => 'no_permission',
			) );
		}

		// Don't use sanitize_key() - it strips dots which breaks hierarchical keys.
		// Instead, sanitize manually while preserving dots.
		$feature = isset( $_POST['feature'] ) ? sanitize_text_field( wp_unslash( $_POST['feature'] ) ) : '';
		$feature = preg_replace( '/[^a-z0-9._-]/', '', strtolower( $feature ) );
		$enabled = isset( $_POST['enabled'] ) ? absint( wp_unslash( $_POST['enabled'] ) ) : 0;

		if ( empty( $feature ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid feature.', 'trustie' ),
				'debug'   => 'empty_feature',
			) );
		}

		// If shared Tracksies_Features class is available (Woo active), use it.
		if ( class_exists( 'Tracksies_Features' ) ) {
			$features = Tracksies_Features::get_instance();
			// Feature key might already have 'trustie_free.' prefix or be short form.
			// If short form (no dot), add the namespace.
			if ( strpos( $feature, '.' ) === false ) {
				$full_key = 'trustie_free.' . $feature;
			} else {
				$full_key = $feature;
			}
			$features->set( $full_key, (bool) $enabled );
			wp_send_json_success( array(
				'saved_via' => 'shared_features',
				'key'       => $full_key,
				'enabled'   => (bool) $enabled,
			) );
		}

		// Otherwise, save to Trustie's own settings (standalone mode).
		// Extract short key for local storage (remove namespace if present).
		$local_key = str_replace( 'trustie_free.', '', $feature );
		$settings = $this->get_settings();
		if ( ! isset( $settings['features'] ) ) {
			$settings['features'] = array();
		}
		$settings['features'][ $local_key ] = (bool) $enabled;
		update_option( $this->option_name, $settings );

		wp_send_json_success( array(
			'saved_via' => 'local_settings',
			'key'       => $local_key,
			'enabled'   => (bool) $enabled,
		) );
	}

	/**
	 * Verify debug AJAX nonce (accepts both tracksies_admin and trustie_admin).
	 */
	private function check_debug_nonce() {
		if ( ! check_ajax_referer( 'tracksies_admin', 'nonce', false ) ) {
			check_ajax_referer( 'trustie_admin', 'nonce' );
		}
	}

	/**
	 * AJAX handler to toggle debug logging.
	 */
	public function ajax_toggle_debug() {
		if ( ! check_ajax_referer( 'tracksies_admin', 'nonce', false ) ) {
			check_ajax_referer( 'trustie_admin', 'nonce' );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin  = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : '';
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
	 * AJAX: Get debug log entries (for refresh).
	 */
	public function ajax_get_debug_log() {
		if ( ! check_ajax_referer( 'tracksies_admin', 'nonce', false ) ) {
			check_ajax_referer( 'trustie_admin', 'nonce' );
		}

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
	 *
	 * Nonce verification: Accepts either 'tracksies_admin' or 'trustie_admin' nonce
	 * because this handler is shared between Trustie (standalone) and Tracksies HQ.
	 * The first check uses die=false to allow fallback to the second nonce action.
	 */
	public function ajax_get_raw_log() {
		if ( ! check_ajax_referer( 'tracksies_admin', 'nonce', false ) ) {
			check_ajax_referer( 'trustie_admin', 'nonce' );
		}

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
		// Nonce verified in check_debug_nonce() which calls check_ajax_referer().
		$this->check_debug_nonce();

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in check_debug_nonce() above.

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		$available    = Tracksies_Debug::get_available_plugins();
		$plugin_label = isset( $available[ $plugin ] ) ? $available[ $plugin ]['label'] : $plugin;

		$log  = "=== Tracksies Support Report ===\n";
		$log .= 'Generated: ' . current_time( 'Y-m-d H:i:s' ) . "\n";
		$log .= "Plugin: {$plugin_label}\n";
		$log .= 'Site URL: ' . get_site_url() . "\n\n";

		$log .= "=== Environment ===\n";
		$log .= 'WordPress: ' . get_bloginfo( 'version' ) . "\n";
		$log .= 'PHP: ' . phpversion() . "\n";
		if ( defined( 'WC_VERSION' ) ) {
			$log .= 'WooCommerce: ' . WC_VERSION . "\n";
		}
		$theme = wp_get_theme();
		$log  .= 'Theme: ' . $theme->get( 'Name' ) . ' v' . $theme->get( 'Version' ) . "\n\n";

		$log .= "=== Tracksies Plugins ===\n";
		if ( defined( 'TRUSTIE_VERSION' ) ) {
			$log .= 'Trustie Free: v' . TRUSTIE_VERSION . "\n";
		}

		$log .= "\n=== Debug Log ({$plugin_label}) ===\n";
		$log .= Tracksies_Debug::get_raw_log( $plugin );

		wp_send_json_success( array( 'log' => $log ) );
	}

	/**
	 * AJAX handler to clear the debug log.
	 */
	public function ajax_clear_debug_log() {
		// Nonce verified in check_debug_nonce() which calls check_ajax_referer().
		$this->check_debug_nonce();

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'trustie' ) );
		}

		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			wp_send_json_error( __( 'Debug system not available.', 'trustie' ) );
		}

		$plugin = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in check_debug_nonce() above.

		if ( empty( $plugin ) ) {
			wp_send_json_error( __( 'Invalid plugin.', 'trustie' ) );
		}

		Tracksies_Debug::clear_log( $plugin );

		$html = '<div class="log-empty">
			<i class="fa-solid fa-file-circle-check"></i>
			<p>' . esc_html__( 'Log cleared. New activity will appear here.', 'trustie' ) . '</p>
		</div>';

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Render section description.
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__( 'Customize how star ratings and reviews appear on your site.', 'trustie' ) . '</p>';
	}

	/**
	 * Render color field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_color_field( $args ) {
		$settings = trustie_get_settings();
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : $args['default'];
		?>
		<input
			type="text"
			class="trustie-color-picker"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			data-default-color="<?php echo esc_attr( $args['default'] ); ?>"
		>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render number field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_number_field( $args ) {
		$settings = trustie_get_settings();
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : $args['default'];
		?>
		<input
			type="number"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			min="<?php echo esc_attr( $args['min'] ); ?>"
			max="<?php echo esc_attr( $args['max'] ); ?>"
			class="small-text"
		>
		<?php
	}

	/**
	 * Render checkbox field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( $args ) {
		$settings = trustie_get_settings();
		$checked  = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : $args['default'];
		?>
		<label>
			<input
				type="checkbox"
				id="<?php echo esc_attr( $args['label_for'] ); ?>"
				name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>"
				value="1"
				<?php checked( $checked, true ); ?>
			>
			<?php if ( ! empty( $args['description'] ) ) : ?>
				<?php echo esc_html( $args['description'] ); ?>
			<?php endif; ?>
		</label>
		<?php
	}

	/**
	 * Render moderation section description.
	 */
	public function render_moderation_section_description() {
		echo '<p>' . esc_html__( 'Control how reviews are moderated before appearing on your site.', 'trustie' ) . '</p>';
	}

	/**
	 * Render threshold field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_threshold_field( $args ) {
		$settings = trustie_get_settings();
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : $args['default'];
		?>
		<select
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>"
		>
			<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
				<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $value, $i ); ?>>
					<?php echo esc_html( $i ); ?> <?php echo esc_html( _n( 'star', 'stars', $i, 'trustie' ) ); ?> <?php esc_html_e( 'and above', 'trustie' ); ?>
				</option>
			<?php endfor; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Reviews with this rating or higher will be auto-approved. Lower ratings go to Pending for manual review.', 'trustie' ); ?>
		</p>
		<?php
	}

	/**
	 * Render settings page.
	 *
	 * Contains Testimonials, Review Requests, and Import tabs.
	 * Appearance settings are now in the Designer page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle form submissions.
		$this->handle_form_submissions();

		// Get current tab - default to features.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'features'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation, no data processing.

		// Build base URL for tabs - always tracksies-settings.
		$base_url = admin_url( 'admin.php?page=tracksies-settings' );

		// Designer URL — tracksies-designer when any plugin registered the
		// family Designer page (sibling or our priority-99 fallback); in
		// standalone mode the Designer is the parent landing page itself.
		$designer_url = menu_page_url( 'tracksies-designer', false );
		if ( ! $designer_url ) {
			$designer_url = admin_url( 'admin.php?page=tracksies' );
		}

		// Show updated message.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress settings API uses this parameter.
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error(
				'trustie_messages',
				'trustie_message',
				__( 'Settings Saved', 'trustie' ),
				'updated'
			);
		}

		settings_errors( 'trustie_messages' );

		?>
		<div class="wrap tracksies-settings">
			<h1><?php esc_html_e( 'Settings', 'trustie' ); ?></h1>

			<p class="description" style="margin-bottom: 15px;">
				<?php
				printf(
					/* translators: %1$s: link to Designer, %2$s: link to Trustie settings */
					esc_html__( 'Configure features and debug settings. For styling, visit the %1$s. For Trustie-specific settings, visit %2$s.', 'trustie' ),
					'<a href="' . esc_url( $designer_url ) . '">' . esc_html__( 'Designer', 'trustie' ) . '</a>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=tracksies-trustie' ) ) . '">' . esc_html__( 'Trustie', 'trustie' ) . '</a>'
				);
				?>
			</p>

			<!-- Tabs - Features and Debug only (Tracksies Settings structure) -->
			<nav class="nav-tab-wrapper tracksies-tabs">
				<a href="<?php echo esc_url( $base_url . '&tab=features' ); ?>"
				   class="nav-tab <?php echo 'features' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Features', 'trustie' ); ?>
				</a>
				<a href="<?php echo esc_url( $base_url . '&tab=debug' ); ?>"
				   class="nav-tab <?php echo 'debug' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Debug', 'trustie' ); ?>
				</a>
			</nav>

			<div class="tracksies-content">
				<div class="tracksies-main">
					<?php
					switch ( $current_tab ) {
						case 'debug':
							$this->render_debug_tab();
							break;
						case 'features':
						default:
							$this->render_features_tab();
							break;
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Trustie settings page under Tracksies menu.
	 *
	 * When Tracksies HQ is active, this renders only Trustie-specific tabs.
	 * Features and Debug are in Tracksies > Settings (shared).
	 */
	public function render_trustie_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle form submissions.
		$this->handle_form_submissions();

		// Get current tab - default to display.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'display'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation, no data processing.

		// Build base URL for tabs - page is tracksies-trustie under Tracksies menu.
		$base_url = admin_url( 'admin.php?page=tracksies-trustie' );

		// Shared pages in Tracksies. Designer lives at tracksies-designer when
		// any plugin registered it (sibling or our fallback); standalone keeps
		// the parent landing page.
		$designer_url = menu_page_url( 'tracksies-designer', false );
		if ( ! $designer_url ) {
			$designer_url = admin_url( 'admin.php?page=tracksies' );
		}
		$features_url = admin_url( 'admin.php?page=tracksies-settings&tab=features' );

		// Show updated message.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress settings API uses this parameter.
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error(
				'trustie_messages',
				'trustie_message',
				__( 'Settings Saved', 'trustie' ),
				'updated'
			);
		}

		settings_errors( 'trustie_messages' );

		// Check feature states for conditional tabs.
		$testimonials_enabled = $this->is_feature_enabled( 'trustie_free.testimonials' );
		$google_enabled       = $this->is_feature_enabled( 'trustie_free.google_reviews' );
		$widget_enabled       = $this->is_feature_enabled( 'trustie_free.floating_widget' );
		$reviews_enabled      = class_exists( 'WooCommerce' ) && $this->is_feature_enabled( 'trustie_free.reviews' );
		$import_enabled       = $this->is_feature_enabled( 'trustie_free.import_tools' );
		$moderation_enabled   = $this->is_feature_enabled( 'trustie_free.moderation' );
		?>
		<div class="wrap tracksies-settings">
			<h1>
				<img src="<?php echo esc_url( TRUSTIE_PLUGIN_URL . 'assets/images/trustie-star.svg' ); ?>" alt="" class="trustie-brand-icon" style="height: 28px; width: auto; vertical-align: middle; margin-right: 8px;">
				<?php esc_html_e( 'Trustie Settings', 'trustie' ); ?>
			</h1>

			<p class="description" style="margin-bottom: 15px;">
				<?php
				printf(
					/* translators: %1$s: link to Designer, %2$s: link to Features */
					esc_html__( 'Configure Trustie-specific settings below. For styling, visit the %1$s. For feature toggles, visit %2$s.', 'trustie' ),
					'<a href="' . esc_url( $designer_url ) . '">' . esc_html__( 'Designer', 'trustie' ) . '</a>',
					'<a href="' . esc_url( $features_url ) . '">' . esc_html__( 'Tracksies Settings', 'trustie' ) . '</a>'
				);
				?>
			</p>

			<!-- Tabs - only Trustie-specific tabs, Features and Debug are in Tracksies Settings -->
			<nav class="nav-tab-wrapper tracksies-tabs">
				<a href="<?php echo esc_url( $base_url . '&tab=display' ); ?>"
				   class="nav-tab <?php echo esc_attr( 'display' === $current_tab ? 'nav-tab-active' : '' ); ?>">
					<i class="fa-solid fa-palette" aria-hidden="true"></i>
					<?php esc_html_e( 'Display', 'trustie' ); ?>
				</a>
				<?php if ( $testimonials_enabled ) : ?>
				<a href="<?php echo esc_url( $base_url . '&tab=testimonials' ); ?>"
				   class="nav-tab <?php echo esc_attr( 'testimonials' === $current_tab ? 'nav-tab-active' : '' ); ?>">
					<i class="fa-solid fa-quote-left" aria-hidden="true"></i>
					<?php esc_html_e( 'Testimonials', 'trustie' ); ?>
				</a>
				<?php endif; ?>
				<?php if ( $reviews_enabled ) : ?>
					<a href="<?php echo esc_url( $base_url . '&tab=reviews' ); ?>"
					   class="nav-tab <?php echo esc_attr( 'reviews' === $current_tab ? 'nav-tab-active' : '' ); ?>">
						<i class="fa-solid fa-star" aria-hidden="true"></i>
						<?php esc_html_e( 'Product Reviews', 'trustie' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $google_enabled ) : ?>
					<a href="<?php echo esc_url( $base_url . '&tab=google' ); ?>"
					   class="nav-tab <?php echo esc_attr( 'google' === $current_tab ? 'nav-tab-active' : '' ); ?>">
						<i class="fa-brands fa-google" aria-hidden="true"></i>
						<?php esc_html_e( 'Google Reviews', 'trustie' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $widget_enabled ) : ?>
					<a href="<?php echo esc_url( $base_url . '&tab=widget' ); ?>"
					   class="nav-tab <?php echo esc_attr( 'widget' === $current_tab ? 'nav-tab-active' : '' ); ?>">
						<i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
						<?php esc_html_e( 'Floating Widget', 'trustie' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $moderation_enabled ) : ?>
				<a href="<?php echo esc_url( $base_url . '&tab=moderation' ); ?>"
				   class="nav-tab <?php echo esc_attr( 'moderation' === $current_tab ? 'nav-tab-active' : '' ); ?>">
					<i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
					<?php esc_html_e( 'Moderation', 'trustie' ); ?>
				</a>
				<?php endif; ?>
				<?php if ( $import_enabled ) : ?>
					<a href="<?php echo esc_url( $base_url . '&tab=import' ); ?>"
					   class="nav-tab <?php echo esc_attr( 'import' === $current_tab ? 'nav-tab-active' : '' ); ?>">
						<i class="fa-solid fa-file-import" aria-hidden="true"></i>
						<?php esc_html_e( 'Import', 'trustie' ); ?>
					</a>
				<?php endif; ?>
			</nav>

			<div class="trustie-content">
				<div class="trustie-main">
					<?php
					switch ( $current_tab ) {
						case 'display':
							$this->render_display_tab();
							break;
						case 'testimonials':
							if ( ! $testimonials_enabled ) {
								$this->render_feature_disabled_message( __( 'Testimonials', 'trustie' ) );
							} else {
								$this->render_testimonials_tab();
							}
							break;
						case 'reviews':
							if ( ! $reviews_enabled ) {
								$this->render_feature_disabled_message( __( 'Product Reviews', 'trustie' ) );
							} else {
								$this->render_reviews_tab();
							}
							break;
						case 'google':
							if ( ! $google_enabled ) {
								$this->render_feature_disabled_message( __( 'Google Reviews', 'trustie' ) );
							} else {
								$this->render_google_reviews_tab();
							}
							break;
						case 'widget':
							if ( ! $widget_enabled ) {
								$this->render_feature_disabled_message( __( 'Floating Widget', 'trustie' ) );
							} else {
								$this->render_floating_widget_tab();
							}
							break;
						case 'moderation':
							if ( ! $moderation_enabled ) {
								$this->render_feature_disabled_message( __( 'Moderation', 'trustie' ) );
							} else {
								$this->render_moderation_tab();
							}
							break;
						case 'import':
							if ( ! $import_enabled ) {
								$this->render_feature_disabled_message( __( 'Import Tools', 'trustie' ) );
							} else {
								$this->render_import_tab();
							}
							break;
						default:
							$this->render_testimonials_tab();
							break;
					}
					?>
				</div>

				<div class="trustie-sidebar">
					<?php if ( $testimonials_enabled ) : ?>
					<div class="trustie-card">
						<h3><?php esc_html_e( 'Testimonial Shortcodes', 'trustie' ); ?></h3>
						<ul class="shortcode-list">
							<li><code>[trustie_testimonial_form]</code><br><small><?php esc_html_e( 'Testimonial submission form', 'trustie' ); ?></small></li>
							<li><code>[trustie_testimonials]</code><br><small><?php esc_html_e( 'Display testimonials list', 'trustie' ); ?></small></li>
							<li><code>[trustie_testimonial_slider]</code><br><small><?php esc_html_e( 'Testimonial carousel', 'trustie' ); ?></small></li>
						</ul>
					</div>
					<?php endif; ?>

					<div class="trustie-card">
						<h3><?php esc_html_e( 'Reviews Page Shortcodes', 'trustie' ); ?></h3>
						<ul class="shortcode-list">
							<li><code>[trustie_reviews_page]</code><br><small><?php esc_html_e( 'Full reviews page with tabs and pagination', 'trustie' ); ?></small></li>
							<li><code>[trustie_all_reviews]</code><br><small><?php esc_html_e( 'Reviews grid across all sources', 'trustie' ); ?></small></li>
						</ul>
						<p class="description" style="margin-top: 8px;">
							<?php esc_html_e( 'Includes testimonials, Google reviews, and product reviews when those features are enabled.', 'trustie' ); ?>
						</p>
					</div>

					<?php if ( $google_enabled ) : ?>
					<div class="trustie-card">
						<h3><?php esc_html_e( 'Google Reviews', 'trustie' ); ?></h3>
						<p class="description">
							<?php esc_html_e( 'Google reviews appear inside the Reviews Page shortcodes above. No separate shortcode is needed — configure them on the Google Reviews tab.', 'trustie' ); ?>
						</p>
					</div>
					<?php endif; ?>

					<?php if ( $reviews_enabled ) : ?>
					<div class="trustie-card">
						<h3><?php esc_html_e( 'Product Review Shortcodes', 'trustie' ); ?></h3>
						<ul class="shortcode-list">
							<li><code>[trustie_rating]</code><br><small><?php esc_html_e( 'Star rating for current product', 'trustie' ); ?></small></li>
							<li><code>[trustie_reviews]</code><br><small><?php esc_html_e( 'Reviews list with form', 'trustie' ); ?></small></li>
							<li><code>[trustie_review_form]</code><br><small><?php esc_html_e( 'Standalone review submission form', 'trustie' ); ?></small></li>
						</ul>
					</div>
					<?php endif; ?>

				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render appearance tab.
	 */
	private function render_appearance_tab() {
		?>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'trustie_settings' );
			do_settings_sections( 'trustie' );
			submit_button();
			?>
		</form>

		<div class="trustie-preview">
			<h2><?php esc_html_e( 'Preview', 'trustie' ); ?></h2>
			<div class="preview-box">
				<?php
				$settings = trustie_get_settings();
				$star_color = esc_attr( $settings['star_color'] );
				$empty_color = esc_attr( $settings['star_empty_color'] );
				$size = absint( $settings['star_size'] );
				?>
				<div class="preview-stars" style="font-size: <?php echo esc_attr( $size ); ?>px;">
					<span style="color: <?php echo esc_attr( $star_color ); ?>;">&#9733;&#9733;&#9733;&#9733;</span><span style="color: <?php echo esc_attr( $empty_color ); ?>;">&#9734;</span>
					<?php if ( $settings['show_count'] ) : ?>
						<span class="preview-count">(24)</span>
					<?php endif; ?>
				</div>
				<p class="preview-label"><?php esc_html_e( 'Sample 4-star rating', 'trustie' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Display tab.
	 *
	 * General display settings like reviews page designation.
	 */
	private function render_display_tab() {
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$reviews_page_id = ! empty( $layout_settings['reviews_page_id'] ) ? absint( $layout_settings['reviews_page_id'] ) : 0;

		// Get all pages for dropdown.
		$pages = get_pages( array(
			'post_status' => 'publish',
			'sort_column' => 'post_title',
			'sort_order'  => 'ASC',
		) );
		?>
		<h2>
			<span class="dashicons dashicons-visibility" style="color: #2271b1;"></span>
			<?php esc_html_e( 'Display Settings', 'trustie' ); ?>
		</h2>
		<p class="description">
			<?php esc_html_e( 'Configure how and where reviews are displayed on your site.', 'trustie' ); ?>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_layout_settings', 'trustie_layout_nonce' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="reviews_page_id"><?php esc_html_e( 'Reviews Page', 'trustie' ); ?></label>
					</th>
					<td>
						<select name="layout_settings[reviews_page_id]" id="reviews_page_id">
							<option value=""><?php esc_html_e( '— Select a page —', 'trustie' ); ?></option>
							<?php foreach ( $pages as $page ) : ?>
								<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $reviews_page_id, $page->ID ); ?>>
									<?php echo esc_html( $page->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Select a page to display all reviews. The page content will be replaced with the reviews display.', 'trustie' ); ?>
						</p>
						<?php if ( $reviews_page_id ) : ?>
							<p>
								<a href="<?php echo esc_url( get_permalink( $reviews_page_id ) ); ?>" target="_blank" class="button button-secondary">
									<?php esc_html_e( 'View Reviews Page', 'trustie' ); ?>
								</a>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="testimonials_page_layout"><?php esc_html_e( 'Card Layout', 'trustie' ); ?></label>
					</th>
					<td>
						<?php $current_layout = $layout_settings['testimonials_page_layout'] ?? 'grid'; ?>
						<select name="layout_settings[testimonials_page_layout]" id="testimonials_page_layout">
							<option value="grid" <?php selected( $current_layout, 'grid' ); ?>><?php esc_html_e( 'Grid', 'trustie' ); ?></option>
							<option value="list" <?php selected( $current_layout, 'list' ); ?>><?php esc_html_e( 'List', 'trustie' ); ?></option>
							<option value="masonry" <?php selected( $current_layout, 'masonry' ); ?>><?php esc_html_e( 'Masonry', 'trustie' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Default layout for review and testimonial cards. Can be overridden per shortcode.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Card Columns', 'trustie' ); ?></label>
					</th>
					<td>
						<?php
						$cols_desktop = absint( $layout_settings['testimonials_page_columns'] ?? 3 ) ?: 3;
						$cols_tablet  = absint( $layout_settings['testimonials_page_columns_tablet'] ?? 2 ) ?: 2;
						$cols_mobile  = absint( $layout_settings['testimonials_page_columns_mobile'] ?? 1 ) ?: 1;
						?>
						<label for="testimonials_page_columns" style="display:inline-block; margin-right:16px;">
							<?php esc_html_e( 'Desktop', 'trustie' ); ?>
							<select name="layout_settings[testimonials_page_columns]" id="testimonials_page_columns">
								<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
									<option value="<?php echo (int) $i; ?>" <?php selected( $cols_desktop, $i ); ?>><?php echo (int) $i; ?></option>
								<?php endfor; ?>
							</select>
						</label>
						<label for="testimonials_page_columns_tablet" style="display:inline-block; margin-right:16px;">
							<?php esc_html_e( 'Tablet', 'trustie' ); ?>
							<select name="layout_settings[testimonials_page_columns_tablet]" id="testimonials_page_columns_tablet">
								<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
									<option value="<?php echo (int) $i; ?>" <?php selected( $cols_tablet, $i ); ?>><?php echo (int) $i; ?></option>
								<?php endfor; ?>
							</select>
						</label>
						<label for="testimonials_page_columns_mobile" style="display:inline-block;">
							<?php esc_html_e( 'Phone', 'trustie' ); ?>
							<select name="layout_settings[testimonials_page_columns_mobile]" id="testimonials_page_columns_mobile">
								<?php for ( $i = 1; $i <= 2; $i++ ) : ?>
									<option value="<?php echo (int) $i; ?>" <?php selected( $cols_mobile, $i ); ?>><?php echo (int) $i; ?></option>
								<?php endfor; ?>
							</select>
						</label>
						<p class="description">
							<?php esc_html_e( 'Number of columns for review and testimonial cards at each breakpoint. Tablet kicks in below 1024px; phone below 650px. Per-shortcode columns attribute overrides the desktop default.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Display Settings', 'trustie' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Render moderation tab — surfaces pending reviews and testimonials with
	 * direct links into the WP-native moderation UI.
	 */
	private function render_moderation_tab() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live count.
		$pending_reviews = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			 WHERE comment_type = 'review' AND comment_approved = '0'"
		);
		$pending_testimonials = (int) wp_count_posts( 'trustie_testimonial' )->pending;

		$reviews_recent = get_comments( array(
			'type'    => 'review',
			'status'  => '0', // pending
			'number'  => 10,
			'orderby' => 'comment_date',
			'order'   => 'DESC',
		) );
		$testimonials_recent = get_posts( array(
			'post_type'      => 'trustie_testimonial',
			'post_status'    => 'pending',
			'posts_per_page' => 10,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		?>
		<div class="trustie-intro-box" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 15px 20px; margin-bottom: 25px;">
			<h3 style="margin: 0 0 8px; color: #1d2327;"><?php esc_html_e( 'Moderation Queue', 'trustie' ); ?></h3>
			<p style="margin: 0; color: #50575e;">
				<?php esc_html_e( 'Review and approve pending submissions before they appear publicly. Approve, edit, or trash from WordPress comments / posts UI.', 'trustie' ); ?>
			</p>
		</div>

		<div class="trustie-moderation-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
			<div class="trustie-card" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px;">
				<h2 style="margin-top: 0;">
					<i class="fa-solid fa-star" aria-hidden="true" style="color: #F4AF30;"></i>
					<?php esc_html_e( 'Product Reviews', 'trustie' ); ?>
					<?php if ( $pending_reviews > 0 ) : ?>
						<span class="trustie-badge" style="background:#d63638; color:#fff; padding:2px 8px; border-radius:10px; font-size:12px; vertical-align:middle;"><?php echo (int) $pending_reviews; ?></span>
					<?php endif; ?>
				</h2>
				<p>
					<?php
					if ( $pending_reviews > 0 ) {
						printf(
							/* translators: %d: pending count */
							esc_html( _n( '%d review awaiting approval.', '%d reviews awaiting approval.', $pending_reviews, 'trustie' ) ),
							(int) $pending_reviews
						);
					} else {
						esc_html_e( 'No reviews awaiting approval.', 'trustie' );
					}
					?>
				</p>
				<?php if ( ! empty( $reviews_recent ) ) : ?>
					<ul style="margin: 0 0 16px; padding-left: 18px;">
						<?php foreach ( $reviews_recent as $c ) : ?>
							<li>
								<strong><?php echo esc_html( $c->comment_author ); ?></strong> —
								<a href="<?php echo esc_url( admin_url( 'comment.php?action=editcomment&c=' . absint( $c->comment_ID ) ) ); ?>"><?php echo esc_html( wp_trim_words( $c->comment_content, 8 ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p style="margin: 0;">
					<a href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_type=review&comment_status=moderated' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Review Pending', 'trustie' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_type=review' ) ); ?>" class="button" style="margin-left: 8px;">
						<?php esc_html_e( 'All Reviews', 'trustie' ); ?>
					</a>
				</p>
			</div>

			<div class="trustie-card" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px;">
				<h2 style="margin-top: 0;">
					<i class="fa-solid fa-quote-left" aria-hidden="true" style="color: #F4AF30;"></i>
					<?php esc_html_e( 'Testimonials', 'trustie' ); ?>
					<?php if ( $pending_testimonials > 0 ) : ?>
						<span class="trustie-badge" style="background:#d63638; color:#fff; padding:2px 8px; border-radius:10px; font-size:12px; vertical-align:middle;"><?php echo (int) $pending_testimonials; ?></span>
					<?php endif; ?>
				</h2>
				<p>
					<?php
					if ( $pending_testimonials > 0 ) {
						printf(
							/* translators: %d: pending count */
							esc_html( _n( '%d testimonial awaiting approval.', '%d testimonials awaiting approval.', $pending_testimonials, 'trustie' ) ),
							(int) $pending_testimonials
						);
					} else {
						esc_html_e( 'No testimonials awaiting approval.', 'trustie' );
					}
					?>
				</p>
				<?php if ( ! empty( $testimonials_recent ) ) : ?>
					<ul style="margin: 0 0 16px; padding-left: 18px;">
						<?php foreach ( $testimonials_recent as $t ) : ?>
							<li>
								<strong><?php echo esc_html( get_post_meta( $t->ID, '_trustie_name', true ) ?: $t->post_title ); ?></strong> —
								<a href="<?php echo esc_url( get_edit_post_link( $t->ID ) ); ?>"><?php echo esc_html( wp_trim_words( $t->post_content, 8 ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p style="margin: 0;">
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=trustie_testimonial&post_status=pending' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Review Pending', 'trustie' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=trustie_testimonial' ) ); ?>" class="button" style="margin-left: 8px;">
						<?php esc_html_e( 'All Testimonials', 'trustie' ); ?>
					</a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Testimonials List sub-tab — recent testimonials of any status,
	 * with status badge + quick-link to the WP edit page.
	 */
	private function render_testimonials_list_subtab( $only_pending = false ) {
		$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		$per_page = 20;
		$statuses = $only_pending ? array( 'pending' ) : array( 'publish', 'pending', 'draft', 'private' );
		$query    = new WP_Query( array(
			'post_type'      => 'trustie_testimonial',
			'post_status'    => $statuses,
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$posts       = $query->posts;
		$total_pages = (int) $query->max_num_pages;
		?>
		<?php if ( ! $only_pending ) : ?>
			<p style="margin: 0 0 16px;">
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=trustie_testimonial' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Add New Testimonial', 'trustie' ); ?>
				</a>
			</p>
		<?php endif; ?>
		<?php if ( empty( $posts ) ) : ?>
			<p><em><?php echo esc_html( $only_pending ? __( 'No testimonials awaiting moderation.', 'trustie' ) : __( 'No testimonials yet.', 'trustie' ) ); ?></em></p>
			<?php return; ?>
		<?php endif; ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Author', 'trustie' ); ?></th>
					<th><?php esc_html_e( 'Excerpt', 'trustie' ); ?></th>
					<th style="width: 90px;"><?php esc_html_e( 'Rating', 'trustie' ); ?></th>
					<th style="width: 110px;"><?php esc_html_e( 'Status', 'trustie' ); ?></th>
					<th style="width: 110px;"><?php esc_html_e( 'Date', 'trustie' ); ?></th>
					<th style="width: 100px;"><?php esc_html_e( 'Actions', 'trustie' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $posts as $t ) :
					$author = get_post_meta( $t->ID, '_trustie_name', true ) ?: $t->post_title;
					$rating = absint( get_post_meta( $t->ID, '_trustie_rating', true ) );
					$status_label = ( 'pending' === $t->post_status ) ? __( 'Pending', 'trustie' ) : ucfirst( $t->post_status );
					$status_color = ( 'pending' === $t->post_status ) ? '#d63638' : ( 'publish' === $t->post_status ? '#00a32a' : '#787c82' );
					?>
					<tr>
						<td><strong><?php echo esc_html( $author ); ?></strong></td>
						<td><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $t->post_content ), 16 ) ); ?></td>
						<td>
							<?php if ( $rating ) : ?>
								<span style="color:#F4AF30;"><?php echo esc_html( str_repeat( '★', $rating ) ); ?></span><span style="color:#ddd;"><?php echo esc_html( str_repeat( '☆', 5 - $rating ) ); ?></span>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<td><span style="color: <?php echo esc_attr( $status_color ); ?>; font-weight:600;"><?php echo esc_html( $status_label ); ?></span></td>
						<td><?php echo esc_html( get_the_date( '', $t ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( get_edit_post_link( $t->ID ) ); ?>"><?php esc_html_e( 'Edit', 'trustie' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( $total_pages > 1 ) {
			$pagination = paginate_links( array(
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $total_pages,
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'type'      => 'plain',
			) );
			if ( $pagination ) {
				echo '<div class="tablenav" style="margin-top:10px;"><div class="tablenav-pages">' . wp_kses_post( $pagination ) . '</div></div>';
			}
		}
	}

	/**
	 * Render the Reviews List sub-tab — recent product review comments of any
	 * status with status badge + quick-link to the WP edit-comments page.
	 */
	private function render_reviews_list_subtab( $only_pending = false ) {
		$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		$per_page = 20;
		$status   = $only_pending ? 'hold' : 'all';
		$comments = get_comments( array(
			'type'    => 'review',
			'status'  => $status,
			'number'  => $per_page,
			'offset'  => ( $paged - 1 ) * $per_page,
			'orderby' => 'comment_date',
			'order'   => 'DESC',
		) );
		$total       = (int) get_comments( array( 'type' => 'review', 'status' => $status, 'count' => true ) );
		$total_pages = $per_page > 0 ? (int) ceil( $total / $per_page ) : 1;
		?>
		<?php if ( empty( $comments ) ) : ?>
			<p><em><?php echo esc_html( $only_pending ? __( 'No reviews awaiting moderation.', 'trustie' ) : __( 'No reviews yet.', 'trustie' ) ); ?></em></p>
			<?php return; ?>
		<?php endif; ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Author', 'trustie' ); ?></th>
					<th><?php esc_html_e( 'Excerpt', 'trustie' ); ?></th>
					<th style="width: 160px;"><?php esc_html_e( 'Product', 'trustie' ); ?></th>
					<th style="width: 90px;"><?php esc_html_e( 'Rating', 'trustie' ); ?></th>
					<th style="width: 110px;"><?php esc_html_e( 'Status', 'trustie' ); ?></th>
					<th style="width: 110px;"><?php esc_html_e( 'Date', 'trustie' ); ?></th>
					<th style="width: 100px;"><?php esc_html_e( 'Actions', 'trustie' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $comments as $c ) :
					$rating = absint( get_comment_meta( $c->comment_ID, 'rating', true ) );
					$status_label = ( '0' === (string) $c->comment_approved ) ? __( 'Pending', 'trustie' ) : ( ( 'spam' === $c->comment_approved ) ? __( 'Spam', 'trustie' ) : __( 'Approved', 'trustie' ) );
					$status_color = ( '0' === (string) $c->comment_approved ) ? '#d63638' : ( ( '1' === (string) $c->comment_approved ) ? '#00a32a' : '#787c82' );
					$product = function_exists( 'wc_get_product' ) && class_exists( 'WooCommerce' ) ? wc_get_product( $c->comment_post_ID ) : null;
					?>
					<tr>
						<td><strong><?php echo esc_html( $c->comment_author ); ?></strong></td>
						<td><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $c->comment_content ), 16 ) ); ?></td>
						<td>
							<?php if ( $product ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $c->comment_post_ID ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
							<?php else : ?>
								<?php echo esc_html( get_the_title( $c->comment_post_ID ) ); ?>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $rating ) : ?>
								<span style="color:#F4AF30;"><?php echo esc_html( str_repeat( '★', $rating ) ); ?></span><span style="color:#ddd;"><?php echo esc_html( str_repeat( '☆', 5 - $rating ) ); ?></span>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<td><span style="color: <?php echo esc_attr( $status_color ); ?>; font-weight:600;"><?php echo esc_html( $status_label ); ?></span></td>
						<td><?php echo esc_html( get_comment_date( '', $c ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'comment.php?action=editcomment&c=' . absint( $c->comment_ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'trustie' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( $total_pages > 1 ) {
			$pagination = paginate_links( array(
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $total_pages,
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'type'      => 'plain',
			) );
			if ( $pagination ) {
				echo '<div class="tablenav" style="margin-top:10px;"><div class="tablenav-pages">' . wp_kses_post( $pagination ) . '</div></div>';
			}
		}
	}

	/**
	 * Render testimonials tab.
	 */
	private function render_testimonials_tab() {
		// Sub-tab routing: Settings (default) | List | Moderation
		$subtab = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( $_GET['subtab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		$base   = admin_url( 'admin.php?page=tracksies-trustie&tab=testimonials' );
		$active = function ( $name ) use ( $subtab ) {
			return $name === $subtab ? 'nav-tab-active' : ( 'settings' === $name && ! in_array( $subtab, array( 'list', 'moderation' ), true ) ? 'nav-tab-active' : '' );
		};
		?>
		<h2 class="nav-tab-wrapper" style="margin-bottom: 20px;">
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'settings', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'settings' ) ); ?>">
				<?php esc_html_e( 'Settings', 'trustie' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'list', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'list' ) ); ?>">
				<?php esc_html_e( 'Testimonials List', 'trustie' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'moderation', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'moderation' ) ); ?>">
				<?php esc_html_e( 'Moderation', 'trustie' ); ?>
			</a>
		</h2>
		<?php
		if ( 'list' === $subtab ) {
			$this->render_testimonials_list_subtab( false );
			return;
		}
		if ( 'moderation' === $subtab ) {
			$this->render_testimonials_list_subtab( true );
			return;
		}
		// Settings sub-tab (default) — existing settings UI below.

		$settings = get_option( 'trustie_testimonial_settings', array() );
		$defaults = array(
			'use_external_cpt'       => false,
			'external_cpt'           => '',
			'field_mapping'          => array(),
			'form_page'              => 0,
			'notify_email'           => get_option( 'admin_email' ),
			'show_consent'           => true,
			'consent_text'           => __( 'I agree that my testimonial may be displayed on this website.', 'trustie' ),
			'auto_approve_no_rating' => false,
		);
		$settings = wp_parse_args( $settings, $defaults );

		// Get available custom post types.
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$excluded = array( 'post', 'page', 'attachment', 'product', 'trustie_testimonial' );
		?>
		<!-- Intro explaining testimonials -->
		<div class="trustie-intro-box" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 15px 20px; margin-bottom: 25px;">
			<h3 style="margin: 0 0 8px; color: #1d2327;"><?php esc_html_e( 'What are Testimonials?', 'trustie' ); ?></h3>
			<p style="margin: 0; color: #50575e;">
				<?php esc_html_e( 'Testimonials are general feedback about your business, service, or team. They are not tied to specific products.', 'trustie' ); ?>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<?php esc_html_e( 'For product-specific feedback, use the Product Reviews tab.', 'trustie' ); ?>
				<?php endif; ?>
				<?php esc_html_e( 'View and moderate testimonials in the Testimonials List sub-tab above.', 'trustie' ); ?>
			</p>
		</div>

		<h2><?php esc_html_e( 'Testimonial Settings', 'trustie' ); ?></h2>

		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_testimonials', 'trustie_testimonials_nonce' ); ?>

			<h3><?php esc_html_e( 'Storage', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Testimonial Storage', 'trustie' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="radio" name="testimonial_settings[use_external_cpt]" value="0"
									<?php checked( ! $settings['use_external_cpt'] ); ?>
									class="trustie-cpt-toggle">
								<?php esc_html_e( 'Use Trustie Testimonials (Recommended)', 'trustie' ); ?>
							</label>
							<p class="description" style="margin-left: 24px;">
								<?php esc_html_e( 'Store testimonials in Trustie\'s built-in post type.', 'trustie' ); ?>
							</p>

							<br>

							<label>
								<input type="radio" name="testimonial_settings[use_external_cpt]" value="1"
									<?php checked( $settings['use_external_cpt'] ); ?>
									class="trustie-cpt-toggle">
								<?php esc_html_e( 'Use Existing Post Type', 'trustie' ); ?>
							</label>
							<p class="description" style="margin-left: 24px;">
								<?php esc_html_e( 'Map to an existing testimonial post type from your theme or another plugin.', 'trustie' ); ?>
							</p>
						</fieldset>
					</td>
				</tr>
				<tr class="trustie-external-cpt-row" style="<?php echo esc_attr( $settings['use_external_cpt'] ? '' : 'display: none;' ); ?>">
					<th scope="row"><?php esc_html_e( 'Select Post Type', 'trustie' ); ?></th>
					<td>
						<select name="testimonial_settings[external_cpt]">
							<option value=""><?php esc_html_e( '— Select Post Type —', 'trustie' ); ?></option>
							<?php foreach ( $post_types as $pt ) : ?>
								<?php if ( ! in_array( $pt->name, $excluded, true ) ) : ?>
									<option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $settings['external_cpt'], $pt->name ); ?>>
										<?php echo esc_html( $pt->labels->singular_name . ' (' . $pt->name . ')' ); ?>
									</option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr class="trustie-external-cpt-row" style="<?php echo esc_attr( $settings['use_external_cpt'] ? '' : 'display: none;' ); ?>">
					<th scope="row"><?php esc_html_e( 'Field Mapping', 'trustie' ); ?></th>
					<td>
						<p class="description" style="margin-bottom: 10px;">
							<?php esc_html_e( 'Enter the meta key names used by your existing testimonial post type.', 'trustie' ); ?>
						</p>
						<table class="trustie-field-mapping">
							<tr>
								<td><label><?php esc_html_e( 'Name:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][name]"
									value="<?php echo esc_attr( $settings['field_mapping']['name'] ?? '' ); ?>"
									placeholder="client_name" class="regular-text"></td>
							</tr>
							<tr>
								<td><label><?php esc_html_e( 'Email:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][email]"
									value="<?php echo esc_attr( $settings['field_mapping']['email'] ?? '' ); ?>"
									placeholder="client_email" class="regular-text"></td>
							</tr>
							<tr>
								<td><label><?php esc_html_e( 'Company:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][company]"
									value="<?php echo esc_attr( $settings['field_mapping']['company'] ?? '' ); ?>"
									placeholder="company_name" class="regular-text"></td>
							</tr>
							<tr>
								<td><label><?php esc_html_e( 'Role/Title:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][role]"
									value="<?php echo esc_attr( $settings['field_mapping']['role'] ?? '' ); ?>"
									placeholder="client_title" class="regular-text"></td>
							</tr>
							<tr>
								<td><label><?php esc_html_e( 'Rating:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][rating]"
									value="<?php echo esc_attr( $settings['field_mapping']['rating'] ?? '' ); ?>"
									placeholder="rating" class="regular-text"></td>
							</tr>
							<tr>
								<td><label><?php esc_html_e( 'Content:', 'trustie' ); ?></label></td>
								<td><input type="text" name="testimonial_settings[field_mapping][content]"
									value="<?php echo esc_attr( $settings['field_mapping']['content'] ?? '' ); ?>"
									placeholder="<?php esc_attr_e( 'Leave empty to use post content', 'trustie' ); ?>" class="regular-text"></td>
							</tr>
						</table>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Form Settings', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Form Page', 'trustie' ); ?></th>
					<td>
						<?php
						ob_start();
						wp_dropdown_pages( array(
							'name'              => 'testimonial_settings[form_page]',
							'selected'          => absint( $settings['form_page'] ),
							'show_option_none'  => esc_html__( '— Use shortcode instead —', 'trustie' ),
							'option_none_value' => 0,
						) );
						$dropdown_html = ob_get_clean();
						echo wp_kses( $dropdown_html, array(
							'select' => array(
								'name'  => true,
								'id'    => true,
								'class' => true,
							),
							'option' => array(
								'value'    => true,
								'selected' => true,
								'class'    => true,
							),
						) );
						?>
						<p class="description">
							<?php esc_html_e( 'Select a page to use for testimonial collection, or use the shortcode below.', 'trustie' ); ?>
						</p>
						<p class="description" style="margin-top: 10px;">
							<code>[trustie_testimonial_form]</code>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Notification Email', 'trustie' ); ?></th>
					<td>
						<input type="email" name="testimonial_settings[notify_email]"
							value="<?php echo esc_attr( $settings['notify_email'] ); ?>" class="regular-text">
						<p class="description">
							<?php esc_html_e( 'Receive an email when a new testimonial is submitted.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Consent Checkbox', 'trustie' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="testimonial_settings[show_consent]" value="1"
								<?php checked( $settings['show_consent'] ); ?>>
							<?php esc_html_e( 'Require consent before submission', 'trustie' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Consent Text', 'trustie' ); ?></th>
					<td>
						<textarea name="testimonial_settings[consent_text]" rows="2" class="large-text"><?php
							echo esc_textarea( $settings['consent_text'] );
						?></textarea>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Moderation', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Auto-Approve', 'trustie' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="testimonial_settings[auto_approve_no_rating]" value="1"
								<?php checked( ! empty( $settings['auto_approve_no_rating'] ) ); ?>>
							<?php esc_html_e( 'Auto-approve testimonials without ratings', 'trustie' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When using an external CPT with hardcoded ratings, enable this to auto-publish testimonials that don\'t submit a rating.', 'trustie' ); ?>
						</p>
						<p class="description" style="margin-top: 8px;">
							<?php
							$trustie_settings = trustie_get_settings();
							$threshold = isset( $trustie_settings['auto_approve_threshold'] ) ? $trustie_settings['auto_approve_threshold'] : 4;
							printf(
								/* translators: %d is the star threshold */
								esc_html__( 'Note: Testimonials with ratings of %d stars or higher are already auto-approved.', 'trustie' ),
								intval( $threshold )
							);
							?>
						</p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Display Shortcodes', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Available Shortcodes', 'trustie' ); ?></th>
					<td>
						<ul class="trustie-shortcode-list">
							<li>
								<code>[trustie_testimonial_form]</code>
								<span class="description"><?php esc_html_e( 'Display the testimonial submission form', 'trustie' ); ?></span>
							</li>
							<li>
								<code>[trustie_testimonials]</code>
								<span class="description"><?php esc_html_e( 'Display testimonials in a list or grid', 'trustie' ); ?></span>
							</li>
							<li>
								<code>[trustie_testimonial_slider]</code>
								<span class="description"><?php esc_html_e( 'Display testimonials in a slider/carousel', 'trustie' ); ?></span>
							</li>
							<li>
								<code>[trustie_testimonial_grid]</code>
								<span class="description"><?php esc_html_e( 'Display testimonials in a responsive grid', 'trustie' ); ?></span>
							</li>
						</ul>
						<p class="description" style="margin-top: 15px;">
							<strong><?php esc_html_e( 'Common attributes:', 'trustie' ); ?></strong><br>
							<code>limit="10"</code> - <?php esc_html_e( 'Number of testimonials to show', 'trustie' ); ?><br>
							<code>columns="3"</code> - <?php esc_html_e( 'Number of columns (grid layout)', 'trustie' ); ?><br>
							<code>show_rating="yes"</code> - <?php esc_html_e( 'Show star ratings', 'trustie' ); ?><br>
							<code>show_photo="yes"</code> - <?php esc_html_e( 'Show author photos', 'trustie' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Testimonial Settings', 'trustie' ) ); ?>
		</form>

		<?php
		// Import section - only show if NOT using external CPT.
		if ( ! $settings['use_external_cpt'] ) :
			global $wpdb;

			// Count existing testimonials.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for testimonial count, caching not appropriate for live counts.
			$testimonial_count = $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->posts}
				 WHERE post_type = 'trustie_testimonial' AND post_status = 'publish'"
			);

			// Get importable testimonial plugins.
			$importable_plugins = array();
			if ( class_exists( 'Trustie_Testimonials' ) ) {
				$importable_plugins = Trustie_Testimonials::get_importable_plugins();
			}
		?>
		<hr style="margin: 30px 0;">

		<h2><?php esc_html_e( 'Import Testimonials', 'trustie' ); ?></h2>

		<div class="trustie-import-stats" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
			<p style="margin: 0;">
				<strong><?php esc_html_e( 'Current Testimonials:', 'trustie' ); ?></strong>
				<?php echo esc_html( number_format( $testimonial_count ) ); ?>
			</p>
		</div>

		<?php if ( ! empty( $importable_plugins ) ) : ?>
			<div class="trustie-import-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px;">
				<h3 style="margin-top: 0;"><?php esc_html_e( 'Import from Other Plugins', 'trustie' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'We detected testimonials from other plugins that can be imported into Trustie.', 'trustie' ); ?>
				</p>

				<?php foreach ( $importable_plugins as $key => $plugin ) : ?>
					<div style="background: #f5f5f5; padding: 15px; border-radius: 6px; margin: 15px 0;">
						<strong><?php echo esc_html( $plugin['name'] ); ?></strong>
						<span style="color: #666;"> &mdash; <?php /* translators: %d: number of testimonials */ printf( esc_html__( '%d testimonials found', 'trustie' ), intval( $plugin['count'] ) ); ?></span>

						<form method="post" action="" style="margin-top: 10px;">
							<?php wp_nonce_field( 'trustie_import_testimonials', 'trustie_import_testimonials_nonce' ); ?>
							<input type="hidden" name="import_source" value="<?php echo esc_attr( $key ); ?>">
							<label style="display: block; margin-bottom: 10px;">
								<input type="checkbox" name="keep_original" value="1" checked>
								<?php esc_html_e( 'Keep original testimonials after import', 'trustie' ); ?>
							</label>
							<button type="submit" name="import_testimonials" class="button">
								<?php esc_html_e( 'Import Testimonials', 'trustie' ); ?>
							</button>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p style="color: #666;">
				<?php esc_html_e( 'No other testimonial plugins detected. Supported plugins: Strong Testimonials, Easy Testimonials, Starter Templates.', 'trustie' ); ?>
			</p>
		<?php endif; ?>

		<?php
		else : // Using external CPT.
		?>
		<hr style="margin: 30px 0;">

		<div class="trustie-info-box" style="background: #fcf9e8; border-left: 4px solid #dba617; padding: 15px 20px;">
			<h3 style="margin: 0 0 8px; color: #1d2327;"><?php esc_html_e( 'Using External Testimonials', 'trustie' ); ?></h3>
			<p style="margin: 0; color: #50575e;">
				<?php esc_html_e( 'You\'re using an external post type for testimonials. Trustie will display testimonials from that post type directly — no import needed.', 'trustie' ); ?>
			</p>
		</div>
		<?php endif; ?>

		<?php
		// CPT toggle JS is in trustie-admin-settings.js (initCptToggle).
		// Field mapping and shortcode list CSS is in trustie-admin.css.
		?>
		<?php
	}

	/**
	 * Render Product Reviews tab (WooCommerce only).
	 *
	 * Combines review request settings with review import/sync tools.
	 */
	private function render_reviews_tab() {
		// Sub-tab routing: Settings (default) | List | Moderation
		$subtab = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( $_GET['subtab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		$base   = admin_url( 'admin.php?page=tracksies-trustie&tab=reviews' );
		$active = function ( $name ) use ( $subtab ) {
			return $name === $subtab ? 'nav-tab-active' : ( 'settings' === $name && ! in_array( $subtab, array( 'list', 'moderation' ), true ) ? 'nav-tab-active' : '' );
		};
		?>
		<h2 class="nav-tab-wrapper" style="margin-bottom: 20px;">
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'settings', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'settings' ) ); ?>">
				<?php esc_html_e( 'Settings', 'trustie' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'list', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'list' ) ); ?>">
				<?php esc_html_e( 'Reviews List', 'trustie' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'subtab', 'moderation', $base ) ); ?>" class="nav-tab <?php echo esc_attr( $active( 'moderation' ) ); ?>">
				<?php esc_html_e( 'Moderation', 'trustie' ); ?>
			</a>
		</h2>
		<?php
		if ( 'list' === $subtab ) {
			$this->render_reviews_list_subtab( false );
			return;
		}
		if ( 'moderation' === $subtab ) {
			$this->render_reviews_list_subtab( true );
			return;
		}
		// Settings sub-tab (default) — existing review settings UI below.

		global $wpdb;

		// Review request settings.
		$request_settings = get_option( 'trustie_request_settings', array() );
		$request_defaults = array(
			'enabled'       => true,
			'days_after'    => 7,
			'email_subject' => __( 'How was your order from {site_title}?', 'trustie' ),
			'email_heading' => __( 'We\'d love your feedback!', 'trustie' ),
			'email_body'    => __( "Hi {customer_name},\n\nWe hope you're enjoying your recent order! We'd really appreciate it if you could take a moment to leave a review.\n\nYour feedback helps other customers and helps us improve.\n\nThank you!", 'trustie' ),
			'button_text'   => __( 'Leave a Review', 'trustie' ),
		);
		$request_settings = wp_parse_args( $request_settings, $request_defaults );

		// Count existing reviews.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for review count, caching not appropriate for live counts.
		$review_count = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			 WHERE comment_type = 'review' AND comment_approved = '1'"
		);

		// Count WordPress comments that could be converted.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for comment count, caching not appropriate for live counts.
		$comment_count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->posts} p ON c.comment_post_ID = p.ID
			 WHERE c.comment_type = '' AND c.comment_approved = '1' AND p.post_type = %s",
			'product'
		) );
		?>
		<!-- Intro explaining product reviews -->
		<div class="trustie-intro-box" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 15px 20px; margin-bottom: 25px;">
			<h3 style="margin: 0 0 8px; color: #1d2327;"><?php esc_html_e( 'What are Product Reviews?', 'trustie' ); ?></h3>
			<p style="margin: 0; color: #50575e;">
				<?php esc_html_e( 'Product reviews are feedback tied to specific WooCommerce products. Customers leave reviews on product pages after purchase.', 'trustie' ); ?>
				<?php esc_html_e( 'For general business testimonials, use the Testimonials tab. To approve / reject incoming reviews, use the Moderation tab.', 'trustie' ); ?>
			</p>
		</div>

		<!-- Current Status -->
		<div class="trustie-import-stats" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px;">
			<h3 style="margin: 0 0 10px;"><?php esc_html_e( 'Review Status', 'trustie' ); ?></h3>
			<p style="margin: 0;">
				<strong><?php esc_html_e( 'WooCommerce Reviews:', 'trustie' ); ?></strong>
				<?php echo esc_html( number_format( $review_count ) ); ?>
			</p>
		</div>

		<!-- Review Request Settings -->
		<h2><?php esc_html_e( 'Review Request Emails', 'trustie' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Automatically send emails to customers asking them to review their purchases.', 'trustie' ); ?>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_requests', 'trustie_requests_nonce' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Review Requests', 'trustie' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="request_settings[enabled]" value="1" <?php checked( $request_settings['enabled'] ); ?>>
							<?php esc_html_e( 'Send review request emails to customers after purchase', 'trustie' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Send After', 'trustie' ); ?></th>
					<td>
						<input type="number" name="request_settings[days_after]" value="<?php echo esc_attr( $request_settings['days_after'] ); ?>" min="1" max="60" class="small-text">
						<?php esc_html_e( 'days after order completed', 'trustie' ); ?>
						<p class="description"><?php esc_html_e( 'Give customers time to receive and use their products before asking for a review.', 'trustie' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Email Content', 'trustie' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Available placeholders: {site_title}, {customer_name}, {order_number}', 'trustie' ); ?>
			</p>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Subject', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[email_subject]" value="<?php echo esc_attr( $request_settings['email_subject'] ); ?>" class="large-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Heading', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[email_heading]" value="<?php echo esc_attr( $request_settings['email_heading'] ); ?>" class="large-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Body', 'trustie' ); ?></th>
					<td>
						<textarea name="request_settings[email_body]" rows="6" class="large-text"><?php echo esc_textarea( $request_settings['email_body'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button Text', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[button_text]" value="<?php echo esc_attr( $request_settings['button_text'] ); ?>" class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Send Test Email', 'trustie' ); ?></th>
					<td>
						<input type="email" name="test_email" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" class="regular-text">
						<button type="submit" name="send_test_email" class="button"><?php esc_html_e( 'Send Test', 'trustie' ); ?></button>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Settings', 'trustie' ) ); ?>
		</form>

		<?php
		// Email Queue Section.
		$this->render_email_queue_section();
	}

	/**
	 * Render email queue section for Product Reviews tab.
	 */
	private function render_email_queue_section() {
		// Get requests instance.
		$requests = Trustie_Requests::get_instance();
		$stats = $requests->get_stats();

		// Get current queue view.
		$queue_view = isset( $_GET['queue'] ) ? sanitize_key( wp_unslash( $_GET['queue'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Queue view navigation, no data processing.

		// Get emails based on view. -1 = unlimited; 30-day retention via the
		// daily cleanup cron caps the natural set so this stays bounded.
		if ( 'sent' === $queue_view ) {
			$emails = $requests->get_sent_emails( -1 );
		} else {
			$emails = $requests->get_pending_emails( -1 );
		}

		// Build URLs for queue tabs.
		$base_url = add_query_arg( array( 'page' => 'tracksies-trustie', 'tab' => 'reviews' ), admin_url( 'admin.php' ) );
		?>
		<hr style="margin: 30px 0;">

		<h2><?php esc_html_e( 'Email Queue', 'trustie' ); ?></h2>

		<!-- Info Box -->
		<div class="trustie-info-box" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 12px 16px; margin-bottom: 20px;">
			<p style="margin: 0; color: #50575e;">
				<strong><?php esc_html_e( 'About Review Requests:', 'trustie' ); ?></strong>
				<?php esc_html_e( '"Sent" means Trustie passed the email to WordPress for delivery. Actual inbox delivery depends on your server\'s email configuration or SMTP plugin.', 'trustie' ); ?>
			</p>
		</div>

		<!-- Stats Cards -->
		<div class="email-queue-stats" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px;">
			<div class="stat-card" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px;">
				<span class="stat-icon" style="width: 48px; height: 48px; border-radius: 50%; background: #fff3cd; color: #856404; display: flex; align-items: center; justify-content: center; font-size: 20px;">&#9200;</span>
				<div>
					<span style="display: block; font-size: 28px; font-weight: 600; color: #1d2327;"><?php echo esc_html( number_format( $stats['pending'] ) ); ?></span>
					<span style="font-size: 13px; color: #50575e;"><?php esc_html_e( 'Pending', 'trustie' ); ?></span>
				</div>
			</div>
			<div class="stat-card" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px;">
				<span class="stat-icon" style="width: 48px; height: 48px; border-radius: 50%; background: #d4edda; color: #155724; display: flex; align-items: center; justify-content: center; font-size: 20px;">&#10003;</span>
				<div>
					<span style="display: block; font-size: 28px; font-weight: 600; color: #1d2327;"><?php echo esc_html( number_format( $stats['sent'] ) ); ?></span>
					<span style="font-size: 13px; color: #50575e;"><?php esc_html_e( 'Sent', 'trustie' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Queue Navigation -->
		<div class="email-queue-nav" style="display: flex; gap: 0; margin-bottom: 20px; border-bottom: 1px solid #c3c4c7;">
			<a href="<?php echo esc_url( add_query_arg( 'queue', 'pending', $base_url ) ); ?>"
			   class="queue-tab <?php echo esc_attr( 'pending' === $queue_view ? 'active' : '' ); ?>"
			   style="padding: 10px 20px; text-decoration: none; color: <?php echo esc_attr( 'pending' === $queue_view ? '#1d2327' : '#50575e' ); ?>; border-bottom: 2px solid <?php echo esc_attr( 'pending' === $queue_view ? '#2271b1' : 'transparent' ); ?>; margin-bottom: -1px; font-weight: <?php echo esc_attr( 'pending' === $queue_view ? '500' : 'normal' ); ?>;">
				<?php esc_html_e( 'Pending', 'trustie' ); ?>
				<?php if ( $stats['pending'] > 0 ) : ?>
					<span style="background: #d63638; color: #fff; font-size: 11px; padding: 2px 6px; border-radius: 10px; margin-left: 5px;"><?php echo esc_html( $stats['pending'] ); ?></span>
				<?php endif; ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'queue', 'sent', $base_url ) ); ?>"
			   class="queue-tab <?php echo esc_attr( 'sent' === $queue_view ? 'active' : '' ); ?>"
			   style="padding: 10px 20px; text-decoration: none; color: <?php echo esc_attr( 'sent' === $queue_view ? '#1d2327' : '#50575e' ); ?>; border-bottom: 2px solid <?php echo esc_attr( 'sent' === $queue_view ? '#2271b1' : 'transparent' ); ?>; margin-bottom: -1px; font-weight: <?php echo esc_attr( 'sent' === $queue_view ? '500' : 'normal' ); ?>;">
				<?php esc_html_e( 'Sent', 'trustie' ); ?>
			</a>
		</div>

		<!-- Email List -->
		<div class="email-queue-table" style="background: #fff; border: 1px solid #c3c4c7;">
			<?php if ( empty( $emails ) ) : ?>
				<div style="padding: 40px 20px; text-align: center; color: #50575e;">
					<span style="font-size: 36px; display: block; margin-bottom: 10px; opacity: 0.5;">&#128231;</span>
					<p style="margin: 0;">
						<?php
						if ( 'pending' === $queue_view ) {
							esc_html_e( 'No pending emails in the queue.', 'trustie' );
						} else {
							esc_html_e( 'No sent emails yet.', 'trustie' );
						}
						?>
					</p>
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped" style="margin: 0; border: none;">
					<thead>
						<tr>
							<th style="width: 80px;"><?php esc_html_e( 'Order', 'trustie' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'trustie' ); ?></th>
							<th style="width: 180px;">
								<?php echo 'pending' === $queue_view ? esc_html__( 'Scheduled', 'trustie' ) : esc_html__( 'Sent', 'trustie' ); ?>
							</th>
							<?php if ( 'pending' === $queue_view ) : ?>
								<th style="width: 180px;"><?php esc_html_e( 'Actions', 'trustie' ); ?></th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $emails as $email ) :
							$order = wc_get_order( $email->order_id );
							$order_url = $order ? $order->get_edit_order_url() : '#';
							$order_number = $order ? $order->get_order_number() : $email->order_id;
						?>
							<tr data-order-id="<?php echo esc_attr( $email->order_id ); ?>">
								<td>
									<a href="<?php echo esc_url( $order_url ); ?>" target="_blank">#<?php echo esc_html( $order_number ); ?></a>
								</td>
								<td><?php echo esc_html( $email->customer_email ); ?></td>
								<td>
									<?php
									if ( 'pending' === $queue_view && ! empty( $email->send_at ) ) {
										$send_at = strtotime( $email->send_at );
										$now = current_time( 'timestamp' );
										if ( $send_at <= $now ) {
											echo '<span style="color: #d63638; font-weight: 500;">' . esc_html__( 'Due now', 'trustie' ) . '</span>';
										} else {
											echo esc_html( human_time_diff( $now, $send_at ) ) . ' ' . esc_html__( 'from now', 'trustie' );
										}
									} elseif ( ! empty( $email->sent_at ) ) {
										echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $email->sent_at ) ) );
									} else {
										echo '—';
									}
									?>
								</td>
								<?php if ( 'pending' === $queue_view ) : ?>
									<td>
										<button type="button" class="button button-small trustie-send-now" data-order="<?php echo esc_attr( $email->order_id ); ?>">
											<?php esc_html_e( 'Send Now', 'trustie' ); ?>
										</button>
										<button type="button" class="button button-small trustie-cancel-email" data-order="<?php echo esc_attr( $email->order_id ); ?>">
											<?php esc_html_e( 'Cancel', 'trustie' ); ?>
										</button>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<?php
		// Email queue JS (Send Now / Cancel) is in trustie-admin-settings.js (initEmailQueue).
		// Strings and nonces are passed via wp_localize_script in enqueue_admin_assets().
		?>
		<?php
	}

	/**
	 * Render review requests tab.
	 *
	 * @deprecated Use render_reviews_tab() instead.
	 */
	private function render_requests_tab() {
		$request_settings = get_option( 'trustie_request_settings', array() );
		$defaults = array(
			'enabled'       => true,
			'days_after'    => 7,
			'email_subject' => __( 'How was your order from {site_title}?', 'trustie' ),
			'email_heading' => __( 'We\'d love your feedback!', 'trustie' ),
			'email_body'    => __( "Hi {customer_name},\n\nWe hope you're enjoying your recent order! We'd really appreciate it if you could take a moment to leave a review.\n\nYour feedback helps other customers and helps us improve.\n\nThank you!", 'trustie' ),
			'button_text'   => __( 'Leave a Review', 'trustie' ),
		);
		$settings = wp_parse_args( $request_settings, $defaults );
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_requests', 'trustie_requests_nonce' ); ?>

			<h2><?php esc_html_e( 'Review Request Emails', 'trustie' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Automatically send emails to customers asking them to review their purchases.', 'trustie' ); ?>
			</p>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Review Requests', 'trustie' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="request_settings[enabled]" value="1" <?php checked( $settings['enabled'] ); ?>>
							<?php esc_html_e( 'Send review request emails to customers after purchase', 'trustie' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Send After', 'trustie' ); ?></th>
					<td>
						<input type="number" name="request_settings[days_after]" value="<?php echo esc_attr( $settings['days_after'] ); ?>" min="1" max="60" class="small-text">
						<?php esc_html_e( 'days after order completed', 'trustie' ); ?>
						<p class="description"><?php esc_html_e( 'Give customers time to receive and use their products before asking for a review.', 'trustie' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Email Content', 'trustie' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Available placeholders: {site_title}, {customer_name}, {order_number}', 'trustie' ); ?>
			</p>

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Subject', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[email_subject]" value="<?php echo esc_attr( $settings['email_subject'] ); ?>" class="large-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Heading', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[email_heading]" value="<?php echo esc_attr( $settings['email_heading'] ); ?>" class="large-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Body', 'trustie' ); ?></th>
					<td>
						<textarea name="request_settings[email_body]" rows="6" class="large-text"><?php echo esc_textarea( $settings['email_body'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button Text', 'trustie' ); ?></th>
					<td>
						<input type="text" name="request_settings[button_text]" value="<?php echo esc_attr( $settings['button_text'] ); ?>" class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Send Test Email', 'trustie' ); ?></th>
					<td>
						<input type="email" name="test_email" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" class="regular-text">
						<button type="submit" name="send_test_email" class="button"><?php esc_html_e( 'Send Test', 'trustie' ); ?></button>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Settings', 'trustie' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Render import tab.
	 */
	private function render_import_tab() {
		global $wpdb;

		// Count existing testimonials.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for testimonial count, caching not appropriate for live counts.
		$testimonial_count = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			 WHERE post_type = 'trustie_testimonial' AND post_status = 'publish'"
		);

		// Get importable testimonial plugins.
		$importable_plugins = array();
		if ( class_exists( 'Trustie_Testimonials' ) ) {
			$importable_plugins = Trustie_Testimonials::get_importable_plugins();
		}

		// Count existing reviews (WooCommerce).
		$review_count = 0;
		$comment_count = 0;
		if ( class_exists( 'WooCommerce' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for review count, caching not appropriate for live counts.
			$review_count = $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->comments}
				 WHERE comment_type = 'review' AND comment_approved = '1'"
			);

			// Count WordPress comments that could be converted.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query for comment count, caching not appropriate for live counts.
			$comment_count = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->comments} c
				 INNER JOIN {$wpdb->posts} p ON c.comment_post_ID = p.ID
				 WHERE c.comment_type = '' AND c.comment_approved = '1' AND p.post_type = %s",
				'product'
			) );
		}
		?>

		<!-- Testimonial Import Section -->
		<h2><?php esc_html_e( 'Import Testimonials', 'trustie' ); ?></h2>

		<div class="trustie-import-stats" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
			<h3 style="margin-top: 0;"><?php esc_html_e( 'Testimonial Status', 'trustie' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'Trustie Testimonials:', 'trustie' ); ?></strong>
				<?php echo esc_html( number_format( $testimonial_count ) ); ?>
			</p>
		</div>

		<?php if ( ! empty( $importable_plugins ) ) : ?>
			<div class="trustie-import-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px;">
				<h3><?php esc_html_e( 'Import from Other Plugins', 'trustie' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'We detected testimonials from other plugins that can be imported into Trustie.', 'trustie' ); ?>
				</p>

				<?php foreach ( $importable_plugins as $key => $plugin ) : ?>
					<div style="background: #f5f5f5; padding: 15px; border-radius: 6px; margin: 15px 0;">
						<strong><?php echo esc_html( $plugin['name'] ); ?></strong>
						<span style="color: #666;"> &mdash; <?php /* translators: %d: number of testimonials */ printf( esc_html__( '%d testimonials found', 'trustie' ), intval( $plugin['count'] ) ); ?></span>

						<form method="post" action="" style="margin-top: 10px;">
							<?php wp_nonce_field( 'trustie_import_testimonials', 'trustie_import_testimonials_nonce' ); ?>
							<input type="hidden" name="import_source" value="<?php echo esc_attr( $key ); ?>">
							<label style="display: block; margin-bottom: 10px;">
								<input type="checkbox" name="keep_original" value="1" checked>
								<?php esc_html_e( 'Keep original testimonials after import', 'trustie' ); ?>
							</label>
							<button type="submit" name="import_testimonials" class="button">
								<?php esc_html_e( 'Import Testimonials', 'trustie' ); ?>
							</button>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="trustie-import-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px;">
				<h3><?php esc_html_e( 'Import from Other Plugins', 'trustie' ); ?></h3>
				<p style="color: #666;">
					<?php esc_html_e( 'No other testimonial plugins detected. If you have testimonials in another plugin, you can manually export and import them.', 'trustie' ); ?>
				</p>
				<p class="description">
					<?php esc_html_e( 'Supported plugins: Strong Testimonials, Easy Testimonials, Starter Templates', 'trustie' ); ?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<hr style="margin: 30px 0;">

		<h2><?php esc_html_e( 'Import Product Reviews', 'trustie' ); ?></h2>

		<div class="trustie-import-stats" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
			<h3 style="margin-top: 0;"><?php esc_html_e( 'Current Status', 'trustie' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'WooCommerce Reviews:', 'trustie' ); ?></strong>
				<?php echo esc_html( number_format( $review_count ) ); ?>
			</p>
			<?php if ( $comment_count > 0 ) : ?>
				<p>
					<strong><?php esc_html_e( 'Product Comments (convertible):', 'trustie' ); ?></strong>
					<?php echo esc_html( number_format( $comment_count ) ); ?>
				</p>
			<?php endif; ?>
		</div>

		<?php if ( $comment_count > 0 ) : ?>
			<div class="trustie-import-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px;">
				<h3><?php esc_html_e( 'Convert Comments to Reviews', 'trustie' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Convert existing product comments to WooCommerce reviews. Comments will be assigned a default rating of 5 stars (you can edit individual reviews afterwards).', 'trustie' ); ?>
				</p>
				<form method="post" action="">
					<?php wp_nonce_field( 'trustie_import', 'trustie_import_nonce' ); ?>
					<p>
						<label>
							<?php esc_html_e( 'Default star rating:', 'trustie' ); ?>
							<select name="default_rating">
								<option value="5">5 <?php esc_html_e( 'stars', 'trustie' ); ?></option>
								<option value="4">4 <?php esc_html_e( 'stars', 'trustie' ); ?></option>
								<option value="3">3 <?php esc_html_e( 'stars', 'trustie' ); ?></option>
							</select>
						</label>
					</p>
					<button type="submit" name="convert_comments" class="button button-primary">
						<?php /* translators: %d: number of comments */ printf( esc_html__( 'Convert %d Comments to Reviews', 'trustie' ), intval( $comment_count ) ); ?>
					</button>
				</form>
			</div>
		<?php endif; ?>

		<div class="trustie-import-section" style="background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
			<h3><?php esc_html_e( 'Sync Product Ratings', 'trustie' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Recalculate average ratings and review counts for all products based on current reviews.', 'trustie' ); ?>
			</p>
			<form method="post" action="">
				<?php wp_nonce_field( 'trustie_sync', 'trustie_sync_nonce' ); ?>
				<button type="submit" name="sync_ratings" class="button">
					<?php esc_html_e( 'Sync All Product Ratings', 'trustie' ); ?>
				</button>
			</form>
		</div>
		<?php endif; // End WooCommerce check. ?>
		<?php
	}

	/**
	 * Handle form submissions.
	 */
	private function handle_form_submissions() {
		// Save testimonial settings.
		if ( isset( $_POST['testimonial_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_testimonials_nonce'] ?? '' ) ), 'trustie_testimonials' ) ) {
			$input = wp_unslash( $_POST['testimonial_settings'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			$settings = array(
				'use_external_cpt'       => ! empty( $input['use_external_cpt'] ),
				'external_cpt'           => sanitize_key( $input['external_cpt'] ?? '' ),
				'field_mapping'          => array(),
				'form_page'              => absint( $input['form_page'] ?? 0 ),
				'notify_email'           => sanitize_email( $input['notify_email'] ?? '' ),
				'show_consent'           => ! empty( $input['show_consent'] ),
				'consent_text'           => sanitize_textarea_field( $input['consent_text'] ?? '' ),
				'auto_approve_no_rating' => ! empty( $input['auto_approve_no_rating'] ),
			);

			// Sanitize field mapping.
			if ( ! empty( $input['field_mapping'] ) && is_array( $input['field_mapping'] ) ) {
				foreach ( $input['field_mapping'] as $key => $value ) {
					$settings['field_mapping'][ sanitize_key( $key ) ] = sanitize_text_field( $value );
				}
			}

			update_option( 'trustie_testimonial_settings', $settings );

			add_settings_error(
				'trustie_messages',
				'trustie_saved',
				__( 'Testimonial settings saved.', 'trustie' ),
				'updated'
			);
		}

		// Save review request settings.
		if ( isset( $_POST['request_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_requests_nonce'] ?? '' ) ), 'trustie_requests' ) ) {
			$settings = $this->sanitize_request_settings( wp_unslash( $_POST['request_settings'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, sanitized in sanitize_request_settings().
			update_option( 'trustie_request_settings', $settings );

			add_settings_error(
				'trustie_messages',
				'trustie_saved',
				__( 'Review request settings saved.', 'trustie' ),
				'updated'
			);
		}

		// Send test email.
		if ( isset( $_POST['send_test_email'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_requests_nonce'] ?? '' ) ), 'trustie_requests' ) ) {
			$test_email = sanitize_email( wp_unslash( $_POST['test_email'] ?? '' ) );
			if ( $test_email && class_exists( 'Trustie_Requests' ) ) {
				$result = Trustie_Requests::get_instance()->send_test_email( $test_email );
				if ( $result ) {
					add_settings_error(
						'trustie_messages',
						'trustie_test_sent',
						/* translators: %s: email address */
					sprintf( __( 'Test email sent to %s', 'trustie' ), $test_email ),
						'updated'
					);
				} else {
					add_settings_error(
						'trustie_messages',
						'trustie_test_failed',
						__( 'Failed to send test email.', 'trustie' ),
						'error'
					);
				}
			}
		}

		// Convert comments to reviews.
		if ( isset( $_POST['convert_comments'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_import_nonce'] ?? '' ) ), 'trustie_import' ) ) {
			$default_rating = absint( wp_unslash( $_POST['default_rating'] ?? 5 ) );
			$converted = $this->convert_comments_to_reviews( $default_rating );

			add_settings_error(
				'trustie_messages',
				'trustie_converted',
				/* translators: %d: number of converted comments */
				sprintf( __( 'Converted %d comments to reviews.', 'trustie' ), $converted ),
				'updated'
			);
		}

		// Sync ratings.
		if ( isset( $_POST['sync_ratings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_sync_nonce'] ?? '' ) ), 'trustie_sync' ) ) {
			$synced = $this->sync_product_ratings();

			add_settings_error(
				'trustie_messages',
				'trustie_synced',
				/* translators: %d: number of products */
				sprintf( __( 'Synced ratings for %d products.', 'trustie' ), $synced ),
				'updated'
			);
		}

		// Import testimonials from other plugins.
		if ( isset( $_POST['import_testimonials'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_import_testimonials_nonce'] ?? '' ) ), 'trustie_import_testimonials' ) ) {
			$source = sanitize_key( wp_unslash( $_POST['import_source'] ?? '' ) );
			$keep_original = ! empty( wp_unslash( $_POST['keep_original'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Boolean check only, no data processing.

			if ( $source && class_exists( 'Trustie_Testimonials' ) ) {
				$imported = Trustie_Testimonials::get_instance()->import_from_plugin( $source, $keep_original );

				add_settings_error(
					'trustie_messages',
					'trustie_imported',
					/* translators: %d: number of imported testimonials */
					sprintf( __( 'Imported %d testimonials.', 'trustie' ), $imported ),
					'updated'
				);
			}
		}

		// Save Google Reviews settings.
		if ( isset( $_POST['google_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_google_nonce'] ?? '' ) ), 'trustie_google_reviews' ) ) {
			$input    = wp_unslash( $_POST['google_settings'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			$settings = get_option( 'tracksies_settings', array() );

			$settings['google_places_api_key'] = sanitize_text_field( $input['api_key'] ?? '' );
			$settings['google_place_id']       = sanitize_text_field( $input['place_id'] ?? '' );
			$settings['google_reviews_count']  = max( 1, min( 10, absint( $input['reviews_count'] ?? 5 ) ) );
			$settings['google_min_rating']     = max( 1, min( 5, absint( $input['min_rating'] ?? 1 ) ) );
			// Marks the minimum as the owner's choice. Values saved before this
			// marker existed came from a select that pre-picked 4, so they are not
			// read as a choice: Trustie_Google::get_min_rating() shows every review.
			$settings['google_min_rating_chosen'] = 1;

			update_option( 'tracksies_settings', $settings );

			add_settings_error(
				'trustie_messages',
				'trustie_google_saved',
				__( 'Google Reviews settings saved.', 'trustie' ),
				'updated'
			);
		}

		// Save Floating Widget settings.
		if ( isset( $_POST['widget_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_widget_nonce'] ?? '' ) ), 'trustie_widget_settings' ) ) {
			$input    = wp_unslash( $_POST['widget_settings'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			$settings = get_option( 'tracksies_settings', array() );

			// Note: enabled/disabled is now controlled by the Features tab toggle, not here.
			$settings['floating_widget_position']      = sanitize_key( $input['position'] ?? 'right' );
			$settings['floating_widget_label']         = sanitize_text_field( $input['label'] ?? __( 'Reviews', 'trustie' ) );
			$settings['floating_widget_show_on']       = sanitize_key( $input['show_on'] ?? 'all' );
			$settings['floating_widget_content']       = sanitize_key( $input['content'] ?? 'all' );
			$settings['floating_widget_reviews_count'] = max( 3, min( 50, absint( $input['reviews_count'] ?? 10 ) ) );

			update_option( 'tracksies_settings', $settings );

			add_settings_error(
				'trustie_messages',
				'trustie_widget_saved',
				__( 'Floating Widget settings saved.', 'trustie' ),
				'updated'
			);
		}

		// Save Layout/Display settings.
		if ( isset( $_POST['layout_settings'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_layout_nonce'] ?? '' ) ), 'trustie_layout_settings' ) ) {
			$input    = wp_unslash( $_POST['layout_settings'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array input, individual fields sanitized below.
			$settings = get_option( 'trustie_layout_settings', array() );

			$settings['reviews_page_id']                    = absint( $input['reviews_page_id'] ?? 0 );
			$settings['testimonials_page_layout']           = sanitize_text_field( $input['testimonials_page_layout'] ?? 'grid' );
			$settings['testimonials_page_columns']          = max( 1, min( 4, absint( $input['testimonials_page_columns'] ?? 3 ) ) );
			$settings['testimonials_page_columns_tablet']   = max( 1, min( 3, absint( $input['testimonials_page_columns_tablet'] ?? 2 ) ) );
			$settings['testimonials_page_columns_mobile']   = max( 1, min( 2, absint( $input['testimonials_page_columns_mobile'] ?? 1 ) ) );

			update_option( 'trustie_layout_settings', $settings );

			add_settings_error(
				'trustie_messages',
				'trustie_layout_saved',
				__( 'Display settings saved.', 'trustie' ),
				'updated'
			);
		}
	}

	/**
	 * Convert product comments to reviews.
	 *
	 * @param int $default_rating Default star rating.
	 * @return int Number converted.
	 */
	private function convert_comments_to_reviews( $default_rating = 5 ) {
		global $wpdb;

		// Get product comments without review type.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time import operation, caching not applicable.
		$comments = $wpdb->get_results( $wpdb->prepare(
			"SELECT c.comment_ID FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->posts} p ON c.comment_post_ID = p.ID
			 WHERE c.comment_type = '' AND c.comment_approved = '1' AND p.post_type = %s",
			'product'
		) );

		$count = 0;
		foreach ( $comments as $comment ) {
			// Update comment type.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time import operation, updating comment type.
			$wpdb->update(
				$wpdb->comments,
				array( 'comment_type' => 'review' ),
				array( 'comment_ID' => $comment->comment_ID )
			);

			// Add rating meta if not exists.
			if ( ! get_comment_meta( $comment->comment_ID, 'rating', true ) ) {
				update_comment_meta( $comment->comment_ID, 'rating', $default_rating );
			}

			$count++;
		}

		// Clear comment cache.
		wp_cache_flush();

		return $count;
	}

	/**
	 * Sync product ratings from reviews.
	 *
	 * @return int Number of products synced.
	 */
	private function sync_product_ratings() {
		$products = wc_get_products( array(
			'limit' => -1,
			'return' => 'ids',
		) );

		$count = 0;
		foreach ( $products as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}

			// Get reviews for this product.
			$reviews = get_comments( array(
				'post_id' => $product_id,
				'type'    => 'review',
				'status'  => 'approve',
			) );

			$review_count = count( $reviews );
			$total_rating = 0;

			foreach ( $reviews as $review ) {
				$rating = get_comment_meta( $review->comment_ID, 'rating', true );
				$total_rating += intval( $rating );
			}

			$average = $review_count > 0 ? round( $total_rating / $review_count, 2 ) : 0;

			// Update product meta.
			update_post_meta( $product_id, '_wc_average_rating', $average );
			update_post_meta( $product_id, '_wc_review_count', $review_count );

			// Clear transients.
			delete_transient( 'wc_product_reviews_count_' . $product_id );

			$count++;
		}

		return $count;
	}

	/**
	 * Render Google Reviews tab.
	 */
	private function render_google_reviews_tab() {
		$settings = get_option( 'tracksies_settings', array() );
		?>
		<h2>
			<span class="dashicons dashicons-google" style="color: #4285f4;"></span>
			<?php esc_html_e( 'Google Reviews Integration', 'trustie' ); ?>
		</h2>
		<p class="description">
			<?php esc_html_e( 'Display your Google Business reviews on your site. Requires a Google Places API key and your business Place ID.', 'trustie' ); ?>
			<a href="https://docs.tracksies.com/google-reviews" target="_blank" rel="noopener">
				<?php esc_html_e( 'View setup guide', 'trustie' ); ?> &rarr;
			</a>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_google_reviews', 'trustie_google_nonce' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="google_places_api_key"><?php esc_html_e( 'Google Places API Key', 'trustie' ); ?></label>
					</th>
					<td>
						<input type="password"
							   name="google_settings[api_key]"
							   id="google_places_api_key"
							   value="<?php echo esc_attr( $settings['google_places_api_key'] ?? '' ); ?>"
							   class="regular-text"
							   placeholder="AIza..."
							   autocomplete="off">
						<button type="button" class="button" id="toggle-api-key">
							<span class="dashicons dashicons-visibility"></span>
						</button>
						<p class="description">
							<?php esc_html_e( 'Get your API key from the Google Cloud Console. Enable the Places API.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="google_place_id"><?php esc_html_e( 'Google Place ID', 'trustie' ); ?></label>
					</th>
					<td>
						<input type="text"
							   name="google_settings[place_id]"
							   id="google_place_id"
							   value="<?php echo esc_attr( $settings['google_place_id'] ?? '' ); ?>"
							   class="regular-text"
							   placeholder="ChIJ...">
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to Place ID finder */
								esc_html__( 'Find your Place ID using the %s.', 'trustie' ),
								'<a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">' . esc_html__( 'Place ID Finder', 'trustie' ) . '</a>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Test Connection', 'trustie' ); ?>
					</th>
					<td>
						<button type="button" class="button" id="test-google-connection">
							<span class="dashicons dashicons-admin-plugins"></span>
							<?php esc_html_e( 'Test Connection', 'trustie' ); ?>
						</button>
						<span id="google-test-result" style="margin-left: 10px;"></span>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Display Settings', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="google_reviews_count"><?php esc_html_e( 'Reviews to Display', 'trustie' ); ?></label>
					</th>
					<td>
						<input type="number"
							   name="google_settings[reviews_count]"
							   id="google_reviews_count"
							   value="<?php echo esc_attr( $settings['google_reviews_count'] ?? 5 ); ?>"
							   min="1"
							   max="10"
							   class="small-text">
						<p class="description">
							<?php esc_html_e( 'Number of individual Google reviews to display on the page (the Places API caps the displayed count at 5). A "See all reviews on Google" button links out to your full Google Business Profile, and your full Google review count is included in the aggregate score shown on your reviews summary.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="google_min_rating"><?php esc_html_e( 'Minimum Rating', 'trustie' ); ?></label>
					</th>
					<td>
						<?php
						// A minimum saved before google_min_rating_chosen existed was never
						// chosen (the select pre-picked 4) and is not applied, so show "all".
						$google_min_shown = ! empty( $settings['google_min_rating_chosen'] ) ? (int) ( $settings['google_min_rating'] ?? 1 ) : 1;
						?>
						<select name="google_settings[min_rating]" id="google_min_rating">
							<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
								<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $google_min_shown, $i ); ?>>
									<?php if ( 1 === $i ) : ?>
										<?php esc_html_e( 'Show all reviews', 'trustie' ); ?>
									<?php else : ?>
										<?php echo esc_html( $i ); ?> <?php echo esc_html( _n( 'star', 'stars', $i, 'trustie' ) ); ?> <?php esc_html_e( 'and above', 'trustie' ); ?>
									<?php endif; ?>
								</option>
							<?php endfor; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Only show individual Google reviews with this rating or higher. Your overall Google rating and review count always include every review.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Google Settings', 'trustie' ) ); ?>
		</form>

		<hr style="margin: 30px 0;">

		<h3><?php esc_html_e( 'Shortcode', 'trustie' ); ?></h3>
		<p>
			<code>[trustie_google_reviews]</code>
		</p>
		<p class="description">
			<?php esc_html_e( 'Use this shortcode to display your Google reviews anywhere on your site.', 'trustie' ); ?>
		</p>

		<?php
		// Google Reviews JS (API key toggle, test connection) is in trustie-admin-settings.js (initGoogleReviews).
		// Strings and nonces are passed via wp_localize_script in enqueue_admin_assets().
		?>
		<?php
	}

	/**
	 * Render Floating Widget tab.
	 */
	private function render_floating_widget_tab() {
		$settings          = get_option( 'tracksies_settings', array() );
		$tracksies_active  = defined( 'TRACKSIES_PLUGIN_FILE' );

		// Read values with fallback to legacy keys for backward compatibility.
		$widget_enabled    = ! empty( $settings['floating_widget_enabled'] ) || ! empty( $settings['trustie_widget_enabled'] );
		$widget_position   = $settings['floating_widget_position'] ?? $settings['trustie_widget_position'] ?? 'right';
		$widget_label      = $settings['floating_widget_label'] ?? $settings['trustie_widget_label'] ?? __( 'Reviews', 'trustie' );
		$widget_show_on    = $settings['floating_widget_show_on'] ?? $settings['trustie_widget_show_on'] ?? 'all';
		$widget_content    = $settings['floating_widget_content'] ?? $settings['trustie_widget_content'] ?? 'all';
		$widget_reviews_count = $settings['floating_widget_reviews_count'] ?? $settings['trustie_widget_reviews_count'] ?? 10;
		?>
		<h2>
			<span class="dashicons dashicons-format-chat" style="color: #2271b1;"></span>
			<?php esc_html_e( 'Floating Reviews Widget', 'trustie' ); ?>
		</h2>
		<p class="description">
			<?php esc_html_e( 'Configure the floating reviews tab that appears on the side of your site.', 'trustie' ); ?>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'trustie_widget_settings', 'trustie_widget_nonce' ); ?>

			<?php
			// Show feature status - enabled/disabled via Features tab.
			$widget_feature_enabled = $this->is_feature_enabled( 'trustie_free.floating_widget' );
			$features_url = admin_url( 'admin.php?page=tracksies-settings&tab=features' );
			?>
			<?php if ( ! $widget_feature_enabled ) : ?>
				<div class="notice notice-warning inline" style="margin: 0 0 20px;">
					<p>
						<?php
						printf(
							/* translators: %s: link to Features */
							esc_html__( 'The Floating Widget is currently disabled. Enable it in the %s tab.', 'trustie' ),
							'<a href="' . esc_url( $features_url ) . '">' . esc_html__( 'Features', 'trustie' ) . '</a>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="widget_position"><?php esc_html_e( 'Position', 'trustie' ); ?></label>
					</th>
					<td>
						<select name="widget_settings[position]" id="widget_position">
							<option value="right" <?php selected( $widget_position, 'right' ); ?>>
								<?php esc_html_e( 'Right side', 'trustie' ); ?>
							</option>
							<option value="left" <?php selected( $widget_position, 'left' ); ?>>
								<?php esc_html_e( 'Left side', 'trustie' ); ?>
							</option>
							<option value="bottom-right" <?php selected( $widget_position, 'bottom-right' ); ?>>
								<?php esc_html_e( 'Bottom right corner', 'trustie' ); ?>
							</option>
							<option value="bottom-left" <?php selected( $widget_position, 'bottom-left' ); ?>>
								<?php esc_html_e( 'Bottom left corner', 'trustie' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Where the reviews tab appears on your site.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="widget_label"><?php esc_html_e( 'Tab Label', 'trustie' ); ?></label>
					</th>
					<td>
						<input type="text"
							   name="widget_settings[label]"
							   id="widget_label"
							   value="<?php echo esc_attr( $widget_label ); ?>"
							   class="regular-text"
							   placeholder="<?php esc_attr_e( 'Reviews', 'trustie' ); ?>">
						<p class="description">
							<?php esc_html_e( 'Text displayed on the floating tab button.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="widget_show_on"><?php esc_html_e( 'Display On', 'trustie' ); ?></label>
					</th>
					<td>
						<select name="widget_settings[show_on]" id="widget_show_on">
							<option value="all" <?php selected( $widget_show_on, 'all' ); ?>>
								<?php esc_html_e( 'All pages', 'trustie' ); ?>
							</option>
							<option value="shop" <?php selected( $widget_show_on, 'shop' ); ?>>
								<?php esc_html_e( 'Shop pages only', 'trustie' ); ?>
							</option>
							<option value="products" <?php selected( $widget_show_on, 'products' ); ?>>
								<?php esc_html_e( 'Product pages only', 'trustie' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Control where the floating widget appears.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Content', 'trustie' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="widget_content"><?php esc_html_e( 'Review Source', 'trustie' ); ?></label>
					</th>
					<td>
						<select name="widget_settings[content]" id="widget_content">
							<option value="all" <?php selected( $widget_content, 'all' ); ?>>
								<?php esc_html_e( 'All reviews', 'trustie' ); ?>
							</option>
							<option value="testimonials" <?php selected( $widget_content, 'testimonials' ); ?>>
								<?php esc_html_e( 'Testimonials only', 'trustie' ); ?>
							</option>
							<?php if ( class_exists( 'WooCommerce' ) ) : ?>
								<option value="products" <?php selected( $widget_content, 'products' ); ?>>
									<?php esc_html_e( 'Product reviews only', 'trustie' ); ?>
								</option>
							<?php endif; ?>
							<option value="google" <?php selected( $widget_content, 'google' ); ?>>
								<?php esc_html_e( 'Google reviews only', 'trustie' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Choose which reviews to display in the widget.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="widget_reviews_count"><?php esc_html_e( 'Reviews to Show', 'trustie' ); ?></label>
					</th>
					<td>
						<input type="number"
							   name="widget_settings[reviews_count]"
							   id="widget_reviews_count"
							   value="<?php echo esc_attr( $widget_reviews_count ); ?>"
							   min="3"
							   max="50"
							   class="small-text">
						<p class="description">
							<?php esc_html_e( 'Number of reviews to display in the widget.', 'trustie' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Widget Settings', 'trustie' ) ); ?>
		</form>

		<hr style="margin: 30px 0;">

		<h3><?php esc_html_e( 'Preview', 'trustie' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Save your settings and visit your site to see the widget in action.', 'trustie' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Features tab.
	 *
	 * Uses the shared features view for consistent rendering across all plugins.
	 * When Tracksies HQ is active, redirects to unified Features settings.
	 */
	private function render_features_tab() {
		// If Tracksies HQ is active, redirect to unified Features settings.
		// This ensures one place for all feature toggles.
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$features_url = admin_url( 'admin.php?page=tracksies-settings&tab=features' );
			?>
			<div class="trustie-features-redirect">
				<div class="redirect-icon">
					<i class="fa-solid fa-arrow-right-to-bracket"></i>
				</div>
				<div class="redirect-text">
					<h3><?php esc_html_e( 'Feature Toggles', 'trustie' ); ?></h3>
					<p><?php esc_html_e( 'Feature settings are managed through Tracksies Settings when Tracksies HQ is active. All your plugin features are in one place.', 'trustie' ); ?></p>
					<a href="<?php echo esc_url( $features_url ); ?>" class="button button-primary">
						<?php esc_html_e( 'Go to Features', 'trustie' ); ?>
					</a>
				</div>
			</div>
			<?php // Features redirect CSS is in trustie-admin.css. ?>
			<?php
			return;
		}

		// Use the shared features view.
		if ( ! function_exists( 'tracksies_features' ) ) {
			echo '<p>' . esc_html__( 'Features system not available.', 'trustie' ) . '</p>';
			return;
		}

		$features_manager = tracksies_features();
		$categories       = $features_manager->get_categories();
		$current_subtab   = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( $_GET['subtab'] ) ) : 'modules'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Subtab navigation, no data processing.

		// Include the shared view file.
		$shared_view = TRUSTIE_PLUGIN_DIR . 'includes/shared/admin/views/settings-features.php';
		if ( file_exists( $shared_view ) ) {
			include $shared_view;
		} else {
			echo '<p>' . esc_html__( 'Features view not found.', 'trustie' ) . '</p>';
		}
	}

	/**
	 * Render Debug tab.
	 *
	 * Shows simple debug logging controls for Trustie Free.
	 */
	private function render_debug_tab() {
		// If Tracksies HQ is active, direct users to the unified debug settings.
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$debug_url = admin_url( 'admin.php?page=tracksies-settings&tab=debug' );
			?>
			<div class="trustie-debug-redirect">
				<div class="redirect-icon">
					<i class="fa-solid fa-arrow-right-to-bracket"></i>
				</div>
				<div class="redirect-text">
					<h3><?php esc_html_e( 'Debug Logging', 'trustie' ); ?></h3>
					<p><?php esc_html_e( 'Debug settings are managed through Tracksies Settings when Tracksies HQ is active.', 'trustie' ); ?></p>
					<a href="<?php echo esc_url( $debug_url ); ?>" class="button button-primary">
						<?php esc_html_e( 'Go to Debug Settings', 'trustie' ); ?>
					</a>
				</div>
			</div>
			<?php // Debug redirect CSS is in trustie-admin.css. ?>
			<?php
			return;
		}

		// Use the shared debug view.
		$shared_view = TRUSTIE_PLUGIN_DIR . 'includes/shared/admin/views/settings-debug.php';
		if ( file_exists( $shared_view ) ) {
			include $shared_view;
		} else {
			echo '<p>' . esc_html__( 'Debug view not found.', 'trustie' ) . '</p>';
		}
	}
}
