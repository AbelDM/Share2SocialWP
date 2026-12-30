<?php
/**
 * Database schema manager for Share2SocialWP.
 *
 * Creates and manages clean, cookieless custom tables:
 * - {prefix}s2swp_analytics
 * - {prefix}s2swp_counters
 * - {prefix}s2swp_leads
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Database
 */
final class Database {

	/**
	 * Option name tracking installed DB schema version.
	 *
	 * @var string
	 */
	public const DB_VERSION_OPTION = 's2swp_db_version';

	/**
	 * Return full table name for analytics.
	 *
	 * @return string
	 */
	public static function table_analytics(): string {
		global $wpdb;
		return $wpdb->prefix . 's2swp_analytics';
	}

	/**
	 * Return full table name for share counters.
	 *
	 * @return string
	 */
	public static function table_counters(): string {
		global $wpdb;
		return $wpdb->prefix . 's2swp_counters';
	}

	/**
	 * Return full table name for captured leads.
	 *
	 * @return string
	 */
	public static function table_leads(): string {
		global $wpdb;
		return $wpdb->prefix . 's2swp_leads';
	}

	/**
	 * Create or upgrade all plugin SQL tables via dbDelta().
	 *
	 * Tables are initialized completely empty (zero hardcoded demo rows).
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$analytics_table = self::table_analytics();
		$counters_table  = self::table_counters();
		$leads_table     = self::table_leads();

		// 1. Cookieless aggregated analytics (NO IP addresses, NO cookies, NO PII).
		$sql_analytics = "CREATE TABLE {$analytics_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			stat_date DATE NOT NULL,
			post_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			network VARCHAR(40) NOT NULL,
			position VARCHAR(40) NOT NULL DEFAULT 'inline',
			device VARCHAR(16) NOT NULL DEFAULT 'desktop',
			clicks INT(11) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_stat (stat_date, post_id, network, position, device),
			KEY idx_date (stat_date),
			KEY idx_post (post_id),
			KEY idx_network (network)
		) {$charset_collate};";

		// 2. Hybrid first-party + API share counters with Share Recovery support.
		$sql_counters = "CREATE TABLE {$counters_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			url_hash CHAR(64) NOT NULL,
			network VARCHAR(40) NOT NULL,
			local_count INT(11) UNSIGNED NOT NULL DEFAULT 0,
			api_count INT(11) UNSIGNED NOT NULL DEFAULT 0,
			recovered_count INT(11) UNSIGNED NOT NULL DEFAULT 0,
			total_count INT(11) UNSIGNED NOT NULL DEFAULT 0,
			last_synced DATETIME NULL DEFAULT NULL,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_post_network (post_id, url_hash, network),
			KEY idx_post_id (post_id),
			KEY idx_network (network),
			KEY idx_last_synced (last_synced)
		) {$charset_collate};";

		// 3. Lead capture / subscribe form entries (no IP stored).
		$sql_leads = "CREATE TABLE {$leads_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(190) NOT NULL,
			name VARCHAR(120) NOT NULL DEFAULT '',
			source_post_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			source_context VARCHAR(60) NOT NULL DEFAULT 'after_share',
			consent TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_email (email),
			KEY idx_created (created_at),
			KEY idx_source (source_post_id)
		) {$charset_collate};";

		dbDelta( $sql_analytics );
		dbDelta( $sql_counters );
		dbDelta( $sql_leads );

		update_option( self::DB_VERSION_OPTION, S2SWP_DB_VERSION, false );
	}

	/**
	 * Ensure tables exist and match current DB version (runs on plugin updates).
	 *
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		$installed_version = (string) get_option( self::DB_VERSION_OPTION, '' );
		if ( version_compare( $installed_version, S2SWP_DB_VERSION, '<' ) ) {
			self::create_tables();
		}
	}

	/**
	 * Drop all custom plugin tables (called only from uninstall.php when opted in).
	 *
	 * @return void
	 */
	public static function drop_tables(): void {
		global $wpdb;

		$tables = array(
			self::table_analytics(),
			self::table_counters(),
			self::table_leads(),
		);

		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
		}

		delete_option( self::DB_VERSION_OPTION );
	}

	/**
	 * Verify whether all three plugin tables exist in the database.
	 *
	 * @return array<string, bool>
	 */
	public static function get_tables_status(): array {
		global $wpdb;

		$map    = array(
			'analytics' => self::table_analytics(),
			'counters'  => self::table_counters(),
			'leads'     => self::table_leads(),
		);
		$status = array();

		foreach ( $map as $key => $table_name ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$found          = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
			$status[ $key ] = ( $found === $table_name );
		}

		return $status;
	}
}
