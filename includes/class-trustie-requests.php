<?php
/**
 * Review Request Emails for Trustie.
 *
 * Sends a single review request email X days after order processing.
 *
 * @package Trustie
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Trustie_Requests' ) ) {
	return;
}

/**
 * Trustie Requests class.
 */
class Trustie_Requests {

	/**
	 * Schema version for the review-request log table. Bump when columns
	 * change so maybe_upgrade() runs the migration.
	 */
	const LOG_DB_VERSION = '1.0.0';

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Requests
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Requests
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
		$this->register_hooks();
	}

	/**
	 * Register hooks.
	 */
	private function register_hooks() {
		// Site review request hook (for Pipeline and other integrations).
		// This works without WooCommerce for general testimonial requests.
		add_action( 'trustie_request_site_review', array( $this, 'send_site_review_request' ), 10, 2 );

		// WooCommerce product review requests (only when WooCommerce is active).
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// Run schema migrations on each admin pageload — Appsero/webhook
		// deploys never re-fire the activation hook, so feedback_git_deploy_bypasses_activation_hook
		// in auto-memory says hook upgrades to admin_init for new schema to land.
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );

		// Schedule cron job for product review requests.
		// This is THE email system - used by both Free and Pro for seamless up/downgrade.
		add_action( 'init', array( $this, 'schedule_cron' ) );
		add_action( 'trustie_send_requests', array( $this, 'process_review_requests' ) );
		add_action( 'trustie_cleanup_review_requests', array( $this, 'run_cleanup' ) );

		// Track order for review request scheduling. Listening on the generic
		// woocommerce_order_status_changed hook with a whitelist of statuses
		// that mean "customer has, or is about to have, the goods" — covers
		// stock WooCommerce statuses (processing, completed) plus Tracksies
		// HQ's custom ones (packed, partially-shipped, shipped, ready-pickup)
		// without needing an add_action per status. Future custom statuses
		// only need to be added to the whitelist below.
		// The handler is idempotent (checks _trustie_review_request_scheduled
		// and _trustie_review_request_due meta before doing anything), so
		// orders moving through multiple whitelisted statuses schedule once.
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 10, 4 );

		// Add email actions for WooCommerce.
		add_filter( 'woocommerce_email_classes', array( $this, 'add_email_class' ) );

		// CRITICAL: Stop sequences when customer leaves a review.
		add_action( 'comment_post', array( $this, 'on_review_submitted' ), 10, 3 );

		// Cancel review request when order is cancelled, refunded, or failed.
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'on_order_cancelled' ) );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'on_order_cancelled' ) );
		add_action( 'woocommerce_order_status_failed', array( $this, 'on_order_cancelled' ) );

		// Cancel review request when a return is approved.
		add_action( 'tracksies_return_status_updated', array( $this, 'on_return_approved' ), 10, 3 );

		// Handle unsubscribe requests.
		add_action( 'init', array( $this, 'handle_unsubscribe' ) );

		// Handle review landing (email links go to the review form).
		add_action( 'init', array( $this, 'handle_review_landing' ) );
		// After signing in from a review email, back to the form - whatever
		// page the site's own login redirect chose.
		add_action( 'template_redirect', array( $this, 'maybe_return_to_review' ), 1 );
	}

	/**
	 * Check if sequences are enabled.
	 *
	 * @return bool Always false in Free — multi-email sequences are not a Free feature.
	 */
	private function sequences_enabled() {
		return false;
	}

	/**
	 * Get email styles from Brand Hub or fallback to Trustie settings.
	 *
	 * @return array Style values for email templates.
	 */
	private function get_email_styles() {
		// Try Brand Hub first.
		if ( class_exists( 'Tracksies_Brand_Hub' ) ) {
			$brand_hub = Tracksies_Brand_Hub::get_instance();
			$styles = $brand_hub->get_inline_styles();

			return array(
				'primary_color'    => $styles['primary'] ?? '#3E7CB1',
				'header_bg'        => $styles['header_bg'] ?? '#3E7CB1',
				'header_text'      => $styles['header_text'] ?? '#ffffff',
				'footer_bg'        => $styles['footer_bg'] ?? '#f9f9f9',
				'footer_text'      => $styles['footer_text'] ?? '#666666',
				'text_color'       => $styles['color'] ?? '#333333',
				'star_color'       => $styles['rating_star'] ?? '#FFB800',
				'surface_color'    => $styles['surface'] ?? '#f9f9f9',
				'border_color'     => $styles['border'] ?? '#eeeeee',
				'button_text'      => '#ffffff',
				'font_body'        => $styles['font_body'] ?? "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
			);
		}

		// Try Brand Hub option directly (for when class isn't loaded).
		$brand_hub = get_option( 'tracksies_brand_hub', array() );
		if ( ! empty( $brand_hub['colours'] ) ) {
			return array(
				'primary_color'    => $brand_hub['colours']['primary'] ?? '#3E7CB1',
				'header_bg'        => $brand_hub['colours']['header_bg'] ?? '#3E7CB1',
				'header_text'      => $brand_hub['colours']['header_text'] ?? '#ffffff',
				'footer_bg'        => $brand_hub['colours']['footer_bg'] ?? '#f9f9f9',
				'footer_text'      => $brand_hub['colours']['footer_text'] ?? '#666666',
				'text_color'       => $brand_hub['colours']['text'] ?? '#333333',
				'star_color'       => $brand_hub['colours']['stars'] ?? $brand_hub['rating']['star_color'] ?? '#FFB800',
				'surface_color'    => $brand_hub['colours']['surface'] ?? '#f9f9f9',
				'border_color'     => $brand_hub['colours']['border'] ?? '#eeeeee',
				'button_text'      => $brand_hub['colours']['button_primary_text'] ?? '#ffffff',
				'font_body'        => "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
			);
		}

		// Fall back to Trustie settings.
		$settings = trustie_get_settings();
		return array(
			'primary_color'    => $settings['primary_color'] ?? '#0073aa',
			'header_bg'        => $settings['primary_color'] ?? '#0073aa',
			'header_text'      => '#ffffff',
			'footer_bg'        => '#f9f9f9',
			'footer_text'      => '#666666',
			'text_color'       => '#333333',
			'star_color'       => $settings['star_color'] ?? '#FFB800',
			'surface_color'    => '#f9f9f9',
			'border_color'     => '#eeeeee',
			'button_text'      => '#ffffff',
			'font_body'        => "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
		);
	}

	/**
	 * Whether Tracksies HQ is active.
	 *
	 * HQ supplies the despatch order statuses, so when it is present review
	 * request timing runs from the shipping date rather than the purchase date.
	 * Used by on_order_status_changed() to pick the trigger statuses.
	 *
	 * HQ is the sole registrar of wc-shipped, wc-packed, wc-ready-pickup and wc-picked-up
	 * (tracksies-hq .../class-tracksies-hq-order-status.php). Packsie registers
	 * no order statuses, so one constant is the complete check - this previously
	 * tested TRACKSIES_HQ_VERSION twice, which was a copy-paste rather than a
	 * second plugin.
	 *
	 * @return bool True when HQ is active.
	 */
	private function parent_plugin_active() {
		return defined( 'TRACKSIES_HQ_VERSION' );
	}

	/**
	 * Order statuses in which a scheduled review request may be waiting.
	 *
	 * One definition for the sender, the queue screen, the stats, the sent list
	 * and the cleanup. It used to be copied into all five, so a status added to
	 * one could be missed by the rest - and HQ's picked-up, the FINAL status for
	 * a collected order, was in none of them. A pickup order was scheduled, left
	 * this list when the customer collected it, and was never sent.
	 *
	 * Covers every status an order can REST in after it is scheduled, not only
	 * the ones that trigger scheduling. ready-pickup stays so requests scheduled
	 * under the previous trigger are still found.
	 *
	 * @return string[] Statuses without the wc- prefix.
	 */
	private function get_queue_statuses() {
		return (array) apply_filters(
			'trustie_review_queue_statuses',
			array( 'processing', 'packed', 'shipped', 'ready-pickup', 'picked-up', 'completed' )
		);
	}

	/**
	 * Get settings.
	 *
	 * @return array Settings.
	 */
	public function get_settings() {
		$defaults = array(
			'enabled'           => true,
			'days_after'        => 7,
			'email_subject'     => __( 'How was your order from {site_title}?', 'trustie' ),
			'email_heading'     => __( 'We\'d love your feedback!', 'trustie' ),
			'email_body'        => __( "Hi {customer_name},\n\nWe hope you're enjoying your recent order! We'd really appreciate it if you could take a moment to leave a review.\n\nYour feedback helps other customers and helps us improve.\n\nThank you!", 'trustie' ),
			'button_text'       => __( 'Leave a Review', 'trustie' ),
			// Sequence settings (Pro).
			'sequence_enabled'  => true,
			'sequence_emails'   => 3,
			'sequence_delays'   => array( 7, 14, 21 ), // Days after order for each email.
			'stop_on_review'    => true, // Always true - core feature.
		);

		$settings = get_option( 'trustie_request_settings', array() );

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Save settings.
	 *
	 * @param array $settings Settings to save.
	 */
	public function save_settings( $settings ) {
		$sanitized = array(
			'enabled'          => ! empty( $settings['enabled'] ),
			'days_after'       => max( 1, min( 60, absint( $settings['days_after'] ?? 7 ) ) ),
			'email_subject'    => sanitize_text_field( $settings['email_subject'] ?? '' ),
			'email_heading'    => sanitize_text_field( $settings['email_heading'] ?? '' ),
			'email_body'       => sanitize_textarea_field( $settings['email_body'] ?? '' ),
			'button_text'      => sanitize_text_field( $settings['button_text'] ?? '' ),
			// Sequence settings (Pro).
			'sequence_enabled' => ! empty( $settings['sequence_enabled'] ),
			'sequence_emails'  => max( 1, min( 5, absint( $settings['sequence_emails'] ?? 3 ) ) ),
		);

		// Sanitize sequence delays.
		if ( ! empty( $settings['sequence_delays'] ) && is_array( $settings['sequence_delays'] ) ) {
			$sanitized['sequence_delays'] = array_map( 'absint', $settings['sequence_delays'] );
			sort( $sanitized['sequence_delays'] );
		}

		update_option( 'trustie_request_settings', $sanitized );
	}

	/**
	 * Get sequence delays based on settings.
	 *
	 * @return array Array of delay days for each email.
	 */
	private function get_sequence_delays() {
		$settings = $this->get_settings();

		// Free version: single email.
		if ( ! $this->sequences_enabled() || empty( $settings['sequence_enabled'] ) ) {
			return array( $settings['days_after'] );
		}

		// Pro: get delays from templates.
		// IMPORTANT: The initial email delay uses days_after from settings (user-configurable).
		// Follow-up email delays come from templates.
		$templates = get_option( 'trustie_review_templates', array() );
		$template_keys = array( 'initial', 'followup_1', 'followup_2', 'followup_3' );
		$delays = array();

		foreach ( $template_keys as $index => $key ) {
			$template = $templates[ $key ] ?? array();

			// Only include if template is active.
			$is_active = $template['is_active'] ?? ( $index < 2 ); // Default: initial and followup_1 active.

			if ( $is_active ) {
				if ( 'initial' === $key ) {
					// Initial email uses days_after from settings (single source of truth).
					$delays[] = absint( $settings['days_after'] );
				} else {
					// Follow-up emails use their template delay, must be > initial delay.
					$template_delay = $template['delay_days'] ?? ( ( $index + 1 ) * 7 );
					// Ensure follow-up is at least 3 days after the initial email.
					$min_followup = $settings['days_after'] + ( $index * 3 );
					$delays[] = max( absint( $template_delay ), $min_followup );
				}
			}
		}

		// If no templates active, fall back to single email.
		if ( empty( $delays ) ) {
			return array( $settings['days_after'] );
		}

		// Sort delays to ensure proper order.
		sort( $delays );

		return $delays;
	}

	/**
	 * Track order completion - schedule review request sequence.
	 *
	 * @param int      $order_id Order ID.
	 * @param WC_Order $order    Order object.
	 */
	/**
	 * Whitelist-checked dispatcher for woocommerce_order_status_changed.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status (without wc- prefix).
	 * @param string   $to       New status (without wc- prefix).
	 * @param WC_Order $order    Order object.
	 */
	public function on_order_status_changed( $order_id, $from, $to, $order = null ) {
		// WHEN THE CLOCK STARTS. Three tiers, per
		// features-source/trustie-pro/review-request-emails.md:42-46:
		//
		//   Free          after Processing  payment received. Fine for a shop that
		//                                   despatches the same day.
		//   Pro, no HQ    after Completed   the closest signal WooCommerce itself
		//                                   gives to "the customer has it".
		//   Pro with HQ   after Shipped     HQ moves an order to Shipped once every
		//                                   package has gone out, so the timer
		//                                   starts when the customer is actually
		//                                   expecting the parcel.
		//
		// It has to be ONE ordered choice, not a single combined list.
		// on_order_completed() early-returns once _trustie_review_request_scheduled
		// is set, so the FIRST matching status wins and locks the date in. With
		// 'processing' in the list it always won on a physical order - Woo sets it
		// at payment, before anything ships - so shipped and ready-pickup were
		// unreachable and Pro's timing was identical to Free's.
		//
		// Gated at RUNTIME rather than by shipping a different array in each plugin,
		// because either plugin's copy of this class may win the class_exists race
		// while both are active. Whichever copy runs then behaves the same.
		//
		// 'packed' is deliberately not a trigger: the spec defines Shipped as every
		// package gone out, and packed means still awaiting shipment.
		// 'partially-shipped' stays excluded for the reason it always was - one
		// request at the end of fulfilment, not one per parcel.
		if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
			if ( $this->parent_plugin_active() ) {
				// A pickup order is asked once it is PICKED UP, not when it is merely
				// ready - ready means the customer does not have it yet (Sarah,
				// 26 Sep 2026). picked-up is final in HQ's flow, which is why it must
				// also be in get_queue_statuses(), or the sender never finds it.
				// 'completed' stays as the fallback for an order that never passes
				// through a despatch status at all: digital goods, or one completed by
				// hand. Shipped precedes Completed in HQ's flow, so it still wins when
				// it fires.
				$default_statuses = array( 'shipped', 'picked-up', 'completed' );
			} else {
				// Also what makes rental products work, per the spec: a rental plugin
				// holds the order in Processing for the hire period and only moves it
				// to Completed on return, so the ask lands after the item comes back.
				$default_statuses = array( 'completed' );
			}
		} else {
			// Free, unchanged. The first status change on a normal order is Processing,
			// so the clock starts at purchase, which is Free's documented behaviour.
			$default_statuses = array(
				'processing',          // WC core: paid, awaiting fulfillment
				'packed',              // HQ: packed, awaiting shipment
				'shipped',             // HQ: fully shipped
				'ready-pickup',        // HQ: ready for in-store pickup
				'completed',           // WC core: terminal
			);
		}

		$fulfillment_statuses = apply_filters(
			'trustie_review_request_trigger_statuses',
			$default_statuses
		);

		// Always log the status change so we can see in the debug log whether
		// the hook fires when HQ packs an order, and whether the new status
		// matched the trigger whitelist. Useful for diagnosing missed handoffs.
		if ( class_exists( 'Tracksies_Debug' ) ) {
			Tracksies_Debug::info(
				'trustie',
				sprintf(
					'Order #%d status changed %s → %s; %s',
					(int) $order_id,
					$from,
					$to,
					in_array( $to, $fulfillment_statuses, true ) ? 'in trigger list, dispatching to on_order_completed' : 'not in trigger list, ignoring'
				),
				array( 'order_id' => $order_id, 'from' => $from, 'to' => $to )
			);
		}

		if ( ! in_array( $to, $fulfillment_statuses, true ) ) {
			return;
		}

		$this->on_order_completed( $order_id, $order );
	}

	public function on_order_completed( $order_id, $order = null ) {
		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return;
		}

		$settings = $this->get_settings();

		if ( ! $settings['enabled'] ) {
			return;
		}

		// Check if already scheduled (by Trustie or HQ).
		if ( $order->get_meta( '_trustie_review_request_scheduled' ) ) {
			return;
		}

		// If HQ already set a due date (e.g. via shipped status), don't overwrite it.
		if ( $order->get_meta( '_trustie_review_request_due' ) ) {
			return;
		}

		// Check if customer opted out.
		$email = $order->get_billing_email();
		if ( $this->customer_opted_out( $email ) ) {
			Tracksies_Debug::info( 'trustie', 'Review request skipped for order #' . $order->get_order_number() . ' — customer ' . $email . ' has unsubscribed', array( 'order_id' => $order_id ) );
			return;
		}

		// Get sequence delays.
		$delays = $this->get_sequence_delays();
		$total_steps = count( $delays );
		$completed_at = current_time( 'mysql' );

		// Schedule first email (use current_time for consistency with process_review_requests).
		$first_delay = $delays[0];
		$review_due = wp_date( 'Y-m-d H:i:s', strtotime( "+{$first_delay} days", strtotime( $completed_at ) ) );

		$order->update_meta_data( '_trustie_review_request_due', $review_due );
		$order->update_meta_data( '_trustie_review_request_sent', '0' );
		$order->update_meta_data( '_trustie_review_request_step', 1 );
		$order->update_meta_data( '_trustie_review_request_total_steps', $total_steps );
		$order->update_meta_data( '_trustie_review_request_scheduled', current_time( 'mysql' ) );
		$order->save();

		Tracksies_Debug::info( 'trustie', 'Review request scheduled for order #' . $order->get_order_number() . ' — first email due ' . $review_due . ' (' . $first_delay . ' days, ' . $total_steps . ' emails in sequence)', array( 'order_id' => $order_id, 'email' => $email, 'due' => $review_due ) );
	}

	/**
	 * Handle when a review is submitted - cancel pending sequences.
	 *
	 * @param int        $comment_id       Comment ID.
	 * @param int|string $comment_approved Approval status.
	 * @param array      $comment_data     Comment data.
	 */
	public function on_review_submitted( $comment_id, $comment_approved, $comment_data ) {
		// Only handle product reviews.
		if ( empty( $comment_data['comment_type'] ) || 'review' !== $comment_data['comment_type'] ) {
			return;
		}

		$email = $comment_data['comment_author_email'] ?? '';
		$product_id = $comment_data['comment_post_ID'] ?? 0;

		if ( empty( $email ) || empty( $product_id ) ) {
			return;
		}

		Tracksies_Debug::info( 'trustie', 'Customer ' . $email . ' submitted a review — cancelling pending review request emails', array( 'comment_id' => $comment_id, 'product_id' => $product_id ) );

		// Find orders with this email that have pending review requests.
		$this->cancel_sequences_for_customer( $email, 'Review submitted' );

		/**
		 * Fires when a review is submitted and sequences are cancelled.
		 *
		 * @param int    $comment_id Comment/review ID.
		 * @param string $email      Customer email.
		 * @param int    $product_id Product ID reviewed.
		 */
		do_action( 'trustie_review_submitted_sequence_cancelled', $comment_id, $email, $product_id );
	}

	/**
	 * Cancel review request when order status changes to cancelled, refunded, or failed.
	 *
	 * @param int $order_id Order ID.
	 */
	public function on_order_cancelled( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Only cancel if there's a pending request.
		if ( '0' !== $order->get_meta( '_trustie_review_request_sent' ) ) {
			return;
		}

		$status = $order->get_status();
		$reason_map = array(
			'cancelled' => 'Order cancelled',
			'refunded'  => 'Order refunded',
			'failed'    => 'Order payment failed',
		);

		$reason = $reason_map[ $status ] ?? 'Order status changed';
		$this->cancel_email( $order_id );

		// Update the reason to be more specific than "Manually cancelled".
		$order->update_meta_data( '_trustie_review_request_cancel_reason', $reason );
		$order->save();

		Tracksies_Debug::info( 'trustie', 'Review request cancelled for order #' . $order->get_order_number() . ' — ' . $reason, array( 'order_id' => $order_id ) );
	}

	/**
	 * Cancel review request when a return is initiated for the order.
	 *
	 * If a customer is returning a product, they shouldn't receive a review request.
	 * Triggers on requested, approved, and refunded statuses.
	 *
	 * @param int    $return_id  Return ID.
	 * @param string $new_status New status (requested, approved, rejected, refunded, etc.).
	 * @param string $old_status Previous status.
	 */
	public function on_return_approved( $return_id, $new_status, $old_status ) {
		// Cancel on any return initiation — if they're returning it, they don't want a review request.
		$cancel_statuses = array( 'requested', 'approved', 'refunded' );
		if ( ! in_array( $new_status, $cancel_statuses, true ) ) {
			return;
		}

		// Get the order ID from the return.
		global $wpdb;
		$table_name = $wpdb->prefix . 'tracksies_returns';

		// Only proceed if returns table exists (Woo plugin active).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time check for table existence.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Single lookup by return ID; table name is safe (prefixed constant).
		$order_id = $wpdb->get_var(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is safe (prefixed constant).
			$wpdb->prepare( "SELECT order_id FROM {$table_name} WHERE id = %d", $return_id )
		);

		if ( ! $order_id ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Only cancel if there's a pending request.
		if ( '0' !== $order->get_meta( '_trustie_review_request_sent' ) ) {
			return;
		}

		$this->cancel_email( $order_id );
		$order->update_meta_data( '_trustie_review_request_cancel_reason', 'Return ' . $new_status );
		$order->save();

		Tracksies_Debug::info( 'trustie', 'Review request cancelled for order #' . $order_id . ' — return ' . $new_status, array( 'order_id' => $order_id, 'return_id' => $return_id ) );
	}

	/**
	 * Cancel all pending sequences for a customer.
	 *
	 * @param string $email  Customer email.
	 * @param string $reason Cancellation reason.
	 * @return int Number of orders cancelled.
	 */
	public function cancel_sequences_for_customer( $email, $reason = '' ) {
		if ( empty( $email ) ) {
			return 0;
		}

		// Find orders with pending review requests for this email.
		$orders = wc_get_orders( array(
			'limit'        => -1,
			'status'       => 'completed',
			'billing_email' => $email,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for order meta lookup to find pending sequences.
			'meta_query'   => array(
				array(
					'key'     => '_trustie_review_request_sent',
					'value'   => '0',
					'compare' => '=',
				),
			),
		) );

		$cancelled = 0;
		foreach ( $orders as $order ) {
			// Mark as cancelled (not sent).
			$order->update_meta_data( '_trustie_review_request_sent', '1' );
			$order->update_meta_data( '_trustie_review_request_cancelled', current_time( 'mysql' ) );
			$order->update_meta_data( '_trustie_review_request_cancel_reason', $reason );
			$order->save();
			$cancelled++;
		}

		return $cancelled;
	}

	/**
	 * Check if customer has opted out of review requests.
	 *
	 * @param string $email Customer email.
	 * @return bool True if opted out.
	 */
	private function customer_opted_out( $email ) {
		$opted_out = get_option( 'trustie_review_unsubscribed', array() );
		return in_array( strtolower( $email ), array_map( 'strtolower', $opted_out ), true );
	}

	/**
	 * Handle unsubscribe request.
	 */
	public function handle_unsubscribe() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Secure token-based link, nonce not applicable.
		if ( ! isset( $_GET['trustie_unsubscribe'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Secure token-based link, nonce not applicable.
		$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Secure token-based link, nonce not applicable.
		$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';

		if ( empty( $email ) || ! hash_equals( wp_hash( $email . 'unsubscribe' ), $token ) ) {
			Tracksies_Debug::warning( 'trustie', 'Invalid unsubscribe link attempted', array( 'email' => $email ) );
			wp_die( esc_html__( 'Invalid unsubscribe link.', 'trustie' ) );
		}

		// Add to opted-out list.
		$opted_out = get_option( 'trustie_review_unsubscribed', array() );
		$opted_out[] = strtolower( $email );
		$opted_out = array_unique( $opted_out );
		update_option( 'trustie_review_unsubscribed', $opted_out );

		// Cancel any pending sequences.
		$this->cancel_sequences_for_customer( $email, 'Customer unsubscribed' );

		Tracksies_Debug::info( 'trustie', 'Customer ' . $email . ' unsubscribed from review request emails' );

		wp_die(
			esc_html__( 'You have been unsubscribed from review request emails.', 'trustie' ),
			esc_html__( 'Unsubscribed', 'trustie' ),
			array( 'response' => 200 )
		);
	}

	/**
	 * Generate a secure review link for email.
	 *
	 * @param int    $product_id Product ID.
	 * @param int    $order_id   Order ID.
	 * @param string $email      Customer email.
	 * @return string Review landing URL.
	 */
	public function get_review_link( $product_id, $order_id, $email ) {
		$token = wp_hash( $product_id . $order_id . $email . 'review' );

		return add_query_arg( array(
			'trustie_review' => 1,
			'product'        => $product_id,
			'order'          => $order_id,
			'email'          => rawurlencode( $email ),
			'token'          => $token,
		), home_url() );
	}

	/**
	 * The signed value of the "return to this review" cookie.
	 *
	 * @param string $url     Review form URL (same site).
	 * @param int    $expires Unix time it stops being honoured.
	 * @return string
	 */
	public static function review_return_value( $url, $expires ) {
		$expires = (int) $expires;

		return rawurlencode( (string) $url ) . '|' . $expires . '|' . wp_hash( (string) $url . '|' . $expires . '|trustie-review-return' );
	}

	/**
	 * Remember a review form to come back to after signing in.
	 *
	 * Sites with BuddyBoss or Dokan send everyone to their own page after
	 * login, whatever redirect_to says (TUSA: the member profile). Rather than
	 * fight that, the form is remembered here for 30 minutes and
	 * maybe_return_to_review() brings them back from wherever they land.
	 *
	 * @param string $url Review form URL.
	 */
	public static function remember_review_return( $url ) {
		if ( headers_sent() ) {
			return;
		}
		$expires = time() + 30 * 60;
		setcookie(
			'trustie_review_return',
			self::review_return_value( $url, $expires ),
			array(
				'expires'  => $expires,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * The remembered review form, if there is a valid, unexpired one.
	 *
	 * @return string URL, or ''.
	 */
	public static function pending_review_return() {
		if ( empty( $_COOKIE['trustie_review_return'] ) ) {
			return '';
		}
		$parts = explode( '|', (string) wp_unslash( $_COOKIE['trustie_review_return'] ), 3 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Signature-checked below.
		if ( 3 !== count( $parts ) ) {
			return '';
		}
		$url     = rawurldecode( $parts[0] );
		$expires = (int) $parts[1];
		if ( $expires < time() || ! hash_equals( wp_hash( $url . '|' . $expires . '|trustie-review-return' ), (string) $parts[2] ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Once signed in, go back to the review form the email link was for -
	 * once. The cookie is cleared first, so it can never loop.
	 */
	public function maybe_return_to_review() {
		if ( empty( $_COOKIE['trustie_review_return'] ) || ! is_user_logged_in() ) {
			return;
		}
		// A fresh event review link takes its own route; leave the note for later.
		if ( ! empty( $_GET['trustie_event_review'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks presence.
			return;
		}

		$url = self::pending_review_return();
		unset( $_COOKIE['trustie_review_return'] );
		if ( ! headers_sent() ) {
			setcookie(
				'trustie_review_return',
				'',
				array(
					'expires'  => time() - 3600,
					'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
					'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}

		if ( '' !== $url ) {
			do_action( 'litespeed_control_set_nocache', 'Trustie review return' );
			wp_safe_redirect( $url );
			exit;
		}
	}

	/**
	 * Handle review landing from email links.
	 *
	 * Validates the token, then sends the customer to the product's review form.
	 * It never logs anyone in.
	 */
	public function handle_review_landing() {
		if ( ! isset( $_GET['trustie_review'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Initial routing check only; HMAC token verified below before any data is used.
			return;
		}

		// Read and sanitize parameters first.
		$token      = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- HMAC token verified below.
		$product_id = isset( $_GET['product'] ) ? absint( wp_unslash( $_GET['product'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id   = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$email      = sanitize_email( wp_unslash( $_GET['email'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// SECURITY: Validate HMAC token (timing-safe).
		// This replaces nonce verification for email links because nonces are tied
		// to a user session and cannot work across browsers or devices. The token
		// is generated using wp_hash() with a secret key known only to this site.
		$expected_token = wp_hash( $product_id . $order_id . $email . 'review' );
		if ( ! hash_equals( $expected_token, $token ) ) {
			Tracksies_Debug::warning( 'trustie', 'Invalid review link attempted — token mismatch', array( 'email' => $email, 'product_id' => $product_id, 'order_id' => $order_id ) );
			wp_die( esc_html__( 'Invalid review link. Please check your email for the correct link.', 'trustie' ) );
		}

		// Proof of purchase for the Verified badge: the link came from this
		// order (trustie-review-link.php). Never a login.
		if ( function_exists( 'trustie_free_set_review_link_cookie' ) ) {
			trustie_free_set_review_link_cookie( $order_id, $email );
		}

		// Get the product.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_die( esc_html__( 'Product not found.', 'trustie' ) );
		}

		// Never log anyone in from this link: it does not expire, can be used
		// again, and reaches whoever holds the email, so signing in from it
		// handed the account - a shop owner's included - to anyone the email was
		// forwarded to.
		//
		// Sarah, 10 Oct 2026: "login redirect for account holders, guests
		// straight through". An order placed by a customer account sends a
		// visitor who isn't signed in to the site's login page, then back to the
		// form - they sign in themselves. A guest order goes straight to the
		// form, which takes guest reviews.
		// #reviews, where the stars link too (Sarah, 14 Oct 2026: "just point it
		// at #reviews"). review-anchor.js opens the tab it sits in.
		$review_url = get_permalink( $product_id ) . '#reviews';
		$order      = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
		if ( ! is_user_logged_in() && $order && (int) $order->get_customer_id() > 0 ) {
			static::remember_review_return( $review_url );
			wp_safe_redirect( wp_login_url( $review_url ) );
			exit;
		}
		wp_safe_redirect( $review_url );
		exit;
	}

	/**
	 * Check if customer has already reviewed products from an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool True if customer has reviewed any product from the order.
	 */
	private function customer_reviewed_order( $order ) {
		global $wpdb;

		$email = $order->get_billing_email();
		if ( empty( $email ) ) {
			return false;
		}

		// Get product IDs from order.
		$product_ids = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product ) {
				$product_ids[] = $product->get_id();
				// Also check parent product for variations.
				if ( $product->get_parent_id() ) {
					$product_ids[] = $product->get_parent_id();
				}
			}
		}

		if ( empty( $product_ids ) ) {
			return false;
		}

		// Check for reviews from this email on any of the products.
		$placeholders = implode( ', ', array_fill( 0, count( $product_ids ), '%d' ) );
		$query_args = array_merge( array( $email ), $product_ids );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Real-time check before sending email; $placeholders is generated from array_fill, $wpdb->comments is safe.
		$count = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			WHERE comment_author_email = %s
			AND comment_post_ID IN ({$placeholders})
			AND comment_type = 'review'
			AND comment_approved != 'spam'",
			$query_args
		) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $count > 0;
	}

	/**
	 * Run schema migrations if the stored version is behind LOG_DB_VERSION.
	 *
	 * Hooked to admin_init so Appsero / webhook deploys pick up new schema
	 * without needing the activation hook to fire (deploys bypass it).
	 * Idempotent — dbDelta only ALTERs when the schema differs.
	 */
	public function maybe_upgrade() {
		$installed = get_option( 'trustie_requests_log_db_version', '0' );
		if ( version_compare( $installed, self::LOG_DB_VERSION, '>=' ) ) {
			return;
		}

		self::create_request_log_table();
		update_option( 'trustie_requests_log_db_version', self::LOG_DB_VERSION, false );
	}

	/**
	 * Create / upgrade the review-request log table.
	 *
	 * One row per review-request email actually sent. Survives the 30-day
	 * cleanup of order meta because Squizzie reports need a long-tail
	 * record of "we sent N requests in month M". Per-row insert cost is
	 * negligible (~50 bytes per send).
	 */
	private static function create_request_log_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = $wpdb->prefix . 'tracksies_review_requests_log';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			customer_email varchar(254) NOT NULL,
			step tinyint(3) unsigned NOT NULL DEFAULT 1,
			sent_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_sent_at (sent_at),
			KEY idx_customer_email (customer_email),
			KEY idx_order_id (order_id)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Schedule cron job.
	 */
	public function schedule_cron() {
		// One-time cleanup of legacy hooks from the old monolithic tracksies-woo
		// plugin (split into HQ / Trustie / etc.). The new code listens on
		// `trustie_send_requests`; without this, the old `tracksies_send_review_*`
		// hooks fire hourly forever with no listener.
		if ( '1' !== get_option( 'trustie_legacy_crons_cleaned', '0' ) ) {
			wp_clear_scheduled_hook( 'tracksies_send_review_requests' );
			wp_clear_scheduled_hook( 'tracksies_send_review_reminders' );
			update_option( 'trustie_legacy_crons_cleaned', '1', false );
		}

		if ( ! wp_next_scheduled( 'trustie_send_requests' ) ) {
			wp_schedule_event( time(), 'hourly', 'trustie_send_requests' );
		}

		// Daily cleanup of expired order meta — keeps the Sent tab tidy.
		// The log table is NOT touched by cleanup; it persists for Squizzie
		// reporting independent of order-level retention.
		if ( ! wp_next_scheduled( 'trustie_cleanup_review_requests' ) ) {
			wp_schedule_event( time(), 'daily', 'trustie_cleanup_review_requests' );
		}
	}

	/**
	 * Cron handler — wraps cleanup_old_records() with the configured retention.
	 *
	 * Filter trustie_review_request_retention_days lets installs override the
	 * 30-day default without touching code.
	 */
	public function run_cleanup() {
		$days = (int) apply_filters( 'trustie_review_request_retention_days', 30 );
		$this->cleanup_old_records( $days );
	}

	/**
	 * Unschedule cron job (when parent plugin takes over).
	 */
	private function unschedule_cron() {
		$timestamp = wp_next_scheduled( 'trustie_send_requests' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'trustie_send_requests' );
		}
		$cleanup_ts = wp_next_scheduled( 'trustie_cleanup_review_requests' );
		if ( $cleanup_ts ) {
			wp_unschedule_event( $cleanup_ts, 'trustie_cleanup_review_requests' );
		}
	}

	/**
	 * Process pending review requests.
	 */
	public function process_review_requests() {
		$settings = $this->get_settings();

		if ( ! $settings['enabled'] ) {
			return;
		}

		Tracksies_Debug::debug( 'trustie', 'Review request cron started' );

		// Match the same fulfilment-or-later statuses that the queue UI uses
		// — covers both the standard WC flow (processing / completed) and
		// HQ's custom statuses (packed / shipped / ready-pickup).
		$statuses = $this->get_queue_statuses();

		$orders = wc_get_orders( array(
			'limit'        => 50,
			'status'       => $statuses,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for order meta lookup.
			'meta_key'     => '_trustie_review_request_sent',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Required for order meta lookup.
			'meta_value'   => '0',
			'meta_compare' => '=',
			'orderby'      => 'date',
			'order'        => 'ASC',
		) );

		$now       = current_time( 'mysql' );
		$delays    = $this->get_sequence_delays();
		$sent_count    = 0;
		$skipped_count = 0;
		$failed_count  = 0;

		Tracksies_Debug::debug( 'trustie', count( $orders ) . ' orders in review request queue' );

		foreach ( $orders as $order ) {
			$review_due = $order->get_meta( '_trustie_review_request_due' );

			if ( ! $review_due ) {
				continue;
			}

			// Check if due date has passed.
			if ( strtotime( $review_due ) > strtotime( $now ) ) {
				continue;
			}

			// CRITICAL: Check if customer opted out.
			$email = $order->get_billing_email();
			if ( $this->customer_opted_out( $email ) ) {
				$order->update_meta_data( '_trustie_review_request_sent', '1' );
				$order->update_meta_data( '_trustie_review_request_cancelled', $now );
				$order->update_meta_data( '_trustie_review_request_cancel_reason', 'Customer opted out' );
				$order->save();
				Tracksies_Debug::info( 'trustie', 'Review email skipped for order #' . $order->get_order_number() . ' — customer ' . $email . ' has unsubscribed' );
				++$skipped_count;
				continue;
			}

			// CRITICAL: Check if customer has already reviewed before EVERY email.
			if ( $this->customer_reviewed_order( $order ) ) {
				$order->update_meta_data( '_trustie_review_request_sent', '1' );
				$order->update_meta_data( '_trustie_review_request_cancelled', $now );
				$order->update_meta_data( '_trustie_review_request_cancel_reason', 'Already reviewed' );
				$order->save();
				Tracksies_Debug::info( 'trustie', 'Review email skipped for order #' . $order->get_order_number() . ' — customer already reviewed' );
				++$skipped_count;
				continue;
			}

			// Get current step.
			$current_step = (int) $order->get_meta( '_trustie_review_request_step' );
			$total_steps = (int) $order->get_meta( '_trustie_review_request_total_steps' );

			if ( ! $current_step ) {
				$current_step = 1;
			}
			if ( ! $total_steps ) {
				$total_steps = count( $delays );
			}

			// Send review request for this step.
			$sent = $this->send_review_request( $order, $current_step, $total_steps );

			if ( ! $sent ) {
				// Email failed — leave the request in queue so cron retries next run.
				// (send_review_request() cancels the request itself when the order
				// has nothing reviewable left, so that case does not come back.)
				++$failed_count;
				Tracksies_Debug::warning(
					'trustie',
					'Review request not sent for order #' . $order->get_order_number() . ' (step ' . $current_step . '/' . $total_steps . ')',
					array( 'order_id' => $order->get_id(), 'step' => $current_step )
				);
				continue;
			}

			++$sent_count;

			// Persistent log row — survives the 30-day cleanup of order meta
			// so Squizzie reports can answer "how many requests sent in
			// month M" for any month, not just the last 30 days.
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Single insert into plugin-owned table; no cache to invalidate.
			$wpdb->insert(
				$wpdb->prefix . 'tracksies_review_requests_log',
				array(
					'order_id'       => $order->get_id(),
					'customer_email' => $email,
					'step'           => $current_step,
					'sent_at'        => $now,
				),
				array( '%d', '%s', '%d', '%s' )
			);

			// Record this email was sent.
			$order->update_meta_data( '_trustie_review_request_step_' . $current_step . '_sent', $now );
			$order->update_meta_data( '_trustie_review_request_sent_at', $now );

			// Check if there are more steps in the sequence.
			$next_step = $current_step + 1;
			if ( $next_step <= $total_steps && isset( $delays[ $next_step - 1 ] ) ) {
				// Schedule next email.
				$scheduled_at = $order->get_meta( '_trustie_review_request_scheduled' );
				if ( ! $scheduled_at ) {
					$scheduled_at = $order->get_date_completed() ? $order->get_date_completed()->format( 'Y-m-d H:i:s' ) : $now;
				}
				$next_delay = $delays[ $next_step - 1 ];
				$next_due = wp_date( 'Y-m-d H:i:s', strtotime( "+{$next_delay} days", strtotime( $scheduled_at ) ) );

				$order->update_meta_data( '_trustie_review_request_due', $next_due );
				$order->update_meta_data( '_trustie_review_request_step', $next_step );
				// Keep sent as '0' to allow next email.
			} else {
				// Sequence complete.
				$order->update_meta_data( '_trustie_review_request_sent', '1' );
				$order->update_meta_data( '_trustie_review_request_completed', $now );
			}

			$order->save();
		}

		Tracksies_Debug::info( 'trustie', 'Review request cron completed — ' . $sent_count . ' sent, ' . $skipped_count . ' skipped, ' . $failed_count . ' failed' );
	}

	/**
	 * Send review request email.
	 *
	 * @param WC_Order $order       Order object.
	 * @param int      $step        Current step (1-based).
	 * @param int      $total_steps Total steps in sequence.
	 */
	public function send_review_request( $order, $step = 1, $total_steps = 1 ) {
		$settings = $this->get_settings();

		// Get products from order for review links.
		$products = array();
		$email    = $order->get_billing_email();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && $product->is_visible() ) {
				$products[] = array(
					'name'  => $product->get_name(),
					'url'   => $this->get_review_link( $product->get_id(), $order->get_id(), $email ),
					'image' => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ),
				);
			}
		}

		if ( empty( $products ) ) {
			// Nothing on this order can be reviewed any more — every item has
			// been deleted, unpublished, or hidden from the catalogue. Retrying
			// can never succeed, so cancel with a reason rather than returning
			// null and letting the caller treat it as a failed send: that
			// requeued the order and the cron picked it up and silently dropped
			// it every hour, indefinitely.
			$order->update_meta_data( '_trustie_review_request_sent', '1' );
			$order->update_meta_data( '_trustie_review_request_cancelled', current_time( 'mysql' ) );
			$order->update_meta_data( '_trustie_review_request_cancel_reason', 'No reviewable products' );
			$order->save();

			Tracksies_Debug::info(
				'trustie',
				'Review request cancelled for order #' . $order->get_order_number() . ' — no reviewable products remain on the order',
				array( 'order_id' => $order->get_id() )
			);

			return false;
		}

		// Get template based on step.
		$template = $this->get_email_template( $step, $total_steps );

		// Build unsubscribe URL.
		$email = $order->get_billing_email();
		$unsubscribe_url = add_query_arg( array(
			'trustie_unsubscribe' => 1,
			'email'               => $email,
			'token'               => wp_hash( $email . 'unsubscribe' ),
		), home_url() );

		// Replace placeholders.
		$replacements = array(
			'{site_title}'      => get_bloginfo( 'name' ),
			'{customer_name}'   => $order->get_billing_first_name(),
			'{order_number}'    => $order->get_order_number(),
			'{unsubscribe_url}' => $unsubscribe_url,
		);

		$subject     = strtr( $template['subject'], $replacements );
		$heading     = strtr( $template['heading'], $replacements );
		$body        = strtr( $template['body'], $replacements );
		$button_text = $template['button_text'] ?? $settings['button_text'];

		// Build email HTML.
		$email_html = $this->get_email_html( $order, $products, $heading, $body, $button_text, $unsubscribe_url );

		// Send email.
		$to = $order->get_billing_email();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$sent = wp_mail( $to, $subject, $email_html, $headers );

		if ( $sent ) {
			Tracksies_Debug::info( 'trustie', 'Review request email sent to ' . $to . ' for order #' . $order->get_order_number() . ' (step ' . $step . '/' . $total_steps . ')', array( 'order_id' => $order->get_id() ) );

			/**
			 * Fires after review request email is sent.
			 *
			 * @param WC_Order $order       Order object.
			 * @param array    $products    Products in order.
			 * @param int      $step        Current step.
			 * @param int      $total_steps Total steps.
			 */
			do_action( 'trustie_review_request_sent', $order, $products, $step, $total_steps );
		} else {
			Tracksies_Debug::error( 'trustie', 'Review request email to ' . $to . ' failed to send for order #' . $order->get_order_number() . ' — check your SMTP settings', array( 'order_id' => $order->get_id(), 'step' => $step ) );
		}

		return $sent;
	}

	/**
	 * Get email template for a specific step.
	 *
	 * @param int $step        Current step (1-based).
	 * @param int $total_steps Total steps.
	 * @return array Template with subject, heading, body, button_text.
	 */
	private function get_email_template( $step, $total_steps ) {
		$settings = $this->get_settings();

		// Map step number to template key.
		$step_keys = array(
			1 => 'initial',
			2 => 'followup_1',
			3 => 'followup_2',
			4 => 'followup_3',
		);

		$template_key = $step_keys[ $step ] ?? 'initial';

		// Get custom templates from new Pro UI.
		$templates = get_option( 'trustie_review_templates', array() );

		// Default templates.
		$defaults = array(
			'initial' => array(
				'subject'     => __( 'How was your order from {site_title}?', 'trustie' ),
				'heading'     => __( "We'd love your feedback!", 'trustie' ),
				'body'        => __( "Hi {customer_name},\n\nWe hope you're enjoying your recent order! We'd really appreciate it if you could take a moment to leave a review.\n\nYour feedback helps other customers and helps us improve.", 'trustie' ),
				'button_text' => __( 'Leave a Review', 'trustie' ),
			),
			'followup_1' => array(
				'subject'     => __( 'Quick reminder: We\'d love to hear from you!', 'trustie' ),
				'heading'     => __( 'How was your order?', 'trustie' ),
				'body'        => __( "Hi {customer_name},\n\nJust a friendly reminder - we'd love to hear what you think about your recent order.\n\nIt only takes a minute and really helps us and other customers!", 'trustie' ),
				'button_text' => __( 'Write a Review', 'trustie' ),
			),
			'followup_2' => array(
				'subject'     => __( 'Your opinion matters to us', 'trustie' ),
				'heading'     => __( 'We value your feedback', 'trustie' ),
				'body'        => __( "Hi {customer_name},\n\nWe noticed you haven't had a chance to review your recent purchase yet.\n\nYour honest feedback helps us improve and helps others make informed decisions.", 'trustie' ),
				'button_text' => __( 'Share Your Experience', 'trustie' ),
			),
			'followup_3' => array(
				'subject'     => __( 'Last chance to share your thoughts', 'trustie' ),
				'heading'     => __( 'One more reminder', 'trustie' ),
				'body'        => __( "Hi {customer_name},\n\nThis is our final reminder about reviewing your order. We won't ask again after this!\n\nIf you have a moment, we'd really appreciate hearing about your experience.", 'trustie' ),
				'button_text' => __( 'Leave Feedback', 'trustie' ),
			),
		);

		// Merge saved template with defaults.
		$template = wp_parse_args( $templates[ $template_key ] ?? array(), $defaults[ $template_key ] ?? $defaults['initial'] );

		// For Free version or step 1, also check legacy settings.
		if ( 1 === $step && empty( $templates['initial'] ) ) {
			$template['subject'] = $settings['email_subject'] ?? $template['subject'];
			$template['heading'] = $settings['email_heading'] ?? $template['heading'];
			$template['body']    = $settings['email_body'] ?? $template['body'];
		}

		return $template;
	}

	/**
	 * Get email HTML using Brand Hub template.
	 *
	 * @param WC_Order $order           Order object.
	 * @param array    $products        Products array.
	 * @param string   $heading         Email heading.
	 * @param string   $body            Email body.
	 * @param string   $button_text     Button text.
	 * @param string   $unsubscribe_url Unsubscribe URL.
	 * @return string Email HTML.
	 */
	private function get_email_html( $order, $products, $heading, $body, $button_text, $unsubscribe_url = '' ) {
		// Get styles from Brand Hub.
		$styles = $this->get_email_styles();

		// Build the email content (body section).
		ob_start();
		?>
		<h2 style="margin: 0 0 20px; color: <?php echo esc_attr( $styles['text_color'] ); ?>; font-size: 22px;">
			<?php echo esc_html( $heading ); ?>
		</h2>
		<div style="color: <?php echo esc_attr( $styles['text_color'] ); ?>; font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
			<?php echo nl2br( esc_html( $body ) ); ?>
		</div>

		<!-- Products -->
		<?php foreach ( $products as $product ) : ?>
			<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom: 20px; background: <?php echo esc_attr( $styles['surface_color'] ); ?>; border-radius: 8px;">
				<tr>
					<td width="80" style="padding: 15px;">
						<?php if ( ! empty( $product['image'] ) ) : ?>
							<img src="<?php echo esc_url( $product['image'] ); ?>" alt="" width="60" height="60" style="border-radius: 6px; object-fit: cover;">
						<?php endif; ?>
					</td>
					<td style="padding: 15px 15px 15px 0;">
						<div style="font-weight: 600; color: <?php echo esc_attr( $styles['text_color'] ); ?>; margin-bottom: 8px;">
							<?php echo esc_html( $product['name'] ); ?>
						</div>
						<a href="<?php echo esc_url( $product['url'] ); ?>"
						   style="display: inline-block; background-color: <?php echo esc_attr( $styles['primary_color'] ); ?>; color: <?php echo esc_attr( $styles['button_text'] ); ?>; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-size: 14px; font-weight: 500;">
							<?php echo esc_html( $button_text ); ?>
						</a>
					</td>
				</tr>
			</table>
		<?php endforeach; ?>

		<!-- Stars decoration -->
		<div style="text-align: center; margin-top: 30px; color: <?php echo esc_attr( $styles['star_color'] ); ?>; font-size: 28px; letter-spacing: 4px;">
			&#9733;&#9733;&#9733;&#9733;&#9733;
		</div>

		<?php if ( $unsubscribe_url ) : ?>
			<div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid <?php echo esc_attr( $styles['border_color'] ); ?>;">
				<a href="<?php echo esc_url( $unsubscribe_url ); ?>" style="color: <?php echo esc_attr( $styles['footer_text'] ); ?>; font-size: 11px; text-decoration: underline;">
					<?php esc_html_e( 'Unsubscribe from review requests', 'trustie' ); ?>
				</a>
			</div>
		<?php endif; ?>
		<?php
		$content = ob_get_clean();

		// Wrap with Brand Hub template if available.
		return $this->wrap_email_template( $content );
	}

	/**
	 * Wrap email content with Brand Hub header/footer template.
	 *
	 * @param string $content Email body content.
	 * @return string Complete email HTML.
	 */
	private function wrap_email_template( $content ) {
		// Tracksies_Email_Style::wrap() (shared 1.1.0+) owns the document shell
		// and reads the Designer's Emails tab. It still delegates to Brand Hub's
		// wrap_document() when Brand Hub is loaded, so the branded output is
		// unchanged; what it adds is an email-safe shell for the sites that have
		// no Brand Hub. The method_exists guard covers a pre-1.1.0 bundled copy
		// from a sibling plugin winning the shared-loader version race.
		if ( class_exists( 'Tracksies_Email_Style' ) && method_exists( 'Tracksies_Email_Style', 'wrap' ) ) {
			return Tracksies_Email_Style::wrap(
				$content,
				array(
					'site_name'  => get_bloginfo( 'name' ),
					'plugin_key' => 'trustie',
				)
			);
		}

		if ( class_exists( 'Tracksies_Brand_Hub' ) ) {
			return Tracksies_Brand_Hub::get_instance()->wrap_document( $content, 'email' );
		}

		// Only reachable when a pre-1.1.0 shared copy loaded and Brand Hub is
		// absent. Hardcoded white background, email-safe stack (never
		// system-ui), flat 1px border — no soft shadow, no rounded card.
		return '<!DOCTYPE html><html><head><meta charset="UTF-8">'
			. '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
			. '<title>' . esc_html( get_bloginfo( 'name' ) ) . '</title></head>'
			. '<body style="font-family:Arial, Helvetica, sans-serif;color:#332927;line-height:1.5;margin:0;padding:0;background:#ffffff;">'
			. '<div style="max-width:600px;margin:24px auto;padding:24px;background:#ffffff;border:1px solid #c3c4c7;">'
			. wp_kses_post( $content )
			. '</div></body></html>';
	}

	/**
	 * Add email class to WooCommerce.
	 *
	 * @param array $email_classes Email classes.
	 * @return array Modified email classes.
	 */
	public function add_email_class( $email_classes ) {
		// For now, we handle emails directly rather than via WC email class.
		// This can be expanded later.
		return $email_classes;
	}

	/**
	 * Send a test email.
	 *
	 * @param string $to Email address.
	 * @return bool Success.
	 */
	public function send_test_email( $to ) {
		$settings = $this->get_settings();

		// Create mock data.
		$products = array(
			array(
				'name'  => __( 'Sample Product', 'trustie' ),
				'url'   => home_url( '/#reviews' ),
				'image' => '',
			),
		);

		$replacements = array(
			'{site_title}'     => get_bloginfo( 'name' ),
			'{customer_name}'  => __( 'Customer', 'trustie' ),
			'{order_number}'   => '12345',
		);

		$subject = strtr( $settings['email_subject'], $replacements );
		$heading = strtr( $settings['email_heading'], $replacements );
		$body    = strtr( $settings['email_body'], $replacements );

		$email_html = $this->get_email_html( null, $products, $heading, $body, $settings['button_text'] );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$sent = wp_mail( $to, '[TEST] ' . $subject, $email_html, $headers );

		if ( $sent ) {
			Tracksies_Debug::info( 'trustie', 'Test review request email sent to ' . $to );
		} else {
			Tracksies_Debug::error( 'trustie', 'Test email to ' . $to . ' failed to send — check your SMTP settings' );
		}

		return $sent;
	}

	/**
	 * Send site review request (non-product).
	 *
	 * Used by Pipeline and other integrations to request general testimonials.
	 *
	 * @param string $email   Customer email address.
	 * @param array  $context Context data (source, project_id, title, etc).
	 */
	public function send_site_review_request( $email, $context = array() ) {
		if ( empty( $email ) || ! is_email( $email ) ) {
			return;
		}

		$styles = $this->get_email_styles();
		$site_name = get_bloginfo( 'name' );
		$customer_name = isset( $context['customer_name'] ) ? $context['customer_name'] : '';
		$project_title = isset( $context['title'] ) ? $context['title'] : '';

		// Email subject and content.
		$subject = sprintf(
			/* translators: %s: Site name */
			__( 'How was your experience with %s?', 'trustie' ),
			$site_name
		);

		$heading = __( 'We\'d love your feedback!', 'trustie' );

		$body = sprintf(
			/* translators: %s: Customer name or 'there' */
			__( "Hi %s,\n\nWe hope you had a great experience working with us", 'trustie' ),
			$customer_name ? $customer_name : __( 'there', 'trustie' )
		);

		if ( $project_title ) {
			$body .= ' ' . sprintf(
				/* translators: %s: Project title */
				__( 'on %s', 'trustie' ),
				$project_title
			);
		}

		$body .= ".\n\n" . __( "We'd really appreciate it if you could take a moment to share your thoughts. Your feedback helps us improve and helps others find quality services.", 'trustie' );

		$review_url = $this->get_site_review_url();
		$button_text = __( 'Leave a Review', 'trustie' );

		// Build email content.
		ob_start();
		?>
		<h2 style="margin: 0 0 20px; color: <?php echo esc_attr( $styles['text_color'] ); ?>; font-size: 22px;">
			<?php echo esc_html( $heading ); ?>
		</h2>
		<div style="color: <?php echo esc_attr( $styles['text_color'] ); ?>; font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
			<?php echo nl2br( esc_html( $body ) ); ?>
		</div>

		<!-- CTA Button -->
		<div style="text-align: center; margin: 30px 0;">
			<a href="<?php echo esc_url( $review_url ); ?>"
			   style="display: inline-block; background-color: <?php echo esc_attr( $styles['primary_color'] ); ?>; color: <?php echo esc_attr( $styles['button_text'] ); ?>; padding: 14px 32px; text-decoration: none; border-radius: 6px; font-size: 16px; font-weight: 600;">
				<?php echo esc_html( $button_text ); ?>
			</a>
		</div>

		<!-- Stars decoration -->
		<div style="text-align: center; margin-top: 30px; color: <?php echo esc_attr( $styles['star_color'] ); ?>; font-size: 28px; letter-spacing: 4px;">
			&#9733;&#9733;&#9733;&#9733;&#9733;
		</div>
		<?php
		$content = ob_get_clean();

		// Wrap with Brand Hub template.
		$email_html = $this->wrap_email_template( $content );

		// Send email.
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$sent = wp_mail( $email, $subject, $email_html, $headers );

		if ( $sent ) {
			Tracksies_Debug::info( 'trustie', 'Site review request email sent to ' . $email, array( 'source' => $context['source'] ?? '' ) );

			/**
			 * Fires after site review request email is sent.
			 *
			 * @param string $email   Customer email.
			 * @param array  $context Context data.
			 */
			do_action( 'trustie_site_review_request_sent', $email, $context );
		} else {
			Tracksies_Debug::error( 'trustie', 'Site review request email to ' . $email . ' failed to send — check your SMTP settings' );
		}

		return $sent;
	}

	/**
	 * Get site review URL.
	 *
	 * Returns the URL where customers can leave a testimonial.
	 * Checks testimonial form page first, then falls back to filter/default.
	 *
	 * @return string Review URL.
	 */
	private function get_site_review_url() {
		// Check for testimonial form page setting first.
		$testimonial_settings = get_option( 'trustie_testimonial_settings', array() );
		if ( ! empty( $testimonial_settings['form_page'] ) ) {
			$page_url = get_permalink( $testimonial_settings['form_page'] );
			if ( $page_url ) {
				return $page_url;
			}
		}

		// Fall back to general settings.
		$settings = get_option( 'trustie_settings', array() );
		$review_url = isset( $settings['site_review_url'] ) ? $settings['site_review_url'] : '';

		if ( empty( $review_url ) ) {
			// Default to homepage with testimonials hash.
			$review_url = home_url( '/#testimonials' );
		}

		/**
		 * Filter the site review URL.
		 *
		 * @param string $review_url Default review URL.
		 */
		return apply_filters( 'trustie_site_review_url', $review_url );
	}

	/**
	 * Get email queue stats.
	 *
	 * @return array Stats array with pending, sent, cancelled counts.
	 */
	public function get_stats() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array(
				'pending'   => 0,
				'sent'      => 0,
				'cancelled' => 0,
				'sequences' => $this->sequences_enabled(),
			);
		}

		global $wpdb;

		// Use direct SQL for HPOS compatibility (meta_query not supported in wc_get_orders on HPOS).
		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		// Build the status IN-list once, sourced from the same filter the queue
		// UI uses. Statuses are stored with the 'wc-' prefix in the DB.
		$queue_statuses = $this->get_queue_statuses();
		$status_in_list = "'" . implode( "','", array_map( 'esc_sql', array_map( static function ( $s ) { return 'wc-' . $s; }, $queue_statuses ) ) ) . "'";

		if ( $hpos ) {
			$orders_table = $wpdb->prefix . 'wc_orders';
			$meta_table   = $wpdb->prefix . 'wc_orders_meta';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin-only stats, table names use $wpdb->prefix and status list is built from a hardcoded whitelist via esc_sql.
			$pending = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$orders_table} o
				INNER JOIN {$meta_table} m ON m.order_id = o.id AND m.meta_key = '_trustie_review_request_sent' AND m.meta_value = '0'
				WHERE o.type = 'shop_order' AND o.status IN ({$status_in_list})"
			);

			// "Sent" matches the queue UI's Sent tab — count orders that
			// have actually had at least one review-request email fire (i.e.
			// _trustie_review_request_sent_at is populated). This includes
			// mid-sequence orders that have had email 1 of N sent. Was
			// previously gated on _trustie_review_request_sent='1', which
			// only flips on whole-sequence completion and so under-counted.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin-only stats, table names use $wpdb->prefix and status list is built from a hardcoded whitelist via esc_sql.
			$sent = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$orders_table} o
				INNER JOIN {$meta_table} m ON m.order_id = o.id AND m.meta_key = '_trustie_review_request_sent_at' AND m.meta_value <> ''
				WHERE o.type = 'shop_order' AND o.status IN ({$status_in_list})"
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin-only stats, table names use $wpdb->prefix and status list is built from a hardcoded whitelist via esc_sql.
			$cancelled = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$orders_table} o
				INNER JOIN {$meta_table} m ON m.order_id = o.id AND m.meta_key = '_trustie_review_request_cancelled'
				WHERE o.type = 'shop_order' AND o.status IN ({$status_in_list})"
			);
		} else {
			// Legacy post meta storage.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Admin-only stats; status list is built from a hardcoded whitelist via esc_sql.
			$pending = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_trustie_review_request_sent' AND pm.meta_value = '0'
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$status_in_list})"
			);

			// "Sent" — see HPOS branch above for why this is gated on
			// _trustie_review_request_sent_at populated rather than the
			// sequence-complete flag.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Admin-only stats; status list is built from a hardcoded whitelist via esc_sql.
			$sent = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_trustie_review_request_sent_at' AND pm.meta_value <> ''
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$status_in_list})"
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Admin-only stats; status list is built from a hardcoded whitelist via esc_sql.
			$cancelled = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_trustie_review_request_cancelled'
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$status_in_list})"
			);
		}

		return array(
			'pending'   => $pending,
			'sent'      => $sent,
			'cancelled' => $cancelled,
			'sequences' => $this->sequences_enabled(),
		);
	}

	/**
	 * Get pending emails list.
	 *
	 * @param int $limit  Number of results.
	 * @param int $offset Offset for pagination.
	 * @return array Array of order objects with email data.
	 */
	public function get_pending_emails( $limit = 20, $offset = 0 ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array();
		}

		// Match any order in a fulfilment-or-later status. Was hardcoded to
		// 'completed' which excluded HQ flows that schedule from packed/shipped/
		// ready-pickup but never reach completed. Filterable so installs with
		// custom statuses can extend.
		$queue_statuses = $this->get_queue_statuses();

		$orders = wc_get_orders( array(
			'limit'        => $limit,
			'offset'       => $offset,
			'status'       => $queue_statuses,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for order meta lookup.
			'meta_key'     => '_trustie_review_request_sent',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Required for order meta lookup.
			'meta_value'   => '0',
			'meta_compare' => '=',
			'orderby'      => 'date',
			'order'        => 'DESC',
		) );

		$emails = array();
		foreach ( $orders as $order ) {
			$emails[] = (object) array(
				'order_id'       => $order->get_id(),
				'customer_email' => $order->get_billing_email(),
				'send_at'        => $order->get_meta( '_trustie_review_request_due' ),
				'status'         => 'pending',
			);
		}

		return $emails;
	}

	/**
	 * Get sent emails list.
	 *
	 * @param int $limit  Number of results.
	 * @param int $offset Offset for pagination.
	 * @return array Array of order objects with email data.
	 */
	public function get_sent_emails( $limit = 20, $offset = 0 ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array();
		}

		// Same fulfilment-or-later statuses the pending-emails query uses; an
		// email could have been sent against any status that originally
		// triggered the schedule.
		$queue_statuses = $this->get_queue_statuses();

		// "Sent" = at least one review-request email actually went out for
		// this order. Was previously gated on _trustie_review_request_sent='1',
		// but that meta only flips when the WHOLE multi-step sequence
		// completes (or the order is opted-out / already-reviewed before any
		// send). Mid-sequence orders had email 1 of N sent but stayed
		// invisible here. _trustie_review_request_sent_at is set on every
		// successful send (process_review_requests :867) and never cleared,
		// so EXISTS is the accurate gate.
		$orders = wc_get_orders( array(
			'limit'      => $limit,
			'offset'     => $offset,
			'status'     => $queue_statuses,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for order meta lookup.
			'meta_key'   => '_trustie_review_request_sent_at',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_trustie_review_request_sent_at',
					'compare' => 'EXISTS',
				),
			),
			'orderby'    => 'meta_value',
			'order'      => 'DESC',
		) );

		$emails = array();
		foreach ( $orders as $order ) {
			$sequence_complete = ( '1' === $order->get_meta( '_trustie_review_request_sent' ) );
			$is_cancelled      = (bool) $order->get_meta( '_trustie_review_request_cancelled' );
			$current_step      = (int) $order->get_meta( '_trustie_review_request_step' );
			$total_steps       = (int) $order->get_meta( '_trustie_review_request_total_steps' );

			// Hide cancelled-without-send rows (opt-outs / already-reviewed
			// before any email fired). Those don't have sent_at populated so
			// they shouldn't be picked up by EXISTS, but the guard here keeps
			// us safe if a future code path ever sets sent_at on a cancel.
			if ( $is_cancelled && empty( $order->get_meta( '_trustie_review_request_sent_at' ) ) ) {
				continue;
			}

			$emails[] = (object) array(
				'order_id'       => $order->get_id(),
				'customer_email' => $order->get_billing_email(),
				'sent_at'        => $order->get_meta( '_trustie_review_request_sent_at' ),
				'status'         => $sequence_complete ? 'sent' : 'in_progress',
				'current_step'   => $current_step,
				'total_steps'    => $total_steps,
			);
		}

		return $emails;
	}

	/**
	 * Cancel a pending email.
	 *
	 * @param int $order_id Order ID.
	 * @return bool Success.
	 */
	public function cancel_email( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		// Mark as sent to prevent sending.
		$order->update_meta_data( '_trustie_review_request_sent', '1' );
		$order->update_meta_data( '_trustie_review_request_cancelled', current_time( 'mysql' ) );
		$order->update_meta_data( '_trustie_review_request_cancel_reason', 'Manually cancelled' );
		$order->save();

		return true;
	}

	/**
	 * Send email immediately for an order.
	 *
	 * @param int $order_id Order ID.
	 * @return bool Success.
	 */
	public function send_email_now( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		// Check if not already sent.
		if ( $order->get_meta( '_trustie_review_request_sent' ) ) {
			return false;
		}

		// Send the email.
		$this->send_review_request( $order );

		// Mark as sent.
		$order->update_meta_data( '_trustie_review_request_sent', '1' );
		$order->update_meta_data( '_trustie_review_request_sent_at', current_time( 'mysql' ) );
		$order->save();

		return true;
	}

	/**
	 * Clean up old sent records.
	 *
	 * Clears the sent_at meta from orders older than X days.
	 *
	 * @param int $days Number of days to retain.
	 * @return int Number of cleaned records.
	 */
	public function cleanup_old_records( $days = 30 ) {
		if ( ! class_exists( 'WooCommerce' ) || $days <= 0 ) {
			return 0;
		}

		$cutoff_date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

		// Match the same fulfilment-or-later statuses the queue UI uses —
		// previous version only matched 'completed', so HQ-flow orders that
		// stay at packed/shipped/ready-pickup never had their meta cleaned.
		$queue_statuses = $this->get_queue_statuses();

		$orders = wc_get_orders( array(
			'limit'        => 100,
			'status'       => $queue_statuses,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for order meta lookup.
			'meta_key'     => '_trustie_review_request_sent',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Required for order meta lookup.
			'meta_value'   => '1',
			'meta_compare' => '=',
			'date_created' => '<' . strtotime( "-{$days} days" ),
		) );

		$cleaned = 0;
		foreach ( $orders as $order ) {
			// Retention is gated on the most recent activity timestamp —
			// sent_at for orders that received an email, cancelled for those
			// opted-out / already-reviewed before any send. Either path
			// counts as "settled more than N days ago."
			$sent_at      = $order->get_meta( '_trustie_review_request_sent_at' );
			$cancelled_at = $order->get_meta( '_trustie_review_request_cancelled' );
			$activity_at  = $sent_at ? $sent_at : $cancelled_at;

			if ( $activity_at && strtotime( $activity_at ) < strtotime( $cutoff_date ) ) {
				$order->delete_meta_data( '_trustie_review_request_due' );
				$order->delete_meta_data( '_trustie_review_request_sent' );
				$order->delete_meta_data( '_trustie_review_request_sent_at' );
				$order->delete_meta_data( '_trustie_review_request_cancelled' );
				$order->delete_meta_data( '_trustie_review_request_cancel_reason' );
				$order->delete_meta_data( '_trustie_review_request_completed' );
				$order->delete_meta_data( '_trustie_review_request_step' );
				$order->delete_meta_data( '_trustie_review_request_total_steps' );
				$order->delete_meta_data( '_trustie_review_request_scheduled' );
				// Per-step timestamps (step_1_sent, step_2_sent...) — durable
				// audit lives in the log table now.
				for ( $i = 1; $i <= 10; $i++ ) {
					$order->delete_meta_data( '_trustie_review_request_step_' . $i . '_sent' );
				}
				$order->save();
				$cleaned++;
			}
		}

		return $cleaned;
	}
}

/**
 * Send review request for an order.
 *
 * @param WC_Order $order Order object.
 */
if ( ! function_exists( 'trustie_send_request' ) ) {
	function trustie_send_request( $order ) {
		Trustie_Requests::get_instance()->send_review_request( $order );
	}
}

/**
 * Alias for Tracksies HQ integration.
 *
 * @param WC_Order $order Order object.
 */
if ( ! function_exists( 'tracksies_reviews_send_request' ) ) {
	function tracksies_reviews_send_request( $order ) {
		trustie_send_request( $order );
	}
}

/**
 * Send site review request (non-product).
 *
 * @param string $email   Customer email.
 * @param array  $context Optional context data.
 * @return bool Success.
 */
if ( ! function_exists( 'trustie_send_site_review_request' ) ) {
	function trustie_send_site_review_request( $email, $context = array() ) {
		return Trustie_Requests::get_instance()->send_site_review_request( $email, $context );
	}
}
