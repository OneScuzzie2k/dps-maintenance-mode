<?php
/**
 * Shared helper utilities.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Helpers {

	public static function split_lines( string $raw ): array {
		$lines = preg_split( '/\R/u', (string) $raw );
		if ( false === $lines ) {
			return array();
		}

		return array_map(
			static function ( $line ) {
				return trim( (string) $line );
			},
			$lines
		);
	}

	public static function normalize_path_rule( string $rule ): string {
		$rule = trim( $rule );
		if ( '' === $rule ) {
			return '';
		}

		if ( preg_match( '#^[a-z][a-z0-9+\-.]*://#i', $rule ) ) {
			$parsed = wp_parse_url( $rule );
			if ( is_array( $parsed ) ) {
				$path = isset( $parsed['path'] ) ? (string) $parsed['path'] : '/';
				$query = isset( $parsed['query'] ) ? '?' . (string) $parsed['query'] : '';
				$rule = ( $path ?: '/' ) . $query;
			}
		}

		if ( '' !== $rule && '?' === $rule[0] ) {
			$rule = '/?' . ltrim( substr( $rule, 1 ), '/' );
		}

		if ( '' !== $rule && '/' !== $rule[0] ) {
			$rule = '/' . ltrim( $rule, '/' );
		}

		return $rule;
	}

	public static function is_valid_regex( string $pattern ): bool {
		return false !== @preg_match( $pattern, '' );
	}

	public static function collect_ip_rules( string $raw ): array {
		$valid = array();

		foreach ( self::split_lines( $raw ) as $line ) {
			if ( '' === $line ) {
				continue;
			}

			if ( self::is_valid_ip_or_cidr( $line ) ) {
				$valid[] = $line;
			}
		}

		return array_values( array_unique( $valid ) );
	}

	public static function is_valid_ip_or_cidr( string $value ): bool {
		if ( '' === $value ) {
			return false;
		}

		if ( false === strpos( $value, '/' ) ) {
			return false !== filter_var( $value, FILTER_VALIDATE_IP );
		}

		list( $ip, $mask ) = explode( '/', $value, 2 );
		$ip   = trim( (string) $ip );
		$mask = trim( (string) $mask );

		if ( '' === $ip || ! ctype_digit( $mask ) ) {
			return false;
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$mask = (int) $mask;
			return $mask >= 0 && $mask <= 32;
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$mask = (int) $mask;
			return $mask >= 0 && $mask <= 128;
		}

		return false;
	}

	public static function ip_matches_rules( string $ip, array $rules ): bool {
		if ( '' === $ip ) {
			return false;
		}

		foreach ( $rules as $rule ) {
			if ( ! is_string( $rule ) || ! self::is_valid_ip_or_cidr( $rule ) ) {
				continue;
			}

			if ( false === strpos( $rule, '/' ) ) {
				if ( @inet_pton( $ip ) === @inet_pton( $rule ) ) {
					return true;
				}

				continue;
			}

			list( $subnet, $mask ) = explode( '/', $rule, 2 );
			if ( '' === $subnet || '' === $mask ) {
				continue;
			}

			if ( self::ip_in_cidr( $ip, $subnet, (int) $mask ) ) {
				return true;
			}
		}

		return false;
	}

	public static function ip_in_cidr( string $ip, string $subnet, int $mask ): bool {
		$ip_bits     = self::inet_to_bits( $ip );
		$subnet_bits = self::inet_to_bits( $subnet );

		if ( null === $ip_bits || null === $subnet_bits ) {
			return false;
		}

		if ( strlen( $ip_bits ) !== strlen( $subnet_bits ) ) {
			return false;
		}

		$length = strlen( $ip_bits );
		if ( $mask < 0 || $mask > $length ) {
			return false;
		}

		if ( 0 === $mask ) {
			return true;
		}

		return substr( $ip_bits, 0, $mask ) === substr( $subnet_bits, 0, $mask );
	}

	public static function inet_to_bits( string $ip ): ?string {
		$packed = @inet_pton( $ip );
		if ( false === $packed ) {
			return null;
		}

		$bits = '';
		for ( $i = 0, $len = strlen( $packed ); $i < $len; $i++ ) {
			$bits .= str_pad( decbin( ord( $packed[ $i ] ) ), 8, '0', STR_PAD_LEFT );
		}

		return $bits;
	}

	public static function string_ends_with( string $haystack, string $needle ): bool {
		if ( '' === $needle ) {
			return true;
		}

		$length = strlen( $needle );
		if ( $length > strlen( $haystack ) ) {
			return false;
		}

		return substr( $haystack, -$length ) === $needle;
	}

	public static function hostname_has_ip( string $hostname, string $ip ): bool {
		$is_ipv4 = false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 );
		$is_ipv6 = false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 );

		if ( ! $is_ipv4 && ! $is_ipv6 ) {
			return false;
		}

		if ( ! function_exists( 'dns_get_record' ) ) {
			return false;
		}

		$type    = $is_ipv4 ? DNS_A : ( defined( 'DNS_AAAA' ) ? DNS_AAAA : DNS_A );
		$records = @dns_get_record( $hostname, $type );

		if ( ! is_array( $records ) ) {
			return false;
		}

		foreach ( $records as $record ) {
			if ( $is_ipv4 && isset( $record['ip'] ) && $record['ip'] === $ip ) {
				return true;
			}

			if ( $is_ipv6 && isset( $record['ipv6'] ) && strtolower( $record['ipv6'] ) === strtolower( $ip ) ) {
				return true;
			}
		}

		return false;
	}

	public static function ip_matches_host_suffixes( string $ip, array $suffixes ): bool {
		if ( ! self::can_verify_bots_via_dns() || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$host = @gethostbyaddr( $ip );
		if ( false === $host || '' === $host || $host === $ip ) {
			return false;
		}

		$host = strtolower( rtrim( $host, '.' ) );

		foreach ( $suffixes as $suffix ) {
			$suffix = strtolower( (string) $suffix );
			if ( '' === $suffix ) {
				continue;
			}

			if ( self::string_ends_with( $host, $suffix ) && self::hostname_has_ip( $host, $ip ) ) {
				return true;
			}
		}

		return false;
	}

	public static function search_bot_rules(): array {
		return array(
			array(
				'tokens' => array( 'Googlebot', 'Google-InspectionTool' ),
				'hosts'  => array( '.googlebot.com' ),
			),
			array(
				'tokens' => array( 'Bingbot', 'Slurp' ),
				'hosts'  => array( '.search.msn.com', '.crawl.yahoo.net' ),
			),
			array(
				'tokens' => array( 'DuckDuckBot' ),
				'hosts'  => array( '.duckduckbot.com', '.duckduckgo.com' ),
			),
			array(
				'tokens' => array( 'Baiduspider' ),
				'hosts'  => array( '.baidu.com' ),
			),
			array(
				'tokens' => array( 'YandexBot' ),
				'hosts'  => array( '.yandex.ru', '.yandex.net' ),
			),
			array(
				'tokens' => array( 'Sogou' ),
				'hosts'  => array( '.sogou.com' ),
			),
			array(
				'tokens' => array( 'Exabot' ),
				'hosts'  => array( '.exabot.com' ),
			),
			array(
				'tokens' => array( 'facebot' ),
				'hosts'  => array( '.tfbnw.net', '.facebook.com' ),
			),
			array(
				'tokens' => array( 'Applebot' ),
				'hosts'  => array( '.applebot.apple.com' ),
			),
			array(
				'tokens' => array( 'SemrushBot' ),
				'hosts'  => array( '.semrush.com' ),
			),
		);
	}

	public static function bot_cache_key( string $ip, array $hosts ): string {
		$hosts = array_filter(
			array_map(
				static function ( $host ) {
					return strtolower( (string) $host );
				},
				$hosts
			)
		);

		sort( $hosts );

		return 'dpsmm_bot_' . md5( strtolower( $ip ) . '|' . implode( ',', $hosts ) );
	}

	public static function get_bot_cache( string $ip, array $hosts ): ?bool {
		if ( '' === $ip ) {
			return null;
		}

		$cached = get_transient( self::bot_cache_key( $ip, $hosts ) );
		if ( false === $cached ) {
			return null;
		}

		return (bool) $cached;
	}

	public static function set_bot_cache( string $ip, array $hosts, bool $allowed ): void {
		if ( '' === $ip ) {
			return;
		}

		$key = self::bot_cache_key( $ip, $hosts );
		$ttl = $allowed ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS;

		set_transient( $key, $allowed ? '1' : '0', $ttl );
	}

	public static function can_verify_bots_via_dns(): bool {
		return function_exists( 'dns_get_record' ) && function_exists( 'gethostbyaddr' );
	}

	/**
	 * Best-effort, site-wide budget; a cached verification consumes no DNS budget.
	 */
	public static function consume_bot_lookup_budget(): bool {
		$now    = time();
		$budget = get_transient( 'dpsmm_bot_dns_budget' );
		if ( ! is_array( $budget ) || ! isset( $budget['start'], $budget['count'] ) || $now - (int) $budget['start'] >= MINUTE_IN_SECONDS ) {
			$budget = array( 'start' => $now, 'count' => 0 );
		}
		if ( (int) $budget['count'] >= 30 ) {
			return false;
		}
		++$budget['count'];
		set_transient( 'dpsmm_bot_dns_budget', $budget, max( 1, MINUTE_IN_SECONDS - ( $now - (int) $budget['start'] ) ) );
		return true;
	}

	public static function dns_self_test_result(): array {
		$cached = get_transient( 'dpsmm_dns_selftest' );
		if ( is_array( $cached ) && isset( $cached['ok'] ) ) {
			return $cached;
		}

		$result = array(
			'ok'      => true,
			'code'    => '',
			'message' => '',
			'checked' => time(),
		);

		if ( ! function_exists( 'dns_get_record' ) ) {
			$result['ok']      = false;
			$result['code']    = 'missing_dns_get_record';
			$result['message'] = __( 'The PHP dns_get_record() function is disabled on this server.', 'dps-maintenance-mode' );
		} elseif ( ! function_exists( 'gethostbyaddr' ) ) {
			$result['ok']      = false;
			$result['code']    = 'missing_gethostbyaddr';
			$result['message'] = __( 'The PHP gethostbyaddr() function is unavailable on this server.', 'dps-maintenance-mode' );
		} else {
			$reverse = @gethostbyaddr( '8.8.8.8' );
			if ( false === $reverse || '' === $reverse ) {
				$result['ok']      = false;
				$result['code']    = 'reverse_lookup_failed';
				$result['message'] = __( 'Reverse DNS lookups are failing (example lookup of 8.8.8.8 returned nothing).', 'dps-maintenance-mode' );
			} else {
				$forward = @dns_get_record( 'googlebot.com', DNS_A );
				if ( ! is_array( $forward ) || empty( $forward ) ) {
					$result['ok']      = false;
					$result['code']    = 'forward_lookup_failed';
					$result['message'] = __( 'DNS queries are failing (example lookup of googlebot.com returned no A records).', 'dps-maintenance-mode' );
				}
			}
		}

		set_transient( 'dpsmm_dns_selftest', $result, HOUR_IN_SECONDS );

		return $result;
	}
}
