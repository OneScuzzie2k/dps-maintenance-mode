<?php
/**
 * Updates from published GitHub releases with an installable release asset.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Updates {
	public const METADATA_URL = 'https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/latest/download/dps-maintenance-mode.json';

	public static function register(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'boot' ) );
	}

	public static function boot(): void {
		require_once DPSMM_PLUGIN_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
		\YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
			self::METADATA_URL,
			DPSMM_PLUGIN_FILE,
			'dps-maintenance-mode',
			12,
			'dpsmm_update_state'
		);
		add_filter( 'puc_request_info_result-dps-maintenance-mode', array( __CLASS__, 'validate_release_info' ) );
		// Static metadata needs no site/version query arguments and can be CDN cached.
		add_filter( 'puc_request_info_query_args-dps-maintenance-mode', '__return_empty_array' );
	}

	/**
	 * Accept only stable versioned ZIPs from this repository's published releases.
	 */
	public static function validate_release_info( $info ) {
		if ( null === $info ) {
			return null;
		}
		if ( is_object( $info ) && isset( $info->version, $info->download_url ) && is_string( $info->version ) && is_string( $info->download_url ) && 1 === preg_match( '/^[0-9]+\.[0-9]+\.[0-9]+$/D', $info->version ) ) {
			$expected = 'https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/download/v' . $info->version . '/DPS-Maintenance-Mode-' . $info->version . '.zip';
			if ( $expected === $info->download_url ) {
				return $info;
			}
		}
		do_action( 'puc_api_error', new \WP_Error( 'dpsmm_invalid_release_metadata', __( 'Update information failed validation. No update package was accepted.', 'dps-maintenance-mode' ) ), null, self::METADATA_URL, 'dps-maintenance-mode' );
		return null;
	}
}
