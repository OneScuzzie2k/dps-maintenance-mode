<?php
/**
 * Standalone branded maintenance screen.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Frontend;

use DPS\MaintenanceMode\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Default_Page {

	public static function customer_logo_url( array $settings ): string {
		$logo_ids = array(
			isset( $settings['customer_logo_id'] ) ? (int) $settings['customer_logo_id'] : 0,
			(int) get_theme_mod( 'custom_logo', 0 ),
		);
		foreach ( $logo_ids as $logo_id ) {
			if ( $logo_id > 0 && wp_attachment_is_image( $logo_id ) ) {
				$url = wp_get_attachment_image_url( $logo_id, 'medium' );
				if ( is_string( $url ) && '' !== $url ) {
					return $url;
				}
			}
		}
		return (string) get_site_icon_url( 512 );
	}

	/**
	 * Render without theme hooks so the original page's content/styles cannot leak.
	 */
	public static function render(): void {
		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$logo_url  = self::customer_logo_url( Settings::get_settings() );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( sprintf( __( '%s — Website maintenance', 'dps-maintenance-mode' ), $site_name ) ); ?></title>
			<link rel="stylesheet" href="<?php echo esc_url( DPSMM_PLUGIN_URL . 'assets/maintenance.css?ver=' . rawurlencode( DPSMM_VERSION ) ); ?>">
		</head>
		<body class="dpsmm-page">
			<main class="dpsmm-card" aria-labelledby="dpsmm-heading">
				<div class="dpsmm-brands">
					<div class="dpsmm-customer">
						<?php if ( '' !== $logo_url ) : ?>
							<img class="dpsmm-customer-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>">
						<?php else : ?>
							<span class="dpsmm-site-name"><?php echo esc_html( $site_name ); ?></span>
						<?php endif; ?>
					</div>
					<div class="dpsmm-provider">
						<span class="dpsmm-provider-label"><?php esc_html_e( 'Website care by', 'dps-maintenance-mode' ); ?></span>
						<img class="dpsmm-provider-logo" src="<?php echo esc_url( DPSMM_PLUGIN_URL . 'assets/dp-solutions-logo.png' ); ?>" alt="DP-Solutions" width="768" height="273">
						<a class="dpsmm-provider-link" href="<?php echo esc_url( 'https://dp-solutions.co.uk' ); ?>">dp-solutions.co.uk</a>
					</div>
				</div>
				<div class="dpsmm-message">
					<div class="dpsmm-illustration" aria-hidden="true">
						<svg viewBox="0 0 72 72" width="72" height="72" fill="none" xmlns="http://www.w3.org/2000/svg">
							<rect x="12" y="15" width="48" height="34" rx="5" stroke="currentColor" stroke-width="2.5"/>
							<path d="M7 56h58M29 49l-2 7m16-7 2 7M29 28l-6 5 6 5m14-10 6 5-6 5m-5-13-4 16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>
					<p class="dpsmm-status"><span aria-hidden="true"></span><?php esc_html_e( 'A little maintenance, a better website', 'dps-maintenance-mode' ); ?></p>
					<h1 id="dpsmm-heading"><?php esc_html_e( 'We’ll be back shortly.', 'dps-maintenance-mode' ); ?></h1>
					<p class="dpsmm-copy"><?php esc_html_e( 'The geeks at DP-Solutions are currently updating this website.', 'dps-maintenance-mode' ); ?></p>
					<p class="dpsmm-thanks"><?php esc_html_e( 'Thanks for your patience while we make a few improvements.', 'dps-maintenance-mode' ); ?></p>
				</div>
			</main>
		</body>
		</html>
		<?php
	}
}
