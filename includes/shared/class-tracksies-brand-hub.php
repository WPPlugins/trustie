<?php
/**
 * Brand Hub - Central branding source for all Tracksies outputs.
 *
 * Controls branding for emails, PDFs, reports, and any other customer-facing documents.
 * Single source of truth for logo, colors, fonts, and business information.
 *
 * @package Tracksies
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_BRAND_HUB_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_BRAND_HUB_VERSION', '1.7.0' );
define( 'TRACKSIES_BRAND_HUB_LOADED', true ); // Backward compat.

if ( ! class_exists( 'Tracksies_Brand_Hub', false ) ) {

/**
 * Brand Hub class.
 */
class Tracksies_Brand_Hub {

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Brand_Hub
	 */
	private static $instance = null;

	/**
	 * Brand settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'tracksies_brand_hub';

	/**
	 * Get WP_Filesystem instance for standalone document file reads.
	 *
	 * @return WP_Filesystem_Base|false
	 */
	private static function get_doc_filesystem() {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}
		return $wp_filesystem;
	}

	/**
	 * Transient name for scanned fonts.
	 *
	 * @var string
	 */
	const SCANNED_FONTS_TRANSIENT = 'tracksies_scanned_fonts';

	/**
	 * Default brand settings.
	 *
	 * @var array
	 */
	private $defaults = array(
		// Logos - multiple variants.
		'logos' => array(
			'primary' => array(
				'url'    => '',
				'width'  => 200,
				'height' => 0, // 0 = auto.
			),
			'icon' => array(
				'url'    => '',
				'width'  => 60,
				'height' => 60,
			),
			'dark' => array(
				'url'    => '',
				'width'  => 200,
				'height' => 0,
			),
			'light' => array(
				'url'    => '',
				'width'  => 200,
				'height' => 0,
			),
		),
		'logo_position' => 'left', // left, center, right.

		// Colours - comprehensive palette.
		'colours' => array(
			'primary'         => '#3E7CB1', // Woo blue.
			'secondary'       => '#2AA9A9', // Linksie teal.
			'accent'          => '#deb6d8', // Packsie pink.
			'stars'           => '#F4AF30', // Trustie gold.
			'rating_bar_bg'   => '#e0e0e0',
			'text'            => '#332927', // Dark charcoal.
			'text_light'      => '#646970',
			'background'      => '#F1F2F2', // Light gray.
			'surface'         => '#ffffff',
			'border'          => '#c3c4c7',
			// Button text colours (backgrounds use primary/secondary).
			'button_primary_text'   => '#ffffff',
			'button_secondary_text' => '#ffffff',
			// Header/Footer.
			'header_bg'       => '#3E7CB1', // Woo blue.
			'header_text'     => '#ffffff',
			'footer_bg'       => '#F1F2F2',
			'footer_text'     => '#332927',
			// Widget (floating review widget).
			'widget_header_bg'   => '#F4AF30', // Trustie gold.
			'widget_header_text' => '#332927',
			// Table styles.
			'table_border'    => '#e0e0e0',
			'table_header_bg' => '#f8f9fa',
			'table_row_alt'   => '#fafafa',
			'use_zebra_rows'  => true,
			// Status colours.
			'success'         => '#2e7d32',
			'warning'         => '#e65100',
			'error'           => '#c62828',
			'info'            => '#1565c0',
			// Review source accent colours.
			'review_verified' => '#7EB77F', // Pipesie green.
			'review_google'   => '#e65100',
			// Perkie (loyalty/rewards).
			'perkie_accent'     => '#E7722F', // Perkie orange.
			'perkie_tier_bronze' => '#b87333',
			'perkie_tier_silver' => '#a0aec0',
			'perkie_tier_gold'   => '#d69e2e',
			'perkie_tier_vip'    => '#E7722F',
			// Chart / graph palette (Squizzie) — Tracksies brand colours.
			'chart_1'         => '#7EB77F', // Pipesie green.
			'chart_2'         => '#3E7CB1', // HQ blue.
			'chart_3'         => '#F4AF30', // Trustie gold.
			'chart_4'         => '#BB528A', // Squizzie mulberry.
			'chart_5'         => '#E7722F', // Perkie orange.
			'chart_6'         => '#2AA9A9', // Linksie teal.
			'chart_7'         => '#deb6d8', // Packsie pink.
			'chart_8'         => '#E34D4E', // Alert red.
			'chart_9'         => '#332927', // Dark charcoal.
		),

		// Fonts - separate families for different contexts.
		'fonts' => array(
			// Email fonts (web-safe only for email client compatibility).
			'heading' => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
			'body'    => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
			// PDF fonts — resolved from pdf_{role}_file (absolute path to TTF, empty = system font).
			'pdf_heading'      => 'Helvetica, sans-serif',
			'pdf_body'         => 'Helvetica, sans-serif',
			'pdf_heading_file' => '', // Absolute path to TTF file, or empty for system font.
			'pdf_body_file'    => '', // Absolute path to TTF file, or empty for system font.
			'mono'             => 'ui-monospace, "SF Mono", SFMono-Regular, Menlo, Monaco, Consolas, monospace',
		),
		'font_sizes' => array(
			'base'     => 16,
			'small'    => 14,
			'large'    => 18,
			'heading'  => 24,
			'pdf_base' => 12,
		),

		// Business Information.
		'business' => array(
			'name'    => '',
			'tagline' => '',
			'abn'     => '',
			'address' => '',
			'phone'   => '',
			'email'   => '',
			'website' => '',
		),

		// Social Media.
		'social' => array(
			'facebook'  => '',
			'instagram' => '',
			'twitter'   => '',
			'linkedin'  => '',
			'tiktok'    => '',
			'youtube'   => '',
		),

		// Header Settings.
		'header_enabled' => true,
		'header_style'   => 'standard', // standard, minimal, banner.
		'header_content' => '',

		// Footer Settings.
		'footer_enabled'     => true,
		'footer_style'       => 'standard', // standard, minimal, detailed.
		'footer_content'     => '',
		'footer_show_social' => false,

		// Email Settings.
		'email' => array(
			'show_status_tracker' => false,
			'show_order_items'    => true,
		),

		// Document Settings.
		'paper_size'        => 'a4', // a4, letter.
		'paper_orientation' => 'portrait', // portrait, landscape.
		// 10mm. The PDF renderer used a fixed 30px a side for years, about
		// 8mm, and the tile layout was built around that. 20mm is a normal
		// document margin and a fine default in the abstract, but it cost a
		// report about 180px of vertical room per page and turned one page
		// into two. 10mm keeps the original proportions with a little air.
		'margins' => array(
			'top'    => 10,
			'bottom' => 10,
			'left'   => 10,
			'right'  => 10,
		),

		// UI Styles - shadows, border radius, and animations.
		'ui_styles' => array(
			'shadows'       => 'none',    // none, subtle, visible (default: none for clean look)
			'border_radius' => 'medium',  // none, subtle, medium, rounded
			'animations'    => false,     // true/false - hover effects, transitions (default: off)
		),

		// Rating/Star Styles.
		'rating' => array(
			'star_color'       => '#F4AF30', // Trustie gold (matches colours.stars).
			'star_empty_color' => '#F1F2F2', // Light gray (matches colours.background).
			'text_color'       => '',
			'font_size'        => 14,
			'star_size'        => 18,
			'show_count'       => true,
			'count_format'     => 'brackets',
			'use_fontawesome'  => true,
		),

				// Reviews Page Settings.
		'reviews_page' => array(
			'title'           => '',    // Empty = use default "Customer Reviews"
			'intro'           => '',    // Intro text below the aggregate score
			'show_sources'    => true,  // Show "X product, Y store, Z Google" breakdown
			'columns'         => 2,     // Desktop columns (1-4)
			'columns_tablet'  => 2,     // Tablet columns (1-3)
			'columns_mobile'  => 1,     // Mobile columns (1-2)
		),

		// Icons - FontAwesome configuration.
		'icons' => array(
			'star_full'    => 'fa-solid fa-star',
			'star_half'    => 'fa-solid fa-star-half-stroke',
			'star_empty'   => 'fa-regular fa-star',
			'thumbs_up'    => 'fa-solid fa-thumbs-up',
			'thumbs_down'  => 'fa-solid fa-thumbs-down',
			'verified'     => 'fa-solid fa-circle-check',
			'quote'        => 'fa-solid fa-quote-left',
		),

		// Dashboard/UI Colors (Packing Dashboard, etc.).
		'dashboard' => array(
			'primary'   => '#2271b1',
			'success'   => '#00a32a',
			'warning'   => '#dba617',
			'danger'    => '#d63638',
			'info'      => '#72aee6',
			'packed'    => '#9b59b6',
			'dark'      => '#1d2327',
			'light'     => '#f0f0f1',
			'border'    => '#c3c4c7',
			'card_bg'   => '#ffffff',
			'body_bg'   => '#f0f0f1',
		),

		// Priority Colors.
		'priority' => array(
			'urgent' => '#d63638',
			'high'   => '#dba617',
			'normal' => '#2271b1',
			'low'    => '#8c8f94',
		),

		// Status Colors.
		'status' => array(
			'processing' => '#2271b1',
			'packed'     => '#9b59b6',
			'shipped'    => '#00a32a',
		),
	);

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private $settings = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Brand_Hub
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
		// Initialize on first load.
		$this->get_settings();

		// Output CSS variables to frontend via wp_add_inline_style.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_css_variables' ), 5 );

		// Capture theme fonts from frontend via JavaScript (for Designer preview).
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_font_capture_script' ), 999 );
		add_action( 'wp_ajax_tracksies_capture_theme_fonts', array( $this, 'ajax_capture_theme_fonts' ) );

		// Output CSS variables to admin via wp_add_inline_style.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_css_variables' ), 5 );

		// Register and enqueue shared HQ admin styles.
		add_action( 'admin_enqueue_scripts', array( $this, 'register_hq_styles' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_hq_styles' ), 10 );

		// Font scanning — AJAX handler for rescan button in Designer.
		add_action( 'wp_ajax_tracksies_rescan_fonts', array( $this, 'ajax_rescan_fonts' ) );

		// One-time migration from old pdf_*_source settings to pdf_*_file.
		$this->maybe_migrate_pdf_font_settings();
	}

	/**
	 * Enqueue CSS variables to the frontend via wp_add_inline_style.
	 *
	 * This makes Brand Hub settings (colors, border radius, star colors, etc.)
	 * available to all frontend elements including reviews pages and shortcodes.
	 */
	public function enqueue_frontend_css_variables() {
		// Don't output in admin (unless it's an AJAX request for preview).
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		// Register a minimal handle to attach inline styles to.
		wp_register_style( 'tracksies-brand-hub-vars', false, array(), TRACKSIES_BRAND_HUB_VERSION );
		wp_enqueue_style( 'tracksies-brand-hub-vars' );
		wp_add_inline_style( 'tracksies-brand-hub-vars', wp_kses( $this->get_css_variables(), array() ) );
	}

	/**
	 * Enqueue font capture script on frontend for admin users.
	 *
	 * Captures the computed font-family from the page body and headings,
	 * font stylesheet URLs (Google Fonts, Bunny Fonts, etc.), and inline
	 * @font-face CSS (for themes like Bricks that embed fonts in style tags).
	 * Sends this data via AJAX to store in a transient for Designer previews.
	 */
	public function maybe_enqueue_font_capture_script() {
		// Only for logged-in admins.
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Don't run in admin or customizer preview.
		if ( is_admin() || is_customize_preview() ) {
			return;
		}

		// Check for refresh fonts URL parameter.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only parameter check.
		$force_refresh = isset( $_GET['tracksies_refresh_fonts'] );
		if ( $force_refresh ) {
			delete_transient( 'tracksies_captured_theme_fonts' );
		}

		// Skip if we already have captured fonts (valid for 24 hours).
		if ( ! $force_refresh && false !== get_transient( 'tracksies_captured_theme_fonts' ) ) {
			return;
		}

		// Output capture script directly in footer — no jQuery dependency.
		// Bricks Builder and other modern builders may not load jQuery on frontend.
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
		$nonce    = wp_create_nonce( 'tracksies_capture_fonts' );

		add_action( 'wp_footer', function () use ( $ajax_url, $nonce ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline JS with escaped values.
			?>
			<script>
			(function() {
				window.addEventListener('load', function() {
					setTimeout(function() {
						// Wait for web fonts to finish loading before reading computed styles.
						// 2s after page load gives fonts time to render.
						var rootStyle = window.getComputedStyle(document.documentElement);
						var bricksBody = rootStyle.getPropertyValue('--bricks-body-font-family').trim();
						var bricksHeading = rootStyle.getPropertyValue('--bricks-heading-font-family').trim();

						// Also check body-level CSS variable.
						var bodyStyle = window.getComputedStyle(document.body);
						if (!bricksBody) {
							bricksBody = bodyStyle.getPropertyValue('--bricks-body-font-family').trim();
						}

						// Read from actual content text as fallback.
						var bodyTextEl = document.querySelector('.entry-content p, .post-content p, main p, article p, .site-content p, #content p, .page-content p, .brxe-text-basic, .brxe-heading, p');
						var bodyFontSource = bodyTextEl || document.body;
						var computedStyle = window.getComputedStyle(bodyFontSource);
						var fontFamily = bricksBody || computedStyle.fontFamily;
						var fontSize = bodyStyle.fontSize;

						var h1 = document.querySelector('h1, .brxe-heading, h2, h3');
						var headingFont = bricksHeading || (h1 ? window.getComputedStyle(h1).fontFamily : fontFamily);

						// Filter out system font stacks — if font resolves to system stack,
						// it means the web font hasn't loaded. Try harder.
						var systemFonts = ['-apple-system', 'BlinkMacSystemFont', 'system-ui', 'Segoe UI'];
						var firstBody = fontFamily.split(',')[0].replace(/["']/g, '').trim();
						if (systemFonts.indexOf(firstBody) !== -1 && bodyTextEl) {
							// The computed style resolved to system font — web font may not have loaded.
							// Check if there's a non-system font further in the stack.
							var parts = fontFamily.split(',');
							for (var p = 0; p < parts.length; p++) {
								var f = parts[p].replace(/["']/g, '').trim();
								if (systemFonts.indexOf(f) === -1 && f !== 'sans-serif' && f !== 'serif' && f !== 'monospace') {
									fontFamily = f + ', ' + fontFamily;
									break;
								}
							}
						}

						// Capture font stylesheet URLs (Google Fonts, Bunny Fonts, Typekit, local font stylesheets).
						var fontUrls = [];
						var links = document.querySelectorAll('link[rel="stylesheet"]');
						for (var i = 0; i < links.length; i++) {
							var href = links[i].href;
							if (href && (
								href.indexOf('fonts.googleapis.com') !== -1 ||
								href.indexOf('fonts.bunny.net') !== -1 ||
								href.indexOf('use.typekit.net') !== -1 ||
								href.indexOf('fonts.adobe.com') !== -1 ||
								href.indexOf('/bricks/fonts/') !== -1 ||
								href.indexOf('/bricks/css/') !== -1
							)) {
								fontUrls.push(href);
							}
						}

						// Capture inline @font-face CSS (for Bricks and similar builders).
						var fontFaceCSS = '';
						var styles = document.querySelectorAll('style');
						for (var j = 0; j < styles.length; j++) {
							var css = styles[j].textContent || '';
							if (css.indexOf('@font-face') !== -1) {
								var matches = css.match(/@font-face\s*\{[^}]+\}/g);
								if (matches) {
									fontFaceCSS += matches.join('\n');
								}
							}
						}

						var xhr = new XMLHttpRequest();
						xhr.open('POST', '<?php echo esc_url( $ajax_url ); ?>', true);
						xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

						var isRefresh = window.location.search.indexOf('tracksies_refresh_fonts=1') !== -1;
						xhr.onreadystatechange = function() {
							if (xhr.readyState === 4 && xhr.status === 200 && isRefresh) {
								var bodyName = fontFamily.split(',')[0].replace(/["']/g, '').trim();
								var headingName = headingFont.split(',')[0].replace(/["']/g, '').trim();
								var notice = document.createElement('div');
								notice.style.cssText = 'position:fixed;top:40px;right:20px;background:#1e3a5f;color:#fff;padding:16px 20px;border-radius:8px;z-index:999999;font-family:system-ui,sans-serif;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,0.15);max-width:320px;';
								notice.innerHTML = '<strong style="display:block;margin-bottom:8px;">Fonts Captured</strong>' +
									'<div style="opacity:0.9;">Body: ' + bodyName + '</div>' +
									'<div style="opacity:0.9;">Headings: ' + headingName + '</div>';
								document.body.appendChild(notice);
								setTimeout(function() {
									notice.style.transition = 'opacity 0.3s';
									notice.style.opacity = '0';
									setTimeout(function() { notice.remove(); }, 300);
								}, 5000);
							}
						};

						xhr.send(
							'action=tracksies_capture_theme_fonts' +
							'&nonce=<?php echo esc_js( $nonce ); ?>' +
							'&body_font=' + encodeURIComponent(fontFamily) +
							'&body_size=' + encodeURIComponent(fontSize) +
							'&heading_font=' + encodeURIComponent(headingFont) +
							'&font_urls=' + encodeURIComponent(JSON.stringify(fontUrls)) +
							'&font_face_css=' + encodeURIComponent(fontFaceCSS)
						);
					}, 2000);
				});
			})();
			</script>
			<?php
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}, 99 );
	}

	/**
	 * AJAX handler to capture theme fonts from frontend.
	 */
	public function ajax_capture_theme_fonts() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'tracksies_capture_fonts' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$body_font    = isset( $_POST['body_font'] ) ? sanitize_text_field( wp_unslash( $_POST['body_font'] ) ) : '';
		$body_size    = isset( $_POST['body_size'] ) ? sanitize_text_field( wp_unslash( $_POST['body_size'] ) ) : '';
		$heading_font = isset( $_POST['heading_font'] ) ? sanitize_text_field( wp_unslash( $_POST['heading_font'] ) ) : '';
		$font_urls_raw = isset( $_POST['font_urls'] ) ? wp_unslash( $_POST['font_urls'] ) : '[]'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and sanitized below.
		$font_urls     = json_decode( $font_urls_raw, true );

		// Capture inline @font-face CSS.
		$font_face_css = isset( $_POST['font_face_css'] ) ? wp_unslash( $_POST['font_face_css'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via regex extraction.
		if ( ! empty( $font_face_css ) ) {
			preg_match_all( '/@font-face\s*\{[^}]+\}/s', $font_face_css, $matches );
			$font_face_css = ! empty( $matches[0] ) ? implode( "\n", $matches[0] ) : '';
		}

		// Sanitize font URLs — allow known font CDN domains and same-site font paths.
		$sanitized_font_urls = array();
		$site_url = site_url();
		if ( is_array( $font_urls ) ) {
			foreach ( $font_urls as $url ) {
				if ( strpos( $url, 'fonts.googleapis.com' ) !== false
					|| strpos( $url, 'fonts.bunny.net' ) !== false
					|| strpos( $url, 'use.typekit.net' ) !== false
					|| strpos( $url, 'fonts.adobe.com' ) !== false
					|| ( strpos( $url, $site_url ) === 0 && ( strpos( $url, '/bricks/fonts/' ) !== false || strpos( $url, '/bricks/css/' ) !== false ) )
				) {
					$sanitized_font_urls[] = esc_url_raw( $url );
				}
			}
		}

		if ( empty( $body_font ) ) {
			wp_send_json_error( 'No font data received' );
		}

		$captured = array(
			'body' => array(
				'family' => $body_font,
				'size'   => $body_size,
			),
			'heading' => array(
				'family' => $heading_font,
			),
			'font_urls'     => $sanitized_font_urls,
			'font_face_css' => $font_face_css,
			'captured_at'   => current_time( 'mysql' ),
		);

		set_transient( 'tracksies_captured_theme_fonts', $captured, DAY_IN_SECONDS );

		wp_send_json_success( array(
			'message' => 'Fonts captured successfully',
			'fonts'   => $captured,
		) );
	}

	/**
	 * Get theme fonts — PHP detection first, JS capture as fallback.
	 *
	 * PHP detection reads directly from page builder settings (Bricks, Elementor,
	 * Divi, etc.) which is deterministic and doesn't depend on font loading timing.
	 * JS capture is only used when no builder is detected.
	 *
	 * @return array|false Captured font data or false if not available.
	 */
	public function get_captured_theme_fonts() {
		// Manual overrides always win.
		$settings       = $this->get_settings();
		$override_body  = $settings['fonts']['override_body'] ?? '';
		$override_head  = $settings['fonts']['override_heading'] ?? '';

		if ( $override_body || $override_head ) {
			// Start with captured/detected fonts, then apply overrides.
			$captured = get_transient( 'tracksies_captured_theme_fonts' );
			$base     = is_array( $captured ) ? $captured : array(
				'body'    => array( 'family' => '', 'size' => '16px' ),
				'heading' => array( 'family' => '' ),
			);

			if ( $override_body ) {
				$base['body']['family'] = $override_body;
			}
			if ( $override_head ) {
				$base['heading']['family'] = $override_head;
			}

			return $base;
		}

		// Use JS-captured fonts (stored in transient).
		$captured = get_transient( 'tracksies_captured_theme_fonts' );
		if ( false !== $captured ) {
			return $captured;
		}

		// Fallback: try server-side detection from CSS files and builder options.
		$builder_fonts = $this->detect_builder_fonts_server_side();
		if ( ! empty( $builder_fonts ) ) {
			return $builder_fonts;
		}

		return false;
	}

	/**
	 * Detect fonts from page builder settings server-side.
	 *
	 * Fallback for when JS-based font capture hasn't run (e.g. Bricks custom fonts).
	 *
	 * @return array|false Font data in captured format, or false.
	 */
	private function detect_builder_fonts_server_side() {
		// Primary: scan actual CSS files for body/heading font-family.
		// This works with any theme/builder — reads the CSS output directly.
		$css_fonts = $this->parse_stylesheet_fonts();
		$body_family    = $css_fonts['body'] ?? '';
		$heading_family = $css_fonts['heading'] ?? '';

		// Fill gaps from builder options if CSS scan missed something.
		if ( ! $body_family || ! $heading_family ) {
			if ( defined( 'BRICKS_VERSION' ) ) {
				$bricks_fonts = $this->get_bricks_fonts();
				if ( ! $body_family && ! empty( $bricks_fonts['body']['family'] ) ) {
					$body_family = $bricks_fonts['body']['family'];
				}
				if ( ! $body_family && ! empty( $bricks_fonts['default']['family'] ) ) {
					$body_family = $bricks_fonts['default']['family'];
				}
				if ( ! $heading_family && ! empty( $bricks_fonts['h1']['family'] ) ) {
					$heading_family = $bricks_fonts['h1']['family'];
				}
			} elseif ( defined( 'ELEMENTOR_VERSION' ) ) {
				$el_fonts = $this->get_elementor_fonts();
				if ( ! $body_family && ! empty( $el_fonts['body']['family'] ) ) {
					$body_family = $el_fonts['body']['family'];
				}
				if ( ! $heading_family && ! empty( $el_fonts['h1']['family'] ) ) {
					$heading_family = $el_fonts['h1']['family'];
				}
			} elseif ( defined( 'ET_CORE_VERSION' ) ) {
				$divi_fonts = $this->get_divi_fonts();
				if ( ! $body_family && ! empty( $divi_fonts['body']['family'] ) ) {
					$body_family = $divi_fonts['body']['family'];
				}
				if ( ! $heading_family && ! empty( $divi_fonts['heading']['family'] ) ) {
					$heading_family = $divi_fonts['heading']['family'];
				}
			}
		}

		if ( ! $body_family && ! $heading_family ) {
			return false;
		}

		// Build @font-face CSS if Bricks.
		$font_face_css = defined( 'BRICKS_VERSION' ) ? $this->get_bricks_font_face_css() : '';

		return array(
			'body' => array(
				'family' => $body_family ?: $heading_family,
				'size'   => '16px',
			),
			'heading' => array(
				'family' => $heading_family ?: $body_family,
			),
			'font_urls'     => array(),
			'font_face_css' => $font_face_css,
			'captured_at'   => 'server-side',
		);
	}

	/**
	 * Get @font-face CSS for Bricks custom fonts.
	 *
	 * Bricks stores custom font files in uploads and registers them in options.
	 *
	 * @return string @font-face CSS rules.
	 */
	/**
	 * Parse CSS files for body and heading font-family.
	 *
	 * Scans: Bricks generated CSS, Bricks custom CSS, child/parent theme stylesheets.
	 * Simple and reliable — just reads `body { font-family: X }` from actual CSS files.
	 *
	 * @return array Array with 'body' and 'heading' keys, or empty.
	 */
	private function parse_stylesheet_fonts() {
		$body_family    = '';
		$heading_family = '';

		// System fonts to filter out.
		$system_fonts = array( '-apple-system', 'BlinkMacSystemFont', 'system-ui', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif', 'serif', 'monospace', 'inherit' );

		// Collect CSS files to scan.
		$css_files = array();

		// Bricks generated theme style CSS files.
		if ( defined( 'BRICKS_VERSION' ) ) {
			$upload_dir = wp_upload_dir();
			$bricks_css_dir = $upload_dir['basedir'] . '/bricks/css/';
			if ( is_dir( $bricks_css_dir ) ) {
				$files = glob( $bricks_css_dir . 'theme-style-*.css' );
				if ( $files ) {
					$css_files = array_merge( $css_files, $files );
				}
			}
		}

		// Theme stylesheets.
		$css_files[] = get_stylesheet_directory() . '/style.css';
		if ( get_stylesheet_directory() !== get_template_directory() ) {
			$css_files[] = get_template_directory() . '/style.css';
		}

		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return array( 'body' => '', 'heading' => '' );
		}

		foreach ( $css_files as $css_file ) {
			if ( $body_family && $heading_family ) {
				break;
			}
			if ( ! file_exists( $css_file ) ) {
				continue;
			}

			$css = $wp_filesystem->get_contents( $css_file );
			if ( ! $css ) {
				continue;
			}

			// Look for body font-family.
			if ( ! $body_family && preg_match( '/body\s*\{[^}]*font-family\s*:\s*([^;!}]+)/i', $css, $m ) ) {
				$candidate = explode( ',', trim( $m[1] ) )[0];
				$candidate = trim( $candidate, "\"' \t\n\r" );
				if ( $candidate && ! in_array( $candidate, $system_fonts, true ) ) {
					$body_family = $candidate;
				}
			}

			// Look for heading font-family.
			if ( ! $heading_family && preg_match( '/h[1-3]\s*[,\{][^}]*font-family\s*:\s*([^;!}]+)/i', $css, $m ) ) {
				$candidate = explode( ',', trim( $m[1] ) )[0];
				$candidate = trim( $candidate, "\"' \t\n\r" );
				if ( $candidate && ! in_array( $candidate, $system_fonts, true ) ) {
					$heading_family = $candidate;
				}
			}
		}

		// Also check Bricks custom CSS option.
		if ( defined( 'BRICKS_VERSION' ) && ( ! $body_family || ! $heading_family ) ) {
			$global_settings = get_option( 'bricks_global_settings', array() );
			$custom_css = $global_settings['customCss'] ?? '';
			if ( $custom_css ) {
				if ( ! $body_family && preg_match( '/body\s*[,\{][^}]*font-family\s*:\s*([^;!}]+)/i', $custom_css, $m ) ) {
					$candidate = explode( ',', trim( $m[1] ) )[0];
					$candidate = trim( $candidate, "\"' \t\n\r" );
					if ( $candidate && ! in_array( $candidate, $system_fonts, true ) ) {
						$body_family = $candidate;
					}
				}
				if ( ! $heading_family && preg_match( '/h[1-3]\s*[,\{][^}]*font-family\s*:\s*([^;!}]+)/i', $custom_css, $m ) ) {
					$candidate = explode( ',', trim( $m[1] ) )[0];
					$candidate = trim( $candidate, "\"' \t\n\r" );
					if ( $candidate && ! in_array( $candidate, $system_fonts, true ) ) {
						$heading_family = $candidate;
					}
				}
			}
		}

		return array(
			'body'    => $body_family,
			'heading' => $heading_family,
		);
	}

	private function get_bricks_font_face_css() {
		$css = '';

		// Bricks stores custom fonts in this option.
		$custom_fonts = get_option( 'bricks_custom_fonts', array() );
		if ( empty( $custom_fonts ) || ! is_array( $custom_fonts ) ) {
			return $css;
		}

		$upload_dir = wp_get_upload_dir();

		foreach ( $custom_fonts as $font ) {
			if ( empty( $font['family'] ) ) {
				continue;
			}

			$family = sanitize_text_field( $font['family'] );
			$weight = ! empty( $font['weight'] ) ? sanitize_text_field( $font['weight'] ) : '400';
			$style  = ! empty( $font['style'] ) ? sanitize_text_field( $font['style'] ) : 'normal';

			// Build src from font files.
			$sources = array();
			$file_types = array( 'woff2', 'woff', 'ttf', 'otf', 'eot' );
			$formats    = array(
				'woff2' => 'woff2',
				'woff'  => 'woff',
				'ttf'   => 'truetype',
				'otf'   => 'opentype',
				'eot'   => 'embedded-opentype',
			);

			foreach ( $file_types as $type ) {
				if ( ! empty( $font[ $type ] ) ) {
					$url = $font[ $type ];
					// Handle relative paths.
					if ( strpos( $url, 'http' ) !== 0 ) {
						$url = $upload_dir['baseurl'] . '/' . ltrim( $url, '/' );
					}
					$sources[] = 'url("' . esc_url( $url ) . '") format("' . $formats[ $type ] . '")';
				}
			}

			if ( ! empty( $sources ) ) {
				$css .= '@font-face { font-family: "' . esc_attr( $family ) . '"; ';
				$css .= 'font-weight: ' . esc_attr( $weight ) . '; ';
				$css .= 'font-style: ' . esc_attr( $style ) . '; ';
				$css .= 'src: ' . implode( ', ', $sources ) . '; ';
				$css .= "}\n";
			}
		}

		return $css;
	}

	/**
	 * Enqueue CSS variables to admin pages via wp_add_inline_style.
	 *
	 * This makes Brand Hub settings available in the Designer and other admin pages.
	 */
	public function enqueue_admin_css_variables() {
		// Check if this is a Tracksies-related page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page detection, no data processing.
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$is_tracksies = strpos( $page, 'tracksies' ) !== false || strpos( $page, 'trustie' ) !== false;

		if ( ! $is_tracksies ) {
			return;
		}

		// Register a minimal handle to attach inline styles to.
		wp_register_style( 'tracksies-brand-hub-admin-vars', false, array(), TRACKSIES_BRAND_HUB_VERSION );
		wp_enqueue_style( 'tracksies-brand-hub-admin-vars' );
		wp_add_inline_style( 'tracksies-brand-hub-admin-vars', wp_kses( $this->get_css_variables(), array() ) );
	}

	/**
	 * Register shared HQ admin styles.
	 *
	 * Registers the shared CSS files that all Tracksies plugins can depend on.
	 * These are registered early (priority 5) so plugins can enqueue them.
	 */
	public function register_hq_styles() {
		// Determine the HQ CSS directory URL.
		// HQ code is bundled in each plugin's includes/hq/ directory.
		$hq_css_url = $this->get_hq_css_url();

		if ( ! $hq_css_url ) {
			return;
		}

		// Version for cache busting.
		$version = defined( 'TRACKSIES_VERSION' ) ? TRACKSIES_VERSION : '2.0.0';

		// Register shared styles with dependency chain.
		wp_register_style(
			'tracksies-hq-variables',
			$hq_css_url . 'variables.css',
			array(),
			$version
		);

		wp_register_style(
			'tracksies-hq-base',
			$hq_css_url . 'base.css',
			array( 'tracksies-hq-variables' ),
			$version
		);

		wp_register_style(
			'tracksies-hq-components',
			$hq_css_url . 'components.css',
			array( 'tracksies-hq-base' ),
			$version
		);

		wp_register_style(
			'tracksies-hq-utilities',
			$hq_css_url . 'utilities.css',
			array( 'tracksies-hq-components' ),
			$version
		);

		wp_register_style(
			'tracksies-hq-designer',
			$hq_css_url . 'designer.css',
			array( 'tracksies-hq-components' ),
			$version
		);

		// Combined style that loads all HQ CSS.
		wp_register_style(
			'tracksies-hq-admin',
			false, // No actual file, just dependencies.
			array( 'tracksies-hq-utilities' ),
			$version
		);
	}

	/**
	 * Enqueue shared HQ admin styles on Tracksies pages.
	 *
	 * Automatically enqueues the shared styles on any Tracksies/Trustie admin page.
	 */
	public function enqueue_hq_styles() {
		// Check if this is a Tracksies-related page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page detection, no data processing.
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$is_tracksies = strpos( $page, 'tracksies' ) !== false || strpos( $page, 'trustie' ) !== false;

		if ( ! $is_tracksies ) {
			return;
		}

		// Enqueue all shared HQ styles.
		wp_enqueue_style( 'tracksies-hq-admin' );
	}

	/**
	 * Get the URL to the HQ CSS directory.
	 *
	 * HQ code is bundled in each plugin, so we need to find the correct URL.
	 *
	 * @return string|false The HQ CSS URL or false if not found.
	 */
	private function get_hq_css_url() {
		// Try each possible plugin location.
		// CSS is now in includes/shared/admin/assets/css/
		$possible_paths = array(
			// Tracksies HQ.
			array(
				'file' => WP_PLUGIN_DIR . '/tracksies-hq/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'tracksies-hq/includes/shared/admin/assets/css/' ),
			),
			// Trustie Pro.
			array(
				'file' => WP_PLUGIN_DIR . '/trustie-pro/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'trustie-pro/includes/shared/admin/assets/css/' ),
			),
			// Tracksies Pipeline / Pipesie.
			array(
				'file' => WP_PLUGIN_DIR . '/tracksies-pipeline/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'tracksies-pipeline/includes/shared/admin/assets/css/' ),
			),
			array(
				'file' => WP_PLUGIN_DIR . '/tracksies-pipesie/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'tracksies-pipesie/includes/shared/admin/assets/css/' ),
			),
			// Tracksies Perkie.
			array(
				'file' => WP_PLUGIN_DIR . '/tracksies-perks/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'tracksies-perks/includes/shared/admin/assets/css/' ),
			),
			// Tracksies Squizzie.
			array(
				'file' => WP_PLUGIN_DIR . '/tracksies-squizzie/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'tracksies-squizzie/includes/shared/admin/assets/css/' ),
			),
			// Trustie Free (standalone).
			array(
				'file' => WP_PLUGIN_DIR . '/trustie/includes/shared/admin/assets/css/variables.css',
				'url'  => plugins_url( 'trustie/includes/shared/admin/assets/css/' ),
			),
		);

		foreach ( $possible_paths as $path ) {
			if ( file_exists( $path['file'] ) ) {
				return $path['url'];
			}
		}

		return false;
	}

	/**
	 * Scan the filesystem for available TTF fonts.
	 *
	 * Checks builder directories, theme directories, uploads, and WordPress media
	 * library for TTF files suitable for PDF rendering. Results are cached for 12 hours.
	 *
	 * @param bool $force_rescan Whether to bypass the cache.
	 * @return array Array of font entries: { family, file, source }.
	 */
	public function scan_available_fonts( $force_rescan = false ) {
		if ( ! $force_rescan ) {
			$cached = get_transient( self::SCANNED_FONTS_TRANSIENT );
			if ( false !== $cached ) {
				return $cached;
			}
		}

		$fonts = array();
		$upload_dir = wp_upload_dir();
		$uploads    = $upload_dir['basedir'];

		// Builder-specific directories.
		$scan_dirs = array();

		if ( defined( 'ET_BUILDER_VERSION' ) && is_dir( $uploads . '/et-fonts' ) ) {
			$scan_dirs[ $uploads . '/et-fonts' ] = 'Divi';
		}
		if ( defined( 'CT_VERSION' ) && is_dir( $uploads . '/fonts' ) ) {
			$scan_dirs[ $uploads . '/fonts' ] = 'Oxygen';
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) && is_dir( $uploads . '/elementor/fonts' ) ) {
			$scan_dirs[ $uploads . '/elementor/fonts' ] = 'Elementor';
		}

		// Generic upload directories.
		foreach ( array( 'fonts', 'tracksies-fonts' ) as $dir ) {
			$path = $uploads . '/' . $dir;
			if ( is_dir( $path ) && ! isset( $scan_dirs[ $path ] ) ) {
				$scan_dirs[ $path ] = 'Uploads';
			}
		}

		// Theme directories (parent + child).
		$theme_dirs = array_unique( array_filter( array(
			get_template_directory(),
			get_stylesheet_directory(),
		) ) );

		foreach ( $theme_dirs as $theme_dir ) {
			$theme_name = basename( $theme_dir );
			foreach ( array( 'assets/fonts', 'fonts', 'webfonts' ) as $sub ) {
				$path = $theme_dir . '/' . $sub;
				if ( is_dir( $path ) ) {
					$scan_dirs[ $path ] = 'Theme (' . $theme_name . ')';
				}
			}
		}

		// Scan each directory for TTF files.
		foreach ( $scan_dirs as $dir => $source ) {
			$ttf_files = glob( $dir . '/*.ttf' );
			if ( ! $ttf_files ) {
				continue;
			}
			foreach ( $ttf_files as $ttf ) {
				if ( $this->is_variable_font( $ttf ) ) {
					continue;
				}
				$family = $this->extract_ttf_family_name( $ttf );
				if ( $family ) {
					$key = strtolower( $family );
					if ( ! isset( $fonts[ $key ] ) ) {
						$fonts[ $key ] = array(
							'family' => $family,
							'file'   => str_replace( '\\', '/', $ttf ),
							'source' => $source,
						);
					}
				}
			}
		}

		// WordPress media library — query attachments with font MIME types.
		// Catches Bricks, Kadence Custom Fonts, Elementor Pro uploads, etc.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time font scan, cached in transient.
		$font_attachments = $wpdb->get_results(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_type = 'attachment'
			 AND post_mime_type IN ('font/ttf', 'font/sfnt', 'application/x-font-ttf', 'application/font-sfnt')
			 LIMIT 100"
		);

		if ( $font_attachments ) {
			foreach ( $font_attachments as $att ) {
				$file = get_attached_file( $att->ID );
				if ( $file && file_exists( $file ) && preg_match( '/\.ttf$/i', $file ) ) {
					if ( $this->is_variable_font( $file ) ) {
						continue;
					}
					$family = $this->extract_ttf_family_name( $file );
					if ( $family ) {
						$key = strtolower( $family );
						if ( ! isset( $fonts[ $key ] ) ) {
							$fonts[ $key ] = array(
								'family' => $family,
								'file'   => str_replace( '\\', '/', $file ),
								'source' => 'Media Library',
							);
						}
					}
				}
			}
		}

		// Sort by family name.
		uasort( $fonts, function ( $a, $b ) {
			return strcasecmp( $a['family'], $b['family'] );
		} );

		// Re-index.
		$fonts = array_values( $fonts );

		set_transient( self::SCANNED_FONTS_TRANSIENT, $fonts, 12 * HOUR_IN_SECONDS );

		return $fonts;
	}

	/**
	 * Extract the font family name from a TTF file.
	 *
	 * Uses DOMPDF's bundled FontLib if available, otherwise falls back to filename.
	 *
	 * @param string $path Absolute path to TTF file.
	 * @return string|null Font family name or null on failure.
	 */
	private function extract_ttf_family_name( $path ) {
		// Try FontLib (bundled with DOMPDF).
		if ( class_exists( '\\FontLib\\Font' ) ) {
			try {
				$font = \FontLib\Font::load( $path );
				if ( $font ) {
					$font->parse();
					$name = $font->getFontName();
					$font->close();
					if ( $name ) {
						return $name;
					}
				}
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- FontLib may throw on malformed fonts.
			}
		}

		// Fallback: derive from filename.
		$basename = pathinfo( $path, PATHINFO_FILENAME );
		// Strip common suffixes like -Regular, -Bold, _400, etc.
		$clean = preg_replace( '/[-_](Regular|Bold|Italic|Light|Medium|SemiBold|ExtraBold|Thin|Black|\d{3})$/i', '', $basename );
		// Convert dashes/underscores to spaces and title-case.
		$clean = str_replace( array( '-', '_' ), ' ', $clean );
		return ucwords( trim( $clean ) );
	}

	/**
	 * AJAX handler to rescan fonts from the filesystem.
	 */
	public function ajax_rescan_fonts() {
		check_ajax_referer( 'tracksies_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$fonts = $this->scan_available_fonts( true );

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: number of fonts found */
				__( 'Found %d font(s) on your site.', 'trustie' ),
				count( $fonts )
			),
			'fonts'   => $fonts,
		) );
	}

	/**
	 * One-time migration from old pdf_*_source settings to pdf_*_file.
	 *
	 * If the user had pdf_heading_source = 'upload' and upload metadata, this
	 * auto-populates pdf_heading_file with the absolute path. Runs once.
	 */
	private function maybe_migrate_pdf_font_settings() {
		$s = $this->get_settings();

		// Already migrated or never had old settings.
		if ( ! isset( $s['fonts']['pdf_heading_source'] ) && ! isset( $s['fonts']['pdf_body_source'] ) ) {
			return;
		}

		$changed = false;
		$fonts_dir = $this->get_fonts_dir();

		foreach ( array( 'heading', 'body' ) as $role ) {
			$source = $s['fonts'][ 'pdf_' . $role . '_source' ] ?? 'system';

			if ( 'upload' === $source ) {
				$upload = $s['fonts'][ 'pdf_' . $role . '_upload' ] ?? array();
				if ( ! empty( $upload['file'] ) && $fonts_dir ) {
					$abs_path = $fonts_dir . '/' . $upload['file'];
					if ( file_exists( $abs_path ) ) {
						$s['fonts'][ 'pdf_' . $role . '_file' ] = str_replace( '\\', '/', $abs_path );
						$changed = true;
					}
				}
			}

			// Clean up old keys.
			unset( $s['fonts'][ 'pdf_' . $role . '_source' ] );
			unset( $s['fonts'][ 'pdf_' . $role . '_upload' ] );
			$changed = true;
		}

		if ( $changed ) {
			update_option( self::OPTION_NAME, $s );
			$this->settings = $s;
		}
	}

	/**
	 * Get all brand settings.
	 *
	 * @param bool $fresh Whether to bypass cache.
	 * @return array
	 */
	public function get_settings( $fresh = false ) {
		if ( null === $this->settings || $fresh ) {
			$saved = get_option( self::OPTION_NAME, array() );

			// Migrate from old flat structure if needed.
			$saved = $this->maybe_migrate_settings( $saved );

			// Deep merge with defaults.
			$this->settings = $this->deep_merge( $this->defaults, $saved );

			// Auto-populate from WooCommerce/WordPress if empty.
			$this->maybe_auto_populate();
		}
		return $this->settings;
	}

	/**
	 * Deep merge arrays recursively.
	 *
	 * @param array $defaults Default values.
	 * @param array $saved    Saved values.
	 * @return array Merged array.
	 */
	private function deep_merge( $defaults, $saved ) {
		$result = $defaults;

		foreach ( $saved as $key => $value ) {
			if ( is_array( $value ) && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) ) {
				$result[ $key ] = $this->deep_merge( $defaults[ $key ], $value );
			} else {
				$result[ $key ] = $value;
			}
		}

		return $result;
	}

	/**
	 * Migrate from old flat settings structure to new nested structure.
	 *
	 * @param array $saved Saved settings.
	 * @return array Migrated settings.
	 */
	private function maybe_migrate_settings( $saved ) {
		// Check if already migrated (has nested structure).
		if ( isset( $saved['logos'] ) || isset( $saved['colours'] ) || isset( $saved['business'] ) ) {
			return $saved;
		}

		// Check if there's anything to migrate.
		if ( empty( $saved ) || ! isset( $saved['logo_url'] ) && ! isset( $saved['color_primary'] ) ) {
			return $saved;
		}

		$migrated = array();

		// Migrate logos.
		if ( ! empty( $saved['logo_url'] ) ) {
			$migrated['logos'] = array(
				'primary' => array(
					'url'    => $saved['logo_url'],
					'width'  => $saved['logo_width'] ?? 200,
					'height' => 0,
				),
			);
		}
		if ( isset( $saved['logo_position'] ) ) {
			$migrated['logo_position'] = $saved['logo_position'];
		}

		// Migrate colours.
		$colour_map = array(
			'color_primary'     => 'primary',
			'color_secondary'   => 'secondary',
			'color_accent'      => 'accent',
			'color_text'        => 'text',
			'color_text_light'  => 'text_light',
			'color_background'  => 'background',
			'color_header_bg'   => 'header_bg',
			'color_header_text' => 'header_text',
			'color_footer_bg'   => 'footer_bg',
			'color_footer_text' => 'footer_text',
			'color_border'      => 'border',
		);
		foreach ( $colour_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['colours'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate fonts.
		if ( isset( $saved['font_family'] ) ) {
			$migrated['fonts'] = array(
				'heading' => $saved['font_family'],
				'body'    => $saved['font_family'],
			);
		}
		$font_size_map = array(
			'font_size_base'    => 'base',
			'font_size_small'   => 'small',
			'font_size_large'   => 'large',
			'font_size_heading' => 'heading',
		);
		foreach ( $font_size_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['font_sizes'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate business.
		$business_map = array(
			'business_name'    => 'name',
			'business_address' => 'address',
			'business_phone'   => 'phone',
			'business_email'   => 'email',
			'business_website' => 'website',
		);
		foreach ( $business_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['business'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate social.
		$social_map = array(
			'social_facebook'  => 'facebook',
			'social_twitter'   => 'twitter',
			'social_instagram' => 'instagram',
			'social_linkedin'  => 'linkedin',
		);
		foreach ( $social_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['social'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate margins.
		$margin_keys = array( 'margin_top', 'margin_bottom', 'margin_left', 'margin_right' );
		foreach ( $margin_keys as $key ) {
			if ( isset( $saved[ $key ] ) ) {
				$short_key = str_replace( 'margin_', '', $key );
				$migrated['margins'][ $short_key ] = $saved[ $key ];
			}
		}

		// Migrate rating settings.
		$rating_map = array(
			'rating_star_color'       => 'star_color',
			'rating_star_empty_color' => 'star_empty_color',
			'rating_text_color'       => 'text_color',
			'rating_font_size'        => 'font_size',
			'rating_star_size'        => 'star_size',
			'rating_show_count'       => 'show_count',
			'rating_count_format'     => 'count_format',
		);
		foreach ( $rating_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['rating'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate dashboard colours.
		$dashboard_map = array(
			'dashboard_primary' => 'primary',
			'dashboard_success' => 'success',
			'dashboard_warning' => 'warning',
			'dashboard_danger'  => 'danger',
			'dashboard_info'    => 'info',
			'dashboard_dark'    => 'dark',
			'dashboard_light'   => 'light',
			'dashboard_border'  => 'border',
			'dashboard_card_bg' => 'card_bg',
			'dashboard_body_bg' => 'body_bg',
		);
		foreach ( $dashboard_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['dashboard'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate priority colours.
		$priority_map = array(
			'priority_urgent' => 'urgent',
			'priority_high'   => 'high',
			'priority_normal' => 'normal',
			'priority_low'    => 'low',
		);
		foreach ( $priority_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['priority'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Migrate status colours.
		$status_map = array(
			'status_processing' => 'processing',
			'status_packed'     => 'packed',
			'status_shipped'    => 'shipped',
		);
		foreach ( $status_map as $old_key => $new_key ) {
			if ( isset( $saved[ $old_key ] ) ) {
				$migrated['status'][ $new_key ] = $saved[ $old_key ];
			}
		}

		// Copy over non-mapped settings.
		$direct_copy = array(
			'header_enabled',
			'header_style',
			'header_content',
			'footer_enabled',
			'footer_style',
			'footer_content',
			'footer_show_social',
			'paper_size',
			'paper_orientation',
		);
		foreach ( $direct_copy as $key ) {
			if ( isset( $saved[ $key ] ) ) {
				$migrated[ $key ] = $saved[ $key ];
			}
		}

		// Save migrated settings.
		if ( ! empty( $migrated ) ) {
			update_option( self::OPTION_NAME, $migrated );
		}

		return $migrated;
	}

	/**
	 * Get a single brand setting.
	 *
	 * Supports dot notation for nested values: 'logos.primary.url', 'colours.primary'.
	 *
	 * @param string $key     Setting key (supports dot notation).
	 * @param mixed  $default Default value if not set.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$settings = $this->get_settings();

		// Support dot notation for nested values.
		if ( strpos( $key, '.' ) !== false ) {
			$keys = explode( '.', $key );
			$value = $settings;

			foreach ( $keys as $k ) {
				if ( is_array( $value ) && isset( $value[ $k ] ) ) {
					$value = $value[ $k ];
				} else {
					return $default;
				}
			}

			return ( '' !== $value ) ? $value : $default;
		}

		// Simple key lookup.
		if ( isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) {
			return $settings[ $key ];
		}

		return $default;
	}

	/**
	 * Get logo URL by variant.
	 *
	 * @param string $variant Logo variant: primary, icon, dark, light.
	 * @return string Logo URL or empty string.
	 */
	public function get_logo( $variant = 'primary' ) {
		return $this->get( "logos.{$variant}.url", '' );
	}

	/**
	 * Get logo URL (alias for get_logo).
	 *
	 * @param string $variant Logo variant: primary, icon, dark, light.
	 * @return string Logo URL or empty string.
	 */
	public function get_logo_url( $variant = 'primary' ) {
		return $this->get_logo( $variant );
	}

	/**
	 * Get logo dimensions by variant.
	 *
	 * @param string $variant Logo variant.
	 * @return array Width and height.
	 */
	public function get_logo_dimensions( $variant = 'primary' ) {
		return array(
			'width'  => $this->get( "logos.{$variant}.width", 200 ),
			'height' => $this->get( "logos.{$variant}.height", 0 ),
		);
	}

	/**
	 * Convert an image URL to a base64 data URI for PDF rendering.
	 *
	 * DOMPDF can't reliably fetch images via URL (SSL self-referencing, timeouts).
	 * This converts WordPress media URLs to base64 data URIs by:
	 * 1. Looking up the attachment ID and using get_attached_file() for the local path
	 * 2. Falling back to URL-to-path conversion via upload dir matching
	 * 3. Reading the file and base64 encoding it
	 *
	 * @since 1.3.4
	 * @param string $url The image URL to convert.
	 * @return string Base64 data URI, or original URL if conversion fails.
	 */
	public function image_to_base64( $url ) {
		if ( empty( $url ) ) {
			return '';
		}

		// Already a data URI.
		if ( strpos( $url, 'data:' ) === 0 ) {
			return $url;
		}

		// Strategy 1: Try local file path resolution (fastest, no HTTP request).
		$local_path = $this->url_to_local_path( $url );
		if ( $local_path ) {
			$mime      = wp_check_filetype( $local_path );
			$mime_type = $mime['type'] ?? 'image/png';

			global $wp_filesystem;
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( WP_Filesystem() && $wp_filesystem ) {
				$data = $wp_filesystem->get_contents( $local_path );
			} else {
				$data = false;
			}

			if ( false !== $data ) {
				return 'data:' . $mime_type . ';base64,' . base64_encode( $data );
			}
		}

		// Strategy 2: Fetch via HTTP (handles CDN URLs, mismatched domains, etc.).
		// Reject URLs that wp_http_validate_url() refuses — this blocks non-HTTP(S)
		// schemes and loopback/private addresses, preventing SSRF to internal
		// metadata endpoints even though the logo URL is admin-saved.
		if ( ! wp_http_validate_url( $url ) ) {
			return '';
		}

		$response = wp_remote_get( $url, array( 'timeout' => 10, 'sslverify' => false ) );
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$data         = wp_remote_retrieve_body( $response );
			$content_type = wp_remote_retrieve_header( $response, 'content-type' );
			if ( ! empty( $data ) && ! empty( $content_type ) ) {
				// Strip charset/boundary from content-type (e.g. "image/png; charset=..." → "image/png").
				$mime_type = explode( ';', $content_type )[0];
				return 'data:' . trim( $mime_type ) . ';base64,' . base64_encode( $data );
			}
		}

		// All strategies failed — return empty so callers can fall back to text.
		return '';
	}

	/**
	 * Convert a URL to a local file path.
	 *
	 * Tries multiple strategies: attachment ID lookup, upload dir matching, site URL matching.
	 *
	 * @since 1.3.4
	 * @param string $url The URL to convert.
	 * @return string|false Local file path, or false if not a local file.
	 */
	public function url_to_local_path( $url ) {
		if ( empty( $url ) ) {
			return false;
		}

		// Strategy 1: WordPress attachment ID lookup (most reliable).
		$attachment_id = attachment_url_to_postid( $url );
		if ( $attachment_id ) {
			$path = get_attached_file( $attachment_id );
			if ( $path && file_exists( $path ) ) {
				return $path;
			}
		}

		// Strategy 2: Upload directory URL-to-path conversion.
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['baseurl'] ) ) {
			// Handle both http and https variants.
			$base_urls = array(
				$upload_dir['baseurl'],
				str_replace( 'https://', 'http://', $upload_dir['baseurl'] ),
				str_replace( 'http://', 'https://', $upload_dir['baseurl'] ),
			);
			foreach ( array_unique( $base_urls ) as $base_url ) {
				if ( strpos( $url, $base_url ) === 0 ) {
					$relative = substr( $url, strlen( $base_url ) );
					$path     = $upload_dir['basedir'] . $relative;
					// Normalise separators on Windows.
					$path = str_replace( '/', DIRECTORY_SEPARATOR, $path );
					if ( file_exists( $path ) ) {
						return $path;
					}
				}
			}
		}

		// Strategy 3: Site URL matching (covers wp-content, plugins, themes).
		$site_url = site_url();
		if ( strpos( $url, $site_url ) === 0 ) {
			$relative = substr( $url, strlen( $site_url ) );
			if ( ! function_exists( 'get_home_path' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			$path = untrailingslashit( get_home_path() ) . $relative;
			$path = str_replace( '/', DIRECTORY_SEPARATOR, $path );
			if ( file_exists( $path ) ) {
				return $path;
			}
		}

		return false;
	}

	/**
	 * Get a colour value.
	 *
	 * @param string $name Colour name.
	 * @return string Hex colour.
	 */
	public function get_colour( $name ) {
		return $this->get( "colours.{$name}", '#000000' );
	}

	/**
	 * Get all colours.
	 *
	 * @return array Associative array of colour names to hex values.
	 */
	public function get_colors() {
		return $this->get( 'colours', $this->defaults['colours'] ?? array() );
	}

	/**
	 * Get a font family.
	 *
	 * @param string $type Font type: heading, body, mono.
	 * @return string Font family string.
	 */
	public function get_font( $type = 'body' ) {
		return $this->get( "fonts.{$type}", $this->defaults['fonts']['body'] );
	}

	/**
	 * Get business information.
	 *
	 * @param string|null $field Specific field or null for all.
	 * @return mixed
	 */
	public function get_business( $field = null ) {
		if ( $field ) {
			return $this->get( "business.{$field}", '' );
		}
		return $this->get( 'business', array() );
	}

	/**
	 * Get social media handle/URL.
	 *
	 * @param string $network Network name.
	 * @return string
	 */
	public function get_social( $network ) {
		return $this->get( "social.{$network}", '' );
	}

	/**
	 * Get Bunny Fonts link for PDF documents.
	 *
	 * Uses Bunny Fonts (GDPR-compliant alternative to Google Fonts) to load
	 * web fonts for PDF rendering.
	 *
	 * @return string HTML link tag or empty string if using system fonts.
	 */
	/**
	 * Get the fonts upload directory path, creating it if needed.
	 *
	 * @return string|false Absolute path to fonts directory, or false on failure.
	 */
	public function get_fonts_dir() {
		$upload_dir = wp_upload_dir();
		$fonts_dir  = $upload_dir['basedir'] . '/tracksies-fonts';

		if ( ! file_exists( $fonts_dir ) ) {
			wp_mkdir_p( $fonts_dir );

			// Security: prevent direct access.
			$fs = self::get_doc_filesystem();
			if ( $fs ) {
				$htaccess = $fonts_dir . '/.htaccess';
				if ( ! $fs->exists( $htaccess ) ) {
					$fs->put_contents( $htaccess, "Deny from all\n", FS_CHMOD_FILE );
				}
				$index = $fonts_dir . '/index.php';
				if ( ! $fs->exists( $index ) ) {
					$fs->put_contents( $index, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
				}
			}
		}

		return $fonts_dir;
	}


	/**
	 * Check if a TTF file is a variable font.
	 *
	 * Variable fonts (OpenType 1.8+) contain the fvar table and can't be processed
	 * by DOMPDF. DOMPDF requires static (single-weight) TTF files.
	 *
	 * @param string $path Absolute path to TTF file.
	 * @return bool True if the font is a variable font.
	 */
	public function is_variable_font( $path ) {
		// Quick check: filename patterns.
		$basename = basename( $path );
		if ( preg_match( '/variable|VF|-VF\b/i', $basename ) ) {
			return true;
		}

		// Deep check: look for fvar table in the OpenType file.
		// The TTF header starts with the sfVersion, then numTables, followed by
		// table records. Each record is: tag (4 bytes) + checksum (4) + offset (4) + length (4).
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}

		$data = $wp_filesystem->get_contents( $path );
		if ( false === $data || strlen( $data ) < 12 ) {
			return false;
		}

		$header     = substr( $data, 0, 12 );
		$num_tables = unpack( 'ntables', substr( $header, 4, 2 ) );
		$num_tables = $num_tables['tables'];

		for ( $i = 0; $i < $num_tables; $i++ ) {
			$offset = 12 + ( $i * 16 );
			if ( strlen( $data ) < $offset + 16 ) {
				break;
			}
			$tag = substr( $data, $offset, 4 );
			if ( 'fvar' === $tag ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Log a PDF font message to the Tracksies debug system.
	 *
	 * Uses 'tracksies-hq' plugin slug since PDF generation is an HQ feature.
	 *
	 * @param string $message Human-readable message.
	 * @param string $level   Log level: 'info', 'warning', 'error', 'debug'.
	 */
	public function pdf_log( $message, $level = 'info' ) {
		if ( function_exists( 'tracksies_log' ) ) {
			tracksies_log( 'woo', $message, $level );
		}
	}

	/**
	 * Generate @font-face CSS for PDF rendering.
	 *
	 * Reads pdf_{role}_file (absolute path to TTF). If set and the file exists,
	 * generates @font-face CSS. If empty, it's a system font — no @font-face needed.
	 *
	 * @return string CSS @font-face declarations.
	 */
	public function get_pdf_font_face_css() {
		$s   = $this->get_settings();
		$css = '';

		$this->pdf_log( 'Generating PDF font CSS' );

		foreach ( array( 'heading', 'body' ) as $role ) {
			$file = $s['fonts'][ 'pdf_' . $role . '_file' ] ?? '';

			if ( empty( $file ) ) {
				$this->pdf_log( 'PDF ' . $role . ' font: system (no custom file)' );
				continue;
			}

			if ( ! file_exists( $file ) ) {
				$this->pdf_log( 'PDF ' . $role . ' font file not found: "' . $file . '" — falling back to Helvetica', 'warning' );
				$this->settings['fonts'][ 'pdf_' . $role ] = 'Helvetica, sans-serif';
				continue;
			}

			$family = $this->extract_ttf_family_name( $file );
			if ( ! $family ) {
				$this->pdf_log( 'Could not determine font family name for ' . $role . ' — falling back to Helvetica', 'warning' );
				$this->settings['fonts'][ 'pdf_' . $role ] = 'Helvetica, sans-serif';
				continue;
			}

			$abs_path = str_replace( '\\', '/', $file );
			$this->pdf_log( 'Using "' . $family . '" for PDF ' . $role . ': ' . basename( $abs_path ) );

			$css .= "@font-face {\n";
			$css .= "    font-family: '" . wp_strip_all_tags( $family ) . "';\n";
			$css .= "    src: url('" . esc_attr( $abs_path ) . "') format('truetype');\n";
			$css .= "    font-weight: normal;\n";
			$css .= "    font-style: normal;\n";
			$css .= "}\n";

			// Update font-family in memory so wrap_document and CSS variables use it.
			$this->settings['fonts'][ 'pdf_' . $role ] = "'" . $family . "', sans-serif";
		}

		if ( $css ) {
			$rule_count = substr_count( $css, '@font-face' );
			$this->pdf_log( 'PDF font CSS ready — ' . $rule_count . ' @font-face rule(s) generated' );
		} else {
			$this->pdf_log( 'All PDF fonts set to system — no custom @font-face rules needed' );
		}

		return $css;
	}

	/**
	 * Map a web-safe CSS font-family stack to a DOMPDF-compatible equivalent.
	 *
	 * DOMPDF only ships DejaVu Sans, DejaVu Serif, DejaVu Sans Mono, Helvetica,
	 * Times, and Courier. Web-safe stacks like "system-ui, -apple-system, ..."
	 * aren't recognized, causing DOMPDF to fall back to its default font silently.
	 *
	 * @param string $font_family CSS font-family value.
	 * @return string DOMPDF-compatible font-family value.
	 */
	public function map_font_for_dompdf( $font_family ) {
		// If it's a custom @font-face font (quoted single name with sans-serif fallback), keep it.
		// e.g. "'Inter', sans-serif" — the @font-face rule registers it with DOMPDF.
		if ( preg_match( "/^'/", $font_family ) ) {
			return $font_family;
		}

		// Map web-safe font stacks to DOMPDF built-in equivalents.
		$map = array(
			'system-ui'       => 'Helvetica, sans-serif',
			'-apple-system'   => 'Helvetica, sans-serif',
			'Arial'           => 'Helvetica, sans-serif',
			'Verdana'         => 'Helvetica, sans-serif',
			'Tahoma'          => 'Helvetica, sans-serif',
			'Trebuchet MS'    => 'Helvetica, sans-serif',
			'Lucida Sans'     => 'Helvetica, sans-serif',
			'Georgia'         => "'DejaVu Serif', serif",
			'Times New Roman' => "'Times New Roman', Times, serif",
			'Times'           => "'Times New Roman', Times, serif",
			'Courier New'     => "'Courier', monospace",
			'Courier'         => "'Courier', monospace",
		);

		foreach ( $map as $needle => $replacement ) {
			if ( false !== stripos( $font_family, $needle ) ) {
				return $replacement;
			}
		}

		// Unknown font — fall back to Helvetica (cleaner than DejaVu Sans).
		return 'Helvetica, sans-serif';
	}

	/**
	 * Update brand settings.
	 *
	 * @param array $new_settings Settings to update.
	 * @return bool
	 */
	public function update_settings( $new_settings ) {
		$current = $this->get_settings();

		// Use deep merge to preserve nested settings (wp_parse_args only does shallow merge).
		$updated = $this->deep_merge( $current, $new_settings );

		// Sanitize.
		$updated = $this->sanitize_settings( $updated );

		$result = update_option( self::OPTION_NAME, $updated );

		if ( $result ) {
			$this->settings = $updated;

			/**
			 * Fires after brand settings are updated.
			 *
			 * @since 1.0.0
			 * @param array $updated   The new settings.
			 * @param array $current   The previous settings.
			 */
			do_action( 'tracksies_brand_hub_updated', $updated, $current );
		}

		return $result;
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array $settings Settings to sanitize.
	 * @return array
	 */
	private function sanitize_settings( $settings ) {
		// Sanitize logos.
		if ( isset( $settings['logos'] ) && is_array( $settings['logos'] ) ) {
			foreach ( $settings['logos'] as $variant => $logo ) {
				if ( isset( $logo['url'] ) ) {
					$settings['logos'][ $variant ]['url'] = esc_url_raw( $logo['url'] );
				}
				if ( isset( $logo['width'] ) ) {
					$settings['logos'][ $variant ]['width'] = absint( $logo['width'] );
				}
				if ( isset( $logo['height'] ) ) {
					$settings['logos'][ $variant ]['height'] = absint( $logo['height'] );
				}
			}
		}

		// Sanitize colours.
		if ( isset( $settings['colours'] ) && is_array( $settings['colours'] ) ) {
			foreach ( $settings['colours'] as $key => $value ) {
				if ( 'use_zebra_rows' === $key ) {
					$settings['colours'][ $key ] = (bool) $value;
				} else {
					$settings['colours'][ $key ] = sanitize_hex_color( $value );
				}
			}
		}

		// Sanitize fonts.
		if ( isset( $settings['fonts'] ) && is_array( $settings['fonts'] ) ) {
			foreach ( $settings['fonts'] as $key => $value ) {
				$settings['fonts'][ $key ] = sanitize_text_field( $value );
			}
		}

		// Sanitize font sizes.
		if ( isset( $settings['font_sizes'] ) && is_array( $settings['font_sizes'] ) ) {
			foreach ( $settings['font_sizes'] as $key => $value ) {
				$settings['font_sizes'][ $key ] = absint( $value );
			}
		}

		// Sanitize business info.
		if ( isset( $settings['business'] ) && is_array( $settings['business'] ) ) {
			$text_fields = array( 'name', 'tagline', 'abn', 'phone' );
			foreach ( $text_fields as $field ) {
				if ( isset( $settings['business'][ $field ] ) ) {
					$settings['business'][ $field ] = sanitize_text_field( $settings['business'][ $field ] );
				}
			}
			// Address uses textarea — preserve newlines.
			if ( isset( $settings['business']['address'] ) ) {
				$settings['business']['address'] = sanitize_textarea_field( $settings['business']['address'] );
			}
			if ( isset( $settings['business']['email'] ) ) {
				$settings['business']['email'] = sanitize_email( $settings['business']['email'] );
			}
			if ( isset( $settings['business']['website'] ) ) {
				$settings['business']['website'] = esc_url_raw( $settings['business']['website'] );
			}
		}

		// Sanitize social.
		if ( isset( $settings['social'] ) && is_array( $settings['social'] ) ) {
			foreach ( $settings['social'] as $key => $value ) {
				// Allow either URLs or handles.
				if ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
					$settings['social'][ $key ] = esc_url_raw( $value );
				} else {
					$settings['social'][ $key ] = sanitize_text_field( $value );
				}
			}
		}

		// Sanitize margins.
		if ( isset( $settings['margins'] ) && is_array( $settings['margins'] ) ) {
			foreach ( $settings['margins'] as $key => $value ) {
				$settings['margins'][ $key ] = absint( $value );
			}
		}

		// Sanitize rating settings.
		if ( isset( $settings['rating'] ) && is_array( $settings['rating'] ) ) {
			$colour_fields = array( 'star_color', 'star_empty_color', 'text_color' );
			foreach ( $colour_fields as $field ) {
				if ( isset( $settings['rating'][ $field ] ) ) {
					$settings['rating'][ $field ] = sanitize_hex_color( $settings['rating'][ $field ] );
				}
			}
			$int_fields = array( 'font_size', 'star_size' );
			foreach ( $int_fields as $field ) {
				if ( isset( $settings['rating'][ $field ] ) ) {
					$settings['rating'][ $field ] = absint( $settings['rating'][ $field ] );
				}
			}
			if ( isset( $settings['rating']['show_count'] ) ) {
				$settings['rating']['show_count'] = (bool) $settings['rating']['show_count'];
			}
			if ( isset( $settings['rating']['count_format'] ) ) {
				$valid = array( 'brackets', 'parentheses', 'text' );
				if ( ! in_array( $settings['rating']['count_format'], $valid, true ) ) {
					$settings['rating']['count_format'] = 'brackets';
				}
			}
		}

		// Sanitize dashboard colours.
		if ( isset( $settings['dashboard'] ) && is_array( $settings['dashboard'] ) ) {
			foreach ( $settings['dashboard'] as $key => $value ) {
				$settings['dashboard'][ $key ] = sanitize_hex_color( $value );
			}
		}

		// Sanitize priority colours.
		if ( isset( $settings['priority'] ) && is_array( $settings['priority'] ) ) {
			foreach ( $settings['priority'] as $key => $value ) {
				$settings['priority'][ $key ] = sanitize_hex_color( $value );
			}
		}

			// Sanitize status colours.
		if ( isset( $settings['status'] ) && is_array( $settings['status'] ) ) {
			foreach ( $settings['status'] as $key => $value ) {
				$settings['status'][ $key ] = sanitize_hex_color( $value );
			}
		}

			// Sanitize reviews page settings.
		if ( isset( $settings['reviews_page'] ) && is_array( $settings['reviews_page'] ) ) {
			if ( isset( $settings['reviews_page']['title'] ) ) {
				$settings['reviews_page']['title'] = sanitize_text_field( $settings['reviews_page']['title'] );
			}
			if ( isset( $settings['reviews_page']['intro'] ) ) {
				$settings['reviews_page']['intro'] = sanitize_textarea_field( $settings['reviews_page']['intro'] );
			}
			if ( isset( $settings['reviews_page']['show_sources'] ) ) {
				$settings['reviews_page']['show_sources'] = (bool) $settings['reviews_page']['show_sources'];
			}
			if ( isset( $settings['reviews_page']['columns'] ) ) {
				$settings['reviews_page']['columns'] = max( 1, min( 4, absint( $settings['reviews_page']['columns'] ) ) );
			}
			if ( isset( $settings['reviews_page']['columns_tablet'] ) ) {
				$settings['reviews_page']['columns_tablet'] = max( 1, min( 3, absint( $settings['reviews_page']['columns_tablet'] ) ) );
			}
			if ( isset( $settings['reviews_page']['columns_mobile'] ) ) {
				$settings['reviews_page']['columns_mobile'] = max( 1, min( 2, absint( $settings['reviews_page']['columns_mobile'] ) ) );
			}
		}

		// Sanitize simple fields.
		if ( isset( $settings['logo_position'] ) ) {
			$valid = array( 'left', 'center', 'right' );
			if ( ! in_array( $settings['logo_position'], $valid, true ) ) {
				$settings['logo_position'] = 'left';
			}
		}

		$bool_fields = array( 'header_enabled', 'footer_enabled', 'footer_show_social' );
		foreach ( $bool_fields as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$settings[ $field ] = (bool) $settings[ $field ];
			}
		}

		$enum_fields = array(
			'header_style'      => array( 'standard', 'minimal', 'banner' ),
			'footer_style'      => array( 'standard', 'minimal', 'detailed' ),
			'paper_size'        => array( 'a4', 'letter' ),
			'paper_orientation' => array( 'portrait', 'landscape' ),
		);
		foreach ( $enum_fields as $field => $valid ) {
			if ( isset( $settings[ $field ] ) && ! in_array( $settings[ $field ], $valid, true ) ) {
				$settings[ $field ] = $this->defaults[ $field ];
			}
		}

		// HTML content fields.
		$html_fields = array( 'header_content', 'footer_content' );
		foreach ( $html_fields as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$settings[ $field ] = wp_kses_post( $settings[ $field ] );
			}
		}

		return $settings;
	}

	/**
	 * Auto-populate empty settings from WooCommerce/WordPress.
	 */
	private function maybe_auto_populate() {
		$changed = false;

		// Business name from WooCommerce or site title.
		if ( empty( $this->settings['business']['name'] ) ) {
			if ( function_exists( 'WC' ) && WC()->countries ) {
				$this->settings['business']['name'] = WC()->countries->get_base_country() ? get_option( 'woocommerce_store_name', '' ) : '';
			}
			if ( empty( $this->settings['business']['name'] ) ) {
				$this->settings['business']['name'] = get_bloginfo( 'name' );
			}
			$changed = true;
		}

		// Business tagline from site tagline.
		if ( empty( $this->settings['business']['tagline'] ) ) {
			$this->settings['business']['tagline'] = get_bloginfo( 'description' );
			$changed = true;
		}

		// Business address from WooCommerce.
		if ( empty( $this->settings['business']['address'] ) && function_exists( 'WC' ) && WC()->countries ) {
			$address_parts = array(
				get_option( 'woocommerce_store_address', '' ),
				get_option( 'woocommerce_store_address_2', '' ),
				get_option( 'woocommerce_store_city', '' ),
				get_option( 'woocommerce_store_postcode', '' ),
			);
			$this->settings['business']['address'] = implode( ', ', array_filter( $address_parts ) );
			$changed = true;
		}

		// Business email from admin email.
		if ( empty( $this->settings['business']['email'] ) ) {
			$this->settings['business']['email'] = get_option( 'admin_email' );
			$changed = true;
		}

		// Business website from site URL.
		if ( empty( $this->settings['business']['website'] ) ) {
			$this->settings['business']['website'] = home_url();
			$changed = true;
		}

		// Primary logo from customizer.
		if ( empty( $this->settings['logos']['primary']['url'] ) ) {
			$custom_logo_id = get_theme_mod( 'custom_logo' );
			if ( $custom_logo_id ) {
				$logo_url = wp_get_attachment_image_url( $custom_logo_id, 'full' );
				if ( $logo_url ) {
					$this->settings['logos']['primary']['url'] = $logo_url;

					// Get logo dimensions.
					$metadata = wp_get_attachment_metadata( $custom_logo_id );
					if ( $metadata ) {
						$this->settings['logos']['primary']['width'] = $metadata['width'] ?? 200;
						$this->settings['logos']['primary']['height'] = $metadata['height'] ?? 0;
					}

					$changed = true;
				}
			}
		}

		// Site icon as icon logo.
		if ( empty( $this->settings['logos']['icon']['url'] ) ) {
			$site_icon_id = get_option( 'site_icon' );
			if ( $site_icon_id ) {
				$icon_url = wp_get_attachment_image_url( $site_icon_id, 'full' );
				if ( $icon_url ) {
					$this->settings['logos']['icon']['url'] = $icon_url;
					$changed = true;
				}
			}
		}

		// Import settings from FREE Tracksies Reviews plugin if upgrading.
		$free_settings = get_option( 'tracksies_reviews_settings', array() );
		if ( ! empty( $free_settings ) ) {
			// Import star color to both colours.stars and rating.star_color.
			if ( ! empty( $free_settings['star_color'] ) ) {
				// Only import if using defaults.
				if ( $this->settings['colours']['stars'] === $this->defaults['colours']['stars'] ) {
					$this->settings['colours']['stars'] = $free_settings['star_color'];
					$changed = true;
				}
				if ( $this->settings['rating']['star_color'] === $this->defaults['rating']['star_color'] ) {
					$this->settings['rating']['star_color'] = $free_settings['star_color'];
					$changed = true;
				}
			}

			// Import empty star color.
			if ( ! empty( $free_settings['star_empty_color'] ) ) {
				if ( $this->settings['rating']['star_empty_color'] === $this->defaults['rating']['star_empty_color'] ) {
					$this->settings['rating']['star_empty_color'] = $free_settings['star_empty_color'];
					$changed = true;
				}
				if ( $this->settings['colours']['rating_bar_bg'] === $this->defaults['colours']['rating_bar_bg'] ) {
					$this->settings['colours']['rating_bar_bg'] = $free_settings['star_empty_color'];
					$changed = true;
				}
			}

			// Import star size.
			if ( ! empty( $free_settings['star_size'] ) ) {
				if ( $this->settings['rating']['star_size'] === $this->defaults['rating']['star_size'] ) {
					$this->settings['rating']['star_size'] = intval( $free_settings['star_size'] );
					$changed = true;
				}
			}

			// Import show_count preference.
			if ( isset( $free_settings['show_count'] ) ) {
				if ( $this->settings['rating']['show_count'] === $this->defaults['rating']['show_count'] ) {
					$this->settings['rating']['show_count'] = (bool) $free_settings['show_count'];
					$changed = true;
				}
			}

			// Import primary color.
			if ( ! empty( $free_settings['primary_color'] ) ) {
				if ( $this->settings['colours']['primary'] === $this->defaults['colours']['primary'] ) {
					$this->settings['colours']['primary'] = $free_settings['primary_color'];
					$changed = true;
				}
			}
		}

		// Save if auto-populated.
		if ( $changed ) {
			update_option( self::OPTION_NAME, $this->settings );
		}
	}

	/**
	 * Get CSS variables string for use in templates.
	 *
	 * @return string CSS custom properties.
	 */
	public function get_css_variables() {
		$s = $this->get_settings();

		$css = ':root {' . "\n";

		// Colours.
		$css .= '  --tracksies-color-primary: ' . $s['colours']['primary'] . ';' . "\n";
		$css .= '  --tracksies-color-secondary: ' . $s['colours']['secondary'] . ';' . "\n";
		$css .= '  --tracksies-color-accent: ' . $s['colours']['accent'] . ';' . "\n";
		$css .= '  --tracksies-color-text: ' . $s['colours']['text'] . ';' . "\n";
		$css .= '  --tracksies-color-text-light: ' . $s['colours']['text_light'] . ';' . "\n";
		$css .= '  --tracksies-color-background: ' . $s['colours']['background'] . ';' . "\n";
		$css .= '  --tracksies-color-surface: ' . $s['colours']['surface'] . ';' . "\n";
		$css .= '  --tracksies-color-border: ' . $s['colours']['border'] . ';' . "\n";
		$css .= '  --tracksies-color-header-bg: ' . $s['colours']['header_bg'] . ';' . "\n";
		$css .= '  --tracksies-color-header-text: ' . $s['colours']['header_text'] . ';' . "\n";
		$css .= '  --tracksies-color-footer-bg: ' . $s['colours']['footer_bg'] . ';' . "\n";
		$css .= '  --tracksies-color-footer-text: ' . $s['colours']['footer_text'] . ';' . "\n";
		$css .= '  --tracksies-widget-header-bg: ' . ( $s['colours']['widget_header_bg'] ?? $s['colours']['primary'] ) . ';' . "\n";
		$css .= '  --tracksies-widget-header-text: ' . ( $s['colours']['widget_header_text'] ?? '#ffffff' ) . ';' . "\n";
		$css .= '  --tracksies-color-success: ' . $s['colours']['success'] . ';' . "\n";
		$css .= '  --tracksies-color-warning: ' . $s['colours']['warning'] . ';' . "\n";
		$css .= '  --tracksies-color-error: ' . $s['colours']['error'] . ';' . "\n";
		$css .= '  --tracksies-color-info: ' . $s['colours']['info'] . ';' . "\n";

		// Button colours - backgrounds use primary/secondary brand colours.
		// Custom button text colours require HQ; Free always uses white.
		$has_advanced_buttons = defined( 'TRACKSIES_PLUGIN_FILE' );
		$css .= '  --tracksies-button-primary-bg: ' . $s['colours']['primary'] . ';' . "\n";
		$css .= '  --tracksies-button-primary-text: ' . ( $has_advanced_buttons ? ( $s['colours']['button_primary_text'] ?? '#ffffff' ) : '#ffffff' ) . ';' . "\n";
		$css .= '  --tracksies-button-secondary-bg: ' . ( $has_advanced_buttons ? $s['colours']['secondary'] : $s['colours']['primary'] ) . ';' . "\n";
		$css .= '  --tracksies-button-secondary-text: ' . ( $has_advanced_buttons ? ( $s['colours']['button_secondary_text'] ?? '#ffffff' ) : '#ffffff' ) . ';' . "\n";

		// Review source accent colours.
		$css .= '  --tracksies-color-review-verified: ' . ( $s['colours']['review_verified'] ?? $s['colours']['success'] ) . ';' . "\n";
		$css .= '  --tracksies-color-review-google: ' . ( $s['colours']['review_google'] ?? '#fbbc04' ) . ';' . "\n";

		// Table colours.
		$css .= '  --tracksies-table-border: ' . $s['colours']['table_border'] . ';' . "\n";
		$css .= '  --tracksies-table-header-bg: ' . $s['colours']['table_header_bg'] . ';' . "\n";
		$css .= '  --tracksies-table-row-alt: ' . $s['colours']['table_row_alt'] . ';' . "\n";

		// Perkie colours (always output — Perkie CSS references these variables).
		$css .= '  --tracksies-perkie-accent: ' . ( $s['colours']['perkie_accent'] ?? '#E7722F' ) . ';' . "\n";
		$css .= '  --tracksies-perkie-tier-bronze: ' . ( $s['colours']['perkie_tier_bronze'] ?? '#b87333' ) . ';' . "\n";
		$css .= '  --tracksies-perkie-tier-silver: ' . ( $s['colours']['perkie_tier_silver'] ?? '#a0aec0' ) . ';' . "\n";
		$css .= '  --tracksies-perkie-tier-gold: ' . ( $s['colours']['perkie_tier_gold'] ?? '#d69e2e' ) . ';' . "\n";
		$css .= '  --tracksies-perkie-tier-vip: ' . ( $s['colours']['perkie_tier_vip'] ?? '#E7722F' ) . ';' . "\n";

		// Frontend fonts — use captured theme fonts for review cards, widgets, etc.
		// Falls back to email-safe fonts if theme fonts haven't been captured yet.
		$captured = $this->get_captured_theme_fonts();
		$frontend_heading = ( $captured && ! empty( $captured['heading']['family'] ) )
			? $captured['heading']['family']
			: 'inherit';
		$frontend_body = ( $captured && ! empty( $captured['body']['family'] ) )
			? $captured['body']['family']
			: 'inherit';
		$css .= '  --tracksies-font-heading: ' . $frontend_heading . ';' . "\n";
		$css .= '  --tracksies-font-body: ' . $frontend_body . ';' . "\n";

		// Email-safe fonts - use these in email templates for reliable rendering.
		$css .= '  --tracksies-font-email-heading: ' . $s['fonts']['heading'] . ';' . "\n";
		$css .= '  --tracksies-font-email-body: ' . $s['fonts']['body'] . ';' . "\n";

		// Fonts (PDF - can use more fonts).
		$css .= '  --tracksies-font-pdf-heading: ' . ( $s['fonts']['pdf_heading'] ?? $s['fonts']['heading'] ) . ';' . "\n";
		$css .= '  --tracksies-font-pdf-body: ' . ( $s['fonts']['pdf_body'] ?? $s['fonts']['body'] ) . ';' . "\n";
		$css .= '  --tracksies-font-mono: ' . $s['fonts']['mono'] . ';' . "\n";
		$css .= '  --tracksies-font-size-base: ' . $s['font_sizes']['base'] . 'px;' . "\n";
		$css .= '  --tracksies-font-size-small: ' . $s['font_sizes']['small'] . 'px;' . "\n";
		$css .= '  --tracksies-font-size-large: ' . $s['font_sizes']['large'] . 'px;' . "\n";
		$css .= '  --tracksies-font-size-heading: ' . $s['font_sizes']['heading'] . 'px;' . "\n";
		$css .= '  --tracksies-font-size-pdf-base: ' . ( $s['font_sizes']['pdf_base'] ?? 12 ) . 'px;' . "\n";

		// Rating - use colours[stars] from designer, fallback to rating settings.
		$star_color = $s['colours']['stars'] ?? $s['rating']['star_color'] ?? '#FFB800';
		$star_empty = $s['colours']['rating_bar_bg'] ?? $s['rating']['star_empty_color'] ?? '#E0E0E0';
		$css .= '  --tracksies-rating-star-color: ' . $star_color . ';' . "\n";
		$css .= '  --tracksies-rating-star-empty: ' . $star_empty . ';' . "\n";
		$css .= '  --tracksies-rating-text-color: ' . ( $s['rating']['text_color'] ?: $s['colours']['text'] ) . ';' . "\n";
		$css .= '  --tracksies-rating-font-size: ' . $s['rating']['font_size'] . 'px;' . "\n";
		$css .= '  --tracksies-rating-star-size: ' . $s['rating']['star_size'] . 'px;' . "\n";

		// UI Styles - Border Radius.
		$radius = $s['ui_styles']['border_radius'] ?? 'medium';
		$radius_values = array(
			'none'    => array( 'small' => '0',    'medium' => '0',    'large' => '0',    'pill' => '0' ),
			'subtle'  => array( 'small' => '2px',  'medium' => '4px',  'large' => '6px',  'pill' => '9999px' ),
			'medium'  => array( 'small' => '4px',  'medium' => '8px',  'large' => '12px', 'pill' => '9999px' ),
			'rounded' => array( 'small' => '8px',  'medium' => '16px', 'large' => '24px', 'pill' => '9999px' ),
		);
		$r = $radius_values[ $radius ] ?? $radius_values['medium'];
		$css .= '  --tracksies-radius-small: ' . $r['small'] . ';' . "\n";
		$css .= '  --tracksies-radius-medium: ' . $r['medium'] . ';' . "\n";
		$css .= '  --tracksies-radius-large: ' . $r['large'] . ';' . "\n";
		$css .= '  --tracksies-radius-pill: ' . $r['pill'] . ';' . "\n";

		// UI Styles - Shadows.
		$shadows = $s['ui_styles']['shadows'] ?? 'subtle';
		$shadow_values = array(
			'none'    => array(
				'card'       => 'none',
				'card_hover' => 'none',
				'elevated'   => 'none',
			),
			'subtle'  => array(
				'card'       => 'none',
				'card_hover' => '0 4px 12px rgba(0, 0, 0, 0.08)',
				'elevated'   => '0 2px 8px rgba(0, 0, 0, 0.08)',
			),
			'visible' => array(
				'card'       => '0 2px 8px rgba(0, 0, 0, 0.06)',
				'card_hover' => '0 8px 24px rgba(0, 0, 0, 0.12)',
				'elevated'   => '0 4px 16px rgba(0, 0, 0, 0.1)',
			),
		);
		$sh = $shadow_values[ $shadows ] ?? $shadow_values['none'];
		$css .= '  --tracksies-shadow-card: ' . $sh['card'] . ';' . "\n";
		$css .= '  --tracksies-shadow-card-hover: ' . $sh['card_hover'] . ';' . "\n";
		$css .= '  --tracksies-shadow-elevated: ' . $sh['elevated'] . ';' . "\n";

		// UI Styles - Animations.
		$animations = ! empty( $s['ui_styles']['animations'] );
		if ( $animations ) {
			$css .= '  --tracksies-transition-fast: 0.15s ease;' . "\n";
			$css .= '  --tracksies-transition-normal: 0.25s ease;' . "\n";
			$css .= '  --tracksies-transition-slow: 0.4s ease;' . "\n";
			$css .= '  --tracksies-hover-lift: translateY(-2px);' . "\n";
			$css .= '  --tracksies-hover-scale: scale(1.02);' . "\n";
		} else {
			$css .= '  --tracksies-transition-fast: 0s;' . "\n";
			$css .= '  --tracksies-transition-normal: 0s;' . "\n";
			$css .= '  --tracksies-transition-slow: 0s;' . "\n";
			$css .= '  --tracksies-hover-lift: none;' . "\n";
			$css .= '  --tracksies-hover-scale: none;' . "\n";
		}

		$css .= '}' . "\n";

		return $css;
	}

	/**
	 * Get CSS variables string for the packing dashboard.
	 *
	 * @return string CSS custom properties.
	 */
	public function get_dashboard_css_variables() {
		$s = $this->get_settings();

		$css = ':root {' . "\n";

		// Dashboard colors.
		$css .= '  --packsie-primary: ' . $s['dashboard']['primary'] . ';' . "\n";
		$css .= '  --packsie-success: ' . $s['dashboard']['success'] . ';' . "\n";
		$css .= '  --packsie-warning: ' . $s['dashboard']['warning'] . ';' . "\n";
		$css .= '  --packsie-danger: ' . $s['dashboard']['danger'] . ';' . "\n";
		$css .= '  --packsie-info: ' . $s['dashboard']['info'] . ';' . "\n";
		$css .= '  --packsie-packed: ' . ( $s['dashboard']['packed'] ?? '#9b59b6' ) . ';' . "\n";
		$css .= '  --packsie-dark: ' . $s['dashboard']['dark'] . ';' . "\n";
		$css .= '  --packsie-light: ' . $s['dashboard']['light'] . ';' . "\n";
		$css .= '  --packsie-border: ' . $s['dashboard']['border'] . ';' . "\n";
		$css .= '  --packsie-card-bg: ' . $s['dashboard']['card_bg'] . ';' . "\n";
		$css .= '  --packsie-body-bg: ' . $s['dashboard']['body_bg'] . ';' . "\n";

		// Priority colors.
		$css .= '  --priority-urgent: ' . $s['priority']['urgent'] . ';' . "\n";
		$css .= '  --priority-high: ' . $s['priority']['high'] . ';' . "\n";
		$css .= '  --priority-normal: ' . $s['priority']['normal'] . ';' . "\n";
		$css .= '  --priority-low: ' . $s['priority']['low'] . ';' . "\n";

		// Status colors.
		$css .= '  --status-processing: ' . $s['status']['processing'] . ';' . "\n";
		$css .= '  --status-packed: ' . $s['status']['packed'] . ';' . "\n";
		$css .= '  --status-shipped: ' . $s['status']['shipped'] . ';' . "\n";

		$css .= '}' . "\n";

		return $css;
	}

	/**
	 * Get inline styles for email compatibility.
	 * Email clients don't support CSS variables, so we need inline styles.
	 *
	 * @return array Associative array of style properties.
	 */
	public function get_inline_styles() {
		$s = $this->get_settings();

		return array(
			// Email fonts (web-safe).
			'font_heading'       => $s['fonts']['heading'],
			'font_body'          => $s['fonts']['body'],
			// PDF fonts.
			'font_pdf_heading'   => $s['fonts']['pdf_heading'] ?? $s['fonts']['heading'],
			'font_pdf_body'      => $s['fonts']['pdf_body'] ?? $s['fonts']['body'],
			'font_mono'          => $s['fonts']['mono'],
			'font_size'          => $s['font_sizes']['base'] . 'px',
			'color'              => $s['colours']['text'],
			'background'         => $s['colours']['background'],
			'surface'            => $s['colours']['surface'],
			'primary'            => $s['colours']['primary'],
			'secondary'          => $s['colours']['secondary'],
			'accent'             => $s['colours']['accent'],
			'stars'              => $s['colours']['stars'] ?? '#f5a623',
			'rating_bar_bg'      => $s['colours']['rating_bar_bg'] ?? '#e0e0e0',
			'text_light'         => $s['colours']['text_light'],
			'header_bg'          => $s['colours']['header_bg'],
			'header_text'        => $s['colours']['header_text'],
			'footer_bg'          => $s['colours']['footer_bg'],
			'footer_text'        => $s['colours']['footer_text'],
			'border'             => $s['colours']['border'],
			'success'            => $s['colours']['success'],
			'warning'            => $s['colours']['warning'],
			'error'              => $s['colours']['error'],
			'chart_1'            => $s['colours']['chart_1'] ?? '#7EB77F',
			'chart_2'            => $s['colours']['chart_2'] ?? '#3E7CB1',
			'chart_3'            => $s['colours']['chart_3'] ?? '#F4AF30',
			'chart_4'            => $s['colours']['chart_4'] ?? '#BB528A',
			'chart_5'            => $s['colours']['chart_5'] ?? '#E7722F',
			'chart_6'            => $s['colours']['chart_6'] ?? '#2AA9A9',
			'chart_7'            => $s['colours']['chart_7'] ?? '#deb6d8',
			'chart_8'            => $s['colours']['chart_8'] ?? '#E34D4E',
			'chart_9'            => $s['colours']['chart_9'] ?? '#332927',
			'table_border'       => $s['colours']['table_border'],
			'table_header_bg'    => $s['colours']['table_header_bg'],
			'table_row_alt'      => $s['colours']['table_row_alt'],
			'rating_star'        => $s['colours']['stars'] ?? $s['rating']['star_color'] ?: '#FFB800',
			'rating_star_empty'  => $s['colours']['rating_bar_bg'] ?? $s['rating']['star_empty_color'] ?: '#E0E0E0',
			'rating_text'        => $s['rating']['text_color'] ?: $s['colours']['text'],
			'rating_font_size'   => $s['rating']['font_size'] . 'px',
			'rating_star_size'   => $s['rating']['star_size'] . 'px',
			// Perkie colours.
			'perkie_accent'      => $s['colours']['perkie_accent'] ?? '#E7722F',
			'perkie_tier_bronze' => $s['colours']['perkie_tier_bronze'] ?? '#b87333',
			'perkie_tier_silver' => $s['colours']['perkie_tier_silver'] ?? '#a0aec0',
			'perkie_tier_gold'   => $s['colours']['perkie_tier_gold'] ?? '#d69e2e',
			'perkie_tier_vip'    => $s['colours']['perkie_tier_vip'] ?? '#E7722F',
			// Border radius values.
			'radius_small'       => $this->get_border_radius( 'small' ),
			'radius_medium'      => $this->get_border_radius( 'medium' ),
			'radius_large'       => $this->get_border_radius( 'large' ),
			'radius_pill'        => $this->get_border_radius( 'pill' ),
			// UI effects.
			'shadows'            => $s['ui_styles']['shadows'] ?? 'none',
			'animations'         => ! empty( $s['ui_styles']['animations'] ),
		);
	}

	/**
	 * Get border radius value for a given size.
	 *
	 * @param string $size Size key (small, medium, large, pill).
	 * @return string CSS border radius value.
	 */
	private function get_border_radius( $size ) {
		$s = $this->get_settings();
		$radius = $s['ui_styles']['border_radius'] ?? 'medium';

		$radius_values = array(
			'none'    => array( 'small' => '0',    'medium' => '0',    'large' => '0',    'pill' => '0' ),
			'subtle'  => array( 'small' => '2px',  'medium' => '4px',  'large' => '6px',  'pill' => '9999px' ),
			'medium'  => array( 'small' => '4px',  'medium' => '8px',  'large' => '12px', 'pill' => '9999px' ),
			'rounded' => array( 'small' => '8px',  'medium' => '16px', 'large' => '24px', 'pill' => '9999px' ),
		);

		$r = $radius_values[ $radius ] ?? $radius_values['medium'];
		return $r[ $size ] ?? $r['medium'];
	}

	/**
	 * Get rating display settings.
	 *
	 * @return array Rating display configuration.
	 */
	public function get_rating_settings() {
		$s = $this->get_settings();

		return array(
			// Prefer colours[stars] from designer, fallback to rating settings.
			'star_color'       => $s['colours']['stars'] ?? $s['rating']['star_color'] ?: '#FFB800',
			'star_empty_color' => $s['colours']['rating_bar_bg'] ?? $s['rating']['star_empty_color'] ?: '#E0E0E0',
			'text_color'       => $s['rating']['text_color'] ?: $s['colours']['text'],
			'font_size'        => $s['rating']['font_size'],
			'star_size'        => $s['rating']['star_size'],
			'show_count'       => $s['rating']['show_count'],
			'count_format'     => $s['rating']['count_format'],
			'use_fontawesome'  => $s['rating']['use_fontawesome'] ?? true,
		);
	}

	/**
	 * Get reviews page settings.
	 *
	 * @return array Reviews page configuration.
	 */
	public function get_reviews_page_settings() {
		$s = $this->get_settings();

		return array(
			'title'          => $s['reviews_page']['title'] ?? '',
			'intro'          => $s['reviews_page']['intro'] ?? '',
			'show_sources'   => $s['reviews_page']['show_sources'] ?? true,
			'columns'        => $s['reviews_page']['columns'] ?? 2,
			'columns_tablet' => $s['reviews_page']['columns_tablet'] ?? 2,
			'columns_mobile' => $s['reviews_page']['columns_mobile'] ?? 1,
		);
	}

	/**
	 * Get icon class for a specific icon type.
	 *
	 * @param string $icon Icon type (star_full, star_half, star_empty, thumbs_up, thumbs_down, verified, quote).
	 * @return string FontAwesome class string.
	 */
	public function get_icon_class( $icon ) {
		$s = $this->get_settings();
		$icons = $s['icons'] ?? array();

		$defaults = array(
			'star_full'    => 'fa-solid fa-star',
			'star_half'    => 'fa-solid fa-star-half-stroke',
			'star_empty'   => 'fa-regular fa-star',
			'thumbs_up'    => 'fa-solid fa-thumbs-up',
			'thumbs_down'  => 'fa-solid fa-thumbs-down',
			'verified'     => 'fa-solid fa-circle-check',
			'quote'        => 'fa-solid fa-quote-left',
		);

		return $icons[ $icon ] ?? $defaults[ $icon ] ?? '';
	}

	/**
	 * Render an icon.
	 *
	 * @param string $icon  Icon type.
	 * @param array  $args  Additional arguments (color, size, class).
	 * @return string HTML for icon.
	 */
	public function render_icon( $icon, $args = array() ) {
		$args = wp_parse_args( $args, array(
			'color' => '',
			'size'  => '',
			'class' => '',
		) );

		$icon_class = $this->get_icon_class( $icon );
		if ( empty( $icon_class ) ) {
			return '';
		}

		$style_parts = array();
		if ( ! empty( $args['color'] ) ) {
			$style_parts[] = 'color: ' . esc_attr( $args['color'] );
		}
		if ( ! empty( $args['size'] ) ) {
			$style_parts[] = 'font-size: ' . esc_attr( $args['size'] ) . 'px';
		}

		$style = ! empty( $style_parts ) ? ' style="' . implode( '; ', $style_parts ) . ';"' : '';
		$extra_class = ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : '';

		return '<i class="' . esc_attr( $icon_class ) . $extra_class . '"' . $style . ' aria-hidden="true"></i>';
	}

	/**
	 * Enqueue FontAwesome locally (bundled for WordPress.org compliance).
	 *
	 * Checks common handle names used by themes and builders (Bricks, Elementor,
	 * Divi, Astra, etc.) so we never double-load FontAwesome.
	 */
	public function enqueue_fontawesome() {
		// Common FontAwesome handles registered by themes / builders.
		$known_handles = array(
			'font-awesome',
			'fontawesome',
			'font-awesome-5',
			'font-awesome-6',
			'bricks-font-awesome-6',
			'bricks-font-awesome-6-brands',
			'elementor-icons-fa-solid',
			'elementor-icons-fa-brands',
			'elementor-icons-fa-regular',
		);

		foreach ( $known_handles as $handle ) {
			if ( wp_style_is( $handle, 'enqueued' ) || wp_style_is( $handle, 'registered' ) ) {
				return; // FontAwesome already provided by theme/builder.
			}
		}

		// Use bundled FontAwesome from whichever plugin is active.
		if ( defined( 'TRUSTIE_PLUGIN_URL' ) ) {
			$url = TRUSTIE_PLUGIN_URL . 'assets/css/fontawesome/all.min.css';
		} elseif ( defined( 'TRACKSIES_HQ_PLUGIN_URL' ) ) {
			$url = TRACKSIES_HQ_PLUGIN_URL . 'assets/css/fontawesome/all.min.css';
		} elseif ( defined( 'TRACKSIES_PIPESIE_PLUGIN_URL' ) ) {
			$url = TRACKSIES_PIPESIE_PLUGIN_URL . 'assets/css/fontawesome/all.min.css';
		} else {
			$url = '';
		}

		if ( $url ) {
			wp_enqueue_style( 'font-awesome', $url, array(), '6.5.1' );
		}
	}

	/**
	 * Render a star rating display.
	 *
	 * @param float $rating       Rating value (0-5).
	 * @param int   $count        Number of reviews (optional).
	 * @param array $args         Additional arguments.
	 * @return string HTML for star rating.
	 */
	public function render_rating( $rating, $count = 0, $args = array() ) {
		$settings = $this->get_rating_settings();

		$args = wp_parse_args( $args, array(
			'show_count'  => $settings['show_count'],
			'show_text'   => false,
			'schema'      => false,
			'class'       => '',
		) );

		$rating = max( 0, min( 5, floatval( $rating ) ) );
		$full_stars = floor( $rating );
		$half_star = ( $rating - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		$use_fa = $settings['use_fontawesome'] ?? true;

		$html = '<span class="tracksies-rating ' . esc_attr( $args['class'] ) . '"';

		// Add schema markup if requested.
		if ( $args['schema'] ) {
			$html .= ' itemscope itemtype="https://schema.org/AggregateRating"';
		}

		$html .= '>';

		// Stars container.
		/* translators: %s: numerical rating value */
		$html .= '<span class="tracksies-rating-stars" aria-label="' . sprintf( esc_attr__( 'Rated %s out of 5', 'trustie' ), $rating ) . '">';

		if ( $use_fa ) {
			// FontAwesome icons.
			for ( $i = 0; $i < $full_stars; $i++ ) {
				$html .= '<span class="tracksies-star tracksies-star-full">';
				$html .= $this->render_icon( 'star_full', array( 'color' => $settings['star_color'], 'size' => $settings['star_size'] ) );
				$html .= '</span>';
			}

			if ( $half_star ) {
				$html .= '<span class="tracksies-star tracksies-star-half">';
				$html .= $this->render_icon( 'star_half', array( 'color' => $settings['star_color'], 'size' => $settings['star_size'] ) );
				$html .= '</span>';
			}

			for ( $i = 0; $i < $empty_stars; $i++ ) {
				$html .= '<span class="tracksies-star tracksies-star-empty">';
				$html .= $this->render_icon( 'star_empty', array( 'color' => $settings['star_empty_color'], 'size' => $settings['star_size'] ) );
				$html .= '</span>';
			}
		} else {
			// Fallback to HTML entities.
			$star_style = sprintf(
				'color: %s; font-size: %spx;',
				esc_attr( $settings['star_color'] ),
				esc_attr( $settings['star_size'] )
			);
			$empty_style = sprintf(
				'color: %s; font-size: %spx;',
				esc_attr( $settings['star_empty_color'] ),
				esc_attr( $settings['star_size'] )
			);

			for ( $i = 0; $i < $full_stars; $i++ ) {
				$html .= '<i class="fa-solid fa-star tracksies-star tracksies-star-full" style="' . $star_style . '"></i>';
			}

			if ( $half_star ) {
				$html .= '<i class="fa-solid fa-star-half-stroke tracksies-star tracksies-star-half" style="' . $star_style . '"></i>';
			}

			for ( $i = 0; $i < $empty_stars; $i++ ) {
				$html .= '<i class="fa-regular fa-star tracksies-star tracksies-star-empty" style="' . $empty_style . '"></i>';
			}
		}

		$html .= '</span>';

		// Rating text/count.
		if ( $args['show_count'] && $count > 0 ) {
			$count_text = $this->format_review_count( $count, $settings['count_format'] );
			$html .= '<span class="tracksies-rating-count" style="color: ' . esc_attr( $settings['text_color'] ) . '; font-size: ' . esc_attr( $settings['font_size'] ) . 'px; margin-left: 5px;">';
			$html .= esc_html( $count_text );
			$html .= '</span>';
		}

		if ( $args['show_text'] ) {
			$html .= '<span class="tracksies-rating-value" style="color: ' . esc_attr( $settings['text_color'] ) . '; font-size: ' . esc_attr( $settings['font_size'] ) . 'px; margin-left: 5px;">';
			$html .= esc_html( number_format( $rating, 1 ) );
			$html .= '</span>';
		}

		// Schema data.
		if ( $args['schema'] ) {
			$html .= '<meta itemprop="ratingValue" content="' . esc_attr( $rating ) . '">';
			$html .= '<meta itemprop="bestRating" content="5">';
			if ( $count > 0 ) {
				$html .= '<meta itemprop="reviewCount" content="' . esc_attr( $count ) . '">';
			}
		}

		$html .= '</span>';

		return $html;
	}

	/**
	 * Format review count based on configured format.
	 *
	 * @param int    $count  Review count.
	 * @param string $format Format type.
	 * @return string Formatted count.
	 */
	private function format_review_count( $count, $format ) {
		switch ( $format ) {
			case 'brackets':
				return '[' . $count . ']';
			case 'parentheses':
				return '(' . $count . ')';
			case 'text':
			default:
				/* translators: %d: number of reviews */
			return sprintf( _n( '%d review', '%d reviews', $count, 'trustie' ), $count );
		}
	}

	/**
	 * Render the document header HTML.
	 *
	 * @param string $context Context: 'email' or 'pdf'.
	 * @param string $logo_variant Logo variant to use: primary, icon, dark, light.
	 * @return string HTML header.
	 */
	public function render_header( $context = 'email', $logo_variant = 'primary' ) {
		$s = $this->get_settings();

		if ( ! $s['header_enabled'] ) {
			return '';
		}

		$styles = $this->get_inline_styles();
		$header_style = $s['header_style'] ?? 'standard';

		$logo_url = $s['logos'][ $logo_variant ]['url'] ?? '';
		$logo_width = $s['logos'][ $logo_variant ]['width'] ?? 200;
		$logo_height = $s['logos'][ $logo_variant ]['height'] ?? 0;

		// For minimal style, use a smaller logo.
		if ( 'minimal' === $header_style ) {
			$logo_width = min( $logo_width, 150 );
		}

		// For PDF context, convert logo to base64 data URI.
		// DOMPDF can't reliably fetch images via URL (SSL self-referencing issues).
		$logo_src = $logo_url;
		if ( 'pdf' === $context && ! empty( $logo_url ) ) {
			$logo_src = $this->image_to_base64( $logo_url );
		}

		$logo_html = '';
		if ( ! empty( $logo_src ) ) {
			$height_style = $logo_height > 0 ? "height: {$logo_height}px;" : 'height: auto;';
			$logo_html = sprintf(
				'<img src="%s" alt="%s" style="max-width: %dpx; %s" />',
				'pdf' === $context ? esc_attr( $logo_src ) : esc_url( $logo_src ),
				esc_attr( $s['business']['name'] ),
				$logo_width,
				$height_style
			);
		}

		$alignment = $s['logo_position'] ?? 'left';
		$text_align = 'left' === $alignment ? 'left' : ( 'right' === $alignment ? 'right' : 'center' );

		ob_start();

		if ( 'minimal' === $header_style ) :
			// Minimal: No background, just logo, smaller size.
			?>
			<table width="100%" cellpadding="0" cellspacing="0" border="0">
				<tr>
					<td style="padding: 15px 20px; text-align: <?php echo esc_attr( $text_align ); ?>;">
						<?php if ( $logo_html ) : ?>
							<?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Logo HTML built with esc_url() and esc_attr(). ?>
						<?php else : ?>
							<span style="font-family: <?php echo esc_attr( $styles['font_heading'] ); ?>; font-size: 18px; color: <?php echo esc_attr( $styles['text'] ); ?>;">
								<?php echo esc_html( $s['business']['name'] ); ?>
							</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php
		elseif ( 'banner' === $header_style ) :
			// Banner: Full coloured background with logo, tagline, and additional content.
			?>
			<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo esc_attr( $styles['header_bg'] ); ?>;">
				<tr>
					<td style="padding: 25px 30px; text-align: <?php echo esc_attr( $text_align ); ?>;">
						<?php if ( $logo_html ) : ?>
							<?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Logo HTML built with esc_url() and esc_attr(). ?>
						<?php else : ?>
							<h1 style="margin: 0; color: <?php echo esc_attr( $styles['header_text'] ); ?>; font-family: <?php echo esc_attr( $styles['font_heading'] ); ?>; font-size: <?php echo esc_attr( $s['font_sizes']['heading'] ); ?>px;">
								<?php echo esc_html( $s['business']['name'] ); ?>
							</h1>
						<?php endif; ?>
						<?php if ( ! empty( $s['business']['tagline'] ) ) : ?>
							<p style="margin: 8px 0 0; color: <?php echo esc_attr( $styles['header_text'] ); ?>; font-family: <?php echo esc_attr( $styles['font_body'] ); ?>; font-size: <?php echo esc_attr( $s['font_sizes']['small'] ); ?>px; opacity: 0.9;">
								<?php echo esc_html( $s['business']['tagline'] ); ?>
							</p>
						<?php endif; ?>
						<?php if ( ! empty( $s['header_content'] ) ) : ?>
							<div style="color: <?php echo esc_attr( $styles['header_text'] ); ?>; font-family: <?php echo esc_attr( $styles['font_body'] ); ?>; margin-top: 10px;">
								<?php echo wp_kses_post( $s['header_content'] ); ?>
							</div>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php
		else :
			// Standard: Coloured background with logo only (no tagline).
			?>
			<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo esc_attr( $styles['header_bg'] ); ?>;">
				<tr>
					<td style="padding: 20px; text-align: <?php echo esc_attr( $text_align ); ?>;">
						<?php if ( $logo_html ) : ?>
							<?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Logo HTML built with esc_url() and esc_attr(). ?>
						<?php else : ?>
							<h1 style="margin: 0; color: <?php echo esc_attr( $styles['header_text'] ); ?>; font-family: <?php echo esc_attr( $styles['font_heading'] ); ?>; font-size: <?php echo esc_attr( $s['font_sizes']['heading'] ); ?>px;">
								<?php echo esc_html( $s['business']['name'] ); ?>
							</h1>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php
		endif;

		return ob_get_clean();
	}

	/**
	 * Render the document footer HTML.
	 *
	 * @param string $context         Context: 'email' or 'pdf'.
	 * @param array  $extra_content   Additional content to include.
	 * @return string HTML footer.
	 */
	public function render_footer( $context = 'email', $extra_content = array() ) {
		$s = $this->get_settings();

		if ( ! $s['footer_enabled'] ) {
			return '';
		}

		$styles = $this->get_inline_styles();

		ob_start();
		?>
		<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo esc_attr( $styles['footer_bg'] ); ?>;">
			<tr>
				<td style="padding: 20px; text-align: center; color: <?php echo esc_attr( $styles['footer_text'] ); ?>; font-family: <?php echo esc_attr( $styles['font_body'] ); ?>; font-size: <?php echo esc_attr( $s['font_sizes']['small'] ); ?>px;">
					<?php if ( ! empty( $s['footer_content'] ) ) : ?>
						<div style="margin-bottom: 15px;">
							<?php echo wp_kses_post( $s['footer_content'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $s['footer_show_social'] && $this->has_social_links() ) : ?>
						<div style="margin-bottom: 15px;">
							<?php echo $this->render_social_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_social_links() returns safe HTML with esc_url(). ?>
						</div>
					<?php endif; ?>

					<?php if ( 'detailed' === $s['footer_style'] || 'standard' === $s['footer_style'] ) : ?>
						<div>
							<?php if ( ! empty( $s['business']['name'] ) ) : ?>
								<strong><?php echo esc_html( $s['business']['name'] ); ?></strong><br />
							<?php endif; ?>
							<?php if ( ! empty( $s['business']['abn'] ) ) : ?>
								<span style="font-size: 0.9em;"><?php echo esc_html( $s['business']['abn'] ); ?></span><br />
							<?php endif; ?>
							<?php if ( ! empty( $s['business']['address'] ) ) : ?>
								<?php echo wp_kses( nl2br( esc_html( $s['business']['address'] ) ), array( 'br' => array() ) ); ?>
							<?php endif; ?>
							<?php if ( 'detailed' === $s['footer_style'] ) : ?>
								<?php if ( ! empty( $s['business']['phone'] ) ) : ?>
									<?php echo esc_html( $s['business']['phone'] ); ?><br />
								<?php endif; ?>
								<?php if ( ! empty( $s['business']['email'] ) ) : ?>
									<a href="mailto:<?php echo esc_attr( $s['business']['email'] ); ?>" style="color: <?php echo esc_attr( $styles['primary'] ); ?>;">
										<?php echo esc_html( $s['business']['email'] ); ?>
									</a><br />
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( 'email' === $context && ! empty( $extra_content['unsubscribe_url'] ) ) : ?>
						<div style="margin-top: 15px; font-size: <?php echo esc_attr( $s['font_sizes']['small'] - 2 ); ?>px;">
							<a href="<?php echo esc_url( $extra_content['unsubscribe_url'] ); ?>" style="color: <?php echo esc_attr( $styles['text_light'] ); ?>;">
								<?php esc_html_e( 'Unsubscribe from these emails', 'trustie' ); ?>
							</a>
						</div>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<?php
		return ob_get_clean();
	}

	/**
	 * Check if social links are configured.
	 *
	 * @return bool
	 */
	private function has_social_links() {
		$s = $this->get_settings();
		$social = $s['social'] ?? array();
		foreach ( $social as $value ) {
			if ( ! empty( $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Render social media links.
	 *
	 * @return string HTML for social links.
	 */
	private function render_social_links() {
		$s = $this->get_settings();
		$styles = $this->get_inline_styles();
		$links = array();

		$social_networks = array(
			'facebook'  => array( 'handle' => $s['social']['facebook'] ?? '', 'label' => 'Facebook', 'base_url' => 'https://facebook.com/' ),
			'instagram' => array( 'handle' => $s['social']['instagram'] ?? '', 'label' => 'Instagram', 'base_url' => 'https://instagram.com/' ),
			'twitter'   => array( 'handle' => $s['social']['twitter'] ?? '', 'label' => 'Twitter/X', 'base_url' => 'https://twitter.com/' ),
			'linkedin'  => array( 'handle' => $s['social']['linkedin'] ?? '', 'label' => 'LinkedIn', 'base_url' => 'https://linkedin.com/company/' ),
			'tiktok'    => array( 'handle' => $s['social']['tiktok'] ?? '', 'label' => 'TikTok', 'base_url' => 'https://tiktok.com/@' ),
			'youtube'   => array( 'handle' => $s['social']['youtube'] ?? '', 'label' => 'YouTube', 'base_url' => 'https://youtube.com/' ),
		);

		foreach ( $social_networks as $network => $data ) {
			if ( ! empty( $data['handle'] ) ) {
				// Support both handles and full URLs.
				$handle = $data['handle'];
				if ( filter_var( $handle, FILTER_VALIDATE_URL ) ) {
					$url = $handle;
				} else {
					// Remove @ prefix if present.
					$handle = ltrim( $handle, '@' );
					$url = $data['base_url'] . $handle;
				}

				$links[] = sprintf(
					'<a href="%s" style="color: %s; text-decoration: none; margin: 0 5px;">%s</a>',
					esc_url( $url ),
					esc_attr( $styles['primary'] ),
					esc_html( $data['label'] )
				);
			}
		}

		return implode( ' | ', $links );
	}

	/**
	 * Get paper dimensions in mm.
	 *
	 * @return array Width and height.
	 */
	public function get_paper_dimensions() {
		$s = $this->get_settings();

		$sizes = array(
			'a4'     => array( 210, 297 ),
			'letter' => array( 216, 279 ),
		);

		$size = $sizes[ $s['paper_size'] ] ?? $sizes['a4'];

		if ( 'landscape' === $s['paper_orientation'] ) {
			$size = array( $size[1], $size[0] );
		}

		return array(
			'width'  => $size[0],
			'height' => $size[1],
		);
	}

	/**
	 * Get margin settings for PDF.
	 *
	 * @return array Margin values in mm.
	 */
	public function get_margins() {
		$s = $this->get_settings();

		return array(
			'top'    => $s['margins']['top'],
			'bottom' => $s['margins']['bottom'],
			'left'   => $s['margins']['left'],
			'right'  => $s['margins']['right'],
		);
	}

	/**
	 * Wrap content with full document structure.
	 *
	 * @param string $body_content The main body content.
	 * @param string $context      Context: 'email' or 'pdf'.
	 * @param array  $options      Additional options.
	 * @return string Complete HTML document.
	 */
	public function wrap_document( $body_content, $context = 'email', $options = array() ) {
		$this->pdf_log( 'Building ' . $context . ' document (Brand Hub loaded from: ' . basename( __FILE__ ) . ' in ' . basename( dirname( __FILE__ ) ) . ')' );
		$s = $this->get_settings();
		$styles = $this->get_inline_styles();

		$title = $options['title'] ?? $s['business']['name'];
		$logo_variant = $options['logo_variant'] ?? 'primary';
		$skip_header  = ! empty( $options['skip_header'] );
		$skip_footer  = ! empty( $options['skip_footer'] );
		$header = $skip_header ? '' : $this->render_header( $context, $logo_variant );
		$footer = $skip_footer ? '' : $this->render_footer( $context, $options );

		// For PDF and site, we can use CSS variables. For email, we use inline styles.
		$use_css_vars = in_array( $context, array( 'pdf', 'site' ), true );

		// Use appropriate font based on context.
		$pdf_font_face_css = '';
		$captured_fonts    = false;
		if ( 'site' === $context ) {
			// Site context: use captured theme fonts for accurate preview.
			$captured_fonts = $this->get_captured_theme_fonts();
			$body_font = ( $captured_fonts && ! empty( $captured_fonts['body']['family'] ) )
				? $captured_fonts['body']['family']
				: 'inherit';
		} elseif ( 'pdf' === $context ) {
			// Generate @font-face CSS for custom PDF fonts BEFORE reading the font value,
			// because get_pdf_font_face_css() updates $this->settings in memory with resolved family names.
			$pdf_font_face_css = $this->get_pdf_font_face_css();

			// Map web-safe font stacks to DOMPDF-compatible equivalents in memory.
			$raw_body    = $this->settings['fonts']['pdf_body'] ?? $styles['font_pdf_body'];
			$raw_heading = $this->settings['fonts']['pdf_heading'] ?? $styles['font_pdf_heading'];
			$this->settings['fonts']['pdf_body']    = $this->map_font_for_dompdf( $raw_body );
			$this->settings['fonts']['pdf_heading'] = $this->map_font_for_dompdf( $raw_heading );

			$body_font = $this->settings['fonts']['pdf_body'];
			$this->pdf_log( 'PDF body font: "' . $body_font . '"' );
			$this->pdf_log( 'PDF heading font: "' . $this->settings['fonts']['pdf_heading'] . '"' );
		} else {
			$body_font = $styles['font_body'];
		}

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title><?php echo esc_html( $title ); ?></title>
			<?php
			// Font Awesome — inline local bundled CSS for PDFs and site docs (DOMPDF
			// has no external CSS support; standalone HTML docs need self-contained
			// styling). Skip for emails: Gmail/Outlook strip <style> blocks anyway,
			// @font-face is unreliable across email clients, and the FA dump is
			// ~80KB which inflates every email past Gravity SMTP's 64KB log column
			// and bloats deliverability for zero rendered benefit.
			$fa_path    = '';
			$fa_url_base = '';
			if ( 'email' !== $context ) {
				if ( defined( 'TRUSTIE_PLUGIN_DIR' ) ) {
					$fa_path     = TRUSTIE_PLUGIN_DIR . 'assets/css/fontawesome/all.min.css';
					$fa_url_base = TRUSTIE_PLUGIN_URL . 'assets/css/webfonts/';
				} elseif ( defined( 'TRACKSIES_HQ_PLUGIN_DIR' ) ) {
					$fa_path     = TRACKSIES_HQ_PLUGIN_DIR . 'assets/css/fontawesome/all.min.css';
					$fa_url_base = TRACKSIES_HQ_PLUGIN_URL . 'assets/css/webfonts/';
				} elseif ( defined( 'TRACKSIES_PIPESIE_PLUGIN_DIR' ) ) {
					$fa_path     = TRACKSIES_PIPESIE_PLUGIN_DIR . 'assets/css/fontawesome/all.min.css';
					$fa_url_base = TRACKSIES_PIPESIE_PLUGIN_URL . 'assets/css/webfonts/';
				}
			}
			if ( $fa_path && file_exists( $fa_path ) ) :
				$fa_filesystem = self::get_doc_filesystem();
				$fa_css = $fa_filesystem ? $fa_filesystem->get_contents( $fa_path ) : false;
				if ( $fa_css ) :
					// Rewrite relative webfont URLs to absolute. Regex (not str_replace)
					// because the FA CSS file format varies across versions — builds emit
					// `url(../webfonts/...)`, `url( ../webfonts/...)`, `url("../webfonts/...")`,
					// or `url('../webfonts/...')`. The literal-string version only caught
					// the unquoted unspaced form and missed the rest, leaving relative URLs
					// that browsers resolve against the page URL — which 404s in Designer
					// preview iframes whose base is wp-admin/admin-ajax.php.
					$fa_css = preg_replace( '#url\(\s*[\'"]?\.\./webfonts/#', 'url(' . $fa_url_base, $fa_css );
			?>
			<style id="fontawesome-inline"><?php echo wp_kses( $fa_css, array() ); ?></style>
			<?php
				endif;
			endif;
			// Theme font @font-face CSS is already inlined in the <style> block below
			// via $captured_fonts['font_face_css'] — no external <link> tags needed.
			?>
			<?php if ( $use_css_vars ) : ?>
				<style>
					<?php
					// Always output @font-face CSS — uses absolute filesystem paths which
					// work with DOMPDF's loadHtml() when paths are within chroot.
					if ( ! empty( $pdf_font_face_css ) ) {
						echo wp_kses( $pdf_font_face_css, array() ) . "\n";
					}
					// Inline @font-face CSS captured from theme (site previews only).
					if ( 'site' === $context && $captured_fonts && ! empty( $captured_fonts['font_face_css'] ) ) {
						echo wp_kses( $captured_fonts['font_face_css'], array() ) . "\n";
					}
					// Block theme global styles (WordPress 5.9+ — includes @font-face from theme.json).
					if ( 'site' === $context && function_exists( 'wp_get_global_stylesheet' ) ) {
						echo wp_kses( wp_get_global_stylesheet( array( 'variables', 'presets' ) ), array() ) . "\n";
					}
					// Skip CSS variables for PDF — DOMPDF doesn't support var().
					if ( 'pdf' !== $context ) {
						echo wp_kses( $this->get_css_variables(), array() );
					}
					echo wp_kses( $this->get_base_styles( $context ), array() );
					?>
				</style>
			<?php endif; ?>
		</head>
		<?php
		// For site context, let CSS variables handle styling. For email/PDF, use inline styles.
		if ( 'site' === $context ) :
		?>
		<body style="margin: 0; padding: 0;">
		<?php elseif ( 'pdf' === $context ) : ?>
		<body style="margin: 0; padding: 0; background-color: #ffffff; font-family: <?php echo wp_kses( $body_font, array() ); ?>; font-size: <?php echo esc_attr( $styles['font_size'] ); ?>; color: <?php echo esc_attr( $styles['color'] ); ?>;">
		<?php else : ?>
		<body style="margin: 0; padding: 0; background-color: <?php echo esc_attr( $styles['background'] ); ?>; font-family: <?php echo esc_attr( $body_font ); ?>; font-size: <?php echo esc_attr( $styles['font_size'] ); ?>; color: <?php echo esc_attr( $styles['color'] ); ?>;">
		<?php endif; ?>
			<?php if ( 'email' === $context ) : ?>
				<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Header HTML from render_header(). ?>
				<div style="padding: 30px;">
					<?php echo $body_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Body content from caller. ?>
				</div>
				<?php echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Footer HTML from render_footer(). ?>
			<?php elseif ( 'site' === $context ) : ?>
				<!-- Site/frontend preview - no header/footer -->
				<div class="site-preview" style="padding: 20px;">
					<?php echo $body_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Body content from caller. ?>
				</div>
			<?php else : ?>
				<!-- PDF layout -->
				<div class="document-container">
					<?php if ( ! $skip_header ) : ?>
						<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Header HTML from render_header(). ?>
					<?php endif; ?>
					<div class="document-body" style="padding: 20px;">
						<?php echo $body_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Body content from caller. ?>
					</div>
					<?php if ( ! $skip_footer ) : ?>
						<?php echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Footer HTML from render_footer(). ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get base styles for document context.
	 *
	 * @param string $context Context (site, pdf, email).
	 * @return string CSS styles.
	 */
	private function get_base_styles( $context ) {
		// Site context - preview styles for Designer.
		if ( 'site' === $context ) {
			return '
				* { box-sizing: border-box; }
				body {
					font-family: var(--tracksies-font-body, system-ui, -apple-system, sans-serif);
					font-size: var(--tracksies-font-size-base, 16px);
					line-height: 1.5;
					color: var(--tracksies-color-text, #1f2937);
					background: var(--tracksies-color-background, #ffffff);
				}
				/* Preview card styling */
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
				.preview-card p {
					margin: 0;
					color: var(--tracksies-color-text-light, #6b7280);
				}
				/* Stars */
				.preview-stars {
					color: var(--tracksies-rating-star-color, #f59e0b);
					font-size: var(--tracksies-rating-star-size, 18px);
				}
				.preview-stars .empty,
				.preview-stars .fa-star-half-stroke {
					color: var(--tracksies-rating-star-empty, #e5e7eb);
				}
				.preview-stars .fa-star-half-stroke {
					color: var(--tracksies-rating-star-color, #f59e0b);
				}
				/* Buttons */
				.preview-btn {
					display: inline-block;
					padding: 10px 20px;
					background: var(--tracksies-color-primary, #3b82f6);
					color: #fff;
					border-radius: var(--tracksies-radius-small, 6px);
					text-decoration: none;
					font-weight: 500;
				}
				.preview-btn:hover { opacity: 0.9; }
				/* Avatar */
				.preview-avatar {
					width: 48px;
					height: 48px;
					border-radius: 50%;
					background: var(--tracksies-color-primary, #3b82f6);
					color: #fff;
					display: flex;
					align-items: center;
					justify-content: center;
					font-weight: 600;
					font-size: 18px;
					overflow: hidden;
				}
				.preview-avatar img {
					width: 100%;
					height: 100%;
					object-fit: cover;
				}
				/* Review/testimonial */
				.reviewer-name {
					font-weight: 600;
					color: var(--tracksies-color-text, #1f2937);
				}
				.reviewer-badge {
					font-size: 13px;
					color: var(--tracksies-color-text-light, #6b7280);
				}
				.review-meta {
					font-size: 12px;
					color: var(--tracksies-color-text-light, #6b7280);
				}
				.preview-empty {
					text-align: center;
					padding: 40px 20px;
					color: var(--tracksies-color-text-light, #6b7280);
				}
			';
		}

		if ( 'pdf' !== $context ) {
			return '';
		}

		// DOMPDF does NOT support CSS custom properties (var()).
		// All PDF styles must use actual values, not var() references.
		$s      = $this->get_settings();
		$styles = $this->get_inline_styles();

		// Font-family values may contain single quotes (e.g. "'Aglet', sans-serif").
		// esc_attr() converts quotes to &#039; which breaks CSS — use wp_strip_all_tags() instead
		// since these go into a <style> block, not an HTML attribute.
		$pdf_body    = wp_strip_all_tags( $s['fonts']['pdf_body'] ?? $styles['font_pdf_body'] );
		$pdf_heading = wp_strip_all_tags( $s['fonts']['pdf_heading'] ?? $styles['font_pdf_heading'] );
		$pdf_mono    = wp_strip_all_tags( $this->map_font_for_dompdf( $s['fonts']['mono'] ) );
		$pdf_base_px = absint( $s['font_sizes']['pdf_base'] ?? 12 );
		$pdf_scale   = $pdf_base_px / 12;
		$font_base   = esc_attr( $pdf_base_px . 'px' );
		$font_heading = esc_attr( round( 20 * $pdf_scale ) . 'px' );
		$font_large  = esc_attr( round( 16 * $pdf_scale ) . 'px' );
		$font_h3     = esc_attr( round( 14 * $pdf_scale ) . 'px' );
		$c_text      = esc_attr( $s['colours']['text'] );
		$c_text_lt   = esc_attr( $s['colours']['text_light'] );
		$c_primary   = esc_attr( $s['colours']['primary'] );
		$c_secondary = esc_attr( $s['colours']['secondary'] );
		$c_accent    = esc_attr( $s['colours']['accent'] ?? $c_primary );
		$c_bg        = esc_attr( $s['colours']['background'] );
		$c_surface   = esc_attr( $s['colours']['surface'] );
		$c_border    = esc_attr( $s['colours']['border'] );
		$c_success   = esc_attr( $s['colours']['success'] );
		$c_warning   = esc_attr( $s['colours']['warning'] );
		$c_error     = esc_attr( $s['colours']['error'] );
		$c_tbl_bdr   = esc_attr( $s['colours']['table_border'] );
		$c_tbl_hdr   = esc_attr( $s['colours']['table_header_bg'] );
		$c_tbl_alt   = esc_attr( $s['colours']['table_row_alt'] );
		$r_sm        = esc_attr( $styles['radius_small'] );
		$r_md        = esc_attr( $styles['radius_medium'] );
		$r_lg        = esc_attr( $styles['radius_large'] );
		$r_pill      = esc_attr( $styles['radius_pill'] );

		$use_zebra = $s['colours']['use_zebra_rows'] ?? true;
		$zebra_css = $use_zebra ? "
			.zebra-table tr:nth-child(even) td {
				background-color: {$c_tbl_alt};
			}
		" : '';

		return "
			body {
				font-family: {$pdf_body};
				font-size: {$font_base};
				color: {$c_text};
				line-height: 1.6;
			}
			h1, h2, h3, h4, h5, h6 {
				font-family: {$pdf_heading};
				color: {$c_text};
				margin: 0 0 0.5em;
			}
			h1 { font-size: {$font_heading}; }
			h2 { font-size: {$font_large}; }
			h3 { font-size: {$font_h3}; }
			code, pre {
				font-family: {$pdf_mono};
			}
			a {
				color: {$c_primary};
				text-decoration: none;
			}
			/* DOMPDF does not reliably inherit font-family into tables — set explicitly. */
			table, td, tr, span, p, div, strong, em, li {
				font-family: {$pdf_body};
				color: {$c_text};
			}
			table {
				width: 100%;
				border-collapse: collapse;
			}
			th, td {
				padding: 8px 12px;
				text-align: left;
				border-bottom: 1px solid {$c_tbl_bdr};
			}
			/* Table headers use heading font (Product, Quantity, Price columns). */
			th {
				font-family: {$pdf_heading};
				background-color: {$c_tbl_hdr};
				color: {$c_text};
				font-weight: 600;
			}
			/* Document titles (INVOICE, PACKING SLIP, etc.) use heading font. */
			.doc-title {
				font-family: {$pdf_heading};
			}
			.document-container {
				max-width: 100%;
			}
			.text-primary { color: {$c_primary}; }
			.text-secondary { color: {$c_secondary}; }
			.text-accent { color: {$c_accent}; }
			.text-light { color: {$c_text_lt}; }
			.text-success { color: {$c_success}; }
			.text-warning { color: {$c_warning}; }
			.text-error { color: {$c_error}; }
			.bg-primary { background-color: {$c_primary}; }
			.bg-secondary { background-color: {$c_secondary}; }
			.bg-surface { background-color: {$c_surface}; }
			/* Border radius utilities */
			.rounded-sm { border-radius: {$r_sm}; }
			.rounded { border-radius: {$r_md}; }
			.rounded-lg { border-radius: {$r_lg}; }
			.rounded-pill { border-radius: {$r_pill}; }
			/* Button styles */
			.btn {
				display: inline-block;
				padding: 10px 20px;
				text-decoration: none;
				border-radius: {$r_sm};
				font-weight: 500;
			}
			.btn-primary {
				background-color: {$c_primary};
				color: #ffffff;
			}
			.btn-secondary {
				background-color: {$c_secondary};
				color: #ffffff;
			}
			/* Card/box styles */
			.card {
				background: {$c_bg};
				border: 1px solid {$c_border};
				border-radius: {$r_md};
				padding: 20px;
			}
		" . $zebra_css;
	}

	/**
	 * Detect colors from active theme and page builders.
	 *
	 * Pulls colors from:
	 * - WordPress Customizer (theme colors)
	 * - Elementor Global Colors
	 * - Bricks Builder Global Colors
	 * - Divi Builder Colors
	 * - Kadence Theme Colors
	 * - GeneratePress Colors
	 * - Astra Theme Colors
	 *
	 * @return array Array of detected color groups.
	 */
	public function detect_theme_colors() {
		$colors = array();

		// WordPress Customizer / Theme colors.
		$customizer_colors = $this->get_customizer_colors();
		if ( ! empty( $customizer_colors ) ) {
			$colors['customizer'] = array(
				'label'  => __( 'Theme Customizer', 'trustie' ),
				'colors' => $customizer_colors,
			);
		}

		// Elementor Global Colors.
		$elementor_colors = $this->get_elementor_colors();
		if ( ! empty( $elementor_colors ) ) {
			$colors['elementor'] = array(
				'label'  => __( 'Elementor', 'trustie' ),
				'colors' => $elementor_colors,
			);
		}

		// Bricks Builder Colors.
		$bricks_colors = $this->get_bricks_colors();
		if ( ! empty( $bricks_colors ) ) {
			$colors['bricks'] = array(
				'label'  => __( 'Bricks Builder', 'trustie' ),
				'colors' => $bricks_colors,
			);
		}

		// Divi Builder Colors.
		$divi_colors = $this->get_divi_colors();
		if ( ! empty( $divi_colors ) ) {
			$colors['divi'] = array(
				'label'  => __( 'Divi', 'trustie' ),
				'colors' => $divi_colors,
			);
		}

		// Kadence Theme Colors.
		$kadence_colors = $this->get_kadence_colors();
		if ( ! empty( $kadence_colors ) ) {
			$colors['kadence'] = array(
				'label'  => __( 'Kadence Theme', 'trustie' ),
				'colors' => $kadence_colors,
			);
		}

		// GeneratePress Colors.
		$generatepress_colors = $this->get_generatepress_colors();
		if ( ! empty( $generatepress_colors ) ) {
			$colors['generatepress'] = array(
				'label'  => __( 'GeneratePress', 'trustie' ),
				'colors' => $generatepress_colors,
			);
		}

		// Astra Theme Colors.
		$astra_colors = $this->get_astra_colors();
		if ( ! empty( $astra_colors ) ) {
			$colors['astra'] = array(
				'label'  => __( 'Astra Theme', 'trustie' ),
				'colors' => $astra_colors,
			);
		}

		// Oxygen Builder Colors.
		$oxygen_colors = $this->get_oxygen_colors();
		if ( ! empty( $oxygen_colors ) ) {
			$colors['oxygen'] = array(
				'label'  => __( 'Oxygen Builder', 'trustie' ),
				'colors' => $oxygen_colors,
			);
		}

		/**
		 * Filter detected theme colors.
		 *
		 * @param array $colors Detected colors grouped by source.
		 */
		return apply_filters( 'tracksies_detected_theme_colors', $colors );
	}

	/**
	 * Get colors from WordPress Customizer.
	 *
	 * @return array Colors array.
	 */
	private function get_customizer_colors() {
		$colors = array();

		// Background color.
		$bg_color = get_background_color();
		if ( $bg_color ) {
			$colors['background'] = array(
				'label' => __( 'Background', 'trustie' ),
				'value' => '#' . ltrim( $bg_color, '#' ),
			);
		}

		// Common theme mod color keys.
		$color_keys = array(
			'primary_color'        => __( 'Primary', 'trustie' ),
			'secondary_color'      => __( 'Secondary', 'trustie' ),
			'accent_color'         => __( 'Accent', 'trustie' ),
			'link_color'           => __( 'Links', 'trustie' ),
			'text_color'           => __( 'Text', 'trustie' ),
			'header_textcolor'     => __( 'Header Text', 'trustie' ),
			'header_background'    => __( 'Header Background', 'trustie' ),
			'footer_background'    => __( 'Footer Background', 'trustie' ),
			'button_color'         => __( 'Buttons', 'trustie' ),
			'button_hover_color'   => __( 'Button Hover', 'trustie' ),
		);

		foreach ( $color_keys as $key => $label ) {
			$value = get_theme_mod( $key );
			if ( $value && $this->is_valid_color( $value ) ) {
				$colors[ $key ] = array(
					'label' => $label,
					'value' => $this->normalize_color( $value ),
				);
			}
		}

		return $colors;
	}

	/**
	 * Get Elementor Global Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_elementor_colors() {
		$colors = array();

		if ( ! did_action( 'elementor/loaded' ) ) {
			return $colors;
		}

		// Get Elementor Kit settings.
		$kit_id = get_option( 'elementor_active_kit' );
		if ( ! $kit_id ) {
			return $colors;
		}

		$kit_settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( empty( $kit_settings ) ) {
			return $colors;
		}

		// System colors.
		if ( ! empty( $kit_settings['system_colors'] ) ) {
			foreach ( $kit_settings['system_colors'] as $color ) {
				if ( ! empty( $color['color'] ) && ! empty( $color['title'] ) ) {
					$key = sanitize_title( $color['title'] );
					$colors[ $key ] = array(
						'label' => $color['title'],
						'value' => $color['color'],
					);
				}
			}
		}

		// Custom colors.
		if ( ! empty( $kit_settings['custom_colors'] ) ) {
			foreach ( $kit_settings['custom_colors'] as $color ) {
				if ( ! empty( $color['color'] ) && ! empty( $color['title'] ) ) {
					$key = sanitize_title( $color['title'] );
					$colors[ $key ] = array(
						'label' => $color['title'],
						'value' => $color['color'],
					);
				}
			}
		}

		return $colors;
	}

	/**
	 * Get Bricks Builder Global Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_bricks_colors() {
		$colors = array();

		if ( ! defined( 'BRICKS_VERSION' ) ) {
			return $colors;
		}

		// Check multiple possible locations for Bricks colors.

		// 1. Global settings (older versions).
		$global_settings = get_option( 'bricks_global_settings', array() );
		if ( ! empty( $global_settings['colors'] ) && is_array( $global_settings['colors'] ) ) {
			foreach ( $global_settings['colors'] as $color ) {
				$this->add_bricks_color( $colors, $color );
			}
		}

		// 2. Color palettes option (plural — Bricks 1.x).
		$color_palettes = get_option( 'bricks_color_palettes', array() );
		if ( ! empty( $color_palettes ) && is_array( $color_palettes ) ) {
			foreach ( $color_palettes as $palette ) {
				if ( ! empty( $palette['colors'] ) && is_array( $palette['colors'] ) ) {
					foreach ( $palette['colors'] as $color ) {
						$this->add_bricks_color( $colors, $color );
					}
				}
				// Also check if palette itself is a color.
				$this->add_bricks_color( $colors, $palette );
			}
		}

		// 2b. Color palette option (singular — Bricks 2.x).
		$color_palette = get_option( 'bricks_color_palette', array() );
		if ( ! empty( $color_palette ) && is_array( $color_palette ) ) {
			foreach ( $color_palette as $color ) {
				if ( is_array( $color ) && ! empty( $color['colors'] ) && is_array( $color['colors'] ) ) {
					// Palette group with nested colors.
					foreach ( $color['colors'] as $nested ) {
						$this->add_bricks_color( $colors, $nested );
					}
				}
				// Also try as a direct color entry.
				$this->add_bricks_color( $colors, $color );
			}
		}

		// 3. Theme styles (colors defined in theme styles).
		$theme_styles = get_option( 'bricks_theme_styles', array() );
		if ( ! empty( $theme_styles ) && is_array( $theme_styles ) ) {
			foreach ( $theme_styles as $style ) {
				// Check for color settings within theme style.
				if ( ! empty( $style['settings']['colors'] ) && is_array( $style['settings']['colors'] ) ) {
					foreach ( $style['settings']['colors'] as $color ) {
						$this->add_bricks_color( $colors, $color );
					}
				}
				// Check for typography colors.
				if ( ! empty( $style['settings']['typography']['color']['hex'] ) ) {
					$colors['typography_color'] = array(
						'label' => __( 'Typography', 'trustie' ),
						'value' => $style['settings']['typography']['color']['hex'],
					);
				}
				// Check for link colors.
				if ( ! empty( $style['settings']['link']['color']['hex'] ) ) {
					$colors['link_color'] = array(
						'label' => __( 'Links', 'trustie' ),
						'value' => $style['settings']['link']['color']['hex'],
					);
				}
			}
		}

		// 4. Global elements that might contain colors.
		$global_data = get_option( 'bricks_global_elements', array() );
		if ( ! empty( $global_data['colorPalette'] ) && is_array( $global_data['colorPalette'] ) ) {
			foreach ( $global_data['colorPalette'] as $color ) {
				$this->add_bricks_color( $colors, $color );
			}
		}

		return $colors;
	}

	/**
	 * Helper to add a Bricks color to the array.
	 *
	 * @param array $colors Colors array (by reference).
	 * @param mixed $color  Color data from Bricks.
	 */
	private function add_bricks_color( &$colors, $color ) {
		if ( ! is_array( $color ) ) {
			return;
		}

		// Try different possible key names Bricks might use.
		$value = $color['hex'] ?? $color['color'] ?? $color['value'] ?? $color['raw'] ?? null;
		$name = $color['name'] ?? $color['title'] ?? $color['label'] ?? $color['id'] ?? null;

		if ( $value && $this->is_valid_color( $value ) ) {
			$key = $name ? sanitize_title( $name ) : 'color_' . substr( md5( $value ), 0, 6 );
			$label = $name ?: $value;

			$colors[ $key ] = array(
				'label' => $label,
				'value' => $this->normalize_color( $value ),
			);
		}
	}

	/**
	 * Get Divi Builder Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_divi_colors() {
		$colors = array();

		if ( ! defined( 'ET_BUILDER_PLUGIN_VERSION' ) && ! function_exists( 'et_get_option' ) ) {
			return $colors;
		}

		// Divi default color palette (the 8 swatches in the Divi color picker).
		// Stored as a pipe-separated string in et_divi options.
		if ( function_exists( 'et_get_option' ) ) {
			$palette = et_get_option( 'divi_color_palette', '' );
			if ( ! empty( $palette ) ) {
				$palette_colors = explode( '|', $palette );
				$palette_labels = array(
					__( 'Palette 1', 'trustie' ),
					__( 'Palette 2', 'trustie' ),
					__( 'Palette 3', 'trustie' ),
					__( 'Palette 4', 'trustie' ),
					__( 'Palette 5', 'trustie' ),
					__( 'Palette 6', 'trustie' ),
					__( 'Palette 7', 'trustie' ),
					__( 'Palette 8', 'trustie' ),
				);
				foreach ( $palette_colors as $index => $hex ) {
					$hex = trim( $hex );
					if ( $hex && $this->is_valid_color( $hex ) ) {
						/* translators: %d: palette colour number */
						$label = $palette_labels[ $index ] ?? sprintf( __( 'Palette %d', 'trustie' ), $index + 1 );
						$colors[ 'palette_' . $index ] = array(
							'label' => $label,
							'value' => $this->normalize_color( $hex ),
						);
					}
				}
			}
		}

		// Divi theme setting colors.
		$color_keys = array(
			'accent_color'         => __( 'Accent', 'trustie' ),
			'primary_nav_bg'       => __( 'Primary Nav BG', 'trustie' ),
			'secondary_nav_bg'     => __( 'Secondary Nav BG', 'trustie' ),
			'menu_link'            => __( 'Menu Link', 'trustie' ),
			'footer_bg'            => __( 'Footer BG', 'trustie' ),
		);

		foreach ( $color_keys as $key => $label ) {
			$value = function_exists( 'et_get_option' ) ? et_get_option( $key ) : '';
			if ( $value && $this->is_valid_color( $value ) ) {
				$colors[ $key ] = array(
					'label' => $label,
					'value' => $this->normalize_color( $value ),
				);
			}
		}

		// Divi global colors (Divi 4.9+).
		$global_colors = get_option( 'et_global_colors', array() );
		if ( ! empty( $global_colors ) && is_array( $global_colors ) ) {
			foreach ( $global_colors as $id => $color_data ) {
				if ( ! empty( $color_data['color'] ) ) {
					/* translators: %s: colour identifier */
					$label = ! empty( $color_data['name'] ) ? $color_data['name'] : sprintf( __( 'Global %s', 'trustie' ), substr( $id, 0, 6 ) );
					$key   = 'global_' . sanitize_title( $id );
					$colors[ $key ] = array(
						'label' => $label,
						'value' => $color_data['color'],
					);
				}
			}
		}

		return $colors;
	}

	/**
	 * Get Kadence Theme Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_kadence_colors() {
		$colors = array();

		// Check if Kadence theme is active.
		$theme = wp_get_theme();
		if ( strpos( strtolower( $theme->get( 'Name' ) ), 'kadence' ) === false ) {
			return $colors;
		}

		$kadence_settings = get_option( 'theme_mods_kadence', array() );
		if ( empty( $kadence_settings ) ) {
			$kadence_settings = get_theme_mods();
		}

		// Kadence global palette.
		if ( ! empty( $kadence_settings['kadence_global_palette'] ) ) {
			$palette = $kadence_settings['kadence_global_palette'];
			if ( is_string( $palette ) ) {
				$palette = json_decode( $palette, true );
			}
			if ( ! empty( $palette['palette'] ) ) {
				$labels = array(
					__( 'Primary', 'trustie' ),
					__( 'Secondary', 'trustie' ),
					__( 'Accent', 'trustie' ),
					__( 'Highlight', 'trustie' ),
					__( 'Subtle Background', 'trustie' ),
					__( 'Subtle Text', 'trustie' ),
					__( 'Base Text', 'trustie' ),
					__( 'Contrast Text', 'trustie' ),
					__( 'Contrast Background', 'trustie' ),
				);
				foreach ( $palette['palette'] as $index => $color ) {
					if ( ! empty( $color['color'] ) ) {
						/* translators: %d: colour number */
						$label = $labels[ $index ] ?? sprintf( __( 'Color %d', 'trustie' ), $index + 1 );
						$colors[ 'palette_' . $index ] = array(
							'label' => $label,
							'value' => $color['color'],
						);
					}
				}
			}
		}

		return $colors;
	}

	/**
	 * Get GeneratePress Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_generatepress_colors() {
		$colors = array();

		// Check if GeneratePress is active.
		if ( ! function_exists( 'generate_get_option' ) ) {
			return $colors;
		}

		$gp_settings = get_option( 'generate_settings', array() );

		$color_keys = array(
			'global_colors'        => true, // Special handling for global colors array.
			'text_color'           => __( 'Text', 'trustie' ),
			'link_color'           => __( 'Links', 'trustie' ),
			'link_color_hover'     => __( 'Link Hover', 'trustie' ),
			'header_background'    => __( 'Header Background', 'trustie' ),
			'header_text_color'    => __( 'Header Text', 'trustie' ),
			'header_link_color'    => __( 'Header Link', 'trustie' ),
			'content_background'   => __( 'Content Background', 'trustie' ),
			'sidebar_widget_background' => __( 'Sidebar Background', 'trustie' ),
			'footer_background'    => __( 'Footer Background', 'trustie' ),
			'footer_text_color'    => __( 'Footer Text', 'trustie' ),
		);

		// Handle global colors (GeneratePress 3.0+).
		if ( ! empty( $gp_settings['global_colors'] ) && is_array( $gp_settings['global_colors'] ) ) {
			foreach ( $gp_settings['global_colors'] as $color ) {
				if ( ! empty( $color['color'] ) && ! empty( $color['name'] ) ) {
					$key = sanitize_title( $color['name'] );
					$colors[ $key ] = array(
						'label' => $color['name'],
						'value' => $color['color'],
					);
				}
			}
		}

		// Handle individual color settings.
		foreach ( $color_keys as $key => $label ) {
			if ( $key === 'global_colors' ) {
				continue;
			}
			$value = generate_get_option( $key );
			if ( $value && $this->is_valid_color( $value ) ) {
				$colors[ $key ] = array(
					'label' => $label,
					'value' => $this->normalize_color( $value ),
				);
			}
		}

		return $colors;
	}

	/**
	 * Get Astra Theme Colors.
	 *
	 * @return array Colors array.
	 */
	private function get_astra_colors() {
		$colors = array();

		// Check if Astra is active.
		if ( ! defined( 'ASTRA_THEME_VERSION' ) ) {
			return $colors;
		}

		// Astra Global Color Palette.
		$astra_settings = get_option( 'astra-settings', array() );

		// Global color palette.
		if ( ! empty( $astra_settings['global-color-palette']['palette'] ) ) {
			$palette = $astra_settings['global-color-palette']['palette'];
			$labels = array(
				__( 'Primary', 'trustie' ),
				__( 'Secondary', 'trustie' ),
				__( 'Text', 'trustie' ),
				__( 'Accent', 'trustie' ),
				__( 'Light', 'trustie' ),
				__( 'Border', 'trustie' ),
				__( 'Heading', 'trustie' ),
				__( 'Extra', 'trustie' ),
				__( 'Extra 2', 'trustie' ),
			);
			foreach ( $palette as $index => $color ) {
				if ( ! empty( $color ) ) {
					/* translators: %d: colour number */
						$label = $labels[ $index ] ?? sprintf( __( 'Color %d', 'trustie' ), $index + 1 );
					$colors[ 'palette_' . $index ] = array(
						'label' => $label,
						'value' => $color,
					);
				}
			}
		}

		// Individual settings.
		$color_keys = array(
			'theme-color'            => __( 'Theme Color', 'trustie' ),
			'link-color'             => __( 'Link Color', 'trustie' ),
			'link-h-color'           => __( 'Link Hover', 'trustie' ),
			'text-color'             => __( 'Text', 'trustie' ),
			'heading-base-color'     => __( 'Headings', 'trustie' ),
			'site-background-color'  => __( 'Site Background', 'trustie' ),
		);

		foreach ( $color_keys as $key => $label ) {
			if ( ! empty( $astra_settings[ $key ] ) && $this->is_valid_color( $astra_settings[ $key ] ) ) {
				$colors[ $key ] = array(
					'label' => $label,
					'value' => $this->normalize_color( $astra_settings[ $key ] ),
				);
			}
		}

		return $colors;
	}

	/**
	 * Get Oxygen Builder Global Colors.
	 *
	 * Oxygen stores its palette in the oxygen_vsb_global_colors option, which
	 * may be a JSON string or an already-decoded array. Each colour carries a
	 * 'set' id indexing into a separate 'sets' list; set ids are not
	 * contiguous, so look them up rather than treating them as offsets.
	 *
	 * @return array Colors array.
	 */
	private function get_oxygen_colors() {
		$colors = array();

		if ( ! defined( 'CT_VERSION' ) ) {
			return $colors;
		}

		$raw  = get_option( 'oxygen_vsb_global_colors' );
		$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;

		if ( empty( $data['colors'] ) || ! is_array( $data['colors'] ) ) {
			return $colors;
		}

		// Map set id => set name so palette groups can be labelled.
		$set_names = array();
		if ( ! empty( $data['sets'] ) && is_array( $data['sets'] ) ) {
			foreach ( $data['sets'] as $set ) {
				if ( isset( $set['id'] ) ) {
					$set_names[ $set['id'] ] = isset( $set['name'] ) ? (string) $set['name'] : '';
				}
			}
		}

		foreach ( $data['colors'] as $color ) {
			if ( empty( $color['value'] ) || ! $this->is_valid_color( $color['value'] ) ) {
				continue;
			}

			$name = ( isset( $color['name'] ) && '' !== $color['name'] )
				? (string) $color['name']
				: 'Color ' . ( isset( $color['id'] ) ? $color['id'] : '' );

			// Prefix non-default sets, so "Gray0" in a secondary set is distinguishable.
			$set_name = ( isset( $color['set'] ) && isset( $set_names[ $color['set'] ] ) )
				? $set_names[ $color['set'] ]
				: '';
			if ( '' !== $set_name && 'Global Colors' !== $set_name ) {
				$name = $set_name . ' — ' . $name;
			}

			$colors[] = array(
				'name'  => $name,
				'value' => $this->normalize_color( $color['value'] ),
			);
		}

		return $colors;
	}
	/**
	 * Check if a value is a valid color.
	 *
	 * @param string $value Value to check.
	 * @return bool True if valid color.
	 */
	private function is_valid_color( $value ) {
		if ( empty( $value ) || $value === 'blank' ) {
			return false;
		}

		// Hex color.
		if ( preg_match( '/^#?([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $value ) ) {
			return true;
		}

		// RGB/RGBA.
		if ( preg_match( '/^rgba?\([\d\s,\.]+\)$/', $value ) ) {
			return true;
		}

		// HSL/HSLA.
		if ( preg_match( '/^hsla?\([\d\s%,\.]+\)$/', $value ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Normalize color to hex format.
	 *
	 * @param string $value Color value.
	 * @return string Normalized hex color.
	 */
	private function normalize_color( $value ) {
		// Already hex.
		if ( preg_match( '/^#?([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $value ) ) {
			return '#' . ltrim( $value, '#' );
		}

		// RGB to hex.
		if ( preg_match( '/^rgba?\((\d+),\s*(\d+),\s*(\d+)/', $value, $matches ) ) {
			return sprintf( '#%02x%02x%02x', $matches[1], $matches[2], $matches[3] );
		}

		return $value;
	}

	/**
	 * Detect theme fonts from various sources.
	 *
	 * Checks for fonts from:
	 * - WordPress theme.json
	 * - Elementor Global Typography
	 * - Bricks Builder Typography
	 * - Divi Builder Typography
	 * - Kadence Theme Typography
	 * - GeneratePress Typography
	 * - Astra Theme Typography
	 *
	 * @return array Array of detected font groups.
	 */
	public function detect_theme_fonts() {
		$fonts = array();

		// WordPress theme.json fonts.
		$theme_json_fonts = $this->get_theme_json_fonts();
		if ( ! empty( $theme_json_fonts ) ) {
			$fonts['theme_json'] = array(
				'label' => __( 'Theme (theme.json)', 'trustie' ),
				'fonts' => $theme_json_fonts,
			);
		}

		// Elementor Global Typography.
		$elementor_fonts = $this->get_elementor_fonts();
		if ( ! empty( $elementor_fonts ) ) {
			$fonts['elementor'] = array(
				'label' => __( 'Elementor', 'trustie' ),
				'fonts' => $elementor_fonts,
			);
		}

		// Bricks Builder Typography.
		$bricks_fonts = $this->get_bricks_fonts();
		if ( ! empty( $bricks_fonts ) ) {
			$fonts['bricks'] = array(
				'label' => __( 'Bricks Builder', 'trustie' ),
				'fonts' => $bricks_fonts,
			);
		}

		// Divi Builder Typography.
		$divi_fonts = $this->get_divi_fonts();
		if ( ! empty( $divi_fonts ) ) {
			$fonts['divi'] = array(
				'label' => __( 'Divi', 'trustie' ),
				'fonts' => $divi_fonts,
			);
		}

		// Kadence Theme Typography.
		$kadence_fonts = $this->get_kadence_fonts();
		if ( ! empty( $kadence_fonts ) ) {
			$fonts['kadence'] = array(
				'label' => __( 'Kadence Theme', 'trustie' ),
				'fonts' => $kadence_fonts,
			);
		}

		// GeneratePress Typography.
		$generatepress_fonts = $this->get_generatepress_fonts();
		if ( ! empty( $generatepress_fonts ) ) {
			$fonts['generatepress'] = array(
				'label' => __( 'GeneratePress', 'trustie' ),
				'fonts' => $generatepress_fonts,
			);
		}

		// Astra Theme Typography.
		$astra_fonts = $this->get_astra_fonts();
		if ( ! empty( $astra_fonts ) ) {
			$fonts['astra'] = array(
				'label' => __( 'Astra Theme', 'trustie' ),
				'fonts' => $astra_fonts,
			);
		}

		// Oxygen Builder Typography.
		$oxygen_fonts = $this->get_oxygen_fonts();
		if ( ! empty( $oxygen_fonts ) ) {
			$fonts['oxygen'] = array(
				'label' => __( 'Oxygen Builder', 'trustie' ),
				'fonts' => $oxygen_fonts,
			);
		}

		/**
		 * Filter detected theme fonts.
		 *
		 * @param array $fonts Detected fonts grouped by source.
		 */
		return apply_filters( 'tracksies_detected_theme_fonts', $fonts );
	}

	/**
	 * Get fonts from WordPress theme.json.
	 *
	 * @return array Fonts array.
	 */
	private function get_theme_json_fonts() {
		$fonts = array();

		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return $fonts;
		}

		$settings = wp_get_global_settings();

		// Check for typography fontFamilies.
		if ( ! empty( $settings['typography']['fontFamilies']['theme'] ) ) {
			foreach ( $settings['typography']['fontFamilies']['theme'] as $font ) {
				if ( ! empty( $font['fontFamily'] ) ) {
					$name = $font['name'] ?? $font['slug'] ?? $this->extract_font_name( $font['fontFamily'] );
					$fonts[ sanitize_title( $name ) ] = array(
						'label'  => $name,
						'family' => $font['fontFamily'],
						'slug'   => $font['slug'] ?? null,
					);
				}
			}
		}

		// Also check custom fontFamilies.
		if ( ! empty( $settings['typography']['fontFamilies']['custom'] ) ) {
			foreach ( $settings['typography']['fontFamilies']['custom'] as $font ) {
				if ( ! empty( $font['fontFamily'] ) ) {
					$name = $font['name'] ?? $font['slug'] ?? $this->extract_font_name( $font['fontFamily'] );
					$fonts[ sanitize_title( $name ) ] = array(
						'label'  => $name,
						'family' => $font['fontFamily'],
						'slug'   => $font['slug'] ?? null,
					);
				}
			}
		}

		return $fonts;
	}

	/**
	 * Get Elementor Global Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_elementor_fonts() {
		$fonts = array();

		if ( ! did_action( 'elementor/loaded' ) ) {
			return $fonts;
		}

		$kit_id = get_option( 'elementor_active_kit' );
		if ( ! $kit_id ) {
			return $fonts;
		}

		$kit_settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( empty( $kit_settings ) ) {
			return $fonts;
		}

		// System typography (Primary, Secondary, Text, Accent).
		if ( ! empty( $kit_settings['system_typography'] ) ) {
			foreach ( $kit_settings['system_typography'] as $typo ) {
				if ( ! empty( $typo['typography_font_family'] ) ) {
					$name = $typo['title'] ?? __( 'Typography', 'trustie' );
					$fonts[ sanitize_title( $name ) ] = array(
						'label'  => $name,
						'family' => $typo['typography_font_family'],
						'weight' => $typo['typography_font_weight'] ?? '400',
					);
				}
			}
		}

		// Custom typography.
		if ( ! empty( $kit_settings['custom_typography'] ) ) {
			foreach ( $kit_settings['custom_typography'] as $typo ) {
				if ( ! empty( $typo['typography_font_family'] ) ) {
					$name = $typo['title'] ?? __( 'Custom', 'trustie' );
					$fonts[ sanitize_title( $name ) ] = array(
						'label'  => $name,
						'family' => $typo['typography_font_family'],
						'weight' => $typo['typography_font_weight'] ?? '400',
					);
				}
			}
		}

		return $fonts;
	}

	/**
	 * Get Bricks Builder Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_bricks_fonts() {
		$fonts = array();

		if ( ! defined( 'BRICKS_VERSION' ) ) {
			return $fonts;
		}

		// Theme styles typography.
		$theme_styles = get_option( 'bricks_theme_styles', array() );
		if ( ! empty( $theme_styles ) && is_array( $theme_styles ) ) {
			foreach ( $theme_styles as $style ) {
				// Body typography.
				if ( ! empty( $style['settings']['typography']['font-family'] ) ) {
					$family = $style['settings']['typography']['font-family'];
					$fonts['body'] = array(
						'label'  => __( 'Body', 'trustie' ),
						'family' => $family,
						'weight' => $style['settings']['typography']['font-weight'] ?? '400',
					);
				}

				// Heading typography.
				$heading_levels = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
				foreach ( $heading_levels as $level ) {
					if ( ! empty( $style['settings'][ $level ]['font-family'] ) ) {
						$family = $style['settings'][ $level ]['font-family'];
						$fonts[ $level ] = array(
							'label'  => strtoupper( $level ),
							'family' => $family,
							'weight' => $style['settings'][ $level ]['font-weight'] ?? '700',
						);
					}
				}
			}
		}

		// Global settings fonts.
		$global_settings = get_option( 'bricks_global_settings', array() );
		if ( ! empty( $global_settings['defaultFontFamily'] ) ) {
			$fonts['default'] = array(
				'label'  => __( 'Default', 'trustie' ),
				'family' => $global_settings['defaultFontFamily'],
			);
		}

		return $fonts;
	}

	/**
	 * Get Divi Builder Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_divi_fonts() {
		$fonts = array();

		if ( ! defined( 'ET_BUILDER_PLUGIN_VERSION' ) && ! function_exists( 'et_get_option' ) ) {
			return $fonts;
		}

		// Body font.
		$body_font = function_exists( 'et_get_option' ) ? et_get_option( 'body_font' ) : '';
		if ( $body_font && $body_font !== 'none' ) {
			$fonts['body'] = array(
				'label'  => __( 'Body', 'trustie' ),
				'family' => $body_font,
			);
		}

		// Heading font.
		$heading_font = function_exists( 'et_get_option' ) ? et_get_option( 'header_font' ) : '';
		if ( $heading_font && $heading_font !== 'none' ) {
			$fonts['heading'] = array(
				'label'  => __( 'Headings', 'trustie' ),
				'family' => $heading_font,
			);
		}

		return $fonts;
	}

	/**
	 * Get Kadence Theme Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_kadence_fonts() {
		$fonts = array();

		$theme = wp_get_theme();
		if ( strpos( strtolower( $theme->get( 'Name' ) ), 'kadence' ) === false ) {
			return $fonts;
		}

		$kadence_settings = get_option( 'theme_mods_kadence', array() );
		if ( empty( $kadence_settings ) ) {
			$kadence_settings = get_theme_mods();
		}

		// Base (body) typography.
		if ( ! empty( $kadence_settings['base_font'] ) ) {
			$base_font = $kadence_settings['base_font'];
			if ( is_string( $base_font ) ) {
				$base_font = json_decode( $base_font, true );
			}
			if ( ! empty( $base_font['family'] ) ) {
				$fonts['body'] = array(
					'label'  => __( 'Body', 'trustie' ),
					'family' => $base_font['family'],
					'weight' => $base_font['weight'] ?? '400',
				);
			}
		}

		// Heading typography.
		$heading_keys = array(
			'heading_font' => __( 'Headings', 'trustie' ),
			'h1_font'      => 'H1',
			'h2_font'      => 'H2',
			'h3_font'      => 'H3',
			'h4_font'      => 'H4',
			'h5_font'      => 'H5',
			'h6_font'      => 'H6',
		);

		foreach ( $heading_keys as $key => $label ) {
			if ( ! empty( $kadence_settings[ $key ] ) ) {
				$font_data = $kadence_settings[ $key ];
				if ( is_string( $font_data ) ) {
					$font_data = json_decode( $font_data, true );
				}
				if ( ! empty( $font_data['family'] ) && $font_data['family'] !== 'inherit' ) {
					$fonts[ sanitize_title( $key ) ] = array(
						'label'  => $label,
						'family' => $font_data['family'],
						'weight' => $font_data['weight'] ?? '700',
					);
				}
			}
		}

		return $fonts;
	}

	/**
	 * Get GeneratePress Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_generatepress_fonts() {
		$fonts = array();

		if ( ! function_exists( 'generate_get_option' ) ) {
			return $fonts;
		}

		// Body font.
		$body_font = generate_get_option( 'font_body' );
		if ( $body_font && $body_font !== 'inherit' && $body_font !== 'System Stack' ) {
			$fonts['body'] = array(
				'label'  => __( 'Body', 'trustie' ),
				'family' => $body_font,
				'weight' => generate_get_option( 'body_font_weight' ) ?: '400',
			);
		}

		// Heading fonts.
		$heading_keys = array(
			'font_heading_1' => 'H1',
			'font_heading_2' => 'H2',
			'font_heading_3' => 'H3',
			'font_heading_4' => 'H4',
			'font_heading_5' => 'H5',
			'font_heading_6' => 'H6',
			'font_headings'  => __( 'Headings', 'trustie' ),
		);

		foreach ( $heading_keys as $key => $label ) {
			$font = generate_get_option( $key );
			if ( $font && $font !== 'inherit' && $font !== 'System Stack' ) {
				$fonts[ sanitize_title( $key ) ] = array(
					'label'  => $label,
					'family' => $font,
					'weight' => '700',
				);
			}
		}

		return $fonts;
	}

	/**
	 * Get Oxygen Builder fonts.
	 *
	 * Oxygen's slot keys are capitalised and inverted from the obvious
	 * reading: Display = headings, Text = body. Values are bare family
	 * names with no fallback stack, so consumers must not treat them as a
	 * complete font-family value.
	 *
	 * @return array Fonts array.
	 */
	private function get_oxygen_fonts() {
		$fonts = array();

		if ( ! defined( 'CT_VERSION' ) ) {
			return $fonts;
		}

		$settings = get_option( 'ct_global_settings' );
		if ( is_string( $settings ) ) {
			$settings = json_decode( $settings, true );
		}

		if ( empty( $settings['fonts'] ) || ! is_array( $settings['fonts'] ) ) {
			return $fonts;
		}

		$slots = array();
		foreach ( $settings['fonts'] as $slot => $family ) {
			if ( ! is_string( $family ) || '' === trim( $family ) ) {
				continue;
			}
			$slots[ strtolower( $slot ) ] = trim( $family );
		}

		// Oxygen convention: Display = headings, Text = body.
		if ( isset( $slots['display'] ) ) {
			$fonts['heading'] = $slots['display'];
		}
		if ( isset( $slots['text'] ) ) {
			$fonts['body'] = $slots['text'];
		}
		// Single-font sites only set Text.
		if ( ! isset( $fonts['heading'] ) && isset( $slots['text'] ) ) {
			$fonts['heading'] = $slots['text'];
		}

		return $fonts;
	}
	/**
	 * Get Astra Theme Typography fonts.
	 *
	 * @return array Fonts array.
	 */
	private function get_astra_fonts() {
		$fonts = array();

		if ( ! defined( 'ASTRA_THEME_VERSION' ) ) {
			return $fonts;
		}

		$astra_settings = get_option( 'astra-settings', array() );

		// Body font.
		if ( ! empty( $astra_settings['body-font-family'] ) && $astra_settings['body-font-family'] !== 'inherit' ) {
			$fonts['body'] = array(
				'label'  => __( 'Body', 'trustie' ),
				'family' => $astra_settings['body-font-family'],
				'weight' => $astra_settings['body-font-weight'] ?? '400',
			);
		}

		// Headings font.
		if ( ! empty( $astra_settings['headings-font-family'] ) && $astra_settings['headings-font-family'] !== 'inherit' ) {
			$fonts['headings'] = array(
				'label'  => __( 'Headings', 'trustie' ),
				'family' => $astra_settings['headings-font-family'],
				'weight' => $astra_settings['headings-font-weight'] ?? '700',
			);
		}

		// Individual heading fonts.
		for ( $i = 1; $i <= 6; $i++ ) {
			$key = "font-family-h{$i}";
			if ( ! empty( $astra_settings[ $key ] ) && $astra_settings[ $key ] !== 'inherit' ) {
				$fonts[ "h{$i}" ] = array(
					'label'  => "H{$i}",
					'family' => $astra_settings[ $key ],
					'weight' => $astra_settings[ "font-weight-h{$i}" ] ?? '700',
				);
			}
		}

		return $fonts;
	}

	/**
	 * Extract the primary font name from a font-family string.
	 *
	 * @param string $font_family Full font-family CSS value.
	 * @return string Primary font name.
	 */
	private function extract_font_name( $font_family ) {
		// Split by comma and get first font.
		$parts = explode( ',', $font_family );
		$first = trim( $parts[0] );
		// Remove quotes.
		return trim( $first, '"\'' );
	}

	/**
	 * Get the primary detected font for site preview.
	 *
	 * First checks for captured fonts (from actual frontend render),
	 * then falls back to detecting from theme/builder settings.
	 *
	 * @return array|null Font data with 'family' and optionally 'weight', or null if none found.
	 */
	public function get_primary_theme_font() {
		// Detect from theme/builder settings.
		$detected = $this->detect_theme_fonts();

		if ( empty( $detected ) ) {
			return null;
		}

		// Priority order for finding the primary font.
		$priority_keys = array( 'body', 'default', 'primary', 'base', 'text' );

		foreach ( $detected as $source => $data ) {
			if ( empty( $data['fonts'] ) ) {
				continue;
			}

			// First, look for priority keys.
			foreach ( $priority_keys as $key ) {
				if ( ! empty( $data['fonts'][ $key ] ) ) {
					return $data['fonts'][ $key ];
				}
			}

			// Otherwise, return the first font found.
			return reset( $data['fonts'] );
		}

		return null;
	}

	/**
	 * Get Google Fonts URL for detected theme fonts.
	 *
	 * @param array|null $fonts Optional specific fonts to load. If null, uses detected fonts.
	 * @return string|null Google Fonts URL or null if no Google Fonts needed.
	 */
	public function get_google_fonts_url( $fonts = null ) {
		if ( $fonts === null ) {
			$detected = $this->detect_theme_fonts();
			$fonts = array();
			foreach ( $detected as $source => $data ) {
				if ( ! empty( $data['fonts'] ) ) {
					$fonts = array_merge( $fonts, $data['fonts'] );
				}
			}
		}

		if ( empty( $fonts ) ) {
			return null;
		}

		// System fonts that don't need loading.
		$system_fonts = array(
			'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto',
			'Helvetica Neue', 'Arial', 'Noto Sans', 'sans-serif', 'Apple Color Emoji',
			'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji', 'Georgia', 'Times New Roman',
			'Times', 'serif', 'Courier New', 'Courier', 'monospace', 'inherit', 'initial',
		);

		$google_fonts = array();

		foreach ( $fonts as $font ) {
			if ( empty( $font['family'] ) ) {
				continue;
			}

			$family = $this->extract_font_name( $font['family'] );

			// Skip system fonts.
			$is_system = false;
			foreach ( $system_fonts as $sys ) {
				if ( stripos( $family, $sys ) !== false ) {
					$is_system = true;
					break;
				}
			}

			if ( $is_system ) {
				continue;
			}

			// Add to Google Fonts list.
			$weight = $font['weight'] ?? '400';
			if ( ! isset( $google_fonts[ $family ] ) ) {
				$google_fonts[ $family ] = array();
			}
			$google_fonts[ $family ][] = $weight;
		}

		if ( empty( $google_fonts ) ) {
			return null;
		}

		// Build Google Fonts URL.
		$families = array();
		foreach ( $google_fonts as $family => $weights ) {
			$weights = array_unique( $weights );
			sort( $weights );
			$families[] = str_replace( ' ', '+', $family ) . ':wght@' . implode( ';', $weights );
		}

		return 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $families ) . '&display=swap';
	}
}
} // End class_exists check.

if ( ! function_exists( 'tracksies_brand_for' ) ) {
	/**
	 * Get brand setting for a specific context.
	 *
	 * Provides a convenient way to access Brand Hub settings with dot notation.
	 * Example: tracksies_brand_for( 'reports', 'logos.primary.url' )
	 *
	 * @param string $context Context: 'reports', 'emails', 'packing_slips', 'dashboard'.
	 * @param string $key     Setting key (supports dot notation).
	 * @param mixed  $default Default value if not set.
	 * @return mixed
	 */
	function tracksies_brand_for( $context, $key, $default = null ) {
		$brand_hub = Tracksies_Brand_Hub::get_instance();

		// Get the base value.
		$value = $brand_hub->get( $key, $default );

		/**
		 * Filter brand setting for a specific context.
		 *
		 * Allows context-specific overrides for brand settings.
		 *
		 * @param mixed  $value   The setting value.
		 * @param string $key     The setting key.
		 * @param string $context The context (reports, emails, etc.).
		 */
		return apply_filters( "tracksies_brand_for_{$context}", $value, $key, $context );
	}
}

if ( ! function_exists( 'tracksies_brand_hub' ) ) {
	/**
	 * Get Brand Hub instance.
	 *
	 * @return Tracksies_Brand_Hub
	 */
	function tracksies_brand_hub() {
		return Tracksies_Brand_Hub::get_instance();
	}
}
