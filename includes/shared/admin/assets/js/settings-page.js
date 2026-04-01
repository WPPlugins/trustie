/**
 * Tracksies Settings Page JS
 *
 * Extracted from inline <script> blocks in class-tracksies-settings.php
 * for WordPress.org compliance.
 *
 * @package Tracksies
 * @since 1.2.0
 */

/* global jQuery, ajaxurl, tracksiesSettingsPage */

(function( $ ) {
	'use strict';

	/**
	 * General tab: Copy support export to clipboard.
	 */
	function initCopyExport() {
		$( '#copy-support-export' ).on( 'click', function() {
			var $textarea = $( '#tracksies-support-export' );
			$textarea.select();
			document.execCommand( 'copy' );
			$( this ).text( tracksiesSettingsPage.copied );
			var $btn = $( this );
			setTimeout( function() {
				$btn.html( '<i class="fa-solid fa-copy"></i> ' + tracksiesSettingsPage.copyToClipboard );
			}, 2000 );
		});
	}

	/**
	 * General tab: AJAX form submission.
	 */
	function initFormSubmit() {
		$( '#tracksies-general-settings-form' ).on( 'submit', function( e ) {
			e.preventDefault();
			var $form = $( this );
			var $status = $( '.tracksies-save-status' );

			$.post( ajaxurl, {
				action: 'tracksies_save_general_settings',
				nonce: $form.find( '#tracksies_nonce' ).val(),
				settings: $form.serialize()
			}).done( function( response ) {
				if ( response.success ) {
					$status.html( '<span style="color: green;"><i class="fa-solid fa-check"></i> ' + tracksiesSettingsPage.saved + '</span>' );
				} else {
					$status.html( '<span style="color: red;">' + tracksiesSettingsPage.errorSaving + '</span>' );
				}
				setTimeout( function() { $status.html( '' ); }, 3000 );
			});
		});
	}

	/**
	 * Status tab: Copy system report to clipboard.
	 */
	function initStatusCopy() {
		var btn = document.getElementById( 'tracksies-copy-status-tab' );
		if ( ! btn ) {
			return;
		}

		btn.addEventListener( 'click', function() {
			var text = '### Tracksies System Report ###\n';
			text += 'Generated: ' + new Date().toISOString() + '\n';
			text += 'Site URL: ' + window.location.origin + '\n\n';

			document.querySelectorAll( '.tracksies-status-section' ).forEach( function( section ) {
				var title = section.querySelector( 'h3' );
				if ( title ) {
					text += '=== ' + title.textContent + ' ===\n';
				}
				section.querySelectorAll( 'tr' ).forEach( function( row ) {
					var label = row.querySelector( '.status-label' );
					var value = row.querySelector( '.status-value' );
					if ( label && value ) {
						text += label.textContent.trim() + ': ' + value.textContent.trim() + '\n';
					}
				});
				text += '\n';
			});

			navigator.clipboard.writeText( text ).then( function() {
				var originalText = btn.innerHTML;
				btn.innerHTML = '<i class="fa-solid fa-check"></i> ' + tracksiesSettingsPage.copied;
				btn.classList.add( 'copied' );
				setTimeout( function() {
					btn.innerHTML = originalText;
					btn.classList.remove( 'copied' );
				}, 2000 );
			});
		});
	}

	// Initialize when DOM is ready.
	$( function() {
		initCopyExport();
		initFormSubmit();
		initStatusCopy();
	});

})( jQuery );
