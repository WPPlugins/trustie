<?php
/**
 * Trustie Reviews Page.
 *
 * Dedicated reviews page with tabs, filters, and pagination.
 * Accessible via shortcode [trustie_reviews_page] or [trustie_all_reviews].
 *
 * Works standalone (without WooCommerce) showing Google reviews and testimonials.
 * When WooCommerce is active, also shows product reviews.
 *
 * @package Trustie
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reviews Page class.
 */
class Trustie_Reviews_Page {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Reviews_Page
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Reviews_Page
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
		add_shortcode( 'trustie_reviews_page', array( $this, 'render_shortcode' ) );
		add_shortcode( 'trustie_all_reviews', array( $this, 'render_shortcode' ) );
		add_shortcode( 'tracksies_reviews_page', array( $this, 'render_shortcode' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_trustie_load_reviews', array( $this, 'ajax_load_reviews' ) );
		add_action( 'wp_ajax_nopriv_trustie_load_reviews', array( $this, 'ajax_load_reviews' ) );

		// Cache invalidation — bust reviews page cache when reviews change.
		add_action( 'comment_post', array( $this, 'flush_reviews_cache' ) );
		add_action( 'edit_comment', array( $this, 'flush_reviews_cache' ) );
		add_action( 'transition_comment_status', array( $this, 'flush_reviews_cache' ) );
		add_action( 'save_post_trustie_testimonial', array( $this, 'flush_reviews_cache' ) );

		// Enqueue assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register assets.
	 */
	public function register_assets() {
		wp_register_script(
			'trustie-reviews-page',
			TRUSTIE_PLUGIN_URL . 'assets/js/reviews-page.js',
			array( 'jquery' ),
			TRUSTIE_VERSION,
			true
		);
	}

	/**
	 * Render shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		// Default grid_layout / columns follow the global Card Layout setting
		// (Trustie > Settings > Display Settings). Per-shortcode attributes still override.
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$default_grid    = in_array( $layout_settings['testimonials_page_layout'] ?? 'grid', array( 'grid', 'masonry' ), true )
			? ( $layout_settings['testimonials_page_layout'] ?? 'grid' )
			: 'grid';
		$default_columns = absint( $layout_settings['testimonials_page_columns'] ?? 2 ) ?: 2;
		$cols_tablet     = max( 1, min( 3, absint( $layout_settings['testimonials_page_columns_tablet'] ?? 2 ) ) );
		$cols_mobile     = max( 1, min( 2, absint( $layout_settings['testimonials_page_columns_mobile'] ?? 1 ) ) );

		$atts = shortcode_atts(
			array(
				'per_page'     => 12,
				'columns'      => $default_columns,
				'show_summary' => true,
				'show_filters' => false,
				'show_product' => true,
				'types'        => 'all', // all, product, google, testimonial
				'product_id'   => 0,
				'layout'       => 'tabbed', // default or tabbed
				'grid_layout'  => $default_grid, // grid or masonry
				'heading'      => '',
				'description'  => '',
				'show_tabs'    => true,
				'sources'      => '', // Comma-separated list of sources
			),
			$atts,
			'trustie_reviews_page'
		);

		// Convert string booleans to actual booleans.
		$bool_attrs = array( 'show_summary', 'show_filters', 'show_product', 'show_tabs' );
		foreach ( $bool_attrs as $attr ) {
			if ( is_string( $atts[ $attr ] ) ) {
				$atts[ $attr ] = filter_var( $atts[ $attr ], FILTER_VALIDATE_BOOLEAN );
			}
		}

		// Enqueue assets.
		$this->enqueue_assets( $atts );

		ob_start();
		$this->render_page( $atts );
		return ob_get_clean();
	}

	/**
	 * Enqueue page assets.
	 *
	 * @param array $atts Shortcode attributes.
	 */
	private function enqueue_assets( $atts ) {
		// Enqueue main Trustie styles (includes card styles).
		wp_enqueue_style(
			'trustie-reviews',
			TRUSTIE_PLUGIN_URL . 'assets/css/trustie.css',
			array(),
			TRUSTIE_VERSION
		);

		// Enqueue reviews page specific styles (tabs, summary, grid).
		wp_enqueue_style(
			'trustie-reviews-page',
			TRUSTIE_PLUGIN_URL . 'assets/css/reviews-page.css',
			array( 'trustie-reviews' ),
			TRUSTIE_VERSION
		);

		// Enqueue FontAwesome (bundled locally for WordPress.org compliance).
		$fa_url = apply_filters( 'trustie_fontawesome_url', TRUSTIE_PLUGIN_URL . 'assets/css/fontawesome.css' );
		wp_enqueue_style(
			'trustie-fontawesome',
			$fa_url,
			array(),
			'6.5.1'
		);

		wp_enqueue_script( 'trustie-reviews-page' );

		// Get Brand Hub colors.
		$settings   = trustie_get_settings();
		$primary    = $settings['primary_color'] ?? '#0073aa';
		$star_color = $settings['star_color'] ?? '#FFB800';

		wp_localize_script( 'trustie-reviews-page', 'trustieReviewsPage', array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'trustie_reviews_page' ),
			'perPage'      => absint( $atts['per_page'] ),
			'productId'    => absint( $atts['product_id'] ),
			'types'        => sanitize_text_field( $atts['types'] ),
			'primaryColor' => $primary,
			'starColor'    => $star_color,
			'i18n'         => array(
				'loading'    => __( 'Loading...', 'trustie' ),
				'noReviews'  => __( 'No reviews found.', 'trustie' ),
				'loadMore'   => __( 'Load More', 'trustie' ),
				'allRatings' => __( 'All Ratings', 'trustie' ),
			),
		) );
	}

	/**
	 * Render the reviews page.
	 *
	 * @param array $atts Attributes.
	 */
	private function render_page( $atts ) {
		$settings   = trustie_get_settings();
		$star_color = $settings['star_color'] ?? '#FFB800';
		$primary    = $settings['primary_color'] ?? '#0073aa';
		$is_tabbed  = 'tabbed' === $atts['layout'];

		// Get initial stats.
		$stats = $this->get_review_stats( $atts );

		// Determine available sources for tabs.
		$available_sources = $this->get_available_sources( $atts['sources'] );
		?>
		<div class="tracksies-reviews-page <?php echo esc_attr( $is_tabbed ? 'tracksies-reviews-page--tabbed' : '' ); ?>"
			data-per-page="<?php echo esc_attr( $atts['per_page'] ); ?>"
			data-columns="<?php echo esc_attr( $atts['columns'] ); ?>"
			data-types="<?php echo esc_attr( $atts['types'] ); ?>"
			data-product-id="<?php echo esc_attr( $atts['product_id'] ); ?>"
			data-layout="<?php echo esc_attr( $atts['layout'] ); ?>"
			style="--tracksies-star-color: <?php echo esc_attr( $star_color ); ?>; --tracksies-primary: <?php echo esc_attr( $primary ); ?>;">

			<?php if ( ! empty( $atts['heading'] ) || ! empty( $atts['description'] ) || $stats['total'] > 0 ) : ?>
				<header class="tracksies-page-header">
					<?php if ( ! empty( $atts['heading'] ) ) : ?>
						<h1><?php echo esc_html( $atts['heading'] ); ?></h1>
					<?php endif; ?>
					<?php if ( ! empty( $atts['description'] ) ) : ?>
						<p class="tracksies-page-description"><?php echo esc_html( $atts['description'] ); ?></p>
					<?php endif; ?>
					<?php if ( $stats['total'] > 0 && empty( $atts['show_summary'] ) ) : ?>
						<?php $this->render_aggregate_rating( $stats, $star_color ); ?>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<?php if ( $atts['show_summary'] ) : ?>
				<?php $this->render_summary( $stats ); ?>
			<?php endif; ?>

			<?php if ( $is_tabbed && $atts['show_tabs'] && count( $available_sources ) > 2 ) : ?>
				<?php $this->render_source_tabs( $available_sources, $primary ); ?>
			<?php endif; ?>

			<?php if ( $atts['show_filters'] ) : ?>
				<div class="tracksies-reviews-toolbar">
					<div class="tracksies-reviews-filters">
						<select class="tracksies-filter-rating">
							<option value=""><?php esc_html_e( 'All Ratings', 'trustie' ); ?></option>
							<option value="5"><?php esc_html_e( '5 Stars', 'trustie' ); ?></option>
							<option value="4"><?php esc_html_e( '4 Stars', 'trustie' ); ?></option>
							<option value="3"><?php esc_html_e( '3 Stars', 'trustie' ); ?></option>
							<option value="2"><?php esc_html_e( '2 Stars', 'trustie' ); ?></option>
							<option value="1"><?php esc_html_e( '1 Star', 'trustie' ); ?></option>
						</select>
					</div>

					<div class="tracksies-reviews-sort">
						<select class="tracksies-sort-select">
							<option value="newest"><?php esc_html_e( 'Newest First', 'trustie' ); ?></option>
							<option value="oldest"><?php esc_html_e( 'Oldest First', 'trustie' ); ?></option>
							<option value="highest"><?php esc_html_e( 'Highest Rated', 'trustie' ); ?></option>
							<option value="lowest"><?php esc_html_e( 'Lowest Rated', 'trustie' ); ?></option>
						</select>
					</div>
				</div>
			<?php endif; ?>

			<?php
			$grid_classes = array(
				'tracksies-reviews-grid',
				'columns-' . esc_attr( $atts['columns'] ),
				'trustie-columns-' . esc_attr( $atts['columns'] ),
			);
			if ( 'masonry' === $atts['grid_layout'] || 'masonry' === $atts['layout'] ) {
				$grid_classes[] = 'trustie-layout-masonry';
			}

			// Per-breakpoint column counts. $cols_tablet/$cols_mobile used to be
			// referenced here but were only ever defined as local vars inside
			// render_shortcode(), so by the time render_page() ran they were null —
			// sprintf('%d', null) emitted '0' for both, and CSS
			// `grid-template-columns: repeat(0, 1fr)` collapsed the layout to nothing
			// at <=1024px. Recompute from the same layout-settings option here so the
			// function is self-contained.
			$layout_settings    = get_option( 'trustie_layout_settings', array() );
			$render_cols_tablet = max( 1, min( 3, absint( $layout_settings['testimonials_page_columns_tablet'] ?? 2 ) ?: 2 ) );
			$render_cols_mobile = max( 1, min( 2, absint( $layout_settings['testimonials_page_columns_mobile'] ?? 1 ) ?: 1 ) );

			$grid_style = sprintf(
				'--trustie-cols-desktop: %d; --trustie-cols-tablet: %d; --trustie-cols-mobile: %d;',
				max( 1, absint( $atts['columns'] ) ),
				$render_cols_tablet,
				$render_cols_mobile
			);
			?>
			<div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>" style="<?php echo esc_attr( $grid_style ); ?>">
				<div class="tracksies-reviews-loading">
					<i class="fa-solid fa-spinner fa-spin"></i>
					<span><?php esc_html_e( 'Loading reviews...', 'trustie' ); ?></span>
				</div>
			</div>

			<?php
			// "See N more reviews on Google" CTA. Places API caps the displayed
			// count at 5, but the API also returns the merchant's full review
			// total — show that gap as a link to the merchant's Google profile
			// so visitors can read every review.
			$google_remaining = 0;
			$google_url       = '';
			if ( class_exists( 'Trustie_Google' ) && $this->is_feature_enabled( 'google_reviews' ) && ( empty( $atts['types'] ) || in_array( $atts['types'], array( 'all', 'google' ), true ) ) ) {
				$google_data = Trustie_Google::get_instance()->get_reviews();
				if ( ! is_wp_error( $google_data ) && is_array( $google_data ) ) {
					$google_total     = (int) ( $google_data['total_reviews'] ?? 0 );
					$google_displayed = count( $google_data['reviews'] ?? array() );
					$google_remaining = max( 0, $google_total - $google_displayed );
					$google_url       = $google_data['place_url'] ?? '';
				}
			}
			?>
			<?php if ( $google_remaining > 0 && ! empty( $google_url ) ) : ?>
				<div class="tracksies-google-more">
					<a href="<?php echo esc_url( $google_url ); ?>" target="_blank" rel="noopener noreferrer" class="tracksies-google-more-btn">
						<i class="fa-brands fa-google"></i>
						<?php
						printf(
							/* translators: %d: number of additional reviews available on Google */
							esc_html( _n( 'See %d more review on Google', 'See %d more reviews on Google', $google_remaining, 'trustie' ) ),
							(int) $google_remaining
						);
						?>
						<i class="fa-solid fa-external-link-alt"></i>
					</a>
				</div>
			<?php endif; ?>

			<div class="tracksies-reviews-pagination">
				<button type="button" class="tracksies-load-more" style="display:none;">
					<?php esc_html_e( 'Load More Reviews', 'trustie' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render summary section.
	 *
	 * @param array $stats Review statistics.
	 */
	private function render_summary( $stats ) {
		if ( empty( $stats['total'] ) ) {
			return;
		}

		$average     = round( $stats['average'], 1 );
		$full_stars  = floor( $average );
		$half_star   = ( $average - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		// Per-rating breakdown counts can be lower than the total when
		// Google Places API or Trustpilot API reviews are mixed in (those
		// sources return aggregate counts but not per-rating breakdown).
		// Show the bars whenever ANY source has rating data — percentages
		// are accurate relative to reviews with known ratings. Docs note
		// that when Google/Trustpilot are present, breakdown counts won't
		// sum to the "Based on N" total above.
		$breakdown_sum = array_sum( $stats['breakdown'] );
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
						esc_html( _n( 'Based on %d review', 'Based on %d reviews', $stats['total'], 'trustie' ) ),
						(int) $stats['total']
					);
					// Source breakdown if multiple sources.
					$sources = array();
					$product_count     = $stats['sources']['product'] ?? 0;
					$google_count      = $stats['sources']['google'] ?? 0;
					$testimonial_count = $stats['sources']['testimonial'] ?? 0;
					if ( $product_count > 0 ) {
						/* translators: %d: number of product reviews */
						$sources[] = sprintf( _n( '%d product', '%d products', $product_count, 'trustie' ), $product_count );
					}
					if ( $testimonial_count > 0 ) {
						/* translators: %d: number of testimonials */
						$sources[] = sprintf( _n( '%d testimonial', '%d testimonials', $testimonial_count, 'trustie' ), $testimonial_count );
					}
					if ( $google_count > 0 ) {
						/* translators: %d: number of Google reviews */
						$sources[] = sprintf( _n( '%d Google', '%d Google', $google_count, 'trustie' ), $google_count );
					}
					if ( count( $sources ) > 1 ) {
						echo ' <span class="tracksies-score-sources">' . esc_html( '(' . implode( ', ', $sources ) . ')' ) . '</span>';
					}
					?>
				</span>
			</div>

			<?php if ( $breakdown_sum > 0 ) : ?>
				<div class="tracksies-summary-breakdown">
					<?php for ( $rating = 5; $rating >= 1; $rating-- ) : ?>
						<?php
						$count   = $stats['breakdown'][ $rating ] ?? 0;
						$percent = $breakdown_sum > 0 ? ( $count / $breakdown_sum ) * 100 : 0;
						?>
						<div class="tracksies-breakdown-row" data-rating="<?php echo intval( $rating ); ?>">
							<span class="tracksies-breakdown-label"><?php echo intval( $rating ); ?> <i class="fa-solid fa-star"></i></span>
							<div class="tracksies-breakdown-bar">
								<div class="tracksies-breakdown-fill" style="width: <?php echo esc_attr( number_format( $percent, 1 ) ); ?>%;"></div>
							</div>
							<span class="tracksies-breakdown-count"><?php echo intval( $count ); ?></span>
						</div>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render aggregate rating in header.
	 *
	 * @param array  $stats      Review statistics.
	 * @param string $star_color Star color.
	 */
	private function render_aggregate_rating( $stats, $star_color ) {
		if ( empty( $stats['total'] ) ) {
			return;
		}

		$average     = round( $stats['average'], 1 );
		$full_stars  = floor( $average );
		$half_star   = ( $average - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		// Build source counts.
		$product_count     = $stats['sources']['product'] ?? 0;
		$google_count      = $stats['sources']['google'] ?? 0;
		$testimonial_count = $stats['sources']['testimonial'] ?? 0;
		$has_sources       = $google_count > 0 || $testimonial_count > 0;
		?>
		<div class="tracksies-aggregate-rating">
			<span class="tracksies-stars" style="color: <?php echo esc_attr( $star_color ); ?>;">
				<?php for ( $i = 0; $i < $full_stars; $i++ ) : ?>
					<i class="fa-solid fa-star"></i>
				<?php endfor; ?>
				<?php if ( $half_star ) : ?>
					<i class="fa-solid fa-star-half-stroke"></i>
				<?php endif; ?>
				<?php for ( $i = 0; $i < $empty_stars; $i++ ) : ?>
					<i class="fa-regular fa-star"></i>
				<?php endfor; ?>
			</span>
			<span class="tracksies-rating-text">
				<span class="tracksies-rating-value"><?php echo esc_html( number_format( $average, 1 ) ); ?></span>
				<?php esc_html_e( 'out of', 'trustie' ); ?>
				<span>5</span>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: number of reviews wrapped in span */
						__( 'based on %s reviews', 'trustie' ),
						'<span>' . esc_html( number_format_i18n( $stats['total'] ) ) . '</span>'
					),
					array( 'span' => array() )
				);
				?>
			</span>
			<?php if ( $has_sources ) : ?>
				<span class="tracksies-rating-sources">
					<?php
					$sources = array();
					if ( $product_count > 0 ) {
						/* translators: %d: number of product reviews */
						$sources[] = sprintf( _n( '%d product', '%d products', $product_count, 'trustie' ), $product_count );
					}
					if ( $testimonial_count > 0 ) {
						/* translators: %d: number of testimonials */
						$sources[] = sprintf( _n( '%d testimonial', '%d testimonials', $testimonial_count, 'trustie' ), $testimonial_count );
					}
					if ( $google_count > 0 ) {
						/* translators: %d: number of Google reviews */
						$sources[] = sprintf( _n( '%d Google', '%d Google', $google_count, 'trustie' ), $google_count );
					}
					echo esc_html( '(' . implode( ', ', $sources ) . ')' );
					?>
				</span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get review statistics.
	 *
	 * @param array $atts Attributes.
	 * @return array
	 */
	private function get_review_stats( $atts ) {
		$_t_start  = microtime( true );
		$cache_key = 'trustie_rp_stats_' . md5( wp_json_encode( $atts ) );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			$this->log_timing( 'get_review_stats CACHED', $_t_start );
			return $cached;
		}

		$stats = array(
			'total'     => 0,
			'average'   => 0,
			'breakdown' => array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 ),
			'sources'   => array(
				'product'     => 0,
				'testimonial' => 0,
				'google'      => 0,
			),
		);

		// Track each source's average + count so the combined average can be a
		// proper weighted mean. Computing the average from $stats['breakdown']
		// alone underweights Google, whose breakdown only ever holds the 5-review
		// Places API sample even when the merchant has thousands of reviews —
		// dividing the sample's rating sum by the true total gave an artificially
		// low average.
		$weighted_total = 0.0;
		$weighted_count = 0;

		// Get WooCommerce product reviews if available.
		if ( class_exists( 'WooCommerce' ) && ( empty( $atts['types'] ) || 'all' === $atts['types'] || 'product' === $atts['types'] ) ) {
			$wc_stats = $this->get_wc_review_stats( $atts );
			$stats['sources']['product'] = $wc_stats['total'];
			$stats['total'] += $wc_stats['total'];

			foreach ( $wc_stats['breakdown'] as $rating => $count ) {
				$stats['breakdown'][ $rating ] += $count;
			}

			if ( $wc_stats['total'] > 0 ) {
				$weighted_total += $wc_stats['average'] * $wc_stats['total'];
				$weighted_count += $wc_stats['total'];
			}
		}

		// Get testimonials stats.
		if ( class_exists( 'Trustie_Testimonials' ) && $this->is_feature_enabled( 'testimonials' ) ) {
			$distribution = Trustie_Testimonials::get_instance()->get_rating_distribution();
			$stats['sources']['testimonial'] = $distribution['total'];
			$stats['total'] += $distribution['total'];
			foreach ( $distribution['breakdown'] as $rating => $count ) {
				$stats['breakdown'][ $rating ] += $count;
			}

			if ( ! empty( $distribution['total'] ) ) {
				// Some get_rating_distribution() returns omit 'average' — fall back
				// to computing it from the (full) breakdown here, which is correct
				// because testimonials don't have the Places-API sample problem.
				$t_avg = isset( $distribution['average'] ) ? (float) $distribution['average'] : 0;
				if ( ! $t_avg ) {
					$t_rating = 0;
					foreach ( $distribution['breakdown'] as $rating => $count ) {
						$t_rating += $rating * $count;
					}
					$t_avg = $distribution['total'] > 0 ? $t_rating / $distribution['total'] : 0;
				}
				$weighted_total += $t_avg * $distribution['total'];
				$weighted_count += $distribution['total'];
			}
		}

		// Get Google reviews stats.
		if ( class_exists( 'Trustie_Google' ) && $this->is_feature_enabled( 'google_reviews' ) ) {
			$google_stats = $this->get_google_review_stats();
			$stats['sources']['google'] = $google_stats['total'];
			$stats['total'] += $google_stats['total'];

			foreach ( $google_stats['breakdown'] as $rating => $count ) {
				$stats['breakdown'][ $rating ] += $count;
			}

			if ( $google_stats['total'] > 0 ) {
				$weighted_total += $google_stats['average'] * $google_stats['total'];
				$weighted_count += $google_stats['total'];
			}
		}

		$stats['average'] = $weighted_count > 0 ? $weighted_total / $weighted_count : 0;

		set_transient( $cache_key, $stats, 5 * MINUTE_IN_SECONDS );

		$this->log_timing( 'get_review_stats UNCACHED', $_t_start );
		return $stats;
	}

	/**
	 * Diagnostic timing log — used to narrow down which reviews-page stage
	 * is slow. Logs to Trustie's debug log only when the duration exceeds
	 * the threshold AND Tracksies_Debug exists. Threshold is intentionally
	 * low (50ms) so quick wins still show up; cached paths should always
	 * fall well below it.
	 *
	 * @param string $label   Operation label.
	 * @param float  $start   microtime(true) at start.
	 */
	private function log_timing( $label, $start ) {
		if ( ! class_exists( 'Tracksies_Debug' ) ) {
			return;
		}
		$elapsed_ms = ( microtime( true ) - $start ) * 1000;
		if ( $elapsed_ms < 50 ) {
			return;
		}
		Tracksies_Debug::info( 'trustie', sprintf( 'reviews-page: %s — %.1fms', $label, $elapsed_ms ) );
	}

/**
	 * Get Google review stats.
	 *
	 * @return array
	 */
	private function get_google_review_stats() {
		$stats = array(
			'total'     => 0,
			'average'   => 0,
			'breakdown' => array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 ),
		);

		if ( ! class_exists( 'Trustie_Google' ) ) {
			return $stats;
		}

		$handler = Trustie_Google::get_instance();
		// The whole sample, including reviews under the saved Minimum Rating:
		// this counts ratings, and a count that skipped the low ones would lie.
		$data    = $handler->get_reviews( true );

		// Handle the nested structure: get_reviews() returns { reviews: [...], place_name: ... }
		if ( is_wp_error( $data ) || empty( $data['reviews'] ) ) {
			return $stats;
		}

		$reviews = $data['reviews'];
		if ( empty( $reviews ) || ! is_array( $reviews ) ) {
			return $stats;
		}

		// Breakdown is computed from the sample we have. The Places API caps the
		// returned reviews array at 5 even when the merchant has hundreds, so this
		// histogram is only ever a 5-review sample — but it's the best per-rating
		// data we have to work with.
		foreach ( $reviews as $review ) {
			$rating = isset( $review['rating'] ) ? (int) $review['rating'] : 5;
			if ( $rating >= 1 && $rating <= 5 ) {
				$stats['breakdown'][ $rating ]++;
			}
		}

		// Use the merchant's true total + average from Places metadata. Without
		// this, "Based on N reviews" said "5" for shops with thousands of Google
		// reviews and the aggregate average was computed only from the 5-review
		// sample. The floating-widget already uses these fields and was correct.
		$api_total   = isset( $data['total_reviews'] ) ? (int) $data['total_reviews'] : 0;
		$api_average = isset( $data['average_rating'] ) ? (float) $data['average_rating'] : 0;

		$stats['total']   = $api_total > 0 ? $api_total : count( $reviews );
		$stats['average'] = $api_average > 0 ? $api_average : 0;

		return $stats;
	}

	/**
	 * Get WooCommerce review stats.
	 *
	 * @param array $atts Attributes.
	 * @return array
	 */
	private function get_wc_review_stats( $atts ) {
		global $wpdb;

		$stats = array(
			'total'     => 0,
			'average'   => 0,
			'breakdown' => array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 ),
		);

		$where = "c.comment_approved = '1' AND c.comment_type = 'review'";

		if ( ! empty( $atts['product_id'] ) ) {
			$where .= $wpdb->prepare( ' AND c.comment_post_ID = %d', $atts['product_id'] );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Aggregate stats queries; $where is built from safe constants and $wpdb->prepare().

		// Get total and average.
		$result = $wpdb->get_row(
			"SELECT COUNT(*) as total, AVG(CAST(cm.meta_value AS DECIMAL(10,2))) as average
			FROM {$wpdb->comments} c
			INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
			WHERE {$where}"
		);

		if ( $result ) {
			$stats['total']   = (int) $result->total;
			$stats['average'] = (float) $result->average;
		}

		// Get breakdown.
		$breakdown = $wpdb->get_results(
			"SELECT CAST(cm.meta_value AS UNSIGNED) as rating, COUNT(*) as count
			FROM {$wpdb->comments} c
			INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
			WHERE {$where}
			GROUP BY rating"
		);

		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

		foreach ( $breakdown as $row ) {
			$r = (int) $row->rating;
			if ( $r >= 1 && $r <= 5 ) {
				$stats['breakdown'][ $r ] = (int) $row->count;
			}
		}

		return $stats;
	}

	/**
	 * AJAX handler for loading reviews.
	 */
	public function ajax_load_reviews() {
		check_ajax_referer( 'trustie_reviews_page', 'nonce' );

		$page       = max( 1, absint( wp_unslash( $_POST['page'] ?? 1 ) ) );
		$per_page   = max( 1, min( 50, absint( wp_unslash( $_POST['per_page'] ?? 12 ) ) ) );
		$types      = sanitize_text_field( wp_unslash( $_POST['types'] ?? 'all' ) );
		$product_id = absint( wp_unslash( $_POST['product_id'] ?? 0 ) );
		$rating     = absint( wp_unslash( $_POST['rating'] ?? 0 ) );
		$sort       = sanitize_key( wp_unslash( $_POST['sort'] ?? 'newest' ) );
		$type       = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) );

		$reviews = $this->fetch_reviews( array(
			'page'       => $page,
			'per_page'   => $per_page,
			'types'      => $types,
			'product_id' => $product_id,
			'rating'     => $rating,
			'sort'       => $sort,
			'type'       => $type,
		) );

		$html = '';
		foreach ( $reviews['items'] as $review ) {
			$html .= trustie_card_renderer()->render( $review, array(
				'show_photos'   => true,
				'show_response' => true,
				'show_product'  => true,
				'show_source'   => true,
				'show_helpful'  => true,
			) );
		}

		wp_send_json_success( array(
			'html'     => $html,
			'total'    => $reviews['total'],
			'pages'    => $reviews['pages'],
			'page'     => $page,
			'has_more' => $page < $reviews['pages'],
		) );
	}

	/**
	 * Fetch reviews with filters.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	private function fetch_reviews( $args ) {
		$_t_start = microtime( true );
		// Cache results — 5 minute TTL, invalidated by comment/review hooks.
		$cache_key = 'trustie_rp_' . md5( wp_json_encode( $args ) );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			$this->log_timing( 'fetch_reviews CACHED', $_t_start );
			return $cached;
		}

		$reviews = array(
			'items' => array(),
			'total' => 0,
			'pages' => 0,
		);

		$all_reviews = array();

		// Fetch WooCommerce product reviews if available.
		if ( class_exists( 'WooCommerce' ) && ( empty( $args['type'] ) || 'product' === $args['type'] ) ) {
			$wc_reviews  = $this->fetch_wc_reviews( $args );
			$all_reviews = array_merge( $all_reviews, $wc_reviews );
		}

		// Fetch Google reviews.
		if ( class_exists( 'Trustie_Google' ) && ( empty( $args['type'] ) || 'google' === $args['type'] ) ) {
			$google_reviews = $this->fetch_google_reviews( $args );
			$all_reviews    = array_merge( $all_reviews, $google_reviews );
		}

		// Fetch Testimonials.
		if ( class_exists( 'Trustie_Testimonials' ) && ( empty( $args['type'] ) || 'testimonial' === $args['type'] ) ) {
			$testimonial_reviews = $this->fetch_testimonials( $args );
			$all_reviews         = array_merge( $all_reviews, $testimonial_reviews );
		}

		// Apply rating filter.
		if ( ! empty( $args['rating'] ) ) {
			$rating      = (int) $args['rating'];
			$all_reviews = array_filter( $all_reviews, function( $r ) use ( $rating ) {
				return (int) $r['rating'] === $rating;
			} );
		}

		// Sort.
		usort( $all_reviews, function( $a, $b ) use ( $args ) {
			switch ( $args['sort'] ) {
				case 'oldest':
					return $a['date'] - $b['date'];
				case 'highest':
					return $b['rating'] - $a['rating'];
				case 'lowest':
					return $a['rating'] - $b['rating'];
				case 'newest':
				default:
					return $b['date'] - $a['date'];
			}
		} );

		// Paginate.
		$reviews['total'] = count( $all_reviews );
		$reviews['pages'] = ceil( $reviews['total'] / $args['per_page'] );
		$offset           = ( $args['page'] - 1 ) * $args['per_page'];
		$reviews['items'] = array_slice( $all_reviews, $offset, $args['per_page'] );

		// Cache for 5 minutes — invalidated by comment/review hooks.
		set_transient( $cache_key, $reviews, 5 * MINUTE_IN_SECONDS );

		$this->log_timing( sprintf( 'fetch_reviews UNCACHED (wc=%d google=%d testimonials=%d total=%d)',
			isset( $wc_reviews ) ? count( $wc_reviews ) : 0,
			isset( $google_reviews ) ? count( $google_reviews ) : 0,
			isset( $testimonial_reviews ) ? count( $testimonial_reviews ) : 0,
			$reviews['total']
		), $_t_start );

		return $reviews;
	}

	/**
	 * Flush all reviews page transient caches.
	 */
	public function flush_reviews_cache() {
		global $wpdb;

		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			WHERE option_name LIKE '_transient_trustie_rp_%'
			OR option_name LIKE '_transient_timeout_trustie_rp_%'"
		);
	}

	/**
	 * Fetch WooCommerce reviews.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function fetch_wc_reviews( $args ) {
		$reviews = array();

		$comment_args = array(
			'type'              => 'review',
			'status'            => 'approve',
			'number'            => 200,
			'update_meta_cache' => false, // We'll prime cache in bulk below.
		);

		if ( ! empty( $args['product_id'] ) ) {
			$comment_args['post_id'] = $args['product_id'];
		}

		$comments = get_comments( $comment_args );

		if ( empty( $comments ) ) {
			return $reviews;
		}

		// Collect IDs for batch operations.
		$comment_ids = wp_list_pluck( $comments, 'comment_ID' );
		$post_ids    = array_unique( wp_list_pluck( $comments, 'comment_post_ID' ) );

		// Prime comment meta cache — ONE query for all comment meta.
		update_meta_cache( 'comment', $comment_ids );

		// Batch-load all products — one query instead of one per review.
		$products_map = array();
		if ( ! empty( $post_ids ) ) {
			$products = wc_get_products( array(
				'include' => $post_ids,
				'limit'   => count( $post_ids ),
			) );
			foreach ( $products as $product ) {
				$products_map[ $product->get_id() ] = $product;
			}
		}

		// Collect product image IDs and prime their cache.
		$attachment_ids = array();
		foreach ( $products_map as $product ) {
			$img_id = $product->get_image_id();
			if ( $img_id ) {
				$attachment_ids[] = $img_id;
			}
		}
		if ( ! empty( $attachment_ids ) ) {
			_prime_post_caches( array_unique( array_map( 'absint', $attachment_ids ) ), true, true );
		}

		// Now loop — all get_comment_meta() calls hit the primed cache (zero queries).
		foreach ( $comments as $comment ) {
			$rating   = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
			$verified = get_comment_meta( $comment->comment_ID, 'verified', true );
			$product  = $products_map[ $comment->comment_post_ID ] ?? null;

			$reviews[] = array(
				'id'            => $comment->comment_ID,
				'type'          => 'product',
				'rating'        => $rating,
				'title'         => get_comment_meta( $comment->comment_ID, '_trustie_title', true ) ?: '',
				'author'        => $comment->comment_author,
				'content'       => $comment->comment_content,
				'date'          => strtotime( $comment->comment_date ),
				'date_display'  => human_time_diff( strtotime( $comment->comment_date ) ) . ' ' . __( 'ago', 'trustie' ),
				'verified'      => (bool) $verified,
				'product_id'    => $comment->comment_post_ID,
				'product_name'  => $product ? $product->get_name() : '',
				'product_url'   => $product ? $product->get_permalink() : '',
				'product_image' => $product ? wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) : '',
			);
		}

		return $reviews;
	}

	/**
	 * Fetch Google reviews.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function fetch_google_reviews( $args ) {
		$reviews = array();

		if ( ! class_exists( 'Trustie_Google' ) ) {
			return $reviews;
		}

		$handler = Trustie_Google::get_instance();
		$data    = $handler->get_reviews();

		// Handle the nested structure: get_reviews() returns { reviews: [...], place_name: ... }
		if ( is_wp_error( $data ) || empty( $data['reviews'] ) ) {
			return $reviews;
		}

		$google_data = $data['reviews'];
		foreach ( $google_data as $review ) {
			$reviews[] = array(
				'id'           => md5( ( $review['author_name'] ?? '' ) . ( $review['time'] ?? '' ) ),
				'type'         => 'google',
				'rating'       => (int) ( $review['rating'] ?? 5 ),
				'author'       => $review['author_name'] ?? '',
				'content'      => $review['text'] ?? '',
				'date'         => $review['time'] ?? time(),
				'date_display' => human_time_diff( $review['time'] ?? time() ) . ' ' . __( 'ago', 'trustie' ),
				'verified'     => false,
				'avatar'       => $review['profile_photo_url'] ?? '',
				'reply'        => $review['owner_reply'] ?? '',
			);
		}

		return $reviews;
	}

	/**
	 * Fetch testimonials.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function fetch_testimonials( $args ) {
		$reviews = array();

		if ( ! class_exists( 'Trustie_Testimonials' ) ) {
			return $reviews;
		}

		$handler      = Trustie_Testimonials::get_instance();
		$testimonials = $handler->get_testimonials( array( 'limit' => 100 ) );

		if ( empty( $testimonials ) ) {
			return $reviews;
		}

		foreach ( $testimonials as $testimonial ) {
			$rating = ! empty( $testimonial['rating'] ) ? (int) $testimonial['rating'] : 5;
			$date   = ! empty( $testimonial['date'] ) ? strtotime( $testimonial['date'] ) : time();

			$reviews[] = array(
				'id'           => 'testimonial-' . ( $testimonial['id'] ?? md5( ( $testimonial['name'] ?? '' ) . $date ) ),
				'type'         => 'testimonial',
				'rating'       => $rating,
				'author'       => $testimonial['name'] ?? '',
				'content'      => wp_strip_all_tags( $testimonial['content'] ?? '' ),
				'date'         => $date,
				'date_display' => human_time_diff( $date ) . ' ' . __( 'ago', 'trustie' ),
				'verified'     => false,
				'company'      => $testimonial['company'] ?? '',
				'role'         => $testimonial['role'] ?? '',
				'avatar'       => $testimonial['photo'] ?? '',
			);
		}

		return $reviews;
	}

	/**
	 * Get available review sources.
	 *
	 * @param string $filter Comma-separated list of sources (empty for auto-detect).
	 * @return array Array of source_key => label pairs.
	 */
	private function get_available_sources( $filter = '' ) {
		$all_sources = array(
			'all'         => __( 'All Reviews', 'trustie' ),
			'product'     => __( 'Product Reviews', 'trustie' ),
			'testimonial' => __( 'Testimonials', 'trustie' ),
			'google'      => __( 'Google Reviews', 'trustie' ),
		);

		// If a filter is specified, use that.
		if ( ! empty( $filter ) ) {
			$requested = array_map( 'trim', explode( ',', $filter ) );
			$sources   = array( 'all' => $all_sources['all'] );

			foreach ( $requested as $key ) {
				if ( isset( $all_sources[ $key ] ) && 'all' !== $key ) {
					$sources[ $key ] = $all_sources[ $key ];
				}
			}

			return $sources;
		}

		// Auto-detect available sources.
		$sources = array( 'all' => $all_sources['all'] );

		// WooCommerce product reviews.
		if ( class_exists( 'WooCommerce' ) ) {
			$sources['product'] = $all_sources['product'];
		}

		// Testimonials.
		if ( class_exists( 'Trustie_Testimonials' ) && $this->is_feature_enabled( 'testimonials' ) ) {
			$sources['testimonial'] = $all_sources['testimonial'];
		}

		// Google reviews — only show tab if API is configured and has data.
		if ( class_exists( 'Trustie_Google' ) && $this->is_feature_enabled( 'google_reviews' ) ) {
			$google_data = Trustie_Google::get_instance()->get_reviews();
			if ( ! is_wp_error( $google_data ) && is_array( $google_data ) && ! empty( $google_data['reviews'] ) ) {
				$sources['google'] = $all_sources['google'];
			}
		}

		return $sources;
	}

	/**
	 * Render source tabs for tabbed layout.
	 *
	 * @param array  $sources       Available sources.
	 * @param string $primary_color Primary brand color.
	 */
	private function render_source_tabs( $sources, $primary_color ) {
		$active_type = 'all';
		?>
		<nav class="tracksies-reviews-tabs" role="tablist">
			<?php foreach ( $sources as $source_key => $source_label ) : ?>
				<button type="button"
					role="tab"
					class="tracksies-reviews-tab <?php echo esc_attr( $source_key === $active_type ? 'tracksies-reviews-tab--active' : '' ); ?>"
					data-source="<?php echo esc_attr( $source_key ); ?>"
					aria-selected="<?php echo esc_attr( $source_key === $active_type ? 'true' : 'false' ); ?>">
					<?php if ( 'google' === $source_key ) : ?>
						<img src="https://www.google.com/favicon.ico" alt="" width="14" height="14" style="vertical-align: middle; margin-right: 4px;">
					<?php endif; ?>
					<?php echo esc_html( $source_label ); ?>
				</button>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Check if a feature is enabled.
	 *
	 * @param string $feature Feature key (e.g., 'testimonials', 'google_reviews').
	 * @return bool True if enabled.
	 */
	private function is_feature_enabled( $feature ) {
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			return tracksies_feature_enabled( 'trustie_free.' . $feature );
		}

		// Default to true if feature system not loaded (standalone mode).
		return true;
	}
}
