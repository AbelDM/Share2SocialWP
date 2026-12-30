<?php
/**
 * Cookieless Internal Analytics & Lead Export module.
 *
 * Queries aggregated daily stats from {prefix}s2swp_analytics and leads from
 * {prefix}s2swp_leads. Never uses cookies or visitor IP addresses.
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
 * Class Analytics
 */
final class Analytics {

	/**
	 * Register cron cleanup hook.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'init', array( $this, 'maybe_schedule_cleanup' ) );
		$loader->add_action( 's2swp_cleanup_analytics', array( $this, 'cleanup_old_records' ) );
	}

	/**
	 * Schedule daily retention cleanup.
	 *
	 * @return void
	 */
	public function maybe_schedule_cleanup(): void {
		if ( false === wp_next_scheduled( 's2swp_cleanup_analytics' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 's2swp_cleanup_analytics' );
		}
	}

	/**
	 * Delete analytics rows older than configured retention window.
	 *
	 * @return void
	 */
	public function cleanup_old_records(): void {
		global $wpdb;
		$retention = max( 7, absint( Options::get( 'analytics_retention', 365 ) ) );
		$cutoff    = gmdate( 'Y-m-d', time() - ( $retention * DAY_IN_SECONDS ) );
		$table     = Database::table_analytics();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `{$table}` WHERE stat_date < %s",
				$cutoff
			)
		);
	}

	/**
	 * Build complete cookieless dashboard analytics for 7, 30, or 90 days.
	 *
	 * Returns clean empty arrays/zeros when no clicks have been recorded yet.
	 *
	 * @param int $days Number of days (7, 30, or 90).
	 * @return array<string, mixed>
	 */
	public static function get_dashboard_data( int $days = 30 ): array {
		global $wpdb;

		$days       = in_array( $days, array( 7, 30, 90 ), true ) ? $days : 30;
		$start_date = gmdate( 'Y-m-d', strtotime( '-' . ( $days - 1 ) . ' days' ) );
		$today      = current_time( 'Y-m-d' );
		$table      = Database::table_analytics();
		$leads_tbl  = Database::table_leads();

		// 1. KPI totals.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_clicks = absint(
			$wpdb->get_var(
				$wpdb->prepare(
					"SELECT COALESCE(SUM(clicks), 0) FROM `{$table}` WHERE stat_date >= %s",
					$start_date
				)
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$today_clicks = absint(
			$wpdb->get_var(
				$wpdb->prepare(
					"SELECT COALESCE(SUM(clicks), 0) FROM `{$table}` WHERE stat_date = %s",
					$today
				)
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$active_posts = absint(
			$wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT post_id) FROM `{$table}` WHERE post_id > 0 AND stat_date >= %s",
					$start_date
				)
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_leads = absint( $wpdb->get_var( "SELECT COUNT(*) FROM `{$leads_tbl}`" ) );

		// 2. Daily timeline (fill missing days with 0 for smooth charting).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$raw_days = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT stat_date, SUM(clicks) AS total FROM `{$table}` WHERE stat_date >= %s GROUP BY stat_date ORDER BY stat_date ASC",
				$start_date
			),
			ARRAY_A
		);

		$day_map = array();
		if ( is_array( $raw_days ) ) {
			foreach ( $raw_days as $row ) {
				$day_map[ (string) $row['stat_date'] ] = absint( $row['total'] );
			}
		}

		$timeline = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$d          = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$timeline[] = array(
				'date'   => $d,
				'label'  => gmdate( 'd/m', strtotime( $d ) ),
				'clicks' => $day_map[ $d ] ?? 0,
			);
		}

		// 3. Top networks.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$raw_nets = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT network, SUM(clicks) AS total FROM `{$table}` WHERE stat_date >= %s GROUP BY network ORDER BY total DESC LIMIT 10",
				$start_date
			),
			ARRAY_A
		);

		$all_networks = Networks::all();
		$top_networks = array();
		if ( is_array( $raw_nets ) ) {
			foreach ( $raw_nets as $row ) {
				$slug           = (string) $row['network'];
				$meta           = $all_networks[ $slug ] ?? null;
				$top_networks[] = array(
					'network' => $slug,
					'label'   => $meta ? (string) $meta['label'] : ucfirst( $slug ),
					'color'   => $meta ? (string) $meta['color'] : '#6366F1',
					'clicks'  => absint( $row['total'] ),
				);
			}
		}

		// 4. Top 10 most shared posts.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$raw_posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, SUM(clicks) AS total FROM `{$table}` WHERE post_id > 0 AND stat_date >= %s GROUP BY post_id ORDER BY total DESC LIMIT 10",
				$start_date
			),
			ARRAY_A
		);

		$top_posts = array();
		if ( is_array( $raw_posts ) ) {
			foreach ( $raw_posts as $row ) {
				$pid         = absint( $row['post_id'] );
				$title       = get_the_title( $pid );
				$top_posts[] = array(
					'post_id' => $pid,
					'title'   => '' !== $title ? wp_strip_all_tags( $title ) : sprintf( '#%d', $pid ),
					'url'     => (string) get_permalink( $pid ),
					'clicks'  => absint( $row['total'] ),
				);
			}
		}

		// 5. Device breakdown.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$raw_devices = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT device, SUM(clicks) AS total FROM `{$table}` WHERE stat_date >= %s GROUP BY device",
				$start_date
			),
			ARRAY_A
		);

		$devices = array(
			'desktop' => 0,
			'mobile'  => 0,
			'tablet'  => 0,
		);
		if ( is_array( $raw_devices ) ) {
			foreach ( $raw_devices as $row ) {
				$dev = (string) $row['device'];
				if ( array_key_exists( $dev, $devices ) ) {
					$devices[ $dev ] = absint( $row['total'] );
				}
			}
		}

		return array(
			'days'         => $days,
			'total_clicks' => $total_clicks,
			'today_clicks' => $today_clicks,
			'active_posts' => $active_posts,
			'total_leads'  => $total_leads,
			'timeline'     => $timeline,
			'top_networks' => $top_networks,
			'top_posts'    => $top_posts,
			'devices'      => $devices,
		);
	}

	/**
	 * Stream captured leads as a hardened UTF-8 CSV download.
	 *
	 * @return void
	 */
	public static function stream_leads_csv(): void {
		Security::require_admin();

		global $wpdb;
		$table = Database::table_leads();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			"SELECT id, email, name, source_post_id, source_context, created_at FROM `{$table}` ORDER BY created_at DESC",
			ARRAY_A
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=share2socialwp-leads-' . gmdate( 'Y-m-d' ) . '.csv' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// UTF-8 BOM for clean Excel compatibility.
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, array( 'ID', 'Email', 'Nombre', 'Post ID', 'Contexto', 'Fecha' ) );

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				fputcsv(
					$output,
					array(
						absint( $row['id'] ),
						self::csv_safe_cell( (string) $row['email'] ),
						self::csv_safe_cell( (string) $row['name'] ),
						absint( $row['source_post_id'] ),
						self::csv_safe_cell( (string) $row['source_context'] ),
						(string) $row['created_at'],
					)
				);
			}
		}

		fclose( $output );
		exit;
	}

	/**
	 * Prevent CSV formula injection in spreadsheet apps.
	 *
	 * @param string $value Raw cell value.
	 * @return string
	 */
	private static function csv_safe_cell( string $value ): string {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
