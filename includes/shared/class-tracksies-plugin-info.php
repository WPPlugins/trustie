<?php
/**
 * Tracksies Plugin Info — populates the WordPress "View Details" modal from a
 * plugin's bundled readme.txt.
 *
 * Why this exists: Appsero's update API serves enough data for WP to know an
 * update is available, but the response lacks the `sections` array WP needs to
 * render the tabbed modal body (Description, Changelog, FAQ, etc.). The result
 * is an empty modal with only the banner + "Last Updated" line. This class
 * fills the gap by hooking plugins_api AFTER Appsero (priority 20) and
 * appending sections parsed from the plugin's own bundled readme.txt.
 *
 * Each plugin calls Tracksies_Plugin_Info::register( __FILE__, $opts ) once
 * during file-load. The class is self-contained — no shared loader required.
 *
 * VERSION FREEZE: this class loads at plugin-file-load time (before the
 * version-aware shared loader runs), so arbitration is first-loaded-wins —
 * there is NO highest-version-wins here. Every plugin's bundled copy MUST stay
 * byte-identical. If you change this file, bump TRACKSIES_PLUGIN_INFO_VERSION
 * and resync EVERY bundled copy in the same release wave; a site mixing old
 * and new plugin builds will run whichever copy loads first.
 *
 * @package Tracksies_Shared
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Tracksies_Plugin_Info', false ) ) {
	return;
}

if ( ! defined( 'TRACKSIES_PLUGIN_INFO_VERSION' ) ) {
	define( 'TRACKSIES_PLUGIN_INFO_VERSION', '1.0.1' );
}

class Tracksies_Plugin_Info {

	/**
	 * Registered plugins keyed by slug.
	 *
	 * @var array<string, array{plugin_file:string, support_url:string}>
	 */
	private static $registered = array();

	/**
	 * Have we attached the filter yet (only do it once across all callers).
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Register a plugin for modal augmentation.
	 *
	 * Slug is auto-derived from the plugin's installed folder name via
	 * plugin_basename(). This keeps the call site portable across environments
	 * — Perkie's monorepo folder is "tracksies-perks" but its deployed folder
	 * is "perkie"; auto-derivation picks the right one wherever the plugin runs.
	 *
	 * @param string $plugin_file  __FILE__ of the calling plugin's main file.
	 * @param array  $opts         Optional. {
	 *     @type string $support_url    URL for the Support link on the Developer tab.
	 *     @type array  $omit_sections  Section keys to skip when copying from readme.txt
	 *                                  (e.g. array( 'upgrade_notice' ) for a plugin whose
	 *                                  readme has a stale or pointless upgrade notice).
	 *     @type array  $upsells        List of cross-sell items, each shaped:
	 *                                  array( 'name', 'tagline', 'description', 'url', 'cta' ).
	 *                                  If non-empty, renders a "Tracksies Family" tab.
	 *     @type string $banner_low     URL of 772x250 banner. Set on $res->banners['low'] when
	 *                                  Appsero's response doesn't include one. Auto-detected from
	 *                                  <plugin>/assets/banner-772x250.png if not specified.
	 *     @type string $banner_high    URL of 1544x500 retina banner. Auto-detected from
	 *                                  <plugin>/assets/banner-1544x500.png if not specified.
	 *     @type string $icon_1x        URL of 128x128 icon. Auto-detected from
	 *                                  <plugin>/assets/icon-128x128.png if not specified.
	 *     @type string $icon_2x        URL of 256x256 retina icon. Auto-detected from
	 *                                  <plugin>/assets/icon-256x256.png if not specified.
	 * }
	 * @return void
	 */
	public static function register( $plugin_file, $opts = array() ) {
		if ( ! function_exists( 'plugin_basename' ) ) {
			return;
		}
		$basename = plugin_basename( $plugin_file );
		$slug     = strpos( $basename, '/' ) !== false ? dirname( $basename ) : pathinfo( $basename, PATHINFO_FILENAME );

		self::$registered[ $slug ] = array(
			'plugin_file'   => $plugin_file,
			'support_url'   => isset( $opts['support_url'] ) ? $opts['support_url'] : '',
			'omit_sections' => isset( $opts['omit_sections'] ) ? (array) $opts['omit_sections'] : array(),
			'upsells'       => isset( $opts['upsells'] ) ? (array) $opts['upsells'] : array(),
			'banner_low'    => isset( $opts['banner_low'] ) ? $opts['banner_low'] : '',
			'banner_high'   => isset( $opts['banner_high'] ) ? $opts['banner_high'] : '',
			'icon_1x'       => isset( $opts['icon_1x'] ) ? $opts['icon_1x'] : '',
			'icon_2x'       => isset( $opts['icon_2x'] ) ? $opts['icon_2x'] : '',
		);

		if ( ! self::$hooked ) {
			add_filter( 'plugins_api', array( __CLASS__, 'filter_response' ), 20, 3 );
			self::$hooked = true;
		}
	}

	/**
	 * Inject readme-parsed sections + developer tab into the View Details modal.
	 *
	 * Hooked at priority 20 so Appsero's filter (priority 10) populates first;
	 * we augment its response with anything missing.
	 *
	 * @param mixed  $res    Response object/array from earlier filters.
	 * @param string $action plugins_api action.
	 * @param object $args   Arguments — we use $args->slug.
	 * @return mixed
	 */
	public static function filter_response( $res, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $res;
		}
		if ( ! isset( $args->slug ) || ! isset( self::$registered[ $args->slug ] ) ) {
			return $res;
		}

		$reg         = self::$registered[ $args->slug ];
		$plugin_file = $reg['plugin_file'];
		$readme_path = dirname( $plugin_file ) . '/readme.txt';

		if ( ! file_exists( $readme_path ) ) {
			return $res;
		}

		// Replace anything that isn't a plain response object — including a
		// WP_Error from an earlier filter, which we'd otherwise decorate with
		// sections core never renders. We have full local data to build a
		// working response from scratch.
		if ( ! ( $res instanceof stdClass ) ) {
			$res = new stdClass();
		}
		if ( ! isset( $res->sections ) || ! is_array( $res->sections ) ) {
			$res->sections = array();
		}

		$parsed = self::parse_readme( $readme_path );

		foreach ( $parsed['sections'] as $key => $body ) {
			if ( in_array( $key, $reg['omit_sections'], true ) ) {
				continue;
			}
			$res->sections[ $key ] = wp_kses_post( $body );
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$data = get_plugin_data( $plugin_file, false, false );

		if ( empty( $res->name ) ) {
			$res->name = $data['Name'];
		}
		if ( empty( $res->slug ) ) {
			$res->slug = $args->slug;
		}
		if ( empty( $res->version ) ) {
			$res->version = $data['Version'];
		}
		if ( empty( $res->author ) ) {
			$res->author = ! empty( $data['AuthorURI'] )
				? '<a href="' . esc_url( $data['AuthorURI'] ) . '">' . esc_html( $data['Author'] ) . '</a>'
				: esc_html( $data['Author'] );
		}
		if ( empty( $res->homepage ) && ! empty( $data['PluginURI'] ) ) {
			$res->homepage = $data['PluginURI'];
		}
		// Always trust the bundled readme.txt over Appsero's cached values for
		// these compatibility fields — readme ships with the plugin, so it's
		// the canonical truth for what this build was tested against. Appsero's
		// values can lag behind a version bump or get stuck on stale data.
		if ( ! empty( $parsed['headers']['Requires at least'] ) ) {
			$res->requires = $parsed['headers']['Requires at least'];
		}
		if ( ! empty( $parsed['headers']['Tested up to'] ) ) {
			$res->tested = $parsed['headers']['Tested up to'];
		}
		if ( ! empty( $parsed['headers']['Requires PHP'] ) ) {
			$res->requires_php = $parsed['headers']['Requires PHP'];
		}
		if ( empty( $res->last_updated ) ) {
			$mtime = filemtime( $readme_path );
			if ( false !== $mtime ) {
				$res->last_updated = gmdate( 'Y-m-d', $mtime );
			}
		}

		self::populate_banners_and_icons( $res, $reg, $plugin_file );

		$dev_html  = '<h3>' . esc_html( $data['Name'] ) . '</h3>';
		$dev_html .= '<p><strong>' . esc_html__( 'Author', 'tracksies' ) . ':</strong> ' . esc_html( $data['Author'] ) . '</p>';
		if ( ! empty( $data['AuthorURI'] ) ) {
			$dev_html .= '<p><strong>' . esc_html__( 'Website', 'tracksies' ) . ':</strong> <a href="' . esc_url( $data['AuthorURI'] ) . '" target="_blank" rel="noopener">' . esc_html( $data['AuthorURI'] ) . '</a></p>';
		}
		if ( ! empty( $data['PluginURI'] ) && $data['PluginURI'] !== $data['AuthorURI'] ) {
			$dev_html .= '<p><strong>' . esc_html__( 'Plugin page', 'tracksies' ) . ':</strong> <a href="' . esc_url( $data['PluginURI'] ) . '" target="_blank" rel="noopener">' . esc_html( $data['PluginURI'] ) . '</a></p>';
		}
		if ( ! empty( $reg['support_url'] ) ) {
			$dev_html .= '<p><strong>' . esc_html__( 'Support', 'tracksies' ) . ':</strong> <a href="' . esc_url( $reg['support_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $reg['support_url'] ) . '</a></p>';
		}
		$dev_html .= '<p><strong>' . esc_html__( 'Version', 'tracksies' ) . ':</strong> ' . esc_html( $data['Version'] ) . '</p>';

		$res->sections['developer'] = wp_kses_post( $dev_html );

		if ( ! empty( $reg['upsells'] ) ) {
			$res->sections['tracksies_family'] = wp_kses_post( self::build_family_tab( $reg['upsells'] ) );
		}

		return $res;
	}

	/**
	 * Populate $res->banners and $res->icons when Appsero's response doesn't.
	 *
	 * Resolution order for each image: explicit opt URL → bundled asset file at
	 * the conventional path → leave alone (Appsero's value, if present, wins).
	 *
	 * Conventional bundled paths:
	 *   <plugin>/assets/banner-772x250.png
	 *   <plugin>/assets/banner-1544x500.png
	 *   <plugin>/assets/icon-128x128.png
	 *   <plugin>/assets/icon-256x256.png
	 *
	 * Also accepts .jpg variants. Doesn't overwrite banner URLs that Appsero
	 * already provided, so a working Appsero response trumps the local fallback.
	 *
	 * @param object $res          plugins_api response object to mutate.
	 * @param array  $reg          Registered plugin config.
	 * @param string $plugin_file  Path to the plugin's main file.
	 * @return void
	 */
	private static function populate_banners_and_icons( $res, $reg, $plugin_file ) {
		$plugin_dir = dirname( $plugin_file ) . '/';
		$plugin_url = plugins_url( '', $plugin_file ) . '/';

		if ( empty( $res->banners ) || ! is_array( $res->banners ) ) {
			$res->banners = array();
		}
		if ( empty( $res->icons ) || ! is_array( $res->icons ) ) {
			$res->icons = array();
		}

		$banner_map = array(
			'low'  => array( 'opt' => 'banner_low',  'sizes' => array( 'banner-772x250' ) ),
			'high' => array( 'opt' => 'banner_high', 'sizes' => array( 'banner-1544x500' ) ),
		);
		foreach ( $banner_map as $key => $spec ) {
			if ( ! empty( $res->banners[ $key ] ) ) {
				continue;
			}
			if ( ! empty( $reg[ $spec['opt'] ] ) ) {
				$res->banners[ $key ] = esc_url_raw( $reg[ $spec['opt'] ] );
				continue;
			}
			$resolved = self::find_asset( $plugin_dir, $plugin_url, $spec['sizes'] );
			if ( $resolved ) {
				$res->banners[ $key ] = $resolved;
			}
		}

		$icon_map = array(
			'1x' => array( 'opt' => 'icon_1x', 'sizes' => array( 'icon-128x128' ) ),
			'2x' => array( 'opt' => 'icon_2x', 'sizes' => array( 'icon-256x256' ) ),
		);
		foreach ( $icon_map as $key => $spec ) {
			if ( ! empty( $res->icons[ $key ] ) ) {
				continue;
			}
			if ( ! empty( $reg[ $spec['opt'] ] ) ) {
				$res->icons[ $key ] = esc_url_raw( $reg[ $spec['opt'] ] );
				continue;
			}
			$resolved = self::find_asset( $plugin_dir, $plugin_url, $spec['sizes'] );
			if ( $resolved ) {
				$res->icons[ $key ] = $resolved;
			}
		}
	}

	/**
	 * Look for a bundled banner/icon file at the conventional path.
	 *
	 * @param string $dir       Plugin directory path with trailing slash.
	 * @param string $url       Plugin URL with trailing slash.
	 * @param array  $basenames Candidate file basenames without extension.
	 * @return string|null  URL of the first existing file, or null.
	 */
	private static function find_asset( $dir, $url, $basenames ) {
		foreach ( $basenames as $basename ) {
			foreach ( array( 'png', 'jpg', 'jpeg' ) as $ext ) {
				$rel = 'assets/' . $basename . '.' . $ext;
				if ( file_exists( $dir . $rel ) ) {
					return $url . $rel;
				}
			}
		}
		return null;
	}

	/**
	 * Build the "Tracksies Family" cross-sell tab from a list of upsell entries.
	 *
	 * @param array $upsells  Each entry: array('name', 'tagline', 'description', 'url', 'cta').
	 * @return string  HTML for the tab body.
	 */
	private static function build_family_tab( $upsells ) {
		$html = '<p>' . esc_html__( 'The rest of the Tracksies family — pick the pieces you need.', 'tracksies' ) . '</p>';

		foreach ( $upsells as $u ) {
			if ( empty( $u['name'] ) ) {
				continue;
			}
			$html .= '<div style="padding:16px;border:1px solid #ddd;border-radius:4px;margin-bottom:12px;">';
			$html .= '<h4 style="margin:0 0 8px;">' . esc_html( $u['name'] ) . '</h4>';
			if ( ! empty( $u['tagline'] ) ) {
				$html .= '<p style="margin:0 0 8px;"><em>' . esc_html( $u['tagline'] ) . '</em></p>';
			}
			if ( ! empty( $u['description'] ) ) {
				$html .= '<p>' . esc_html( $u['description'] ) . '</p>';
			}
			if ( ! empty( $u['url'] ) ) {
				$cta   = ! empty( $u['cta'] ) ? $u['cta'] : __( 'Learn more', 'tracksies' );
				$html .= '<p style="margin-bottom:0;"><a href="' . esc_url( $u['url'] ) . '" target="_blank" rel="noopener" class="button">' . esc_html( $cta ) . '</a></p>';
			}
			$html .= '</div>';
		}

		return $html;
	}

	/**
	 * Parse a WordPress.org-format readme.txt into headers + sections.
	 *
	 * @param string $path  Absolute path to readme.txt.
	 * @return array{headers:array<string,string>, sections:array<string,string>}
	 */
	private static function parse_readme( $path ) {
		$content = file_get_contents( $path );
		if ( false === $content ) {
			return array(
				'headers'  => array(),
				'sections' => array(),
			);
		}

		$content = str_replace( "\r\n", "\n", $content );

		$header_end = strpos( $content, "\n==" );
		if ( false === $header_end ) {
			return array(
				'headers'  => array(),
				'sections' => array(),
			);
		}

		$header_block = substr( $content, 0, $header_end );
		$body         = substr( $content, $header_end + 1 );

		$headers = array();
		foreach ( explode( "\n", $header_block ) as $line ) {
			if ( preg_match( '/^([A-Za-z][A-Za-z0-9 ]+):\s*(.+)$/', $line, $m ) ) {
				$headers[ trim( $m[1] ) ] = trim( $m[2] );
			}
		}

		$sections = array();
		// \z = absolute end of input. Using $ here would terminate at end-of-LINE
		// in multiline mode, truncating each section body to its first line.
		if ( preg_match_all( '/^==\s*([^=]+?)\s*==\s*\n(.*?)(?=\n==\s|\z)/sm', $body, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$title          = trim( $m[1] );
				$section_body   = trim( $m[2] );
				$key            = self::title_to_section_key( $title );
				$sections[ $key ] = self::readme_body_to_html( $section_body );
			}
		}

		return array(
			'headers'  => $headers,
			'sections' => $sections,
		);
	}

	/**
	 * Map a readme section title to the canonical key the WP modal expects.
	 *
	 * @param string $title  e.g. "Frequently Asked Questions".
	 * @return string  Slug used as section key, e.g. "faq".
	 */
	private static function title_to_section_key( $title ) {
		$lower = strtolower( $title );
		$map   = array(
			'description'                => 'description',
			'installation'               => 'installation',
			'frequently asked questions' => 'faq',
			'faq'                        => 'faq',
			'changelog'                  => 'changelog',
			'screenshots'                => 'screenshots',
			'upgrade notice'             => 'upgrade_notice',
			'privacy policy'             => 'privacy_policy',
			'other notes'                => 'other_notes',
		);
		if ( isset( $map[ $lower ] ) ) {
			return $map[ $lower ];
		}
		return sanitize_title( $title );
	}

	/**
	 * Convert a readme section body (markdown-ish) to safe HTML for the modal.
	 *
	 * Supports: = headings =, * bullet lists, **bold**, `inline code`, blank-line
	 * paragraph breaks. Anything more complex is rendered verbatim.
	 *
	 * @param string $body  Raw section text from readme.txt.
	 * @return string  HTML.
	 */
	private static function readme_body_to_html( $body ) {
		$body = preg_replace( '/^=\s*(.+?)\s*=$/m', "<h4>$1</h4>", $body );
		$body = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $body );
		$body = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $body );

		$lines     = explode( "\n", $body );
		$html      = '';
		$in_list   = false;
		$paragraph = '';

		$flush_paragraph = function () use ( &$paragraph, &$html ) {
			if ( '' !== trim( $paragraph ) ) {
				$html     .= '<p>' . trim( $paragraph ) . "</p>\n";
				$paragraph = '';
			}
		};

		foreach ( $lines as $line ) {
			$trimmed = ltrim( $line );

			if ( preg_match( '/^\*\s+(.+)/', $trimmed, $m ) ) {
				$flush_paragraph();
				if ( ! $in_list ) {
					$html   .= "<ul>\n";
					$in_list = true;
				}
				$html .= '<li>' . $m[1] . "</li>\n";
				continue;
			}

			if ( 0 === strpos( $trimmed, '<h4>' ) ) {
				$flush_paragraph();
				if ( $in_list ) {
					$html   .= "</ul>\n";
					$in_list = false;
				}
				$html .= $trimmed . "\n";
				continue;
			}

			if ( '' === $trimmed ) {
				$flush_paragraph();
				if ( $in_list ) {
					$html   .= "</ul>\n";
					$in_list = false;
				}
				continue;
			}

			if ( $in_list ) {
				$html   .= "</ul>\n";
				$in_list = false;
			}
			$paragraph .= ( '' !== $paragraph ? ' ' : '' ) . $trimmed;
		}

		$flush_paragraph();
		if ( $in_list ) {
			$html .= "</ul>\n";
		}

		return $html;
	}
}
