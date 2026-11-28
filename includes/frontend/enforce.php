<?php
/**
 * Frontend enforcement logic.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Frontend;

use DPS\MaintenanceMode\Core\Helpers;
use DPS\MaintenanceMode\Core\Settings;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enforcer {

	public static function register(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_block_frontend' ), 0 );
		// Run after core cookie authentication has checked the REST nonce.
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'maybe_block_rest' ), 101 );
		$s = Settings::get_settings();
		if ( ! empty( $s['enabled'] ) && ! empty( $s['block_public_rest'] ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
		}
	}

	public static function maybe_block_rest( $result ) {
		$s = Settings::get_settings();
		if ( is_wp_error( $result ) || empty( $s['enabled'] ) || empty( $s['block_public_rest'] ) ) {
			return $result;
		}

		// Use the route selected by WordPress, not a competing query parameter.
		global $wp;
		$route = isset( $wp->query_vars['rest_route'] ) && is_string( $wp->query_vars['rest_route'] )
			? $wp->query_vars['rest_route'] : '';
		if ( 1 === preg_match( '#^/dps-maintenance-mode/v1(?:/|$)#', $route ) ) {
			self::prevent_caching();
			return $result;
		}

		if ( is_user_logged_in() && ( current_user_can( 'manage_options' ) || self::current_user_has_allowed_role( (array) $s['allowed_roles'] ) ) ) {
			self::prevent_caching();
			return $result;
		}

		$ip = self::client_ip( (string) $s['trusted_proxies'], (array) $s['trusted_headers'] );
		if ( $ip && self::ip_is_exception( $ip, (string) $s['exceptions_ips'] ) ) {
			self::prevent_caching();
			return $result;
		}

		self::prevent_caching();
		return new \WP_Error(
			'dpsmm_maintenance',
			__( 'The site is undergoing scheduled maintenance. Please check back soon.', 'dps-maintenance-mode' ),
			array( 'status' => 503 )
		);
	}

	public static function prevent_caching(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'Cache-Control: private, no-store' );
	}

	public static function maybe_block_frontend(): void {
		$s = Settings::get_settings();

		if ( empty( $s['enabled'] ) ) {
			return;
		}

		if (
			is_admin()
			|| ( defined( 'DOING_AJAX' ) && DOING_AJAX )
			|| ( defined( 'DOING_CRON' ) && DOING_CRON )
		) {
			return;
		}

		$path = self::current_path();
		if ( self::request_is_auth_endpoint( $path ) ) {
			return;
		}

		if ( self::request_is_site_icon( $path ) ) {
			return;
		}

		if ( is_user_logged_in() && self::current_user_has_allowed_role( (array) $s['allowed_roles'] ) ) {
			self::prevent_caching();
			return;
		}

		$trusted_headers = isset( $s['trusted_headers'] ) && is_array( $s['trusted_headers'] ) ? $s['trusted_headers'] : array();
		$ip              = self::client_ip( (string) $s['trusted_proxies'], $trusted_headers );
		if ( $ip && self::ip_is_exception( $ip, (string) $s['exceptions_ips'] ) ) {
			self::prevent_caching();
			return;
		}

		if ( self::path_is_exception( $path, (string) $s['exceptions_paths'] ) ) {
			return;
		}

		if ( self::maybe_handle_sitemap_aliases( $path ) ) {
			return;
		}

		if ( self::request_is_sitemap( $path ) ) {
			return;
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		if ( ! empty( $s['allow_bots'] ) && self::is_search_bot( $ua, (string) $ip ) ) {
			self::prevent_caching();
			return;
		}

		$maintenance_page_id = (int) $s['page_id'];
		$retry_after         = (int) $s['retry_after'];

		if ( self::is_oxygen_v6_or_newer_active() ) {
			self::serve_maintenance_for_oxygen( $maintenance_page_id, $retry_after );
		}

		if ( $maintenance_page_id > 0 ) {
			$current_id = get_queried_object_id();
			if ( (int) $current_id === $maintenance_page_id ) {
				self::disable_canonical_redirects();
				self::send_503_headers( $retry_after );
				return;
			}
		}

		self::serve_maintenance( $maintenance_page_id, $retry_after );
	}

	public static function is_oxygen_v6_or_newer_active(): bool {
		if ( ! defined( 'BREAKDANCE_MODE' ) || 'oxygen' !== (string) BREAKDANCE_MODE ) {
			return false;
		}

		if ( ! defined( '__BREAKDANCE_VERSION' ) ) {
			return false;
		}

		return version_compare( (string) __BREAKDANCE_VERSION, '6.0.0', '>=' );
	}

	public static function client_ip( string $trusted_proxies = '', array $trusted_headers = array() ): ?string {
		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! filter_var( $remote_ip, FILTER_VALIDATE_IP ) ) {
			$remote_ip = '';
		}

		if ( '' === $remote_ip ) {
			return null;
		}

		$trusted = Helpers::collect_ip_rules( $trusted_proxies );
		if ( empty( $trusted ) || ! Helpers::ip_matches_rules( $remote_ip, $trusted ) ) {
			return $remote_ip;
		}


		foreach ( $trusted_headers as $header ) {
			if ( ! array_key_exists( $header, Settings::trusted_header_choices() ) || empty( $_SERVER[ $header ] ) ) {
				continue;
			}

			$candidate = trim( sanitize_text_field( wp_unslash( (string) $_SERVER[ $header ] ) ) );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return $candidate;
			}
		}

		return $remote_ip;
	}

	public static function ip_is_exception( string $ip, string $list ): bool {
		return Helpers::ip_matches_rules( $ip, Helpers::collect_ip_rules( $list ) );
	}

	public static function current_path(): string {
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '/';
		$parsed = wp_parse_url( $uri );
		$path   = isset( $parsed['path'] ) ? (string) $parsed['path'] : '/';
		$query  = isset( $parsed['query'] ) ? '?' . (string) $parsed['query'] : '';

		return $path . $query;
	}

	public static function path_is_exception( string $path, string $rules ): bool {
		foreach ( Helpers::split_lines( $rules ) as $line ) {
			if ( '' === $line ) {
				continue;
			}

			if ( '^' === $line[0] ) {
				$pattern = '#' . $line . '#u';
				if ( ! Helpers::is_valid_regex( $pattern ) ) {
					continue;
				}

				if ( false === strpos( $line, '#' ) && 1 === preg_match( $pattern, $path ) && self::exception_query_is_safe( $path, $line ) ) {
					return true;
				}

				continue;
			}

			$normalized = Helpers::normalize_path_rule( $line );
			if ( in_array( $normalized, array( '/', '/*' ), true ) || ! self::exception_query_is_safe( $path, $normalized ) ) {
				continue;
			}
			if ( '' !== $normalized && ( $path === $normalized
				|| 0 === strpos( $path, $normalized . '?' )
				|| ( false === strpos( $normalized, '?' ) && 0 === strpos( $path, rtrim( $normalized, '/' ) . '/' ) )
				|| ( false !== strpos( $normalized, '?' ) && 0 === strpos( $path, $normalized . '&' ) ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Content selectors must be explicitly pinned to the same value in a plain rule.
	 * Regex rules cannot opt into content selectors, but still match path plus query.
	 */
	public static function exception_query_is_safe( string $path, string $rule ): bool {
		global $wp;

		$selectors  = isset( $wp->public_query_vars ) && is_array( $wp->public_query_vars ) ? $wp->public_query_vars : array();
		$registered = array_merge( array_values( get_post_types( array(), 'objects' ) ), array_values( get_taxonomies( array(), 'objects' ) ) );
		foreach ( $registered as $object ) {
			if ( isset( $object->query_var ) && is_string( $object->query_var ) && '' !== $object->query_var ) {
				$selectors[] = $object->query_var;
			}
		}
		/**
		 * Filter harmless query argument names, with optional trailing * prefixes.
		 *
		 * @param string[] $safe_args Safe argument names or prefix patterns.
		 */
		$safe_args = apply_filters( 'dpsmm_exception_safe_query_args', array( 'utm_*', 'gclid', 'fbclid', 'paged', 'page', 'lang' ) );
		$safe_args = is_array( $safe_args ) ? $safe_args : array();
		$requested = array();
		parse_str( (string) wp_parse_url( $path, PHP_URL_QUERY ), $requested );
		$declared = array();
		if ( '' !== $rule && '^' !== $rule[0] ) {
			parse_str( (string) wp_parse_url( $rule, PHP_URL_QUERY ), $declared );
		}

		foreach ( array( $requested, wp_unslash( $_GET ) ) as $query ) {
			foreach ( $query as $key => $value ) {
				$key = (string) $key;
				if ( ! in_array( $key, $selectors, true ) || self::query_arg_is_safe( $key, $safe_args ) ) {
					continue;
				}
				if ( ! isset( $declared[ $key ] ) || ! is_scalar( $value ) || ! is_scalar( $declared[ $key ] ) || (string) $value !== (string) $declared[ $key ] ) {
					return false;
				}
			}
		}
		return true;
	}

	public static function query_arg_is_safe( string $key, array $safe_args ): bool {
		foreach ( $safe_args as $pattern ) {
			if ( ! is_string( $pattern ) || '' === $pattern ) {
				continue;
			}
			if ( $key === $pattern || ( '*' === substr( $pattern, -1 ) && 0 === strpos( $key, substr( $pattern, 0, -1 ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function request_is_sitemap( string $path ): bool {
		if ( is_singular() || is_archive() || is_search() || is_feed() || is_404() ) {
			return false;
		}

		$path_only = self::normalize_path_for_comparison( (string) strtok( $path, '?' ) );
		$basename  = basename( $path_only );
		$root      = self::home_root_path();
		$directory = self::normalize_path_for_comparison( substr( $path_only, 0, (int) strrpos( $path_only, '/' ) ) );
		if ( $directory !== $root && $path_only !== $root ) {
			return false;
		}

		if ( self::core_sitemap_query_at_home( $path_only ) ) {
			return true;
		}

		// Core pretty URLs require the same enabled, registered handler as query URLs.
		if ( preg_match( '/^wp-sitemap(?:-[a-z0-9_-]+)*\.(?:xml|xsl)$/', $basename ) ) {
			return self::core_sitemap_query_is_valid();
		}

		// A file-like name must not exempt a competing query-string homepage request.
		if ( false !== strpos( $path, '?' ) || ! empty( $_GET ) ) {
			return false;
		}

		if ( in_array( $basename, array( 'sitemap.xml', 'sitemap_index.xml' ), true ) ) {
			return true;
		}

		if ( preg_match( '/^[a-z0-9_-]+-sitemap(?:\d+)?\.xml$/', $basename ) ) {
			return true;
		}

		if ( preg_match( '/^[a-z0-9_-]+-sitemap\.xsl$/', $basename ) ) {
			return true;
		}

		return false;
	}

	public static function maybe_handle_sitemap_aliases( string $path ): bool {
		$path_only = self::normalize_path_for_comparison( (string) strtok( $path, '?' ) );

		if ( '/sitemap_index.xml' !== $path_only ) {
			return false;
		}

		if ( self::seo_sitemap_provider_active() ) {
			return false;
		}

		$target = home_url( '/wp-sitemap.xml' );
		if ( ! is_string( $target ) || '' === $target ) {
			return false;
		}

		wp_safe_redirect( $target, 301, 'DPSMM' );
		exit;

		// Exit above halts execution; return kept for completeness.
		return true;
	}

	public static function seo_sitemap_provider_active(): bool {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Sitemaps' ) ) {
			return true;
		}

		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
			return true;
		}

		return false;
	}

	public static function serve_maintenance( int $page_id, int $retry_after ): void {
		self::disable_canonical_redirects();
		self::send_503_headers( $retry_after );

		if ( $page_id > 0 ) {
			if ( self::prepare_maintenance_query( $page_id ) ) {
				return;
			}
		}

		Default_Page::render();
		exit;
	}

	public static function serve_maintenance_for_oxygen( int $page_id, int $retry_after ): void {
		self::disable_canonical_redirects();
		self::send_503_headers( $retry_after );

		if ( $page_id > 0 && self::prepare_maintenance_query( $page_id ) ) {
			if ( function_exists( 'bdox_run_action' ) ) {
				bdox_run_action( 'breakdance_register_template_types_and_conditions' );
			}

			$template = get_query_template( 'page' );
			if ( '' === $template ) {
				$template = get_query_template( 'singular' );
			}
			if ( '' === $template ) {
				$template = get_index_template();
			}

			if ( function_exists( '\Breakdance\Themeless\maybe_override_the_theme_with_a_breakdance_template' ) ) {
				$template = \Breakdance\Themeless\maybe_override_the_theme_with_a_breakdance_template( $template );
			}

			if ( ! empty( $template ) && function_exists( '\Breakdance\Render\getWordPressHtmlOutputWithHeaderAndFooterDependenciesAddedAndDisplayIt' ) ) {
				\Breakdance\Render\getWordPressHtmlOutputWithHeaderAndFooterDependenciesAddedAndDisplayIt( $template );
				exit;
			}

			return;
		}

		self::serve_maintenance( 0, $retry_after );
	}

	public static function prepare_maintenance_query( int $page_id ): bool {
		global $post, $wp_query, $wp_the_query;

		$q = new WP_Query(
			array(
				'page_id'       => $page_id,
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'no_found_rows' => true,
			)
		);

		if ( ! $q->have_posts() ) {
			return false;
		}

		$q->rewind_posts();

		$wp_query     = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_the_query = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		if ( isset( $q->posts[0] ) && $q->posts[0] instanceof \WP_Post ) {
			$post = $q->posts[0]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
			$wp_query->queried_object    = $post;
			$wp_query->queried_object_id = (int) $post->ID;
		}

		add_filter( 'pre_handle_404', '__return_true', 0 );

		return true;
	}

	public static function send_503_headers( int $retry_after ): void {
		status_header( 503 );
		header( 'Retry-After: ' . max( 60, $retry_after ) );
		self::prevent_caching();
	}

	public static function current_user_has_allowed_role( array $allowed_roles ): bool {
		if ( empty( $allowed_roles ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}

		foreach ( $user->roles as $role ) {
			if ( in_array( $role, $allowed_roles, true ) ) {
				return true;
			}
		}

		return false;
	}

	public static function is_search_bot( string $ua, string $ip ): bool {
		if ( ! Helpers::can_verify_bots_via_dns() || '' === $ua || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		foreach ( Helpers::search_bot_rules() as $rule ) {
			foreach ( $rule['tokens'] as $token ) {
				if ( false === stripos( $ua, $token ) ) {
					continue;
				}

				$cached = Helpers::get_bot_cache( $ip, $rule['hosts'] );
				if ( null !== $cached ) {
					if ( true === $cached ) {
						return true;
					}

					break;
				}

				if ( ! Helpers::consume_bot_lookup_budget() ) {
					return false;
				}

				if ( Helpers::ip_matches_host_suffixes( $ip, $rule['hosts'] ) ) {
					Helpers::set_bot_cache( $ip, $rule['hosts'], true );
					return true;
				}

				Helpers::set_bot_cache( $ip, $rule['hosts'], false );

				break;
			}
		}

		return false;
	}

	public static function normalize_path_for_comparison( string $path ): string {
		if ( '' === $path ) {
			return '/';
		}

		if ( '/' !== $path[0] ) {
			$path = '/' . $path;
		}

		$path = rtrim( $path, '/' );
		if ( '' === $path ) {
			$path = '/';
		}

		return strtolower( $path );
	}

	public static function request_is_auth_endpoint( string $path ): bool {
		if ( is_singular() || is_archive() || is_search() || is_feed() || is_home() || is_front_page() || is_404() ) {
			return false;
		}

		$path_only  = self::normalize_path_for_comparison( (string) strtok( $path, '?' ) );
		$auth_paths = self::known_auth_paths();

		return in_array( $path_only, $auth_paths, true );
	}

	public static function request_is_site_icon( string $path ): bool {
		if ( is_singular() || is_archive() || is_search() || is_feed() || is_home() || is_front_page() || is_404() ) {
			return false;
		}

		$path_only = self::normalize_path_for_comparison( (string) strtok( $path, '?' ) );

		if ( in_array( $path_only, self::site_icon_paths(), true ) ) {
			return true;
		}

		return false;
	}

	public static function site_icon_paths(): array {
		static $cache = null;

		if ( is_array( $cache ) ) {
			return $cache;
		}

		$paths = array(
			self::normalize_path_for_comparison( '/favicon.ico' ),
			self::normalize_path_for_comparison( '/apple-touch-icon.png' ),
			self::normalize_path_for_comparison( '/apple-touch-icon-precomposed.png' ),
			self::normalize_path_for_comparison( '/site.webmanifest' ),
			self::normalize_path_for_comparison( '/browserconfig.xml' ),
		);

		$site_icon_id = (int) get_option( 'site_icon' );

		if ( $site_icon_id > 0 ) {
			$urls = array(
				get_site_icon_url(),
				get_site_icon_url( 32 ),
				get_site_icon_url( 192 ),
				get_site_icon_url( 512 ),
				wp_get_attachment_url( $site_icon_id ),
			);

			foreach ( $urls as $url ) {
				if ( ! is_string( $url ) || '' === $url ) {
					continue;
				}

				$path = wp_parse_url( $url, PHP_URL_PATH );
				if ( ! is_string( $path ) || '' === $path ) {
					continue;
				}

				$paths[] = self::normalize_path_for_comparison( $path );
			}
		}

		$cache = array_values(
			array_unique(
				array_filter( $paths )
			)
		);

		return $cache;
	}

	public static function known_auth_paths(): array {
		$urls = array(
			wp_login_url(),
			wp_registration_url(),
			wp_lostpassword_url(),
		);

		if ( is_multisite() ) {
			$urls[] = network_site_url( 'wp-signup.php' );
			$urls[] = network_site_url( 'wp-activate.php' );
		}

		$paths = array(
			self::normalize_path_for_comparison( '/wp-login.php' ),
			self::normalize_path_for_comparison( '/wp-signup.php' ),
		);

		foreach ( $urls as $url ) {
			$parsed = wp_parse_url( $url );
			if ( ! is_array( $parsed ) || empty( $parsed['path'] ) ) {
				continue;
			}

			$paths[] = self::normalize_path_for_comparison( $parsed['path'] );
		}

		return array_values( array_unique( array_filter( $paths ) ) );
	}

	public static function home_root_path(): string {
		$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( ! is_string( $home ) || '' === $home ) {
			return '/';
		}

		return self::normalize_path_for_comparison( $home );
	}

	public static function core_sitemap_query_at_home( string $path_only ): bool {
		if ( ! self::core_sitemap_query_is_valid() ) {
			return false;
		}

		$home_path  = self::home_root_path();
		$home_index = self::normalize_path_for_comparison( ( '/' === $home_path ? '' : $home_path ) . '/index.php' );

		return in_array( $path_only, array( $home_path, $home_index ), true );
	}

	public static function core_sitemap_query_is_valid(): bool {
		if ( ! function_exists( 'wp_sitemaps_get_server' ) || ! wp_sitemaps_get_server()->sitemaps_enabled() ) {
			return false;
		}
		$sitemap         = self::get_sitemap_query_var( 'sitemap' );
		$stylesheet_type = self::get_sitemap_query_var( 'sitemap-stylesheet' );

		$is_sitemap    = self::is_valid_sitemap_query_value( $sitemap );
		$is_stylesheet = self::is_valid_sitemap_stylesheet_value( $stylesheet_type );

		return $is_sitemap || $is_stylesheet;
	}

	public static function disable_canonical_redirects(): void {
		add_filter( 'redirect_canonical', '__return_false', PHP_INT_MAX );
	}

	public static function get_sitemap_query_var( string $key ): string {
		$value = get_query_var( $key );
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}

		return '';
	}

	public static function is_valid_sitemap_query_value( string $value ): bool {
		return 'index' === $value || ( '' !== $value && function_exists( 'wp_get_sitemap_providers' ) && array_key_exists( $value, wp_get_sitemap_providers() ) );
	}

	public static function is_valid_sitemap_stylesheet_value( string $value ): bool {
		return in_array( $value, array( 'sitemap', 'index' ), true );
	}
}
