<?php
/**
 * Floating Reviews Widget.
 *
 * Self-contained widget rendering for the floating reviews panel.
 * Used by both Trustie Free and Trustie Pro via delegation from Trustie_Display.
 *
 * @package Trustie
 * @since 1.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRUSTIE_WIDGET_VERSION' ) || class_exists( 'Trustie_Widget', false ) ) {
	return;
}
define( 'TRUSTIE_WIDGET_VERSION', '1.0.0' );
define( 'TRUSTIE_WIDGET_LOADED', true ); // Backward compat.

/**
 * Trustie Widget class.
 */
class Trustie_Widget {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Widget
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Widget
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
	private function __construct() {}

	/**
	 * Check if a feature is enabled.
	 *
	 * @param string $feature Feature name (without plugin prefix).
	 * @return bool True if feature is enabled.
	 */
	private function is_feature_enabled( $feature ) {
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
				return tracksies_feature_enabled( 'trustie.' . $feature );
			}
			return tracksies_feature_enabled( 'trustie_free.' . $feature );
		}

		$settings = get_option( 'trustie_settings', array() );
		$key      = 'enable_' . $feature;
		return isset( $settings[ $key ] ) ? (bool) $settings[ $key ] : true;
	}

	/**
	 * Check if floating widget is enabled.
	 *
	 * @return bool True if floating widget is enabled.
	 */
	public function is_enabled() {
		if ( function_exists( 'tracksies_feature_enabled' ) ) {
			if ( defined( 'TRUSTIE_PRO_VERSION' ) ) {
				return tracksies_feature_enabled( 'trustie.floating_widget' );
			}
			return tracksies_feature_enabled( 'trustie_free.floating_widget' );
		}

		$trustie_settings = get_option( 'trustie_settings', array() );

		if ( isset( $trustie_settings['features']['floating_widget'] ) ) {
			return (bool) $trustie_settings['features']['floating_widget'];
		}

		if ( isset( $trustie_settings['enable_floating_widget'] ) ) {
			return (bool) $trustie_settings['enable_floating_widget'];
		}

		$tracksies_settings = get_option( 'tracksies_settings', array() );
		if ( isset( $tracksies_settings['floating_widget_enabled'] ) ) {
			return (bool) $tracksies_settings['floating_widget_enabled'];
		}
		if ( isset( $tracksies_settings['trustie_widget_enabled'] ) ) {
			return (bool) $tracksies_settings['trustie_widget_enabled'];
		}

		return true;
	}

	/**
	 * Render the floating widget.
	 *
	 * Called from Trustie_Display::render_floating_widget() via delegation.
	 */
	public function render() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		// Hide on staff dashboard pages.
		global $post;
		if ( is_a( $post, 'WP_Post' ) ) {
			$staff_shortcodes = array(
				'tracksies_staff_dashboard',
				'tracksies_staff_hub',
				'tracksies_packing_dashboard',
				'tracksies_returns_dashboard',
			);
			foreach ( $staff_shortcodes as $shortcode ) {
				if ( has_shortcode( $post->post_content, $shortcode ) ) {
					return;
				}
			}
		}

		$settings = function_exists( 'trustie_get_settings' ) ? trustie_get_settings() : array();
		$settings = apply_filters( 'trustie_settings', $settings );

		// Get widget source settings.
		$trustie_settings = get_option( 'trustie_settings', array() );
		$widget_sources   = $trustie_settings['widget_sources'] ?? array( 'product', 'site', 'testimonial', 'google' );

		// Collect reviews from enabled sources.
		$all_reviews     = array();
		$source_counts   = array();
		$total_rating    = 0;
		$total_count     = 0;
		$has_woocommerce = class_exists( 'WooCommerce' );

		// Product reviews.
		if ( $has_woocommerce && in_array( 'product', $widget_sources, true ) ) {
			$this->collect_product_reviews( $all_reviews, $source_counts, $total_rating, $total_count );
		}

		// Google reviews.
		if ( class_exists( 'Trustie_Google' ) && $this->is_feature_enabled( 'google_reviews' ) && in_array( 'google', $widget_sources, true ) ) {
			$this->collect_google_reviews( $all_reviews, $source_counts, $total_rating, $total_count );
		}

		// Testimonials.
		if ( class_exists( 'Trustie_Testimonials' ) && $this->is_feature_enabled( 'testimonials' ) && in_array( 'testimonial', $widget_sources, true ) ) {
			$this->collect_testimonials( $all_reviews, $source_counts, $total_rating, $total_count );
		}

		// Site/store reviews.
		if ( class_exists( 'Trustie_Pro_Reviews' ) && $this->is_feature_enabled( 'site_reviews' ) && in_array( 'site', $widget_sources, true ) ) {
			$this->collect_site_reviews( $all_reviews, $source_counts, $total_rating, $total_count );
		}

		// Sort by date (newest first).
		usort( $all_reviews, function( $a, $b ) {
			return ( $b['date'] ?? 0 ) - ( $a['date'] ?? 0 );
		} );

		// Balance reviews round-robin across sources.
		$all_reviews   = $this->balance_reviews( $all_reviews );
		$source_counts = $this->count_sources( $all_reviews );

		// IMPORTANT: get_accurate_counts() is the SINGLE SOURCE OF TRUTH for review counts.
		// The collect_*() methods above only fetch 10 reviews per source for DISPLAY.
		// Never use $total_count or $total_rating from collect methods for the aggregate —
		// those are capped at 10 per source. Always use get_accurate_counts() for totals.
		$accurate_counts = $this->get_accurate_counts( $widget_sources, $settings );
		$review_count    = $accurate_counts['total'];
		$avg_rating      = $accurate_counts['avg_rating'];

		// Use accurate source counts for the breakdown display (not the balanced 10).
		$accurate_source_counts = $accurate_counts['source_counts'] ?? array();
		if ( ! empty( $accurate_source_counts ) ) {
			$source_counts = $accurate_source_counts;
		}

		$has_tabs = count( $source_counts ) > 1;

		// Widget position.
		$position_class = $this->get_position_class( $settings );

		?>
		<div id="trustie-widget" class="trustie-widget <?php echo esc_attr( $position_class ); ?>">
			<!-- Tab Button -->
			<button type="button" class="trustie-widget__tab" aria-expanded="false" aria-controls="trustie-widget__panel">
				<span class="trustie-widget__tab-icon">
					<i class="fa-solid fa-star"></i>
				</span>
				<span class="trustie-widget__tab-text"><?php esc_html_e( 'Reviews', 'trustie' ); ?></span>
			</button>

			<!-- Panel -->
			<div id="trustie-widget__panel" class="trustie-widget__panel" aria-hidden="true">
				<div class="trustie-widget__header">
					<h3 class="trustie-widget__title">
						<i class="fa-solid fa-comments"></i>
						<?php esc_html_e( 'Customer Reviews', 'trustie' ); ?>
					</h3>
					<button type="button" class="trustie-widget__close" aria-label="<?php esc_attr_e( 'Close', 'trustie' ); ?>">
						<i class="fa-solid fa-xmark"></i>
					</button>
				</div>

				<div class="trustie-widget__content">
					<?php if ( $review_count > 0 ) : ?>
						<!-- Aggregate Rating -->
						<div class="trustie-widget__aggregate">
							<span class="trustie-widget__aggregate-score"><?php echo esc_html( number_format( $avg_rating, 1 ) ); ?></span>
							<div class="trustie-widget__aggregate-stars">
								<?php
								echo wp_kses_post( $this->render_stars( $avg_rating ) );
							?>
							</div>
							<span class="trustie-widget__aggregate-count">
								<?php
								printf(
									/* translators: %d: number of reviews */
									esc_html( _n( 'Based on %d review', 'Based on %d reviews', $review_count, 'trustie' ) ),
									intval( $review_count )
								);
								?>
							</span>
							<?php if ( count( $source_counts ) > 1 ) : ?>
								<span class="trustie-widget__sources">
									<?php
									$source_labels = array();
									if ( ! empty( $source_counts['product'] ) ) {
										/* translators: %d: number of product reviews */
										$source_labels[] = sprintf( _n( '%d product', '%d products', intval( $source_counts['product'] ), 'trustie' ), intval( $source_counts['product'] ) );
									}
									if ( ! empty( $source_counts['google'] ) ) {
										/* translators: %d: number of Google reviews */
										$source_labels[] = sprintf( _n( '%d Google', '%d Google', intval( $source_counts['google'] ), 'trustie' ), intval( $source_counts['google'] ) );
									}
									if ( ! empty( $source_counts['testimonial'] ) ) {
										/* translators: %d: number of testimonials */
										$source_labels[] = sprintf( _n( '%d testimonial', '%d testimonials', intval( $source_counts['testimonial'] ), 'trustie' ), intval( $source_counts['testimonial'] ) );
									}
									if ( ! empty( $source_counts['site'] ) ) {
										/* translators: %d: number of store reviews */
										$source_labels[] = sprintf( _n( '%d store review', '%d store reviews', intval( $source_counts['site'] ), 'trustie' ), intval( $source_counts['site'] ) );
									}
									echo esc_html( implode( ', ', $source_labels ) );
									?>
								</span>
							<?php endif; ?>
						</div>

						<?php if ( $has_tabs ) : ?>
							<!-- Source Tabs -->
							<div class="trustie-widget__tabs">
								<button type="button" class="trustie-widget__tab-btn active" data-source="all" aria-label="<?php esc_attr_e( 'Show all reviews', 'trustie' ); ?>">
									<?php esc_html_e( 'All', 'trustie' ); ?>
								</button>
								<?php if ( ! empty( $source_counts['product'] ) ) : ?>
									<button type="button" class="trustie-widget__tab-btn" data-source="product" aria-label="<?php esc_attr_e( 'Show product reviews', 'trustie' ); ?>">
										<?php esc_html_e( 'Products', 'trustie' ); ?>
									</button>
								<?php endif; ?>
								<?php if ( ! empty( $source_counts['google'] ) ) : ?>
									<button type="button" class="trustie-widget__tab-btn" data-source="google" aria-label="<?php esc_attr_e( 'Show Google reviews', 'trustie' ); ?>">
										<img src="https://www.google.com/favicon.ico" alt="" width="12" height="12" aria-hidden="true">
										<?php esc_html_e( 'Google', 'trustie' ); ?>
									</button>
								<?php endif; ?>
								<?php if ( ! empty( $source_counts['testimonial'] ) ) : ?>
									<button type="button" class="trustie-widget__tab-btn" data-source="testimonial" aria-label="<?php esc_attr_e( 'Show testimonials', 'trustie' ); ?>">
										<?php esc_html_e( 'Testimonials', 'trustie' ); ?>
									</button>
								<?php endif; ?>
								<?php if ( ! empty( $source_counts['site'] ) ) : ?>
									<button type="button" class="trustie-widget__tab-btn" data-source="site" aria-label="<?php esc_attr_e( 'Show store reviews', 'trustie' ); ?>">
										<?php esc_html_e( 'Store', 'trustie' ); ?>
									</button>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<!-- Reviews List -->
						<div class="trustie-widget__reviews">
							<?php foreach ( $all_reviews as $review ) : ?>
								<?php $this->render_review_card( $review ); ?>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<div class="trustie-widget__empty">
							<?php esc_html_e( 'No reviews yet. Be the first to share your experience!', 'trustie' ); ?>
						</div>
					<?php endif; ?>
				</div>

				<?php
				$reviews_page_url = $this->get_reviews_page_url( $has_woocommerce );
				if ( $reviews_page_url ) :
				?>
				<div class="trustie-widget__footer">
					<a href="<?php echo esc_url( $reviews_page_url ); ?>" class="trustie-widget__cta">
						<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
						<?php esc_html_e( 'More Reviews', 'trustie' ); ?>
					</a>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Collect product reviews from WooCommerce.
	 *
	 * @param array $all_reviews   Reviews array (modified by reference).
	 * @param array $source_counts Source counts (modified by reference).
	 * @param int   $total_rating  Total rating sum (modified by reference).
	 * @param int   $total_count   Total review count (modified by reference).
	 */
	private function collect_product_reviews( &$all_reviews, &$source_counts, &$total_rating, &$total_count ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off query for widget, no suitable caching API.
		$product_ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' LIMIT 10000"
		);

		if ( empty( $product_ids ) ) {
			return;
		}

		$product_reviews = get_comments( array(
			'post__in' => $product_ids,
			'status'   => 'approve',
			'type'     => 'review',
			'number'   => 10,
			'orderby'  => 'comment_date_gmt',
			'order'    => 'DESC',
		) );

		if ( empty( $product_reviews ) ) {
			return;
		}

		foreach ( $product_reviews as $review ) {
			$rating  = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			$product = wc_get_product( $review->comment_post_ID );

			$all_reviews[] = array(
				'type'         => 'product',
				'rating'       => $rating,
				'title'        => get_comment_meta( $review->comment_ID, '_trustie_title', true ) ?: '',
				'content'      => $review->comment_content,
				'author'       => $review->comment_author,
				'verified'     => (bool) get_comment_meta( $review->comment_ID, 'verified', true ),
				'date'         => strtotime( $review->comment_date ),
				'product_name' => $product ? $product->get_name() : '',
				'product_url'  => $product ? get_permalink( $product->get_id() ) . '#reviews' : '',
			);

			if ( $rating ) {
				$total_rating += $rating;
				$total_count++;
			}
		}
		$source_counts['product'] = count( $product_reviews );
	}

	/**
	 * Collect Google reviews.
	 *
	 * @param array $all_reviews   Reviews array (modified by reference).
	 * @param array $source_counts Source counts (modified by reference).
	 * @param int   $total_rating  Total rating sum (modified by reference).
	 * @param int   $total_count   Total review count (modified by reference).
	 */
	private function collect_google_reviews( &$all_reviews, &$source_counts, &$total_rating, &$total_count ) {
		// OAuth / Business Profile API mode: reviews are stored in wp_comments
		// with comment_type = 'trustie_google'. Pull up to 10 for the widget.
		// The mode flag is authoritative — if the merchant picked OAuth mode,
		// we never fall back to the Places API 5-cap (which would silently
		// override their choice and make the premium feature invisible).
		$oauth_mode = class_exists( 'Trustie_Pro_Google_Reviews' )
			&& 'oauth' === ( Trustie_Pro_Google_Reviews::get_instance()->get_settings()['mode'] ?? 'places' );

		if ( $oauth_mode ) {

			$comments = get_comments( array(
				'type'    => Trustie_Pro_Google_Reviews::COMMENT_TYPE,
				'status'  => 'approve',
				'number'  => 10,
				'orderby' => 'comment_date',
				'order'   => 'DESC',
			) );

			$count = 0;
			foreach ( (array) $comments as $comment ) {
				$rating = (int) get_comment_meta( $comment->comment_ID, 'trustie_google_rating', true );
				if ( $rating <= 0 ) {
					$rating = 5;
				}

				$all_reviews[] = array(
					'type'    => 'google',
					'id'      => $comment->comment_ID,
					'rating'  => $rating,
					'content' => $comment->comment_content,
					'author'  => $comment->comment_author,
					'avatar'  => $comment->comment_author_url,
					'date'    => strtotime( $comment->comment_date_gmt ) ?: time(),
				);

				$total_rating += $rating;
				$total_count++;
				$count++;
			}
			$source_counts['google'] = $count;
			return;
		}

		// Places API (Quick setup) mode: up to 5 reviews from the transient cache.
		$google_handler = Trustie_Google::get_instance();
		$google_data    = $google_handler->get_reviews();

		if ( is_wp_error( $google_data ) || empty( $google_data['reviews'] ) ) {
			return;
		}

		$google_reviews = $google_data['reviews'];
		$count          = 0;
		foreach ( $google_reviews as $review ) {
			if ( $count >= 10 ) {
				break;
			}
			$rating = (int) ( $review['rating'] ?? 5 );

			$all_reviews[] = array(
				'type'    => 'google',
				'rating'  => $rating,
				'content' => $review['text'] ?? '',
				'author'  => $review['author_name'] ?? '',
				'avatar'  => $review['profile_photo_url'] ?? '',
				'date'    => $review['time'] ?? time(),
			);

			$total_rating += $rating;
			$total_count++;
			$count++;
		}
		$source_counts['google'] = $count;
	}

	/**
	 * Collect testimonials.
	 *
	 * @param array $all_reviews   Reviews array (modified by reference).
	 * @param array $source_counts Source counts (modified by reference).
	 * @param int   $total_rating  Total rating sum (modified by reference).
	 * @param int   $total_count   Total review count (modified by reference).
	 */
	private function collect_testimonials( &$all_reviews, &$source_counts, &$total_rating, &$total_count ) {
		$testimonial_handler = Trustie_Testimonials::get_instance();
		$testimonials        = $testimonial_handler->get_testimonials( array( 'limit' => 10 ) );

		if ( empty( $testimonials ) ) {
			return;
		}

		foreach ( $testimonials as $testimonial ) {
			$rating = ! empty( $testimonial['rating'] ) ? (int) $testimonial['rating'] : 5;

			$all_reviews[] = array(
				'type'    => 'testimonial',
				'rating'  => $rating,
				'content' => wp_strip_all_tags( $testimonial['content'] ?? '' ),
				'author'  => $testimonial['name'] ?? '',
				'company' => $testimonial['company'] ?? '',
				'role'    => $testimonial['role'] ?? '',
				'avatar'  => $testimonial['photo'] ?? '',
				'date'    => ! empty( $testimonial['date'] ) ? strtotime( $testimonial['date'] ) : time(),
			);

			$total_rating += $rating;
			$total_count++;
		}
		$source_counts['testimonial'] = count( $testimonials );
	}

	/**
	 * Collect store/site reviews from Trustie Pro.
	 *
	 * @param array $all_reviews   Reviews array (modified by reference).
	 * @param array $source_counts Source counts (modified by reference).
	 * @param int   $total_rating  Total rating sum (modified by reference).
	 * @param int   $total_count   Total review count (modified by reference).
	 */
	private function collect_site_reviews( &$all_reviews, &$source_counts, &$total_rating, &$total_count ) {
		$reviews_handler = Trustie_Pro_Reviews::get_instance();
		$site_reviews    = $reviews_handler->get_site_reviews( array( 'limit' => 10 ) );

		if ( empty( $site_reviews ) ) {
			return;
		}

		foreach ( $site_reviews as $review ) {
			$rating = (int) ( $review->rating ?? 5 );

			$all_reviews[] = array(
				'type'    => 'site',
				'rating'  => $rating,
				'title'   => $review->title ?? '',
				'content' => $review->content ?? '',
				'author'  => $review->author_name ?? '',
				'date'    => ! empty( $review->created_at ) ? strtotime( $review->created_at ) : time(),
			);

			if ( $rating ) {
				$total_rating += $rating;
				$total_count++;
			}
		}
		$source_counts['site'] = count( $site_reviews );
	}

	/**
	 * Balance reviews round-robin from each source.
	 *
	 * @param array $all_reviews All collected reviews.
	 * @return array Balanced subset.
	 */
	private function balance_reviews( $all_reviews ) {
		$by_source = array();
		foreach ( $all_reviews as $review ) {
			$type = $review['type'] ?? 'unknown';
			if ( ! isset( $by_source[ $type ] ) ) {
				$by_source[ $type ] = array();
			}
			$by_source[ $type ][] = $review;
		}

		$balanced     = array();
		$max_per      = 10;
		$total_limit  = 10;

		for ( $i = 0; $i < $max_per && count( $balanced ) < $total_limit; $i++ ) {
			foreach ( $by_source as $source_reviews ) {
				if ( isset( $source_reviews[ $i ] ) && count( $balanced ) < $total_limit ) {
					$balanced[] = $source_reviews[ $i ];
				}
			}
		}

		return $balanced;
	}

	/**
	 * Get accurate total counts across all enabled sources.
	 *
	 * The collect methods only fetch 10 per source for display. This method
	 * queries the actual totals for the aggregate count and average rating.
	 *
	 * @param array $widget_sources Enabled source types.
	 * @param array $settings       Widget settings.
	 * @return array { total: int, avg_rating: float }
	 */
	private function get_accurate_counts( $widget_sources, $settings ) {
		global $wpdb;

		$total          = 0;
		$rating_sum     = 0;
		$per_source     = array();
		$has_woo        = class_exists( 'WooCommerce' );

		// Product reviews.
		if ( $has_woo && in_array( 'product', $widget_sources, true ) ) {
			$row = $wpdb->get_row(
				"SELECT COUNT(*) AS cnt, COALESCE(SUM(cm.meta_value), 0) AS rating_sum
				FROM {$wpdb->comments} c
				INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
				WHERE c.comment_type = 'review' AND c.comment_approved = '1'"
			);
			if ( $row ) {
				$cnt = (int) $row->cnt;
				$total      += $cnt;
				$rating_sum += (float) $row->rating_sum;
				$per_source['product'] = $cnt;
			}
		}

		// Site reviews.
		if ( class_exists( 'Trustie_Pro_Reviews' ) && in_array( 'site', $widget_sources, true ) ) {
			$table = $wpdb->prefix . 'tracksies_reviews';
			$row = $wpdb->get_row(
				"SELECT COUNT(*) AS cnt, COALESCE(SUM(rating), 0) AS rating_sum
				FROM {$table} WHERE review_type = 'site' AND status = 'approved'"
			);
			if ( $row ) {
				$cnt = (int) $row->cnt;
				$total      += $cnt;
				$rating_sum += (float) $row->rating_sum;
				$per_source['site'] = $cnt;
			}
		}

		// Google reviews.
		if ( class_exists( 'Trustie_Google' ) && $this->is_feature_enabled( 'google_reviews' ) && in_array( 'google', $widget_sources, true ) ) {

			// OAuth mode is authoritative — mode flag wins over falling back
			// to Places silently. Empty wp_comments is a better signal ("no
			// synced reviews") than Places API returning 5 in contradiction
			// to what the merchant picked.
			$oauth_mode = class_exists( 'Trustie_Pro_Google_Reviews' )
				&& 'oauth' === ( Trustie_Pro_Google_Reviews::get_instance()->get_settings()['mode'] ?? 'places' );

			if ( $oauth_mode ) {

				$row = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT COUNT(*) AS cnt, COALESCE(AVG(cm.meta_value), 0) AS avg_rating
						FROM {$wpdb->comments} c
						INNER JOIN {$wpdb->commentmeta} cm
							ON c.comment_ID = cm.comment_id AND cm.meta_key = %s
						WHERE c.comment_type = %s AND c.comment_approved = '1'",
						'trustie_google_rating',
						Trustie_Pro_Google_Reviews::COMMENT_TYPE
					)
				);
				if ( $row && (int) $row->cnt > 0 ) {
					$cnt                  = (int) $row->cnt;
					$avg                  = (float) $row->avg_rating;
					$total               += $cnt;
					$rating_sum          += $avg * $cnt;
					$per_source['google'] = $cnt;
				}
			} else {
				// Places API (Quick setup) mode: aggregate totals come from the
				// API response even though we only display 5 individual reviews.
				$google_data = Trustie_Google::get_instance()->get_reviews();
				if ( ! is_wp_error( $google_data ) && is_array( $google_data ) ) {
					$google_total = (int) ( $google_data['total_reviews'] ?? 0 );
					$google_avg   = (float) ( $google_data['average_rating'] ?? 0 );
					if ( $google_total > 0 ) {
						$total               += $google_total;
						$rating_sum          += $google_avg * $google_total;
						$per_source['google'] = $google_total;
					}
				}
			}
		}

		// Testimonials.
		if ( class_exists( 'Trustie_Testimonials' ) && $this->is_feature_enabled( 'testimonials' ) && in_array( 'testimonial', $widget_sources, true ) ) {
			$testimonials = Trustie_Testimonials::get_instance()->get_testimonials( array( 'limit' => 1000 ) );
			if ( ! empty( $testimonials ) ) {
				$cnt = 0;
				foreach ( $testimonials as $t ) {
					$total++;
					$cnt++;
					$rating_sum += (int) ( $t['rating'] ?? 5 );
				}
				$per_source['testimonial'] = $cnt;
			}
		}

		return array(
			'total'        => $total,
			'avg_rating'   => $total > 0 ? round( $rating_sum / $total, 1 ) : 0,
			'source_counts' => $per_source,
		);
	}

	/**
	 * Count reviews by source type.
	 *
	 * @param array $reviews Reviews array.
	 * @return array Source type => count.
	 */
	private function count_sources( $reviews ) {
		$counts = array();
		foreach ( $reviews as $review ) {
			$type = $review['type'] ?? 'unknown';
			if ( ! isset( $counts[ $type ] ) ) {
				$counts[ $type ] = 0;
			}
			$counts[ $type ]++;
		}
		return $counts;
	}

	/**
	 * Render star rating HTML.
	 *
	 * @param float $rating Rating value (0-5).
	 * @return string HTML output.
	 */
	private function render_stars( $rating ) {
		$full_stars  = floor( $rating );
		$half_star   = ( $rating - $full_stars ) >= 0.5;
		$empty_stars = 5 - $full_stars - ( $half_star ? 1 : 0 );

		$html = '<span class="trustie-rating"><span class="trustie-rating-stars">';

		for ( $i = 0; $i < $full_stars; $i++ ) {
			$html .= '<i class="trustie-star trustie-star--full fa-solid fa-star"></i>';
		}
		if ( $half_star ) {
			$html .= '<i class="trustie-star trustie-star--half fa-solid fa-star-half-stroke"></i>';
		}
		for ( $i = 0; $i < $empty_stars; $i++ ) {
			$html .= '<i class="trustie-star trustie-star--empty fa-regular fa-star"></i>';
		}

		$html .= '</span></span>';
		return $html;
	}

	/**
	 * Render a single review card in the widget.
	 *
	 * @param array $review Review data.
	 */
	private function render_review_card( $review ) {
		$review_classes   = array( 'trustie-widget__review' );
		$review_classes[] = 'trustie-widget__review--' . esc_attr( $review['type'] );
		if ( ! empty( $review['verified'] ) ) {
			$review_classes[] = 'trustie-widget__review--verified';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $review_classes ) ); ?>" data-source="<?php echo esc_attr( $review['type'] ); ?>">
			<div class="trustie-widget__review-header">
				<div class="trustie-widget__rating">
					<?php for ( $i = 0; $i < (int) $review['rating']; $i++ ) : ?>
						<i class="fa-solid fa-star trustie-star-filled"></i>
					<?php endfor; ?>
					<?php for ( $i = (int) $review['rating']; $i < 5; $i++ ) : ?>
						<i class="fa-regular fa-star trustie-star-empty"></i>
					<?php endfor; ?>
				</div>
				<?php $this->render_source_badge( $review['type'] ); ?>
			</div>
			<?php if ( ! empty( $review['title'] ) ) : ?>
				<p class="trustie-widget__review-title"><?php echo esc_html( $review['title'] ); ?></p>
			<?php endif; ?>
			<p class="trustie-widget__text"><?php echo esc_html( wp_trim_words( $review['content'], 25, '...' ) ); ?></p>
			<div class="trustie-widget__author">
				<?php echo esc_html( $review['author'] ); ?>
				<?php if ( ! empty( $review['company'] ) ) : ?>
					<span> - <?php echo esc_html( $review['company'] ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $review['product_name'] ) && ! empty( $review['product_url'] ) ) : ?>
					<a href="<?php echo esc_url( $review['product_url'] ); ?>">
						<?php echo esc_html( wp_trim_words( $review['product_name'], 4, '...' ) ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render source badge for a review.
	 *
	 * @param string $type Review type.
	 */
	private function render_source_badge( $type ) {
		switch ( $type ) {
			case 'google':
				?>
				<span class="trustie-widget__source-badge trustie-widget__source-badge--google">
					<img src="https://www.google.com/favicon.ico" alt="Google" width="14" height="14">
				</span>
				<?php
				break;
			case 'testimonial':
				?>
				<span class="trustie-widget__source-badge trustie-widget__source-badge--testimonial">
					<i class="fa-solid fa-quote-left"></i>
				</span>
				<?php
				break;
			case 'product':
				?>
				<span class="trustie-widget__source-badge trustie-widget__source-badge--product">
					<i class="fa-solid fa-bag-shopping"></i>
				</span>
				<?php
				break;
			case 'site':
				?>
				<span class="trustie-widget__source-badge trustie-widget__source-badge--site">
					<i class="fa-solid fa-store"></i>
				</span>
				<?php
				break;
		}
	}

	/**
	 * Get the widget position CSS class.
	 *
	 * @param array $settings Plugin settings.
	 * @return string CSS class.
	 */
	private function get_position_class( $settings ) {
		$widget_position = $settings['floating_widget_position'] ?? $settings['widget_position'] ?? 'right';

		if ( 'right' === $widget_position ) {
			$pro_settings = get_option( 'trustie_pro_settings', array() );
			if ( ! empty( $pro_settings['widget_position'] ) ) {
				$widget_position = $pro_settings['widget_position'];
			}
		}

		if ( 'left' === $widget_position ) {
			return 'trustie-widget--left';
		} elseif ( 'bottom-right' === $widget_position || 'bottom-left' === $widget_position ) {
			return 'trustie-widget--bottom';
		}

		return 'trustie-widget--right';
	}

	/**
	 * Get the reviews page URL.
	 *
	 * Checks designated page first, then WooCommerce shop. Returns empty string if none found.
	 *
	 * @param bool $has_woocommerce Whether WooCommerce is active.
	 * @return string Reviews page URL, or empty string if no valid page is configured.
	 */
	private function get_reviews_page_url( $has_woocommerce ) {
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$reviews_page_id = ! empty( $layout_settings['reviews_page_id'] ) ? absint( $layout_settings['reviews_page_id'] ) : 0;

		if ( $reviews_page_id ) {
			return get_permalink( $reviews_page_id );
		}

		if ( $has_woocommerce && function_exists( 'wc_get_page_permalink' ) ) {
			$shop_url = wc_get_page_permalink( 'shop' );
			if ( $shop_url ) {
				return trailingslashit( $shop_url ) . '#reviews';
			}
		}

		return '';
	}
}
