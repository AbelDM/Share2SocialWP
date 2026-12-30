<?php
/**
 * Main plugin orchestrator (Singleton) for Share2SocialWP.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

use Share2SocialWP\Admin\AdminController;
use Share2SocialWP\Modules\Analytics;
use Share2SocialWP\Modules\ClickToTweet;
use Share2SocialWP\Modules\Counters;
use Share2SocialWP\Modules\FloatingBar;
use Share2SocialWP\Modules\HighlightToShare;
use Share2SocialWP\Modules\MobileBar;
use Share2SocialWP\Modules\ShareButtons;
use Share2SocialWP\Modules\Shortcodes;
use Share2SocialWP\Modules\SocialFollowers;
use Share2SocialWP\Modules\SocialMeta;
use Share2SocialWP\Modules\SubscribeForms;
use Share2SocialWP\Modules\WooCommerce;
use Share2SocialWP\Modules\WPBakery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Hook loader instance.
	 *
	 * @var Loader
	 */
	private Loader $loader;

	/**
	 * Assets controller instance.
	 *
	 * @var Assets
	 */
	private Assets $assets;

	/**
	 * GitHub updater instance.
	 *
	 * @var Updater
	 */
	private Updater $updater;

	/**
	 * Return the singleton instance of Plugin.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->loader  = new Loader();
		$this->assets  = new Assets();
		$this->updater = new Updater();
	}

	/**
	 * Boot core services and register hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		$this->loader->add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		$this->loader->add_action( 'init', array( Database::class, 'maybe_upgrade' ), 5 );

		$this->assets->register( $this->loader );
		$this->updater->register( $this->loader );

		if ( is_admin() ) {
			( new AdminController( $this->updater ) )->register( $this->loader );
		}

		// Phase 2, 3 & 4: Core frontend engine, conversion tools, builders & analytics.
		( new Counters() )->register( $this->loader );
		( new Analytics() )->register( $this->loader );
		( new ShareButtons() )->register( $this->loader );
		( new FloatingBar() )->register( $this->loader );
		( new MobileBar() )->register( $this->loader );
		( new WooCommerce() )->register( $this->loader );
		( new HighlightToShare() )->register( $this->loader );
		( new ClickToTweet() )->register( $this->loader );
		( new SocialFollowers() )->register( $this->loader );
		( new SubscribeForms() )->register( $this->loader );
		( new SocialMeta() )->register( $this->loader );
		( new Shortcodes() )->register( $this->loader );
		( new WPBakery() )->register( $this->loader );

		$this->loader->run();
	}

	/**
	 * Load plugin translation files.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'share2socialwp',
			false,
			dirname( S2SWP_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Access the core Hook Loader.
	 *
	 * @return Loader
	 */
	public function loader(): Loader {
		return $this->loader;
	}

	/**
	 * Access the Assets controller.
	 *
	 * @return Assets
	 */
	public function assets(): Assets {
		return $this->assets;
	}

	/**
	 * Access the GitHub Updater.
	 *
	 * @return Updater
	 */
	public function updater(): Updater {
		return $this->updater;
	}
}
