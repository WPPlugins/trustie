<?php
/**
 * Tracksies Email Style — WooCommerce email template overrides.
 *
 * Intercepts WC's email-header.php, email-footer.php, and email-styles.php
 * to apply Brand Hub styling to ALL WooCommerce emails automatically.
 *
 * Uses the Kadence approach: filter woocommerce_locate_template to redirect
 * WC's default templates to our Brand Hub-aware versions.
 *
 * @package Tracksies
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard — prevent duplicate loading.
if ( defined( 'TRACKSIES_EMAIL_STYLE_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_EMAIL_STYLE_VERSION', '1.0.0' );

if ( ! class_exists( 'Tracksies_Email_Style', false ) ) {

/**
 * Email Style class.
 */
class Tracksies_Email_Style {

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Email_Style
	 */
	private static $instance = null;

	/**
	 * Path to our email template overrides.
	 *
	 * @var string
	 */
	private $template_path = '';

	/**
	 * Templates we override.
	 *
	 * @var array
	 */
	private $override_templates = array(
		'emails/email-header.php',
		'emails/email-footer.php',
		'emails/email-styles.php',
	);

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Email_Style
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
		// Resolve the template path from whichever plugin loaded this file.
		$this->template_path = dirname( __FILE__ ) . '/';

		add_filter( 'woocommerce_locate_template', array( $this, 'locate_template' ), 10, 3 );
	}

	/**
	 * Override WooCommerce email templates with Brand Hub versions.
	 *
	 * Checks theme first (standard WC override), then our templates.
	 * Respects the tracksies_override_wc_email_templates filter.
	 * Defers if Kadence Email Designer, JEDC, or YayMail are active.
	 *
	 * @param string $template      Full path to the template.
	 * @param string $template_name Template name (e.g. 'emails/email-header.php').
	 * @param string $template_path Template path prefix.
	 * @return string Modified template path.
	 */
	public function locate_template( $template, $template_name, $template_path ) {
		// Only override our target templates.
		if ( ! in_array( $template_name, $this->override_templates, true ) ) {
			return $template;
		}

		// Allow disabling via filter.
		if ( ! apply_filters( 'tracksies_override_wc_email_templates', true ) ) {
			return $template;
		}

		// Defer to other email customizer plugins if detected.
		if ( $this->has_email_customizer() ) {
			return $template;
		}

		// Brand Hub must be available.
		if ( ! class_exists( 'Tracksies_Brand_Hub' ) ) {
			return $template;
		}

		// Check theme override first (standard WC pattern).
		$theme_template = locate_template(
			array(
				trailingslashit( $template_path ) . $template_name,
				$template_name,
			)
		);

		if ( $theme_template ) {
			return $theme_template;
		}

		// Use our Brand Hub override.
		$our_template = $this->template_path . basename( $template_name );

		if ( file_exists( $our_template ) ) {
			return $our_template;
		}

		return $template;
	}

	/**
	 * Detect third-party email customizer plugins.
	 *
	 * @return bool True if another email customizer is active.
	 */
	private function has_email_customizer() {
		// Kadence WooCommerce Email Designer.
		if ( class_exists( 'Jedc_Plugin_Init' ) || class_exists( 'Jedc_Customizer_Init' ) ) {
			return true;
		}

		// Kadence Email Customizer (newer version).
		if ( class_exists( 'Jedc_Kadence_Init' ) || defined( 'JEDC_VERSION' ) ) {
			return true;
		}

		// YayMail.
		if ( defined( 'YAYMAIL_VERSION' ) || class_exists( 'YayMail\Plugin' ) ) {
			return true;
		}

		// Decorator – WooCommerce Email Customizer.
		if ( defined( 'RP_DECORATOR_VERSION' ) ) {
			return true;
		}

		return false;
	}
}

} // End class_exists check.

// Initialize the singleton at plugins_loaded priority 6 (after shared classes at 4, Brand Hub at 5).
if ( ! function_exists( 'tracksies_init_email_style' ) ) {
	/**
	 * Initialize the Email Style singleton.
	 */
	function tracksies_init_email_style() {
		if ( class_exists( 'Tracksies_Email_Style' ) && class_exists( 'Tracksies_Brand_Hub' ) ) {
			Tracksies_Email_Style::get_instance();
		}
	}
	add_action( 'plugins_loaded', 'tracksies_init_email_style', 6 );
}
