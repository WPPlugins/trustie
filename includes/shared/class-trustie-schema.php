<?php
/**
 * Trustie Schema Helper.
 *
 * Centralized JSON-LD structured data output for all review types.
 * Outputs schema.org markup for Google rich results.
 *
 * @package Tracksies
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRUSTIE_SCHEMA_VERSION' ) || class_exists( 'Trustie_Schema', false ) ) {
	return;
}
define( 'TRUSTIE_SCHEMA_VERSION', '1.0.0' );
define( 'TRUSTIE_SCHEMA_LOADED', true ); // Backward compat.

/**
 * Trustie Schema class.
 *
 * Static helper methods for generating JSON-LD schema markup.
 */
class Trustie_Schema {

	/**
	 * Output a JSON-LD script block.
	 *
	 * @param array $schema Schema data array.
	 */
	public static function output_json_ld( $schema ) {
		if ( empty( $schema ) ) {
			return;
		}

		wp_print_inline_script_tag(
			wp_json_encode( $schema ),
			array( 'type' => 'application/ld+json' )
		);
	}

	/**
	 * Render LocalBusiness schema with AggregateRating and Reviews.
	 *
	 * Used by Google Reviews shortcode.
	 *
	 * @param array $place_data Data from Trustie_Google::fetch_reviews().
	 *                          Expected keys: place_name, place_url, average_rating, total_reviews, reviews[].
	 */
	public static function render_local_business_schema( $place_data ) {
		if ( empty( $place_data['average_rating'] ) || empty( $place_data['total_reviews'] ) ) {
			return;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'LocalBusiness',
			'name'     => $place_data['place_name'] ?: get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);

		if ( ! empty( $place_data['place_url'] ) ) {
			$schema['sameAs'] = $place_data['place_url'];
		}

		$schema['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => (float) $place_data['average_rating'],
			'reviewCount' => (int) $place_data['total_reviews'],
			'bestRating'  => 5,
			'worstRating' => 1,
		);

		// Add individual reviews if available.
		if ( ! empty( $place_data['reviews'] ) ) {
			$schema['review'] = array();
			foreach ( $place_data['reviews'] as $review ) {
				if ( empty( $review['author_name'] ) || empty( $review['rating'] ) ) {
					continue;
				}

				$review_schema = array(
					'@type'        => 'Review',
					'author'       => array(
						'@type' => 'Person',
						'name'  => $review['author_name'],
					),
					'reviewRating' => array(
						'@type'      => 'Rating',
						'ratingValue' => (int) $review['rating'],
						'bestRating'  => 5,
						'worstRating' => 1,
					),
				);

				if ( ! empty( $review['text'] ) ) {
					$review_schema['reviewBody'] = wp_strip_all_tags( $review['text'] );
				}

				if ( ! empty( $review['time'] ) ) {
					$review_schema['datePublished'] = gmdate( 'c', (int) $review['time'] );
				}

				$schema['review'][] = $review_schema;
			}
		}

		self::output_json_ld( $schema );
	}

	/**
	 * Render Review schema for a single review.
	 *
	 * Used by site/store reviews and product reviews.
	 *
	 * @param array $review_data Normalized review data from card renderer.
	 *                           Expected keys: author, rating, content, date_display, media[].
	 * @param array $item_reviewed Schema for the reviewed item.
	 *                             e.g. array( '@type' => 'LocalBusiness', 'name' => '...', 'url' => '...' )
	 */
	public static function render_review_schema( $review_data, $item_reviewed ) {
		if ( empty( $review_data['rating'] ) || empty( $review_data['author'] ) ) {
			return;
		}

		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'Review',
			'itemReviewed' => $item_reviewed,
			'author'       => array(
				'@type' => 'Person',
				'name'  => $review_data['author'],
			),
			'reviewRating' => array(
				'@type'       => 'Rating',
				'ratingValue' => (int) $review_data['rating'],
				'bestRating'  => 5,
				'worstRating' => 1,
			),
		);

		if ( ! empty( $review_data['content'] ) ) {
			$schema['reviewBody'] = wp_strip_all_tags( $review_data['content'] );
		}

		// Try to get an ISO 8601 date.
		$date = self::get_iso_date( $review_data );
		if ( $date ) {
			$schema['datePublished'] = $date;
		}

		// Add image schema if media present.
		if ( ! empty( $review_data['media'] ) ) {
			$images = self::build_image_objects( $review_data['media'] );
			if ( ! empty( $images ) ) {
				$schema['associatedMedia'] = $images;
			}
		}

		self::output_json_ld( $schema );
	}

	/**
	 * Render Review schema for a testimonial.
	 *
	 * @param array $testimonial Testimonial data from Trustie_Testimonials::get_testimonials().
	 *                           Expected keys: name, rating, content, date, company, role.
	 */
	public static function render_testimonial_schema( $testimonial ) {
		if ( empty( $testimonial['name'] ) ) {
			return;
		}

		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'Review',
			'itemReviewed' => array(
				'@type' => 'LocalBusiness',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
			'author'       => array(
				'@type' => 'Person',
				'name'  => $testimonial['name'],
			),
		);

		if ( ! empty( $testimonial['rating'] ) ) {
			$schema['reviewRating'] = array(
				'@type'       => 'Rating',
				'ratingValue' => (int) $testimonial['rating'],
				'bestRating'  => 5,
				'worstRating' => 1,
			);
		}

		if ( ! empty( $testimonial['content'] ) ) {
			$schema['reviewBody'] = wp_strip_all_tags( $testimonial['content'] );
		}

		if ( ! empty( $testimonial['date'] ) ) {
			$timestamp = strtotime( $testimonial['date'] );
			if ( $timestamp ) {
				$schema['datePublished'] = gmdate( 'c', $timestamp );
			}
		}

		self::output_json_ld( $schema );
	}

	/**
	 * Render AggregateRating schema standalone.
	 *
	 * Useful for rating summary displays.
	 *
	 * @param array $item_reviewed Schema for the reviewed item.
	 * @param float $rating_value  Average rating.
	 * @param int   $review_count  Number of reviews.
	 */
	public static function render_aggregate_rating_schema( $item_reviewed, $rating_value, $review_count ) {
		if ( empty( $rating_value ) || empty( $review_count ) ) {
			return;
		}

		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => $item_reviewed['@type'] ?? 'LocalBusiness',
			'name'            => $item_reviewed['name'] ?? get_bloginfo( 'name' ),
			'url'             => $item_reviewed['url'] ?? home_url( '/' ),
			'aggregateRating' => array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (float) $rating_value,
				'reviewCount' => (int) $review_count,
				'bestRating'  => 5,
				'worstRating' => 1,
			),
		);

		self::output_json_ld( $schema );
	}

	/**
	 * Build ImageObject schema array from media data.
	 *
	 * @param array $media Array of media items with 'url', 'thumbnail', 'type' keys.
	 * @return array Array of ImageObject schemas.
	 */
	public static function build_image_objects( $media ) {
		$images = array();

		foreach ( $media as $item ) {
			$type = $item['type'] ?? 'image';
			if ( 'image' !== $type ) {
				continue;
			}

			if ( empty( $item['url'] ) ) {
				continue;
			}

			$image = array(
				'@type'      => 'ImageObject',
				'contentUrl' => $item['url'],
			);

			if ( ! empty( $item['thumbnail'] ) && $item['thumbnail'] !== $item['url'] ) {
				$image['thumbnailUrl'] = $item['thumbnail'];
			}

			$images[] = $image;
		}

		return $images;
	}

	/**
	 * Get the business schema for the current site.
	 *
	 * Helper for generating the itemReviewed portion.
	 *
	 * @return array LocalBusiness schema array.
	 */
	public static function get_local_business() {
		return array(
			'@type' => 'LocalBusiness',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);
	}

	/**
	 * Get ISO 8601 date from review data.
	 *
	 * Tries multiple date fields.
	 *
	 * @param array $review_data Review data array.
	 * @return string|null ISO 8601 date string or null.
	 */
	private static function get_iso_date( $review_data ) {
		// Try created_at first (Pro reviews database field).
		if ( ! empty( $review_data['created_at'] ) ) {
			$timestamp = strtotime( $review_data['created_at'] );
			if ( $timestamp ) {
				return gmdate( 'c', $timestamp );
			}
		}

		// Try date field.
		if ( ! empty( $review_data['date'] ) ) {
			$timestamp = is_numeric( $review_data['date'] ) ? (int) $review_data['date'] : strtotime( $review_data['date'] );
			if ( $timestamp ) {
				return gmdate( 'c', $timestamp );
			}
		}

		// Try time field (Unix timestamp, used by Google reviews).
		if ( ! empty( $review_data['time'] ) && is_numeric( $review_data['time'] ) ) {
			return gmdate( 'c', (int) $review_data['time'] );
		}

		return null;
	}
}
