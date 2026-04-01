jQuery(document).ready(function($) {
	var debugNonce = tracksiesDebugData.nonce;

	// Toggle debug for a plugin.
	$('.tracksies-debug-toggle').on('change', function() {
		var $toggle = $(this);
		var plugin = $toggle.data('plugin');
		var enabled = $toggle.is(':checked') ? 1 : 0;

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_toggle_debug',
				nonce: debugNonce,
				plugin: plugin,
				enabled: enabled
			},
			success: function(response) {
				if (response.success) {
					// Reload page to update UI.
					window.location.href = window.location.href.split('?')[0] + '?page=tracksies-settings&tab=debug&plugin=' + plugin + '&_wpnonce=' + tracksiesDebugData.viewNonce;
				} else {
					$toggle.prop('checked', !enabled);
					alert(response.data || 'Error toggling debug.');
				}
			},
			error: function() {
				$toggle.prop('checked', !enabled);
				alert('Error toggling debug.');
			}
		});
	});

	// Refresh log.
	$('.tracksies-refresh-log').on('click', function() {
		var plugin = $(this).data('plugin');
		var $container = $('#log-entries-' + plugin);
		var $btn = $(this);

		$btn.prop('disabled', true);
		$btn.find('i').addClass('fa-spin');

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_debug_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success) {
					$container.html(response.data.html);
				}
				$btn.prop('disabled', false);
				$btn.find('i').removeClass('fa-spin');
			},
			error: function() {
				$btn.prop('disabled', false);
				$btn.find('i').removeClass('fa-spin');
			}
		});
	});

	// Copy log (raw).
	$('.tracksies-copy-log').on('click', function() {
		var plugin = $(this).data('plugin');
		var $btn = $(this);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_raw_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success && response.data.log) {
					navigator.clipboard.writeText(response.data.log).then(function() {
						var originalHtml = $btn.html();
						$btn.html('<i class="fa-solid fa-check"></i> ' + tracksiesDebugData.copiedText);
						setTimeout(function() {
							$btn.html(originalHtml);
						}, 2000);
					});
				}
			}
		});
	});

	// Copy for Support - formatted with system info.
	$('.tracksies-copy-support').on('click', function() {
		var plugin = $(this).data('plugin');
		var $btn = $(this);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_get_support_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success && response.data.log) {
					navigator.clipboard.writeText(response.data.log).then(function() {
						var originalHtml = $btn.html();
						$btn.html('<i class="fa-solid fa-check"></i> ' + tracksiesDebugData.copiedText);
						setTimeout(function() {
							$btn.html(originalHtml);
						}, 2000);
					});
				}
			}
		});
	});

	// Clear log.
	$('.tracksies-clear-log').on('click', function() {
		if (!confirm(tracksiesDebugData.clearConfirm)) {
			return;
		}

		var plugin = $(this).data('plugin');
		var $container = $('#log-entries-' + plugin);

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'tracksies_clear_debug_log',
				nonce: debugNonce,
				plugin: plugin
			},
			success: function(response) {
				if (response.success) {
					$container.html(response.data.html);
				}
			}
		});
	});
});
