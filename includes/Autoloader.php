<?php
/**
 * PSR-4 Autoloader for Share2SocialWP.
 *
 * @package Share2SocialWP
 */

declare(strict_types=1);

namespace Share2SocialWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Autoloader
 *
 * Maps the Share2SocialWP\ namespace to the includes/ directory, with
 * explicit support for WordPress-style class filenames where required.
 */
final class Autoloader {

	/**
	 * Namespace prefix.
	 *
	 * @var string
	 */
	private const PREFIX = 'Share2SocialWP\\';

	/**
	 * Explicit class-to-file map for WordPress-named class files.
	 *
	 * @var array<string, string>
	 */
	private const CLASS_MAP = array(
		'Share2SocialWP\\Core\\Updater'      => 'Core/class-s2swp-updater.php',
		'Share2SocialWP\\Modules\\WPBakery'  => 'Modules/class-s2swp-wpbakery.php',
	);

	/**
	 * Whether the autoloader has been registered.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Register the PSR-4 autoloader.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( self::$registered ) {
			return;
		}

		spl_autoload_register( array( self::class, 'autoload' ) );
		self::$registered = true;
	}

	/**
	 * Autoload a class by its fully-qualified name.
	 *
	 * @param string $class Fully-qualified class name.
	 * @return void
	 */
	public static function autoload( string $class ): void {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return;
		}

		$base_dir = S2SWP_PLUGIN_DIR . 'includes/';

		if ( isset( self::CLASS_MAP[ $class ] ) ) {
			$mapped_file = $base_dir . self::CLASS_MAP[ $class ];
			if ( is_readable( $mapped_file ) ) {
				require_once $mapped_file;
			}
			return;
		}

		$relative_class = substr( $class, strlen( self::PREFIX ) );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
