<?php
/**
 * Trustie Uninstall
 *
 * Cleans up plugin data when the user deletes the plugin via wp-admin.
 * This file is called by WordPress automatically — it does NOT run on deactivation.
 *
 * @package Trustie
 * @since 1.1.6
 */

// Exit if not called by WordPress uninstall.
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Plugin options.
delete_option( 'trustie_settings' );
delete_option( 'trustie_request_settings' );
delete_option( 'trustie_review_templates' );
delete_option( 'trustie_review_unsubscribed' );
delete_option( 'trustie_layout_settings' );

// Appsero tracking options.
delete_option( 'trustie_allow_tracking' );
delete_option( 'trustie_tracking_notice' );
delete_option( 'trustie_tracking_last_send' );
delete_option( 'trustie_tracking_skipped' );

// Transients.
delete_transient( 'tracksies_scanned_fonts' );

// Clean up Google reviews cache transients.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, bulk transient deletion.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '_transient_trustie_google_reviews_%'
	    OR option_name LIKE '_transient_timeout_trustie_google_reviews_%'"
);

// Only delete Brand Hub if no other Tracksies plugin is active.
$trustie_other_tracksies_active = false;
$trustie_active_plugins         = get_option( 'active_plugins', array() );
foreach ( $trustie_active_plugins as $plugin ) {
	if (
		false !== strpos( $plugin, 'tracksies-hq/' ) ||
		false !== strpos( $plugin, 'trustie-pro/' ) ||
		false !== strpos( $plugin, 'tracksies-pipesie/' ) ||
		false !== strpos( $plugin, 'tracksies-packsie/' )
	) {
		$trustie_other_tracksies_active = true;
		break;
	}
}

if ( ! $trustie_other_tracksies_active ) {
	delete_option( 'tracksies_brand_hub' );
	delete_option( 'tracksies_features' );
}

// Clean up cron jobs (safety net — deactivation hook should handle this).
wp_clear_scheduled_hook( 'trustie_send_requests' );

// Remove testimonial CPT posts and their meta.
$trustie_testimonials = get_posts( array(
	'post_type'      => 'trustie_testimonial',
	'post_status'    => 'any',
	'posts_per_page' => -1,
	'fields'         => 'ids',
) );

foreach ( $trustie_testimonials as $post_id ) {
	wp_delete_post( $post_id, true );
}

// Clean up review request order meta.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, bulk meta deletion.
$wpdb->query(
	"DELETE FROM {$wpdb->postmeta}
	 WHERE meta_key IN (
		'_trustie_review_request_due',
		'_trustie_review_request_sent',
		'_trustie_review_request_status'
	 )"
);

// Flush rewrite rules to remove /reviews/ endpoint.
flush_rewrite_rules();
