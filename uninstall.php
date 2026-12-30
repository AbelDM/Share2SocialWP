<?php
/**
 * Clean uninstall routine for Share2SocialWP.
 *
 * Removes custom tables, options, and transients ONLY if the administrator
 * explicitly enabled "delete_data_uninstall" in plugin settings.
 *
 * @package Share2SocialWP
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

define( 'S2SWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'S2SWP_OPTION_KEY', 's2swp_settings' );
define( 'S2SWP_DB_VERSION', '1.0.0' );

$s2swp_settings = get_option( S2SWP_OPTION_KEY, array() );
$should_delete  = is_array( $s2swp_settings ) && ! empty( $s2swp_settings['delete_data_uninstall'] );

if ( ! $should_delete ) {
	return;
}

require_once S2SWP_PLUGIN_DIR . 'includes/Autoloader.php';
\Share2SocialWP\Autoloader::register();

\Share2SocialWP\Core\Database::drop_tables();

delete_option( S2SWP_OPTION_KEY );
delete_transient( 's2swp_update_check' );
