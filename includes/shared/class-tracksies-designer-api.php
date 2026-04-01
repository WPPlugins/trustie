<?php
/**
 * Tracksies Designer API
 *
 * Provides filter-based registration for Designer tabs and preview types.
 * Allows any Tracksies plugin to extend the Designer with its own sections.
 *
 * Bundled in each plugin with class_exists() guard - first to load provides the base.
 *
 * @package Tracksies
 * @since 1.2.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Version-aware guard - prevent duplicate loading.
if ( defined( 'TRACKSIES_DESIGNER_API_VERSION' ) ) {
	return;
}
define( 'TRACKSIES_DESIGNER_API_VERSION', '1.0.0' );
define( 'TRACKSIES_DESIGNER_API_LOADED', true ); // Backward compat.

// Only define class if not already provided by another plugin.
if ( ! class_exists( 'Tracksies_Designer_API', false ) ) {

/**
 * Designer API class.
 */
class Tracksies_Designer_API {

	/**
	 * Singleton instance.
	 *
	 * @var Tracksies_Designer_API
	 */
	private static $instance = null;

	/**
	 * Cached registered tabs.
	 *
	 * @var array|null
	 */
	private $tabs = null;

	/**
	 * Cached registered previews.
	 *
	 * @var array|null
	 */
	private $previews = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Tracksies_Designer_API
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
		// Register core tabs on init.
		add_action( 'init', array( $this, 'register_core_tabs' ), 5 );
		add_action( 'init', array( $this, 'register_core_previews' ), 5 );
	}

	/**
	 * Register core Designer tabs.
	 * These are the base tabs that are always present.
	 */
	public function register_core_tabs() {
		add_filter( 'tracksies_designer_tabs', array( $this, 'add_core_tabs' ), 5 );
	}

	/**
	 * Register core preview types.
	 */
	public function register_core_previews() {
		add_filter( 'tracksies_designer_previews', array( $this, 'add_core_previews' ), 5 );
	}

	/**
	 * Add core tabs to the Designer.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array Modified tabs.
	 */
	public function add_core_tabs( $tabs ) {
		// Branding tab - logo, business info, fonts.
		$tabs['branding'] = array(
			'id'       => 'branding',
			'label'    => __( 'Branding', 'trustie' ),
			'icon'     => 'fa-solid fa-building',
			'priority' => 10,
			'callback' => array( $this, 'render_branding_tab' ),
		);

		// Colours tab - brand colours, theme detection.
		$tabs['colours'] = array(
			'id'       => 'colours',
			'label'    => __( 'Colours', 'trustie' ),
			'icon'     => 'fa-solid fa-palette',
			'priority' => 15,
			'callback' => array( $this, 'render_colours_tab' ),
		);

		// Interface tab - UI styles (border radius, shadows, animations).
		$tabs['interface'] = array(
			'id'       => 'interface',
			'label'    => __( 'Interface', 'trustie' ),
			'icon'     => 'fa-solid fa-sliders',
			'priority' => 20,
			'callback' => array( $this, 'render_interface_tab' ),
		);

		// Emails tab - show when any email-sending plugin is active.
		$has_emails = defined( 'TRACKSIES_HQ_VERSION' ) || defined( 'TRUSTIE_PRO_VERSION' ) || defined( 'TRUSTIE_VERSION' ) || defined( 'TRACKSIES_PIPESIE_VERSION' );
		if ( $has_emails ) {
			$tabs['emails'] = array(
				'id'       => 'emails',
				'label'    => __( 'Emails', 'trustie' ),
				'icon'     => 'fa-solid fa-envelope',
				'priority' => 22,
				'callback' => array( $this, 'render_emails_tab' ),
			);
		}

		// Documents tab - only show when PDF-capable plugins are active.
		$has_documents = defined( 'TRACKSIES_HQ_VERSION' ) || defined( 'TRACKSIES_SQUIZZIE_VERSION' ) || defined( 'TRACKSIES_PIPESIE_VERSION' );
		if ( $has_documents ) {
			$tabs['documents'] = array(
				'id'       => 'documents',
				'label'    => __( 'Documents', 'trustie' ),
				'icon'     => 'fa-solid fa-file-lines',
				'priority' => 25,
				'callback' => array( $this, 'render_documents_tab' ),
			);
		}

		return $tabs;
	}

	/**
	 * Add core preview types.
	 *
	 * @param array $previews Existing previews.
	 * @return array Modified previews.
	 */
	public function add_core_previews( $previews ) {
		// Style guide previews (always available).
		$previews['typography'] = array(
			'id'       => 'typography',
			'group'    => 'styleguide',
			'label'    => __( 'Typography', 'trustie' ),
			'priority' => 10,
			'callback' => array( $this, 'render_preview_typography' ),
		);

		$previews['buttons'] = array(
			'id'       => 'buttons',
			'group'    => 'styleguide',
			'label'    => __( 'Buttons & Links', 'trustie' ),
			'priority' => 15,
			'callback' => array( $this, 'render_preview_buttons' ),
		);

		$previews['colors'] = array(
			'id'       => 'colors',
			'group'    => 'styleguide',
			'label'    => __( 'Colour Swatches', 'trustie' ),
			'priority' => 20,
			'callback' => array( $this, 'render_preview_colors' ),
		);

		return $previews;
	}

	/**
	 * Get all registered tabs, sorted by priority.
	 *
	 * @param bool $fresh Whether to bypass cache.
	 * @return array Registered tabs.
	 */
	public function get_tabs( $fresh = false ) {
		if ( null === $this->tabs || $fresh ) {
			/**
			 * Filter registered Designer tabs.
			 *
			 * @since 1.2.0
			 * @param array $tabs Registered tabs.
			 */
			$this->tabs = apply_filters( 'tracksies_designer_tabs', array() );

			// Sort by priority.
			uasort( $this->tabs, function( $a, $b ) {
				$a_priority = $a['priority'] ?? 50;
				$b_priority = $b['priority'] ?? 50;
				return $a_priority - $b_priority;
			} );
		}

		return $this->tabs;
	}

	/**
	 * Get all registered preview types, grouped and sorted.
	 *
	 * @param bool $fresh Whether to bypass cache.
	 * @return array Registered previews grouped by category.
	 */
	public function get_previews( $fresh = false ) {
		if ( null === $this->previews || $fresh ) {
			/**
			 * Filter registered Designer preview types.
			 *
			 * @since 1.2.0
			 * @param array $previews Registered preview types.
			 */
			$raw_previews = apply_filters( 'tracksies_designer_previews', array() );

			// Group by category.
			$grouped = array();
			foreach ( $raw_previews as $id => $preview ) {
				$group = $preview['group'] ?? 'other';
				if ( ! isset( $grouped[ $group ] ) ) {
					$grouped[ $group ] = array();
				}
				$preview['id'] = $id;
				$grouped[ $group ][ $id ] = $preview;
			}

			// Sort each group by priority.
			foreach ( $grouped as $group => $previews ) {
				uasort( $grouped[ $group ], function( $a, $b ) {
					$a_priority = $a['priority'] ?? 50;
					$b_priority = $b['priority'] ?? 50;
					return $a_priority - $b_priority;
				} );
			}

			// Define group order.
			$group_order = array( 'frontend', 'emails', 'documents', 'styleguide', 'other' );
			$ordered = array();
			foreach ( $group_order as $group ) {
				if ( isset( $grouped[ $group ] ) ) {
					$ordered[ $group ] = $grouped[ $group ];
				}
			}
			// Add any remaining groups.
			foreach ( $grouped as $group => $previews ) {
				if ( ! isset( $ordered[ $group ] ) ) {
					$ordered[ $group ] = $previews;
				}
			}

			$this->previews = $ordered;
		}

		return $this->previews;
	}

	/**
	 * Get preview group labels.
	 *
	 * @return array Group ID => label mapping.
	 */
	public function get_preview_group_labels() {
		return apply_filters( 'tracksies_designer_preview_groups', array(
			'frontend'   => __( 'Frontend', 'trustie' ),
			'emails'     => __( 'Emails', 'trustie' ),
			'documents'  => __( 'Documents', 'trustie' ),
			'styleguide' => __( 'Style Guide', 'trustie' ),
			'other'      => __( 'Other', 'trustie' ),
		) );
	}

	/**
	 * Render a specific tab's content.
	 *
	 * @param string $tab_id Tab ID.
	 * @param array  $settings Current settings.
	 */
	public function render_tab( $tab_id, $settings = array() ) {
		$tabs = $this->get_tabs();

		if ( ! isset( $tabs[ $tab_id ] ) ) {
			return;
		}

		$tab = $tabs[ $tab_id ];

		if ( isset( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
			call_user_func( $tab['callback'], $settings );
		} elseif ( isset( $tab['template'] ) && file_exists( $tab['template'] ) ) {
			include $tab['template'];
		}
	}

	/**
	 * Get the base path for core templates.
	 * Returns the path from whichever plugin is providing the templates.
	 *
	 * @return string Path to templates directory.
	 */
	private function get_template_base_path() {
		// Woo has the most complete Designer templates.
		if ( defined( 'TRACKSIES_HQ_PLUGIN_DIR' ) ) {
			return TRACKSIES_HQ_PLUGIN_DIR . 'admin/views/';
		}
		// Fall back to Trustie Pro.
		if ( defined( 'TRUSTIE_PRO_PLUGIN_DIR' ) ) {
			return TRUSTIE_PRO_PLUGIN_DIR . 'admin/views/';
		}
		// Fall back to Pipeline.
		if ( defined( 'TRACKSIES_PIPELINE_PLUGIN_DIR' ) ) {
			return TRACKSIES_PIPELINE_PLUGIN_DIR . 'admin/views/';
		}
		// Fall back to Trustie Free.
		if ( defined( 'TRUSTIE_PLUGIN_DIR' ) ) {
			return TRUSTIE_PLUGIN_DIR . 'admin/views/';
		}
		// Fall back to TRACKSIES_PLUGIN_DIR.
		if ( defined( 'TRACKSIES_PLUGIN_DIR' ) ) {
			return TRACKSIES_PLUGIN_DIR . 'admin/views/';
		}
		return '';
	}

	/**
	 * Render branding tab content.
	 *
	 * @param array $settings Current settings.
	 */
	public function render_branding_tab( $settings ) {
		$template = $this->get_template_base_path() . 'designer-tabs/branding.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
	}

	/**
	 * Render colours tab content.
	 *
	 * @param array $settings Current settings.
	 */
	public function render_colours_tab( $settings ) {
		$template = $this->get_template_base_path() . 'designer-tabs/colours.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
	}

	/**
	 * Render interface tab content.
	 *
	 * @param array $settings Current settings.
	 */
	public function render_interface_tab( $settings ) {
		$template = $this->get_template_base_path() . 'designer-tabs/interface.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
	}

	/**
	 * Render emails tab content.
	 *
	 * @param array $settings Current settings.
	 */
	public function render_emails_tab( $settings ) {
		$template = $this->get_template_base_path() . 'designer-tabs/emails.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
	}

	/**
	 * Render documents tab content.
	 *
	 * @param array $settings Current settings.
	 */
	public function render_documents_tab( $settings ) {
		$template = $this->get_template_base_path() . 'designer-tabs/documents-unified.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
	}

	/**
	 * Render typography preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_typography( $settings ) {
		ob_start();
		$template = $this->get_template_base_path() . 'designer-previews/typography.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render buttons preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_buttons( $settings ) {
		ob_start();
		$template = $this->get_template_base_path() . 'designer-previews/buttons.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render colors preview.
	 *
	 * @param array $settings Current settings.
	 * @return string HTML content.
	 */
	public function render_preview_colors( $settings ) {
		ob_start();
		$template = $this->get_template_base_path() . 'designer-previews/colors.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Fire action when Designer settings are saved.
	 *
	 * @param array $settings The saved settings.
	 * @param array $previous The previous settings.
	 */
	public function settings_saved( $settings, $previous = array() ) {
		/**
		 * Fires after Designer settings are saved.
		 *
		 * Allows plugins to perform additional actions when settings change.
		 *
		 * @since 1.2.0
		 * @param array $settings The new settings.
		 * @param array $previous The previous settings.
		 */
		do_action( 'tracksies_designer_settings_saved', $settings, $previous );
	}
}
} // End class_exists check.

// Always define the helper function.
if ( ! function_exists( 'tracksies_designer_api' ) ) {
	/**
	 * Get Designer API instance.
	 *
	 * @return Tracksies_Designer_API
	 */
	function tracksies_designer_api() {
		return Tracksies_Designer_API::get_instance();
	}
}

// Always initialize to ensure hooks are registered.
tracksies_designer_api();
