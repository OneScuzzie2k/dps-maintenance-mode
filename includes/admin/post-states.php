<?php
/**
 * Adds custom post state labels.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Admin;

use DPS\MaintenanceMode\Core\Settings;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_States {

	public static function register(): void {
		add_filter( 'display_post_states', array( __CLASS__, 'display_post_state' ), 10, 2 );
	}

	/**
	 * Mark the configured maintenance page in the admin list table.
	 */
	public static function display_post_state( array $states, WP_Post $post ): array {
		if ( 'page' !== $post->post_type ) {
			return $states;
		}

		$settings = Settings::get_settings();
		$page_id  = isset( $settings['page_id'] ) ? (int) $settings['page_id'] : 0;

		if ( $page_id > 0 && (int) $post->ID === $page_id ) {
			$states['dpsmm_maintenance'] = __( 'Maintenance Page', 'dps-maintenance-mode' );
		}

		return $states;
	}
}
