/**
 * Links to #reviews reach the reviews, even inside a closed tab.
 *
 * Review request emails and the star rating both link to #reviews. Trustie
 * Free's reviews live in its own product tab, which WooCommerce's tab script
 * never opens (it only opens a tab named "reviews"), so a closed tab left the
 * browser nothing to scroll to and the page stayed at the top. Sarah, 14 Oct
 * 2026: "just point it at #reviews".
 *
 * On load, and whenever a #reviews link is followed, open the tab holding the
 * target and bring it into view. Older anchors (#respond with no WooCommerce
 * form on the page, #trustie-review-form) go to the same place. No jQuery -
 * page builders do not always load it.
 *
 * @package Trustie
 */
( function () {
	'use strict';

	/**
	 * The element a hash should land on, or null to leave it to the browser.
	 *
	 * @param {string} hash Location hash.
	 * @return {Element|null}
	 */
	function targetFor( hash ) {
		if ( '#reviews' === hash || '#trustie-review-form' === hash ) {
			return document.getElementById( hash.slice( 1 ) );
		}
		if ( '#respond' === hash && ! document.getElementById( 'respond' ) ) {
			return document.getElementById( 'reviews' );
		}
		return null;
	}

	/**
	 * Open the WooCommerce tab holding an element, then scroll to it.
	 *
	 * @param {Element} el Target.
	 */
	function reveal( el ) {
		var panel = el.closest ? el.closest( '.woocommerce-Tabs-panel' ) : null;
		if ( panel && panel.id ) {
			var tab = document.querySelector( 'a[href="#' + panel.id + '"]' );
			if ( tab ) {
				tab.click();
			}
		}
		window.setTimeout( function () {
			el.scrollIntoView( { block: 'start' } );
		}, 50 );
	}

	function onLoad() {
		var el = targetFor( window.location.hash );
		if ( el ) {
			reveal( el );
		}
	}

	// A click on a same-page #reviews link (the stars).
	document.addEventListener( 'click', function ( e ) {
		var link = e.target && e.target.closest ? e.target.closest( 'a[href$="#reviews"]' ) : null;
		if ( ! link ) {
			return;
		}
		var el = document.getElementById( 'reviews' );
		if ( ! el ) {
			return;
		}
		e.preventDefault();
		reveal( el );
	} );

	// After WooCommerce's own tab script has opened its first tab.
	if ( 'complete' === document.readyState ) {
		onLoad();
	} else {
		window.addEventListener( 'load', onLoad );
	}
} )();
