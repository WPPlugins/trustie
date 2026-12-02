<?php
/**
 * Reviews & Ratings display system.
 *
 * Displays WooCommerce reviews (wp_comments) with enhanced shortcodes.
 * Standalone - no dependency on Tracksies HQ.
 *
 * @package Trustie
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Trustie_Display' ) ) {
	return;
}

/**
 * Trustie Display class.
 */
class Trustie_Display {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Display
	 */
	private static $instance = null;

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Display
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
		$this->settings = trustie_get_settings();

		// Trustie ALWAYS handles reviews. Register shortcodes unconditionally.
		$this->register_shortcodes();
		$this->register_hooks();
	}

	/**
	 * Check if a feature is enabled.
	 *
	 * Uses the feature toggle system when available (Tracksies HQ active),
	 * otherwise falls back to local settings.
	 *
	 * @param string $feature Feature name (without plugin prefix).
	 * @return bool True if feature is enabled.
	 */
	private function is_feature_enabled( $feature ) {
		// Check via shared feature system if available.
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			return tracksies_feature_enabled( 'trustie_free.' . $feature );
		}

		// Fallback to local settings.
		$settings = get_option( 'trustie_settings', array() );
		$key = 'enable_' . $feature;
		return isset( $settings[ $key ] ) ? (bool) $settings[ $key ] : true;
	}

	/**
	 * Register shortcodes.
	 */
	private function register_shortcodes() {
		add_shortcode( 'trustie_rating', array( $this, 'shortcode_rating' ) );
		add_shortcode( 'trustie_rating_badge', array( $this, 'shortcode_rating_badge' ) );
		add_shortcode( 'trustie_loop_stars', array( $this, 'shortcode_loop_stars' ) );
		add_shortcode( 'trustie_reviews', array( $this, 'shortcode_reviews' ) );
		add_shortcode( 'trustie_all_reviews', array( $this, 'shortcode_all_reviews' ) );
		add_shortcode( 'trustie_review_form', array( $this, 'shortcode_review_form' ) );

		// Reviews-page: Pro's Trustie_Pro_Reviews_Page handler localizes
		// `tracksiesReviewsPage` (ajaxUrl/nonce/i18n) which the reviews-page.js
		// AJAX loader requires. Defer to Pro when it's active — otherwise
		// Trustie_Display's handler wins by load order (Pro bundles testimonials
		// last) and the JS errors with "tracksiesReviewsPage is not defined".
		// Same gate pattern as the bundled Trustie_Reviews_Page class.
		if ( ! class_exists( 'Trustie_Pro_Reviews_Page' ) ) {
			add_shortcode( 'trustie_reviews_page', array( $this, 'shortcode_reviews_page' ) );
		}

		// Legacy shortcode aliases for backwards compatibility.
		add_shortcode( 'tracksies_rating', array( $this, 'shortcode_rating' ) );
		add_shortcode( 'tracksies_rating_badge', array( $this, 'shortcode_rating_badge' ) );
		add_shortcode( 'tracksies_loop_stars', array( $this, 'shortcode_loop_stars' ) );
		add_shortcode( 'tracksies_reviews', array( $this, 'shortcode_reviews' ) );
		add_shortcode( 'tracksies_all_reviews', array( $this, 'shortcode_all_reviews' ) );
		add_shortcode( 'tracksies_review_form', array( $this, 'shortcode_review_form' ) );
		if ( ! class_exists( 'Trustie_Pro_Reviews_Page' ) ) {
			add_shortcode( 'tracksies_reviews_page', array( $this, 'shortcode_reviews_page' ) );
		}
	}

	/**
	 * Register hooks.
	 */
	private function register_hooks() {
		// Enqueue frontend styles when shortcodes are used.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_styles' ) );

		// Allow HQ/Brand Hub to override if present.
		add_filter( 'trustie_settings', array( $this, 'maybe_use_brand_hub' ) );

		// Trustie ALWAYS handles reviews, even when WooCommerce is active.
		// Replace default WooCommerce rating display with our styled version.
		add_filter( 'woocommerce_product_get_rating_html', array( $this, 'filter_rating_html' ), 10, 3 );

		// Remove WooCommerce's default reviews system completely.
		add_action( 'init', array( $this, 'remove_woocommerce_reviews' ) );

		// Replace WooCommerce reviews tab with ours.
		add_filter( 'woocommerce_product_tabs', array( $this, 'replace_reviews_tab' ), 98 );

		// Style the single product rating and review form.
		add_action( 'wp_head', array( $this, 'output_custom_css' ) );

		// Add schema markup for reviews.
		add_action( 'wp_footer', array( $this, 'output_review_schema' ) );

		// Add floating reviews widget (priority 5 ensures it renders before scripts).
		add_action( 'wp_footer', array( $this, 'render_floating_widget' ), 5 );

		// Auto-inject reviews on designated reviews page.
		add_filter( 'the_content', array( $this, 'maybe_inject_reviews_page_content' ) );

		// Enqueue styles early for designated reviews page (before wp_head completes).
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_reviews_page_styles' ) );

		// Standalone /reviews/ routing when WooCommerce is not providing it.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'init', array( $this, 'register_reviews_endpoint' ) );
			add_filter( 'query_vars', array( $this, 'register_reviews_query_var' ) );
			add_filter( 'template_include', array( $this, 'reviews_template' ) );
		}
	}

	/**
	 * Enqueue styles early for designated reviews page.
	 *
	 * The the_content filter runs after wp_head, so styles enqueued there
	 * are too late. This hook ensures styles load in the head.
	 */
	public function maybe_enqueue_reviews_page_styles() {
		if ( ! is_singular( 'page' ) ) {
			return;
		}

		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$reviews_page_id = ! empty( $layout_settings['reviews_page_id'] ) ? absint( $layout_settings['reviews_page_id'] ) : 0;

		if ( $reviews_page_id && get_the_ID() === $reviews_page_id ) {
			$this->enqueue_styles();
		}
	}

	/**
	 * Auto-inject reviews content on the designated reviews page.
	 *
	 * When a page is selected as the "Reviews Page" in settings, this filter
	 * automatically displays the reviews shortcode content on that page.
	 *
	 * @param string $content The page content.
	 * @return string Modified content with reviews.
	 */
	public function maybe_inject_reviews_page_content( $content ) {
		// Only run on singular pages in the main query.
		if ( ! is_singular( 'page' ) || ! is_main_query() || is_admin() ) {
			return $content;
		}

		// Check if this is the designated reviews page.
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$reviews_page_id = ! empty( $layout_settings['reviews_page_id'] ) ? absint( $layout_settings['reviews_page_id'] ) : 0;

		if ( ! $reviews_page_id || get_the_ID() !== $reviews_page_id ) {
			return $content;
		}

		// Check if the page already has the shortcode (don't inject twice).
		if ( has_shortcode( $content, 'trustie_reviews_page' ) || has_shortcode( $content, 'trustie_all_reviews' ) ) {
			return $content;
		}

		// Get layout settings for the reviews page.
		$columns      = ! empty( $layout_settings['reviews_page_columns'] ) ? absint( $layout_settings['reviews_page_columns'] ) : 2;
		$show_sources = ! empty( $layout_settings['reviews_show_sources'] );

		// Render the reviews page via shortcode.
		$shortcode = sprintf(
			'[trustie_reviews_page columns="%d" show_tabs="%s"]',
			$columns,
			$show_sources ? 'true' : 'false'
		);

		// Replace page content with reviews (designated reviews page shows only reviews).
		return do_shortcode( $shortcode );
	}

	/**
	 * Remove WooCommerce's default reviews elements.
	 */
	public function remove_woocommerce_reviews() {
		// Remove the review count link next to rating on single product.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );

		// Don't add our rating if HQ's Tracksies_Reviews handles it (prevents duplicates).
		if ( class_exists( 'Tracksies_Reviews', false ) ) {
			return;
		}

		// Add our rating in its place.
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_product_rating' ), 10 );
	}

	/**
	 * Get accurate review count and rating for a product.
	 *
	 * WooCommerce caches review_count and average_rating in post meta.
	 * If the cache is stale (returns 0 when reviews exist), this method
	 * queries approved review comments directly and updates the cache.
	 *
	 * @param WC_Product $product Product object.
	 * @return array { rating: float, count: int }
	 */
	private function get_verified_review_data( $product ) {
		$rating = (float) $product->get_average_rating();
		$count  = (int) $product->get_review_count();

		if ( $count < 1 ) {
			$count = (int) get_comments( array(
				'post_id' => $product->get_id(),
				'type'    => 'review',
				'status'  => 'approve',
				'count'   => true,
			) );

			if ( $count > 0 ) {
				$comments     = get_comments( array(
					'post_id' => $product->get_id(),
					'type'    => 'review',
					'status'  => 'approve',
				) );
				$total_rating = 0;
				foreach ( $comments as $comment ) {
					$total_rating += (int) get_comment_meta( $comment->comment_ID, 'rating', true );
				}
				$rating = $count > 0 ? round( $total_rating / $count, 2 ) : 0;

				update_post_meta( $product->get_id(), '_wc_review_count', $count );
				update_post_meta( $product->get_id(), '_wc_average_rating', $rating );
			}
		}

		return array(
			'rating' => $rating,
			'count'  => $count,
		);
	}

	/**
	 * Display rating on single product page.
	 */
	public function single_product_rating() {
		global $product;

		if ( ! $product || ! wc_review_ratings_enabled() ) {
			return;
		}

		$data   = $this->get_verified_review_data( $product );
		$rating = $data['rating'];
		$count  = $data['count'];

		if ( $count < 1 ) {
			return;
		}

		$this->enqueue_styles();

		echo '<div class="trustie-product-rating">';
		echo wp_kses_post( $this->render_rating( $rating, $count, array(
			'show_count' => true,
			'link'       => '#reviews',
		) ) );
		echo '</div>';
	}

	/**
	 * Replace WooCommerce reviews tab with ours.
	 *
	 * @param array $tabs Product tabs.
	 * @return array Modified tabs.
	 */
	public function replace_reviews_tab( $tabs ) {
		// Don't add our tab if HQ's Tracksies_Reviews handles it (prevents duplicate tabs).
		if ( class_exists( 'Tracksies_Reviews', false ) ) {
			return $tabs;
		}

		global $product;

		// Remove default reviews tab.
		unset( $tabs['reviews'] );

		// Add our reviews tab.
		$count = 0;
		if ( $product ) {
			$data  = $this->get_verified_review_data( $product );
			$count = $data['count'];
		}

		$tabs['trustie_reviews'] = array(
			/* translators: %d: number of reviews */
			'title'    => sprintf( __( 'Reviews (%d)', 'trustie' ), $count ),
			'priority' => 30,
			'callback' => array( $this, 'render_reviews_tab' ),
		);

		return $tabs;
	}

	/**
	 * Render reviews tab content.
	 */
	public function render_reviews_tab() {
		global $product;

		if ( ! $product ) {
			return;
		}

		$this->enqueue_styles();

		// Email links and the stars point at #reviews, inside this tab.
		if ( function_exists( 'trustie_free_enqueue_review_anchor_script' ) ) {
			trustie_free_enqueue_review_anchor_script();
		}

		$reviews = $this->get_product_reviews( $product->get_id(), array(
			'number' => 10,
		) );

		// Apply Card Layout / Card Columns settings.
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$layout          = in_array( $layout_settings['testimonials_page_layout'] ?? 'grid', array( 'grid', 'masonry' ), true )
			? ( $layout_settings['testimonials_page_layout'] ?? 'grid' )
			: 'grid';
		$cols_desktop    = max( 1, min( 4, absint( $layout_settings['testimonials_page_columns'] ?? 2 ) ) );
		$cols_tablet     = max( 1, min( 3, absint( $layout_settings['testimonials_page_columns_tablet'] ?? 2 ) ) );
		$cols_mobile     = max( 1, min( 2, absint( $layout_settings['testimonials_page_columns_mobile'] ?? 1 ) ) );
		$grid_classes    = 'trustie-reviews-list trustie-all-reviews tracksies-reviews-grid trustie-columns-' . $cols_desktop;
		if ( 'masonry' === $layout ) {
			$grid_classes .= ' trustie-layout-masonry';
		}
		$grid_style = sprintf(
			'--trustie-cols-desktop: %d; --trustie-cols-tablet: %d; --trustie-cols-mobile: %d;',
			$cols_desktop,
			$cols_tablet,
			$cols_mobile
		);

		?>
		<div class="trustie-reviews-section" id="reviews">
			<?php $this->render_review_summary( $product ); ?>

			<div class="<?php echo esc_attr( $grid_classes ); ?>" style="<?php echo esc_attr( $grid_style ); ?>">
				<?php if ( ! empty( $reviews ) ) : ?>
					<?php foreach ( $reviews as $review ) : ?>
						<?php
						$product_obj  = wc_get_product( $review->comment_post_ID );
						echo wp_kses_post( trustie_card_renderer()->render( array(
							'id'           => absint( $review->comment_ID ),
							'type'         => 'product',
							'rating'       => (int) get_comment_meta( $review->comment_ID, 'rating', true ),
							'title'        => get_comment_meta( $review->comment_ID, '_trustie_title', true ) ?: '',
							'content'      => $review->comment_content,
							'author'       => $review->comment_author,
							'verified'     => (bool) get_comment_meta( $review->comment_ID, 'verified', true ),
							'date'         => intval( strtotime( $review->comment_date ) ),
							'date_display' => get_comment_date( get_option( 'date_format' ), $review ),
						), array(
							'show_product' => false,
							'show_source'  => false,
							'show_helpful' => false,
						) ) );
						?>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="trustie-no-reviews"><?php esc_html_e( 'No reviews yet. Be the first to review this product!', 'trustie' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( comments_open( $product->get_id() ) ) : ?>
				<?php $this->render_review_form( $product ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Output custom CSS for WooCommerce elements.
	 * Uses CSS variables from Brand Hub for consistency.
	 */
	public function output_custom_css() {
		// WooCommerce functions - only run when WooCommerce is active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( ! is_singular( 'product' ) && ! is_shop() && ! is_product_category() ) {
			return;
		}

		$css = '/* WooCommerce star rating display - uses Brand Hub CSS variables */
			.woocommerce .star-rating {
				color: var(--tracksies-rating-star-color);
			}
			.woocommerce .star-rating::before {
				color: var(--tracksies-rating-star-empty);
			}
			/* Comment form rating stars */
			.woocommerce #review_form #respond .comment-form-rating .stars a {
				color: var(--tracksies-rating-star-empty);
			}
			.woocommerce #review_form #respond .comment-form-rating .stars a:hover,
			.woocommerce #review_form #respond .comment-form-rating .stars a.active {
				color: var(--tracksies-rating-star-color);
			}
			.woocommerce #review_form #respond .comment-form-rating .stars.selected a.active ~ a {
				color: var(--tracksies-rating-star-empty);
			}
			.woocommerce #review_form #respond .comment-form-rating .stars.selected a {
				color: var(--tracksies-rating-star-color);
			}
			/* p.stars (alternative WC rating structure) */
			.woocommerce p.stars a {
				color: var(--tracksies-rating-star-empty);
			}
			.woocommerce p.stars a:hover,
			.woocommerce p.stars a.active {
				color: var(--tracksies-rating-star-color);
			}
			.woocommerce p.stars.selected a.active ~ a {
				color: var(--tracksies-rating-star-empty);
			}
			.woocommerce p.stars.selected a {
				color: var(--tracksies-rating-star-color);
			}
			/* Review form submit button */
			.woocommerce #review_form #respond .form-submit input[type="submit"] {
				background-color: var(--tracksies-button-primary-bg, var(--tracksies-color-primary));
				border-color: var(--tracksies-button-primary-bg, var(--tracksies-color-primary));
				color: var(--tracksies-button-primary-text, #fff);
			}
			.woocommerce #review_form #respond .form-submit input[type="submit"]:hover {
				background-color: var(--tracksies-color-secondary, var(--tracksies-button-primary-bg, #005d8c));
				border-color: var(--tracksies-color-secondary, var(--tracksies-button-primary-bg, #005d8c));
			}
			/* Review list stars */
			.woocommerce-Reviews .star-rating {
				color: var(--tracksies-rating-star-color);
			}';

		wp_add_inline_style( 'trustie-reviews', wp_kses( $css, array() ) );
	}

	/**
	 * Output JSON-LD schema markup for product reviews.
	 */
	public function output_review_schema() {
		// WooCommerce functions - only run when WooCommerce is active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		global $product;

		if ( ! $product || ! $product instanceof WC_Product ) {
			$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce global variable.
		}

		if ( ! $product ) {
			return;
		}

		$data   = $this->get_verified_review_data( $product );
		$rating = $data['rating'];
		$count  = $data['count'];

		// Only output schema if there are reviews.
		if ( $count < 1 ) {
			return;
		}

		// Cache the rendered JSON-LD per product. Schema only changes when
		// reviews change — a 15-min TTL caps staleness without requiring
		// per-product cache busting from every review hook. JSON-LD consumers
		// tolerate 15-min lag fine.
		$cache_key = 'trustie_schema_' . $product->get_id();
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			wp_print_inline_script_tag( $cached, array( 'type' => 'application/ld+json' ) );
			return;
		}

		// Get reviews for individual review schema.
		$reviews = $this->get_product_reviews( $product->get_id(), array(
			'number' => 10,
		) );

		// Build the schema.
		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Product',
			'name'     => $product->get_name(),
			'image'    => wp_get_attachment_url( $product->get_image_id() ),
			'sku'      => $product->get_sku(),
		);

		// Add description if available.
		$description = $product->get_short_description();
		if ( empty( $description ) ) {
			$description = $product->get_description();
		}
		if ( ! empty( $description ) ) {
			$schema['description'] = wp_strip_all_tags( $description );
		}

		// Add aggregate rating.
		$schema['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => number_format( $rating, 1 ),
			'bestRating'  => '5',
			'worstRating' => '1',
			'reviewCount' => $count,
		);

		// Add individual reviews.
		if ( ! empty( $reviews ) ) {
			$schema['review'] = array();

			foreach ( $reviews as $review ) {
				$review_rating = get_comment_meta( $review->comment_ID, 'rating', true );

				$review_schema = array(
					'@type'         => 'Review',
					'author'        => array(
						'@type' => 'Person',
						'name'  => $review->comment_author,
					),
					'datePublished' => get_comment_date( 'c', $review ),
					'reviewBody'    => wp_strip_all_tags( $review->comment_content ),
				);

				if ( $review_rating ) {
					$review_schema['reviewRating'] = array(
						'@type'       => 'Rating',
						'ratingValue' => $review_rating,
						'bestRating'  => '5',
						'worstRating' => '1',
					);
				}

				$schema['review'][] = $review_schema;
			}
		}

		// Add offers if product has a price.
		if ( $product->get_price() ) {
			$schema['offers'] = array(
				'@type'           => 'Offer',
				'url'             => get_permalink( $product->get_id() ),
				'priceCurrency'   => get_woocommerce_currency(),
				'price'           => $product->get_price(),
				'availability'    => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition'   => 'https://schema.org/NewCondition',
			);
		}

		$schema_json = wp_json_encode( $schema );
		set_transient( $cache_key, $schema_json, 15 * MINUTE_IN_SECONDS );

		wp_print_inline_script_tag( $schema_json, array( 'type' => 'application/ld+json' ) );
	}

	/**
	 * Check if parent plugin (Tracksies HQ) is active.
	 *
	 * @return bool True if parent plugin handles display.
	 */
	private function has_parent_plugin() {
		// Trustie ALWAYS handles reviews display, even when Woo is active.
		// Woo provides customer intelligence, Trustie provides reviews.
		return false;
	}

	/**
	 * Check if floating widget is enabled.
	 *
	 * Delegates to shared Trustie_Widget class.
	 *
	 * @return bool True if floating widget is enabled.
	 */
	private function is_floating_widget_enabled() {
		if ( class_exists( 'Trustie_Widget' ) ) {
			return Trustie_Widget::get_instance()->is_enabled();
		}
		return false;
	}

	/**
	 * Filter WooCommerce rating HTML.
	 *
	 * @param string $html   Default rating HTML.
	 * @param float  $rating Product rating.
	 * @param int    $count  Review count.
	 * @return string Modified rating HTML.
	 */
	public function filter_rating_html( $html, $rating, $count ) {
		// If WC's cached rating/count is stale, try to recalculate.
		if ( ( $rating <= 0 || $count < 1 ) ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				$data   = $this->get_verified_review_data( $product );
				$rating = $data['rating'];
				$count  = $data['count'];
			}
		}

		if ( $rating <= 0 ) {
			return $html;
		}

		$this->enqueue_styles();

		return $this->render_rating( $rating, $count, array(
			'show_count' => $this->get_settings()['show_count'],
		) );
	}


	/**
	 * Maybe use Brand Hub settings if HQ is active.
	 *
	 * @param array $settings Current settings.
	 * @return array Settings (possibly from Brand Hub).
	 */
	public function maybe_use_brand_hub( $settings ) {
		// If HQ's Brand Hub is available, use its settings.
		if ( class_exists( 'Tracksies_Brand_Hub' ) && method_exists( 'Tracksies_Brand_Hub', 'get_instance' ) ) {
			$brand_hub = Tracksies_Brand_Hub::get_instance();
			if ( method_exists( $brand_hub, 'get_rating_settings' ) ) {
				$hub_settings = $brand_hub->get_rating_settings();
				$settings = wp_parse_args( $hub_settings, $settings );
			}
		}
		return $settings;
	}

	/**
	 * Get settings (with Brand Hub override if available).
	 *
	 * @return array Settings.
	 */
	private function get_settings() {
		return apply_filters( 'trustie_settings', $this->settings );
	}

	/**
	 * Maybe enqueue frontend styles.
	 */
	public function maybe_enqueue_styles() {
		// Floating widget appears on ALL pages — enqueue its CSS first, unconditionally.
		if ( $this->is_floating_widget_enabled() && ! $this->has_parent_plugin() ) {
			$this->enqueue_widget_styles();
			$this->enqueue_floating_widget_scripts();
		}

		// Enqueue full styles on product pages, shop pages, and pages with our shortcodes.
		// WooCommerce functions only available when WooCommerce is active.
		if ( class_exists( 'WooCommerce' ) ) {
			if (
				is_singular( 'product' ) ||
				is_shop() ||
				is_product_category() ||
				is_product_tag()
			) {
				$this->enqueue_styles();
			}
		}

		// Enqueue on any page/post that contains our shortcodes.
		if ( is_singular() ) {
			global $post;
			if ( $post && $this->content_has_trustie_shortcode( $post->post_content ) ) {
				$this->enqueue_styles();
			}
		}
	}

	/**
	 * Check if content contains Trustie shortcodes.
	 *
	 * @param string $content Post content.
	 * @return bool True if content has Trustie shortcodes.
	 */
	private function content_has_trustie_shortcode( $content ) {
		if ( empty( $content ) ) {
			return false;
		}

		$shortcodes = array(
			'trustie_rating',
			'trustie_rating_badge',
			'trustie_reviews',
			'trustie_all_reviews',
			'trustie_review_form',
			'trustie_reviews_page',
			'trustie_testimonials',
			'trustie_testimonial_slider',
			'trustie_google_reviews',
			'tracksies_rating',
			'tracksies_reviews',
			'tracksies_all_reviews',
			'tracksies_reviews_page',
			'tracksies_google_reviews',
		);

		foreach ( $shortcodes as $shortcode ) {
			if ( has_shortcode( $content, $shortcode ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enqueue frontend styles.
	 */
	/**
	 * Enqueue minimal styles for floating widget only.
	 *
	 * Loads FontAwesome and base trustie.css — enough for the widget to render
	 * stars and cards correctly. Avoids loading heavy reviews-page CSS on every page.
	 */
	public function enqueue_widget_styles() {
		// FontAwesome for star icons (bundled locally for WordPress.org compliance).
		$fa_url = apply_filters( 'trustie_fontawesome_url', TRUSTIE_PLUGIN_URL . 'assets/css/fontawesome.css' );
		wp_enqueue_style(
			'trustie-fontawesome',
			$fa_url,
			array(),
			'6.5.1'
		);

		// Base widget and card styles.
		wp_enqueue_style(
			'trustie-reviews',
			TRUSTIE_PLUGIN_URL . 'assets/css/trustie.css',
			array( 'trustie-fontawesome' ),
			TRUSTIE_VERSION
		);
	}

	/**
	 * Enqueue full review styles (widget + reviews page + forms).
	 */
	public function enqueue_styles() {
		// Load base widget styles first (FontAwesome + trustie.css).
		$this->enqueue_widget_styles();

		// Reviews-specific styles (star ratings, reviews section, forms).
		wp_enqueue_style(
			'trustie-reviews-extra',
			TRUSTIE_PLUGIN_URL . 'assets/css/reviews.css',
			array( 'trustie-reviews' ),
			TRUSTIE_VERSION
		);

		// Reviews page styles (summary, filters, grid layout).
		wp_enqueue_style(
			'trustie-reviews-page',
			TRUSTIE_PLUGIN_URL . 'assets/css/reviews-page.css',
			array( 'trustie-reviews' ),
			TRUSTIE_VERSION
		);

		// Add inline CSS from settings.
		$custom_css = $this->get_custom_css();
		wp_add_inline_style( 'trustie-reviews', wp_kses( $custom_css, array() ) );
	}

	/**
	 * Get custom CSS from settings.
	 *
	 * Brand Hub now handles ALL CSS variables (colors, shadows, transitions, radius).
	 * This method returns empty string - do NOT output duplicate variables here
	 * as they would override Brand Hub values with stale/legacy settings.
	 *
	 * @return string CSS rules (empty - Brand Hub handles everything).
	 */
	private function get_custom_css() {
		// Brand Hub outputs all CSS variables in wp_head.
		// Do NOT duplicate them here - it causes override issues.
		return '';
	}

	/**
	 * Render star rating HTML.
	 *
	 * @param float $rating     Rating value (0-5).
	 * @param int   $count      Number of reviews.
	 * @param array $options    Display options.
	 * @return string HTML output.
	 */
	public function render_rating( $rating, $count = 0, $options = array() ) {
		$defaults = array(
			'show_count' => true,
			'class'      => '',
			'link'       => '',
		);
		$options = wp_parse_args( $options, $defaults );
		$settings = $this->get_settings();

		$full_stars  = floor( $rating );
		$half_star   = ( $rating - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		$html = '<span class="trustie-rating ' . esc_attr( $options['class'] ) . '">';
		$html .= '<span class="trustie-rating-stars">';

		// Full stars.
		for ( $i = 0; $i < $full_stars; $i++ ) {
			$html .= '<i class="trustie-star trustie-star--full fa-solid fa-star"></i>';
		}

		// Half star.
		if ( $half_star ) {
			$html .= '<i class="trustie-star trustie-star--half fa-solid fa-star-half-stroke"></i>';
		}

		// Empty stars.
		for ( $i = 0; $i < $empty_stars; $i++ ) {
			$html .= '<i class="trustie-star trustie-star--empty fa-regular fa-star"></i>';
		}

		$html .= '</span>';

		// Review count.
		if ( $options['show_count'] && $count > 0 ) {
			$html .= '<span class="trustie-rating-count">(' . esc_html( $count ) . ')</span>';
		}

		$html .= '</span>';

		// Wrap in link if provided.
		if ( ! empty( $options['link'] ) ) {
			$html = '<a href="' . esc_url( $options['link'] ) . '" class="trustie-rating-link">' . $html . '</a>';
		}

		return $html;
	}

	/**
	 * Shortcode: Display product rating stars.
	 *
	 * Usage: [trustie_rating] or [trustie_rating product_id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_rating( $atts ) {
		$this->enqueue_styles();

		$atts = shortcode_atts( array(
			'product_id' => '',
			'show_count' => '',
			'class'      => '',
			'link'       => 'true',
		), $atts, 'trustie_rating' );

		$product = $this->get_product( $atts['product_id'] );
		if ( ! $product ) {
			return '';
		}

		$data   = $this->get_verified_review_data( $product );
		$rating = $data['rating'];
		$count  = $data['count'];

		if ( $count < 1 ) {
			return '';
		}

		$show_count = '' === $atts['show_count']
			? $this->get_settings()['show_count']
			: filter_var( $atts['show_count'], FILTER_VALIDATE_BOOLEAN );

		$html = $this->render_rating( $rating, $count, array(
			'show_count' => $show_count,
			'class'      => $atts['class'],
		) );

		if ( filter_var( $atts['link'], FILTER_VALIDATE_BOOLEAN ) ) {
			$reviews_url = get_permalink( $product->get_id() ) . '#reviews';
			$html = '<a href="' . esc_url( $reviews_url ) . '" class="trustie-rating-link">' . $html . '</a>';
		}

		return $html;
	}

	/**
	 * Shortcode: Display rating badge (compact version).
	 *
	 * Usage: [trustie_rating_badge]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_rating_badge( $atts ) {
		$this->enqueue_styles();

		$atts = shortcode_atts( array(
			'product_id' => '',
			'class'      => '',
		), $atts, 'trustie_rating_badge' );

		$product = $this->get_product( $atts['product_id'] );
		if ( ! $product ) {
			return '';
		}

		$data     = $this->get_verified_review_data( $product );
		$rating   = $data['rating'];
		$count    = $data['count'];
		$settings = $this->get_settings();

		if ( $count < 1 ) {
			return '';
		}

		$html = '<span class="trustie-rating-badge ' . esc_attr( $atts['class'] ) . '">';
		$html .= '<span class="badge-rating">' . esc_html( number_format( $rating, 1 ) ) . '</span>';
		$html .= '<i class="badge-star fa-solid fa-star" style="color: ' . esc_attr( $settings['star_color'] ) . ';"></i>';
		$html .= '<span class="badge-count">(' . esc_html( $count ) . ')</span>';
		$html .= '</span>';

		return $html;
	}

	/**
	 * Shortcode: Lightweight star rating for product loops.
	 *
	 * Usage: [trustie_loop_stars]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_loop_stars( $atts ) {
		$atts = shortcode_atts( array(
			'product_id' => '',
			'show_count' => 'false',
			'size'       => '',
			'empty'      => '',
		), $atts, 'trustie_loop_stars' );

		$product = $this->get_product( $atts['product_id'] );
		if ( ! $product ) {
			return '';
		}

		$data     = $this->get_verified_review_data( $product );
		$rating   = $data['rating'];
		$count    = $data['count'];
		$settings = $this->get_settings();

		if ( $count < 1 ) {
			if ( ! empty( $atts['empty'] ) ) {
				return '<span class="tks-loop-stars tks-loop-stars--empty">' . esc_html( $atts['empty'] ) . '</span>';
			}
			return '';
		}

		$star_color  = $settings['star_color'];
		$empty_color = $settings['star_empty_color'];
		$size        = ! empty( $atts['size'] ) ? absint( $atts['size'] ) : $settings['star_size'];
		$show_count  = filter_var( $atts['show_count'], FILTER_VALIDATE_BOOLEAN );

		$full_stars  = floor( $rating );
		$half_star   = ( $rating - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		$html = '<span class="tks-loop-stars" style="font-size:' . esc_attr( $size ) . 'px;line-height:1;">';

		for ( $i = 0; $i < $full_stars; $i++ ) {
			$html .= '<i class="fa-solid fa-star" style="color:' . esc_attr( $star_color ) . '"></i>';
		}

		if ( $half_star ) {
			$html .= '<i class="fa-solid fa-star-half-stroke" style="color:' . esc_attr( $star_color ) . '"></i>';
		}

		for ( $i = 0; $i < $empty_stars; $i++ ) {
			$html .= '<i class="fa-regular fa-star" style="color:' . esc_attr( $empty_color ) . '"></i>';
		}

		if ( $show_count ) {
			$html .= '<span class="tks-loop-count" style="font-size:' . esc_attr( max( 10, $size - 2 ) ) . 'px;margin-left:4px;opacity:0.7;">(' . esc_html( $count ) . ')</span>';
		}

		$html .= '</span>';

		return $html;
	}

	/**
	 * Shortcode: Display reviews for a product.
	 *
	 * Usage: [trustie_reviews] or [trustie_reviews product_id="123" limit="10"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_reviews( $atts ) {
		$this->enqueue_styles();

		// Card Layout / Card Columns settings (Trustie > Settings > Display Settings).
		// Per-shortcode attributes still override.
		$layout_settings  = get_option( 'trustie_layout_settings', array() );
		$default_layout   = in_array( $layout_settings['testimonials_page_layout'] ?? 'grid', array( 'grid', 'masonry' ), true )
			? ( $layout_settings['testimonials_page_layout'] ?? 'grid' )
			: 'grid';
		$default_columns  = max( 1, min( 4, absint( $layout_settings['testimonials_page_columns'] ?? 2 ) ) );
		$cols_tablet      = max( 1, min( 3, absint( $layout_settings['testimonials_page_columns_tablet'] ?? 2 ) ) );
		$cols_mobile      = max( 1, min( 2, absint( $layout_settings['testimonials_page_columns_mobile'] ?? 1 ) ) );

		$atts = shortcode_atts( array(
			'product_id'    => '',
			'limit'         => 10,
			'orderby'       => 'date',
			'order'         => 'DESC',
			'show_form'     => 'true',
			'show_summary'  => 'true',
			'verified_only' => 'false',
			'layout'        => $default_layout,
			'columns'       => $default_columns,
			'class'         => '',
		), $atts, 'trustie_reviews' );

		$product = $this->get_product( $atts['product_id'] );
		if ( ! $product ) {
			return '';
		}

		$reviews = $this->get_product_reviews( $product->get_id(), array(
			'number'        => intval( $atts['limit'] ),
			'orderby'       => $atts['orderby'],
			'order'         => $atts['order'],
			'verified_only' => filter_var( $atts['verified_only'], FILTER_VALIDATE_BOOLEAN ),
		) );

		$grid_classes = 'trustie-reviews-list tracksies-reviews-grid trustie-columns-' . absint( $atts['columns'] );
		if ( 'masonry' === $atts['layout'] ) {
			$grid_classes .= ' trustie-layout-masonry';
		}
		$grid_style = sprintf(
			'--trustie-cols-desktop: %d; --trustie-cols-tablet: %d; --trustie-cols-mobile: %d;',
			absint( $atts['columns'] ),
			$cols_tablet,
			$cols_mobile
		);

		ob_start();
		?>
		<div class="trustie-reviews-section <?php echo esc_attr( $atts['class'] ); ?>" id="reviews">
			<?php if ( filter_var( $atts['show_summary'], FILTER_VALIDATE_BOOLEAN ) ) : ?>
				<?php $this->render_review_summary( $product ); ?>
			<?php endif; ?>

			<div class="<?php echo esc_attr( $grid_classes ); ?>" style="<?php echo esc_attr( $grid_style ); ?>">
				<?php if ( ! empty( $reviews ) ) : ?>
					<?php foreach ( $reviews as $review ) : ?>
						<?php $this->render_single_review( $review ); ?>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="trustie-no-reviews"><?php esc_html_e( 'No reviews yet. Be the first to review this product!', 'trustie' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( filter_var( $atts['show_form'], FILTER_VALIDATE_BOOLEAN ) && comments_open( $product->get_id() ) ) : ?>
				<?php $this->render_review_form( $product ); ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: Display all reviews across products.
	 *
	 * Usage: [trustie_all_reviews limit="20" columns="2"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_all_reviews( $atts ) {
		$this->enqueue_styles();

		$atts = shortcode_atts( array(
			'limit'         => 20,
			'columns'       => 2,
			'layout'        => 'grid', // grid or masonry
			'orderby'       => 'date',
			'order'         => 'DESC',
			'min_rating'    => 0,
			'verified_only' => 'false',
			'show_product'  => 'true',
			'class'         => '',
		), $atts, 'trustie_all_reviews' );

		$reviews = $this->get_all_reviews( array(
			'number'        => intval( $atts['limit'] ),
			'orderby'       => $atts['orderby'],
			'order'         => $atts['order'],
			'min_rating'    => intval( $atts['min_rating'] ),
			'verified_only' => filter_var( $atts['verified_only'], FILTER_VALIDATE_BOOLEAN ),
		) );

		if ( empty( $reviews ) ) {
			return '<p class="trustie-no-reviews">' . esc_html__( 'No reviews yet.', 'trustie' ) . '</p>';
		}

		$columns      = max( 1, min( 4, intval( $atts['columns'] ) ) );
		$show_product = filter_var( $atts['show_product'], FILTER_VALIDATE_BOOLEAN );

		// Build grid classes.
		$grid_classes = array(
			'trustie-all-reviews',
			'trustie-columns-' . $columns,
		);
		if ( 'masonry' === $atts['layout'] ) {
			$grid_classes[] = 'trustie-layout-masonry';
		}
		if ( ! empty( $atts['class'] ) ) {
			$grid_classes[] = $atts['class'];
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>">
			<?php foreach ( $reviews as $review ) : ?>
				<?php
				// Get product info if needed.
				$product      = ( $show_product && function_exists( 'wc_get_product' ) ) ? wc_get_product( $review->comment_post_ID ) : null;
				$product_name = $product ? $product->get_name() : '';
				$product_url  = $product ? get_permalink( $product->get_id() ) : '';

				// Use the card renderer for consistent styling.
				echo wp_kses_post( trustie_card_renderer()->render( array(
					'id'           => absint( $review->comment_ID ),
					'type'         => 'product',
					'rating'       => (int) get_comment_meta( $review->comment_ID, 'rating', true ),
					'title'        => get_comment_meta( $review->comment_ID, '_trustie_title', true ) ?: '',
					'content'      => esc_html( $review->comment_content ),
					'author'       => esc_html( $review->comment_author ),
					'verified'     => (bool) get_comment_meta( $review->comment_ID, 'verified', true ),
					'date'         => intval( strtotime( $review->comment_date ) ),
					'date_display' => esc_html( get_comment_date( get_option( 'date_format' ), $review ) ),
					'product_name' => esc_html( $product_name ),
					'product_url'  => esc_url( $product_url ),
				), array(
					'show_product' => (bool) $show_product,
					'show_source'  => false,
					'show_helpful' => false,
				) ) );
				?>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: Display review form.
	 *
	 * Usage: [trustie_review_form product_id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_review_form( $atts ) {
		$this->enqueue_styles();

		$atts = shortcode_atts( array(
			'product_id' => '',
			'class'      => '',
		), $atts, 'trustie_review_form' );

		$product = $this->get_product( $atts['product_id'] );
		if ( ! $product || ! comments_open( $product->get_id() ) ) {
			return '';
		}

		ob_start();
		$this->render_review_form( $product, $atts['class'] );
		return ob_get_clean();
	}

	/**
	 * Shortcode: Display full reviews page.
	 *
	 * FREE version: Product reviews only with basic pagination.
	 *
	 * Usage: [trustie_reviews_page]
	 * Usage: [trustie_reviews_page per_page="20" columns="2"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_reviews_page( $atts ) {
		$this->enqueue_styles();

		$atts = shortcode_atts( array(
			'per_page'     => 20,
			'columns'      => 1,
			'show_summary' => 'true',
			'show_product' => 'true',
		), $atts, 'trustie_reviews_page' );

		// Get current page from query string.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination page number from URL.
		$current_page = max( 1, absint( wp_unslash( $_GET['reviews_page'] ?? 1 ) ) );
		$per_page     = absint( $atts['per_page'] );
		$offset       = ( $current_page - 1 ) * $per_page;

		// Get total count for pagination.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Pagination count, must be current.
		$total = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->posts} p ON c.comment_post_ID = p.ID
			 WHERE c.comment_type = 'review'
			 AND c.comment_approved = '1'
			 AND p.post_type = 'product'"
		);

		$total_pages = ceil( $total / $per_page );

		// Get reviews for current page.
		$reviews = get_comments( array(
			'post_type' => 'product',
			'type'      => 'review',
			'status'    => 'approve',
			'number'    => $per_page,
			'offset'    => $offset,
			'orderby'   => 'comment_date_gmt',
			'order'     => 'DESC',
		) );

		// Calculate aggregate stats.
		$stats = $this->get_aggregate_stats();

		$columns = max( 1, min( 4, absint( $atts['columns'] ) ) );

		ob_start();
		?>
		<div class="trustie-reviews-page">

			<?php if ( filter_var( $atts['show_summary'], FILTER_VALIDATE_BOOLEAN ) && $stats['count'] > 0 ) : ?>
				<div class="trustie-reviews-page__summary">
					<div class="trustie-reviews-page__score">
						<span class="trustie-reviews-page__average"><?php echo esc_html( number_format( $stats['average'], 1 ) ); ?></span>
						<span class="trustie-reviews-page__max">/5</span>
					</div>
					<div class="trustie-reviews-page__stars">
						<?php echo wp_kses_post( $this->render_rating( $stats['average'], 0, array( 'show_count' => false ) ) ); ?>
					</div>
					<div class="trustie-reviews-page__count">
						<?php
						printf(
							/* translators: %d: number of product reviews */
							esc_html( _n( 'Based on %d product review', 'Based on %d product reviews', $stats['count'], 'trustie' ) ),
							intval( $stats['count'] )
						);
						?>
					</div>
				</div>
			<?php endif; ?>

			<div class="trustie-reviews-page__list trustie-columns-<?php echo esc_attr( $columns ); ?>">
				<?php if ( ! empty( $reviews ) ) : ?>
					<?php
					$show_product = filter_var( $atts['show_product'], FILTER_VALIDATE_BOOLEAN );
					foreach ( $reviews as $review ) :
						$product      = ( $show_product && function_exists( 'wc_get_product' ) ) ? wc_get_product( $review->comment_post_ID ) : null;
						$product_name = $product ? $product->get_name() : '';
						$product_url  = $product ? get_permalink( $product->get_id() ) : '';

						echo wp_kses_post( trustie_card_renderer()->render( array(
							'id'           => absint( $review->comment_ID ),
							'type'         => 'product',
							'rating'       => (int) get_comment_meta( $review->comment_ID, 'rating', true ),
							'title'        => get_comment_meta( $review->comment_ID, '_trustie_title', true ) ?: '',
							'content'      => esc_html( $review->comment_content ),
							'author'       => esc_html( $review->comment_author ),
							'verified'     => (bool) get_comment_meta( $review->comment_ID, 'verified', true ),
							'date'         => intval( strtotime( $review->comment_date ) ),
							'date_display' => esc_html( get_comment_date( get_option( 'date_format' ), $review ) ),
							'product_name' => esc_html( $product_name ),
							'product_url'  => esc_url( $product_url ),
						), array(
							'show_product' => (bool) $show_product,
							'show_source'  => false,
							'show_helpful' => false,
						) ) );
					endforeach;
					?>
				<?php else : ?>
					<p class="trustie-reviews-page__empty">
						<?php esc_html_e( 'No reviews yet.', 'trustie' ); ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $total_pages > 1 ) : ?>
				<div class="trustie-reviews-page__pagination">
					<?php if ( $current_page > 1 ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'reviews_page', $current_page - 1 ) ); ?>" class="trustie-reviews-page__prev">
							&laquo; <?php esc_html_e( 'Previous', 'trustie' ); ?>
						</a>
					<?php endif; ?>

					<span class="trustie-reviews-page__page-info">
						<?php
						printf(
							/* translators: 1: current page number, 2: total number of pages */
							esc_html__( 'Page %1$d of %2$d', 'trustie' ),
							intval( $current_page ),
							intval( $total_pages )
						);
						?>
					</span>

					<?php if ( $current_page < $total_pages ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'reviews_page', $current_page + 1 ) ); ?>" class="trustie-reviews-page__next">
							<?php esc_html_e( 'Next', 'trustie' ); ?> &raquo;
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get aggregate review stats across all products.
	 *
	 * @return array Stats with 'count' and 'average' keys.
	 */
	private function get_aggregate_stats() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregate stats for display, must be current.
		$result = $wpdb->get_row(
			"SELECT COUNT(*) as count, AVG(cm.meta_value) as average
			 FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->posts} p ON c.comment_post_ID = p.ID
			 INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id
			 WHERE c.comment_type = 'review'
			 AND c.comment_approved = '1'
			 AND p.post_type = 'product'
			 AND cm.meta_key = 'rating'"
		);

		return array(
			'count'   => (int) ( $result->count ?? 0 ),
			'average' => (float) ( $result->average ?? 0 ),
		);
	}

	/**
	 * Get product by ID or current product.
	 *
	 * @param int|string $product_id Product ID or empty for current.
	 * @return WC_Product|false
	 */
	private function get_product( $product_id = '' ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}

		if ( empty( $product_id ) ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				return $product;
			}
			return false;
		}

		return wc_get_product( absint( $product_id ) );
	}

	/**
	 * Get reviews for a specific product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $args       Query arguments.
	 * @return array Array of comment objects.
	 */
	private function get_product_reviews( $product_id, $args = array() ) {
		$defaults = array(
			'number'        => 10,
			'orderby'       => 'date',
			'order'         => 'DESC',
			'verified_only' => false,
		);
		$args = wp_parse_args( $args, $defaults );

		$query_args = array(
			'post_id' => $product_id,
			'status'  => 'approve',
			'type'    => 'review',
			'number'  => $args['number'],
			'order'   => $args['order'],
		);

		if ( 'rating' === $args['orderby'] ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for ordering reviews by rating.
			$query_args['meta_key'] = 'rating';
			$query_args['orderby']  = 'meta_value_num';
		} else {
			$query_args['orderby'] = 'comment_date_gmt';
		}

		if ( $args['verified_only'] ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to filter verified reviews.
			$query_args['meta_query'] = array(
				array(
					'key'   => 'verified',
					'value' => '1',
				),
			);
		}

		return get_comments( $query_args );
	}

	/**
	 * Get all reviews across products.
	 *
	 * @param array $args Query arguments.
	 * @return array Array of comment objects.
	 */
	private function get_all_reviews( $args = array() ) {
		$defaults = array(
			'number'        => 20,
			'orderby'       => 'date',
			'order'         => 'DESC',
			'min_rating'    => 0,
			'verified_only' => false,
		);
		$args = wp_parse_args( $args, $defaults );

		// Get all product IDs first (get_comments doesn't support post_type directly).
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off query, no suitable caching API.
		$product_ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
		);

		if ( empty( $product_ids ) ) {
			return array();
		}

		$query_args = array(
			'post__in' => $product_ids,
			'status'   => 'approve',
			'type'     => 'review',
			'number'   => $args['number'],
			'order'    => $args['order'],
		);

		if ( 'rating' === $args['orderby'] ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required for ordering reviews by rating.
			$query_args['meta_key'] = 'rating';
			$query_args['orderby']  = 'meta_value_num';
		} else {
			$query_args['orderby'] = 'comment_date_gmt';
		}

		$meta_query = array();

		if ( $args['min_rating'] > 0 ) {
			$meta_query[] = array(
				'key'     => 'rating',
				'value'   => $args['min_rating'],
				'compare' => '>=',
				'type'    => 'NUMERIC',
			);
		}

		if ( $args['verified_only'] ) {
			$meta_query[] = array(
				'key'   => 'verified',
				'value' => '1',
			);
		}

		if ( ! empty( $meta_query ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to filter reviews by rating and verified status.
			$query_args['meta_query'] = $meta_query;
		}

		return get_comments( $query_args );
	}

	/**
	 * Render review summary section.
	 *
	 * @param WC_Product $product Product object.
	 */
	private function render_review_summary( $product ) {
		$counts = $this->get_rating_counts( $product->get_id() );

		// Compute from actual review data (WC's cached meta can be stale).
		$count = 0;
		$sum   = 0;
		foreach ( $counts as $rating => $star_count ) {
			$count += $star_count;
			$sum   += $rating * $star_count;
		}
		$average     = $count > 0 ? round( $sum / $count, 1 ) : 0;
		$full_stars  = floor( $average );
		$half_star   = ( $average - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		?>
		<div class="tracksies-reviews-summary">
			<div class="tracksies-summary-score">
				<span class="tracksies-score-number"><?php echo esc_html( number_format( $average, 1 ) ); ?></span>
				<div class="tracksies-score-stars">
					<?php for ( $i = 0; $i < $full_stars; $i++ ) : ?>
						<i class="fa-solid fa-star"></i>
					<?php endfor; ?>
					<?php if ( $half_star ) : ?>
						<i class="fa-solid fa-star-half-stroke"></i>
					<?php endif; ?>
					<?php for ( $i = 0; $i < $empty_stars; $i++ ) : ?>
						<i class="fa-regular fa-star"></i>
					<?php endfor; ?>
				</div>
				<span class="tracksies-score-count">
					<?php
					printf(
						/* translators: %d: number of reviews */
						esc_html( _n( 'Based on %d review', 'Based on %d reviews', $count, 'trustie' ) ),
						(int) $count
					);
					?>
				</span>
			</div>

			<div class="tracksies-summary-breakdown">
				<?php for ( $rating = 5; $rating >= 1; $rating-- ) : ?>
					<?php
					$star_count = isset( $counts[ $rating ] ) ? $counts[ $rating ] : 0;
					$percent    = $count > 0 ? ( $star_count / $count ) * 100 : 0;
					?>
					<div class="tracksies-breakdown-row">
						<span class="tracksies-breakdown-label"><?php echo intval( $rating ); ?> <i class="fa-solid fa-star"></i></span>
						<div class="tracksies-breakdown-bar">
							<div class="tracksies-breakdown-fill" style="width: <?php echo esc_attr( number_format( $percent, 1 ) ); ?>%;"></div>
						</div>
						<span class="tracksies-breakdown-count"><?php echo intval( $star_count ); ?></span>
					</div>
				<?php endfor; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Get rating counts by star level.
	 *
	 * @param int $product_id Product ID.
	 * @return array Counts by rating.
	 */
	private function get_rating_counts( $product_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregate query for rating distribution, no suitable caching API.
		$results = $wpdb->get_results( $wpdb->prepare(
			"SELECT meta_value as rating, COUNT(*) as count
			 FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id
			 WHERE c.comment_post_ID = %d
			 AND c.comment_approved = '1'
			 AND c.comment_type = 'review'
			 AND cm.meta_key = 'rating'
			 GROUP BY meta_value",
			$product_id
		), ARRAY_A );

		$counts = array();
		foreach ( $results as $row ) {
			$counts[ intval( $row['rating'] ) ] = intval( $row['count'] );
		}

		return $counts;
	}

	/**
	 * Render a single review.
	 *
	 * @param WP_Comment $review       Review comment object.
	 * @param bool       $show_product Show product info.
	 */
	private function render_single_review( $review, $show_product = false ) {
		$rating   = get_comment_meta( $review->comment_ID, 'rating', true );
		$verified = get_comment_meta( $review->comment_ID, 'verified', true );
		$date     = get_comment_date( get_option( 'date_format' ), $review );
		$product  = ( $show_product && function_exists( 'wc_get_product' ) ) ? wc_get_product( $review->comment_post_ID ) : null;

		?>
		<div class="trustie-review">
			<div class="review-header">
				<div class="review-meta">
					<span class="review-author"><?php echo esc_html( $review->comment_author ); ?></span>
					<?php if ( $verified ) : ?>
						<span class="review-verified">
							&#10003; <?php esc_html_e( 'Verified', 'trustie' ); ?>
						</span>
					<?php endif; ?>
					<span class="review-date"><?php echo esc_html( $date ); ?></span>
				</div>
			</div>

			<?php if ( $rating ) : ?>
				<div class="review-rating">
					<?php echo wp_kses_post( $this->render_rating( $rating, 0, array( 'show_count' => false ) ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $product ) : ?>
				<div class="review-product">
					<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>">
						<?php echo wp_kses_post( $product->get_image( 'thumbnail' ) ); ?>
						<span class="product-name"><?php echo esc_html( $product->get_name() ); ?></span>
					</a>
				</div>
			<?php endif; ?>

			<div class="review-content">
				<?php echo wp_kses_post( wpautop( $review->comment_content ) ); ?>
			</div>

			<?php
			/**
			 * Action: After review content.
			 *
			 * Allows paid plugins (Trustie Pro) to add voting, photos, etc.
			 *
			 * @param WP_Comment $review Review object.
			 */
			do_action( 'trustie_after_review_content', $review );
			?>
		</div>
		<?php
	}

	/**
	 * Render review form.
	 *
	 * @param WC_Product $product Product object.
	 * @param string     $class   Additional CSS class.
	 */
	private function render_review_form( $product, $class = '' ) {
		if ( ! comments_open( $product->get_id() ) ) {
			return;
		}

		// Links to #reviews reach this form's section - see review-anchor.js.
		if ( function_exists( 'trustie_free_enqueue_review_anchor_script' ) ) {
			trustie_free_enqueue_review_anchor_script();
		}

		// Allow Pro to provide a custom form (form builder, UGC uploads, etc.).
		// Form HTML is built internally by render_frontend_form() with proper escaping.
		// Uses expanded kses allowlist because wp_kses_post() strips form elements.
		$custom_form = apply_filters( 'tracksies_review_form_html', '', $product->get_id(), 'product' );
		if ( $custom_form ) {
			$allowed = wp_kses_allowed_html( 'post' );
			$form_tags = array(
				'form'     => array( 'action' => true, 'method' => true, 'id' => true, 'class' => true, 'enctype' => true, 'novalidate' => true ),
				'input'    => array( 'type' => true, 'name' => true, 'value' => true, 'id' => true, 'class' => true, 'placeholder' => true, 'required' => true, 'checked' => true, 'disabled' => true, 'min' => true, 'max' => true, 'step' => true, 'accept' => true, 'multiple' => true, 'aria-label' => true, 'hidden' => true, 'data-*' => true ),
				'select'   => array( 'name' => true, 'id' => true, 'class' => true, 'required' => true, 'multiple' => true, 'aria-label' => true ),
				'option'   => array( 'value' => true, 'selected' => true, 'disabled' => true ),
				'textarea' => array( 'name' => true, 'id' => true, 'class' => true, 'rows' => true, 'cols' => true, 'placeholder' => true, 'required' => true, 'aria-label' => true ),
				'button'   => array( 'type' => true, 'class' => true, 'id' => true, 'disabled' => true, 'aria-label' => true, 'data-value' => true ),
				'label'    => array( 'for' => true, 'class' => true, 'title' => true ),
			);
			$allowed = array_merge( $allowed, $form_tags );
			echo wp_kses( $custom_form, $allowed ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internally generated form HTML with expanded allowlist.
			return;
		}

		$settings  = $this->get_settings();
		$commenter = wp_get_current_commenter();
		$user      = wp_get_current_user();
		?>
		<div class="trustie-review-form <?php echo esc_attr( $class ); ?>">
			<h3><?php esc_html_e( 'Write a Review', 'trustie' ); ?></h3>

			<form action="<?php echo esc_url( site_url( '/wp-comments-post.php' ) ); ?>" method="post" id="trustie-review-form" class="trustie-review-form__form">
				<?php wp_nonce_field( 'comment_nonce', 'comment_nonce', false ); ?>
				<input type="hidden" name="comment_post_ID" value="<?php echo esc_attr( $product->get_id() ); ?>">
				<input type="hidden" name="comment_parent" value="0">

				<div class="trustie-review-form__field">
					<label for="trustie-review-author"><?php esc_html_e( 'Display Name', 'trustie' ); ?> <span class="required">*</span></label>
					<input type="text" id="trustie-review-author" name="author" value="<?php echo esc_attr( is_user_logged_in() ? $user->display_name : $commenter['comment_author'] ); ?>" required placeholder="<?php esc_attr_e( 'How your name will appear on your review', 'trustie' ); ?>">
				</div>

				<?php if ( ! is_user_logged_in() ) : ?>
					<div class="trustie-review-form__field">
						<label for="trustie-review-email"><?php esc_html_e( 'Email', 'trustie' ); ?> <span class="required">*</span></label>
						<input type="email" id="trustie-review-email" name="email" value="<?php echo esc_attr( $commenter['comment_author_email'] ); ?>" required>
					</div>
				<?php endif; ?>

				<div class="trustie-review-form__field trustie-review-form__rating">
					<label><?php esc_html_e( 'Your Rating', 'trustie' ); ?> <span class="required">*</span></label>
					<div class="trustie-star-rating" role="radiogroup" aria-label="<?php esc_attr_e( 'Rating', 'trustie' ); ?>">
						<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
							<input type="radio" id="trustie-rating-<?php echo esc_attr( $i ); ?>" name="rating" value="<?php echo esc_attr( $i ); ?>" required>
							<?php /* translators: %d: star rating number */ ?>
							<label for="trustie-rating-<?php echo esc_attr( $i ); ?>" title="<?php echo esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'trustie' ), $i ) ); ?>">
								<i class="fa-solid fa-star"></i>
							</label>
						<?php endfor; ?>
					</div>
				</div>

				<div class="trustie-review-form__field">
					<label for="trustie-review-content"><?php esc_html_e( 'Your Review', 'trustie' ); ?> <span class="required">*</span></label>
					<textarea id="trustie-review-content" name="comment" rows="5" required placeholder="<?php esc_attr_e( 'Share your experience with this product...', 'trustie' ); ?>"></textarea>
				</div>

				<div class="trustie-review-form__submit">
					<button type="submit" class="trustie-review-form__button">
						<?php esc_html_e( 'Submit Review', 'trustie' ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Register /reviews/ rewrite endpoint for standalone use (no WooCommerce).
	 */
	public function register_reviews_endpoint() {
		add_rewrite_rule( '^reviews/?$', 'index.php?trustie_reviews_page=1', 'top' );
	}

	/**
	 * Register query var for reviews endpoint.
	 *
	 * @param array $vars Query vars.
	 * @return array Modified query vars.
	 */
	public function register_reviews_query_var( $vars ) {
		$vars[] = 'trustie_reviews_page';
		return $vars;
	}

	/**
	 * Load reviews page template when /reviews/ is accessed.
	 *
	 * Renders the designated reviews page content, or falls back to
	 * the reviews page shortcode output wrapped in a basic page template.
	 *
	 * @param string $template Current template path.
	 * @return string Modified template path.
	 */
	public function reviews_template( $template ) {
		if ( ! get_query_var( 'trustie_reviews_page', false ) ) {
			return $template;
		}

		// Check if there's a designated reviews page.
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$reviews_page_id = ! empty( $layout_settings['reviews_page_id'] ) ? absint( $layout_settings['reviews_page_id'] ) : 0;

		if ( $reviews_page_id ) {
			$page = get_post( $reviews_page_id );
			if ( $page ) {
				// Redirect to the canonical reviews page URL — but ONLY if the user's
				// chosen page lives at a different URL than the virtual /reviews/ rewrite.
				// Without this check, a page slugged 'reviews' (matching the rewrite rule)
				// would redirect to itself, producing ERR_TOO_MANY_REDIRECTS in the browser.
				$target_path  = wp_parse_url( get_permalink( $reviews_page_id ), PHP_URL_PATH );
				$current_path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
				if ( $target_path && $current_path && rtrim( $target_path, '/' ) !== rtrim( $current_path, '/' ) ) {
					wp_safe_redirect( get_permalink( $reviews_page_id ), 301 );
					exit;
				}
				// Same URL — fall through, let WP render the actual page normally.
				return $template;
			}
		}

		// No designated page - render shortcode output using a page template.
		// Set up a virtual page so themes render correctly.
		global $wp_query;
		$wp_query->is_home    = false;
		$wp_query->is_page    = true;
		$wp_query->is_archive = false;

		$this->enqueue_styles();

		// Use the_content filter to inject reviews.
		add_filter( 'the_content', function() {
			return $this->shortcode_reviews_page( array(
				'columns' => 2,
			) );
		} );

		// Use page.php from the theme if available.
		$page_template = locate_template( array( 'page.php', 'singular.php', 'index.php' ) );
		if ( $page_template ) {
			return $page_template;
		}

		return $template;
	}

	/**
	 * Render floating reviews widget.
	 *
	 * Delegates to shared Trustie_Widget class for consistent rendering
	 * across Free and Pro plugins.
	 */
	public function render_floating_widget() {
		if ( class_exists( 'Trustie_Widget' ) ) {
			Trustie_Widget::get_instance()->render();
		}
	}

	/**
	 * Enqueue floating widget scripts.
	 */
	private function enqueue_floating_widget_scripts() {
		wp_enqueue_script(
			'trustie-widget',
			TRUSTIE_PLUGIN_URL . 'assets/js/floating-widget.js',
			array(),
			TRUSTIE_VERSION,
			true
		);
	}
}
