<?php
/**
 * Tracksies Menu - Unified admin menu for all Tracksies plugins.
 *
 * Provides a single "Tracksies" parent menu that all plugins attach to.
 * First plugin to load creates the parent menu, others add submenus.
 *
 * Bundled in each plugin with class_exists() guard - first to load provides the base.
 *
 * @package Tracksies
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_MENU_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_MENU_VERSION', '1.1.0' );
define( 'TRACKSIES_MENU_LOADED', true ); // Backward compat.

// Always define the helper function (even if class already exists from another plugin).
if ( ! function_exists( 'tracksies_menu' ) ) {
	/**
	 * Get the Tracksies Menu instance.
	 *
	 * @return Tracksies_Menu
	 */
	function tracksies_menu() {
		return Tracksies_Menu::get_instance();
	}
}

/**
 * Tracksies Menu class.
 */
class Tracksies_Menu {

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Menu
	 */
	private static $instance = null;

	/**
	 * Whether the parent menu has been registered.
	 *
	 * @var bool
	 */
	private $parent_registered = false;

	/**
	 * Registered submenus awaiting parent.
	 *
	 * @var array
	 */
	private $pending_submenus = array();

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Menu
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Hook early to ensure parent menu exists before submenus.
		add_action( 'admin_menu', array( $this, 'register_pending_submenus' ), 15 );
	}

	/**
	 * Maybe register the parent Tracksies menu.
	 *
	 * Called by each plugin - only the first call succeeds.
	 * Should be called during admin_menu hook at priority 5-10.
	 *
	 * @return bool Whether this call registered the parent menu.
	 */
	public function maybe_register_parent() {
		if ( $this->parent_registered ) {
			return false;
		}

		// Easter egg: star icon in the user's chosen star colour.
		$star_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="black" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
		$icon     = 'data:image/svg+xml;base64,' . base64_encode( $star_svg );

		add_menu_page(
			__( 'Tracksies', 'trustie' ),
			__( 'Tracksies', 'trustie' ),
			'manage_options',
			'tracksies',
			array( $this, 'render_dashboard' ),
			$icon,
			30
		);

		// Colour the star with the user's star colour from Brand Hub.
		add_action( 'admin_head', array( $this, 'star_icon_css' ) );

		// Remove the duplicate "Tracksies" submenu that WordPress creates.
		add_action( 'admin_menu', array( $this, 'remove_duplicate_submenu' ), 999 );

		$this->parent_registered = true;
		return true;
	}

	/**
	 * Remove the duplicate submenu WordPress creates for the parent.
	 */
	public function remove_duplicate_submenu() {
		remove_submenu_page( 'tracksies', 'tracksies' );
	}

	/**
	 * Add a submenu to the Tracksies menu.
	 *
	 * @param array $args {
	 *     Submenu arguments.
	 *
	 *     @type string   $page_title  The page title.
	 *     @type string   $menu_title  The menu title.
	 *     @type string   $capability  Required capability.
	 *     @type string   $menu_slug   The menu slug.
	 *     @type callable $callback    Render callback.
	 *     @type int      $position    Optional. Menu position.
	 * }
	 * @return string|false The hook suffix, or false on failure.
	 */
	public function add_submenu( $args ) {
		$defaults = array(
			'page_title' => '',
			'menu_title' => '',
			'capability' => 'manage_options',
			'menu_slug'  => '',
			'callback'   => null,
			'position'   => null,
		);

		$args = wp_parse_args( $args, $defaults );

		// If parent not yet registered, queue for later.
		if ( ! $this->parent_registered ) {
			$this->pending_submenus[] = $args;
			return false;
		}

		return add_submenu_page(
			'tracksies',
			$args['page_title'],
			$args['menu_title'],
			$args['capability'],
			$args['menu_slug'],
			$args['callback'],
			$args['position']
		);
	}

	/**
	 * Register any submenus that were queued before parent was created.
	 */
	public function register_pending_submenus() {
		if ( empty( $this->pending_submenus ) ) {
			return;
		}

		foreach ( $this->pending_submenus as $args ) {
			add_submenu_page(
				'tracksies',
				$args['page_title'],
				$args['menu_title'],
				$args['capability'],
				$args['menu_slug'],
				$args['callback'],
				$args['position']
			);
		}

		$this->pending_submenus = array();
	}

	/**
	 * Render the main Tracksies dashboard.
	 *
	 * Plugins can override via filter. By default, clicking the top-level
	 * Tracksies menu redirects to the first registered submenu. A plugin can
	 * claim the landing page by hooking tracksies_dashboard_target and
	 * returning its own slug (e.g. HQ claims its dashboard when installed;
	 * Pro falls back to tracksies-trustie when HQ is absent).
	 */
	public function render_dashboard() {
		/**
		 * Filter the dashboard content.
		 *
		 * @param string $content Default dashboard HTML.
		 */
		$content = apply_filters( 'tracksies_dashboard_content', '' );

		if ( ! empty( $content ) ) {
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		// Default: first registered submenu (whichever plugin claimed it earliest).
		global $submenu;
		$default_target = 'tracksies-designer';
		if ( ! empty( $submenu['tracksies'] ) ) {
			foreach ( $submenu['tracksies'] as $item ) {
				if ( ! empty( $item[2] ) && 'tracksies' !== $item[2] ) {
					$default_target = $item[2];
					break;
				}
			}
		}

		/**
		 * Filter the submenu slug the top-level Tracksies menu should land on.
		 *
		 * Plugins can claim the top-level click by returning their own submenu
		 * slug. Whichever plugin is "highest-value home" under the current
		 * install set should hook this at an appropriate priority.
		 *
		 * @param string $target Default target slug (first registered submenu).
		 */
		$target = apply_filters( 'tracksies_dashboard_target', $default_target );
		$target = sanitize_key( $target );

		wp_safe_redirect( admin_url( 'admin.php?page=' . $target ) );
		exit;
	}

	/**
	 * Output CSS to colour the Tracksies menu star with the user's star colour.
	 */
	public function star_icon_css() {
		$brand_hub  = get_option( 'tracksies_brand_hub', array() );
		$star_color = ! empty( $brand_hub['colours']['stars'] )
			? $brand_hub['colours']['stars']
			: ( ! empty( $brand_hub['rating']['star_color'] ) ? $brand_hub['rating']['star_color'] : '#f5a623' );

		$star_color = sanitize_hex_color( $star_color );
		if ( ! $star_color ) {
			return;
		}
		?>
		<style>
			#toplevel_page_tracksies .wp-menu-image svg {
				fill: <?php echo esc_attr( $star_color ); ?> !important;
			}
		</style>
		<?php
	}

	/**
	 * Check if the parent menu has been registered.
	 *
	 * @return bool
	 */
	public function is_parent_registered() {
		return $this->parent_registered;
	}
}
