<?php
/**
 * Strict conditional asset loader and Zero-JS controller.
 *
 * Ensures zero frontend bloat: CSS and deferred JS are enqueued ONLY when
 * the current view renders an active position, shortcode, or Gutenberg block.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Assets
 */
final class Assets {

	/**
	 * Flag set by modules/shortcodes/blocks when frontend CSS is required.
	 *
	 * @var bool
	 */
	private static bool $needs_css = false;

	/**
	 * Flag set when interactive frontend JS is required (breaks Zero-JS only when needed).
	 *
	 * @var bool
	 */
	private static bool $needs_js = false;

	/**
	 * Whether wp_localize_script has already been attached to s2swp-frontend.
	 *
	 * @var bool
	 */
	private static bool $js_localized = false;

	/**
	 * Register asset hooks on the loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ), 5 );
		$loader->add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_frontend_assets' ), 20 );
		$loader->add_action( 'wp_footer', array( $this, 'ensure_footer_assets' ), 18 );
		$loader->add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 10, 2 );
	}

	/**
	 * Safety net before wp_print_footer_scripts (priority 20) to guarantee
	 * late-requested styles and interactive scripts are always printed.
	 *
	 * @return void
	 */
	public function ensure_footer_assets(): void {
		if ( is_admin() ) {
			return;
		}
		if ( self::$needs_css && wp_style_is( 's2swp-frontend', 'registered' ) && ! wp_style_is( 's2swp-frontend', 'enqueued' ) ) {
			wp_enqueue_style( 's2swp-frontend' );
		}
		if ( self::$needs_js && wp_script_is( 's2swp-frontend', 'registered' ) && ! wp_script_is( 's2swp-frontend', 'enqueued' ) ) {
			self::localize_frontend_script();
			wp_enqueue_script( 's2swp-frontend' );
		}
	}

	/**
	 * Signal that the current page requires plugin styles (and optionally JS).
	 *
	 * Safely enqueues on-demand if called after wp_enqueue_scripts (e.g. inside
	 * shortcodes, widgets, or WooCommerce hooks).
	 *
	 * @param bool $requires_js Whether interactive JS is needed.
	 * @return void
	 */
	public static function request( bool $requires_js = false ): void {
		self::$needs_css = true;
		if ( $requires_js ) {
			self::$needs_js = true;
		}

		if ( did_action( 'wp_enqueue_scripts' ) && ! is_admin() ) {
			if ( wp_style_is( 's2swp-frontend', 'registered' ) && ! wp_style_is( 's2swp-frontend', 'enqueued' ) ) {
				wp_enqueue_style( 's2swp-frontend' );
			}
			if ( self::$needs_js && wp_script_is( 's2swp-frontend', 'registered' ) && ! wp_script_is( 's2swp-frontend', 'enqueued' ) ) {
				self::localize_frontend_script();
				wp_enqueue_script( 's2swp-frontend' );
			}
		}
	}

	/**
	 * Attach minimal configuration object to the deferred frontend script.
	 *
	 * @return void
	 */
	private static function localize_frontend_script(): void {
		if ( self::$js_localized ) {
			return;
		}

		$options = Options::all();
		wp_localize_script(
			's2swp-frontend',
			's2swpConfig',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => Security::create_nonce( 'frontend_share' ),
				'countersEnabled' => ! empty( $options['counters_enabled'] ),
				'trackAnalytics'  => ! empty( $options['analytics_enabled'] ),
				'onImageEnabled'  => ! empty( $options['positions']['on_image'] ),
				'printSelector'   => (string) ( $options['print_selector'] ?? '' ),
				'siteName'        => (string) get_bloginfo( 'name' ),
				'i18n'            => array(
					'copied'       => __( 'Enlace copiado al portapapeles', 'share2socialwp' ),
					'quoteCopied'  => __( 'Cita copiada al portapapeles', 'share2socialwp' ),
					'couponCopied' => __( 'Cupón copiado al portapapeles', 'share2socialwp' ),
					'copyError'    => __( 'No se pudo copiar', 'share2socialwp' ),
					'sending'      => __( 'Enviando...', 'share2socialwp' ),
					'pdfHint'      => __( 'Selecciona "Guardar como PDF" en la ventana de impresión', 'share2socialwp' ),
					'sourceLabel'  => __( 'Fuente:', 'share2socialwp' ),
				),
			)
		);
		self::$js_localized = true;
	}

	/**
	 * Register (without enqueuing) frontend styles and scripts.
	 *
	 * @return void
	 */
	public function register_frontend_assets(): void {
		$css_path = S2SWP_PLUGIN_DIR . 'public/css/share2socialwp.css';
		$js_path  = S2SWP_PLUGIN_DIR . 'public/js/share2socialwp.js';

		if ( file_exists( $css_path ) ) {
			wp_register_style(
				's2swp-frontend',
				S2SWP_PLUGIN_URL . 'public/css/share2socialwp.css',
				array(),
				S2SWP_VERSION
			);
		}

		if ( file_exists( $js_path ) ) {
			wp_register_script(
				's2swp-frontend',
				S2SWP_PLUGIN_URL . 'public/js/share2socialwp.js',
				array(),
				S2SWP_VERSION,
				true
			);
		}
	}

	/**
	 * Conditionally enqueue frontend assets based on active positions, shortcodes, or blocks.
	 *
	 * @return void
	 */
	public function maybe_enqueue_frontend_assets(): void {
		if ( is_admin() ) {
			return;
		}

		if ( $this->current_view_has_widgets() ) {
			self::$needs_css = true;
		}

		if ( ! self::$needs_css ) {
			return;
		}

		if ( wp_style_is( 's2swp-frontend', 'registered' ) ) {
			wp_enqueue_style( 's2swp-frontend' );
		}

		if ( $this->should_load_frontend_js() && wp_script_is( 's2swp-frontend', 'registered' ) ) {
			self::localize_frontend_script();
			wp_enqueue_script( 's2swp-frontend' );
		}
	}

	/**
	 * Determine if the current frontend page has an active share position, shortcode, or block.
	 *
	 * @return bool
	 */
	public function current_view_has_widgets(): bool {
		$options    = Options::all();
		$positions  = (array) ( $options['positions'] ?? array() );
		$post_types = (array) ( $options['post_types'] ?? array( 'post' ) );

		// Check if any global/singular position is enabled on a matching post type.
		$has_any_position = in_array( true, $positions, true );

		if ( $has_any_position && is_singular( $post_types ) ) {
			return true;
		}

		if ( ! empty( $positions['in_excerpt'] ) && ( is_home() || is_archive() || is_search() ) ) {
			return true;
		}

		if ( ! empty( $positions['woocommerce'] ) && function_exists( 'is_product' ) && is_product() ) {
			return true;
		}

		// Inspect current post content for plugin shortcodes or Gutenberg blocks.
		$post = get_post();
		if ( $post instanceof \WP_Post ) {
			$content = $post->post_content;
			if (
				has_shortcode( $content, 'share2socialwp' )
				|| has_shortcode( $content, 's2swp_quote' )
				|| has_shortcode( $content, 's2swp_followers' )
				|| has_shortcode( $content, 's2swp_subscribe' )
				|| has_block( 'share2socialwp/share-buttons', $post )
				|| has_block( 'share2socialwp/click-to-tweet', $post )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Decide whether interactive JS must be loaded (respects Zero-JS default).
	 *
	 * JS is ONLY loaded when at least one interactive feature is active:
	 * - Explicit request from a rendered module
	 * - Copy link button active
	 * - More networks modal/inline toggle enabled
	 * - Hybrid counters or cookieless analytics tracking enabled
	 * - Mobile Web Share API bar, Floating FAB, Fly-in, Exit-Intent Popup, or Image Hover share
	 * - Highlight to Share or After Share Actions enabled
	 *
	 * @return bool
	 */
	public function should_load_frontend_js(): bool {
		if ( self::$needs_js ) {
			return true;
		}

		$options = Options::all();

		if ( empty( $options['zero_js_mode'] ) ) {
			return true;
		}

		$networks  = (array) ( $options['networks'] ?? array() );
		$positions = (array) ( $options['positions'] ?? array() );

		$interactive_triggers = array(
			in_array( 'copy', $networks, true ),
			in_array( 'print', $networks, true ),
			in_array( 'pdf', $networks, true ),
			! empty( $options['more_button_enabled'] ),
			! empty( $options['counters_enabled'] ),
			! empty( $options['analytics_enabled'] ),
			! empty( $options['highlight_to_share'] ),
			! empty( $options['after_share_enabled'] ),
			( ! empty( $positions['mobile_bar'] ) && ! empty( $options['mobile_use_web_share'] ) ),
			! empty( $positions['floating_fab'] ),
			! empty( $positions['fly_in'] ),
			! empty( $positions['exit_popup'] ),
			! empty( $positions['on_image'] ),
			( ! empty( $positions['floating_bar'] ) && ! empty( $options['floating_hide_footer'] ) ),
		);

		return in_array( true, $interactive_triggers, true );
	}

	/**
	 * Ensure the frontend script tag carries the defer attribute on WP versions < 6.3.
	 *
	 * @param string $tag    Generated script HTML tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function add_defer_attribute( string $tag, string $handle ): string {
		if ( 's2swp-frontend' !== $handle ) {
			return $tag;
		}

		if ( str_contains( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src=', ' defer src=', $tag );
	}
}
