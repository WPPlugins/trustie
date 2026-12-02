<?php
/**
 * Trustie Google Reviews.
 *
 * Fetch and display Google Business reviews via Places API.
 * Shared class used by both Trustie Free and Trustie Pro.
 *
 * @package Tracksies
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRUSTIE_GOOGLE_VERSION' ) || class_exists( 'Trustie_Google', false ) ) {
	return;
}
// 1.1.0 adds the trustie_google_reviews_data filter, the extension point Trustie
// Pro's Full access mode answers. Bumped so this copy beats an older bundled 1.0.0
// from a sibling plugin: a 1.0.0 copy winning the loader race has no filter call,
// and Pro's OAuth reviews would silently never be asked for.
// 1.2.0 makes the saved Minimum Rating apply: get_reviews() and the shortcode
// leave out individual reviews under it. Bumped for the same reason, since an
// older copy winning the race would go on showing every review.
define( 'TRUSTIE_GOOGLE_VERSION', '1.2.0' );
define( 'TRUSTIE_GOOGLE_LOADED', true ); // Backward compat.

/**
 * Trustie Google Reviews class.
 */
class Trustie_Google {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Google
	 */
	private static $instance = null;

	/**
	 * Cache key prefix.
	 *
	 * @var string
	 */
	private $cache_prefix = 'tracksies_google_reviews_';

	/**
	 * Cache duration in seconds (24 hours).
	 *
	 * @var int
	 */
	private $cache_duration = DAY_IN_SECONDS;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Google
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
		$this->register_shortcodes();
		$this->register_ajax();
		add_action( 'wp_enqueue_scripts', array( $this, 'register_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_styles' ) );
	}

	/**
	 * Register frontend styles.
	 *
	 * Hooked to wp_enqueue_scripts/admin_enqueue_scripts to avoid
	 * registering styles before the enqueue hooks are available.
	 */
	public function register_styles() {
		if ( wp_style_is( 'trustie-google-reviews', 'registered' ) ) {
			return;
		}

		// Find the CSS file relative to the plugin that loaded this class.
		// In Pro context TRUSTIE_PLUGIN_URL points at the bundled testimonials
		// dir (trustie-pro/includes/testimonials/) where google-reviews.css
		// does NOT exist — Pro keeps that CSS at trustie-pro/assets/css/.
		// Check Pro's URL first so Pro installs resolve to the real file;
		// fall back to TRUSTIE_PLUGIN_URL for Free standalone.
		$css_file = 'assets/css/google-reviews.css';
		$css_url  = '';

		if ( defined( 'TRUSTIE_PRO_PLUGIN_URL' ) ) {
			$css_url = TRUSTIE_PRO_PLUGIN_URL . $css_file;
		} elseif ( defined( 'TRUSTIE_PLUGIN_URL' ) ) {
			$css_url = TRUSTIE_PLUGIN_URL . $css_file;
		}

		if ( $css_url ) {
			$version = defined( 'TRUSTIE_VERSION' ) ? TRUSTIE_VERSION : ( defined( 'TRUSTIE_PRO_VERSION' ) ? TRUSTIE_PRO_VERSION : '1.0.0' );
			wp_register_style( 'trustie-google-reviews', $css_url, array(), $version );
		}
	}

	/**
	 * Register AJAX handlers.
	 */
	private function register_ajax() {
		add_action( 'wp_ajax_trustie_test_google_connection', array( $this, 'ajax_test_connection' ) );
	}

	/**
	 * AJAX: Test Google Places API connection.
	 */
	public function ajax_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'trustie' ) ) );
		}

		check_ajax_referer( 'trustie_google_test', 'nonce' );

		// Get settings from POST or from saved options.
		$api_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : $this->get_api_key();
		$place_id = isset( $_POST['place_id'] ) ? sanitize_text_field( wp_unslash( $_POST['place_id'] ) ) : $this->get_place_id();

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter an API key.', 'trustie' ) ) );
		}

		if ( empty( $place_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a Place ID.', 'trustie' ) ) );
		}

		// Force fetch to bypass cache, testing the credentials supplied above.
		$result = $this->fetch_reviews( $place_id, true, $api_key );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message'    => sprintf(
				/* translators: %1$s: place name, %2$d: review count */
				__( 'Connected! Found "%1$s" with %2$d reviews.', 'trustie' ),
				$result['place_name'],
				$result['total_reviews']
			),
			'place_name' => $result['place_name'],
			'rating'     => $result['average_rating'],
			'count'      => $result['total_reviews'],
		) );
	}

	/**
	 * Register shortcodes.
	 */
	private function register_shortcodes() {
		add_shortcode( 'tracksies_google_reviews', array( $this, 'shortcode_google_reviews' ) );
		add_shortcode( 'trustie_google_reviews', array( $this, 'shortcode_google_reviews' ) );
		add_shortcode( 'tracksies_google_badge', array( $this, 'shortcode_google_badge' ) );
	}

	/**
	 * Get API key.
	 *
	 * @return string|null API key or null if not set.
	 */
	private function get_api_key() {
		$api_key = Tracksies_Helpers::get_setting( 'google_places_api_key' );

		// Same split as get_place_id(): the Google settings tab wrote the key to
		// trustie_google_settings while every reader looks at tracksies_settings,
		// so a key entered there was saved, redisplayed, and never actually used.
		if ( empty( $api_key ) ) {
			$google  = get_option( 'trustie_google_settings', array() );
			$api_key = is_array( $google ) ? ( $google['google_places_api_key'] ?? '' ) : '';
		}

		return $api_key;
	}

	/**
	 * Get Place ID.
	 *
	 * @return string|null Place ID or null if not set.
	 */
	private function get_place_id() {
		$place_id = Tracksies_Helpers::get_setting( 'google_place_id' );

		// Fall back to the Google settings tab's own option. That tab saved the
		// credentials only to trustie_google_settings for several releases, while
		// everything that consumes them reads tracksies_settings — so a site
		// configured there has a Place ID that looks set in the admin and is
		// invisible to every lookup. Read both rather than making those merchants
		// re-enter values they already provided.
		if ( empty( $place_id ) ) {
			$google   = get_option( 'trustie_google_settings', array() );
			$place_id = is_array( $google ) ? ( $google['google_place_id'] ?? '' ) : '';
		}

		return $place_id;
	}

	/**
	 * Get the minimum rating for showing individual Google reviews.
	 *
	 * The Google settings tab has always offered this and saved it, and nothing
	 * read it, so a site set to "4 stars and up" went on showing its 2 and 3
	 * star reviews.
	 *
	 * Opt-in: the stored number only counts once the owner has chosen it. The
	 * field used to pre-select 4, and saving that tab is how the API key and
	 * Place ID get entered, so nearly every site holds a 4 nobody picked.
	 * Honouring those would hide reviews on live sites the day this shipped.
	 * The settings screens now set google_min_rating_chosen when the field is
	 * saved, and until that is set every review shows, as it always has.
	 *
	 * Read from both stores, like the Place ID and API key.
	 *
	 * @return int 0 to 5. 0 and 1 both mean "show every review".
	 */
	public function get_min_rating() {
		$chosen     = Tracksies_Helpers::get_setting( 'google_min_rating_chosen' );
		$min_rating = Tracksies_Helpers::get_setting( 'google_min_rating' );

		if ( null === $min_rating || '' === $min_rating ) {
			$google     = get_option( 'trustie_google_settings', array() );
			$google     = is_array( $google ) ? $google : array();
			$min_rating = $google['google_min_rating'] ?? 0;
			$chosen     = $google['google_min_rating_chosen'] ?? $chosen;
		}

		if ( empty( $chosen ) ) {
			return 0;
		}

		return max( 0, min( 5, (int) $min_rating ) );
	}

	/**
	 * Fetch reviews from Google Places API (New).
	 *
	 * @param string $place_id Google Place ID.
	 * @param bool   $force    Force refresh, bypass cache.
	 * @return array|WP_Error Reviews data or error.
	 */
	public function fetch_reviews( $place_id = null, $force = false, $api_key = null ) {
		$place_id = $place_id ?: $this->get_place_id();

		// An explicit key lets "Test connection" check the credentials being typed
		// rather than whatever was last saved. Without it the handler validated the
		// posted key and then tested a different one, so testing before saving
		// always reported the key as not configured.
		$api_key = $api_key ?: $this->get_api_key();

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'Google Places API key is not configured.', 'trustie' ) );
		}

		if ( empty( $place_id ) ) {
			return new WP_Error( 'no_place_id', __( 'Google Place ID is not configured.', 'trustie' ) );
		}

		// Check cache first.
		$cache_key = $this->cache_prefix . md5( $place_id );
		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached ) {
				Tracksies_Debug::debug( 'trustie', 'Google reviews loaded from cache for place ' . $place_id );
				return $cached;
			}
		}

		// Build API URL (new Places API).
		$url = 'https://places.googleapis.com/v1/places/' . $place_id;

		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'headers' => array(
				'Content-Type'     => 'application/json',
				'X-Goog-Api-Key'   => $api_key,
				'X-Goog-FieldMask' => 'displayName,rating,userRatingCount,reviews,googleMapsUri',
			),
		) );

		if ( is_wp_error( $response ) ) {
			Tracksies_Debug::error( 'trustie', 'Google Places API request failed — ' . $response->get_error_message(), array( 'place_id' => $place_id ) );
			return $response;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		// Check for API errors (new API returns error object).
		if ( empty( $data ) || isset( $data['error'] ) ) {
			$error_message = $data['error']['message'] ?? __( 'Failed to fetch Google reviews.', 'trustie' );
			Tracksies_Debug::error( 'trustie', 'Google Places API error — ' . $error_message, array( 'place_id' => $place_id, 'status' => wp_remote_retrieve_response_code( $response ) ) );
			return new WP_Error( 'api_error', $error_message );
		}

		// Format the data (new API response format).
		$formatted = array(
			'place_name'     => $data['displayName']['text'] ?? '',
			'place_url'      => $data['googleMapsUri'] ?? '',
			'average_rating' => $data['rating'] ?? 0,
			'total_reviews'  => $data['userRatingCount'] ?? 0,
			'reviews'        => array(),
			'fetched_at'     => current_time( 'mysql' ),
		);

		if ( ! empty( $data['reviews'] ) ) {
			foreach ( $data['reviews'] as $review ) {
				// Calculate relative time from publishTime.
				$publish_time  = $review['publishTime'] ?? '';
				$relative_time = '';
				if ( $publish_time ) {
					$timestamp     = strtotime( $publish_time );
					$relative_time = human_time_diff( $timestamp, current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'trustie' );
				}

				$formatted['reviews'][] = array(
					'author_name'       => $review['authorAttribution']['displayName'] ?? '',
					'author_url'        => $review['authorAttribution']['uri'] ?? '',
					'profile_photo_url' => $review['authorAttribution']['photoUri'] ?? '',
					'rating'            => $review['rating'] ?? 0,
					'text'              => $review['text']['text'] ?? '',
					'time'              => $publish_time ? strtotime( $publish_time ) : 0,
					'relative_time'     => $review['relativePublishTimeDescription'] ?? $relative_time,
				);
			}
		}

		// Cache the result.
		set_transient( $cache_key, $formatted, $this->cache_duration );

		Tracksies_Debug::info( 'trustie', 'Google reviews fetched for "' . $formatted['place_name'] . '" — ' . count( $formatted['reviews'] ) . ' reviews, ' . $formatted['average_rating'] . ' average (' . $formatted['total_reviews'] . ' total)', array( 'place_id' => $place_id ) );

		return $formatted;
	}

	/**
	 * Get cached reviews or fetch if needed.
	 *
	 * Individual reviews under the saved minimum rating are left out, so every
	 * place that lists Google reviews (the widget, the reviews page, the reviews
	 * toast) honours the setting without each having to remember it. The overall
	 * rating and review count are untouched: they describe every review.
	 *
	 * @param bool $include_below_minimum True to get the whole sample, for a
	 *                                    caller that counts ratings rather than
	 *                                    showing reviews (the rating breakdown).
	 * @return array|WP_Error Reviews data or error.
	 */
	public function get_reviews( $include_below_minimum = false ) {
		// Same extension point the shortcode uses, so every caller sees the reviews
		// the site actually has. The reviews page decides whether to show its Google
		// tab by asking this method; without the filter it asked the Places API,
		// which fails outright when there's no Places key — so a site synced through
		// Trustie Pro's Full access counted its Google reviews in the totals and
		// then offered no tab to view them.
		$data = apply_filters( 'trustie_google_reviews_data', null, array() );

		if ( null === $data ) {
			$data = $this->fetch_reviews();
		}

		if ( $include_below_minimum || ! is_array( $data ) || empty( $data['reviews'] ) || ! is_array( $data['reviews'] ) ) {
			return $data;
		}

		$data['reviews'] = $this->filter_by_min_rating( $data['reviews'], $this->get_min_rating() );

		return $data;
	}

	/**
	 * Leave out reviews rated under a minimum.
	 *
	 * @param array $reviews    Reviews, each with a 'rating'.
	 * @param int   $min_rating Minimum rating to keep. 0 or 1 keeps everything.
	 * @return array The kept reviews, re-indexed.
	 */
	private function filter_by_min_rating( $reviews, $min_rating ) {
		$min_rating = (int) $min_rating;

		if ( $min_rating <= 1 ) {
			return array_values( $reviews );
		}

		return array_values(
			array_filter(
				$reviews,
				static function ( $review ) use ( $min_rating ) {
					return (int) ( $review['rating'] ?? 0 ) >= $min_rating;
				}
			)
		);
	}

	/**
	 * Clear cached reviews.
	 *
	 * @param string $place_id Place ID.
	 */
	public function clear_cache( $place_id = null ) {
		$place_id  = $place_id ?: $this->get_place_id();
		$cache_key = $this->cache_prefix . md5( $place_id );
		delete_transient( $cache_key );
	}

	/**
	 * Shortcode: Display Google reviews.
	 *
	 * Uses the shared card renderer for consistent styling across
	 * all review types (product, site, testimonial, Google).
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_google_reviews( $atts ) {
		// Check feature - support both Pro and Free keys.
		$feature_key = defined( 'TRUSTIE_PRO_VERSION' ) ? 'trustie.google_reviews' : 'trustie_free.google_reviews';
		if ( function_exists( 'tracksies_feature_enabled' ) && ! tracksies_feature_enabled( $feature_key ) ) {
			return '';
		}

		// Default layout follows the global card_layout setting (Trustie > Settings > Layout).
		// Shortcode attribute still overrides per-instance.
		$layout_settings = get_option( 'trustie_layout_settings', array() );
		$default_layout  = in_array( ( $layout_settings['card_layout'] ?? '' ), array( 'grid', 'masonry' ), true )
			? $layout_settings['card_layout']
			: 'grid';

		// Was 'limit' explicitly given? The default below is 5 because the Places
		// API physically returns at most 5 reviews. When another source supplies
		// the data (Trustie Pro's Full access sync, which holds every review) that
		// default silently throws the rest away — the merchant connects Full access
		// precisely to escape the five-review cap and still sees five. So remember
		// whether the author asked for a limit, and only cap unasked below.
		$limit_was_explicit = is_array( $atts ) && array_key_exists( 'limit', $atts );

		$atts = shortcode_atts( array(
			'place_id'    => '',
			'limit'       => 5,
			// The saved Minimum Rating, unless this shortcode is given its own.
			'min_rating'  => $this->get_min_rating(),
			'show_photos' => 'true',
			'layout'      => $default_layout, // grid, list, carousel, masonry
			'columns'     => 2,
		), $atts, 'tracksies_google_reviews' );

		// Extension point: let another plugin supply the reviews data instead of the
		// Places API. Trustie Pro's Full Access (OAuth) mode hooks this to serve the
		// reviews it has synced locally, with no Places key needed. Return a
		// fetch_reviews()-shaped array to take over; null falls through to Places.
		$data = apply_filters( 'trustie_google_reviews_data', null, $atts );

		// Data came from elsewhere than the 5-capped Places API, and the author
		// didn't ask for a specific number — show what was supplied rather than
		// trimming to the Places-era default.
		if ( null !== $data && ! $limit_was_explicit ) {
			$supplied = is_array( $data ) && isset( $data['reviews'] ) ? count( $data['reviews'] ) : 0;
			if ( $supplied > (int) $atts['limit'] ) {
				$atts['limit'] = $supplied;
			}
		}

		if ( null === $data ) {
			$place_id = $atts['place_id'] ?: $this->get_place_id();

			if ( empty( $place_id ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					return '<p class="tracksies-notice">' . esc_html__( 'Google Place ID not configured. Go to Tracksies Settings to set it up.', 'trustie' ) . '</p>';
				}
				return '';
			}

			$data = $this->fetch_reviews( $place_id );

			if ( is_wp_error( $data ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					return '<p class="tracksies-notice tracksies-notice--error">' . esc_html( $data->get_error_message() ) . '</p>';
				}
				return '';
			}
		}

		if ( empty( $data['reviews'] ) ) {
			return '<p class="tracksies-notice">' . esc_html__( 'No Google reviews found.', 'trustie' ) . '</p>';
		}

		// Filter by minimum rating.
		$reviews = $this->filter_by_min_rating( $data['reviews'], (int) $atts['min_rating'] );

		// Limit reviews.
		$reviews = array_slice( $reviews, 0, (int) $atts['limit'] );

		if ( empty( $reviews ) ) {
			return '';
		}

		$brand_hub = Tracksies_Brand_Hub::get_instance();
		$colors    = $brand_hub->get_colors();

		// Ensure FontAwesome is loaded for star icons.
		$brand_hub->enqueue_fontawesome();

		// Use shared card renderer if available.
		$use_card_renderer = function_exists( 'trustie_card_renderer' );

		wp_enqueue_style( 'trustie-google-reviews' );

		ob_start();
		?>
		<div class="tracksies-google-reviews tracksies-google-reviews--<?php echo esc_attr( $atts['layout'] ); ?>">
			<div class="tracksies-google-reviews__header">
				<img src="https://www.google.com/favicon.ico" alt="Google" class="tracksies-google-reviews__icon" width="20" height="20">
				<span class="tracksies-google-reviews__title"><?php esc_html_e( 'Google Reviews', 'trustie' ); ?></span>
				<span class="tracksies-google-reviews__rating">
					<span class="tracksies-google-reviews__stars">
						<?php
						echo wp_kses_post( $brand_hub->render_rating( $data['average_rating'], 0, array( 'show_count' => false, 'schema' => false ) ) ); ?>
					</span>
					<span class="tracksies-google-reviews__avg"><?php echo esc_html( number_format( $data['average_rating'], 1 ) ); ?></span>
					<span class="tracksies-google-reviews__count">
						<?php
						printf(
							/* translators: %d: number of reviews */
							esc_html( _n( '(%d review)', '(%d reviews)', $data['total_reviews'], 'trustie' ) ),
							intval( $data['total_reviews'] )
						);
						?>
					</span>
				</span>
			</div>

			<?php
			$grid_classes = array(
				'tracksies-google-reviews__grid',
				'tracksies-google-reviews__grid--cols-' . esc_attr( $atts['columns'] ),
				'trustie-columns-' . esc_attr( $atts['columns'] ),
			);
			if ( 'masonry' === $atts['layout'] ) {
				$grid_classes[] = 'trustie-layout-masonry';
			}
			?>
			<div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>">
				<?php foreach ( $reviews as $review ) : ?>
					<?php
					if ( $use_card_renderer ) {
						echo wp_kses_post( trustie_card_renderer()->render( array(
							'id'           => 'google-' . esc_attr( md5( $review['author_name'] . $review['time'] ) ),
							'type'         => 'google',
							'rating'       => intval( $review['rating'] ),
							'content'      => esc_html( $review['text'] ),
							'author'       => esc_html( $review['author_name'] ),
							'avatar'       => esc_url( $review['profile_photo_url'] ?? '' ),
							'date_display' => esc_html( $review['relative_time'] ),
							'verified'     => false,
						), array(
							'show_source'  => true,
							'show_helpful' => false,
							'show_photos'  => esc_attr( 'true' === $atts['show_photos'] ),
						) ) );
					} else {
						// Fallback to inline rendering.
						?>
						<div class="tracksies-google-review">
							<div class="tracksies-google-review__header">
								<?php if ( 'true' === $atts['show_photos'] && ! empty( $review['profile_photo_url'] ) ) : ?>
									<img src="<?php echo esc_url( $review['profile_photo_url'] ); ?>" alt="" class="tracksies-google-review__photo" width="40" height="40">
								<?php else : ?>
									<div class="tracksies-google-review__photo tracksies-google-review__photo--placeholder">
										<?php echo esc_html( mb_substr( $review['author_name'], 0, 1 ) ); ?>
									</div>
								<?php endif; ?>
								<div class="tracksies-google-review__meta">
									<?php if ( ! empty( $review['author_url'] ) ) : ?>
										<a href="<?php echo esc_url( $review['author_url'] ); ?>" target="_blank" rel="noopener" class="tracksies-google-review__author">
											<?php echo esc_html( $review['author_name'] ); ?>
										</a>
									<?php else : ?>
										<span class="tracksies-google-review__author"><?php echo esc_html( $review['author_name'] ); ?></span>
									<?php endif; ?>
									<span class="tracksies-google-review__time"><?php echo esc_html( $review['relative_time'] ); ?></span>
								</div>
							</div>
							<div class="tracksies-google-review__rating">
								<?php
						echo wp_kses_post( $brand_hub->render_rating( $review['rating'], 0, array( 'show_count' => false, 'schema' => false ) ) ); ?>
							</div>
							<?php if ( ! empty( $review['text'] ) ) : ?>
								<div class="tracksies-google-review__text">
									<?php echo wp_kses_post( wpautop( esc_html( $review['text'] ) ) ); ?>
								</div>
							<?php endif; ?>
						</div>
						<?php
					}
					?>
				<?php endforeach; ?>
			</div>

			<?php if ( ! empty( $data['place_url'] ) ) : ?>
				<div class="tracksies-google-reviews__footer">
					<a href="<?php echo esc_url( $data['place_url'] ); ?>" target="_blank" rel="noopener" class="tracksies-google-reviews__link">
						<?php esc_html_e( 'See all reviews on Google', 'trustie' ); ?> &rarr;
					</a>
				</div>
			<?php endif; ?>
		</div>

		<?php
		// Output LocalBusiness + AggregateRating + Review JSON-LD schema.
		if ( class_exists( 'Trustie_Schema' ) ) {
			Trustie_Schema::render_local_business_schema( $data );
		}
		?>

		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: Display Google rating badge.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function shortcode_google_badge( $atts ) {
		// Check feature - support both Pro and Free keys.
		$feature_key = defined( 'TRUSTIE_PRO_VERSION' ) ? 'trustie.google_reviews' : 'trustie_free.google_reviews';
		if ( function_exists( 'tracksies_feature_enabled' ) && ! tracksies_feature_enabled( $feature_key ) ) {
			return '';
		}

		$atts = shortcode_atts( array(
			'place_id' => '',
			'style'    => 'default', // default, compact, minimal
		), $atts, 'tracksies_google_badge' );

		$place_id = $atts['place_id'] ?: $this->get_place_id();

		if ( empty( $place_id ) ) {
			return '';
		}

		$data = $this->fetch_reviews( $place_id );

		if ( is_wp_error( $data ) || empty( $data['average_rating'] ) ) {
			return '';
		}

		$brand_hub = Tracksies_Brand_Hub::get_instance();

		// Ensure FontAwesome is loaded for star icons.
		$brand_hub->enqueue_fontawesome();
		wp_enqueue_style( 'trustie-google-reviews' );

		ob_start();
		?>
		<div class="tracksies-google-badge tracksies-google-badge--<?php echo esc_attr( $atts['style'] ); ?>">
			<img src="https://www.google.com/favicon.ico" alt="Google" class="tracksies-google-badge__icon" width="16" height="16">
			<span class="tracksies-google-badge__stars">
				<?php
						echo wp_kses_post( $brand_hub->render_rating( $data['average_rating'], 0, array( 'show_count' => false, 'schema' => false ) ) ); ?>
			</span>
			<span class="tracksies-google-badge__rating"><?php echo esc_html( number_format( $data['average_rating'], 1 ) ); ?></span>
			<?php if ( 'minimal' !== $atts['style'] ) : ?>
				<span class="tracksies-google-badge__count">
					<?php
					printf(
						/* translators: %d: number of reviews */
						esc_html( _n( '(%d)', '(%d)', $data['total_reviews'], 'trustie' ) ),
						intval( $data['total_reviews'] )
					);
					?>
				</span>
			<?php endif; ?>
		</div>

		<?php
		return ob_get_clean();
	}
}
