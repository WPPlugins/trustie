/**
 * Trustie - Floating Widget
 *
 * Slide-out reviews panel with source tab filtering.
 *
 * @package Trustie
 * @since 1.3.0
 */

(function() {
	'use strict';

	var widget = document.getElementById('trustie-widget');
	if (!widget) {
		return;
	}

	var tab = widget.querySelector('.trustie-widget__tab');
	var panel = widget.querySelector('.trustie-widget__panel');
	var closeBtn = widget.querySelector('.trustie-widget__close');
	var sourceTabs = widget.querySelectorAll('.trustie-widget__tab-btn');
	var reviews = widget.querySelectorAll('.trustie-widget__review');

	if (!tab || !panel) {
		return;
	}

	/**
	 * Toggle panel open/closed.
	 */
	function togglePanel() {
		var isOpen = widget.classList.contains('is-open');

		if (isOpen) {
			closePanel();
		} else {
			openPanel();
		}
	}

	/**
	 * Open panel.
	 */
	function openPanel() {
		widget.classList.add('is-open');
		tab.setAttribute('aria-expanded', 'true');
		panel.setAttribute('aria-hidden', 'false');
		document.body.classList.add('trustie-widget-open');
	}

	/**
	 * Close panel.
	 */
	function closePanel() {
		widget.classList.remove('is-open');
		tab.setAttribute('aria-expanded', 'false');
		panel.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('trustie-widget-open');
	}

	/**
	 * Filter reviews by source.
	 *
	 * @param {string} source Source type (all, product, google, testimonial).
	 */
	function filterReviews(source) {
		reviews.forEach(function(review) {
			var reviewSource = review.getAttribute('data-source');

			if (source === 'all' || reviewSource === source) {
				review.style.display = '';
			} else {
				review.style.display = 'none';
			}
		});
	}

	// Tab click.
	tab.addEventListener('click', function(e) {
		e.preventDefault();
		togglePanel();
	});

	// Close button click.
	if (closeBtn) {
		closeBtn.addEventListener('click', function(e) {
			e.preventDefault();
			closePanel();
		});
	}

	// Source tab clicks.
	sourceTabs.forEach(function(sourceTab) {
		sourceTab.addEventListener('click', function(e) {
			e.preventDefault();

			var source = this.getAttribute('data-source');

			// Update active state.
			sourceTabs.forEach(function(t) {
				t.classList.remove('active');
			});
			this.classList.add('active');

			// Filter reviews.
			filterReviews(source);
		});
	});

	// Close on escape key.
	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape' && widget.classList.contains('is-open')) {
			closePanel();
		}
	});

	// Close when clicking outside.
	document.addEventListener('click', function(e) {
		if (widget.classList.contains('is-open') && !widget.contains(e.target)) {
			closePanel();
		}
	});

})();
