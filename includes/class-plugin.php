<?php
/**
 * Main plugin bootstrap class.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode;

use DPS\MaintenanceMode\Admin\Notices;
use DPS\MaintenanceMode\Admin\Post_States;
use DPS\MaintenanceMode\Admin\Settings_Page;
use DPS\MaintenanceMode\Cli\Command as Cli_Command;
use DPS\MaintenanceMode\Core\Settings;
use DPS\MaintenanceMode\Core\Updates;
use DPS\MaintenanceMode\Frontend\Enforcer;
use DPS\MaintenanceMode\Frontend\Sitemaps;
use DPS\MaintenanceMode\Rest\Toggle_Route;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Boot the plugin.
	 */
	private function __construct() {
		$this->register_hooks();
	}

	/**
	 * Access the singleton.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		Settings::activate();
	}

	/**
	 * Register hooks for every component.
	 */
	private function register_hooks(): void {
		Settings::register();
		Updates::register();
		Settings_Page::register();
		Notices::register();
		Post_States::register();
		Enforcer::register();
		Sitemaps::register();
		Toggle_Route::register();
		Cli_Command::register();
	}
}
