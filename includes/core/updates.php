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
	public static function register(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'boot' ) );
	}

	public static function boot(): void {
		require_once DPSMM_PLUGIN_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
		$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
			'https://github.com/OneScuzzie2k/dps-maintenance-mode/',
			DPSMM_PLUGIN_FILE,
			'dps-maintenance-mode',
			12,
			'dpsmm_update_state'
		);
		$checker->getVcsApi()->enableReleaseAssets(
			'/^DPS-Maintenance-Mode-[0-9]+\.[0-9]+\.[0-9]+\.zip$/',
			\YahnisElsts\PluginUpdateChecker\v6p0\Vcs\Api::REQUIRE_RELEASE_ASSETS
		);
		add_filter( 'puc_vcs_update_detection_strategies-dps-maintenance-mode', array( __CLASS__, 'release_only_strategies' ) );
	}

	public static function release_only_strategies( array $strategies ): array {
		return isset( $strategies['latest_release'] ) ? array( 'latest_release' => $strategies['latest_release'] ) : array();
	}
}
