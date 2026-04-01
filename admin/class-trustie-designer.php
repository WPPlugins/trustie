<?php
/**
 * Trustie Free Designer Integration
 *
 * Registers Trustie-specific previews and sections with the shared Designer API.
 * This class only runs when another plugin (Woo, Pro, Pipesie) provides the Designer.
 * When Trustie Free runs standalone, the Trustie_Settings class uses designer.php directly.
 *
 * @package Trustie
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trustie Designer Integration class.
 */
class Trustie_Designer {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Designer
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Designer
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
		// Only register extensions if the shared Designer API exists.
		// This means another plugin (Woo, Pro, Pipesie) is providing the Designer.
		if ( ! function_exists( 'tracksies_designer_api' ) ) {
			return;
		}

		add_action( 'init', array( $this, 'register_designer_extensions' ), 20 );
	}

	/**
	 * Register Trustie's extensions with the unified Designer.
	 */
	public function register_designer_extensions() {
		// Register Trustie-specific previews (review card, widget).
		add_filter( 'tracksies_designer_previews', array( $this, 'add_trustie_previews' ), 30 );
	}

	/**
	 * Add Trustie-specific preview types.
	 *
	 * @param array $previews Existing previews.
	 * @return array Modified previews.
	 */
	public function add_trustie_previews( $previews ) {
		// Review Card preview.
		$previews['review_card'] = array(
			'id'       => 'review_card',
			'group'    => 'frontend',
			'label'    => __( 'Review Card', 'trustie' ),
			'priority' => 10,
			'callback' => array( $this, 'render_preview_review_card' ),
		);

		// Floating Widget preview.
		$previews['widget'] = array(
			'id'       => 'widget',
			'group'    => 'frontend',
			'label'    => __( 'Reviews Widget', 'trustie' ),
			'priority' => 15,
			'callback' => array( $this, 'render_preview_widget' ),
		);

		// Testimonial Card preview.
		$previews['testimonial'] = array(
			'id'       => 'testimonial',
			'group'    => 'frontend',
			'label'    => __( 'Testimonial', 'trustie' ),
			'priority' => 20,
			'callback' => array( $this, 'render_preview_testimonial' ),
		);

		// Review Request Email preview.
		$previews['review_request_email'] = array(
			'id'       => 'review_request_email',
			'group'    => 'emails',
			'label'    => __( 'Review Request', 'trustie' ),
			'priority' => 10,
			'callback' => array( $this, 'render_preview_review_request_email' ),
		);

		return $previews;
	}

	/**
	 * Render review card preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_review_card( $settings ) {
		ob_start();
		$template = TRUSTIE_PLUGIN_DIR . 'admin/views/designer-previews/review-card.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render floating widget preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_widget( $settings ) {
		$header_bg   = $settings['colours']['widget_header_bg'] ?? $settings['colours']['primary'] ?? '#3b82f6';
		$header_text = $settings['colours']['widget_header_text'] ?? '#ffffff';
		$star_color  = $settings['colours']['stars'] ?? '#f59e0b';

		ob_start();
		?>
		<div style="display: flex; gap: 0; max-width: 100%;">
			<!-- Tab -->
			<div style="
				writing-mode: vertical-rl;
				padding: 16px 10px;
				border-radius: 8px 0 0 8px;
				display: flex;
				align-items: center;
				gap: 8px;
				font-weight: 600;
				font-size: 14px;
				background: <?php echo esc_attr( $header_bg ); ?>;
				color: <?php echo esc_attr( $header_text ); ?>;
			">
				<i class="fa-solid fa-star"></i>
				<?php esc_html_e( 'Reviews', 'trustie' ); ?>
			</div>

			<!-- Panel -->
			<div style="background: #fff; border-radius: 0 12px 12px 0; width: 280px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
				<!-- Header -->
				<div style="
					padding: 14px 16px;
					display: flex;
					justify-content: space-between;
					align-items: center;
					font-weight: 600;
					border-radius: 0 12px 0 0;
					background: <?php echo esc_attr( $header_bg ); ?>;
					color: <?php echo esc_attr( $header_text ); ?>;
				">
					<span><i class="fa-solid fa-comments" style="margin-right: 8px;"></i><?php esc_html_e( 'Customer Reviews', 'trustie' ); ?></span>
					<i class="fa-solid fa-xmark" style="opacity: 0.7;"></i>
				</div>

				<!-- Content -->
				<div style="padding: 16px;">
					<!-- Rating Summary -->
					<div style="text-align: center; margin-bottom: 16px;">
						<div style="font-size: 28px; font-weight: 700;">4.8</div>
						<div style="font-size: 16px; color: <?php echo esc_attr( $star_color ); ?>;">
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star-half-stroke"></i>
						</div>
						<div style="font-size: 12px; color: var(--tracksies-color-text-light, #6b7280); margin-top: 4px;">
							<?php esc_html_e( 'Based on 24 reviews', 'trustie' ); ?>
						</div>
					</div>

					<!-- Sample Review -->
					<div style="padding: 12px; background: var(--tracksies-color-surface, #f9fafb); border-radius: 8px;">
						<div style="font-size: 14px; color: <?php echo esc_attr( $star_color ); ?>; margin-bottom: 6px;">
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
							<i class="fa-solid fa-star"></i>
						</div>
						<p style="margin: 0 0 6px; font-size: 13px; color: var(--tracksies-color-text, #374151);">
							"<?php esc_html_e( 'Amazing quality and fast shipping!', 'trustie' ); ?>"
						</p>
						<span style="font-size: 12px; color: var(--tracksies-color-text-light, #6b7280);">— Sarah M.</span>
					</div>
				</div>

				<!-- Footer -->
				<div style="padding: 12px 16px; border-top: 1px solid var(--tracksies-color-border, #e2e8f0); text-align: center;">
					<a href="#" style="font-size: 13px; font-weight: 500; text-decoration: none; color: var(--tracksies-color-primary, #3b82f6);">
						<?php esc_html_e( 'More Reviews', 'trustie' ); ?>
						<i class="fa-solid fa-arrow-right" style="margin-left: 4px;"></i>
					</a>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render testimonial preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_testimonial( $settings ) {
		ob_start();
		$template = TRUSTIE_PLUGIN_DIR . 'admin/views/designer-previews/testimonial-card.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render review request email preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_review_request_email( $settings ) {
		ob_start();
		$template = TRUSTIE_PLUGIN_DIR . 'admin/views/designer-previews/review-request-email.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}
}

// Initialize on plugins_loaded after the Designer API is available.
add_action( 'plugins_loaded', array( 'Trustie_Designer', 'get_instance' ), 25 );
