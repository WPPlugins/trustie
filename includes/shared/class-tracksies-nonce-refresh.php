<?php
/**
 * Fresh nonces for front-end actions on cached pages.
 *
 * WordPress nonces live 24 hours. Full-page caches serve the same HTML for far
 * longer - tracksies.com uses a 7-day LiteSpeed TTL - so any nonce baked into
 * page output via wp_nonce_field() or wp_localize_script() is already dead for
 * most of the cache window. check_ajax_referer() then wp_die()s, admin-ajax
 * answers 403 with body "-1", and the caller's JS prints a generic error.
 *
 * The failure is invisible to admins because logged-in users bypass the page
 * cache and always receive a fresh nonce.
 *
 * This serves a fresh nonce on request so the page can stay cached. Deliberately
 * lighter than WooCommerce cart fragments: fragments replace visible markup and
 * therefore must run on every page load, whereas nothing visible here is stale -
 * only a hidden token - so the refresh happens on first interaction and a
 * visitor who never touches a form costs nothing.
 *
 * @package Tracksies
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_NONCE_REFRESH_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_NONCE_REFRESH_VERSION', '1.0.2' );

/**
 * Issues fresh nonces for whitelisted front-end actions.
 */
class Tracksies_Nonce_Refresh {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'tracksies/v1';

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Nonce_Refresh|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Tracksies_Nonce_Refresh
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook up.
	 */
	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_script' ) );
	}

	/**
	 * Actions this endpoint is allowed to mint a nonce for.
	 *
	 * SECURITY: without a whitelist this endpoint would issue a valid nonce for
	 * ANY action a caller names, including admin actions - turning a bug fix
	 * into a privilege-escalation aid. Plugins add their own front-end actions:
	 *
	 *     add_filter( 'tracksies_refreshable_nonces', function ( $actions ) {
	 *         $actions[] = 'trustie_submit_review';
	 *         return $actions;
	 *     } );
	 *
	 * Only ever add actions whose handlers are already reachable by logged-out
	 * visitors (registered on wp_ajax_nopriv_*). Adding an admin-only action
	 * here would hand anonymous callers a token for it.
	 *
	 * @return string[] Whitelisted action names.
	 */
	public function get_allowed_actions() {
		$actions = apply_filters( 'tracksies_refreshable_nonces', array() );

		if ( ! is_array( $actions ) ) {
			return array();
		}

		// Normalise and drop anything that is not a plain action string.
		$actions = array_filter(
			array_map(
				static function ( $action ) {
					return is_string( $action ) ? trim( $action ) : '';
				},
				$actions
			),
			'strlen'
		);

		return array_values( array_unique( $actions ) );
	}

	/**
	 * Localised script objects whose nonce property should be refreshed.
	 *
	 * Callers such as voting, Q&A and load-more read their nonce from a
	 * localised global at call time rather than at page load, so replacing the
	 * property once is enough for every one of them - no call site changes.
	 *
	 *     add_filter( 'tracksies_refreshable_nonce_globals', function ( $map ) {
	 *         $map['trustiePro'] = array( 'nonce' => 'trustie_pro' );
	 *         return $map;
	 *     } );
	 *
	 * Shape: [ globalName => [ propertyName => nonceAction ] ]. Actions must
	 * also appear in the whitelist or the refresh is refused.
	 *
	 * @return array Global-to-action map, filtered to whitelisted actions.
	 */
	public function get_refreshable_globals() {
		$map = apply_filters( 'tracksies_refreshable_nonce_globals', array() );
		if ( ! is_array( $map ) ) {
			return array();
		}

		$allowed = $this->get_allowed_actions();
		$clean   = array();

		foreach ( $map as $global => $props ) {
			if ( ! is_string( $global ) || ! is_array( $props ) ) {
				continue;
			}
			foreach ( $props as $prop => $action ) {
				if ( is_string( $prop ) && is_string( $action ) && in_array( $action, $allowed, true ) ) {
					$clean[ $global ][ $prop ] = $action;
				}
			}
		}

		return $clean;
	}

	/**
	 * Output a nonce field the refresh script can find and update.
	 *
	 * Drop-in replacement for wp_nonce_field(), which offers no way to add the
	 * data attribute the script keys on.
	 *
	 * @param string $action Nonce action.
	 * @param string $name   Field name.
	 * @param bool   $echo   Whether to echo. Default true.
	 * @return string Field markup.
	 */
	public static function field( $action, $name, $echo = true ) {
		$html = sprintf(
			'<input type="hidden" name="%1$s" value="%2$s" data-tracksies-nonce="%3$s" />',
			esc_attr( $name ),
			esc_attr( wp_create_nonce( $action ) ),
			esc_attr( $action )
		);

		if ( $echo ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_attr() above.
		}

		return $html;
	}

	/**
	 * Register the REST route.
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/nonce',
			array(
				'methods'             => 'GET',
				// A nonce is a CSRF token bound to the requester's own session, not
				// a secret. Issuing one to the session that will use it grants no
				// capability it did not already have. The whitelist above is what
				// makes this safe, not authentication.
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'handle_nonce_request' ),
				'args'                => array(
					'action' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Return a fresh nonce for a whitelisted action.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_nonce_request( $request ) {
		$action = (string) $request->get_param( 'action' );

		if ( ! in_array( $action, $this->get_allowed_actions(), true ) ) {
			return new WP_Error(
				'tracksies_nonce_action_not_allowed',
				__( 'Unknown action.', 'tracksies' ),
				array( 'status' => 400 )
			);
		}

		// A cached nonce endpoint is worse than useless - it would hand every
		// visitor the same stale token the page already had.
		nocache_headers();
		// LiteSpeed's REST cache ignores the headers above (Noble Ink, 14 Oct
		// 2026: X-LiteSpeed-Cache: hit on this URL) and handed every visitor,
		// signed in or not, one stored logged-out nonce. Tell it directly.
		do_action( 'litespeed_control_set_nocache', 'Tracksies nonce refresh' );

		$response = rest_ensure_response(
			array(
				'nonce' => wp_create_nonce( $action ),
			)
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );

		return $response;
	}

	/**
	 * Enqueue the refresh script when at least one action is registered.
	 */
	public function enqueue_script() {
		$actions = $this->get_allowed_actions();
		if ( empty( $actions ) ) {
			return;
		}

		$handle = 'tracksies-nonce-refresh';
		$src    = $this->locate_script_url();
		if ( ! $src ) {
			return;
		}

		// No jQuery dependency - page builders do not always load it.
		wp_enqueue_script( $handle, $src, array(), TRACKSIES_NONCE_REFRESH_VERSION, true );
		wp_localize_script(
			$handle,
			'tracksiesNonceRefresh',
			array(
				'endpoint'  => rest_url( self::REST_NAMESPACE . '/nonce' ),
				'actions'   => $actions,
				'globals'   => (object) $this->get_refreshable_globals(),
				// A REST request carrying the login cookie but no X-WP-Nonce
				// is run as a logged-OUT visitor (core rest_cookie_check_errors),
				// so without this the endpoint minted a logged-out nonce and the
				// script swapped it over the page's good one: every Trustie AJAX
				// call a signed-in customer made after their first click got 403
				// (found on a live store, 14 Oct 2026). Only signed-in pages need
				// it, and those are never served from a shared page cache.
				'restNonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			)
		);
	}

	/**
	 * Work out the URL of the bundled script.
	 *
	 * The class is loaded from whichever plugin's bundled copy won the shared
	 * loader's version arbitration, so the URL has to be derived from this
	 * file's own location rather than any one plugin's constant.
	 *
	 * @return string Script URL, or '' if it cannot be resolved.
	 */
	private function locate_script_url() {
		$path = dirname( __FILE__ ) . '/assets/js/tracksies-nonce-refresh.js';
		if ( ! file_exists( $path ) ) {
			return '';
		}

		$url = plugins_url( 'assets/js/tracksies-nonce-refresh.js', __FILE__ );

		return $url ? $url : '';
	}
}

Tracksies_Nonce_Refresh::get_instance();
