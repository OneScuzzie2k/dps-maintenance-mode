<?php
/**
 * Remove per-site plugin settings and DNS verification caches on uninstall.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function uninstall_site(): void {
	global $wpdb;

	delete_option( 'dpsmm_settings' );
	delete_transient( 'dpsmm_dns_selftest' );
	delete_transient( 'dpsmm_bot_dns_budget' );
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_dpsmm_bot_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_dpsmm_bot_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$offset = 0;
	do {
		$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $offset ) );
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			try {
				uninstall_site();
			} finally {
				restore_current_blog();
			}
		}
		$offset += count( $site_ids );
	} while ( 100 === count( $site_ids ) );
} else {
	uninstall_site();
}

delete_site_option( 'dpsmm_update_state' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-dps-maintenance-mode' );
