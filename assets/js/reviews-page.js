/**
 * Trustie Reviews Page JavaScript
 *
 * Handles tab switching, filtering, sorting, and AJAX loading.
 *
 * @package Trustie
 * @since 1.3.0
 */

(function($) {
	'use strict';

	var TrustieReviewsPage = {
		container: null,
		currentPage: 1,
		currentType: '',
		currentRating: '',
		currentSort: 'newest',
		isLoading: false,

		init: function() {
			this.container = $('.tracksies-reviews-page');
			if (!this.container.length) {
				return;
			}

			// Add visually hidden aria-live region for screen reader announcements
			this.$liveRegion = $('<div class="screen-reader-text" aria-live="polite" aria-atomic="true"></div>');
			this.container.append(this.$liveRegion);

			this.bindEvents();
			this.loadReviews();
		},

		bindEvents: function() {
			var self = this;

			// Tab switching
			this.container.on('click', '.tracksies-reviews-tab', function() {
				var $tab = $(this);
				var source = $tab.data('source');

				// Update active state
				self.container.find('.tracksies-reviews-tab').removeClass('tracksies-reviews-tab--active').attr('aria-selected', 'false');
				$tab.addClass('tracksies-reviews-tab--active').attr('aria-selected', 'true');

				// Set type filter
				self.currentType = source === 'all' ? '' : source;
				self.currentPage = 1;
				self.loadReviews();
			});

			// Rating filter
			this.container.on('change', '.tracksies-filter-rating', function() {
				self.currentRating = $(this).val();
				self.currentPage = 1;
				self.loadReviews();
			});

			// Sort
			this.container.on('change', '.tracksies-sort-select', function() {
				self.currentSort = $(this).val();
				self.currentPage = 1;
				self.loadReviews();
			});

			// Load more
			this.container.on('click', '.tracksies-load-more', function() {
				self.currentPage++;
				self.loadReviews(true);
			});
		},

		loadReviews: function(append) {
			var self = this;

			if (this.isLoading) {
				return;
			}

			this.isLoading = true;

			var $grid = this.container.find('.tracksies-reviews-grid');
			var $loadMore = this.container.find('.tracksies-load-more');

			// Show loading
			self.$liveRegion.text(trustieReviewsPage.i18n.loading || 'Loading reviews...');
			if (!append) {
				$grid.html('<div class="tracksies-reviews-loading"><i class="fa-solid fa-spinner fa-spin"></i><span>' + (trustieReviewsPage.i18n.loading || 'Loading...') + '</span></div>');
			} else {
				$loadMore.prop('disabled', true).text(trustieReviewsPage.i18n.loading || 'Loading...');
			}

			$.ajax({
				url: trustieReviewsPage.ajaxUrl,
				type: 'POST',
				data: {
					action: 'trustie_load_reviews',
					nonce: trustieReviewsPage.nonce,
					page: this.currentPage,
					per_page: trustieReviewsPage.perPage || 12,
					types: trustieReviewsPage.types || 'all',
					product_id: trustieReviewsPage.productId || 0,
					type: this.currentType,
					rating: this.currentRating,
					sort: this.currentSort
				},
				success: function(response) {
					if (response.success) {
						if (append) {
							$grid.append(response.data.html);
						} else {
							if (response.data.html) {
								$grid.html(response.data.html);
							} else {
								$grid.html('<p class="tracksies-reviews-empty">' + (trustieReviewsPage.i18n.noReviews || 'No reviews found.') + '</p>');
							}
						}

						// Update load more button
						if (response.data.has_more) {
							$loadMore.show().prop('disabled', false).text(trustieReviewsPage.i18n.loadMore || 'Load More Reviews');
						} else {
							$loadMore.hide();
						}
					} else {
						$grid.html('<p class="tracksies-reviews-empty">' + (trustieReviewsPage.i18n.noReviews || 'No reviews found.') + '</p>');
						$loadMore.hide();
					}
				},
				error: function() {
					$grid.html('<p class="tracksies-reviews-empty">' + (trustieReviewsPage.i18n.noReviews || 'Error loading reviews.') + '</p>');
					$loadMore.hide();
				},
				complete: function() {
					self.isLoading = false;
					self.$liveRegion.text(trustieReviewsPage.i18n.loaded || 'Reviews loaded.');
				}
			});
		}
	};

	$(document).ready(function() {
		TrustieReviewsPage.init();
	});

})(jQuery);
