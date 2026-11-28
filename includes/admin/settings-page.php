<?php
/**
 * Settings page + fields.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Admin;

use DPS\MaintenanceMode\Core\Helpers;
use DPS\MaintenanceMode\Core\Settings;
use DPS\MaintenanceMode\Frontend\Default_Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings_Page {

	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . DPSMM_PLUGIN_BASENAME, array( __CLASS__, 'plugin_action_links' ) );
	}

	public static function enqueue_assets( string $hook ): void {
		if ( 'settings_page_dps-maintenance-mode' !== $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'dpsmm-admin-logo', DPSMM_PLUGIN_URL . 'assets/admin-logo.css', array(), DPSMM_VERSION );
		wp_enqueue_script( 'dpsmm-admin-logo', DPSMM_PLUGIN_URL . 'assets/admin-logo.js', array( 'media-views' ), DPSMM_VERSION, true );
		wp_localize_script(
			'dpsmm-admin-logo',
			'dpsmmLogo',
			array(
				'title'  => __( 'Choose the customer logo', 'dps-maintenance-mode' ),
				'button' => __( 'Use this logo', 'dps-maintenance-mode' ),
			)
		);
	}

	public static function add_settings_page(): void {
		add_options_page(
			__( 'DPS Maintenance Mode', 'dps-maintenance-mode' ),
			__( 'DPS Maintenance Mode', 'dps-maintenance-mode' ),
			'manage_options',
			'dps-maintenance-mode',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings(): void {
		$option_key = Settings::option_key();

		register_setting(
			'dpsmm_settings_group',
			$option_key,
			array( Settings::class, 'sanitise_settings' )
		);

		add_settings_section(
			'dpsmm_main',
			__( 'Maintenance Settings', 'dps-maintenance-mode' ),
			array( __CLASS__, 'settings_intro' ),
			'dps-maintenance-mode'
		);

		$fields = array(
			array( 'dpsmm_enabled', __( 'Enable Maintenance Mode', 'dps-maintenance-mode' ), 'field_enabled' ),
			array( 'dpsmm_block_public_rest', __( 'Block public REST API during maintenance', 'dps-maintenance-mode' ), 'field_block_public_rest' ),
			array( 'dpsmm_page_id', __( 'Maintenance Page', 'dps-maintenance-mode' ), 'field_page' ),
			array( 'dpsmm_customer_logo_id', __( 'Customer Logo', 'dps-maintenance-mode' ), 'field_customer_logo' ),
			array( 'dpsmm_allow_bots', __( 'Allow Search Bots', 'dps-maintenance-mode' ), 'field_allow_bots' ),
			array( 'dpsmm_allowed_roles', __( 'Roles That Bypass', 'dps-maintenance-mode' ), 'field_roles' ),
			array( 'dpsmm_exceptions_paths', __( 'Exception Paths/URLs', 'dps-maintenance-mode' ), 'field_exceptions_paths' ),
			array( 'dpsmm_exceptions_ips', __( 'Exception IPs', 'dps-maintenance-mode' ), 'field_exceptions_ips' ),
			array( 'dpsmm_retry_after', __( 'Retry-After (seconds)', 'dps-maintenance-mode' ), 'field_retry_after' ),
			array( 'dpsmm_trusted_proxies', __( 'Trusted Proxy IPs', 'dps-maintenance-mode' ), 'field_trusted_proxies' ),
			array( 'dpsmm_trusted_headers', __( 'Trusted Proxy Headers', 'dps-maintenance-mode' ), 'field_trusted_headers' ),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				$field[0],
				$field[1],
				array( __CLASS__, $field[2] ),
				'dps-maintenance-mode',
				'dpsmm_main'
			);
		}
	}

	public static function settings_intro(): void {
		echo '<p>' . esc_html__( 'Configure how maintenance mode behaves.', 'dps-maintenance-mode' ) . '</p>';
	}

	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'DPS Maintenance Mode', 'dps-maintenance-mode' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'dpsmm_settings_group' );
				do_settings_sections( 'dps-maintenance-mode' );
				submit_button( __( 'Save Changes', 'dps-maintenance-mode' ) );
				?>
			</form>
		</div>
		<?php
	}

	public static function plugin_action_links( array $links ): array {
		$url     = admin_url( 'options-general.php?page=dps-maintenance-mode' );
		$label   = esc_html__( 'Settings', 'dps-maintenance-mode' );
		$link    = sprintf( '<a href="%s">%s</a>', esc_url( $url ), $label );

		array_unshift( $links, $link );

		return $links;
	}

	public static function field_enabled(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<label>
			<input type="checkbox"
			       name="<?php echo esc_attr( $option_key ); ?>[enabled]"
			       value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> />
			<?php esc_html_e( 'Enable maintenance mode', 'dps-maintenance-mode' ); ?>
		</label>
		<?php
	}

	public static function field_page(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		$field_name = $option_key . '[page_id]';
		$show_none  = sprintf( '— %s —', __( 'Use the branded default page', 'dps-maintenance-mode' ) );

		wp_dropdown_pages(
			array(
				'name'              => esc_attr( $field_name ),
				'selected'          => (int) $s['page_id'],
				'show_option_none'  => esc_html( $show_none ),
				'option_none_value' => 0,
			)
		);
		echo '<p class="description">' . esc_html__( 'Choose a published page, or leave this unset to show the branded default with the customer logo, DP-Solutions logo and maintenance message.', 'dps-maintenance-mode' ) . '</p>';
	}

	public static function field_customer_logo(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		$logo_url   = Default_Page::customer_logo_url( $s );
		$automatic  = $s;
		$automatic['customer_logo_id'] = 0;
		?>
		<div class="dpsmm-logo-field" data-dpsmm-logo data-default-logo-url="<?php echo esc_url( Default_Page::customer_logo_url( $automatic ) ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $option_key ); ?>[customer_logo_id]" value="<?php echo (int) $s['customer_logo_id']; ?>">
			<img class="dpsmm-logo-preview" alt="<?php esc_attr_e( 'Customer logo preview', 'dps-maintenance-mode' ); ?>"
				<?php if ( '' !== $logo_url ) : ?>src="<?php echo esc_url( $logo_url ); ?>"<?php else : ?> hidden<?php endif; ?>>
			<div class="dpsmm-logo-buttons">
				<button type="button" class="button" data-dpsmm-select-logo><?php esc_html_e( 'Choose customer logo', 'dps-maintenance-mode' ); ?></button>
				<button type="button" class="button" data-dpsmm-remove-logo<?php if ( empty( $s['customer_logo_id'] ) ) : ?> hidden<?php endif; ?>><?php esc_html_e( 'Use website logo', 'dps-maintenance-mode' ); ?></button>
			</div>
		</div>
		<p class="description"><?php esc_html_e( 'Used on the branded default page only. Choose an image that works on a light background. If unset, the existing WordPress logo or site icon is used; otherwise the site name is shown. Click Save Changes after choosing a logo.', 'dps-maintenance-mode' ); ?></p>
		<?php
	}

	public static function field_block_public_rest(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<label>
			<input type="checkbox"
			       name="<?php echo esc_attr( $option_key ); ?>[block_public_rest]"
			       value="1" <?php checked( ! empty( $s['block_public_rest'] ) ); ?> />
			<?php esc_html_e( 'Block public REST API during maintenance', 'dps-maintenance-mode' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Administrators, allowed roles and excepted IPs retain REST access. Logged-in users whose role is not ticked under Roles That Bypass also lose REST access, including the block editor. Tick Editor or Author there if they need to work during maintenance. The maintenance control namespace still requires its normal permissions. Also disables authenticated XML-RPC methods during maintenance.', 'dps-maintenance-mode' ); ?></p>
		<?php
	}

	public static function field_allow_bots(): void {
		$s                     = Settings::get_settings();
		$option_key            = Settings::option_key();
		$dns_lookup_available  = Helpers::can_verify_bots_via_dns();
		?>
		<label>
			<input type="checkbox"
			       name="<?php echo esc_attr( $option_key ); ?>[allow_bots]"
			       value="1" <?php checked( ! empty( $s['allow_bots'] ) ); ?> />
			<?php esc_html_e( 'Allow major search bots to bypass maintenance', 'dps-maintenance-mode' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Bots are verified via their reverse DNS; spoofed user agents will be blocked.', 'dps-maintenance-mode' ); ?>
			<?php esc_html_e( 'This requires PHP to perform DNS lookups (dns_get_record); if disabled, bots will stay blocked.', 'dps-maintenance-mode' ); ?>
		</p>
		<p class="description">
			<?php
			if ( $dns_lookup_available ) {
				esc_html_e( 'DNS lookup status: available.', 'dps-maintenance-mode' );
			} else {
				esc_html_e( 'DNS lookup status: unavailable — required PHP DNS functions (dns_get_record/gethostbyaddr) are not available.', 'dps-maintenance-mode' );
			}
			?>
		</p>

		<?php
	}

	public static function field_roles(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		$roles      = Settings::all_roles();
		?>
		<fieldset>
			<?php foreach ( $roles as $key => $label ) : ?>
				<label style="display:block;margin:2px 0;">
					<input type="checkbox"
					       name="<?php echo esc_attr( $option_key ); ?>[allowed_roles][]"
					       value="<?php echo esc_attr( $key ); ?>"
						<?php checked( in_array( $key, (array) $s['allowed_roles'], true ) ); ?> />
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Selected roles always bypass maintenance mode.', 'dps-maintenance-mode' ); ?></p>
		<?php
	}

	public static function field_exceptions_paths(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<textarea name="<?php echo esc_attr( $option_key ); ?>[exceptions_paths]"
		          rows="6"
		          cols="60"
		          class="large-text code"
		          placeholder="/wp-login.php
/api/
https://example.com/landing
^/custom-endpoint$"><?php echo esc_textarea( (string) $s['exceptions_paths'] ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'One path, URL, or regex per line. Paths match whole segments; / and /* are rejected. Public WordPress and registered post type/taxonomy query parameters are blocked unless a plain rule pins the same key and value. Tracking parameters (utm_*, gclid, fbclid), paged, page and lang are allowed. Regex rules match path plus query, start with ^, should end with $, must not contain #, and cannot opt into blocked query parameters.', 'dps-maintenance-mode' ); ?>
		</p>
		<?php
	}

	public static function field_exceptions_ips(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<textarea name="<?php echo esc_attr( $option_key ); ?>[exceptions_ips]"
		          rows="4"
		          cols="60"
		          class="large-text code"
		          placeholder="203.0.113.10
2001:db8::1
198.51.100.0/24"><?php echo esc_textarea( (string) $s['exceptions_ips'] ); ?></textarea>
		<p class="description"><?php esc_html_e( 'One IPv4/IPv6 or CIDR range per line.', 'dps-maintenance-mode' ); ?></p>
		<?php
	}

	public static function field_trusted_proxies(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<textarea name="<?php echo esc_attr( $option_key ); ?>[trusted_proxies]"
		          rows="4"
		          cols="60"
		          class="large-text code"
		          placeholder="198.51.100.10
198.51.100.0/24"><?php echo esc_textarea( (string) $s['trusted_proxies'] ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'Only selected headers from these proxy IPs are trusted. X-Forwarded-For is not used. Your proxy must overwrite the selected header.', 'dps-maintenance-mode' ); ?>
		</p>
		<?php
	}

	public static function field_trusted_headers(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		$choices    = Settings::trusted_header_choices();
		$selected   = isset( $s['trusted_headers'] ) && is_array( $s['trusted_headers'] ) ? $s['trusted_headers'] : array();
		?>
		<fieldset>
			<?php foreach ( $choices as $key => $label ) : ?>
				<label style="display:block;margin:2px 0;">
					<input type="checkbox"
					       name="<?php echo esc_attr( $option_key ); ?>[trusted_headers][]"
					       value="<?php echo esc_attr( $key ); ?>"
						<?php checked( in_array( $key, $selected, true ) ); ?> />
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p class="description">
			<?php esc_html_e( 'Only enable if your proxy overwrites these headers, otherwise visitors could spoof their IP.', 'dps-maintenance-mode' ); ?>
		</p>
		<?php
	}

	public static function field_retry_after(): void {
		$s          = Settings::get_settings();
		$option_key = Settings::option_key();
		?>
		<input type="number"
		       min="60"
		       step="60"
		       name="<?php echo esc_attr( $option_key ); ?>[retry_after]"
		       value="<?php echo (int) $s['retry_after']; ?>" />
		<p class="description">
			<?php esc_html_e( 'Sent as the Retry-After header (seconds) with 503 responses.', 'dps-maintenance-mode' ); ?>
		</p>
		<?php
	}
}
