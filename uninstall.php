<?php
/**
 * Trustie Uninstall
 *
 * Cleans up plugin data when the user deletes the plugin via wp-admin.
 * This file is called by WordPress automatically - it does NOT run on deactivation.
 *
 * WHAT THIS DELIBERATELY LEAVES BEHIND, AND WHY
 *
 * Trustie Pro uses the same testimonials, settings, reviews page settings,
 * email templates, unsubscribe list and review-request records as Free. The
 * ordinary upgrade path is to activate Pro, which switches Free off, then
 * delete Free from the Plugins screen to tidy up. This file runs on that
 * delete, and it used to wipe all of it - permanently removing every
 * testimonial Pro was showing, with no bin to restore from and no export.
 *
 *   - Testimonials are never deleted here. They are customers' own words, and
 *     Trustie Pro deletes nothing on uninstall either. Left in place,
 *     reinstalling Trustie brings them straight back.
 *   - Anything Trustie Pro also reads is kept while Trustie Pro is INSTALLED,
 *     not just active: a merchant can delete Free while Pro is switched off
 *     and turn Pro back on later.
 *
 * @package Trustie
 * @since 1.1.6
 */

// Exit if not called by WordPress uninstall.
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Is Trustie Pro anywhere on this site? Installed, not merely active - see above.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$trustie_pro_present = false;
foreach ( array_keys( (array) get_plugins() ) as $trustie_plugin_file ) {
	if ( 'trustie-pro.php' === basename( $trustie_plugin_file ) ) {
		$trustie_pro_present = true;
		break;
	}
}

// Free's own tracking options. Trustie Pro keeps its consent under its own keys.
delete_option( 'trustie_allow_tracking' );
delete_option( 'trustie_tracking_notice' );
delete_option( 'trustie_tracking_last_send' );
delete_option( 'trustie_tracking_skipped' );

// Caches. These rebuild themselves, so clearing them loses nothing.
delete_transient( 'tracksies_scanned_fonts' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, bulk transient deletion.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '_transient_trustie_google_reviews_%'
	    OR option_name LIKE '_transient_timeout_trustie_google_reviews_%'"
);

// Review-request meta only Free ever writes.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, bulk meta deletion.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_trustie_review_request_status'" );

if ( ! $trustie_pro_present ) {
	// Settings and records Trustie Pro also reads - removed only when Pro is
	// nowhere on the site. The unsubscribe list is among them, and keeping it
	// while Pro exists is what stops customers who opted out being emailed.
	delete_option( 'trustie_settings' );
	delete_option( 'trustie_request_settings' );
	delete_option( 'trustie_review_templates' );
	delete_option( 'trustie_review_unsubscribed' );
	delete_option( 'trustie_layout_settings' );

	// Scheduled review requests. Pro reads these to know what is due and sent.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, bulk meta deletion.
	$wpdb->query(
		"DELETE FROM {$wpdb->postmeta}
		 WHERE meta_key IN (
			'_trustie_review_request_due',
			'_trustie_review_request_sent'
		 )"
	);

	// Pro schedules its own review requests on this same hook.
	wp_clear_scheduled_hook( 'trustie_send_requests' );
}

// Brand Hub and the feature switches are shared by every Tracksies plugin.
$trustie_other_tracksies_active = $trustie_pro_present;
$trustie_active_plugins         = get_option( 'active_plugins', array() );
foreach ( (array) $trustie_active_plugins as $plugin ) {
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

// Testimonials are deliberately NOT deleted. See the note at the top.

// Flush rewrite rules to remove /reviews/ endpoint.
flush_rewrite_rules();
