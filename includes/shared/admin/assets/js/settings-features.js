jQuery(document).ready(function($) {
	// Sub-tab navigation.
	$('.tracksies-subtab').on('click', function(e) {
		e.preventDefault();
		var subtab = $(this).data('subtab');

		$('.tracksies-subtab').removeClass('active');
		$(this).addClass('active');

		$('.tracksies-subtab-content').removeClass('active').hide();
		$('.tracksies-subtab-content[data-subtab="' + subtab + '"]').addClass('active').show();

		var url = new URL(window.location.href);
		url.searchParams.set('subtab', subtab);
		history.pushState({}, '', url);
	});

	// Accordion group toggle.
	$('.module-feature-group-header').on('click', function() {
		var $group = $(this).closest('.module-feature-group');
		$group.toggleClass('is-collapsed');
	});

	// Keyboard support for accordion.
	$('.module-feature-group-header').on('keydown', function(e) {
		if (e.key === 'Enter' || e.key === ' ') {
			e.preventDefault();
			$(this).trigger('click');
		}
	});

	// Feature toggle handler.
	// Safety guard: only bind once even if multiple plugins try to load this script.
	if (window.tracksiesFeatureHandlerBound) {
		return;
	}
	window.tracksiesFeatureHandlerBound = true;

	$('.tracksies-feature-checkbox').on('change', function() {
		var $checkbox = $(this);
		var feature = $checkbox.data('feature');
		var enabled = $checkbox.is(':checked');
		var parentFeature = $checkbox.data('parent');

		// Disable while saving.
		$checkbox.prop('disabled', true);

		// Handle parent toggle - show/hide children.
		if (!parentFeature) {
			// Regular feature groups.
			var $group = $checkbox.closest('.tracksies-feature-group');
			if ($group.length) {
				var $children = $group.find('.tracksies-feature-children');
				if (enabled) {
					$children.removeClass('tracksies-hidden');
					$children.find('input').prop('disabled', false);
				} else {
					$children.addClass('tracksies-hidden');
					$children.find('input').prop('checked', false).prop('disabled', true);
				}
			}

			// Module tiles.
			var $tile = $checkbox.closest('.tracksies-module-tile');
			if ($tile.length) {
				var $tileFeatures = $tile.find('.module-tile-features');
				if (enabled) {
					$tile.removeClass('is-disabled').addClass('is-enabled');
					$tileFeatures.removeClass('tracksies-hidden');
					$tileFeatures.find('input').prop('disabled', false);
				} else {
					$tile.removeClass('is-enabled').addClass('is-disabled');
					$tileFeatures.addClass('tracksies-hidden');
					$tileFeatures.find('input').prop('checked', false).prop('disabled', true);
				}
			}
		}

		// Handle mid-level parent toggle (e.g. woo.badges has children like woo.badges.commitment).
		// Find grandchild rows whose data-parent matches this feature.
		var $grandchildren = $('.module-feature-grandchild').filter(function() {
			return $(this).find('input').data('parent') === feature;
		});
		if ($grandchildren.length) {
			if (enabled) {
				$grandchildren.removeClass('tracksies-hidden');
				$grandchildren.find('input').prop('disabled', false);
			} else {
				$grandchildren.addClass('tracksies-hidden');
				$grandchildren.find('input').prop('checked', false).prop('disabled', true);
			}
		}

		// Save via AJAX.
		$.post(ajaxurl, {
			action: 'tracksies_toggle_feature',
			nonce: tracksiesFeaturesData.nonce,
			feature: feature,
			enabled: enabled ? 1 : 0
		}).done(function(response) {
			$checkbox.prop('disabled', false);
			// Apply child states from server (handles default restoration on parent enable).
			if (response.success && response.data && response.data.child_states) {
				$.each(response.data.child_states, function(childFeature, childEnabled) {
					var $child = $('input[data-feature="' + childFeature + '"]');
					if ($child.length) {
						$child.prop('checked', childEnabled);
					}
				});
			}
		}).fail(function() {
			// Revert on error.
			$checkbox.prop('checked', !enabled).prop('disabled', false);
			alert(tracksiesFeaturesData.errorMessage);
		});
	});
});
