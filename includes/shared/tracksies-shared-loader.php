<?php
/**
 * Tracksies Shared Class Loader.
 *
 * Version-aware deferred loading for shared classes.
 * Each plugin registers its bundled version, and the loader picks
 * the highest version of each class to load at plugins_loaded priority 4.
 *
 * Same pattern as WooCommerce's Action Scheduler.
 *
 * @package Tracksies
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Global registry — survives across plugin files.
global $tracksies_shared_registry;
if ( ! isset( $tracksies_shared_registry ) ) {
	$tracksies_shared_registry = array();
}

if ( ! function_exists( 'tracksies_register_shared' ) ) {
	/**
	 * Register a bundled shared class file with its version.
	 *
	 * Only the highest version of each class key will be loaded.
	 *
	 * @param string $class_key  Identifier for the shared class (e.g. 'brand-hub').
	 * @param string $version    Semantic version of this copy (e.g. '1.5.0').
	 * @param string $file_path  Absolute path to the PHP file.
	 */
	function tracksies_register_shared( $class_key, $version, $file_path ) {
		global $tracksies_shared_registry;
		// Only register if this is a newer version than what's already registered.
		if ( ! isset( $tracksies_shared_registry[ $class_key ] )
			|| version_compare( $version, $tracksies_shared_registry[ $class_key ]['version'], '>' )
		) {
			$tracksies_shared_registry[ $class_key ] = array(
				'version' => $version,
				'file'    => $file_path,
			);
		}
	}
}

if ( ! function_exists( 'tracksies_load_shared' ) ) {
	/**
	 * Load all registered shared classes (highest version of each wins).
	 *
	 * Hooked to plugins_loaded at priority 4, before any plugin uses shared
	 * classes at priority 5+.
	 */
	function tracksies_load_shared() {
		global $tracksies_shared_registry;
		if ( empty( $tracksies_shared_registry ) ) {
			return;
		}
		foreach ( $tracksies_shared_registry as $class_key => $info ) {
			if ( file_exists( $info['file'] ) ) {
				require_once $info['file'];
			}
		}
	}
}

// Hook the loader at priority 4 (before plugins use shared classes at 5+).
// Only add once — multiple plugins include this file, but only the first registers the hook.
if ( ! has_action( 'plugins_loaded', 'tracksies_load_shared' ) ) {
	add_action( 'plugins_loaded', 'tracksies_load_shared', 4 );
}
