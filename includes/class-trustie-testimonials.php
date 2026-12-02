<?php
/**
 * Testimonials functionality for Trustie.
 *
 * Handles testimonial CPT, submission forms, and display shortcodes.
 * Can work with Trustie's own CPT or map to an existing testimonial CPT.
 *
 * @package Trustie
 * @since 1.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Trustie_Testimonials' ) ) {
	return;
}

/**
 * Trustie Testimonials class.
 */
class Trustie_Testimonials {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Testimonials
	 */
	private static $instance = null;

	/**
	 * Post type name.
	 *
	 * @var string
	 */
	const POST_TYPE = 'trustie_testimonial';

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Testimonials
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
		// Always register CPT (so existing data is accessible), but hide from menu when disabled.
		add_action( 'init', array( $this, 'register_post_type' ) );

		// Only register frontend/admin hooks when feature is enabled.
		if ( $this->is_feature_enabled() ) {
			add_action( 'init', array( $this, 'register_shortcodes' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
			add_action( 'wp_ajax_trustie_submit_testimonial', array( $this, 'handle_submission' ) );
			add_action( 'wp_ajax_nopriv_trustie_submit_testimonial', array( $this, 'handle_submission' ) );

			// Admin columns.
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'add_admin_columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );

			// Meta boxes.
			add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta_boxes' ) );
		}
	}

	/**
	 * Check if testimonials feature is enabled.
	 *
	 * Handles both standalone and integrated scenarios.
	 * Defaults to enabled for backward compatibility.
	 *
	 * @return bool True if feature is enabled.
	 */
	private function is_feature_enabled() {
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			return tracksies_feature_enabled( 'trustie_free.testimonials' );
		}

		// Standalone: check local settings.
		$settings = get_option( 'trustie_settings', array() );
		$features = isset( $settings['features'] ) ? $settings['features'] : array();

		// Default to enabled for backward compatibility.
		return isset( $features['testimonials'] ) ? (bool) $features['testimonials'] : true;
	}

	/**
	 * Register testimonial post type.
	 */
	public function register_post_type() {
		$settings = $this->get_testimonial_settings();

		// Skip if using external CPT.
		if ( ! empty( $settings['use_external_cpt'] ) && ! empty( $settings['external_cpt'] ) ) {
			return;
		}

		$labels = array(
			'name'                  => _x( 'Testimonials', 'Post type general name', 'trustie' ),
			'singular_name'         => _x( 'Testimonial', 'Post type singular name', 'trustie' ),
			'menu_name'             => _x( 'Testimonials', 'Admin Menu text', 'trustie' ),
			'add_new'               => __( 'Add New', 'trustie' ),
			'add_new_item'          => __( 'Add New Testimonial', 'trustie' ),
			'edit_item'             => __( 'Edit Testimonial', 'trustie' ),
			'new_item'              => __( 'New Testimonial', 'trustie' ),
			'view_item'             => __( 'View Testimonial', 'trustie' ),
			'search_items'          => __( 'Search Testimonials', 'trustie' ),
			'not_found'             => __( 'No testimonials found', 'trustie' ),
			'not_found_in_trash'    => __( 'No testimonials found in Trash', 'trustie' ),
			'all_items'             => __( 'All Testimonials', 'trustie' ),
		);

		// Hide the CPT from the admin menu — testimonials are managed via the
		// Settings | List | Moderation sub-tabs at Trustie → Settings → Testimonials.
		// show_ui stays true so the editor and edit-list URLs still work for
		// the per-row Edit links from the sub-tabs.
		$show_menu = false;

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => $this->is_feature_enabled(),
			'show_in_menu'        => $show_menu,
			'query_var'           => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'supports'            => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest'        => true,
		);

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes() {
		add_shortcode( 'trustie_testimonial_form', array( $this, 'render_form_shortcode' ) );
		add_shortcode( 'trustie_testimonials', array( $this, 'render_testimonials_shortcode' ) );
		add_shortcode( 'trustie_testimonial_slider', array( $this, 'render_slider_shortcode' ) );
		add_shortcode( 'trustie_testimonial_grid', array( $this, 'render_grid_shortcode' ) );
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_frontend_assets() {
		// Check if testimonials feature is enabled.
		if ( ! $this->is_feature_enabled() ) {
			return;
		}

		global $post;

		// Check if any of our shortcodes are used.
		$shortcodes = array(
			'trustie_testimonial_form',
			'trustie_testimonials',
			'trustie_testimonial_slider',
			'trustie_testimonial_grid',
		);

		// Always enqueue on frontend — page builders (Bricks, Elementor) store
		// content in post meta, so has_shortcode() on post_content misses them.
		// Assets are lightweight and only activate when shortcode markup is present.

		// FontAwesome for star icons (bundled locally). Filterable so Pro
		// (which bundles its own fuller FA) can point this at the shared
		// copy instead of Free's duplicate.
		$fa_url = apply_filters( 'trustie_fontawesome_url', TRUSTIE_PLUGIN_URL . 'assets/css/fontawesome.css' );
		wp_enqueue_style(
			'trustie-fontawesome',
			$fa_url,
			array(),
			TRUSTIE_VERSION
		);

		wp_enqueue_style(
			'trustie-testimonials',
			TRUSTIE_PLUGIN_URL . 'assets/css/testimonials.css',
			array( 'trustie-fontawesome' ),
			TRUSTIE_VERSION
		);

		// Brand Hub already outputs all required CSS variables on every frontend
		// page (see Tracksies_Brand_Hub::enqueue_frontend_css_variables). The
		// previous local get_custom_css() read from the wrong settings keys and
		// silently overrode the correct primary/star colours with #0073aa.

		wp_enqueue_script(
			'trustie-testimonials',
			TRUSTIE_PLUGIN_URL . 'assets/js/testimonials.js',
			array( 'jquery' ),
			TRUSTIE_VERSION,
			true
		);

		// Get Google prompt settings.
		$testimonial_settings = $this->get_testimonial_settings();
		$google_place_id = $this->get_google_place_id();
		$google_prompt_enabled = isset( $testimonial_settings['google_prompt_enabled'] ) ? $testimonial_settings['google_prompt_enabled'] : true;

		wp_localize_script( 'trustie-testimonials', 'trustieTestimonials', array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'trustie_testimonial_submit' ),
			'googlePlaceId' => $google_place_id,
			'googlePrompt'  => $google_prompt_enabled && ! empty( $google_place_id ),
			'strings'       => array(
				'submitting'       => __( 'Submitting...', 'trustie' ),
				'success'          => __( 'Thank you! Your testimonial has been submitted for review.', 'trustie' ),
				'error'            => __( 'Something went wrong. Please try again.', 'trustie' ),
				'required'         => __( 'Please fill in all required fields.', 'trustie' ),
				// Google prompt strings.
				'googleTitle'      => __( 'Help us on Google too?', 'trustie' ),
				'googleIntro'      => __( 'Your review is ready to copy:', 'trustie' ),
				'copyButton'       => __( 'Copy Text', 'trustie' ),
				'copied'           => __( 'Copied!', 'trustie' ),
				'googleButton'     => __( 'Leave a Google Review', 'trustie' ),
				'googleHelp'       => __( 'This opens Google in a new tab where you can paste your review. It really helps us out!', 'trustie' ),
				'skipLink'         => __( 'No thanks', 'trustie' ),
			),
		) );
	}

	/**
	 * Render testimonial form shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Form HTML.
	 */
	public function render_form_shortcode( $atts ) {
		// Check if testimonials feature is enabled.
		if ( ! $this->is_feature_enabled() ) {
			return '';
		}

		$settings = $this->get_testimonial_settings();

		// Get form field settings with defaults.
		$form_fields = isset( $settings['form_fields'] ) ? $settings['form_fields'] : array();
		$default_fields = array(
			'name'    => array( 'show' => true, 'required' => true, 'label' => __( 'Your Name', 'trustie' ) ),
			'email'   => array( 'show' => true, 'required' => true, 'label' => __( 'Email Address', 'trustie' ) ),
			'company' => array( 'show' => true, 'required' => false, 'label' => __( 'Company', 'trustie' ) ),
			'role'    => array( 'show' => true, 'required' => false, 'label' => __( 'Your Role', 'trustie' ) ),
			'website' => array( 'show' => false, 'required' => false, 'label' => __( 'Website', 'trustie' ) ),
			'rating'  => array( 'show' => true, 'required' => false, 'label' => __( 'Rating', 'trustie' ) ),
			'photo'   => array( 'show' => true, 'required' => false, 'label' => __( 'Your Photo', 'trustie' ) ),
		);
		$form_fields = wp_parse_args( $form_fields, $default_fields );

		// Shortcode attributes can override settings (for backwards compatibility).
		$atts = shortcode_atts( array(
			'title'            => __( 'Share Your Experience', 'trustie' ),
			'show_rating'      => ! empty( $form_fields['rating']['show'] ) ? 'yes' : 'no',
			'show_company'     => ! empty( $form_fields['company']['show'] ) ? 'yes' : 'no',
			'show_role'        => ! empty( $form_fields['role']['show'] ) ? 'yes' : 'no',
			'show_photo'       => ! empty( $form_fields['photo']['show'] ) ? 'yes' : 'no',
			'show_website'     => ! empty( $form_fields['website']['show'] ) ? 'yes' : 'no',
			'require_rating'   => ! empty( $form_fields['rating']['required'] ) ? 'yes' : 'no',
			'submit_text'      => __( 'Submit Testimonial', 'trustie' ),
			'success_message'  => '',
			'redirect'         => '',
			'class'            => '',
		), $atts, 'trustie_testimonial_form' );

		$trustie_settings = trustie_get_settings();
		// Prefer the Brand Hub star colour so the rating widget matches the
		// Designer palette. trustie_settings['star_color'] is only a fallback --
		// on most sites it is still the #FFB800 default, which is why the stars
		// rendered yellow regardless of the chosen brand colours.
		$star_color = esc_attr( $trustie_settings['star_color'] );
		if ( class_exists( 'Tracksies_Brand_Hub' ) ) {
			$hub_star = Tracksies_Brand_Hub::get_instance()->get_colour( 'stars' );
			if ( ! empty( $hub_star ) ) {
				$star_color = esc_attr( $hub_star );
			}
		}
		$primary_color = esc_attr( $trustie_settings['primary_color'] );

		// Build form classes based on settings.
		$form_classes = array( 'trustie-testimonial-form' );
		if ( ! empty( $trustie_settings['enable_shadows'] ) ) {
			$form_classes[] = 'has-shadow';
		}

		// Generate unique ID for scoped styles.
		$form_id = 'trustie-form-' . wp_unique_id();

		// Get Google prompt settings.
		$google_place_id = $this->get_google_place_id();
		$google_prompt_enabled = isset( $settings['google_prompt_enabled'] ) ? $settings['google_prompt_enabled'] : true;
		$show_google_prompt = $google_prompt_enabled && ! empty( $google_place_id );

		// Get field labels (from settings or defaults).
		$labels = array(
			'name'    => ! empty( $form_fields['name']['label'] ) ? $form_fields['name']['label'] : __( 'Your Name', 'trustie' ),
			'email'   => ! empty( $form_fields['email']['label'] ) ? $form_fields['email']['label'] : __( 'Email Address', 'trustie' ),
			'company' => ! empty( $form_fields['company']['label'] ) ? $form_fields['company']['label'] : __( 'Company', 'trustie' ),
			'role'    => ! empty( $form_fields['role']['label'] ) ? $form_fields['role']['label'] : __( 'Your Role', 'trustie' ),
			'website' => ! empty( $form_fields['website']['label'] ) ? $form_fields['website']['label'] : __( 'Website', 'trustie' ),
			'rating'  => ! empty( $form_fields['rating']['label'] ) ? $form_fields['rating']['label'] : __( 'Rating', 'trustie' ),
			'photo'   => ! empty( $form_fields['photo']['label'] ) ? $form_fields['photo']['label'] : __( 'Your Photo', 'trustie' ),
		);

		ob_start();
		?>
		<?php
		wp_register_style( 'trustie-testimonial-form-dynamic', false, array(), TRUSTIE_VERSION );
		wp_enqueue_style( 'trustie-testimonial-form-dynamic' );
		// Browsers give form controls their own UA font-size (~13px) that does
		// not inherit from the page, so a theme setting only `body { font-size }`
		// leaves the form looking small. Oxygen keeps its body size in
		// ct_global_settings; publish it as a custom property the stylesheet
		// consumes. Other builders fall back to the CSS default (1rem).
		$form_font_size = '';
		if ( defined( 'CT_VERSION' ) ) {
			$ct = get_option( 'ct_global_settings' );
			if ( is_string( $ct ) ) {
				$ct = json_decode( $ct, true );
			}
			if ( ! empty( $ct['body_text']['font-size'] ) ) {
				$unit = ! empty( $ct['body_text']['font-size-unit'] ) ? $ct['body_text']['font-size-unit'] : 'px';
				$form_font_size = preg_replace( '/[^0-9.]/', '', (string) $ct['body_text']['font-size'] ) . $unit;
			}
		}
		$font_size_css = $form_font_size
			? '#' . esc_html( $form_id ) . ' { --trustie-form-font-size: ' . esc_html( $form_font_size ) . '; }'
			: '';

		wp_add_inline_style( 'trustie-testimonial-form-dynamic',
			$font_size_css .
			'#' . esc_html( $form_id ) . ' input:focus, #' . esc_html( $form_id ) . ' textarea:focus { border-color: var( --tracksies-rating-star-color, var( --tracksies-color-accent, ' . esc_html( $star_color ) . ' ) ); box-shadow: 0 0 0 3px color-mix( in srgb, var( --tracksies-rating-star-color, var( --tracksies-color-accent, ' . esc_html( $star_color ) . ' ) ) 25%, transparent ); }' .
			// Some builders/themes (e.g. Bricks) force divs inside forms into a grid,
			// which breaks each row into label|field columns. Force single-column,
			// scoped to this form's id so it beats the theme without a global override.
			'#' . esc_html( $form_id ) . ' .trustie-form-row { display: block !important; }' .
			// Centre the submit label (themes often left-align buttons) and drive the
			// button colours from the Designer button vars, form-id-scoped + !important
			// so the theme's aggressive form styling can't win. Hover uses the
			// secondary button colour — the Designer's intended hover state.
			'#' . esc_html( $form_id ) . ' .trustie-submit-btn { text-align: center !important; background-color: var( --tracksies-button-primary-bg, var( --tracksies-color-primary ) ) !important; }' .
			'#' . esc_html( $form_id ) . ' .trustie-submit-btn:hover { background-color: var( --tracksies-button-secondary-bg, var( --tracksies-color-secondary ) ) !important; color: var( --tracksies-button-secondary-text, #fff ) !important; }'
		);
		?>
		<div id="<?php echo esc_attr( $form_id ); ?>" class="trustie-testimonial-form-wrap <?php echo esc_attr( $atts['class'] ); ?>"
		     data-google-prompt="<?php echo esc_attr( $show_google_prompt ? '1' : '0' ); ?>"
		     data-google-place-id="<?php echo esc_attr( $google_place_id ); ?>">
			<?php if ( ! empty( $atts['title'] ) ) : ?>
				<h3 class="trustie-form-title"><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php endif; ?>

			<form class="<?php echo esc_attr( implode( ' ', $form_classes ) ); ?>" method="post">
				<?php
				// Refreshable: a nonce baked into cached HTML expires long before the
				// cache does, so the refresh script swaps in a fresh one on first
				// interaction. Falls back to core when the shared class is absent.
				if ( class_exists( 'Tracksies_Nonce_Refresh' ) ) {
					Tracksies_Nonce_Refresh::field( 'trustie_testimonial_submit', 'trustie_testimonial_nonce' );
				} else {
					wp_nonce_field( 'trustie_testimonial_submit', 'trustie_testimonial_nonce' );
				}
				?>

				<div class="trustie-form-row">
					<label for="trustie-name">
						<?php echo esc_html( $labels['name'] ); ?> <span class="required">*</span>
					</label>
					<input type="text" id="trustie-name" name="name" required>
				</div>

				<div class="trustie-form-row">
					<label for="trustie-email">
						<?php echo esc_html( $labels['email'] ); ?> <span class="required">*</span>
					</label>
					<input type="email" id="trustie-email" name="email" required>
					<small class="form-hint"><?php esc_html_e( 'Your email will not be displayed publicly.', 'trustie' ); ?></small>
				</div>

				<?php if ( 'yes' === $atts['show_company'] ) : ?>
					<div class="trustie-form-row">
						<label for="trustie-company"><?php echo esc_html( $labels['company'] ); ?></label>
						<input type="text" id="trustie-company" name="company">
					</div>
				<?php endif; ?>

				<?php if ( 'yes' === $atts['show_role'] ) : ?>
					<div class="trustie-form-row">
						<label for="trustie-role"><?php echo esc_html( $labels['role'] ); ?></label>
						<input type="text" id="trustie-role" name="role">
					</div>
				<?php endif; ?>

				<?php if ( 'yes' === $atts['show_website'] ) : ?>
					<div class="trustie-form-row">
						<label for="trustie-website"><?php echo esc_html( $labels['website'] ); ?></label>
						<input type="url" id="trustie-website" name="website" placeholder="https://">
					</div>
				<?php endif; ?>

				<?php if ( 'yes' === $atts['show_rating'] ) : ?>
					<div class="trustie-form-row">
						<label>
							<?php echo esc_html( $labels['rating'] ); ?>
							<?php if ( 'yes' === $atts['require_rating'] ) : ?>
								<span class="required">*</span>
							<?php endif; ?>
						</label>
						<div class="trustie-star-input" data-star-color="<?php echo esc_attr( $star_color ); ?>">
							<input type="hidden" name="rating" value="0" <?php echo esc_attr( 'yes' === $atts['require_rating'] ? 'required' : '' ); ?>>
							<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
								<span class="star" data-value="<?php echo esc_attr( $i ); ?>"><i class="fa-solid fa-star"></i></span>
							<?php endfor; ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="trustie-form-row">
					<label for="trustie-testimonial">
						<?php esc_html_e( 'Your Testimonial', 'trustie' ); ?> <span class="required">*</span>
					</label>
					<textarea id="trustie-testimonial" name="testimonial" rows="5" required
						placeholder="<?php esc_attr_e( 'Tell us about your experience...', 'trustie' ); ?>"></textarea>
				</div>

				<?php if ( 'yes' === $atts['show_photo'] ) : ?>
					<div class="trustie-form-row">
						<label for="trustie-photo"><?php echo esc_html( $labels['photo'] ); ?></label>
						<input type="file" id="trustie-photo" name="photo" accept="image/*">
						<small class="form-hint"><?php esc_html_e( 'Optional. Max 2MB, JPG/PNG.', 'trustie' ); ?></small>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $settings['show_consent'] ) ) : ?>
					<div class="trustie-form-row trustie-consent">
						<label>
							<input type="checkbox" name="consent" value="1" required>
							<?php echo wp_kses_post( $settings['consent_text'] ?: __( 'I agree that my testimonial may be displayed on this website.', 'trustie' ) ); ?>
						</label>
					</div>
				<?php endif; ?>

				<div class="trustie-form-row trustie-form-submit">
					<button type="submit" class="trustie-submit-btn">
						<?php echo esc_html( $atts['submit_text'] ); ?>
					</button>
				</div>

				<div class="trustie-form-message" role="status" aria-live="polite" aria-atomic="true" style="display: none;"></div>

				<?php if ( ! empty( $atts['redirect'] ) ) : ?>
					<input type="hidden" name="redirect" value="<?php echo esc_url( $atts['redirect'] ); ?>">
				<?php endif; ?>
				<?php if ( ! empty( $atts['success_message'] ) ) : ?>
					<input type="hidden" name="success_message" value="<?php echo esc_attr( $atts['success_message'] ); ?>">
				<?php endif; ?>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Handle testimonial form submission.
	 */
	public function handle_submission() {
		// Rate limit: 5 submissions per minute per IP.
		if ( class_exists( 'Tracksies_Helpers', false ) && Tracksies_Helpers::is_rate_limited( 'trustie_submit_testimonial', 5, 60 ) ) {
			Tracksies_Debug::warning( 'trustie', 'Testimonial submission rate limited — too many attempts from same IP' );
			wp_send_json_error( __( 'Too many submissions. Please try again shortly.', 'trustie' ) );
		}

		// Verify nonce.
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_testimonial_nonce'] ?? '' ) ), 'trustie_testimonial_submit' ) ) {
			wp_send_json_error( __( 'Security check failed.', 'trustie' ) );
		}

		// Validate required fields (wp_unslash before sanitizing).
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$testimonial = sanitize_textarea_field( wp_unslash( $_POST['testimonial'] ?? '' ) );

		if ( empty( $name ) || empty( $email ) || empty( $testimonial ) ) {
			wp_send_json_error( __( 'Please fill in all required fields.', 'trustie' ) );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( __( 'Please enter a valid email address.', 'trustie' ) );
		}

		// Optional fields (wp_unslash before sanitizing).
		$company = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
		$role = sanitize_text_field( wp_unslash( $_POST['role'] ?? '' ) );
		$website = esc_url_raw( wp_unslash( $_POST['website'] ?? '' ) );
		$rating = absint( wp_unslash( $_POST['rating'] ?? 0 ) );
		$consent = ! empty( $_POST['consent'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Boolean check only, no data used.

		// Get settings for CPT handling.
		$settings = $this->get_testimonial_settings();
		$trustie_settings = function_exists( 'trustie_get_settings' ) ? trustie_get_settings() : array();

		// Determine which post type to use.
		$post_type = self::POST_TYPE;
		if ( ! empty( $settings['use_external_cpt'] ) && ! empty( $settings['external_cpt'] ) ) {
			$post_type = $settings['external_cpt'];
		}

		// Determine post status. If the Moderation feature is OFF, every
		// submission auto-publishes (no Pending queue). When ON (the default),
		// the auto-approve threshold decides: ratings >= threshold publish,
		// lower ones go to Pending for manual review.
		$moderation_on = ! function_exists( 'tracksies_feature_enabled' ) || tracksies_feature_enabled( 'trustie_free.moderation' );

		if ( ! $moderation_on ) {
			$post_status = 'publish';
		} else {
			$post_status = 'pending';
			$threshold   = isset( $trustie_settings['auto_approve_threshold'] ) ? absint( $trustie_settings['auto_approve_threshold'] ) : 4;
			if ( $rating >= $threshold ) {
				$post_status = 'publish';
			} elseif ( $rating === 0 && ! empty( $settings['auto_approve_no_rating'] ) ) {
				// No rating submitted but auto-approve-no-rating is enabled.
				$post_status = 'publish';
			}
		}

		// Create testimonial post.
		$post_data = array(
			'post_type'    => $post_type,
			'post_status'  => $post_status,
			/* translators: %s: testimonial author name */
			'post_title'   => sprintf( __( 'Testimonial from %s', 'trustie' ), $name ),
			'post_content' => $testimonial,
		);

		$post_id = wp_insert_post( $post_data );

		if ( is_wp_error( $post_id ) ) {
			Tracksies_Debug::error( 'trustie', 'Testimonial submission failed — could not create post', array( 'error' => $post_id->get_error_message(), 'name' => $name ) );
			wp_send_json_error( __( 'Failed to submit testimonial.', 'trustie' ) );
		}

		// Save meta data.
		if ( $post_type === self::POST_TYPE ) {
			// Using Trustie's CPT.
			update_post_meta( $post_id, '_trustie_name', $name );
			update_post_meta( $post_id, '_trustie_email', $email );
			update_post_meta( $post_id, '_trustie_company', $company );
			update_post_meta( $post_id, '_trustie_role', $role );
			update_post_meta( $post_id, '_trustie_website', $website );
			update_post_meta( $post_id, '_trustie_rating', $rating );
			update_post_meta( $post_id, '_trustie_consent', $consent ? '1' : '0' );
			update_post_meta( $post_id, '_trustie_submitted_at', current_time( 'mysql' ) );
		} else {
			// Map to external CPT fields.
			$field_map = $settings['field_mapping'] ?? array();

			if ( ! empty( $field_map['name'] ) ) {
				update_post_meta( $post_id, $field_map['name'], $name );
			}
			if ( ! empty( $field_map['email'] ) ) {
				update_post_meta( $post_id, $field_map['email'], $email );
			}
			if ( ! empty( $field_map['company'] ) ) {
				update_post_meta( $post_id, $field_map['company'], $company );
			}
			if ( ! empty( $field_map['role'] ) ) {
				update_post_meta( $post_id, $field_map['role'], $role );
			}
			if ( ! empty( $field_map['website'] ) ) {
				update_post_meta( $post_id, $field_map['website'], $website );
			}
			if ( ! empty( $field_map['rating'] ) ) {
				update_post_meta( $post_id, $field_map['rating'], $rating );
			}
		}

		// Handle photo upload.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload handled by wp_handle_upload() via media_handle_upload().
		if ( ! empty( $_FILES['photo'] ) && ! empty( $_FILES['photo']['tmp_name'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload handled by wp_handle_upload() via media_handle_upload().
			$this->handle_photo_upload( $post_id, $_FILES['photo'] );
		}

		// Send notification email.
		$this->send_notification_email( $post_id, $name, $email, $testimonial );

		Tracksies_Debug::info( 'trustie', 'New testimonial submitted by ' . $name . ' (' . $email . ') — ' . $post_status, array( 'post_id' => $post_id, 'rating' => $rating ) );

		// Build response.
		$response = array(
			'success' => true,
			'message' => isset( $_POST['success_message'] ) ? sanitize_text_field( wp_unslash( $_POST['success_message'] ) ) : __( 'Thank you! Your testimonial has been submitted for review.', 'trustie' ),
		);

		if ( ! empty( $_POST['redirect'] ) ) {
			$response['redirect'] = esc_url_raw( wp_unslash( $_POST['redirect'] ) );
		}

		wp_send_json_success( $response );
	}

	/**
	 * Handle photo upload for testimonial.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $file    File array from $_FILES.
	 */
	private function handle_photo_upload( $post_id, $file ) {
		// Check file size (2MB max).
		if ( $file['size'] > 2 * 1024 * 1024 ) {
			return;
		}

		// Check file type.
		$allowed_types = array( 'image/jpeg', 'image/png', 'image/gif' );
		if ( ! in_array( $file['type'], $allowed_types, true ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( 'photo', $post_id );

		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}

	/**
	 * Send notification email when testimonial submitted.
	 *
	 * @param int    $post_id     Post ID.
	 * @param string $name        Submitter name.
	 * @param string $email       Submitter email.
	 * @param string $testimonial Testimonial content.
	 */
	private function send_notification_email( $post_id, $name, $email, $testimonial ) {
		$settings = $this->get_testimonial_settings();

		if ( empty( $settings['notify_email'] ) ) {
			return;
		}

		$to = $settings['notify_email'];
		$subject = sprintf(
			/* translators: %s: site name */
			__( '[%s] New Testimonial Submitted', 'trustie' ),
			get_bloginfo( 'name' )
		);

		$edit_link = admin_url( 'post.php?post=' . $post_id . '&action=edit' );

		$message = sprintf(
			/* translators: %s: site name */
			__( "A new testimonial has been submitted on %s.\n\n", 'trustie' ),
			get_bloginfo( 'name' )
		);
		/* translators: 1: author name, 2: author email */
		$message .= sprintf( __( "From: %1\$s (%2\$s)\n\n", 'trustie' ), $name, $email );
		/* translators: %s: testimonial content */
		$message .= sprintf( __( "Testimonial:\n%s\n\n", 'trustie' ), $testimonial );
		// Say what the owner actually has to do. A testimonial that auto-approved
		// is already live, and "Review and approve" sent owners looking for a
		// pending item that wasn't there (queued 19 Nov 2026).
		if ( 'publish' === get_post_status( $post_id ) ) {
			/* translators: %s: edit URL */
			$message .= sprintf( __( "It's already published on your site. View or edit it: %s\n", 'trustie' ), $edit_link );
		} else {
			/* translators: %s: edit URL */
			$message .= sprintf( __( "Review and approve: %s\n", 'trustie' ), $edit_link );
		}

		$sent = wp_mail( $to, $subject, $message );

		if ( $sent ) {
			Tracksies_Debug::info( 'trustie', 'Testimonial notification email sent to ' . $to, array( 'post_id' => $post_id ) );
		} else {
			Tracksies_Debug::error( 'trustie', 'Testimonial notification email to ' . $to . ' failed to send — check your SMTP settings', array( 'post_id' => $post_id ) );
		}
	}

	/**
	 * Render testimonials display shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Testimonials HTML.
	 */
	public function render_testimonials_shortcode( $atts ) {
		// Check if testimonials feature is enabled.
		if ( ! $this->is_feature_enabled() ) {
			return '';
		}

		// Get layout settings for defaults.
		$layout_settings = get_option( 'trustie_layout_settings', array() );

		$atts = shortcode_atts( array(
			'limit'          => 10,
			// Pro sites read the global card_layout (Trustie > Settings > Layout). Free sites
			// fall back to the per-testimonial layout setting they already have.
			'layout'         => $layout_settings['card_layout'] ?? $layout_settings['testimonials_page_layout'] ?? 'grid',
			'columns'        => $layout_settings['testimonials_page_columns'] ?? 2,
			// Defaults pulled from saved Display-page settings so site-wide responsive
			// preference is honoured. Module/element overrides pass explicit values.
			'columns_tablet' => $layout_settings['testimonials_page_columns_tablet'] ?? 0,
			'columns_mobile' => $layout_settings['testimonials_page_columns_mobile'] ?? 0,
			'show_rating'    => 'yes',
			'show_photo'     => 'yes',
			'show_date'      => 'no',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'category'       => '',
			'class'          => '',
		), $atts, 'trustie_testimonials' );

		$testimonials = $this->get_testimonials( array(
			'limit'    => absint( $atts['limit'] ),
			'orderby'  => $atts['orderby'],
			'order'    => $atts['order'],
			'category' => $atts['category'],
		) );

		if ( empty( $testimonials ) ) {
			return '<p class="trustie-no-testimonials">' . __( 'No testimonials yet.', 'trustie' ) . '</p>';
		}

		$layout_class   = 'trustie-layout-' . sanitize_html_class( $atts['layout'] );
		$columns        = absint( $atts['columns'] );
		$columns_tablet = absint( $atts['columns_tablet'] ?? 0 );
		$columns_mobile = absint( $atts['columns_mobile'] ?? 0 );
		$is_responsive  = $columns_tablet > 0 || $columns_mobile > 0;
		$columns_class  = $is_responsive
			? 'trustie-testimonials--responsive'
			: 'trustie-columns-' . $columns;

		$style_attr = '';
		if ( $is_responsive ) {
			$style_attr = sprintf(
				' style="--trustie-cols-desktop: %d; --trustie-cols-tablet: %d; --trustie-cols-mobile: %d;"',
				max( 1, min( 4, $columns ) ),
				max( 1, min( 4, $columns_tablet ?: 2 ) ),
				max( 1, min( 2, $columns_mobile ?: 1 ) )
			);
		}

		ob_start();
		?>
		<div class="trustie-testimonials <?php echo esc_attr( $layout_class . ' ' . $columns_class . ' ' . $atts['class'] ); ?>"<?php echo $style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline style from absint values. ?>>
			<?php foreach ( $testimonials as $testimonial ) : ?>
				<?php
				echo wp_kses_post( $this->render_testimonial_card( $testimonial, $atts ) );
				?>
			<?php endforeach; ?>

			<?php
			// Output Review JSON-LD schema for each testimonial.
			if ( class_exists( 'Trustie_Schema' ) ) {
				foreach ( $testimonials as $testimonial ) {
					Trustie_Schema::render_testimonial_schema( $testimonial );
				}
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render testimonial slider shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Slider HTML.
	 */
	public function render_slider_shortcode( $atts ) {
		// Check if testimonials feature is enabled.
		if ( ! $this->is_feature_enabled() ) {
			return '';
		}

		$atts = shortcode_atts( array(
			'limit'       => 10,
			'show_rating' => 'yes',
			'show_photo'  => 'yes',
			'show_date'   => 'no', // render_testimonial_card honours show_date; the slider was stripping it from its accepted atts so the card's isset() check killed the date even when the caller passed it.
			'autoplay'    => 'no',
			'speed'       => 5000,
			'arrows'      => 'yes',
			'dots'        => 'yes',
			'class'       => '',
		), $atts, 'trustie_testimonial_slider' );

		$testimonials = $this->get_testimonials( array(
			'limit' => absint( $atts['limit'] ),
		) );

		if ( empty( $testimonials ) ) {
			return '';
		}

		// Get colors from settings.
		$settings = trustie_get_settings();
		$primary_color = esc_attr( $settings['primary_color'] );
		$empty_color = esc_attr( $settings['star_empty_color'] );

		$slider_data = array(
			'autoplay' => 'yes' === $atts['autoplay'],
			'speed'    => absint( $atts['speed'] ),
			'arrows'   => 'yes' === $atts['arrows'],
			'dots'     => 'yes' === $atts['dots'],
		);

		// Generate unique ID for scoped styles.
		$slider_id = 'trustie-slider-' . wp_unique_id();

		ob_start();
		?>
		<?php
		// Slider styles use CSS variables from Brand Hub (output at :root via
		// the tracksies-brand-hub-vars stylesheet) — no inline overrides needed.
		?>
		<div id="<?php echo esc_attr( $slider_id ); ?>"
			class="trustie-testimonial-slider <?php echo esc_attr( $atts['class'] ); ?>"
			data-slider="<?php echo esc_attr( wp_json_encode( $slider_data ) ); ?>"
			data-total="<?php echo esc_attr( count( $testimonials ) ); ?>"
			role="region"
			aria-roledescription="<?php esc_attr_e( 'carousel', 'trustie' ); ?>"
			aria-label="<?php esc_attr_e( 'Testimonials', 'trustie' ); ?>">
			<div class="trustie-slider-track" aria-live="polite">
				<?php $slide_num = 1; foreach ( $testimonials as $testimonial ) : ?>
					<div class="trustie-slider-slide"
						role="group"
						aria-roledescription="<?php esc_attr_e( 'slide', 'trustie' ); ?>"
						aria-label="<?php
							/* translators: 1: current slide number, 2: total number of slides */
							echo esc_attr( sprintf( __( '%1$d of %2$d', 'trustie' ), $slide_num, count( $testimonials ) ) );
						?>">
						<?php
					echo wp_kses_post( $this->render_testimonial_card( $testimonial, $atts ) );
					?>
					</div>
				<?php $slide_num++; endforeach; ?>
			</div>
			<?php if ( 'yes' === $atts['arrows'] ) : ?>
				<button type="button" class="trustie-slider-prev" aria-label="<?php esc_attr_e( 'Previous testimonial', 'trustie' ); ?>">
					<span aria-hidden="true">&#8249;</span>
				</button>
				<button type="button" class="trustie-slider-next" aria-label="<?php esc_attr_e( 'Next testimonial', 'trustie' ); ?>">
					<span aria-hidden="true">&#8250;</span>
				</button>
			<?php endif; ?>
			<?php if ( 'yes' === $atts['dots'] ) : ?>
				<div class="trustie-slider-dots" role="tablist" aria-label="<?php esc_attr_e( 'Testimonial navigation', 'trustie' ); ?>"></div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render testimonial grid shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Grid HTML.
	 */
	public function render_grid_shortcode( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		$atts['layout'] = 'grid';
		return $this->render_testimonials_shortcode( $atts );
	}

	/**
	 * Render a single testimonial card.
	 *
	 * @param object $testimonial Testimonial data.
	 * @param array  $atts        Display attributes.
	 * @return string Card HTML.
	 */
	private function render_testimonial_card( $testimonial, $atts ) {
		$settings = trustie_get_settings();
		$star_color = esc_attr( $settings['star_color'] );
		$empty_color = esc_attr( $settings['star_empty_color'] );

		// Build card classes based on settings.
		$card_classes = array( 'trustie-testimonial-card' );
		if ( ! empty( $settings['enable_shadows'] ) ) {
			$card_classes[] = 'has-shadow';
		}
		if ( ! empty( $settings['enable_hover'] ) ) {
			$card_classes[] = 'has-hover';
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>">
			<?php if ( 'yes' === $atts['show_photo'] && ! empty( $testimonial['photo'] ) ) : ?>
				<div class="trustie-testimonial-photo">
					<img src="<?php echo esc_url( $testimonial['photo'] ); ?>"
						alt="<?php echo esc_attr( $testimonial['name'] ); ?>">
				</div>
			<?php endif; ?>

			<div class="trustie-testimonial-content">
				<?php if ( 'yes' === $atts['show_rating'] && ! empty( $testimonial['rating'] ) ) : ?>
					<div class="trustie-testimonial-rating">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<i class="fa-solid fa-star" style="color: <?php echo esc_attr( $i <= $testimonial['rating'] ? $star_color : $empty_color ); ?>;"></i>
						<?php endfor; ?>
					</div>
				<?php endif; ?>

				<div class="trustie-testimonial-text">
					<?php echo wp_kses_post( $testimonial['content'] ); ?>
				</div>

				<div class="trustie-testimonial-author">
					<span class="trustie-author-name"><?php echo esc_html( $testimonial['name'] ); ?></span>
					<?php if ( ! empty( $testimonial['role'] ) || ! empty( $testimonial['company'] ) ) : ?>
						<span class="trustie-author-info">
							<?php
							$info_parts = array_filter( array( $testimonial['role'], $testimonial['company'] ) );
							echo esc_html( implode( ', ', $info_parts ) );
							?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( isset( $atts['show_date'] ) && 'yes' === $atts['show_date'] && ! empty( $testimonial['date'] ) ) : ?>
					<div class="trustie-testimonial-date">
						<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $testimonial['date'] ) ) ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get testimonials.
	 *
	 * @param array $args Query arguments.
	 * @return array Testimonials data.
	 */
	public function get_testimonials( $args = array() ) {
		$defaults = array(
			'limit'    => 10,
			'orderby'  => 'date',
			'order'    => 'DESC',
			'category' => '',
		);
		$args = wp_parse_args( $args, $defaults );

		$settings = $this->get_testimonial_settings();

		// Determine post type.
		$post_type = self::POST_TYPE;
		if ( ! empty( $settings['use_external_cpt'] ) && ! empty( $settings['external_cpt'] ) ) {
			$post_type = $settings['external_cpt'];
		}

		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => $args['limit'],
			'orderby'        => $args['orderby'],
			'order'          => $args['order'],
		);

		$posts = get_posts( $query_args );
		$testimonials = array();

		foreach ( $posts as $post ) {
			$testimonials[] = $this->format_testimonial( $post, $settings );
		}

		return $testimonials;
	}

	/**
	 * Format testimonial data from post.
	 *
	 * @param WP_Post $post     Post object.
	 * @param array   $settings Testimonial settings.
	 * @return array Formatted testimonial data.
	 */
	private function format_testimonial( $post, $settings ) {
		$is_external = ! empty( $settings['use_external_cpt'] ) && ! empty( $settings['external_cpt'] );
		$field_map = $settings['field_mapping'] ?? array();

		if ( $is_external ) {
			// Use mapped fields.
			$name = ! empty( $field_map['name'] ) ? get_post_meta( $post->ID, $field_map['name'], true ) : '';
			$company = ! empty( $field_map['company'] ) ? get_post_meta( $post->ID, $field_map['company'], true ) : '';
			$role = ! empty( $field_map['role'] ) ? get_post_meta( $post->ID, $field_map['role'], true ) : '';
			$rating = ! empty( $field_map['rating'] ) ? get_post_meta( $post->ID, $field_map['rating'], true ) : 0;
			$content = ! empty( $field_map['content'] )
				? get_post_meta( $post->ID, $field_map['content'], true )
				: $post->post_content;
		} else {
			// Use Trustie fields.
			$name = get_post_meta( $post->ID, '_trustie_name', true );
			$company = get_post_meta( $post->ID, '_trustie_company', true );
			$role = get_post_meta( $post->ID, '_trustie_role', true );
			$rating = get_post_meta( $post->ID, '_trustie_rating', true );
			$content = $post->post_content;
		}

		// Get photo.
		$photo = '';
		if ( has_post_thumbnail( $post->ID ) ) {
			$photo = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
		}

		return array(
			'id'      => $post->ID,
			'name'    => $name ?: $post->post_title,
			'company' => $company,
			'role'    => $role,
			'rating'  => absint( $rating ),
			'content' => $content,
			'photo'   => $photo,
			'date'    => $post->post_date,
		);
	}

	/**
	 * Get rating distribution + total count for stats — direct meta query,
	 * avoids fetching whole testimonial objects when only ratings are needed.
	 *
	 * Used by reviews-page get_review_stats() so the breakdown bar isn't paying
	 * for name/company/role/photo lookups it never reads. Posts without a rating
	 * meta default to 5 (matches widget collect_testimonials() behaviour).
	 *
	 * @return array { 'breakdown' => array(1..5 => count), 'total' => int }
	 */
	public function get_rating_distribution() {
		$settings  = $this->get_testimonial_settings();
		$post_type = self::POST_TYPE;
		$rating_key = '_trustie_rating';
		if ( ! empty( $settings['use_external_cpt'] ) && ! empty( $settings['external_cpt'] ) ) {
			$post_type = $settings['external_cpt'];
			$field_map = $settings['field_mapping'] ?? array();
			if ( ! empty( $field_map['rating'] ) ) {
				$rating_key = $field_map['rating'];
			}
		}

		global $wpdb;

		// One grouped query for the rating distribution.
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT pm.meta_value AS rating, COUNT(*) AS cnt
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish'
			 GROUP BY pm.meta_value
			 LIMIT 100",
			$rating_key,
			$post_type
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$breakdown   = array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 );
		$with_rating = 0;
		foreach ( (array) $rows as $row ) {
			$rating = (int) $row->rating;
			if ( $rating >= 1 && $rating <= 5 ) {
				$breakdown[ $rating ] += (int) $row->cnt;
				$with_rating          += (int) $row->cnt;
			}
		}

		// Posts without a rating meta default to 5.
		$total_published = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
			$post_type
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$missing = max( 0, $total_published - $with_rating );
		if ( $missing > 0 ) {
			$breakdown[5] += $missing;
		}

		return array(
			'breakdown' => $breakdown,
			'total'     => $total_published,
		);
	}

	/**
	 * Get testimonial settings.
	 *
	 * @return array Settings.
	 */
	public function get_testimonial_settings() {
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

		$settings = get_option( 'trustie_testimonial_settings', array() );
		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Get Google Place ID.
	 *
	 * Checks multiple locations for backward compatibility.
	 *
	 * @return string Place ID or empty string.
	 */
	private function get_google_place_id() {
		// Check tracksies_settings first (where settings page saves).
		$tracksies = get_option( 'tracksies_settings', array() );
		if ( ! empty( $tracksies['google_place_id'] ) ) {
			return $tracksies['google_place_id'];
		}

		// Fall back to trustie_settings.
		$trustie = get_option( 'trustie_settings', array() );
		if ( ! empty( $trustie['google_place_id'] ) ) {
			return $trustie['google_place_id'];
		}

		// Fall back to old trustie_google_settings for very old installations.
		$google = get_option( 'trustie_google_settings', array() );
		return $google['google_place_id'] ?? '';
	}

	/**
	 * Add admin columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_admin_columns( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;

			if ( 'title' === $key ) {
				$new_columns['trustie_rating'] = __( 'Rating', 'trustie' );
				$new_columns['trustie_author'] = __( 'Author', 'trustie' );
			}
		}

		return $new_columns;
	}

	/**
	 * Render admin columns.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_admin_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'trustie_rating':
				$rating = absint( get_post_meta( $post_id, '_trustie_rating', true ) );
				if ( $rating ) {
					// Use Unicode glyphs (★ filled, ☆ empty) so the column renders on
					// the stock WP post-list page without depending on Font Awesome,
					// which isn't enqueued there.
					$settings = trustie_get_settings();
					echo '<span style="color: ' . esc_attr( $settings['star_color'] ) . ';">';
					echo esc_html( str_repeat( '★', $rating ) );
					echo '</span>';
					echo esc_html( str_repeat( '☆', 5 - $rating ) );
				} else {
					echo '&mdash;';
				}
				break;

			case 'trustie_author':
				$name = get_post_meta( $post_id, '_trustie_name', true );
				$email = get_post_meta( $post_id, '_trustie_email', true );
				$company = get_post_meta( $post_id, '_trustie_company', true );

				echo '<strong>' . esc_html( $name ) . '</strong>';
				if ( $email ) {
					echo '<br><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
				}
				if ( $company ) {
					echo '<br><em>' . esc_html( $company ) . '</em>';
				}
				break;
		}
	}

	/**
	 * Add meta boxes.
	 */
	public function add_meta_boxes() {
		add_meta_box(
			'trustie_testimonial_details',
			__( 'Testimonial Details', 'trustie' ),
			array( $this, 'render_details_meta_box' ),
			self::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Render testimonial details meta box.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render_details_meta_box( $post ) {
		wp_nonce_field( 'trustie_testimonial_meta', 'trustie_testimonial_meta_nonce' );

		$name = get_post_meta( $post->ID, '_trustie_name', true );
		$email = get_post_meta( $post->ID, '_trustie_email', true );
		$company = get_post_meta( $post->ID, '_trustie_company', true );
		$role = get_post_meta( $post->ID, '_trustie_role', true );
		$website = get_post_meta( $post->ID, '_trustie_website', true );
		$rating = get_post_meta( $post->ID, '_trustie_rating', true );
		?>
		<p>
			<label for="trustie_name"><strong><?php esc_html_e( 'Name', 'trustie' ); ?></strong></label>
			<input type="text" id="trustie_name" name="trustie_name" value="<?php echo esc_attr( $name ); ?>" class="widefat">
		</p>
		<p>
			<label for="trustie_email"><strong><?php esc_html_e( 'Email', 'trustie' ); ?></strong></label>
			<input type="email" id="trustie_email" name="trustie_email" value="<?php echo esc_attr( $email ); ?>" class="widefat">
		</p>
		<p>
			<label for="trustie_company"><strong><?php esc_html_e( 'Company', 'trustie' ); ?></strong></label>
			<input type="text" id="trustie_company" name="trustie_company" value="<?php echo esc_attr( $company ); ?>" class="widefat">
		</p>
		<p>
			<label for="trustie_role"><strong><?php esc_html_e( 'Role/Title', 'trustie' ); ?></strong></label>
			<input type="text" id="trustie_role" name="trustie_role" value="<?php echo esc_attr( $role ); ?>" class="widefat">
		</p>
		<p>
			<label for="trustie_website"><strong><?php esc_html_e( 'Website', 'trustie' ); ?></strong></label>
			<input type="url" id="trustie_website" name="trustie_website" value="<?php echo esc_attr( $website ); ?>" class="widefat">
		</p>
		<p>
			<label for="trustie_rating"><strong><?php esc_html_e( 'Rating', 'trustie' ); ?></strong></label>
			<select id="trustie_rating" name="trustie_rating" class="widefat">
				<option value="0" <?php selected( $rating, 0 ); ?>><?php esc_html_e( 'No rating', 'trustie' ); ?></option>
				<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
					<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $rating, $i ); ?>>
						<?php echo esc_html( str_repeat( '★', $i ) . str_repeat( '☆', 5 - $i ) ); ?>
					</option>
				<?php endfor; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Save meta boxes.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_meta_boxes( $post_id ) {
		if ( ! isset( $_POST['trustie_testimonial_meta_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified below.
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['trustie_testimonial_meta_nonce'] ) ), 'trustie_testimonial_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'trustie_name'    => '_trustie_name',
			'trustie_email'   => '_trustie_email',
			'trustie_company' => '_trustie_company',
			'trustie_role'    => '_trustie_role',
			'trustie_website' => '_trustie_website',
			'trustie_rating'  => '_trustie_rating',
		);

		foreach ( $fields as $input => $meta_key ) {
			if ( isset( $_POST[ $input ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $input ] ) );

				if ( $input === 'trustie_email' ) {
					$value = sanitize_email( $value );
				} elseif ( $input === 'trustie_website' ) {
					$value = esc_url_raw( $value );
				} elseif ( $input === 'trustie_rating' ) {
					$value = absint( $value );
				} else {
					$value = sanitize_text_field( $value );
				}

				update_post_meta( $post_id, $meta_key, $value );
			}
		}
	}

	/**
	 * Get available testimonial plugins for import.
	 *
	 * @return array List of detectable testimonial plugins.
	 */
	public static function get_importable_plugins() {
		$plugins = array();

		// Strong Testimonials.
		if ( post_type_exists( 'wpm-testimonial' ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time admin import detection.
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'wpm-testimonial' AND post_status = 'publish'" );
			if ( $count > 0 ) {
				$plugins['strong-testimonials'] = array(
					'name'      => 'Strong Testimonials',
					'post_type' => 'wpm-testimonial',
					'count'     => $count,
				);
			}
		}

		// Jeeiteng Starter Sites / Starter Templates testimonial CPT.
		if ( post_type_exists( 'starter-testimonial' ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time admin import detection.
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'starter-testimonial' AND post_status = 'publish'" );
			if ( $count > 0 ) {
				$plugins['starter-templates'] = array(
					'name'      => 'Starter Templates',
					'post_type' => 'starter-testimonial',
					'count'     => $count,
				);
			}
		}

		// Testimonial Rotator.
		if ( post_type_exists( 'developer-developer' ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time admin import detection.
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'developer-developer' AND post_status = 'publish'" );
			if ( $count > 0 ) {
				$plugins['developer-developer'] = array(
					'name'      => 'Testimonial Rotator',
					'post_type' => 'developer-developer',
					'count'     => $count,
				);
			}
		}

		// Easy Testimonials.
		if ( post_type_exists( 'developer' ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time admin import detection.
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'developer' AND post_status = 'publish'" );
			if ( $count > 0 ) {
				$plugins['easy-testimonials'] = array(
					'name'      => 'Easy Testimonials',
					'post_type' => 'developer',
					'count'     => $count,
				);
			}
		}

		// Jeeiteng starter testimonials.
		if ( post_type_exists( 'developer' ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time admin import detection.
			$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'developer' AND post_status = 'publish'" );
			if ( $count > 0 ) {
				$plugins['developer-developer'] = array(
					'name'      => 'Developer Developer',
					'post_type' => 'developer',
					'count'     => $count,
				);
			}
		}

		return $plugins;
	}

	/**
	 * Import testimonials from another plugin.
	 *
	 * @param string $source    Source plugin key.
	 * @param bool   $keep_original Whether to keep original posts.
	 * @return int Number imported.
	 */
	public function import_from_plugin( $source, $keep_original = true ) {
		$plugins = self::get_importable_plugins();

		if ( ! isset( $plugins[ $source ] ) ) {
			return 0;
		}

		$plugin = $plugins[ $source ];
		$imported = 0;

		$posts = get_posts( array(
			'post_type'      => $plugin['post_type'],
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		) );

		foreach ( $posts as $post ) {
			// Map fields based on source plugin.
			$testimonial_data = $this->map_import_fields( $post, $source );

			// Create new testimonial.
			$new_post_id = wp_insert_post( array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => $post->post_title,
				'post_content' => $post->post_content,
			) );

			if ( ! is_wp_error( $new_post_id ) ) {
				// Save meta.
				foreach ( $testimonial_data as $key => $value ) {
					update_post_meta( $new_post_id, '_trustie_' . $key, $value );
				}

				// Copy featured image.
				$thumbnail_id = get_post_thumbnail_id( $post->ID );
				if ( $thumbnail_id ) {
					set_post_thumbnail( $new_post_id, $thumbnail_id );
				}

				$imported++;

				// Optionally delete original.
				if ( ! $keep_original ) {
					wp_delete_post( $post->ID, true );
				}
			}
		}

		return $imported;
	}

	/**
	 * Map import fields from source plugin.
	 *
	 * @param WP_Post $post   Post object.
	 * @param string  $source Source plugin key.
	 * @return array Mapped field data.
	 */
	private function map_import_fields( $post, $source ) {
		$data = array(
			'name'    => $post->post_title,
			'email'   => '',
			'company' => '',
			'role'    => '',
			'rating'  => 5,
			'website' => '',
		);

		switch ( $source ) {
			case 'strong-testimonials':
				$data['name'] = get_post_meta( $post->ID, 'client_name', true ) ?: $post->post_title;
				$data['company'] = get_post_meta( $post->ID, 'company_name', true );
				$data['website'] = get_post_meta( $post->ID, 'company_website', true );
				$data['email'] = get_post_meta( $post->ID, 'email', true );
				$rating = get_post_meta( $post->ID, 'rating', true );
				$data['rating'] = $rating ? absint( $rating ) : 5;
				break;

			case 'easy-testimonials':
				$data['name'] = get_post_meta( $post->ID, '_jeeiteng_client_name', true ) ?: $post->post_title;
				$data['company'] = get_post_meta( $post->ID, '_jeeiteng_client_company', true );
				$data['role'] = get_post_meta( $post->ID, '_jeeiteng_client_position', true );
				$rating = get_post_meta( $post->ID, '_jeeiteng_rating', true );
				$data['rating'] = $rating ? absint( $rating ) : 5;
				break;
		}

		return $data;
	}

}
