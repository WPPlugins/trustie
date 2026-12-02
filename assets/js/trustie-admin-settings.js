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
		//
		// Tests the key and Place ID as typed, so a key can be checked before it
		// is saved. Two handlers answer this action (the settings class and the
		// shared Google class) and they return the review count under different
		// names, so read either. If the typed details differ from the saved ones,
		// say so: a test that passes on unsaved details still shows no reviews.
		var $apiKey  = $( '#google_places_api_key' );
		var $placeId = $( '#google_place_id' );
		var savedApiKey  = $apiKey.val() || '';
		var savedPlaceId = $placeId.val() || '';

		function showResult( $result, colour, text ) {
			$result.empty().append( $( '<span>' ).css( 'color', colour ).text( text ) );
		}

		$( '#test-google-connection' ).on( 'click', function() {
			var $btn = $( this );
			var $result = $( '#google-test-result' );
			var apiKey  = $.trim( $apiKey.val() || '' );
			var placeId = $.trim( $placeId.val() || '' );
			var unsaved = apiKey !== $.trim( savedApiKey ) || placeId !== $.trim( savedPlaceId );

			$btn.prop( 'disabled', true );
			$result.html( '<span class="spinner is-active" style="float: none;"></span> ' );
			$result.append( document.createTextNode( config.testing ) );

			$.ajax({
				url: trustieAdminSettings.ajaxUrl,
				type: 'POST',
				data: {
					action: 'trustie_test_google_connection',
					nonce: config.nonce,
					api_key: apiKey,
					place_id: placeId
				},
				success: function( response ) {
					var data = ( response && response.data ) || {};
					if ( response && response.success ) {
						var count  = ( typeof data.count !== 'undefined' ) ? data.count : data.reviews;
						var detail = '';
						if ( data.rating && typeof count !== 'undefined' ) {
							detail = ' (' + data.rating + ' ' + ( config.stars || 'stars' ) + ', ' + count + ' ' + ( config.reviews || 'reviews' ) + ')';
						}
						var text = config.connected + detail;
						if ( data.place_name || data.name ) {
							text = config.connected + ' ' + ( data.place_name || data.name ) + detail;
						}
						if ( unsaved ) {
							text += ' ' + ( config.saveReminder || "These details aren't saved yet. Save your settings to keep them." );
						}
						showResult( $result, unsaved ? '#996800' : '#00a32a', text );
					} else {
						showResult( $result, '#d63638', data.message || config.connectionFailed );
					}
					$btn.prop( 'disabled', false );
				},
				error: function() {
					showResult( $result, '#d63638', config.connectionError );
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
