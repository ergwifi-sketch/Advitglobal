<?php
/**
 * Removes obsolete inactive copies of Advit Core after an upgrade.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Advit_Plugin_Cleanup {
	/**
	 * Remove inactive legacy plugin copies owned by ADVIT Global Education.
	 *
	 * @return void
	 */
	public static function cleanup(): void {
		if ( ! is_admin() || ! current_user_can( 'delete_plugins' ) ) {
			return;
		}

		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'delete_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'delete_plugins' ) ) {
			return;
		}

		$active_plugins = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$legacy_plugins = self::find_legacy_copies(
			get_plugins(),
			$active_plugins,
			defined( 'ADVIT_EMS_VERSION' ) ? ADVIT_EMS_VERSION : '0'
		);
		if ( empty( $legacy_plugins ) ) {
			return;
		}

		$result = delete_plugins( $legacy_plugins );
		if ( is_wp_error( $result ) ) {
			error_log( 'Advit Core could not remove obsolete plugin copies: ' . $result->get_error_message() );
		}
	}

	/**
	 * Select only old, inactive Advit Core plugin files.
	 *
	 * @param array<string, array<string, string>> $plugins Installed plugin headers keyed by plugin file.
	 * @param string[]                              $active_plugins Active plugin file paths.
	 * @param string                                $current_version Current Advit Core version.
	 * @return string[]
	 */
	public static function find_legacy_copies( array $plugins, array $active_plugins, string $current_version ): array {
		$legacy_names = array( 'advit core', 'advit education management' );
		$active_plugins = array_fill_keys( $active_plugins, true );
		$legacy_plugins = array();

		foreach ( $plugins as $plugin_file => $headers ) {
			$name = strtolower( trim( wp_strip_all_tags( (string) ( $headers['Name'] ?? '' ) ) ) );
			$author = wp_strip_all_tags( (string) ( $headers['Author'] ?? '' ) );
			$version = trim( (string) ( $headers['Version'] ?? '' ) );

			if (
				isset( $active_plugins[ $plugin_file ] )
				|| ! in_array( $name, $legacy_names, true )
				|| false === stripos( $author, 'ADVIT Global Education' )
				|| '' === $version
				|| ! version_compare( $version, $current_version, '<' )
			) {
				continue;
			}

			$legacy_plugins[] = $plugin_file;
		}

		return $legacy_plugins;
	}
}
