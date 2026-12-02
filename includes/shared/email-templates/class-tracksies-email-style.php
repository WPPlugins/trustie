<?php
/**
 * Tracksies Email Style — the family email shell.
 *
 * Two jobs:
 *
 * 1. `wrap()` — the family's HTML email wrapper. Any plugin that composes its
 *    own notification email (Helpie ticket mail, Fetchie's weekly digest)
 *    hands its body HTML to `wrap()` and gets back a complete, email-safe
 *    document styled from the Designer's Emails tab. This is what makes those
 *    Designer settings actually reach the mail.
 *
 * 2. WooCommerce email template overrides — intercepts WC's email-header.php,
 *    email-footer.php, and email-styles.php so Brand Hub styling applies to
 *    ALL WooCommerce emails automatically. Uses the Kadence approach: filter
 *    woocommerce_locate_template to redirect WC's default templates to our
 *    Brand Hub-aware versions.
 *
 * Email-safety rules this class holds the family to (see CLAUDE.md):
 * background is hardcoded white, every colour/font is a CONCRETE value (email
 * clients drop `var()` entirely), font stacks are email-client-safe (never
 * `system-ui`), layout is table-based with inline styles, and the aesthetic is
 * flat — no gradients.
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
define( 'TRACKSIES_EMAIL_STYLE_VERSION', '1.1.1' );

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

	/** @var object|null Test hook — overrides Brand Hub resolution. */
	public static $on_brand_hub = null;

	/**
	 * Fallback values used when Brand Hub isn't loaded (standalone plugin, or
	 * a plugin sending mail before priority 4). These are deliberately the
	 * SAME values as Brand Hub's own defaults, so a site that never opens the
	 * Designer gets identical mail either way — don't invent new ones here.
	 *
	 * @see Tracksies_Brand_Hub::$defaults
	 */
	const FALLBACK_FONT_BODY  = 'Arial, Helvetica, sans-serif';
	const FALLBACK_TEXT       = '#332927';
	const FALLBACK_BORDER     = '#c3c4c7';
	const FALLBACK_FONT_SIZE  = '16px';

	/**
	 * Content width of the email container, in pixels.
	 *
	 * Matches Brand Hub's wrap_document() email container so both shells
	 * render at the same width.
	 */
	const CONTENT_WIDTH = 600;

	/**
	 * Wrap caller-composed body HTML in the family email shell.
	 *
	 * Reads the Designer's Emails tab (header on/off + style, footer on/off +
	 * style, footer text, social links) and Branding/Colours tabs (logo,
	 * header/footer colours, email fonts) through Brand Hub, and returns a
	 * complete table-based, inline-styled, email-safe HTML document.
	 *
	 * When Brand Hub isn't available the method still returns valid, decent
	 * mail using the hardcoded fallbacks above — a standalone plugin never
	 * sends an unstyled email because of this.
	 *
	 * SECURITY CONTRACT: `$inner_html` is TRUSTED, caller-composed HTML and is
	 * emitted verbatim. Callers own escaping every dynamic value they compose
	 * into it (`esc_html()` / `esc_attr()` / `esc_url()`) BEFORE calling this
	 * method. Everything this method contributes itself — the `$args` values
	 * and all Brand Hub settings — is escaped here.
	 *
	 * @since 1.1.0
	 *
	 * @param string $inner_html Trusted, caller-composed body HTML.
	 * @param array  $args {
	 *     Optional wrapper arguments.
	 *
	 *     @type string $site_name       Site/business name — used as the document
	 *                                   <title> and, with no logo set, as the
	 *                                   header text. Default ''.
	 *     @type string $preheader       Inbox preview text. Rendered hidden, so it
	 *                                   shows in the inbox list but not in the
	 *                                   opened email. Default ''.
	 *     @type string $plugin_key      Debug channel for Tracksies_Debug
	 *                                   ('helpie', 'fetchie', 'woo', ...). Used to
	 *                                   report an unbranded fallback send.
	 *     @type string $logo_variant    Brand Hub logo variant. Default 'primary'.
	 *     @type string $unsubscribe_url Unsubscribe link for the footer. Default ''.
	 *     @type bool   $skip_header     Suppress the branded header. Default false.
	 *     @type bool   $skip_footer     Suppress the branded footer. Default false.
	 * }
	 * @return string Complete email HTML document.
	 */
	public static function wrap( $inner_html, $args = array() ) {
		$inner_html = (string) $inner_html;
		$args       = is_array( $args ) ? $args : array();

		$site_name  = (string) ( $args['site_name'] ?? '' );
		$preheader  = (string) ( $args['preheader'] ?? '' );
		$plugin_key = (string) ( $args['plugin_key'] ?? '' );

		$brand_hub = self::resolve_brand_hub();

		if ( $brand_hub && method_exists( $brand_hub, 'wrap_document' ) ) {
			// Brand Hub owns the branded shell (header/footer renderers, email
			// fonts, concrete colours) for every context — email, PDF, site.
			// Delegating keeps one implementation instead of a second copy of
			// the same table markup drifting alongside it.
			$html = (string) $brand_hub->wrap_document(
				$inner_html,
				'email',
				array(
					'title'           => $site_name,
					'logo_variant'    => (string) ( $args['logo_variant'] ?? 'primary' ),
					'unsubscribe_url' => (string) ( $args['unsubscribe_url'] ?? '' ),
					'skip_header'     => ! empty( $args['skip_header'] ),
					'skip_footer'     => ! empty( $args['skip_footer'] ),
				)
			);

			if ( '' !== trim( $html ) ) {
				return self::inject_preheader( $html, $preheader );
			}
		}

		// No Brand Hub (or it returned nothing) — send decent unbranded mail
		// rather than nothing. Worth a debug line: it means the Designer's
		// Emails tab had no effect on this send.
		if ( class_exists( 'Tracksies_Debug' ) && $plugin_key ) {
			Tracksies_Debug::log(
				$plugin_key,
				'debug',
				'Email wrapped without Brand Hub — Designer email settings not applied',
				array( 'site_name' => $site_name )
			);
		}

		return self::fallback_shell( $inner_html, $site_name, $preheader, (string) ( $args['unsubscribe_url'] ?? '' ) );
	}

	/**
	 * Get concrete inline style values for hand-built email markup.
	 *
	 * Returns Brand Hub's `get_inline_styles()` array verbatim (concrete hex
	 * colours and email-safe font stacks — never CSS variables), or a minimal
	 * equivalent when Brand Hub isn't loaded. For callers that compose their
	 * own email internals and only need the values, not the shell.
	 *
	 * @since 1.1.0
	 *
	 * @return array Style values keyed as Brand Hub's get_inline_styles().
	 */
	public function get_styles() {
		$brand_hub = self::resolve_brand_hub();

		if ( $brand_hub && method_exists( $brand_hub, 'get_inline_styles' ) ) {
			return (array) $brand_hub->get_inline_styles();
		}

		return array(
			'font_body'    => self::FALLBACK_FONT_BODY,
			'font_heading' => self::FALLBACK_FONT_BODY,
			'font_size'    => self::FALLBACK_FONT_SIZE,
			'color'        => self::FALLBACK_TEXT,
			'border'       => self::FALLBACK_BORDER,
			'background'   => '#ffffff',
			'surface'      => '#ffffff',
		);
	}

	/**
	 * Resolve the Brand Hub singleton, honouring the test hook.
	 *
	 * @return object|null Brand Hub instance, or null when unavailable.
	 */
	private static function resolve_brand_hub() {
		if ( null !== self::$on_brand_hub ) {
			return self::$on_brand_hub;
		}

		if ( class_exists( 'Tracksies_Brand_Hub' ) && method_exists( 'Tracksies_Brand_Hub', 'get_instance' ) ) {
			return Tracksies_Brand_Hub::get_instance();
		}

		return null;
	}

	/**
	 * Build the hidden preheader element.
	 *
	 * @param string $preheader Preview text.
	 * @return string Preheader HTML, or '' when there's nothing to show.
	 */
	private static function preheader_html( $preheader ) {
		$preheader = trim( (string) $preheader );

		if ( '' === $preheader ) {
			return '';
		}

		// mso-hide:all covers Outlook, which ignores display:none.
		return '<div style="display:none; font-size:1px; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden; mso-hide:all;">'
			. esc_html( $preheader )
			. '</div>';
	}

	/**
	 * Insert the preheader as the first thing inside <body>.
	 *
	 * Anchors on the opening <body> tag rather than rebuilding the document,
	 * so Brand Hub stays the single owner of the shell markup. The preheader
	 * has to precede the header/logo markup or inbox previews show the logo
	 * alt text instead.
	 *
	 * @param string $html      Complete email document.
	 * @param string $preheader Preview text.
	 * @return string Document with the preheader inserted.
	 */
	private static function inject_preheader( $html, $preheader ) {
		$span = self::preheader_html( $preheader );

		if ( '' === $span ) {
			return $html;
		}

		$body_pos = stripos( $html, '<body' );
		if ( false === $body_pos ) {
			return $span . $html;
		}

		$tag_end = strpos( $html, '>', $body_pos );
		if ( false === $tag_end ) {
			return $span . $html;
		}

		return substr_replace( $html, $span, $tag_end + 1, 0 );
	}

	/**
	 * Build a self-contained email shell without Brand Hub.
	 *
	 * Deliberately has no branded header: with no Brand Hub there is no logo,
	 * no header colour and no header-style setting to honour, and printing the
	 * site name as a heading would duplicate the heading most callers already
	 * put at the top of their body content. Flat 1px border, white background,
	 * concrete Brand-Hub-default colours and fonts.
	 *
	 * The unsubscribe link goes under the card, in Brand Hub's footer wording.
	 * Without it a customer email sent with no Brand Hub (Perkie on its own,
	 * 26 Nov 2026) had no way out but the List-Unsubscribe header, which many
	 * mail apps never show.
	 *
	 * @param string $inner_html      Trusted, caller-composed body HTML.
	 * @param string $site_name       Site name for the document title.
	 * @param string $preheader       Inbox preview text.
	 * @param string $unsubscribe_url Unsubscribe link, or '' when there's nobody to unsubscribe.
	 * @return string Complete email HTML document.
	 */
	private static function fallback_shell( $inner_html, $site_name, $preheader, $unsubscribe_url = '' ) {
		$body_style = 'margin:0; padding:0; background-color:#ffffff;'
			. ' font-family:' . self::FALLBACK_FONT_BODY . ';'
			. ' font-size:' . self::FALLBACK_FONT_SIZE . ';'
			. ' color:' . self::FALLBACK_TEXT . ';';

		$card_style = 'max-width:100%; width:' . self::CONTENT_WIDTH . 'px;'
			. ' background-color:#ffffff; border:1px solid ' . self::FALLBACK_BORDER . ';';

		$cell_style = 'padding:30px;'
			. ' font-family:' . self::FALLBACK_FONT_BODY . ';'
			. ' font-size:' . self::FALLBACK_FONT_SIZE . ';'
			. ' color:' . self::FALLBACK_TEXT . ';'
			. ' line-height:1.6;';

		return '<!DOCTYPE html><html><head>'
			. '<meta charset="utf-8">'
			. '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
			. '<title>' . esc_html( $site_name ) . '</title>'
			. '</head>'
			. '<body style="' . esc_attr( $body_style ) . '">'
			. self::preheader_html( $preheader )
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;">'
			. '<tr><td align="center" style="padding:20px 0;">'
			. '<table role="presentation" width="' . (int) self::CONTENT_WIDTH . '" cellpadding="0" cellspacing="0" border="0" style="' . esc_attr( $card_style ) . '">'
			. '<tr><td style="' . esc_attr( $cell_style ) . '">'
			. $inner_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted caller-composed HTML; see the wrap() security contract.
			. '</td></tr></table>'
			. self::fallback_unsubscribe_html( $unsubscribe_url )
			. '</td></tr></table>'
			. '</body></html>';
	}

	/**
	 * The fallback shell's unsubscribe line, or '' when there's no link.
	 *
	 * @param string $unsubscribe_url Unsubscribe link.
	 * @return string
	 */
	private static function fallback_unsubscribe_html( $unsubscribe_url ) {
		if ( '' === (string) $unsubscribe_url ) {
			return '';
		}

		$style = 'padding:16px 0 0; text-align:center;'
			. ' font-family:' . self::FALLBACK_FONT_BODY . ';'
			. ' font-size:12px; color:#646970;';

		return '<table role="presentation" width="' . (int) self::CONTENT_WIDTH . '" cellpadding="0" cellspacing="0" border="0" style="max-width:100%;">'
			. '<tr><td align="center" style="' . esc_attr( $style ) . '">'
			. '<a href="' . esc_url( $unsubscribe_url ) . '" style="color:#646970;">'
			. esc_html__( 'Unsubscribe from these emails', 'tracksies' )
			. '</a>'
			. '</td></tr></table>';
	}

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
