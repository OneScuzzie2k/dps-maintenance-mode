<?php
/**
 * Removes the maintenance page from various sitemap providers.
 */

declare( strict_types=1 );

namespace DPS\MaintenanceMode\Frontend;

use DPS\MaintenanceMode\Core\Settings;
use WP_Sitemaps_Posts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sitemaps {

	public static function register(): void {
		add_filter( 'wp_sitemaps_posts_pre_url_list', array( __CLASS__, 'filter_core_sitemap_entries' ), 10, 3 );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'exclude_from_custom_sitemaps' ) );
		add_filter( 'rank_math/sitemap/exclude_post_ids', array( __CLASS__, 'exclude_from_custom_sitemaps' ) );
	}

	public static function get_maintenance_page_id(): int {
		$settings = Settings::get_settings();
		return isset( $settings['page_id'] ) ? (int) $settings['page_id'] : 0;
	}

	public static function exclude_from_custom_sitemaps( $ids ) {
		$page_id = self::get_maintenance_page_id();

		if ( $page_id <= 0 ) {
			return $ids;
		}

		if ( is_array( $ids ) ) {
			$ids[] = $page_id;
			return array_unique( array_filter( array_map( 'intval', $ids ) ) );
		}

		return array( $page_id );
	}

	public static function filter_core_sitemap_entries( $url_list, string $post_type, int $page_num ) {
		$page_id = self::get_maintenance_page_id();

		if ( $page_id <= 0 || 'page' !== $post_type ) {
			return $url_list;
		}

		if ( 'publish' !== get_post_status( $page_id ) ) {
			return $url_list;
		}

		$target_url = get_permalink( $page_id );
		if ( ! $target_url ) {
			return $url_list;
		}

		if ( null !== $url_list ) {
			return self::remove_sitemap_entry( (array) $url_list, $target_url );
		}

		if ( ! class_exists( 'WP_Sitemaps_Posts' ) ) {
			return $url_list;
		}

		remove_filter( 'wp_sitemaps_posts_pre_url_list', array( __CLASS__, 'filter_core_sitemap_entries' ), 10 );

		$provider = new WP_Sitemaps_Posts();
		$url_list = $provider->get_url_list( $page_num, $post_type );

		add_filter( 'wp_sitemaps_posts_pre_url_list', array( __CLASS__, 'filter_core_sitemap_entries' ), 10, 3 );

		return self::remove_sitemap_entry( $url_list, $target_url );
	}

	public static function remove_sitemap_entry( array $url_list, string $target_url ): array {
		if ( empty( $url_list ) ) {
			return array();
		}

		$target = self::normalize_url_for_comparison( $target_url );
		if ( '' === $target ) {
			return $url_list;
		}

		return array_values(
			array_filter(
				$url_list,
				static function ( $entry ) use ( $target ) {
					if ( ! is_array( $entry ) || empty( $entry['loc'] ) ) {
						return true;
					}

					$entry_url = self::normalize_url_for_comparison( (string) $entry['loc'] );
					return $entry_url !== $target;
				}
			)
		);
	}

	public static function normalize_url_for_comparison( string $url ): string {
		$url = wp_specialchars_decode( trim( $url ) );

		if ( '' === $url ) {
			return '';
		}

		$url = strtolower( $url );

		return untrailingslashit( $url );
	}
}
