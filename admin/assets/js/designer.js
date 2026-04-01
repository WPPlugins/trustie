/**
 * Tracksies Unified Designer JavaScript
 *
 * Shared across all Tracksies plugins for consistent Designer support.
 * Synced from: shared/admin/assets/js/designer.js
 */

(function($) {
	'use strict';

	// Support both tracksiesDesigner and trustieDesigner localized objects
	var designerConfig = window.tracksiesDesigner || window.trustieDesigner || {};

	var TracksiesDesigner = {
		/**
		 * Initialize
		 */
		init: function() {
			this.initTabs();
			this.initColorSync();
			this.initLivePreview();
			this.initSave();
			this.initThemeColorCopy();
			this.initLogoUpload();
			this.initPreviewPanel();
		},

		/**
		 * Initialize tab navigation
		 */
		initTabs: function() {
			var self = this;

			$('.tracksies-tabs .nav-tab').on('click', function(e) {
				e.preventDefault();

				var $tab = $(this);
				var tabId = $tab.data('tab');

				// Update active tab
				$('.tracksies-tabs .nav-tab').removeClass('nav-tab-active');
				$tab.addClass('nav-tab-active');

				// Show corresponding content
				$('.tracksies-tab-content').removeClass('active');
				$('.tracksies-tab-content[data-tab="' + tabId + '"]').addClass('active');

				// Update URL without reload
				if (history.pushState) {
					var url = new URL(window.location.href);
					url.searchParams.set('tab', tabId);
					history.pushState({}, '', url);
				}
			});
		},

		/**
		 * Sync color picker with text input
		 */
		initColorSync: function() {
			// Color picker to text
			$('.color-field input[type="color"]').on('input', function() {
				var $picker = $(this);
				var $text = $picker.siblings('.color-value');
				$text.val($picker.val().toUpperCase());
			});

			// Text to color picker
			$('.color-field .color-value').on('input', function() {
				var $text = $(this);
				var val = $text.val();

				// Ensure it starts with #
				if (val.length > 0 && val.charAt(0) !== '#') {
					val = '#' + val;
				}

				// Validate hex format and sync to color picker
				if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
					var $picker = $text.siblings('input[type="color"]');
					$picker.val(val);
					// Trigger input event so live preview updates
					$picker.trigger('input');
				}
			});
		},

		/**
		 * Live preview updates
		 */
		initLivePreview: function() {
			var self = this;

			// Rating color previews (stars, empty stars, verified badge)
			$('#colour_stars, #colour_rating_bar_bg, #colour_review_verified').on('input', function() {
				self.updateRatingPreview();
			});

			// Button color previews
			$('#colour_primary, #colour_button_primary_text, #colour_secondary, #colour_button_secondary_text').on('input change', function() {
				self.updateButtonPreview();
			});
		},

		/**
		 * Update rating preview
		 */
		updateRatingPreview: function() {
			var starColor = $('#colour_stars').val();
			var emptyColor = $('#colour_rating_bar_bg').val();
			var verifiedColor = $('#colour_review_verified').val();

			$('#rating-preview .fa-solid.fa-star').css('color', starColor);
			$('#rating-preview .fa-regular.fa-star').css('color', emptyColor);
			$('#verified-badge-preview').css('color', verifiedColor);
		},

		/**
		 * Update button preview
		 */
		updateButtonPreview: function() {
			var primaryBg = $('#colour_primary').val();
			var primaryText = $('#colour_button_primary_text').val();
			var secondaryBg = $('#colour_secondary').val();
			var secondaryText = $('#colour_button_secondary_text').val();

			var $primary = $('#button-preview .preview-btn-primary');
			var $secondary = $('#button-preview .preview-btn-secondary');

			if ($primary.length) {
				$primary[0].style.setProperty('background', primaryBg);
				$primary[0].style.setProperty('color', primaryText, 'important');
			}
			if ($secondary.length) {
				$secondary[0].style.setProperty('background', secondaryBg);
				$secondary[0].style.setProperty('color', secondaryText, 'important');
			}
		},

		/**
		 * Initialize theme color copy functionality
		 */
		initThemeColorCopy: function() {
			var self = this;
			var $toast = $('.theme-colors-copied-toast');
			var hideTimeout;

			$('.theme-color-swatch').on('click', function() {
				var color = $(this).data('color');

				// Copy to clipboard
				self.copyToClipboard(color);

				// Show toast
				clearTimeout(hideTimeout);
				$toast.stop(true, true).fadeIn(200);

				// Hide toast after delay
				hideTimeout = setTimeout(function() {
					$toast.fadeOut(300);
				}, 2000);
			});
		},

		/**
		 * Copy text to clipboard
		 */
		copyToClipboard: function(text) {
			// Modern approach
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text);
				return;
			}

			// Fallback for older browsers
			var $temp = $('<textarea>');
			$temp.css({
				position: 'fixed',
				left: '-9999px',
				top: '0'
			});
			$('body').append($temp);
			$temp.val(text).select();
			document.execCommand('copy');
			$temp.remove();
		},

		/**
		 * Initialize save functionality
		 */
		initSave: function() {
			var self = this;

			$('#tracksies-designer-form').on('submit', function(e) {
				e.preventDefault();
				self.saveSettings();
			});
		},

		/**
		 * Save settings via AJAX
		 */
		saveSettings: function() {
			var self = this;
			var $form = $('#tracksies-designer-form');
			var $button = $('#save-designer');
			var $status = $('.save-status');
			var originalText = $button.html();

			// Disable button and show saving state
			$button.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> ' + designerConfig.strings.saving);
			$status.removeClass('success error').text('');

			// Collect form data
			var formData = new FormData($form[0]);
			formData.append('action', 'tracksies_save_designer');
			formData.append('nonce', designerConfig.nonce);

			$.ajax({
				url: designerConfig.ajaxUrl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: function(response) {
					if (response.success) {
						$status.addClass('success').html('<i class="fa-solid fa-check"></i> ' + designerConfig.strings.saved);
						// Refresh preview after save
						self.loadPreview();
					} else {
						$status.addClass('error').text(response.data.message || designerConfig.strings.error);
					}
				},
				error: function() {
					$status.addClass('error').text(designerConfig.strings.error);
				},
				complete: function() {
					$button.prop('disabled', false).html(originalText);

					// Clear status after 3 seconds
					setTimeout(function() {
						$status.removeClass('success error').text('');
					}, 3000);
				}
			});
		},

		/**
		 * Initialize logo upload functionality
		 */
		initLogoUpload: function() {
			var self = this;

			// Upload button click
			$('.tracksies-logo-upload').on('click', '.upload-logo-btn', function(e) {
				e.preventDefault();
				var $container = $(this).closest('.tracksies-logo-upload');
				self.openMediaUploader($container);
			});

			// Remove button click
			$('.tracksies-logo-upload').on('click', '.remove-logo-btn', function(e) {
				e.preventDefault();
				var $container = $(this).closest('.tracksies-logo-upload');
				self.removeLogo($container);
			});
		},

		/**
		 * Open WordPress media uploader
		 */
		openMediaUploader: function($container) {
			var frame = wp.media({
				title: designerConfig.strings.uploadLogo || 'Select Logo',
				button: {
					text: designerConfig.strings.useLogo || 'Use this logo'
				},
				multiple: false,
				library: {
					type: 'image'
				}
			});

			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				var url = attachment.url;

				// Update preview
				$container.find('.logo-preview').html('<img src="' + url + '" alt="Logo" />');

				// Update hidden input
				$container.find('.logo-url-input').val(url);

				// Show remove button
				$container.find('.remove-logo-btn').show();
			});

			frame.open();
		},

		/**
		 * Remove logo
		 */
		removeLogo: function($container) {
			$container.find('.logo-preview').html('<span class="no-logo">No logo selected</span>');
			$container.find('.logo-url-input').val('');
			$container.find('.remove-logo-btn').hide();
		},

		/**
		 * Initialize preview panel
		 */
		initPreviewPanel: function() {
			var self = this;

			// Preview type selector change
			$('#preview-type').on('change', function() {
				self.loadPreview();
			});

			// Order picker change
			$('#preview-order').on('change', function() {
				self.loadPreview();
			});

			// Refresh button click
			$('#refresh-preview').on('click', function() {
				self.loadPreview();
			});

			// Rescale preview on window resize
			var resizeTimeout;
			$(window).on('resize', function() {
				clearTimeout(resizeTimeout);
				resizeTimeout = setTimeout(function() {
					var $frame = $('#preview-frame');
					var previewType = $('#preview-type').val();
					if ($frame.length && $frame.attr('src')) {
						self.scalePreviewToFit($frame, previewType);
					}
				}, 150);
			});

			// Load initial preview
			this.loadPreview();
		},

		/**
		 * Load preview via AJAX
		 */
		loadPreview: function() {
			var self = this;
			var $frame = $('#preview-frame');
			var $loading = $('.preview-loading');
			var previewType = $('#preview-type').val();
			var orderId = $('#preview-order').val() || '';

			// Show loading state
			$loading.show();

			// Build preview URL
			var params = {
				action: 'tracksies_get_preview',
				nonce: designerConfig.nonce,
				preview_type: previewType,
				_: Date.now() // Cache buster
			};

			// Add order ID if selected
			if (orderId) {
				params.order_id = orderId;
			}

			var previewUrl = designerConfig.ajaxUrl + '?' + $.param(params);

			// Load preview in iframe
			$frame.attr('src', previewUrl);

			// Hide loading when iframe loads and scale document previews to fit
			$frame.off('load').on('load', function() {
				$loading.hide();
				self.scalePreviewToFit($frame, previewType);
			});

			// Fallback timeout
			setTimeout(function() {
				$loading.hide();
			}, 5000);
		},

		/**
		 * Scale preview iframe content to fit container width
		 * Only applies to document previews (invoice, packing_slip, emails)
		 */
		scalePreviewToFit: function($frame, previewType) {
			// Only scale document-type previews
			var documentPreviews = ['invoice', 'packing_slip', 'order_received', 'order_shipped', 'order_complete'];
			var shouldScale = documentPreviews.indexOf(previewType) !== -1;

			if (!shouldScale) {
				// Reset any previous scaling for non-document previews
				$frame.css({
					'transform': 'none',
					'width': '100%'
				});
				$frame.parent().css('height', '600px');
				return;
			}

			try {
				var $container = $frame.parent();
				var containerWidth = $container.width();
				var iframe = $frame[0];
				var iframeDoc = iframe.contentDocument || iframe.contentWindow.document;

				if (!iframeDoc || !iframeDoc.body) {
					return;
				}

				// Get the actual content width (including any overflow)
				var contentWidth = Math.max(
					iframeDoc.body.scrollWidth,
					iframeDoc.documentElement.scrollWidth,
					800 // Minimum expected width for document previews
				);

				// Calculate scale factor to fit container (with some padding)
				var availableWidth = containerWidth - 20; // 10px padding each side
				var scale = Math.min(1, availableWidth / contentWidth);

				// Apply scale transform to iframe
				$frame.css({
					'transform': 'scale(' + scale + ')',
					'transform-origin': 'top left',
					'width': (100 / scale) + '%'
				});

				// Apply inverse scale to the indicator so it stays readable
				var $indicator = $(iframeDoc).find('.tracksies-preview-indicator');
				if ($indicator.length && scale < 1) {
					$indicator.css({
						'transform': 'scale(' + (1 / scale) + ')',
						'transform-origin': 'top left',
						'width': (scale * 100) + '%'
					});
				}

				// Adjust container height to account for scaled content
				var contentHeight = Math.max(
					iframeDoc.body.scrollHeight,
					iframeDoc.documentElement.scrollHeight
				);
				$container.css('height', Math.max(600, contentHeight * scale + 40) + 'px');

			} catch (e) {
				// Cross-origin or other iframe access error - use fallback scaling
				console.log('Preview scaling fallback:', e.message);
			}
		}
	};

	$(document).ready(function() {
		TracksiesDesigner.init();
	});

})(jQuery);
