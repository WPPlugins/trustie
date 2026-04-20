<?php
/**
 * Shared review card renderer for Trustie.
 *
 * Provides a single, unified card rendering method used by both
 * shortcodes/widgets and the Reviews Page for consistent display.
 *
 * @package Trustie
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRUSTIE_CARD_RENDERER_VERSION' ) || class_exists( 'Trustie_Card_Renderer', false ) ) {
	return;
}
define( 'TRUSTIE_CARD_RENDERER_VERSION', '1.1.0' );
define( 'TRUSTIE_CARD_RENDERER_LOADED', true ); // Backward compat.

/**
 * Card renderer class.
 */
class Trustie_Card_Renderer {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Card_Renderer
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Card_Renderer
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Render a review card.
	 *
	 * Accepts either object (from Widgets) or array (from Reviews Page) format
	 * and outputs a consistent card structure.
	 *
	 * @param object|array $review  Review data (object or array).
	 * @param array        $options Display options.
	 * @return string HTML output.
	 */
	public function render( $review, $options = array() ) {
		$defaults = array(
			'show_title'         => function_exists( 'tracksies_feature_enabled' ) && tracksies_feature_enabled( 'trustie.review_title' ),
			'show_photos'        => true,
			'show_response'      => true,
			'show_product'       => true,
			'show_source'        => true,
			'show_helpful'       => true,
			'show_custom_fields' => true,
		);
		$options = wp_parse_args( $options, $defaults );

		// Normalize review data to array format.
		$data = $this->normalize_review( $review );

		// Build card classes.
		// Note: All colors are controlled via CSS variables from Brand Hub for consistency.
		$card_classes = array( 'trustie-review-card' );
		if ( ! empty( $data['type'] ) ) {
			$card_classes[] = 'trustie-review-card--' . esc_attr( $data['type'] );
		}
		if ( $data['verified'] ) {
			$card_classes[] = 'trustie-review-card--verified';
		}
		if ( ! empty( $data['featured'] ) ) {
			$card_classes[] = 'trustie-review-card--featured';
		}

		$rating = (int) $data['rating'];

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>" data-review-id="<?php echo esc_attr( $data['id'] ); ?>">
			<div class="trustie-review-card__header">
				<div class="trustie-review-card__rating">
					<?php for ( $i = 0; $i < $rating; $i++ ) : ?>
						<i class="fa-solid fa-star trustie-star-filled"></i>
					<?php endfor; ?>
					<?php for ( $i = $rating; $i < 5; $i++ ) : ?>
						<i class="fa-regular fa-star trustie-star-empty"></i>
					<?php endfor; ?>
				</div>
				<?php if ( $data['verified'] ) : ?>
					<span class="trustie-review-card__verified" title="<?php esc_attr_e( 'Verified Purchase', 'trustie' ); ?>">
						<i class="fa-solid fa-circle-check"></i> <?php esc_html_e( 'Verified', 'trustie' ); ?>
					</span>
				<?php endif; ?>
				<?php if ( $options['show_source'] && ! empty( $data['type'] ) ) : ?>
					<?php $this->render_source_badge( $data['type'] ); ?>
				<?php endif; ?>
			</div>

			<?php if ( $options['show_title'] && ! empty( $data['title'] ) ) : ?>
				<h4 class="trustie-review-card__title"><?php echo esc_html( $data['title'] ); ?></h4>
			<?php endif; ?>

			<div class="trustie-review-card__content">
				<?php echo wp_kses_post( wpautop( $data['content'] ) ); ?>
			</div>

			<?php if ( $options['show_photos'] && ! empty( $data['media'] ) ) : ?>
				<?php
				// Enqueue lightbox assets if registered (Pro feature).
				if ( wp_script_is( 'trustie-lightbox', 'registered' ) ) {
					wp_enqueue_style( 'trustie-lightbox' );
					wp_enqueue_script( 'trustie-lightbox' );
				}
				$image_count = count( $data['media'] );
				?>
				<div class="trustie-review-card__media">
					<?php
					$img_index = 0;
					foreach ( $data['media'] as $media ) :
						?>
						<button type="button"
							class="trustie-review-card__image trustie-lightbox-trigger"
							data-full-src="<?php echo esc_url( $media['url'] ); ?>"
							data-index="<?php echo esc_attr( $img_index ); ?>"
							data-total="<?php echo esc_attr( $image_count ); ?>"
							aria-label="<?php
								echo esc_attr( sprintf(
									/* translators: 1: current image number, 2: total images */
									__( 'View photo %1$d of %2$d', 'trustie' ),
									$img_index + 1,
									$image_count
								) );
							?>">
							<img src="<?php echo esc_url( $media['thumbnail'] ?? $media['url'] ); ?>" alt="<?php esc_attr_e( 'Review photo', 'trustie' ); ?>">
						</button>
						<?php
						$img_index++;
					endforeach;
					?>
				</div>
			<?php endif; ?>

			<?php if ( $options['show_custom_fields'] && ! empty( $data['custom_fields'] ) ) : ?>
				<?php $public_fields = $this->get_public_custom_fields( $data['custom_fields'], $data['form_id'] ?? 0 ); ?>
				<?php if ( ! empty( $public_fields ) ) : ?>
					<?php
					// Enqueue summary stylesheet when any scale field is present (provides .trustie-metric__scale* styles).
					foreach ( $public_fields as $f ) {
						if ( 'scale' === ( $f['type'] ?? '' ) && wp_style_is( 'trustie-review-summary', 'registered' ) ) {
							wp_enqueue_style( 'trustie-review-summary' );
							break;
						}
					}
					?>
					<div class="trustie-review-card__custom-fields">
						<?php foreach ( $public_fields as $field ) : ?>
							<?php $is_scale = 'scale' === ( $field['type'] ?? '' ); ?>
							<div class="trustie-review-card__custom-field<?php echo $is_scale ? ' trustie-review-card__custom-field--scale' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string. ?>">
								<span class="trustie-review-card__field-label"><?php echo esc_html( $field['label'] ); ?>:</span>
								<span class="trustie-review-card__field-value"><?php echo wp_kses_post( $this->format_field_value( $field['value'], $field['type'], $field ) ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<?php
			$has_avatar_image = ! empty( $data['avatar'] );
			$is_testimonial   = 'testimonial' === ( $data['type'] ?? '' );
			// For non-testimonial types, skip the avatar entirely if there's no real image.
			// Initials-only placeholders don't add value on review cards.
			$show_avatar = $has_avatar_image || $is_testimonial;
			?>
			<div class="trustie-review-card__meta">
				<?php if ( $show_avatar ) : ?>
					<?php if ( $has_avatar_image ) : ?>
						<img src="<?php echo esc_url( $data['avatar'] ); ?>" alt="" class="trustie-review-card__avatar" aria-hidden="true">
					<?php else : ?>
						<span class="trustie-review-card__avatar trustie-review-card__avatar--placeholder" aria-hidden="true">
							<?php echo esc_html( mb_strtoupper( mb_substr( $data['author'], 0, 1 ) ) ); ?>
						</span>
					<?php endif; ?>
				<?php endif; ?>
				<div class="trustie-review-card__author-info">
					<span class="trustie-review-card__author"><?php echo esc_html( $data['author'] ); ?></span>
					<?php if ( ! empty( $data['role'] ) || ! empty( $data['company'] ) ) : ?>
						<span class="trustie-review-card__role">
							<?php echo esc_html( implode( ', ', array_filter( array( $data['role'], $data['company'] ) ) ) ); ?>
						</span>
					<?php endif; ?>
					<?php
					/**
					 * Fires in the author-info area after name/role, before date.
					 * Used by Pro to render demographic fields next to reviewer name.
					 *
					 * @param array $data Normalized review data.
					 */
					do_action( 'trustie_review_card_author_info', $data );
					?>
					<span class="trustie-review-card__date"><?php echo esc_html( $data['date_display'] ); ?></span>
				</div>
			</div>

			<?php if ( $options['show_product'] && ! empty( $data['product_name'] ) ) : ?>
				<div class="trustie-review-card__product">
					<?php if ( ! empty( $data['product_image'] ) ) : ?>
						<img src="<?php echo esc_url( $data['product_image'] ); ?>" alt="<?php echo esc_attr( $data['product_name'] ); ?>">
					<?php endif; ?>
					<?php if ( ! empty( $data['product_url'] ) ) : ?>
						<a href="<?php echo esc_url( $data['product_url'] ); ?>"><?php echo esc_html( $data['product_name'] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $data['product_name'] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $options['show_response'] && ! empty( $data['response'] ) ) : ?>
				<div class="trustie-review-card__response">
					<div class="trustie-review-card__response-header">
						<?php
						/**
						 * Filter the label shown above an owner response.
						 *
						 * Defaults to a neutral "Our reply" rather than get_bloginfo('name'),
						 * because many merchants have SEO-heavy site names like
						 * "Best Organic Skincare Australia — Free Shipping" which read
						 * awkwardly when attributed to a personal reply. Filter if
						 * you want to use the site name or a custom brand label.
						 *
						 * @param string $label Default label.
						 * @param array  $data  Normalized review data.
						 */
						$response_label = apply_filters( 'trustie_review_response_label', __( 'Our reply', 'trustie' ), $data );
						?>
						<strong><?php echo esc_html( $response_label ); ?></strong>
						<?php if ( ! empty( $data['response_date'] ) ) : ?>
							<span><?php echo esc_html( $data['response_date'] ); ?></span>
						<?php endif; ?>
					</div>
					<div class="trustie-review-card__response-content">
						<?php echo wp_kses_post( wpautop( $data['response'] ) ); ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $options['show_helpful'] && ! empty( $data['helpful'] ) && $data['helpful'] > 0 ) : ?>
				<div class="trustie-review-card__footer">
					<span class="trustie-review-card__helpful">
						<i class="fa-solid fa-thumbs-up"></i>
						<?php
						printf(
							/* translators: %d: number of people */
							esc_html( _n( '%d person found this helpful', '%d people found this helpful', $data['helpful'], 'trustie' ) ),
							intval( $data['helpful'] )
						);
						?>
					</span>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Action: After review card content.
			 *
			 * Used for voting buttons and other extensions.
			 *
			 * @param array $data Normalized review data.
			 */
			do_action( 'trustie_after_review_card_content', $data );
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render source badge.
	 *
	 * @param string $type Review type (google, testimonial, site, product).
	 */
	private function render_source_badge( $type ) {
		switch ( $type ) {
			case 'google':
				?>
				<span class="trustie-review-card__source trustie-review-card__source--google" title="<?php esc_attr_e( 'Google Review', 'trustie' ); ?>">
					<img src="https://www.google.com/favicon.ico" alt="Google" width="14" height="14">
				</span>
				<?php
				break;

			case 'testimonial':
				?>
				<span class="trustie-review-card__source trustie-review-card__source--testimonial" title="<?php esc_attr_e( 'Testimonial', 'trustie' ); ?>">
					<i class="fa-solid fa-quote-left"></i>
				</span>
				<?php
				break;

			case 'site':
				?>
				<span class="trustie-review-card__source trustie-review-card__source--site" title="<?php esc_attr_e( 'Store Review', 'trustie' ); ?>">
					<i class="fa-solid fa-store"></i>
				</span>
				<?php
				break;

			case 'product':
				?>
				<span class="trustie-review-card__source trustie-review-card__source--product" title="<?php esc_attr_e( 'Product Review', 'trustie' ); ?>">
					<i class="fa-solid fa-bag-shopping"></i>
				</span>
				<?php
				break;

			case 'trustpilot':
				$star_url = '';
				if ( defined( 'TRUSTIE_PRO_PLUGIN_URL' ) ) {
					$star_url = TRUSTIE_PRO_PLUGIN_URL . 'assets/images/trustpilot-star.svg';
				}
				?>
				<span class="trustie-review-card__source trustie-review-card__source--trustpilot" title="<?php esc_attr_e( 'Trustpilot Review', 'trustie' ); ?>">
					<?php if ( $star_url ) : ?>
						<img src="<?php echo esc_url( $star_url ); ?>" alt="Trustpilot" width="14" height="14">
					<?php else : ?>
						<i class="fa-solid fa-star-half-stroke"></i>
					<?php endif; ?>
				</span>
				<?php
				break;
		}
	}

	/**
	 * Normalize review data to consistent array format.
	 *
	 * Accepts either object (from Widgets class) or array (from Reviews Page)
	 * and returns a normalized array with all expected keys.
	 *
	 * @param object|array $review Review data.
	 * @return array Normalized data.
	 */
	private function normalize_review( $review ) {
		// If already an array, normalize keys.
		if ( is_array( $review ) ) {
			return array(
				'id'            => $review['id'] ?? 0,
				'type'          => $review['type'] ?? 'product',
				'rating'        => (int) ( $review['rating'] ?? 5 ),
				'title'         => $review['title'] ?? '',
				'content'       => $review['content'] ?? '',
				'author'        => $review['author'] ?? $review['author_name'] ?? __( 'Anonymous', 'trustie' ),
				'avatar'        => $review['avatar'] ?? $review['photo'] ?? $review['profile_photo_url'] ?? '',
				'role'          => $review['role'] ?? '',
				'company'       => $review['company'] ?? '',
				'verified'      => ! empty( $review['verified'] ) || ! empty( $review['verified_purchase'] ),
				'featured'      => ! empty( $review['featured'] ),
				'date_display'  => $review['date_display'] ?? $this->format_date( $review['created_at'] ?? $review['date'] ?? '' ),
				'media'         => $this->normalize_media( $review ),
				'product_name'  => $review['product_name'] ?? '',
				'product_image' => $review['product_image'] ?? '',
				'product_url'   => $review['product_url'] ?? '',
				'response'      => $review['response'] ?? $review['reply'] ?? '',
				'response_date' => $review['response_date'] ?? '',
				'helpful'       => (int) ( $review['helpful'] ?? 0 ),
				'custom_fields' => $review['custom_fields'] ?? array(),
				'form_id'       => $review['form_id'] ?? 0,
			);
		}

		// Object format (from Widgets class).
		// Handle custom_fields - may be JSON string or already decoded.
		$custom_fields = array();
		if ( ! empty( $review->custom_fields ) ) {
			$custom_fields = is_string( $review->custom_fields )
				? json_decode( $review->custom_fields, true )
				: $review->custom_fields;
		}

		return array(
			'id'            => $review->id ?? 0,
			'type'          => $review->type ?? $review->review_type ?? 'product',
			'rating'        => (int) ( $review->rating ?? 5 ),
			'title'         => $review->title ?? '',
			'content'       => $review->content ?? '',
			'author'        => $review->author_name ?? $review->author ?? __( 'Anonymous', 'trustie' ),
			'avatar'        => $review->avatar ?? $review->photo ?? $review->profile_photo_url ?? '',
			'role'          => $review->role ?? '',
			'company'       => $review->company ?? '',
			'verified'      => ! empty( $review->verified_purchase ) || ! empty( $review->verified ),
			'featured'      => ! empty( $review->featured ),
			'date_display'  => $this->format_date( $review->created_at ?? $review->date ?? '' ),
			'media'         => $this->normalize_media_from_object( $review ),
			'product_name'  => $review->product_name ?? '',
			'product_image' => $review->product_image ?? '',
			'product_url'   => $review->product_url ?? '',
			'response'      => $review->response ?? '',
			'response_date' => ! empty( $review->response_date ) ? $this->format_date( $review->response_date ) : '',
			'helpful'       => (int) ( $review->helpful_count ?? $review->helpful ?? 0 ),
			'custom_fields' => $custom_fields ?: array(),
			'form_id'       => $review->form_id ?? 0,
		);
	}

	/**
	 * Normalize media from array format.
	 *
	 * @param array $review Review array data.
	 * @return array Normalized media array.
	 */
	private function normalize_media( $review ) {
		// Check for 'media' array (full format).
		if ( ! empty( $review['media'] ) && is_array( $review['media'] ) ) {
			return $review['media'];
		}

		// Check for 'photos' array (simple URLs).
		if ( ! empty( $review['photos'] ) && is_array( $review['photos'] ) ) {
			$media = array();
			foreach ( $review['photos'] as $url ) {
				$media[] = array(
					'type'      => 'image',
					'url'       => $url,
					'thumbnail' => $url,
				);
			}
			return $media;
		}

		return array();
	}

	/**
	 * Normalize media from object format.
	 *
	 * @param object $review Review object.
	 * @return array Normalized media array.
	 */
	private function normalize_media_from_object( $review ) {
		if ( ! empty( $review->media ) && is_array( $review->media ) ) {
			return $review->media;
		}

		if ( ! empty( $review->photos ) && is_array( $review->photos ) ) {
			$media = array();
			foreach ( $review->photos as $url ) {
				$media[] = array(
					'type'      => 'image',
					'url'       => $url,
					'thumbnail' => $url,
				);
			}
			return $media;
		}

		return array();
	}

	/**
	 * Format date for display.
	 *
	 * @param string $date Date string.
	 * @return string Formatted date.
	 */
	private function format_date( $date ) {
		if ( empty( $date ) ) {
			return '';
		}

		$timestamp = is_numeric( $date ) ? $date : strtotime( $date );
		if ( ! $timestamp ) {
			return $date;
		}

		return date_i18n( get_option( 'date_format' ), $timestamp );
	}

	/**
	 * Get public (non-internal) custom fields for display.
	 *
	 * Filters out internal-only fields and resolves the original human-readable label
	 * and field type from the form definition (since the stored key is sanitized).
	 *
	 * @param array $custom_fields Submitted custom field values (key => value).
	 * @param int   $form_id       Form ID (if available).
	 * @return array Numeric array of [ 'label' => string, 'value' => mixed, 'type' => string ].
	 */
	private function get_public_custom_fields( $custom_fields, $form_id = 0 ) {
		if ( empty( $custom_fields ) || ! is_array( $custom_fields ) ) {
			return array();
		}

		// Build a lookup map from sanitized key to { label, type } from the form definition.
		// Also collect keys to exclude (internal_only and demographic).
		$field_map     = array();
		$excluded_keys = array();
		if ( $form_id && class_exists( 'Trustie_Pro_Forms' ) ) {
			$forms_handler = Trustie_Pro_Forms::get_instance();
			$form          = $forms_handler->get_form( $form_id );
			if ( $form ) {
				$fields = json_decode( $form->fields, true ) ?: array();
				foreach ( $fields as $field ) {
					$key = sanitize_key( $field['label'] ?? '' );
					if ( '' === $key ) {
						continue;
					}
					if ( ! empty( $field['internal_only'] ) || ! empty( $field['demographic'] ) ) {
						$excluded_keys[] = $key;
						continue;
					}
					$field_map[ $key ] = array(
						'label'     => $field['label'] ?? $key,
						'type'      => $field['type'] ?? '',
						'min_label' => $field['min_label'] ?? '',
						'mid_label' => $field['mid_label'] ?? '',
						'max_label' => $field['max_label'] ?? '',
					);
				}
			}
		}

		// Fallback: if no form_id was provided or the form lookup yielded nothing,
		// scan ALL forms to resolve labels/types. Handles legacy reviews (seeded or
		// submitted before form_id tracking) where the review doesn't know which
		// form it came from. First match for a given sanitized key wins.
		// Cached per-request via static so repeated renders don't re-query.
		if ( empty( $field_map ) && class_exists( 'Trustie_Pro_Forms' ) ) {
			static $all_forms_field_map = null;
			static $all_forms_excluded  = null;
			if ( null === $all_forms_field_map ) {
				$all_forms_field_map = array();
				$all_forms_excluded  = array();
				$forms_handler       = Trustie_Pro_Forms::get_instance();
				$all_forms           = $forms_handler->get_all_forms();
				foreach ( $all_forms as $form ) {
					$fields = json_decode( $form->fields, true ) ?: array();
					foreach ( $fields as $field ) {
						$key = sanitize_key( $field['label'] ?? '' );
						if ( '' === $key ) {
							continue;
						}
						if ( ! empty( $field['internal_only'] ) || ! empty( $field['demographic'] ) ) {
							$all_forms_excluded[] = $key;
							continue;
						}
						if ( ! isset( $all_forms_field_map[ $key ] ) ) {
							$all_forms_field_map[ $key ] = array(
								'label'     => $field['label'] ?? $key,
								'type'      => $field['type'] ?? '',
								'min_label' => $field['min_label'] ?? '',
								'mid_label' => $field['mid_label'] ?? '',
								'max_label' => $field['max_label'] ?? '',
							);
						}
					}
				}
			}
			$field_map     = $all_forms_field_map;
			$excluded_keys = array_merge( $excluded_keys, $all_forms_excluded );
		}

		$excluded_keys = array_unique( $excluded_keys );

		// Build the public list — resolve labels and types from the form definition.
		$public_fields = array();
		foreach ( $custom_fields as $key => $value ) {
			$sanitized_key = sanitize_key( $key );

			// Skip internal/demographic fields.
			if ( in_array( $sanitized_key, $excluded_keys, true ) ) {
				continue;
			}

			// Skip empty values (but allow "0" since it's a valid rating/scale value).
			if ( empty( $value ) && '0' !== $value ) {
				continue;
			}

			$resolved = $field_map[ $sanitized_key ] ?? array(
				'label'     => $key,
				'type'      => '',
				'min_label' => '',
				'mid_label' => '',
				'max_label' => '',
			);

			$public_fields[] = array(
				'label'     => $resolved['label'],
				'value'     => $value,
				'type'      => $resolved['type'],
				'min_label' => $resolved['min_label'] ?? '',
				'mid_label' => $resolved['mid_label'] ?? '',
				'max_label' => $resolved['max_label'] ?? '',
			);
		}

		return $public_fields;
	}

	/**
	 * Format a custom field value for display.
	 *
	 * Returns plain text by default, or HTML for icon-based field types (yesno, scale).
	 * Callers must use wp_kses_post() on the output, not esc_html().
	 *
	 * @param mixed  $value Field value (string or array).
	 * @param string $type  Field type from the form definition (e.g., 'yesno', 'rating', 'scale').
	 * @param array  $field Full field row (for scale labels: min_label, mid_label, max_label).
	 * @return string Formatted value (may contain safe HTML).
	 */
	private function format_field_value( $value, $type = '', $field = array() ) {
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'esc_html', $value ) );
		}

		// Yes/No fields render as tick or cross icons.
		if ( 'yesno' === $type ) {
			if ( 'yes' === $value ) {
				return '<span class="trustie-review-card__yesno trustie-review-card__yesno--yes" aria-label="' . esc_attr__( 'Yes', 'trustie' ) . '">&#10003;</span>';
			}
			if ( 'no' === $value ) {
				return '<span class="trustie-review-card__yesno trustie-review-card__yesno--no" aria-label="' . esc_attr__( 'No', 'trustie' ) . '">&#10007;</span>';
			}
		}

		// Scale fields render as a dot-on-track slider — same visual as the summary's
		// average renderer (review-summary.css :: .trustie-metric__scale*).
		// Min/mid/max labels intentionally omitted on individual tiles — they clutter
		// the narrow grid columns. The summary panel still renders them for context.
		if ( 'scale' === $type && is_numeric( $value ) ) {
			$min     = 1;
			$max     = 9;
			$val     = max( $min, min( $max, (int) $value ) );
			$percent = round( ( ( $val - $min ) / ( $max - $min ) ) * 100 );

			ob_start();
			?>
			<span class="trustie-metric__scale" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: rating value, 2: scale max */ __( '%1$d out of %2$d', 'trustie' ), $val, $max ) ); ?>">
				<span class="trustie-metric__scale-track">
					<span class="trustie-metric__scale-line"></span>
					<?php for ( $i = $min; $i <= $max; $i++ ) : ?>
						<span class="trustie-metric__scale-dot"></span>
					<?php endfor; ?>
					<span class="trustie-metric__scale-indicator" style="left: <?php echo esc_attr( $percent ); ?>%;"></span>
				</span>
			</span>
			<?php
			return ob_get_clean();
		}

		// Rating fields render as stars.
		if ( 'rating' === $type && is_numeric( $value ) ) {
			$stars = '';
			for ( $i = 0; $i < (int) $value; $i++ ) {
				$stars .= '★';
			}
			return esc_html( $stars );
		}

		// Fallback formatting (when type is unknown — older reviews without form info).
		if ( 'yes' === $value ) {
			return esc_html__( 'Yes', 'trustie' );
		}
		if ( 'no' === $value ) {
			return esc_html__( 'No', 'trustie' );
		}
		if ( is_numeric( $value ) && $value >= 1 && $value <= 5 ) {
			$stars = '';
			for ( $i = 0; $i < (int) $value; $i++ ) {
				$stars .= '★';
			}
			return esc_html( $stars );
		}

		return esc_html( (string) $value );
	}
}

/**
 * Get the card renderer instance.
 *
 * @return Trustie_Card_Renderer
 */
function trustie_card_renderer() {
	return Trustie_Card_Renderer::get_instance();
}
