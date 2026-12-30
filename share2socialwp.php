<?php
/**
 * Plugin Name:       Share2SocialWP
 * Plugin URI:        https://wa.me/51994447715
 * Description:       Plugin autónomo, ultraligero y cookieless de botones de compartir en redes sociales, contadores híbridos, herramientas de conversión y analítica privada para WordPress.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      8.1
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       share2socialwp
 * Domain Path:       /languages
 *
 * @package Share2SocialWP
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'S2SWP_VERSION', '1.0.1' );
define( 'S2SWP_DB_VERSION', '1.0.0' );
define( 'S2SWP_PLUGIN_SLUG', 'share2socialwp' );
define( 'S2SWP_OPTION_KEY', 's2swp_settings' );
define( 'S2SWP_PLUGIN_FILE', __FILE__ );
define( 'S2SWP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'S2SWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'S2SWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Minimum PHP & WordPress runtime check.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-error"><p><strong>Share2SocialWP:</strong> %s</p></div>',
				esc_html__( 'Requiere PHP 8.1 o superior. Actualiza tu versión de PHP para activar el plugin.', 'share2socialwp' )
			);
		}
	);
	return;
}

require_once S2SWP_PLUGIN_DIR . 'includes/Autoloader.php';
\Share2SocialWP\Autoloader::register();

/**
 * Plugin activation routine.
 *
 * Creates clean, empty SQL tables and stores default options without demo data.
 *
 * @return void
 */
function s2swp_activate(): void {
	global $wp_version;

	if ( version_compare( (string) $wp_version, '6.2', '<' ) ) {
		deactivate_plugins( S2SWP_PLUGIN_BASENAME );
		wp_die(
			esc_html__( 'Share2SocialWP requiere WordPress 6.2 o superior.', 'share2socialwp' ),
			esc_html__( 'Requisitos no cumplidos', 'share2socialwp' ),
			array( 'back_link' => true )
		);
	}

	\Share2SocialWP\Core\Database::create_tables();
	\Share2SocialWP\Core\Options::initialize_defaults();
}
register_activation_hook( __FILE__, 's2swp_activate' );

/**
 * Plugin deactivation routine.
 *
 * Clears scheduled WP-Cron hooks and temporary transients while preserving user data.
 *
 * @return void
 */
function s2swp_deactivate(): void {
	$cron_hooks = array(
		's2swp_sync_counters',
		's2swp_cleanup_analytics',
	);

	foreach ( $cron_hooks as $hook ) {
		$timestamp = wp_next_scheduled( $hook );
		if ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, $hook );
		}
	}

	delete_transient( \Share2SocialWP\Core\Updater::TRANSIENT_KEY );
}
register_deactivation_hook( __FILE__, 's2swp_deactivate' );

/**
 * Return the main Share2SocialWP plugin instance.
 *
 * @return \Share2SocialWP\Core\Plugin
 */
function s2swp(): \Share2SocialWP\Core\Plugin {
	return \Share2SocialWP\Core\Plugin::instance();
}

// Boot the plugin once WordPress plugins are loaded.
add_action(
	'plugins_loaded',
	static function (): void {
		s2swp()->boot();
	},
	10
);
