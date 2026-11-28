<?php
/**
 * Plugin Name: DPS Maintenance Mode
 * Description: Maintenance mode with page selection, exceptions, REST + WP-CLI toggles, and smart bot/proxy handling.
 * Author:      DPS
 * Version:     1.3.4
 * Plugin URI:  https://github.com/OneScuzzie2k/dps-maintenance-mode
 * Update URI:  https://github.com/OneScuzzie2k/dps-maintenance-mode
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Text Domain: dps-maintenance-mode
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPSMM_VERSION', '1.3.4' );
define( 'DPSMM_PLUGIN_FILE', __FILE__ );
define( 'DPSMM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'DPSMM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DPSMM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require DPSMM_PLUGIN_DIR . 'includes/bootstrap.php';

\DPS\MaintenanceMode\Plugin::instance();

register_activation_hook( __FILE__, array( '\DPS\MaintenanceMode\Plugin', 'activate' ) );
