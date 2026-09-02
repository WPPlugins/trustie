<?php
/**
 * Helper utility functions for Tracksies.
 *
 * @package Tracksies
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_HELPERS_VERSION' ) || class_exists( 'Tracksies_Helpers', false ) ) {
	return;
}
define( 'TRACKSIES_HELPERS_VERSION', '1.0.1' );
define( 'TRACKSIES_HELPERS_LOADED', true ); // Backward compat.

/**
 * Tracksies Helpers class.
 *
 * Static utility methods for formatting, status handling, and general helpers.
 */
class Tracksies_Helpers {

	/**
	 * Get a Tracksies setting value.
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if not set.
	 * @return mixed Setting value.
	 */
	public static function get_setting( $key, $default = null ) {
		$settings = get_option( 'tracksies_settings', array() );
		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		// Check email settings for email-related keys.
		$email_keys = array( 'email_from_name', 'email_from_email', 'from_name', 'from_email', 'max_per_week', 'high_value_threshold' );
		if ( in_array( $key, $email_keys, true ) ) {
			$email_settings = get_option( 'tracksies_email_settings', array() );
			$unprefixed_key = str_replace( 'email_', '', $key );
			if ( isset( $email_settings[ $key ] ) ) {
				return $email_settings[ $key ];
			}
			if ( isset( $email_settings[ $unprefixed_key ] ) ) {
				return $email_settings[ $unprefixed_key ];
			}
		}

		return $default;
	}

	/**
	 * Update a Tracksies setting value.
	 *
	 * @since 1.0.0
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return bool True on success.
	 */
	public static function update_setting( $key, $value ) {
		$settings         = get_option( 'tracksies_settings', array() );
		$settings[ $key ] = $value;
		return update_option( 'tracksies_settings', $settings );
	}

	/**
	 * Get Brand Hub value using dot notation.
	 *
	 * @since 1.0.0
	 * @param string $key     Dot notation path (e.g., 'colours.primary').
	 * @param mixed  $default Default value if not found.
	 * @return mixed Brand Hub value.
	 */
	public static function brand( $key, $default = null ) {
		static $hub = null;

		if ( null === $hub ) {
			$hub = get_option( 'tracksies_brand_hub', array() );
		}

		$parts = explode( '.', $key );
		$value = $hub;

		foreach ( $parts as $part ) {
			if ( is_array( $value ) && isset( $value[ $part ] ) ) {
				$value = $value[ $part ];
			} else {
				return $default;
			}
		}

		return $value;
	}

	/**
	 * Format money amount.
	 *
	 * @since 1.0.0
	 * @param float $amount Amount to format.
	 * @return string Formatted amount.
	 */
	public static function format_money( $amount ) {
		if ( function_exists( 'wc_price' ) ) {
			// strip_tags so callers like esc_html( tracksies_format_money( ... ) )
			// in customer intel panel emails don't escape wc_price's <span> wrap
			// to literal text. Callers that need the HTML wrap can call wc_price()
			// directly and use wp_kses_post().
			return strip_tags( wc_price( $amount ) );
		}
		return '$' . number_format( (float) $amount, 2 );
	}

	/**
	 * Format date for display.
	 *
	 * @since 1.0.0
	 * @param string $date Date string.
	 * @return string Formatted date.
	 */
	public static function format_date( $date ) {
		if ( empty( $date ) || '0000-00-00' === $date || '0000-00-00 00:00:00' === $date ) {
			return '—';
		}

		$timestamp   = strtotime( $date );
		$date_format = get_option( 'date_format' );

		return wp_date( $date_format, $timestamp );
	}

	/**
	 * Log audit event.
	 *
	 * @since 1.0.0
	 * @param string   $action      Action performed.
	 * @param string   $object_type Type of object.
	 * @param int|null $object_id   ID of the object.
	 * @param mixed    $old_value   Previous value (optional).
	 * @param mixed    $new_value   New value (optional).
	 * @return int|false Insert ID or false on failure.
	 */
	public static function audit_log( $action, $object_type, $object_id = null, $old_value = null, $new_value = null ) {
		// Feature-level gate: is the audit log module available at all?
		if ( ! tracksies_feature_enabled( 'hq.audit_log' ) ) {
			return false;
		}

		// Runtime gate: has the shop owner actually turned logging on? The
		// class defaults its settings to disabled — audit capture is opt-in
		// because it can grow the database significantly. Without this
		// check, helper-driven writes fill the audit table regardless of
		// the settings toggle, which is the opposite of what "disabled"
		// should mean.
		if ( class_exists( 'Tracksies_Audit_Log' ) ) {
			$audit = Tracksies_Audit_Log::get_instance();
			if ( method_exists( $audit, 'is_enabled' ) && ! $audit->is_enabled() ) {
				return false;
			}
		}

		global $wpdb;

		$table = $wpdb->prefix . 'tracksies_audit_log';

		$data = array(
			'action'      => sanitize_text_field( $action ),
			'object_type' => sanitize_text_field( $object_type ),
			'object_id'   => $object_id ? absint( $object_id ) : null,
			'user_id'     => get_current_user_id() ?: null,
			'old_value'   => $old_value ? wp_json_encode( $old_value ) : null,
			'new_value'   => $new_value ? wp_json_encode( $new_value ) : null,
			'ip_address'  => self::get_client_ip(),
			'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : null,
			'created_at'  => current_time( 'mysql' ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom audit log table with no object cache equivalent.
		$result = $wpdb->insert( $table, $data );

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Get client IP address.
	 *
	 * @since 1.0.0
	 * @return string IP address.
	 */
	public static function get_client_ip() {
		$ip_keys = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_REAL_IP',
			'REMOTE_ADDR',
		);

		foreach ( $ip_keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				if ( strpos( $ip, ',' ) !== false ) {
					$ip = trim( explode( ',', $ip )[0] );
				}
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '0.0.0.0';
	}

	/**
	 * Log debug message.
	 *
	 * @since 1.0.0
	 * @param string $message Log message.
	 * @param array  $context Additional context.
	 */
	public static function log( $message, $context = array() ) {
		if ( ! defined( 'TRACKSIES_DEBUG' ) || ! TRACKSIES_DEBUG ) {
			return;
		}

		$log_message = '[Tracksies] ' . $message;
		if ( ! empty( $context ) ) {
			$log_message .= ' | Context: ' . wp_json_encode( $context );
		}

		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional debug logging, guarded by TRACKSIES_DEBUG and WP_DEBUG_LOG constants.
			error_log( $log_message );
		}
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @since 1.0.0
	 * @return bool True if WooCommerce is active.
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Check if HPOS (High Performance Order Storage) is enabled.
	 *
	 * @since 1.0.0
	 * @return bool True if HPOS is enabled.
	 */
	public static function is_hpos_enabled() {
		if ( ! self::is_woocommerce_active() ) {
			return false;
		}

		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		}

		return false;
	}

	/**
	 * Sanitize customer status.
	 *
	 * @since 1.0.0
	 * @param string $status Status to sanitize.
	 * @return string Sanitized status.
	 */
	public static function sanitize_customer_status( $status ) {
		// Must match the ENUM in the tracksies_customers table:
		// ENUM('active','vip','caution','banned') DEFAULT 'active'.
		$valid_statuses = array( 'active', 'vip', 'caution', 'banned' );
		$status         = strtolower( sanitize_text_field( $status ) );
		return in_array( $status, $valid_statuses, true ) ? $status : 'active';
	}

	/**
	 * Get human-readable status label.
	 *
	 * @since 1.0.0
	 * @param string $status Customer status.
	 * @return string Status label.
	 */
	public static function get_status_label( $status ) {
		$labels = array(
			'active'  => __( 'Active', 'tracksies' ),
			'vip'     => __( 'VIP', 'tracksies' ),
			'caution' => __( 'Caution', 'tracksies' ),
			'banned'  => __( 'Do Not Serve', 'tracksies' ),
		);
		return $labels[ $status ] ?? ucfirst( str_replace( '_', ' ', $status ) );
	}

	/**
	 * Get CSS class for status.
	 *
	 * @since 1.0.0
	 * @param string $status Customer status.
	 * @return string CSS class.
	 */
	public static function get_status_class( $status ) {
		$classes = array(
			'active'  => 'status-active',
			'vip'     => 'status-vip',
			'caution' => 'status-caution',
			'banned'  => 'status-banned',
		);
		return $classes[ $status ] ?? 'status-default';
	}

	/**
	 * Check if setup wizard should be shown.
	 *
	 * @since 1.0.0
	 * @return bool True if wizard should be shown.
	 */
	public static function should_show_setup_wizard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return ! get_option( 'tracksies_wizard_complete', false );
	}

	/**
	 * Mark setup wizard as complete.
	 *
	 * @since 1.0.0
	 * @return bool True on success.
	 */
	public static function complete_setup_wizard() {
		update_option( 'tracksies_wizard_complete', true );

		// Set default features.
		$features = Tracksies_Features::get_instance();
		$defaults = $features->get_defaults();

		foreach ( $defaults as $feature => $enabled ) {
			if ( $enabled ) {
				$features->enable( $feature );
			}
		}

		return true;
	}

	/**
	 * Calculate tenure in months.
	 *
	 * @since 1.0.0
	 * @param string $first_order_date First order date.
	 * @return int Number of months.
	 */
	public static function calculate_tenure_months( $first_order_date ) {
		if ( empty( $first_order_date ) || '0000-00-00' === $first_order_date ) {
			return 0;
		}

		$first = new DateTime( $first_order_date );
		$now   = new DateTime();
		$diff  = $first->diff( $now );

		return ( $diff->y * 12 ) + $diff->m;
	}

	/**
	 * Calculate tenure in days.
	 *
	 * @since 1.0.0
	 * @param string $first_order_date First order date.
	 * @return int Number of days.
	 */
	public static function calculate_tenure_days( $first_order_date ) {
		if ( empty( $first_order_date ) || '0000-00-00' === $first_order_date ) {
			return 0;
		}

		$first = strtotime( $first_order_date );
		$now   = time();

		return max( 0, floor( ( $now - $first ) / DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate days since last transaction.
	 *
	 * @since 1.0.0
	 * @param string $last_transaction_date Last transaction date.
	 * @return int|null Number of days or null if no transaction.
	 */
	public static function calculate_days_since_transaction( $last_transaction_date ) {
		if ( empty( $last_transaction_date ) || '0000-00-00' === $last_transaction_date ) {
			return null;
		}

		$last = strtotime( $last_transaction_date );
		$now  = time();

		return max( 0, floor( ( $now - $last ) / DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate days since last order.
	 *
	 * @since 1.0.0
	 * @param string $last_order_date Last order date.
	 * @return int|null Number of days or null if no order.
	 */
	public static function calculate_days_since_order( $last_order_date ) {
		return self::calculate_days_since_transaction( $last_order_date );
	}

	/**
	 * Check if an action is rate limited.
	 *
	 * Uses WordPress transients to enforce per-IP rate limits on public AJAX
	 * handlers. Returns true if the action should be blocked.
	 *
	 * @since 1.1.0
	 * @param string $action      Action identifier (e.g. 'trustie_submit_review').
	 * @param int    $max_attempts Maximum attempts allowed in the window.
	 * @param int    $window       Time window in seconds (default: 60).
	 * @return bool True if rate limited (should block), false if allowed.
	 */
	public static function is_rate_limited( $action, $max_attempts = 5, $window = 60 ) {
		$ip   = self::get_client_ip();
		$key  = 'trl_' . substr( md5( $action . '_' . $ip ), 0, 20 );
		$data = get_transient( $key );

		if ( false === $data ) {
			set_transient( $key, array( 'count' => 1, 'first' => time() ), $window );
			return false;
		}

		$count = (int) ( $data['count'] ?? 0 );

		if ( $count >= $max_attempts ) {
			return true;
		}

		$data['count'] = $count + 1;
		$remaining     = $window - ( time() - (int) ( $data['first'] ?? time() ) );
		if ( $remaining > 0 ) {
			set_transient( $key, $data, $remaining );
		}

		return false;
	}
}
