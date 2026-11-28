<?php
/**
 * Bootstrap loader for DPS Maintenance Mode.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dpsmm_includes = array(
	'core/helpers.php',
	'core/settings.php',
	'core/updates.php',
	'admin/settings-page.php',
	'admin/notices.php',
	'admin/post-states.php',
	'frontend/default-page.php',
	'frontend/enforce.php',
	'frontend/sitemaps.php',
	'rest/toggle-route.php',
	'cli/commands.php',
	'class-plugin.php',
);

foreach ( $dpsmm_includes as $dpsmm_relative ) {
	$dpsmm_path = DPSMM_PLUGIN_DIR . 'includes/' . $dpsmm_relative;
	if ( file_exists( $dpsmm_path ) ) {
		require_once $dpsmm_path;
	}
}
