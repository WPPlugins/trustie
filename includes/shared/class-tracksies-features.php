<?php
/**
 * Feature toggle system.
 *
 * Molecular control - features are OFF unless explicitly enabled.
 * Parent toggles control child features.
 *
 * @package Tracksies
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_FEATURES_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_FEATURES_VERSION', '2.0.0' );
define( 'TRACKSIES_FEATURES_LOADED', true ); // Backward compat.

// Always define the helper functions (even if class already exists from another plugin).
if ( ! function_exists( 'tracksies_feature_enabled' ) ) {
	/**
	 * Global helper function to check if a feature is enabled.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key in dot notation.
	 * @return bool True if feature is enabled.
	 */
	function tracksies_feature_enabled( $feature ) {
		return Tracksies_Features::get_instance()->is_enabled( $feature );
	}
}

if ( ! function_exists( 'tracksies_features' ) ) {
	/**
	 * Get the Tracksies Features instance.
	 *
	 * @since 1.0.0
	 * @return Tracksies_Features
	 */
	function tracksies_features() {
		return Tracksies_Features::get_instance();
	}
}

/**
 * Capability registry - simple "this plugin provides X" declarations.
 * More efficient than checking for specific plugin constants everywhere.
 *
 * Capabilities:
 * - 'rating'    : Star rating display (Trustie, WooCommerce)
 * - 'widget'    : Floating review widget (Trustie)
 * - 'documents' : PDF generation (Woo, Squizzie, Pipesie)
 * - 'customers' : Customer profiles (Woo)
 * - 'emails'    : Email system (Woo)
 */
global $tracksies_capabilities;
if ( ! isset( $tracksies_capabilities ) ) {
	$tracksies_capabilities = array();
}

if ( ! function_exists( 'tracksies_register_capability' ) ) {
	/**
	 * Register a capability that this plugin provides.
	 *
	 * @since 1.3.8
	 * @param string $capability Capability name (e.g., 'rating', 'widget', 'documents').
	 */
	function tracksies_register_capability( $capability ) {
		global $tracksies_capabilities;
		$tracksies_capabilities[ $capability ] = true;
	}
}

if ( ! function_exists( 'tracksies_has_capability' ) ) {
	/**
	 * Check if any loaded plugin provides a capability.
	 *
	 * @since 1.3.8
	 * @param string $capability Capability name.
	 * @return bool True if capability is registered.
	 */
	function tracksies_has_capability( $capability ) {
		global $tracksies_capabilities;
		return ! empty( $tracksies_capabilities[ $capability ] );
	}
}

// Only define class if not already provided by another plugin.
if ( class_exists( 'Tracksies_Features', false ) ) {
	return;
}

/**
 * Tracksies Features class.
 *
 * Handles feature toggles with hierarchical parent/child relationships.
 */
class Tracksies_Features {

	/**
	 * Code version marker for debugging which file is loaded.
	 * Update this when making changes to verify sync.
	 */
	const CODE_VERSION = '2.0.0';

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Features
	 */
	private static $instance = null;

	/**
	 * Cached feature states.
	 *
	 * @var array|null
	 */
	private $features = null;

	/**
	 * Feature definitions with metadata.
	 *
	 * @var array
	 */
	private $feature_definitions = array();

	/**
	 * Tracks which provider registered each feature key.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	private $feature_providers = array();

	/**
	 * Feature groups for UI organization, keyed by module key.
	 *
	 * @since 2.0.0
	 * @var array
	 */
	private $feature_groups = array();

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Features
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
		// Define early features first (minimal, for feature_enabled checks before init).
		$this->define_features_early();

		// If init has already fired, define full features now.
		// Otherwise, defer to init when translations are loaded.
		if ( did_action( 'init' ) ) {
			$this->define_features();
		} else {
			add_action( 'init', array( $this, 'define_features' ), 15 );
		}

		// Run one-time migration to fix children set to false by activator.
		$this->maybe_migrate_children_defaults();

		$this->register_hooks();
	}

	/**
	 * Define features early (before translations) for feature_enabled checks.
	 * Uses plain strings that will be replaced with translated versions on init.
	 * Only includes features for installed plugins.
	 */
	private function define_features_early() {
		// Only define keys and defaults for early checks - no translations yet.
		// Features are conditionally included based on which plugins are installed.
		// Start with empty array - features are plugin-specific.
		$this->feature_definitions = array();

		// Pipeline features - only if Tracksies Pipeline is installed (legacy).
		if ( defined( 'TRACKSIES_PIPELINE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.pipeline' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				'pipeline.notifications' => array( 'parent' => 'modules.pipeline', 'default' => true ),
				'pipeline.notifications.new_lead' => array( 'parent' => 'pipeline.notifications', 'default' => true ),
				'pipeline.notifications.status_change' => array( 'parent' => 'pipeline.notifications', 'default' => false ),
				'pipeline.followup' => array( 'parent' => 'modules.pipeline', 'default' => true ),
				'pipeline.scoring' => array( 'parent' => 'modules.pipeline', 'default' => false ),
				'pipeline.source_tracking' => array( 'parent' => 'modules.pipeline', 'default' => true ),
				'pipeline.custom_fields' => array( 'parent' => 'modules.pipeline', 'default' => true ),
			) );
		}

		// Pipesie features - only if Tracksies Pipesie is installed (new name).
		if ( defined( 'TRACKSIES_PIPESIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.pipesie' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				'pipesie.notifications' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.notifications.new_lead' => array( 'parent' => 'pipesie.notifications', 'default' => true ),
				'pipesie.notifications.status_change' => array( 'parent' => 'pipesie.notifications', 'default' => false ),
				'pipesie.followup' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.scoring' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.scoring.coaching' => array( 'parent' => 'pipesie.scoring', 'default' => true ),
				'pipesie.scoring.flag_words' => array( 'parent' => 'pipesie.scoring', 'default' => true ),
				'pipesie.source_tracking' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.clients' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.clients.profiles' => array( 'parent' => 'pipesie.clients', 'default' => true ),
				'pipesie.clients.detail_templates' => array( 'parent' => 'pipesie.clients', 'default' => true ),
				'pipesie.integrations' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.integrations.kitchen' => array( 'parent' => 'pipesie.integrations', 'default' => true ),
				'pipesie.integrations.webhook' => array( 'parent' => 'pipesie.integrations', 'default' => true ),
				'pipesie.quick_replies' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.intake_forms' => array( 'parent' => 'modules.pipesie', 'default' => true ),
				'pipesie.custom_fields' => array( 'parent' => 'modules.pipesie', 'default' => true ),
			) );
		}

		// Perkie features - only if Tracksies Perkie is installed.
		if ( defined( 'TRACKSIES_PERKIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.perkie' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				'perkie.points' => array( 'parent' => 'modules.perkie', 'default' => true ),
				'perkie.review_incentives' => array( 'parent' => 'modules.perkie', 'default' => true ),
				'perkie.referrals' => array( 'parent' => 'modules.perkie', 'default' => false ),
				'perkie.tiers' => array( 'parent' => 'modules.perkie', 'default' => false ),
			) );
		}

		// Woo features - only if Tracksies HQ is installed.
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				// HQ Module and features (all under modules.hq).
				'modules.hq' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				// Customer Intelligence.
				'hq.tags' => array( 'parent' => 'modules.hq', 'default' => false ),
				'hq.tags.commitment' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.tags.tenure' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.tags.value' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.tags.price_sensitivity' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.tags.engagement' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.tags.flags' => array( 'parent' => 'hq.tags', 'default' => true ),
				'hq.interactions' => array( 'parent' => 'modules.hq', 'default' => false ),
				'hq.aliases' => array( 'parent' => 'modules.hq', 'default' => false ),
				'hq.audit_log' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.intel_panel' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.hide_woo_metaboxes' => array( 'parent' => 'modules.hq', 'default' => true ),
				// Note: Full reports/analytics are Squizzie. Woo only has daily digest email.
				// Order Processing.
				'hq.order_statuses' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.tracking' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.tracking_auto_shipped' => array( 'parent' => 'hq.tracking', 'default' => true ),
				'hq.packed_by' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.priority' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.order_sync' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.import' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.digital_auto_complete' => array( 'parent' => 'modules.hq', 'default' => false ),
				// Emails.
				'hq.emails' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.emails.store_alerts' => array( 'parent' => 'hq.emails', 'default' => true ),
				'hq.emails.customer' => array( 'parent' => 'hq.emails', 'default' => true ),
				'hq.emails.digest' => array( 'parent' => 'hq.emails', 'default' => false ),
				'hq.status_emails' => array( 'parent' => 'hq.emails', 'default' => true ),
				'hq.status_emails.packed' => array( 'parent' => 'hq.status_emails', 'default' => false ),
				'hq.status_emails.shipped' => array( 'parent' => 'hq.status_emails', 'default' => true ),
				'hq.status_emails.ready_pickup' => array( 'parent' => 'hq.status_emails', 'default' => true ),
				'hq.status_alerts' => array( 'parent' => 'hq.emails', 'default' => true ),
				'hq.seller_emails' => array( 'parent' => 'hq.emails', 'default' => true ),
				'hq.review_requests' => array( 'parent' => 'hq.emails', 'default' => true ),
				// PDF Documents.
				'hq.pdf' => array( 'parent' => 'modules.hq', 'default' => false ),
				'hq.pdf.invoices' => array( 'parent' => 'hq.pdf', 'default' => true ),
				'hq.pdf.packing_slips' => array( 'parent' => 'hq.pdf', 'default' => true ),
				'hq.pdf.email_attachment' => array( 'parent' => 'hq.pdf', 'default' => false ),
				'hq.pdf.frontend_download' => array( 'parent' => 'hq.pdf', 'default' => false ),
				'hq.pdf.sequential_numbers' => array( 'parent' => 'hq.pdf', 'default' => false ),
				// Form Capture.
				'hq.form_capture' => array( 'parent' => 'modules.hq', 'default' => false ),
				// Backend Processing (split packing, returns, priority rules).
				'hq.packing_dashboard' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.split_packing' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.split_packing.multi_package' => array( 'parent' => 'hq.split_packing', 'default' => true ),
				'hq.split_packing.partial_qty' => array( 'parent' => 'hq.split_packing', 'default' => true ),
				'hq.split_packing.unavailable' => array( 'parent' => 'hq.split_packing', 'default' => true ),
				'hq.split_packing.auto_refund' => array( 'parent' => 'hq.split_packing.unavailable', 'default' => true ),
				'hq.returns' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.priority_rules' => array( 'parent' => 'modules.hq', 'default' => true ),
				'hq.reports' => array( 'parent' => 'modules.hq', 'default' => false ),
				// Integrations.
				'integrations.wp_fusion' => array( 'parent' => null, 'default' => false ),
				'integrations.review_import' => array( 'parent' => null, 'default' => true ),
			) );
		}

		// Trustie features - only if Trustie Pro is installed.
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.trustie' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				// Reviews parent toggle (requires WooCommerce).
				'trustie.reviews' => array( 'parent' => 'modules.trustie', 'default' => true, 'requires' => 'woocommerce' ),
				'trustie.custom_forms' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.regulated_products' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.ugc' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.site_reviews' => array( 'parent' => 'modules.trustie', 'default' => true ),
				'trustie.floating_widget' => array( 'parent' => 'modules.trustie', 'default' => true ),
				'trustie.sequences' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.moderation' => array( 'parent' => 'modules.trustie', 'default' => true ),
				'trustie.google_reviews' => array( 'parent' => 'modules.trustie', 'default' => true ),
				'trustie.trustpilot_reviews' => array( 'parent' => 'modules.trustie', 'default' => true ),
				'trustie.import_wizard' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.helpful_voting' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.product_reviews' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.review_title' => array( 'parent' => 'trustie.reviews', 'default' => true ),
				'trustie.qa' => array( 'parent' => 'trustie.reviews', 'default' => true, 'requires' => 'woocommerce' ),
				'trustie.merchant_feed' => array( 'parent' => 'modules.trustie', 'default' => false, 'requires' => 'woocommerce' ),
				// Testimonials parent toggle.
				'trustie.testimonials' => array( 'parent' => 'modules.trustie', 'default' => true ),
			) );
		} elseif ( defined( 'TRUSTIE_VERSION' ) ) {
			// Trustie Free features - basic features available without Pro.
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.trustie_free' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				'trustie_free.testimonials' => array( 'parent' => 'modules.trustie_free', 'default' => true ),
				'trustie_free.reviews' => array( 'parent' => 'modules.trustie_free', 'default' => true, 'requires' => 'woocommerce' ),
				'trustie_free.review_requests' => array( 'parent' => 'trustie_free.reviews', 'default' => true, 'requires' => 'woocommerce' ),
				'trustie_free.google_reviews' => array( 'parent' => 'modules.trustie_free', 'default' => true ),
				'trustie_free.floating_widget' => array( 'parent' => 'modules.trustie_free', 'default' => true ),
				'trustie_free.moderation' => array( 'parent' => 'modules.trustie_free', 'default' => true ),
			) );
		}

		// Packsie features - only if Tracksies Packsie is installed (separate plugin, requires Woo).
		if ( defined( 'TRACKSIES_PACKSIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.packsie' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				// Staff Dashboard (unified) & Navigation.
				'packsie.staff_dashboard' => array( 'parent' => 'modules.packsie', 'default' => true ),
				'packsie.staff_nav' => array( 'parent' => 'modules.packsie', 'default' => true ),
				// Packing Dashboard (admin backend).
				'packsie.dashboard' => array( 'parent' => 'modules.packsie', 'default' => true ),
				'packsie.sound_alerts' => array( 'parent' => 'packsie.dashboard', 'default' => true ),
				'packsie.auto_refresh' => array( 'parent' => 'packsie.dashboard', 'default' => true ),
				// Tab features (children of staff_dashboard).
				'packsie.returns_tab' => array( 'parent' => 'packsie.staff_dashboard', 'default' => true ),
				'packsie.customers_tab' => array( 'parent' => 'packsie.staff_dashboard', 'default' => true ),
				// Staff Management.
				'packsie.staff' => array( 'parent' => 'modules.packsie', 'default' => false ),
			) );
		}

		// Squizzie features - only if Tracksies Squizzie is installed.
		if ( defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.squizzie' => array( 'parent' => null, 'default' => true, 'category' => 'modules' ),
				// Analytics.
				'squizzie.dashboard' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.charts' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.clv' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.profit' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				// Reports.
				'squizzie.reports' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.pdf' => array( 'parent' => 'squizzie.reports', 'default' => true ),
				'squizzie.scheduler' => array( 'parent' => 'squizzie.reports', 'default' => true ),
				'squizzie.templates' => array( 'parent' => 'squizzie.reports', 'default' => false ),
				// Integrations.
				'squizzie.google_analytics' => array( 'parent' => 'modules.squizzie', 'default' => false ),
				'squizzie.google_search' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.google_business' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.google_pagespeed' => array( 'parent' => 'modules.squizzie', 'default' => true ),
				'squizzie.google_sheets' => array( 'parent' => 'modules.squizzie', 'default' => true ),
			) );
		}

		/**
		 * Fires early to allow plugins to register feature keys and defaults.
		 *
		 * Use this for minimal registration (keys, defaults, parents, requires)
		 * before translations are loaded. No labels/descriptions needed here.
		 *
		 * @since 2.0.0
		 * @param Tracksies_Features $features_manager The features instance.
		 */
		do_action( 'tracksies_register_features', $this );
	}

	/**
	 * Define all available features with translations.
	 * Called on 'init' hook when translations are loaded.
	 * Only includes features for installed plugins.
	 *
	 * @since 1.0.0
	 */
	public function define_features() {
		// Start with empty array - features are plugin-specific.
		$this->feature_definitions = array();

		// Clear cached feature states so they're recalculated with new definitions.
		// This is important because define_features() runs at init, after all plugins
		// have loaded, so we need to include features from plugins that loaded after
		// the initial define_features_early() call.
		$this->features = null;

		// =====================================================
		// PIPELINE FEATURES - Only if Tracksies Pipeline is installed
		// =====================================================
		if ( defined( 'TRACKSIES_PIPELINE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.pipeline' => array(
					'label'       => __( 'Tracksies Pipeline', 'tracksies-pipesie' ),
					'description' => __( 'Lead management system with visual pipeline, notifications, and follow-up automation.', 'tracksies-pipesie' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				'pipeline.notifications' => array(
					'label'       => __( 'Lead Notifications', 'tracksies-pipesie' ),
					'description' => __( 'Get notified when new leads come in or lead status changes.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipeline',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipeline.notifications.new_lead' => array(
					'label'       => __( 'New Lead Email', 'tracksies-pipesie' ),
					'description' => __( 'Send email notification when a new lead is captured.', 'tracksies-pipesie' ),
					'parent'      => 'pipeline.notifications',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipeline.notifications.status_change' => array(
					'label'       => __( 'Status Change Email', 'tracksies-pipesie' ),
					'description' => __( 'Send email when lead moves to a different pipeline stage.', 'tracksies-pipesie' ),
					'parent'      => 'pipeline.notifications',
					'category'    => 'modules',
					'default'     => false,
				),
				'pipeline.followup' => array(
					'label'       => __( 'Follow-up Reminders', 'tracksies-pipesie' ),
					'description' => __( 'Schedule automatic follow-up reminders for leads that go cold.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipeline',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipeline.scoring' => array(
					'label'       => __( 'Lead Scoring', 'tracksies-pipesie' ),
					'description' => __( 'Automatically score leads based on source, engagement, and custom criteria.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipeline',
					'category'    => 'modules',
					'default'     => false,
				),
				'pipeline.source_tracking' => array(
					'label'       => __( 'Source Tracking', 'tracksies-pipesie' ),
					'description' => __( 'Track where leads come from (form, page, referrer, UTM parameters).', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipeline',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipeline.custom_fields' => array(
					'label'       => __( 'Custom Fields', 'tracksies-pipesie' ),
					'description' => __( 'Add custom fields to capture additional lead information.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipeline',
					'category'    => 'modules',
					'default'     => true,
				),
			) );
		}

		// =====================================================
		// PIPESIE FEATURES - Only if Tracksies Pipesie is installed
		// =====================================================
		if ( defined( 'TRACKSIES_PIPESIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.pipesie' => array(
					'label'       => __( 'Pipesie', 'tracksies-pipesie' ),
					'description' => __( 'Lead intelligence, client profiles, and project coaching for service businesses. Score leads, coach on conversations, track client relationships, and detect project completion.', 'tracksies-pipesie' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.notifications' => array(
					'label'       => __( 'Lead Notifications', 'tracksies-pipesie' ),
					'description' => __( 'Email alerts with scores, discussion points, and ready-to-send reply templates when new leads come in.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.notifications.new_lead' => array(
					'label'       => __( 'New Lead Email', 'tracksies-pipesie' ),
					'description' => __( 'Score breakdown, discussion points, and copy-paste reply templates in every new lead notification.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.notifications',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.notifications.status_change' => array(
					'label'       => __( 'Status Change Email', 'tracksies-pipesie' ),
					'description' => __( 'Send email when lead moves to a different pipeline stage.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.notifications',
					'category'    => 'modules',
					'default'     => false,
				),
				'pipesie.followup' => array(
					'label'       => __( 'Follow-up & Nudges', 'tracksies-pipesie' ),
					'description' => __( 'Stale lead reminders, post-project follow-ups, care period nudges, and periodic lead capture reminders.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.scoring' => array(
					'label'       => __( 'Lead Scoring', 'tracksies-pipesie' ),
					'description' => __( 'Two-stage scoring with red/beige/green flags. Contact form quick-score, then intake form dimension scores. Blank field penalties and keyword flag word scanning.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.scoring.coaching' => array(
					'label'       => __( 'Scoring Coaching', 'tracksies-pipesie' ),
					'description' => __( 'Discussion points panel, form coverage analysis, and "if you proceed" guidance based on risk level.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.scoring',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.scoring.flag_words' => array(
					'label'       => __( 'Flag Words', 'tracksies-pipesie' ),
					'description' => __( 'Scan contact form messages and intake responses for green flag words (good fit) and red flag words (warning signs).', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.scoring',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.source_tracking' => array(
					'label'       => __( 'Source Tracking', 'tracksies-pipesie' ),
					'description' => __( 'Track where leads come from. Clients can also be referral sources — see which clients send you the best leads.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.clients' => array(
					'label'       => __( 'Client Profiles', 'tracksies-pipesie' ),
					'description' => __( 'Full client profiles with flexible panels: important links, key details, key contacts, photos, and addresses. Individual or organisation.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.clients.profiles' => array(
					'label'       => __( 'Flexible Panels', 'tracksies-pipesie' ),
					'description' => __( 'Important links, key details, and key contacts panels on client profiles. Add as many as you need.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.clients',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.clients.detail_templates' => array(
					'label'       => __( 'Industry Detail Templates', 'tracksies-pipesie' ),
					'description' => __( 'Smart suggestions for client details based on industry. Web design prompts for hosting and DNS, photography for shoot locations, interior design for tradespeople.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.clients',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.integrations' => array(
					'label'       => __( 'Integrations', 'tracksies-pipesie' ),
					'description' => __( 'Connect to project management tools. Import clients, link project boards, detect completion via webhooks.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.integrations.kitchen' => array(
					'label'       => __( 'Kitchen.co', 'tracksies-pipesie' ),
					'description' => __( 'Native integration with Kitchen.co. Import clients, link project boards, pick completion trigger tasks, detect project completion automatically.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.integrations',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.integrations.webhook' => array(
					'label'       => __( 'Webhooks (Make / Zapier)', 'tracksies-pipesie' ),
					'description' => __( 'REST API webhook endpoint for connecting to Make, Zapier, or other automation tools. Incoming and outgoing events.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.integrations',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.quick_replies' => array(
					'label'       => __( 'Quick Reply Templates', 'tracksies-pipesie' ),
					'description' => __( 'Pre-written email templates for common situations — polite declines, intake form sends, budget conversations, feedback requests. Copy, tweak, send.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.forms' => array(
					'label'       => __( 'Pipeline Forms', 'tracksies-pipesie' ),
					'description' => __( 'Choose which form system powers your pipeline — Pipesie built-in forms, or connect an existing form plugin.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.forms.builtin' => array(
					'label'       => __( 'Pipesie Built-in Forms', 'tracksies-pipesie' ),
					'description' => __( 'Intake form builder with scoring dimensions, flag-per-answer, and keyword scanning. No extra plugin needed.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.forms',
					'category'    => 'modules',
					'default'     => true,
				),
				'pipesie.forms.gravity' => array(
					'label'       => __( 'Gravity Forms', 'tracksies-pipesie' ),
					'description' => __( 'Connect your Gravity Forms for lead capture and intake. Map fields to scoring dimensions with per-option flag colours.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.forms',
					'category'    => 'modules',
					'default'     => false,
					'requires'    => 'gravityforms',
				),
				'pipesie.forms.wpforms' => array(
					'label'       => __( 'WPForms', 'tracksies-pipesie' ),
					'description' => __( 'Connect your WPForms for lead capture and intake. Map fields to scoring dimensions with per-option flag colours.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.forms',
					'category'    => 'modules',
					'default'     => false,
					'requires'    => 'wpforms',
				),
				'pipesie.forms.fluent' => array(
					'label'       => __( 'Fluent Forms', 'tracksies-pipesie' ),
					'description' => __( 'Connect your Fluent Forms for lead capture and intake. Map fields to scoring dimensions with per-option flag colours.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.forms',
					'category'    => 'modules',
					'default'     => false,
					'requires'    => 'fluentform',
				),
				'pipesie.forms.cf7' => array(
					'label'       => __( 'Contact Form 7', 'tracksies-pipesie' ),
					'description' => __( 'Connect your CF7 forms for lead capture and intake. Map fields to scoring dimensions.', 'tracksies-pipesie' ),
					'parent'      => 'pipesie.forms',
					'category'    => 'modules',
					'default'     => false,
					'requires'    => 'contact-form-7',
				),
				'pipesie.custom_fields' => array(
					'label'       => __( 'Custom Fields', 'tracksies-pipesie' ),
					'description' => __( 'Add custom fields to capture additional lead information.', 'tracksies-pipesie' ),
					'parent'      => 'modules.pipesie',
					'category'    => 'modules',
					'default'     => true,
				),
			) );
		}

		// =====================================================
		// PERKIE FEATURES - Only if Tracksies Perkie is installed
		// =====================================================
		if ( defined( 'TRACKSIES_PERKIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.perkie' => array(
					'label'       => __( 'Perkie', 'tracksies' ),
					'description' => __( 'Customer rewards, loyalty points, and review incentives.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				'perkie.points' => array(
					'label'       => __( 'Loyalty Points', 'tracksies' ),
					'description' => __( 'Award points for purchases, reviews, and referrals.', 'tracksies' ),
					'parent'      => 'modules.perkie',
					'category'    => 'modules',
					'default'     => true,
				),
				'perkie.review_incentives' => array(
					'label'       => __( 'Review Incentives', 'tracksies' ),
					'description' => __( 'Offer discounts or points for leaving product reviews.', 'tracksies' ),
					'parent'      => 'modules.perkie',
					'category'    => 'modules',
					'default'     => true,
				),
				'perkie.referrals' => array(
					'label'       => __( 'Referral Program', 'tracksies' ),
					'description' => __( 'Reward customers for referring new buyers.', 'tracksies' ),
					'parent'      => 'modules.perkie',
					'category'    => 'modules',
					'default'     => false,
				),
				'perkie.tiers' => array(
					'label'       => __( 'VIP Tiers', 'tracksies' ),
					'description' => __( 'Create loyalty tiers with escalating rewards (Bronze, Silver, Gold).', 'tracksies' ),
					'parent'      => 'modules.perkie',
					'category'    => 'modules',
					'default'     => false,
				),
			) );
		}

		// =====================================================
		// WOO FEATURES - Only if Tracksies HQ is installed
		// =====================================================
		if ( defined( 'TRACKSIES_HQ_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				// Woo Module (parent for all Woo features).
				'modules.hq' => array(
					'label'       => __( 'Tracksies HQ', 'tracksies' ),
					'description' => __( 'WooCommerce integration: customer intelligence, order tracking, and more.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				// Customer Intelligence (children of Woo).
				'hq.tags' => array(
					'label'       => __( 'Tag System', 'tracksies' ),
					'description' => __( 'Customer tags based on order count, lifetime value, recency, and more.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.tags.commitment' => array(
					'label'       => __( 'Commitment Channel', 'tracksies' ),
					'description' => __( 'Tags based on order count (First Timer, Repeat Buyer, Loyal, etc.).', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tags.tenure' => array(
					'label'       => __( 'Tenure Channel', 'tracksies' ),
					'description' => __( 'Tags based on how long customer has been with you.', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tags.value' => array(
					'label'       => __( 'Value Channel', 'tracksies' ),
					'description' => __( 'Tags based on lifetime value (Bronze, Silver, Gold, VIP).', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tags.price_sensitivity' => array(
					'label'       => __( 'Price Sensitivity', 'tracksies' ),
					'description' => __( 'Track if customer uses discounts frequently.', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tags.engagement' => array(
					'label'       => __( 'Engagement Channel', 'tracksies' ),
					'description' => __( 'Tags based on recency and risk of churn.', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tags.flags' => array(
					'label'       => __( 'Customer Flags', 'tracksies' ),
					'description' => __( 'Manual flags like VIP, Caution, Banned.', 'tracksies' ),
					'parent'      => 'hq.tags',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.interactions' => array(
					'label'       => __( 'Interaction Logging', 'tracksies' ),
					'description' => __( 'Log notes, complaints, preferences, and other customer interactions.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.aliases' => array(
					'label'       => __( 'Customer Aliases', 'tracksies' ),
					'description' => __( 'Track alternative emails, addresses, and identifiers for customers.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.audit_log' => array(
					'label'       => __( 'Audit Log', 'tracksies' ),
					'description' => __( 'Track changes to customers, settings, and staff actions.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.intel_panel' => array(
					'label'       => __( 'Intel Panel', 'tracksies' ),
					'description' => __( 'Customer intelligence panel on WooCommerce order screens.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.hide_woo_metaboxes' => array(
					'label'       => __( 'Replace WooCommerce order panels', 'tracksies' ),
					'description' => __( 'Hides the WooCommerce Order Data and Order Items metaboxes on the order edit screen. Order Hub provides all the same information. Disable this if you experience compatibility issues with other plugins.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.order_statuses' => array(
					'label'       => __( 'Custom Order Statuses', 'tracksies' ),
					'description' => __( 'Add Packed, Shipped, Ready for Pickup statuses for better order flow.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tracking' => array(
					'label'       => __( 'Shipment Tracking', 'tracksies' ),
					'description' => __( 'Add tracking numbers with carrier presets and auto-generated tracking URLs.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.tracking_auto_shipped' => array(
					'label'       => __( 'Auto-Shipped Status', 'tracksies' ),
					'description' => __( 'Automatically set order to Shipped when tracking is added.', 'tracksies' ),
					'parent'      => 'hq.tracking',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.packed_by' => array(
					'label'       => __( 'Packed By Tracking', 'tracksies' ),
					'description' => __( 'Track which staff member packed each order.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.priority' => array(
					'label'       => __( 'Order Priority', 'tracksies' ),
					'description' => __( 'Set priority levels on orders for packing queue.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.order_sync' => array(
					'label'       => __( 'Order Sync', 'tracksies' ),
					'description' => __( 'Sync WooCommerce orders to customer transaction history.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.import' => array(
					'label'       => __( 'Import Orders', 'tracksies' ),
					'description' => __( 'One-time sync of existing WooCommerce orders to build customer profiles, lifetime values, and badge data.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.digital_auto_complete' => array(
					'label'       => __( 'Digital Auto-Complete', 'tracksies' ),
					'description' => __( 'Automatically complete orders with only digital/downloadable products.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),
				// Email Features.
				'hq.emails' => array(
					'label'       => __( 'Email System', 'tracksies' ),
					'description' => __( 'Branded email templates and notifications.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.emails.store_alerts' => array(
					'label'       => __( 'Store Alerts', 'tracksies' ),
					'description' => __( 'Send alerts to store owners (new orders, low stock, etc.).', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.emails.customer' => array(
					'label'       => __( 'Customer Emails', 'tracksies' ),
					'description' => __( 'Transactional emails to customers.', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.emails.digest' => array(
					'label'       => __( 'Daily Digest', 'tracksies' ),
					'description' => __( 'Daily summary email of store activity.', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.status_emails' => array(
					'label'       => __( 'Status Change Emails', 'tracksies' ),
					'description' => __( 'Send customer emails when order status changes (Packed, Shipped, Ready).', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.status_emails.packed' => array(
					'label'       => __( 'Packed Email', 'tracksies' ),
					'description' => __( 'Email when order is packed.', 'tracksies' ),
					'parent'      => 'hq.status_emails',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.status_emails.shipped' => array(
					'label'       => __( 'Shipped Email', 'tracksies' ),
					'description' => __( 'Email when order ships with tracking info.', 'tracksies' ),
					'parent'      => 'hq.status_emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.status_emails.ready_pickup' => array(
					'label'       => __( 'Ready for Pickup Email', 'tracksies' ),
					'description' => __( 'Email when order is ready for customer pickup.', 'tracksies' ),
					'parent'      => 'hq.status_emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.status_alerts' => array(
					'label'       => __( 'Status Alerts', 'tracksies' ),
					'description' => __( 'Alert store owner when orders change status.', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.seller_emails' => array(
					'label'       => __( 'Seller Emails', 'tracksies' ),
					'description' => __( 'Branded emails to customers from the store.', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.review_requests' => array(
					'label'       => __( 'Review Request Emails', 'tracksies' ),
					'description' => __( 'Automated emails asking customers for reviews after purchase.', 'tracksies' ),
					'parent'      => 'hq.emails',
					'category'    => 'modules',
					'default'     => true,
				),
				// PDF Documents.
				'hq.pdf' => array(
					'label'       => __( 'PDF Documents', 'tracksies' ),
					'description' => __( 'Generate PDF invoices and packing slips.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.pdf.invoices' => array(
					'label'       => __( 'Invoices', 'tracksies' ),
					'description' => __( 'Generate PDF invoices for orders.', 'tracksies' ),
					'parent'      => 'hq.pdf',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.pdf.packing_slips' => array(
					'label'       => __( 'Packing Slips', 'tracksies' ),
					'description' => __( 'Generate PDF packing slips for fulfilment.', 'tracksies' ),
					'parent'      => 'hq.pdf',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.pdf.email_attachment' => array(
					'label'       => __( 'Email Attachment', 'tracksies' ),
					'description' => __( 'Automatically attach invoice PDF to WooCommerce order emails.', 'tracksies' ),
					'parent'      => 'hq.pdf',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.pdf.frontend_download' => array(
					'label'       => __( 'Frontend Download', 'tracksies' ),
					'description' => __( 'Allow customers to download invoice PDFs from My Account orders.', 'tracksies' ),
					'parent'      => 'hq.pdf',
					'category'    => 'modules',
					'default'     => false,
				),
				'hq.pdf.sequential_numbers' => array(
					'label'       => __( 'Sequential Invoice Numbers', 'tracksies' ),
					'description' => __( 'Generate sequential invoice numbers independent of order numbers (e.g. INV-00001).', 'tracksies' ),
					'parent'      => 'hq.pdf',
					'category'    => 'modules',
					'default'     => false,
				),
				// Form Capture.
				'hq.form_capture' => array(
					'label'       => __( 'Form Capture', 'tracksies' ),
					'description' => __( 'Capture contact form submissions and link to customers.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),

				// Backend Processing (packing dashboard, split packing, returns, priority rules).
				'hq.packing_dashboard' => array(
					'label'       => __( 'Backend Packing & Fulfilment', 'tracksies' ),
					'description' => __( 'Backend dashboard for packing and fulfilment in WooCommerce admin.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.split_packing' => array(
					'label'       => __( 'Flexible Split Packing', 'tracksies' ),
					'description' => __( 'Pack orders your way — ship items in multiple packages, split quantities, or mark items unavailable with automatic refunds.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.split_packing.multi_package' => array(
					'label'       => __( 'Multi-Package Fulfillment', 'tracksies' ),
					'description' => __( 'Distribute order items across multiple packages (e.g., ship fragile items separately).', 'tracksies' ),
					'parent'      => 'hq.split_packing',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.split_packing.partial_qty' => array(
					'label'       => __( 'Partial Quantity Packing', 'tracksies' ),
					'description' => __( 'Pack specific quantities of an item — pack 1 of 3 units now, remaining 2 later.', 'tracksies' ),
					'parent'      => 'hq.split_packing',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.split_packing.unavailable' => array(
					'label'       => __( 'Item Unavailability', 'tracksies' ),
					'description' => __( 'Mark items as unavailable with reason tracking (out of stock, damaged, discontinued).', 'tracksies' ),
					'parent'      => 'hq.split_packing',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.split_packing.auto_refund' => array(
					'label'       => __( 'Auto-Refund on Unavailable', 'tracksies' ),
					'description' => __( 'Automatically create partial refund when marking items as unavailable with "Refund customer" resolution.', 'tracksies' ),
					'parent'      => 'hq.split_packing.unavailable',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.returns' => array(
					'label'       => __( 'Returns Processing', 'tracksies' ),
					'description' => __( 'Full returns workflow: RMA generation, customer self-service, inspection, refunds. Adds Returns menu and My Account endpoint.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.priority_rules' => array(
					'label'       => __( 'Priority Rules', 'tracksies' ),
					'description' => __( 'Configurable rules to prioritise orders by shipping method, customer status, order value, products, and more.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => true,
				),
				'hq.reports' => array(
					'label'       => __( 'Scheduled Reports', 'tracksies' ),
					'description' => __( 'Automated email digests with store activity summaries (daily/weekly). For interactive analytics, use Squizzie.', 'tracksies' ),
					'parent'      => 'modules.hq',
					'category'    => 'modules',
					'default'     => false,
				),

				// Integrations (with Woo).
				'integrations.wp_fusion' => array(
					'label'       => __( 'WP Fusion', 'tracksies' ),
					'description' => __( 'Sync Tracksies data with your CRM and marketing automation tools.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'integrations',
					'default'     => false,
				),
				'integrations.review_import' => array(
					'label'       => __( 'Review Import', 'tracksies' ),
					'description' => __( 'Import reviews from other platforms into Trustie.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),

				// Tools (with Woo).
				'tools.seeder' => array(
					'label'       => __( 'Test Data Seeder', 'tracksies' ),
					'description' => __( 'Generate test products, customers, orders and reviews for development and demos.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'tools',
					'default'     => true,
				),
			) );
		}

		// =====================================================
		// SQUIZZIE FEATURES - Only if Tracksies Squizzie is installed
		// =====================================================
		if ( defined( 'TRACKSIES_SQUIZZIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.squizzie' => array(
					'label'       => __( 'Tracksies Squizzie', 'tracksies' ),
					'description' => __( 'Analytics and reporting for your WooCommerce store. Custom reports, scheduled delivery, and PDF export.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				// Analytics.
				'squizzie.dashboard' => array(
					'label'       => __( 'Analytics Dashboard', 'tracksies' ),
					'description' => __( 'Interactive dashboard with charts and key metrics.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.charts' => array(
					'label'       => __( 'Charts & Visualisations', 'tracksies' ),
					'description' => __( 'Interactive charts for revenue, orders, products, and customers.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.clv' => array(
					'label'       => __( 'Customer Lifetime Value', 'tracksies' ),
					'description' => __( 'Track and predict customer lifetime value based on purchase history.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.profit' => array(
					'label'       => __( 'Profit Tracking', 'tracksies' ),
					'description' => __( 'Track product costs and calculate profit margins on orders.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				// Reports.
				'squizzie.reports' => array(
					'label'       => __( 'Custom Reports', 'tracksies' ),
					'description' => __( 'Build custom reports with drag-and-drop widgets.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.pdf' => array(
					'label'       => __( 'PDF Export', 'tracksies' ),
					'description' => __( 'Export reports to PDF with your branding.', 'tracksies' ),
					'parent'      => 'squizzie.reports',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.scheduler' => array(
					'label'       => __( 'Scheduled Reports', 'tracksies' ),
					'description' => __( 'Automatically send reports on a schedule (daily, weekly, monthly).', 'tracksies' ),
					'parent'      => 'squizzie.reports',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.templates' => array(
					'label'       => __( 'Report Templates', 'tracksies' ),
					'description' => __( 'Pre-built report templates for common use cases.', 'tracksies' ),
					'parent'      => 'squizzie.reports',
					'category'    => 'modules',
					'default'     => false,
				),
				// Integrations.
				'squizzie.google_analytics' => array(
					'label'       => __( 'Google Analytics', 'tracksies' ),
					'description' => __( 'Pull data from Google Analytics into your reports.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => false,
				),
				'squizzie.google_search' => array(
					'label'       => __( 'Google Search Console', 'tracksies' ),
					'description' => __( 'Track search clicks, impressions, CTR and position from Google Search Console.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.google_business' => array(
					'label'       => __( 'Google Business Profile', 'tracksies' ),
					'description' => __( 'Monitor profile views, calls, direction requests and reviews from Google Business Profile.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.google_pagespeed' => array(
					'label'       => __( 'PageSpeed Insights', 'tracksies' ),
					'description' => __( 'Track performance scores, Core Web Vitals and accessibility from PageSpeed Insights.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
				'squizzie.google_sheets' => array(
					'label'       => __( 'Google Sheets Export', 'tracksies' ),
					'description' => __( 'Export report data to Google Sheets. Includes running logs that build trend data over time.', 'tracksies' ),
					'parent'      => 'modules.squizzie',
					'category'    => 'modules',
					'default'     => true,
				),
			) );
		}

		// =====================================================
		// TRUSTIE FEATURES - Only if Trustie Pro is installed
		// =====================================================
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.trustie' => array(
					'label'       => __( 'Tracksies Trustie', 'tracksies' ),
					'description' => __( 'Premium reviews and testimonials system with custom forms, photo uploads, and smart email sequences.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				// ---- REVIEWS ----
				'trustie.reviews' => array(
					'label'       => __( 'Reviews', 'tracksies' ),
					'description' => __( 'Product and store reviews from customers. Collect feedback on purchases, display star ratings, and build social proof for your products.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
					'requires'    => 'woocommerce',
				),
				'trustie.custom_forms' => array(
					'label'       => __( 'Custom Review Forms', 'tracksies' ),
					'description' => __( 'Create custom review forms with multiple questions beyond just star rating and text.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.regulated_products' => array(
					'label'       => __( 'Regulated Products', 'tracksies' ),
					'description' => __( 'Add reviewer guidance, forced moderation, and keyword flagging for products subject to advertising regulations.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.ugc' => array(
					'label'       => __( 'Photo Reviews', 'tracksies' ),
					'description' => __( 'Allow customers to upload photos with their reviews.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
					'trustie.site_reviews' => array(
					'label'       => __( 'Site Reviews', 'tracksies' ),
					'description' => __( 'Collect general store/brand reviews separate from product reviews. Works without WooCommerce.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.floating_widget' => array(
					'label'       => __( 'Floating Review/Testimonial Widget', 'tracksies' ),
					'description' => __( 'Show a floating tab on your site that slides out to display reviews and testimonials.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.sequences' => array(
					'label'       => __( 'Smart Email Sequences', 'tracksies' ),
					'description' => __( 'Send multiple review request reminders with automatic stop when review is received.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.google_reviews' => array(
					'label'       => __( 'Google Reviews', 'tracksies' ),
					'description' => __( 'Display Google Business reviews on your site via Places API.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.trustpilot_reviews' => array(
					'label'       => __( 'Trustpilot Reviews', 'tracksies' ),
					'description' => __( 'Display Trustpilot reviews on your site via API or TrustBox widget.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.import_wizard' => array(
					'label'       => __( 'Import Reviews', 'tracksies' ),
					'description' => __( 'Migrate reviews from WooCommerce, other review plugins, or CSV files with field mapping.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.helpful_voting' => array(
					'label'       => __( 'Helpful Voting', 'tracksies' ),
					'description' => __( 'Add "Was this helpful?" voting buttons to reviews. Customers can upvote useful reviews.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.product_reviews' => array(
					'label'       => __( 'Product Page Reviews', 'tracksies' ),
					'description' => __( 'Replace WooCommerce default reviews tab with enhanced Tracksies reviews on product pages.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.review_title' => array(
					'label'       => __( 'Review Titles', 'tracksies' ),
					'description' => __( 'Allow customers to add a title/headline to their reviews.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
				),
				'trustie.qa' => array(
					'label'       => __( 'Q&A System', 'tracksies' ),
					'description' => __( 'Product questions and answers. Customers can ask questions and get answers from other customers or staff.', 'tracksies' ),
					'parent'      => 'trustie.reviews',
					'category'    => 'modules',
					'default'     => true,
					'requires'    => 'woocommerce',
				),
				'trustie.merchant_feed' => array(
					'label'       => __( 'Google Merchant Feed', 'tracksies' ),
					'description' => __( 'Generate product review feeds for Google Merchant Center to show star ratings in Google Shopping.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => false,
					'requires'    => 'woocommerce',
				),
				// ---- TESTIMONIALS ----
				'trustie.testimonials' => array(
					'label'       => __( 'Testimonials', 'tracksies' ),
					'description' => __( 'Service-based endorsements from clients. Collect and display testimonials for your services, consulting, or professional work.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
				// ---- SHARED FEATURES ----
				'trustie.moderation' => array(
					'label'       => __( 'Moderation Queue', 'tracksies' ),
					'description' => __( 'Review and approve submissions before publishing. Includes approve/reject controls and owner responses.', 'tracksies' ),
					'parent'      => 'modules.trustie',
					'category'    => 'modules',
					'default'     => true,
				),
			) );
		} elseif ( defined( 'TRUSTIE_VERSION' ) ) {
			// =====================================================
			// TRUSTIE FREE FEATURES - Basic features without Pro
			// =====================================================
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.trustie_free' => array(
					'label'       => __( 'Trustie Free', 'tracksies' ),
					'description' => __( 'Free reviews and testimonials system. Display customer feedback, collect testimonials, and show star ratings.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				// Testimonials.
				'trustie_free.testimonials' => array(
					'label'       => __( 'Testimonials', 'tracksies' ),
					'description' => __( 'Collect and display customer testimonials with customizable forms, field configuration, and "Copy to Google" post-submit flow.', 'tracksies' ),
					'parent'      => 'modules.trustie_free',
					'category'    => 'modules',
					'default'     => true,
				),
				// Product Reviews (requires WooCommerce).
				'trustie_free.reviews' => array(
					'label'       => __( 'Product Reviews', 'tracksies' ),
					'description' => __( 'WooCommerce product reviews with star ratings.', 'tracksies' ),
					'parent'      => 'modules.trustie_free',
					'category'    => 'modules',
					'default'     => true,
					'requires'    => 'woocommerce',
				),
				// Review Request Email (single email after order completion).
				'trustie_free.review_requests' => array(
					'label'       => __( 'Review Request Email', 'tracksies' ),
					'description' => __( 'Send a single email after order completion asking customers for reviews.', 'tracksies' ),
					'parent'      => 'trustie_free.reviews',
					'category'    => 'modules',
					'default'     => true,
					'requires'    => 'woocommerce',
				),
				// Google Reviews Display.
				'trustie_free.google_reviews' => array(
					'label'       => __( 'Google Reviews', 'tracksies' ),
					'description' => __( 'Display Google Business reviews on your site via Places API.', 'tracksies' ),
					'parent'      => 'modules.trustie_free',
					'category'    => 'modules',
					'default'     => true,
				),
				// Floating Widget.
				'trustie_free.floating_widget' => array(
					'label'       => __( 'Floating Widget', 'tracksies' ),
					'description' => __( 'Show a floating reviews tab on your site that opens to display testimonials and reviews.', 'tracksies' ),
					'parent'      => 'modules.trustie_free',
					'category'    => 'modules',
					'default'     => true,
				),
				// Moderation (auto-approve threshold).
				'trustie_free.moderation' => array(
					'label'       => __( 'Moderation', 'tracksies' ),
					'description' => __( 'Auto-approve reviews above a star threshold. Lower-rated reviews go to pending for manual review.', 'tracksies' ),
					'parent'      => 'modules.trustie_free',
					'category'    => 'modules',
					'default'     => true,
				),
			) );
		}

		// =====================================================
		// PACKSIE FEATURES - Only if Tracksies Packsie is installed (requires Woo)
		// =====================================================
		if ( defined( 'TRACKSIES_PACKSIE_VERSION' ) ) {
			$this->feature_definitions = array_merge( $this->feature_definitions, array(
				'modules.packsie' => array(
					'label'       => __( 'Tracksies Packsie', 'tracksies' ),
					'description' => __( 'Frontend dashboards for warehouse staff with packing and returns interfaces.', 'tracksies' ),
					'parent'      => null,
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.staff_dashboard' => array(
					'label'       => __( 'Staff Dashboard', 'tracksies' ),
					'description' => __( 'Unified staff dashboard with Orders, Returns, and Customers tabs.', 'tracksies' ),
					'parent'      => 'modules.packsie',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.staff_nav' => array(
					'label'       => __( 'Staff Navigation Bar', 'tracksies' ),
					'description' => __( 'Shared navigation bar across all staff dashboards for easy switching.', 'tracksies' ),
					'parent'      => 'modules.packsie',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.dashboard' => array(
					'label'       => __( 'Packing Dashboard', 'tracksies' ),
					'description' => __( 'Streamlined fulfilment interface for warehouse staff.', 'tracksies' ),
					'parent'      => 'modules.packsie',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.sound_alerts' => array(
					'label'       => __( 'Sound Alerts', 'tracksies' ),
					'description' => __( 'Play sounds for new orders and actions.', 'tracksies' ),
					'parent'      => 'packsie.dashboard',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.auto_refresh' => array(
					'label'       => __( 'Auto Refresh', 'tracksies' ),
					'description' => __( 'Automatically refresh order queue every 30 seconds.', 'tracksies' ),
					'parent'      => 'packsie.dashboard',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.returns_tab' => array(
					'label'       => __( 'Returns Tab', 'tracksies' ),
					'description' => __( 'Returns management tab in the unified staff dashboard.', 'tracksies' ),
					'parent'      => 'packsie.staff_dashboard',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.customers_tab' => array(
					'label'       => __( 'Customers Tab', 'tracksies' ),
					'description' => __( 'Customer search and profiles tab in the staff dashboard.', 'tracksies' ),
					'parent'      => 'packsie.staff_dashboard',
					'category'    => 'modules',
					'default'     => true,
				),
				'packsie.staff' => array(
					'label'       => __( 'Staff Management', 'tracksies' ),
					'description' => __( 'Manage staff members for packing attribution and interaction assignment.', 'tracksies' ),
					'parent'      => 'modules.packsie',
					'category'    => 'modules',
					'default'     => false,
				),
			) );
		}

		/**
		 * Filter feature definitions.
		 *
		 * Allows add-on plugins (Tracksies HQ, etc.) to register their features.
		 *
		 * @since 1.0.0
		 * @param array $feature_definitions Feature definitions.
		 */
		$this->feature_definitions = apply_filters( 'tracksies_feature_definitions', $this->feature_definitions );

		/**
		 * Fires late to allow plugins to register features with full translations.
		 *
		 * Use this for complete registration including labels and descriptions.
		 * Also register feature groups here for UI organization.
		 *
		 * @since 2.0.0
		 * @param Tracksies_Features $features_manager The features instance.
		 */
		do_action( 'tracksies_register_features_late', $this );
	}

	/**
	 * Register hooks based on enabled features.
	 *
	 * Core principle: If it's OFF, hooks are never registered.
	 *
	 * @since 1.0.0
	 */
	private function register_hooks() {
		// Only register hooks for enabled features.
		// This is where the molecular control happens.

		/**
		 * Fires when Tracksies is ready to register feature hooks.
		 *
		 * Add-on plugins should hook here to conditionally register their functionality.
		 *
		 * @since 1.0.0
		 * @param Tracksies_Features $features The features instance.
		 */
		do_action( 'tracksies_register_feature_hooks', $this );
	}

	/**
	 * Check if a feature is enabled.
	 *
	 * Uses dot notation: 'hq.tags.commitment'
	 * Checks parent features automatically - if parent is OFF, child is OFF.
	 * Also checks requirements - if requirement not met, feature is OFF.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key in dot notation.
	 * @return bool True if feature is enabled.
	 */
	public function is_enabled( $feature ) {
		$features = $this->get_all();

		// First check if the feature itself is enabled.
		if ( empty( $features[ $feature ] ) ) {
			return false;
		}

		// Check if this feature has requirements that must be met.
		if ( isset( $this->feature_definitions[ $feature ]['requires'] ) ) {
			$requirement = $this->feature_definitions[ $feature ]['requires'];
			if ( ! $this->is_requirement_met( $requirement ) ) {
				return false;
			}
		}

		// Then check if this feature has a parent defined, and if so, check the parent.
		if ( isset( $this->feature_definitions[ $feature ]['parent'] ) ) {
			$parent = $this->feature_definitions[ $feature ]['parent'];
			if ( ! $this->is_enabled( $parent ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Enable a feature.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key.
	 * @return bool True on success.
	 */
	public function enable( $feature ) {
		return $this->set( $feature, true );
	}

	/**
	 * Disable a feature.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key.
	 * @return bool True on success.
	 */
	public function disable( $feature ) {
		return $this->set( $feature, false );
	}

	/**
	 * Set a feature's enabled state.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key.
	 * @param bool   $enabled Whether to enable or disable.
	 * @return bool True on success.
	 */
	public function set( $feature, $enabled ) {
		$features = $this->get_all();

		$features[ $feature ] = (bool) $enabled;

		if ( ! $enabled ) {
			// Disabling a parent: disable all children recursively.
			$features = $this->disable_children_recursive( $feature, $features );
		} else {
			// Enabling a parent: reset children to their definition defaults.
			// This ensures children like hq.pdf.invoices (default: true) become
			// active when the parent hq.pdf is enabled, even if the activator
			// or a previous disable had set them to false.
			$features = $this->enable_children_defaults( $feature, $features );
		}

		// Clear cache.
		$this->features = null;

		// Note: update_option returns false if value unchanged, so we always return true
		// since the operation itself didn't fail - the value is what we want it to be.
		update_option( 'tracksies_features', $features );

		/**
		 * Fires when a feature is toggled.
		 *
		 * @since 1.0.0
		 * @param string $feature Feature key.
		 * @param bool   $enabled New state.
		 */
		do_action( 'tracksies_feature_toggled', $feature, $enabled );

		return true;
	}

	/**
	 * Recursively disable all children of a feature.
	 *
	 * @since 1.3.0
	 * @param string $parent_key The parent feature key.
	 * @param array  $features   Current feature states.
	 * @return array Updated feature states.
	 */
	private function disable_children_recursive( $parent_key, $features ) {
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( isset( $definition['parent'] ) && $definition['parent'] === $parent_key ) {
				$features[ $key ] = false;
				// Recurse to disable grandchildren.
				$features = $this->disable_children_recursive( $key, $features );
			}
		}
		return $features;
	}

	/**
	 * Reset children to their definition defaults when enabling a parent.
	 *
	 * When a parent feature is enabled, its children should become active
	 * according to their definition defaults. This handles the case where
	 * the activator or a previous disable_children_recursive() set children
	 * to false — enabling the parent should make default-true children active.
	 *
	 * @since 1.3.4
	 * @param string $parent_key The parent feature key.
	 * @param array  $features   Current feature states.
	 * @return array Updated feature states.
	 */
	private function enable_children_defaults( $parent_key, $features ) {
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( isset( $definition['parent'] ) && $definition['parent'] === $parent_key ) {
				// Reset child to its definition default.
				$features[ $key ] = $definition['default'] ?? false;
				// Recurse for grandchildren.
				$features = $this->enable_children_defaults( $key, $features );
			}
		}
		return $features;
	}

	/**
	 * One-time migration: reset children to definition defaults when parent is enabled.
	 *
	 * The activator set ALL features to false, including children whose definition
	 * default is true (e.g., hq.pdf.invoices). When a user enables the parent (hq.pdf),
	 * the children stayed false because they were explicitly saved. This migration
	 * fixes that by resetting default-true children to true when their parent is on.
	 *
	 * @since 1.3.4
	 */
	private function maybe_migrate_children_defaults() {
		if ( get_option( 'tracksies_features_children_migrated' ) ) {
			return;
		}

		$saved_states = get_option( 'tracksies_features', array() );
		if ( empty( $saved_states ) ) {
			update_option( 'tracksies_features_children_migrated', true );
			return;
		}

		$changed = false;

		foreach ( $this->feature_definitions as $key => $definition ) {
			// Only process children with a parent.
			if ( ! isset( $definition['parent'] ) || null === $definition['parent'] ) {
				continue;
			}

			$parent_key    = $definition['parent'];
			$child_default = $definition['default'] ?? false;

			// If parent is enabled, child default is true, but saved state is explicitly false,
			// reset the child to its definition default.
			if ( ! empty( $saved_states[ $parent_key ] )
				&& $child_default
				&& isset( $saved_states[ $key ] )
				&& ! $saved_states[ $key ]
			) {
				$saved_states[ $key ] = true;
				$changed              = true;
			}
		}

		if ( $changed ) {
			update_option( 'tracksies_features', $saved_states );
			// Clear cached features so get_all() picks up changes.
			$this->features = null;
		}

		update_option( 'tracksies_features_children_migrated', true );
	}

	/**
	 * Get all feature states.
	 *
	 * @since 1.0.0
	 * @return array Feature states keyed by feature key.
	 */
	public function get_all() {
		if ( null === $this->features ) {
			$saved_states = get_option( 'tracksies_features', array() );

			// Only return features that are currently defined (ignore stale DB entries).
			$this->features = array();
			foreach ( $this->feature_definitions as $key => $definition ) {
				$this->features[ $key ] = isset( $saved_states[ $key ] ) ? $saved_states[ $key ] : $definition['default'];
			}
		}

		return $this->features;
	}

	/**
	 * Get features with their full definitions.
	 *
	 * Returns feature definitions including label, description, category, etc.
	 * Use this for rendering feature lists in admin UI.
	 *
	 * @since 1.0.0
	 * @return array Feature definitions keyed by feature key.
	 */
	public function get_features() {
		return $this->feature_definitions;
	}

	/**
	 * Get feature definitions.
	 *
	 * @since 1.0.0
	 * @return array Feature definitions.
	 */
	public function get_definitions() {
		return $this->feature_definitions;
	}

	/**
	 * Get feature definition by key.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key.
	 * @return array|null Feature definition or null if not found.
	 */
	public function get_definition( $feature ) {
		return $this->feature_definitions[ $feature ] ?? null;
	}

	/**
	 * Register features from a plugin provider.
	 *
	 * Merges features into the definitions array with provider tracking.
	 * If the same provider re-registers a key, it overwrites silently
	 * (this is how early-to-late registration works).
	 * If a different provider tries to register the same key, it logs
	 * _doing_it_wrong and skips that key.
	 *
	 * @since 2.0.0
	 * @param string $provider Unique provider identifier (e.g. 'trustie-pro', 'tracksies-hq').
	 * @param array  $features Associative array of feature_key => definition.
	 */
	public function register_features( $provider, array $features ) {
		foreach ( $features as $key => $definition ) {
			// Check for ownership conflict.
			if ( isset( $this->feature_providers[ $key ] ) && $this->feature_providers[ $key ] !== $provider ) {
				_doing_it_wrong(
					__METHOD__,
					sprintf(
						/* translators: 1: feature key, 2: conflicting provider, 3: original provider */
						'Feature "%1$s" is already registered by "%2$s", cannot be registered by "%3$s".',
						esc_html( $key ),
						esc_html( $this->feature_providers[ $key ] ),
						esc_html( $provider )
					),
					'2.0.0'
				);
				continue;
			}

			$this->feature_definitions[ $key ] = $definition;
			$this->feature_providers[ $key ]   = $provider;
		}

		// Bust the cached feature states so get_all() recalculates.
		$this->features = null;
	}

	/**
	 * Register feature groups for a module's UI organization.
	 *
	 * @since 2.0.0
	 * @param string $module_key The module parent key (e.g. 'modules.hq').
	 * @param array  $groups     Associative array of group_key => group definition.
	 */
	public function register_feature_groups( $module_key, array $groups ) {
		$this->feature_groups[ $module_key ] = $groups;
	}

	/**
	 * Get feature groups for a module, or all groups.
	 *
	 * @since 2.0.0
	 * @param string|null $module_key Optional module key to get groups for.
	 * @return array|null Groups array, or null if none registered for that module.
	 */
	public function get_feature_groups( $module_key = null ) {
		if ( null === $module_key ) {
			return $this->feature_groups;
		}
		return $this->feature_groups[ $module_key ] ?? null;
	}

	/**
	 * Get child features of a parent.
	 *
	 * @since 1.0.0
	 * @param string $parent Parent feature key.
	 * @return array Child feature keys.
	 */
	public function get_children( $parent ) {
		$children = array();

		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( isset( $definition['parent'] ) && $definition['parent'] === $parent ) {
				$children[] = $key;
			}
		}

		return $children;
	}

	/**
	 * Get category definitions.
	 *
	 * @since 1.0.0
	 * @return array Category definitions with labels and descriptions.
	 */
	public function get_categories() {
		$categories = array(
			'modules' => array(
				'label'       => __( 'Modules', 'tracksies' ),
				'description' => __( 'Tracksies modules extend core functionality. Woo adds WooCommerce intelligence including order processing and returns. Packsie provides frontend dashboards for warehouse staff. Enable modules here, then configure their sub-features below.', 'tracksies' ),
				'icon'        => 'fa-puzzle-piece',
			),
			'communications' => array(
				'label'       => __( 'Communications', 'tracksies' ),
				'description' => __( 'Control how Tracksies communicates. Email templates, PDF documents, and scheduled reports. For reliable email delivery, configure SMTP in your WordPress settings.', 'tracksies' ),
				'icon'        => 'fa-envelope',
			),
			'integrations' => array(
				'label'       => __( 'Integrations', 'tracksies' ),
				'description' => __( 'Connect with third-party tools. Page builders add Tracksies elements to your builder\'s library. Form plugins create customer records automatically. Enable only what you need.', 'tracksies' ),
				'icon'        => 'fa-plug',
			),
			'tools' => array(
				'label'       => __( 'Tools', 'tracksies' ),
				'description' => __( 'Development and testing utilities. Enable tools for demo data generation and diagnostics.', 'tracksies' ),
				'icon'        => 'fa-toolbox',
			),
		);

		/**
		 * Filter feature categories.
		 *
		 * @since 1.0.0
		 * @param array $categories Category definitions.
		 */
		return apply_filters( 'tracksies_feature_categories', $categories );
	}

	/**
	 * Get features organized by category for settings UI.
	 *
	 * @since 1.0.0
	 * @param string $category Optional category to filter by.
	 * @return array Features grouped by category.
	 */
	public function get_by_category( $category = null ) {
		$by_category = array();
		$states      = $this->get_all();

		foreach ( $this->feature_definitions as $key => $definition ) {
			$feat_category = $definition['category'] ?? 'modules';

			if ( null !== $category && $feat_category !== $category ) {
				continue;
			}

			if ( ! isset( $by_category[ $feat_category ] ) ) {
				$by_category[ $feat_category ] = array();
			}

			// Include as top-level: features with no parent, OR features whose
			// parent is in a different category (cross-category promotion).
			$is_top_level = ( null === $definition['parent'] );
			if ( ! $is_top_level && null !== $definition['parent'] ) {
				$parent_def      = $this->feature_definitions[ $definition['parent'] ] ?? null;
				$parent_category = $parent_def ? ( $parent_def['category'] ?? 'modules' ) : 'modules';
				if ( $parent_category !== $feat_category ) {
					$is_top_level = true;
				}
			}

			if ( $is_top_level ) {
				$requirement = $definition['requires'] ?? null;
				$requirement_met = empty( $requirement ) || $this->is_requirement_met( $requirement );

				$by_category[ $feat_category ][ $key ] = array(
					'key'             => $key,
					'label'           => $definition['label'] ?? $key,
					'description'     => $definition['description'] ?? '',
					'enabled'         => ! empty( $states[ $key ] ) && $requirement_met,
					'requires'        => $requirement,
					'requirement_met' => $requirement_met,
					'children'        => array(),
				);
			}
		}

		// Build a flat map of which root each feature belongs to, then add children/grandchildren.
		// This approach is more robust than checking $by_category[$category][$parent_key] directly,
		// which only finds parents at root level and can miss features in edge cases.
		$root_map = array(); // Maps feature key → root key it belongs to.

		// Phase 2: Add direct children to their root parents (level 1).
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( null === $definition['parent'] ) {
				continue;
			}

			$parent_key    = $definition['parent'];
			$feat_category = $definition['category'] ?? 'modules';

			if ( null !== $category && $feat_category !== $category ) {
				continue;
			}

			// Check if parent is a root-level feature.
			if ( isset( $by_category[ $feat_category ][ $parent_key ] ) ) {
				$requirement        = $definition['requires'] ?? null;
				$requirement_met    = empty( $requirement ) || $this->is_requirement_met( $requirement );
				$parent_req_met     = $by_category[ $feat_category ][ $parent_key ]['requirement_met'];

				$by_category[ $feat_category ][ $parent_key ]['children'][ $key ] = array(
					'key'             => $key,
					'label'           => $definition['label'] ?? $key,
					'description'     => $definition['description'] ?? '',
					'enabled'         => ! empty( $states[ $key ] ) && $requirement_met && $parent_req_met,
					'requires'        => $requirement,
					'requirement_met' => $requirement_met && $parent_req_met,
					'children'        => array(),
				);
				$root_map[ $key ] = $parent_key;
			}
		}

		// Phase 3: Add grandchildren (level 2) - features whose parent is a child of a root.
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( null === $definition['parent'] ) {
				continue;
			}

			// Skip if already added as a direct child.
			$parent_key    = $definition['parent'];
			$feat_category = $definition['category'] ?? 'modules';

			if ( null !== $category && $feat_category !== $category ) {
				continue;
			}

			// If the parent was added as a child in Phase 2, we know its root.
			if ( isset( $root_map[ $parent_key ] ) ) {
				$root_key = $root_map[ $parent_key ];
				if ( isset( $by_category[ $feat_category ][ $root_key ]['children'][ $parent_key ] ) ) {
					$requirement     = $definition['requires'] ?? null;
					$requirement_met = empty( $requirement ) || $this->is_requirement_met( $requirement );
					$parent_req_met  = $by_category[ $feat_category ][ $root_key ]['children'][ $parent_key ]['requirement_met'];

					$by_category[ $feat_category ][ $root_key ]['children'][ $parent_key ]['children'][ $key ] = array(
						'key'             => $key,
						'label'           => $definition['label'] ?? $key,
						'description'     => $definition['description'] ?? '',
						'enabled'         => ! empty( $states[ $key ] ) && $requirement_met && $parent_req_met,
						'requires'        => $requirement,
						'requirement_met' => $requirement_met && $parent_req_met,
					);
					$root_map[ $key ] = $root_key;
				}
			}
		}

		// Verification pass: ensure all features with a root-level parent are present in children.
		// This catches edge cases where features are defined but not placed by the phases above.
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( null === $definition['parent'] ) {
				continue;
			}

			$parent_key    = $definition['parent'];
			$feat_category = $definition['category'] ?? 'modules';

			if ( null !== $category && $feat_category !== $category ) {
				continue;
			}

			// Only verify features whose parent is a root — deeper nesting is handled by Phase 3.
			if ( ! isset( $by_category[ $feat_category ][ $parent_key ] ) ) {
				continue;
			}

			// If this feature is already in the parent's children, skip.
			if ( isset( $by_category[ $feat_category ][ $parent_key ]['children'][ $key ] ) ) {
				continue;
			}

			// Missing child — add it now.
			$requirement     = $definition['requires'] ?? null;
			$requirement_met = empty( $requirement ) || $this->is_requirement_met( $requirement );
			$parent_req_met  = $by_category[ $feat_category ][ $parent_key ]['requirement_met'];

			$by_category[ $feat_category ][ $parent_key ]['children'][ $key ] = array(
				'key'             => $key,
				'label'           => $definition['label'] ?? $key,
				'description'     => $definition['description'] ?? '',
				'enabled'         => ! empty( $states[ $key ] ) && $requirement_met && $parent_req_met,
				'requires'        => $requirement,
				'requirement_met' => $requirement_met && $parent_req_met,
				'children'        => array(),
			);
			$root_map[ $key ] = $parent_key;

			// Also add any grandchildren for this newly-added child.
			foreach ( $this->feature_definitions as $gc_key => $gc_def ) {
				if ( isset( $gc_def['parent'] ) && $gc_def['parent'] === $key ) {
					$gc_cat = $gc_def['category'] ?? 'modules';
					if ( null !== $category && $gc_cat !== $category ) {
						continue;
					}
					$gc_req     = $gc_def['requires'] ?? null;
					$gc_req_met = empty( $gc_req ) || $this->is_requirement_met( $gc_req );
					$by_category[ $feat_category ][ $parent_key ]['children'][ $key ]['children'][ $gc_key ] = array(
						'key'             => $gc_key,
						'label'           => $gc_def['label'] ?? $gc_key,
						'description'     => $gc_def['description'] ?? '',
						'enabled'         => ! empty( $states[ $gc_key ] ) && $gc_req_met && $requirement_met && $parent_req_met,
						'requires'        => $gc_req,
						'requirement_met' => $gc_req_met && $requirement_met && $parent_req_met,
					);
				}
			}
		}

		return null !== $category ? ( $by_category[ $category ] ?? array() ) : $by_category;
	}

	/**
	 * Get features organized by hierarchy for settings UI.
	 *
	 * @since 1.0.0
	 * @return array Hierarchical feature structure.
	 */
	public function get_hierarchy() {
		$hierarchy = array();
		$states    = $this->get_all();

		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( null === $definition['parent'] ) {
				// Top-level feature.
				$hierarchy[ $key ] = array(
					'key'         => $key,
					'label'       => $definition['label'],
					'description' => $definition['description'],
					'enabled'     => ! empty( $states[ $key ] ),
					'children'    => array(),
				);
			}
		}

		// Add children.
		foreach ( $this->feature_definitions as $key => $definition ) {
			if ( null !== $definition['parent'] && isset( $hierarchy[ $definition['parent'] ] ) ) {
				$hierarchy[ $definition['parent'] ]['children'][ $key ] = array(
					'key'         => $key,
					'label'       => $definition['label'],
					'description' => $definition['description'],
					'enabled'     => ! empty( $states[ $key ] ),
				);
			}
		}

		return $hierarchy;
	}

	/**
	 * Bulk update feature states.
	 *
	 * @since 1.0.0
	 * @param array $features Array of feature key => enabled state.
	 * @return bool True on success.
	 */
	public function bulk_update( $features ) {
		$current = $this->get_all();

		foreach ( $features as $key => $enabled ) {
			// Only update known features.
			if ( isset( $this->feature_definitions[ $key ] ) ) {
				$current[ $key ] = (bool) $enabled;

				// If disabling a parent, disable children.
				if ( ! $enabled ) {
					foreach ( $this->get_children( $key ) as $child ) {
						$current[ $child ] = false;
					}
				}
			}
		}

		// Clear cache.
		$this->features = null;

		$result = update_option( 'tracksies_features', $current );

		/**
		 * Fires after bulk feature update.
		 *
		 * @since 1.0.0
		 * @param array $features Updated features.
		 */
		do_action( 'tracksies_features_bulk_updated', $features );

		return $result;
	}

	/**
	 * Check if a feature requirement is met.
	 *
	 * @since 1.3.0
	 * @param string $requirement The requirement key (e.g., 'woocommerce').
	 * @return bool True if requirement is met.
	 */
	public function is_requirement_met( $requirement ) {
		if ( empty( $requirement ) ) {
			return true;
		}

		switch ( strtolower( $requirement ) ) {
			case 'woocommerce':
			case 'woo':
				return class_exists( 'WooCommerce' ) || defined( 'WC_VERSION' );

			case 'gravityforms':
				return class_exists( 'GFForms' ) || class_exists( 'GFAPI' );

			case 'wpforms':
				return defined( 'WPFORMS_VERSION' ) || function_exists( 'wpforms' );

			case 'fluentform':
			case 'fluentforms':
				return defined( 'FLUENTFORM_VERSION' ) || defined( 'FLUENTFORM' );

			case 'cf7':
			case 'contactform7':
				return defined( 'WPCF7_VERSION' ) || class_exists( 'WPCF7' );

			default:
				/**
				 * Filter to check custom requirements.
				 *
				 * @since 1.3.0
				 * @param bool   $met         Whether the requirement is met.
				 * @param string $requirement The requirement key.
				 */
				return apply_filters( 'tracksies_requirement_met', false, $requirement );
		}
	}

	/**
	 * Get human-readable label for a requirement.
	 *
	 * @since 1.3.0
	 * @param string $requirement The requirement key.
	 * @return string Human-readable label.
	 */
	public function get_requirement_label( $requirement ) {
		$labels = array(
			'woocommerce' => __( 'Requires WooCommerce', 'tracksies' ),
			'woo'         => __( 'Requires WooCommerce', 'tracksies' ),
		);

		return $labels[ strtolower( $requirement ) ] ?? sprintf(
			/* translators: %s: requirement name */
			__( 'Requires %s', 'tracksies' ),
			ucfirst( $requirement )
		);
	}

	/**
	 * Get list of enabled features (for debugging/status).
	 *
	 * @since 1.0.0
	 * @return array List of enabled feature keys.
	 */
	public function get_enabled_list() {
		$enabled = array();
		$all     = $this->get_all();

		foreach ( $all as $key => $state ) {
			if ( $state ) {
				$enabled[] = $key;
			}
		}

		return $enabled;
	}
}
