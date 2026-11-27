<?php
/**
 * REST API toggle route.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Rest;

use DPS\MaintenanceMode\Core\Settings;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Toggle_Route {

	public static function register(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
	}

	public static function register_rest_routes(): void {
		if ( ! class_exists( 'WP_REST_Server' ) ) {
			return;
		}

		register_rest_route(
			'dps-maintenance-mode/v1',
			'/toggle',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_toggle' ),
				'permission_callback' => array( __CLASS__, 'rest_can_toggle' ),
				'args'                => array(
					'enabled' => array(
						'type'     => 'boolean',
						'sanitize_callback' => 'rest_sanitize_boolean',
						'required' => false,
					),
				),
			)
		);
	}

	public static function rest_can_toggle( WP_REST_Request $request ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return current_user_can( 'manage_options' );
	}

	public static function rest_toggle( WP_REST_Request $request ) {
		$param   = $request->get_param( 'enabled' );
		$enabled = null;

		if ( null !== $param ) {
			$enabled = (bool) $param;
		}

		$new_state = Settings::toggle_maintenance( $enabled );

		return rest_ensure_response(
			array(
				'enabled' => $new_state,
			)
		);
	}
}
