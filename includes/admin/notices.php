<?php
/**
 * Admin notices.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Admin;

use DPS\MaintenanceMode\Core\Helpers;
use DPS\MaintenanceMode\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Notices {

	public static function register(): void {
		add_action( 'admin_notices', array( __CLASS__, 'status_notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'status_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'bot_dns_notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'bot_dns_notice' ) );
	}

	public static function status_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Settings::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$url     = admin_url( 'options-general.php?page=dps-maintenance-mode' );
		$message = sprintf(
		/* translators: %s: settings URL. */
			__( 'DPS Maintenance Mode is active. Please don’t forget to <a href="%s">deactivate</a> as soon as you are done.', 'dps-maintenance-mode' ),
			esc_url( $url )
		);
		?>
		<div class="notice notice-error" style="border-left-color:#d63638;">
			<p><?php echo wp_kses_post( $message ); ?></p>
		</div>
		<?php
	}

	public static function bot_dns_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Settings::get_settings();
		if ( empty( $settings['allow_bots'] ) ) {
			return;
		}

		$current_screen        = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_settings    = $current_screen && isset( $current_screen->id ) && 'settings_page_dps-maintenance-mode' === $current_screen->id;

		if ( empty( $settings['enabled'] ) && ! $is_settings ) {
			return;
		}

		$diagnostic = Helpers::dns_self_test_result();
		if ( ! empty( $diagnostic['ok'] ) ) {
			return;
		}

		$message = isset( $diagnostic['message'] ) && '' !== $diagnostic['message']
			? $diagnostic['message']
			: __( 'DNS lookups are failing, so verified bots cannot bypass maintenance mode.', 'dps-maintenance-mode' );

		$url = admin_url( 'options-general.php?page=dps-maintenance-mode' );

		$body = sprintf(
		/* translators: %1$s: DNS failure message. %2$s: settings page URL. */
			__( 'Allow Search Bots is enabled, but DNS checks are failing (%1$s). Search engines will continue to see the maintenance page until DNS lookups work again. Please contact your host or adjust the <a href="%2$s">maintenance settings</a>.', 'dps-maintenance-mode' ),
			esc_html( $message ),
			esc_url( $url )
		);
		?>
		<div class="notice notice-warning">
			<p><?php echo wp_kses_post( $body ); ?></p>
		</div>
		<?php
	}
}
