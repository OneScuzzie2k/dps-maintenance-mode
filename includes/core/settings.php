<?php
/**
 * Settings + core helpers.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {

	/**
	 * Cached settings array.
	 *
	 * @var array|null
	 */
	private static $settings_cache = null;

	public static function register(): void {
		add_action( 'add_option_' . self::option_key(), array( __CLASS__, 'clear_settings_cache' ), 10, 2 );
		add_action( 'update_option_' . self::option_key(), array( __CLASS__, 'clear_settings_cache' ), 10, 2 );
		add_action( 'delete_option_' . self::option_key(), array( __CLASS__, 'clear_settings_cache' ) );
	}

	public static function option_key(): string {
		return 'dpsmm_settings';
	}

	public static function defaults(): array {
		return array(
			'enabled'          => false,
			'block_public_rest' => true,
			'page_id'          => 0,
			'customer_logo_id' => 0,
			'allow_bots'       => true,
			'allow_bots_unverified' => false,
			'allowed_roles'    => array(),
			'exceptions_paths' => '',
			'exceptions_ips'   => '',
			'trusted_proxies'  => '',
			'trusted_headers'  => array(),
			'retry_after'      => 3600,
		);
	}

	public static function activate(): void {
		$current = get_option( self::option_key(), array() );
		update_option( self::option_key(), array_merge( self::defaults(), is_array( $current ) ? $current : array() ) );
		self::clear_settings_cache();
	}

	public static function clear_settings_cache(): void {
		self::$settings_cache = null;
	}

	public static function get_settings(): array {
		if ( is_array( self::$settings_cache ) ) {
			return self::$settings_cache;
		}

		$saved = get_option( self::option_key(), array() );
		$saved = is_array( $saved ) ? $saved : array();

		self::$settings_cache = array_merge( self::defaults(), $saved );

		return self::$settings_cache;
	}

	public static function set_maintenance_enabled( bool $enabled ): bool {
		$settings            = self::get_settings();
		$settings['enabled'] = $enabled;
		update_option( self::option_key(), $settings );
		self::clear_settings_cache();

		return (bool) $settings['enabled'];
	}

	public static function toggle_maintenance( ?bool $force = null ): bool {
		$settings = self::get_settings();
		$current  = ! empty( $settings['enabled'] );

		if ( null === $force ) {
			return self::set_maintenance_enabled( ! $current );
		}

		return self::set_maintenance_enabled( $force );
	}

	public static function trusted_header_choices(): array {
		return array(
			'HTTP_CF_CONNECTING_IP' => __( 'Trust Cloudflare “CF-Connecting-IP”', 'dps-maintenance-mode' ),
			'HTTP_X_REAL_IP'        => __( 'Trust “X-Real-IP”', 'dps-maintenance-mode' ),
		);
	}

	public static function all_roles(): array {
		if ( ! function_exists( 'wp_roles' ) ) {
			return array();
		}

		$wp_roles = wp_roles();
		$roles    = array();

		foreach ( $wp_roles->roles as $key => $data ) {
			$roles[ $key ] = isset( $data['name'] ) ? $data['name'] : $key;
		}

		asort( $roles );

		return $roles;
	}

	public static function sanitise_settings( $raw ): array {
		$out = self::defaults();
		$raw = is_array( $raw ) ? $raw : array();

		$out['enabled']               = ! empty( $raw['enabled'] );
		$out['block_public_rest']     = ! empty( $raw['block_public_rest'] );
		$out['allow_bots']            = ! empty( $raw['allow_bots'] );
		$out['allow_bots_unverified'] = false;
		$out['page_id']               = isset( $raw['page_id'] ) ? max( 0, (int) $raw['page_id'] ) : 0;
		$logo_id = isset( $raw['customer_logo_id'] ) && is_scalar( $raw['customer_logo_id'] ) ? max( 0, (int) $raw['customer_logo_id'] ) : 0;
		if ( $logo_id > 0 && ! wp_attachment_is_image( $logo_id ) ) {
			add_settings_error( self::option_key(), 'dpsmm_invalid_logo', __( 'Please choose an image from the Media Library for the customer logo.', 'dps-maintenance-mode' ) );
			$logo_id = 0;
		}
		$out['customer_logo_id'] = $logo_id;

		$roles_in = isset( $raw['allowed_roles'] ) && is_array( $raw['allowed_roles'] ) ? $raw['allowed_roles'] : array();
		$roles_in = array_map( 'sanitize_key', $roles_in );
		$out['allowed_roles'] = array_values( array_intersect( array_keys( self::all_roles() ), $roles_in ) );

		$paths_input = isset( $raw['exceptions_paths'] ) ? (string) $raw['exceptions_paths'] : '';
		$path_rules  = array();

		foreach ( Helpers::split_lines( $paths_input ) as $line ) {
			if ( '' === $line ) {
				continue;
			}

			if ( '^' === $line[0] ) {
				if ( false !== strpos( $line, '#' ) || ! Helpers::is_valid_regex( '#' . $line . '#u' ) ) {
					add_settings_error( self::option_key(), 'dpsmm_invalid_regex', __( 'An invalid exception regex was removed. Do not use the # delimiter.', 'dps-maintenance-mode' ) );
					continue;
				}
				$path_rules[] = $line;
				continue;
			}

			$normalized = Helpers::normalize_path_rule( $line );
			if ( in_array( $normalized, array( '/', '/*' ), true ) ) {
				add_settings_error( self::option_key(), 'dpsmm_root_exception', __( 'The / and /* exception paths are not allowed because they expose the whole site.', 'dps-maintenance-mode' ) );
				continue;
			}
			if ( '' !== $normalized ) {
				$path_rules[] = $normalized;
			}
		}

		$out['exceptions_paths'] = implode( "\n", $path_rules );
		$out['exceptions_ips']   = implode(
			"\n",
			Helpers::collect_ip_rules( isset( $raw['exceptions_ips'] ) ? (string) $raw['exceptions_ips'] : '' )
		);
		$out['trusted_proxies'] = implode(
			"\n",
			Helpers::collect_ip_rules( isset( $raw['trusted_proxies'] ) ? (string) $raw['trusted_proxies'] : '' )
		);

		$available_headers = self::trusted_header_choices();
		$selected_headers  = isset( $raw['trusted_headers'] ) && is_array( $raw['trusted_headers'] ) ? $raw['trusted_headers'] : array();
		$selected_headers  = array_map(
			static function ( $header ) {
				$header = is_string( $header ) ? $header : '';
				return strtoupper( preg_replace( '/[^A-Z0-9_]/', '', $header ) );
			},
			$selected_headers
		);
		$out['trusted_headers'] = array_values( array_intersect( array_keys( $available_headers ), $selected_headers ) );

		$retry              = isset( $raw['retry_after'] ) ? (int) $raw['retry_after'] : 3600;
		$out['retry_after'] = max( 60, $retry );

		return $out;
	}
}
