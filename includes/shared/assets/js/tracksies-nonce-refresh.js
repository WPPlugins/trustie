/**
 * Fresh nonces for front-end actions on cached pages.
 *
 * Nonces baked into cached HTML expire long before the cache does, so any
 * logged-out submission from a stale page is rejected with 403 / "-1". This
 * swaps in a fresh nonce on first interaction.
 *
 * Deliberately lazy: nothing happens until a visitor actually touches a form or
 * hovers a control, so a visitor who only reads the page costs nothing. That is
 * the key difference from WooCommerce cart fragments, which must run on every
 * page load because they replace visible markup.
 *
 * Every failure path falls back to the nonce already in the page, so on an
 * uncached site behaviour is identical to having no refresh at all.
 *
 * No jQuery - page builders do not always load it.
 *
 * @package Tracksies
 * @since 1.0.0
 */
( function () {
	'use strict';

	var cfg = window.tracksiesNonceRefresh || {};
	if ( ! cfg.endpoint ) {
		return;
	}

	var allowed = cfg.actions || [];
	var inflight = {};

	/**
	 * Fetch a fresh nonce for an action. Results are shared per action so
	 * several fields needing the same nonce cause one request, not many.
	 *
	 * Never rejects - resolves to null on any failure so callers can simply
	 * keep the nonce they already have.
	 *
	 * @param {string} action Action name.
	 * @return {Promise<string|null>} Fresh nonce, or null.
	 */
	function getNonce( action ) {
		if ( ! action || allowed.indexOf( action ) === -1 ) {
			return Promise.resolve( null );
		}
		if ( inflight[ action ] ) {
			return inflight[ action ];
		}

		var url = cfg.endpoint + ( cfg.endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) +
			'action=' + encodeURIComponent( action ) +
			// A URL no cache has seen. Page and REST caches (LiteSpeed's, at
			// least) key on the URL and ignore no-store, and a cached answer
			// hands everyone one stored nonce.
			'&_tn=' + Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 );

		var headers = { Accept: 'application/json' };
		// Signed in: without this WordPress runs the request as a logged-out
		// visitor and hands back a nonce that fails for this session (403).
		if ( cfg.restNonce ) {
			headers[ 'X-WP-Nonce' ] = cfg.restNonce;
		}

		inflight[ action ] = fetch( url, {
			credentials: 'same-origin',
			headers: headers,
			cache: 'no-store'
		} )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( d ) {
				return d && d.nonce ? d.nonce : null;
			} )
			.catch( function () {
				return null;
			} );

		return inflight[ action ];
	}

	/**
	 * Replace the value of every field carrying this action, once we have a
	 * fresh nonce for it.
	 *
	 * @param {string} action Action name.
	 */
	function refreshFields( action ) {
		getNonce( action ).then( function ( nonce ) {
			if ( ! nonce ) {
				return; // Keep the embedded nonce.
			}
			var fields = document.querySelectorAll(
				'[data-tracksies-nonce="' + action.replace( /"/g, '' ) + '"]'
			);
			Array.prototype.forEach.call( fields, function ( el ) {
				// Most carriers are hidden inputs. Some surfaces keep the nonce
				// in a data attribute on a container instead (review filtering
				// uses data-filter-nonce), so allow the carrier to name it.
				var attr = el.getAttribute( 'data-tracksies-nonce-attr' );
				if ( attr ) {
					el.setAttribute( attr, nonce );
					return;
				}
				if ( 'value' in el ) {
					el.value = nonce;
				}
			} );
		} );
	}

	/**
	 * Refresh nonces held on localised globals (voting, Q&A, load-more,
	 * filtering, widget submit).
	 *
	 * Those callers read the property at call time, so reassigning it once
	 * updates every one of them without touching their code.
	 *
	 * @param {string} action Action name.
	 */
	function refreshGlobals( action ) {
		var map = cfg.globals || {};
		var targets = [];

		Object.keys( map ).forEach( function ( name ) {
			Object.keys( map[ name ] || {} ).forEach( function ( prop ) {
				if ( map[ name ][ prop ] === action ) {
					targets.push( [ name, prop ] );
				}
			} );
		} );

		if ( ! targets.length ) {
			return;
		}

		getNonce( action ).then( function ( nonce ) {
			if ( ! nonce ) {
				return; // Keep whatever the page shipped with.
			}
			targets.forEach( function ( t ) {
				var obj = window[ t[ 0 ] ];
				if ( obj && typeof obj === 'object' ) {
					obj[ t[ 1 ] ] = nonce;
				}
			} );
		} );
	}

	var armed = {};

	/**
	 * Refresh an action once, covering both fields and localised globals.
	 *
	 * @param {string} action Action name.
	 */
	function refreshOnce( action ) {
		if ( ! action || armed[ action ] ) {
			return;
		}
		armed[ action ] = true;
		refreshFields( action );
		refreshGlobals( action );
	}

	/**
	 * Refresh the action(s) relevant to whatever the visitor just touched.
	 *
	 * @param {Event} e Event.
	 */
	function onFirstTouch( e ) {
		var el = e.target;
		if ( ! el || ! el.closest ) {
			return;
		}

		// A field inside the same form as a marked nonce field, or a control
		// that declares its own action.
		var scope = el.closest( 'form' ) || el.closest( '[data-tracksies-nonce-scope]' ) || document;
		var marked = scope.querySelectorAll ? scope.querySelectorAll( '[data-tracksies-nonce]' ) : [];

		var direct = el.closest( '[data-tracksies-nonce-action]' );
		if ( direct ) {
			refreshOnce( direct.getAttribute( 'data-tracksies-nonce-action' ) );
		}

		Array.prototype.forEach.call( marked, function ( f ) {
			refreshOnce( f.getAttribute( 'data-tracksies-nonce' ) );
		} );

		// Localised nonces belong to controls with no form and no marked field
		// (vote buttons, Q&A, load-more). Refresh those on the first touch
		// anywhere inside a Trustie or Perkie surface.
		if ( el.closest( '[class*="trustie"], [class*="tracksies"], [class*="perkie"]' ) ) {
			Object.keys( cfg.globals || {} ).forEach( function ( name ) {
				var props = cfg.globals[ name ] || {};
				Object.keys( props ).forEach( function ( prop ) {
					refreshOnce( props[ prop ] );
				} );
			} );
		}
	}

	// Delegated so controls rendered later (AJAX-loaded reviews, lazy widgets)
	// are covered without re-binding.
	document.addEventListener( 'focusin', onFirstTouch, true );
	document.addEventListener( 'pointerdown', onFirstTouch, true );

	/**
	 * Public API for callers holding a localised nonce rather than a form field
	 * (voting, Q&A, load-more). Resolves to a fresh nonce or null.
	 *
	 * @type {{get: function(string): Promise<string|null>}}
	 */
	window.TracksiesNonce = {
		get: getNonce,
		/**
		 * Convenience: resolve to a fresh nonce, or the caller's existing one.
		 *
		 * @param {string} action   Action name.
		 * @param {string} fallback Nonce already held by the caller.
		 * @return {Promise<string>} Usable nonce.
		 */
		getOr: function ( action, fallback ) {
			return getNonce( action ).then( function ( n ) {
				return n || fallback;
			} );
		}
	};
} )();
