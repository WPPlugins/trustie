/**
 * Trustie Admin Settings JS
 *
 * Extracted from inline <script> blocks in class-trustie-settings.php
 * for WordPress.org compliance.
 *
 * @package Trustie
 * @since 1.1.7
 */

/* global jQuery, trustieAdminSettings */

(function( $ ) {
	'use strict';

	/**
	 * Testimonials tab: CPT toggle show/hide.
	 */
	function initCptToggle() {
		$( '.trustie-cpt-toggle' ).on( 'change', function() {
			var useExternal = $( 'input[name="testimonial_settings[use_external_cpt]"]:checked' ).val() === '1';
			$( '.trustie-external-cpt-row' ).toggle( useExternal );
		});
	}

	/**
	 * Email queue: Send Now / Cancel actions.
	 */
	function initEmailQueue() {
		if ( typeof trustieAdminSettings === 'undefined' || ! trustieAdminSettings.emailQueue ) {
			return;
		}

		var config = trustieAdminSettings.emailQueue;

		// Send Now action.
		$( '.trustie-send-now' ).on( 'click', function() {
			var $btn = $( this );
			var $row = $btn.closest( 'tr' );
			var orderId = $btn.data( 'order' );

			$btn.prop( 'disabled', true ).text( config.sending );

			$.ajax({
				url: trustieAdminSettings.ajaxUrl,
				type: 'POST',
				data: {
					action: 'trustie_free_send_email_now',
					nonce: config.nonce,
					order_id: orderId
				},
				success: function( response ) {
					if ( response.success ) {
						$row.fadeOut( 300, function() { $( this ).remove(); });
					} else {
						alert( response.data.message || config.sendFailed );
						$btn.prop( 'disabled', false ).text( config.sendNow );
					}
				},
				error: function() {
					alert( config.connectionError );
					$btn.prop( 'disabled', false ).text( config.sendNow );
				}
			});
		});

		// Cancel action.
		$( '.trustie-cancel-email' ).on( 'click', function() {
			var $btn = $( this );
			var $row = $btn.closest( 'tr' );
			var orderId = $btn.data( 'order' );

			if ( ! confirm( config.cancelConfirm ) ) {
				return;
			}

			$btn.prop( 'disabled', true ).text( config.cancelling );

			$.ajax({
				url: trustieAdminSettings.ajaxUrl,
				type: 'POST',
				data: {
					action: 'trustie_free_cancel_email',
					nonce: config.nonce,
					order_id: orderId
				},
				success: function( response ) {
					if ( response.success ) {
						$row.fadeOut( 300, function() { $( this ).remove(); });
					} else {
						alert( response.data.message || config.cancelFailed );
						$btn.prop( 'disabled', false ).text( config.cancel );
					}
				},
				error: function() {
					alert( config.connectionError );
					$btn.prop( 'disabled', false ).text( config.cancel );
				}
			});
		});
	}

	/**
	 * Google Reviews tab: API key visibility toggle and test connection.
	 */
	function initGoogleReviews() {
		if ( typeof trustieAdminSettings === 'undefined' || ! trustieAdminSettings.google ) {
			return;
		}

		var config = trustieAdminSettings.google;

		// Toggle API key visibility.
		$( '#toggle-api-key' ).on( 'click', function() {
			var $input = $( '#google_places_api_key' );
			var $icon = $( this ).find( '.dashicons' );
			if ( $input.attr( 'type' ) === 'password' ) {
				$input.attr( 'type', 'text' );
				$icon.removeClass( 'dashicons-visibility' ).addClass( 'dashicons-hidden' );
			} else {
				$input.attr( 'type', 'password' );
				$icon.removeClass( 'dashicons-hidden' ).addClass( 'dashicons-visibility' );
			}
		});

		// Test connection.
		$( '#test-google-connection' ).on( 'click', function() {
			var $btn = $( this );
			var $result = $( '#google-test-result' );

			$btn.prop( 'disabled', true );
			$result.html( '<span class="spinner is-active" style="float: none;"></span> ' + config.testing );

			$.ajax({
				url: trustieAdminSettings.ajaxUrl,
				type: 'POST',
				data: {
					action: 'trustie_test_google_connection',
					nonce: config.nonce
				},
				success: function( response ) {
					if ( response.success ) {
						var detail = response.data.rating ? ' (' + response.data.rating + ' stars, ' + response.data.reviews + ' reviews)' : '';
						$result.html( '<span style="color: #00a32a;">' + config.connected + detail + '</span>' );
					} else {
						$result.html( '<span style="color: #d63638;">' + ( response.data.message || config.connectionFailed ) + '</span>' );
					}
					$btn.prop( 'disabled', false );
				},
				error: function() {
					$result.html( '<span style="color: #d63638;">' + config.connectionError + '</span>' );
					$btn.prop( 'disabled', false );
				}
			});
		});
	}

	// Initialize when DOM is ready.
	$( function() {
		initCptToggle();
		initEmailQueue();
		initGoogleReviews();
	});

})( jQuery );
