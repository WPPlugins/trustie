/**
 * Trustie Testimonials JavaScript
 */

(function($) {
	'use strict';

	var TrustieTestimonials = {
		/**
		 * Initialize
		 */
		init: function() {
			this.initStarRating();
			this.initFormSubmission();
			this.initSliders();
		},

		/**
		 * Initialize star rating input
		 */
		initStarRating: function() {
			var self = this;

			// Click to select rating
			$(document).on('click', '.trustie-star-input .star', function() {
				var $star = $(this);
				var $container = $star.closest('.trustie-star-input');
				var value = $star.data('value');
				var starColor = $container.data('star-color') || '#FFB800';

				// Update hidden input
				$container.find('input').val(value);

				// Update star display
				$container.find('.star').each(function(index) {
					var $s = $(this);
					if (index < value) {
						$s.addClass('active').css('color', starColor);
					} else {
						$s.removeClass('active').css('color', '#e0e0e0');
					}
				});
			});

			// Hover preview
			$(document).on('mouseenter', '.trustie-star-input .star', function() {
				var $star = $(this);
				var $container = $star.closest('.trustie-star-input');
				var value = $star.data('value');
				var starColor = $container.data('star-color') || '#FFB800';

				$container.find('.star').each(function(index) {
					var $s = $(this);
					if (index < value) {
						$s.addClass('hover').css('color', starColor);
					} else {
						$s.removeClass('hover').css('color', '#e0e0e0');
					}
				});
			});

			$(document).on('mouseleave', '.trustie-star-input', function() {
				var $container = $(this);
				var currentValue = parseInt($container.find('input').val()) || 0;
				var starColor = $container.data('star-color') || '#FFB800';

				$container.find('.star').removeClass('hover').each(function(index) {
					var $s = $(this);
					if (index < currentValue) {
						$s.css('color', starColor);
					} else {
						$s.css('color', '#e0e0e0');
					}
				});
			});
		},

		/**
		 * Initialize form submission
		 */
		initFormSubmission: function() {
			var self = this;

			$(document).on('submit', '.trustie-testimonial-form', function(e) {
				e.preventDefault();

				var $form = $(this);
				var $wrap = $form.closest('.trustie-testimonial-form-wrap');
				var $submit = $form.find('.trustie-submit-btn');
				var $message = $form.find('.trustie-form-message');
				var originalText = $submit.text();

				// Get testimonial text before validation
				var testimonialText = $form.find('textarea[name="testimonial"]').val();

				// Validate required fields
				var valid = true;
				$form.find('[required]').each(function() {
					if (!$(this).val()) {
						valid = false;
						$(this).addClass('error');
					} else {
						$(this).removeClass('error');
					}
				});

				// Check rating if required
				var $ratingInput = $form.find('input[name="rating"][required]');
				if ($ratingInput.length && (!$ratingInput.val() || $ratingInput.val() === '0')) {
					valid = false;
					$ratingInput.closest('.trustie-star-input').addClass('error');
				}

				if (!valid) {
					self.showMessage($message, 'error', trustieTestimonials.strings.required);
					return;
				}

				// Disable submit button
				$submit.prop('disabled', true).text(trustieTestimonials.strings.submitting);
				$message.hide();

				// Create FormData for file upload support
				var formData = new FormData($form[0]);
				formData.append('action', 'trustie_submit_testimonial');

				$.ajax({
					url: trustieTestimonials.ajaxUrl,
					type: 'POST',
					data: formData,
					processData: false,
					contentType: false,
					success: function(response) {
						if (response.success) {
							// Reset form
							$form[0].reset();
							$form.find('.trustie-star-input .star').removeClass('active hover').css('color', '#e0e0e0');
							$form.find('.trustie-star-input input').val('0');

							// Check if we should show Google prompt
							var showGooglePrompt = trustieTestimonials.googlePrompt && trustieTestimonials.googlePlaceId;

							if (showGooglePrompt && !response.data.redirect) {
								// Show Google prompt instead of simple success message
								self.showGooglePrompt($wrap, $form, testimonialText);
							} else {
								// Show simple success message
								var msg = response.data.message || trustieTestimonials.strings.success;
								self.showMessage($message, 'success', msg);

								// Redirect if specified
								if (response.data.redirect) {
									setTimeout(function() {
										window.location.href = response.data.redirect;
									}, 1500);
								}
							}
						} else {
							self.showMessage($message, 'error', response.data || trustieTestimonials.strings.error);
						}
					},
					error: function() {
						self.showMessage($message, 'error', trustieTestimonials.strings.error);
					},
					complete: function() {
						$submit.prop('disabled', false).text(originalText);
					}
				});
			});
		},

		/**
		 * Show Google review prompt after successful submission
		 */
		showGooglePrompt: function($wrap, $form, testimonialText) {
			var self = this;
			var strings = trustieTestimonials.strings;
			var googleUrl = 'https://search.google.com/local/writereview?placeid=' + encodeURIComponent(trustieTestimonials.googlePlaceId);

			// Hide the form
			$form.slideUp();

			// Create and show the Google prompt
			var $prompt = $('<div class="trustie-google-prompt">' +
				'<div class="trustie-google-prompt__header">' +
					'<span class="trustie-google-prompt__checkmark">✓</span>' +
					'<span class="trustie-google-prompt__title">' + strings.success + '</span>' +
				'</div>' +
				'<div class="trustie-google-prompt__divider"></div>' +
				'<div class="trustie-google-prompt__google">' +
					'<h4 class="trustie-google-prompt__subtitle">' +
						'<img src="https://www.google.com/favicon.ico" alt="" width="16" height="16"> ' +
						strings.googleTitle +
					'</h4>' +
					'<p class="trustie-google-prompt__intro">' + strings.googleIntro + '</p>' +
					'<div class="trustie-google-prompt__copy-box">' +
						'<div class="trustie-google-prompt__text">' + self.escapeHtml(testimonialText) + '</div>' +
						'<button type="button" class="trustie-google-prompt__copy-btn">' +
							'<span class="copy-icon">📋</span> ' + strings.copyButton +
						'</button>' +
					'</div>' +
					'<a href="' + googleUrl + '" target="_blank" rel="noopener" class="trustie-google-prompt__google-btn">' +
						strings.googleButton + ' →' +
					'</a>' +
					'<p class="trustie-google-prompt__help">' + strings.googleHelp + '</p>' +
					'<button type="button" class="trustie-google-prompt__skip">' + strings.skipLink + '</button>' +
				'</div>' +
			'</div>');

			$wrap.append($prompt);
			$prompt.hide().slideDown();

			// Copy button functionality
			$prompt.find('.trustie-google-prompt__copy-btn').on('click', function() {
				var $btn = $(this);
				self.copyToClipboard(testimonialText);
				$btn.html('<span class="copy-icon">✓</span> ' + strings.copied);
				setTimeout(function() {
					$btn.html('<span class="copy-icon">📋</span> ' + strings.copyButton);
				}, 2000);
			});

			// Skip button - show form again
			$prompt.find('.trustie-google-prompt__skip').on('click', function() {
				$prompt.slideUp(function() {
					$prompt.remove();
					$form.slideDown();
					// Show success message
					var $message = $form.find('.trustie-form-message');
					self.showMessage($message, 'success', strings.success);
				});
			});
		},

		/**
		 * Copy text to clipboard
		 */
		copyToClipboard: function(text) {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text);
			} else {
				// Fallback for older browsers
				var $temp = $('<textarea>');
				$('body').append($temp);
				$temp.val(text).select();
				document.execCommand('copy');
				$temp.remove();
			}
		},

		/**
		 * Escape HTML for display
		 */
		escapeHtml: function(text) {
			var div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		},

		/**
		 * Show form message
		 */
		showMessage: function($element, type, message) {
			$element
				.removeClass('success error')
				.addClass(type)
				.attr('role', type === 'error' ? 'alert' : 'status')
				.attr('aria-live', type === 'error' ? 'assertive' : 'polite')
				.text(message)
				.slideDown();
		},

		/**
		 * Initialize sliders
		 */
		initSliders: function() {
			$('.trustie-testimonial-slider').each(function() {
				var $slider = $(this);
				var $track = $slider.find('.trustie-slider-track');
				var $slides = $slider.find('.trustie-slider-slide');
				var $dotsContainer = $slider.find('.trustie-slider-dots');

				if ($slides.length <= 1) {
					$slider.find('.trustie-slider-prev, .trustie-slider-next, .trustie-slider-dots').hide();
					return;
				}

				var options = $slider.data('slider') || {};
				var currentIndex = 0;
				var slideCount = $slides.length;

				// Create accessible dots
				if (options.dots !== false) {
					for (var i = 0; i < slideCount; i++) {
						var $dot = $('<button type="button" class="trustie-slider-dot" role="tab" data-index="' + i + '" aria-label="' + (i + 1) + ' of ' + slideCount + '" aria-selected="' + (i === 0 ? 'true' : 'false') + '"></button>');
						if (i === 0) $dot.addClass('active');
						$dotsContainer.append($dot);
					}
				}

				// Update slide visibility for screen readers
				function updateSlideVisibility() {
					$slides.each(function(index) {
						var $slide = $(this);
						if (index === currentIndex) {
							$slide.attr('aria-hidden', 'false');
						} else {
							$slide.attr('aria-hidden', 'true');
						}
					});
				}

				// Initialize visibility
				updateSlideVisibility();

				// Go to slide
				function goToSlide(index) {
					if (index < 0) index = slideCount - 1;
					if (index >= slideCount) index = 0;

					currentIndex = index;
					$track.css('transform', 'translateX(-' + (index * 100) + '%)');

					// Update dots
					$dotsContainer.find('.trustie-slider-dot')
						.removeClass('active')
						.attr('aria-selected', 'false')
						.eq(index)
						.addClass('active')
						.attr('aria-selected', 'true');

					// Update slide visibility
					updateSlideVisibility();
				}

				// Navigation buttons
				$slider.find('.trustie-slider-prev').on('click', function() {
					goToSlide(currentIndex - 1);
				});

				$slider.find('.trustie-slider-next').on('click', function() {
					goToSlide(currentIndex + 1);
				});

				// Dots navigation
				$dotsContainer.on('click', '.trustie-slider-dot', function() {
					goToSlide($(this).data('index'));
				});

				// Touch/swipe support
				var touchStartX = 0;
				var touchEndX = 0;

				$slider.on('touchstart', function(e) {
					touchStartX = e.originalEvent.touches[0].clientX;
				});

				$slider.on('touchend', function(e) {
					touchEndX = e.originalEvent.changedTouches[0].clientX;
					var diff = touchStartX - touchEndX;
					if (Math.abs(diff) > 50) {
						if (diff > 0) {
							goToSlide(currentIndex + 1);
						} else {
							goToSlide(currentIndex - 1);
						}
					}
				});

				// Keyboard navigation
				$slider.attr('tabindex', '0').on('keydown', function(e) {
					if (e.key === 'ArrowLeft') {
						e.preventDefault();
						goToSlide(currentIndex - 1);
					} else if (e.key === 'ArrowRight') {
						e.preventDefault();
						goToSlide(currentIndex + 1);
					} else if (e.key === 'Home') {
						e.preventDefault();
						goToSlide(0);
					} else if (e.key === 'End') {
						e.preventDefault();
						goToSlide(slideCount - 1);
					}
				});

				// Focus management - show focus outline on keyboard navigation
				$slider.on('focus', function() {
					$(this).addClass('keyboard-focus');
				}).on('blur', function() {
					$(this).removeClass('keyboard-focus');
				}).on('mousedown', function() {
					$(this).removeClass('keyboard-focus');
				});
			});
		}
	};

	$(document).ready(function() {
		TrustieTestimonials.init();
	});

})(jQuery);
