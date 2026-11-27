<?php
/**
 * WP-CLI command registration.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Cli;

use DPS\MaintenanceMode\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Command {

	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'dps-maintenance-mode', __CLASS__ );
		}
	}

	/**
	 * Show maintenance status.
	 */
	public function status( $args, $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$settings = Settings::get_settings();
		if ( ! empty( $settings['enabled'] ) ) {
			\WP_CLI::success( 'Maintenance mode is currently ENABLED.' );
		} else {
			\WP_CLI::success( 'Maintenance mode is currently DISABLED.' );
		}
	}

	/**
	 * Toggle or set explicit maintenance state.
	 */
	public function toggle( $args, $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$state_arg = $args[0] ?? null;
		$force     = null;

		if ( null !== $state_arg ) {
			$state_arg = strtolower( (string) $state_arg );
			if ( in_array( $state_arg, array( 'on', 'enable', 'enabled', '1', 'true' ), true ) ) {
				$force = true;
			} elseif ( in_array( $state_arg, array( 'off', 'disable', 'disabled', '0', 'false' ), true ) ) {
				$force = false;
			} else {
				\WP_CLI::error( 'Invalid state. Use "on" or "off".' );
				return;
			}
		}

		$new_state = Settings::toggle_maintenance( $force );

		if ( $new_state ) {
			\WP_CLI::success( 'Maintenance mode is now ENABLED.' );
		} else {
			\WP_CLI::success( 'Maintenance mode is now DISABLED.' );
		}
	}
}
