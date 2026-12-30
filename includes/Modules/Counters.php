<?php
/**
 * Hybrid Share Counters & Cookieless Click Tracking module.
 *
 * Combines real First-Party local click counts stored in {prefix}s2swp_counters
 * with optional background API synchronization (Pinterest, Reddit, Facebook Graph),
 * Share Recovery (HTTP -> HTTPS / permalink migration), and cookieless aggregated
 * analytics in {prefix}s2swp_analytics (zero cookies, zero IP addresses).
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Database;
use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Counters
 */
final class Counters {

	/**
	 * In-request cache of post counts keyed by post_id + url_hash.
	 *
	 * @var array<string, array{total: int, networks: array<string, int>}>
	 */
	private static array $request_cache = array();

	/**
	 * Register hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'wp_ajax_s2swp_track_share', array( $this, 'ajax_track_share' ) );
		$loader->add_action( 'wp_ajax_nopriv_s2swp_track_share', array( $this, 'ajax_track_share' ) );
		$loader->add_action( 's2swp_sync_counters', array( $this, 'cron_sync_stale_counters' ) );
		$loader->add_action( 'init', array( $this, 'maybe_schedule_cron' ) );
	}

	/**
	 * Schedule hourly WP-Cron sync only when external API sync is enabled.
	 *
	 * @return void
	 */
	public function maybe_schedule_cron(): void {
		$enabled   = (bool) Options::get( 'api_sync_enabled', false );
		$scheduled = wp_next_scheduled( 's2swp_sync_counters' );

		if ( $enabled && false === $scheduled ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 's2swp_sync_counters' );
		} elseif ( ! $enabled && false !== $scheduled ) {
			wp_unschedule_event( $scheduled, 's2swp_sync_counters' );
		}
	}

	/**
	 * Compute canonical SHA-256 hash of a URL.
	 *
	 * @param string $url Target URL.
	 * @return string
	 */
	public static function hash_url( string $url ): string {
		$normalized = strtolower( rtrim( trim( $url ), '/' ) );
		return hash( 'sha256', $normalized );
	}

	/**
	 * Build optional Share Recovery alternate URL (e.g. http:// version of https:// URL).
	 *
	 * @param string $url Current canonical URL.
	 * @return string
	 */
	public static function get_recovery_url( string $url ): string {
		if ( ! Options::get( 'share_recovery', false ) ) {
			return '';
		}

		if ( Options::get( 'recovery_http_to_https', true ) && str_starts_with( $url, 'https://' ) ) {
			return 'http://' . substr( $url, 8 );
		}

		return '';
	}

	/**
	 * Retrieve per-network and total share counts for a post/URL.
	 *
	 * @param int    $post_id WordPress post ID (0 for archive/custom URL).
	 * @param string $url     Canonical URL.
	 * @return array{total: int, networks: array<string, int>}
	 */
	public static function get_counts( int $post_id, string $url ): array {
		$url_hash  = self::hash_url( $url );
		$cache_key = $post_id . ':' . $url_hash;

		if ( isset( self::$request_cache[ $cache_key ] ) ) {
			return self::$request_cache[ $cache_key ];
		}

		global $wpdb;
		$table = Database::table_counters();

		$recovery_url  = self::get_recovery_url( $url );
		$recovery_hash = '' !== $recovery_url ? self::hash_url( $recovery_url ) : '';

		if ( '' !== $recovery_hash ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT network, SUM(total_count) AS cnt FROM `{$table}` WHERE post_id = %d AND url_hash IN (%s, %s) GROUP BY network",
					$post_id,
					$url_hash,
					$recovery_hash
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT network, total_count AS cnt FROM `{$table}` WHERE post_id = %d AND url_hash = %s",
					$post_id,
					$url_hash
				),
				ARRAY_A
			);
		}

		$networks = array();
		$total    = 0;

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$net              = (string) $row['network'];
				$cnt              = absint( $row['cnt'] );
				$networks[ $net ] = $cnt;
				$total           += $cnt;
			}
		}

		$result = array(
			'total'    => $total,
			'networks' => $networks,
		);

		self::$request_cache[ $cache_key ] = $result;
		return $result;
	}

	/**
	 * Record a share click atomically in s2swp_counters and (if enabled) s2swp_analytics.
	 *
	 * Strictly cookieless: never inspects or stores visitor IP addresses.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $url      Shared URL.
	 * @param string $network  Network slug.
	 * @param string $position Display position slug.
	 * @param string $device   Device category (desktop|mobile|tablet).
	 * @return array{network_count: int, total_count: int}
	 */
	public static function record_click(
		int $post_id,
		string $url,
		string $network,
		string $position = 'inline',
		string $device = 'desktop'
	): array {
		global $wpdb;

		$network  = Security::sanitize_network_slug( $network );
		$position = Security::sanitize_network_slug( $position );
		$device   = in_array( $device, array( 'desktop', 'mobile', 'tablet' ), true ) ? $device : 'desktop';
		$url_hash = self::hash_url( $url );
		$now      = current_time( 'mysql' );

		// 1. Atomic increment in hybrid counters table.
		$counters_table = Database::table_counters();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO `{$counters_table}` (post_id, url_hash, network, local_count, api_count, recovered_count, total_count, updated_at)
				 VALUES (%d, %s, %s, 1, 0, 0, 1, %s)
				 ON DUPLICATE KEY UPDATE
				 local_count = local_count + 1,
				 total_count = local_count + api_count + recovered_count,
				 updated_at = %s",
				$post_id,
				$url_hash,
				$network,
				$now,
				$now
			)
		);

		// 2. Atomic increment in cookieless daily analytics table.
		if ( Options::get( 'analytics_enabled', true ) ) {
			$analytics_table = Database::table_analytics();
			$today           = current_time( 'Y-m-d' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO `{$analytics_table}` (stat_date, post_id, network, position, device, clicks)
					 VALUES (%s, %d, %s, %s, %s, 1)
					 ON DUPLICATE KEY UPDATE clicks = clicks + 1",
					$today,
					$post_id,
					$network,
					'' !== $position ? $position : 'inline',
					$device
				)
			);
		}

		// Bust in-request cache and return fresh counts.
		unset( self::$request_cache[ $post_id . ':' . $url_hash ] );
		$fresh = self::get_counts( $post_id, $url );

		return array(
			'network_count' => $fresh['networks'][ $network ] ?? 1,
			'total_count'   => $fresh['total'],
		);
	}

	/**
	 * Public AJAX endpoint for recording a share click.
	 *
	 * @return void
	 */
	public function ajax_track_share(): void {
		Security::verify_ajax( 'frontend_share', 'nonce', false );

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['url'] ) ) : '';
		$network  = isset( $_POST['network'] ) ? Security::sanitize_network_slug( wp_unslash( (string) $_POST['network'] ) ) : '';
		$position = isset( $_POST['position'] ) ? Security::sanitize_network_slug( wp_unslash( (string) $_POST['position'] ) ) : 'inline';
		$device   = isset( $_POST['device'] ) ? sanitize_key( wp_unslash( (string) $_POST['device'] ) ) : 'desktop';

		if ( '' === $network || null === Networks::get( $network ) ) {
			wp_send_json_error( array( 'message' => __( 'Red social inválida.', 'share2socialwp' ) ), 400 );
		}

		if ( '' === $url && $post_id > 0 ) {
			$url = (string) get_permalink( $post_id );
		}

		if ( '' === $url ) {
			$url = home_url( '/' );
		}

		$updated = self::record_click( $post_id, $url, $network, $position, $device );

		wp_send_json_success(
			array(
				'network'       => $network,
				'network_count' => $updated['network_count'],
				'total_count'   => $updated['total_count'],
				'formatted_net' => self::format_count( $updated['network_count'] ),
				'formatted_tot' => self::format_count( $updated['total_count'] ),
			)
		);
	}

	/**
	 * WP-Cron callback: sync API share counts for recently active posts whose TTL expired.
	 *
	 * @return void
	 */
	public function cron_sync_stale_counters(): void {
		if ( ! Options::get( 'api_sync_enabled', false ) ) {
			return;
		}

		global $wpdb;
		$table      = Database::table_counters();
		$ttl        = max( 300, (int) Options::get( 'counter_cache_ttl', 3600 ) );
		$cutoff     = gmdate( 'Y-m-d H:i:s', time() - $ttl );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM `{$table}` WHERE post_id > 0 AND (last_synced IS NULL OR last_synced < %s) LIMIT 15",
				$cutoff
			)
		);

		if ( ! is_array( $post_ids ) ) {
			return;
		}

		foreach ( $post_ids as $pid ) {
			$pid = absint( $pid );
			$url = get_permalink( $pid );
			if ( is_string( $url ) && '' !== $url ) {
				$this->sync_post_api_counts( $pid, $url );
			}
		}
	}

	/**
	 * Query external public/authenticated APIs for a single post URL and persist results.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Canonical post URL.
	 * @return void
	 */
	public function sync_post_api_counts( int $post_id, string $url ): void {
		$api_results = array(
			'pinterest' => $this->fetch_pinterest_count( $url ),
			'reddit'    => $this->fetch_reddit_count( $url ),
		);

		$fb_token = Security::decrypt( (string) Options::get( 'api_fb_token', '' ) );
		if ( '' !== $fb_token ) {
			$api_results['facebook'] = $this->fetch_facebook_count( $url, $fb_token );
		}

		global $wpdb;
		$table    = Database::table_counters();
		$url_hash = self::hash_url( $url );
		$now      = current_time( 'mysql' );

		foreach ( $api_results as $network => $api_count ) {
			if ( null === $api_count ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO `{$table}` (post_id, url_hash, network, local_count, api_count, recovered_count, total_count, last_synced, updated_at)
					 VALUES (%d, %s, %s, 0, %d, 0, %d, %s, %s)
					 ON DUPLICATE KEY UPDATE
					 api_count = %d,
					 total_count = local_count + %d + recovered_count,
					 last_synced = %s,
					 updated_at = %s",
					$post_id,
					$url_hash,
					$network,
					$api_count,
					$api_count,
					$now,
					$now,
					$api_count,
					$api_count,
					$now,
					$now
				)
			);
		}
	}

	/**
	 * Fetch Pinterest pin count via public endpoint.
	 *
	 * @param string $url Target URL.
	 * @return int|null
	 */
	private function fetch_pinterest_count( string $url ): ?int {
		$endpoint = 'https://api.pinterest.com/v1/urls/count.json?url=' . rawurlencode( $url );
		$res      = wp_remote_get( $endpoint, array( 'timeout' => 5 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$body = trim( wp_remote_retrieve_body( $res ) );
		$body = (string) preg_replace( '/^receiveCount\((.*)\)$/', '$1', $body );
		$json = json_decode( $body, true );
		return is_array( $json ) && isset( $json['count'] ) ? absint( $json['count'] ) : null;
	}

	/**
	 * Fetch Reddit share score/count via public info endpoint.
	 *
	 * @param string $url Target URL.
	 * @return int|null
	 */
	private function fetch_reddit_count( string $url ): ?int {
		$endpoint = 'https://www.reddit.com/api/info.json?url=' . rawurlencode( $url );
		$res      = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 5,
				'headers' => array( 'User-Agent' => 'Share2SocialWP/' . S2SWP_VERSION ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $json ) || empty( $json['data']['children'] ) || ! is_array( $json['data']['children'] ) ) {
			return 0;
		}
		$sum = 0;
		foreach ( $json['data']['children'] as $child ) {
			$sum += max( 1, absint( $child['data']['score'] ?? 0 ) );
		}
		return $sum;
	}

	/**
	 * Fetch Facebook Graph API engagement share count when user supplies a token.
	 *
	 * @param string $url   Target URL.
	 * @param string $token Decrypted Graph API access token.
	 * @return int|null
	 */
	private function fetch_facebook_count( string $url, string $token ): ?int {
		$endpoint = add_query_arg(
			array(
				'id'           => $url,
				'fields'       => 'engagement',
				'access_token' => $token,
			),
			'https://graph.facebook.com/v19.0/'
		);
		$res = wp_remote_get( $endpoint, array( 'timeout' => 5 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $json ) || empty( $json['engagement'] ) ) {
			return null;
		}
		$eng = $json['engagement'];
		return absint( $eng['share_count'] ?? 0 ) + absint( $eng['reaction_count'] ?? 0 );
	}

	/**
	 * Format an integer count into compact human-readable notation (e.g., 1.2K, 3.4M).
	 *
	 * @param int $count Raw count.
	 * @return string
	 */
	public static function format_count( int $count ): string {
		if ( $count >= 1000000 ) {
			return rtrim( rtrim( number_format( $count / 1000000, 1, '.', '' ), '0' ), '.' ) . 'M';
		}
		if ( $count >= 1000 ) {
			return rtrim( rtrim( number_format( $count / 1000, 1, '.', '' ), '0' ), '.' ) . 'K';
		}
		return (string) $count;
	}
}
