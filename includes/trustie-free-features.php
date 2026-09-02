<?php
/**
 * Trustie Free feature registration.
 *
 * Registers all trustie_free.* features and the modules.trustie_free parent
 * with the shared Tracksies Features system.
 *
 * This file is loaded at file-load time (not in a hook) so the action
 * hooks are registered before the features class fires them.
 *
 * @package Trustie
 * @since 1.0.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Early registration: keys, defaults, parents, requires, icon, color.
 * No translations here — this fires before init.
 *
 * @param Tracksies_Features $features_manager The features instance.
 */
function trustie_free_register_features( $features_manager ) {
	// Guard for backward compat with older shared class.
	if ( ! method_exists( $features_manager, 'register_features' ) ) {
		return;
	}

	$features_manager->register_features( 'trustie-free', array(
		'modules.trustie_free' => array(
			'parent'   => null,
			'default'  => true,
			'category' => 'modules',
			'icon'     => 'fa-star',
			'color'    => '#F4AF30',
		),
		'trustie_free.testimonials' => array(
			'parent'  => 'modules.trustie_free',
			'default' => true,
		),
		'trustie_free.reviews' => array(
			'parent'   => 'modules.trustie_free',
			'default'  => true,
			'requires' => 'woocommerce',
		),
		'trustie_free.review_requests' => array(
			'parent'   => 'trustie_free.reviews',
			'default'  => true,
			'requires' => 'woocommerce',
		),
		'trustie_free.google_reviews' => array(
			'parent'  => 'modules.trustie_free',
			'default' => true,
		),
		'trustie_free.floating_widget' => array(
			'parent'  => 'modules.trustie_free',
			'default' => true,
		),
		'trustie_free.moderation' => array(
			'parent'  => 'modules.trustie_free',
			'default' => true,
		),
		'trustie_free.import_tools' => array(
			'parent'  => 'modules.trustie_free',
			'default' => true,
		),
	) );
}
add_action( 'tracksies_register_features', 'trustie_free_register_features' );

/**
 * Late registration: full definitions with translated labels and descriptions,
 * plus feature groups for UI organization.
 *
 * @param Tracksies_Features $features_manager The features instance.
 */
function trustie_free_register_features_late( $features_manager ) {
	// Guard for backward compat with older shared class.
	if ( ! method_exists( $features_manager, 'register_features' ) ) {
		return;
	}

	$features_manager->register_features( 'trustie-free', array(
		'modules.trustie_free' => array(
			'label'       => __( 'Trustie Free', 'tracksies' ),
			'description' => __( 'Free reviews and testimonials system. Display customer feedback, collect testimonials, and show star ratings.', 'tracksies' ),
			'parent'      => null,
			'category'    => 'modules',
			'default'     => true,
			'icon'        => 'fa-star',
			'color'       => '#F4AF30',
		),
		'trustie_free.testimonials' => array(
			'label'       => __( 'Testimonials', 'tracksies' ),
			'description' => __( 'Collect and display customer testimonials with customizable forms, field configuration, and "Copy to Google" post-submit flow.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
		),
		'trustie_free.reviews' => array(
			'label'       => __( 'Product Reviews', 'tracksies' ),
			'description' => __( 'WooCommerce product reviews with star ratings.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
			'requires'    => 'woocommerce',
		),
		'trustie_free.review_requests' => array(
			'label'       => __( 'Review Request Email', 'tracksies' ),
			'description' => __( 'Send a single email after order completion asking customers for reviews.', 'tracksies' ),
			'parent'      => 'trustie_free.reviews',
			'category'    => 'modules',
			'default'     => true,
			'requires'    => 'woocommerce',
		),
		'trustie_free.google_reviews' => array(
			'label'       => __( 'Google Reviews', 'tracksies' ),
			'description' => __( 'Display Google Business reviews on your site via Places API.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
		),
		'trustie_free.floating_widget' => array(
			'label'       => __( 'Floating Widget', 'tracksies' ),
			'description' => __( 'Show a floating reviews tab on your site that opens to display testimonials and reviews.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
		),
		'trustie_free.moderation' => array(
			'label'       => __( 'Moderation', 'tracksies' ),
			'description' => __( 'Auto-approve reviews above a star threshold. Lower-rated reviews go to pending for manual review.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
		),
		'trustie_free.import_tools' => array(
			'label'       => __( 'Import Tools', 'tracksies' ),
			'description' => __( 'One-time migration utilities — convert WordPress comments to reviews, sync product ratings, and import from other testimonial plugins. Disable once your data is in place to declutter the admin nav.', 'tracksies' ),
			'parent'      => 'modules.trustie_free',
			'category'    => 'modules',
			'default'     => true,
		),
	) );

	// Register feature groups for Trustie Free module tile UI.
	if ( method_exists( $features_manager, 'register_feature_groups' ) ) {
		$features_manager->register_feature_groups( 'modules.trustie_free', array(
			'reviews' => array(
				'label'    => __( 'Reviews', 'tracksies' ),
				'icon'     => 'fa-star',
				'features' => array( 'trustie_free.reviews' ),
			),
			'display' => array(
				'label'    => __( 'Display', 'tracksies' ),
				'icon'     => 'fa-desktop',
				'features' => array( 'trustie_free.floating_widget', 'trustie_free.testimonials' ),
			),
			'admin' => array(
				'label'    => __( 'Admin Tools', 'tracksies' ),
				'icon'     => 'fa-screwdriver-wrench',
				'features' => array( 'trustie_free.moderation', 'trustie_free.import_tools' ),
			),
			'integrations' => array(
				'label'    => __( 'Integrations', 'tracksies' ),
				'icon'     => 'fa-plug',
				'features' => array( 'trustie_free.google_reviews' ),
			),
		) );
	}
}
add_action( 'tracksies_register_features_late', 'trustie_free_register_features_late' );
