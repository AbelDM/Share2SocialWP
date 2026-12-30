<?php
/**
 * WooCommerce product page share buttons integration.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WooCommerce
 */
final class WooCommerce {

	/**
	 * Allowed WooCommerce single product hooks.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_HOOKS = array(
		'woocommerce_after_add_to_cart_button',
		'woocommerce_after_add_to_cart_form',
		'woocommerce_share',
		'woocommerce_single_product_summary',
	);

	/**
	 * Register WooCommerce integration hook when enabled.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		if ( ! Options::get( 'positions.woocommerce', false ) ) {
			return;
		}

		$hook = (string) Options::get( 'woocommerce_hook', 'woocommerce_after_add_to_cart_button' );
		if ( ! in_array( $hook, self::ALLOWED_HOOKS, true ) ) {
			$hook = 'woocommerce_after_add_to_cart_button';
		}

		$priority = ( 'woocommerce_single_product_summary' === $hook ) ? 35 : 15;
		$loader->add_action( $hook, array( $this, 'render_product_share' ), $priority );
	}

	/**
	 * Render share buttons on a WooCommerce single product page.
	 *
	 * @return void
	 */
	public function render_product_share(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		echo '<div class="s2swp-woo-wrap">';
		echo ShareButtons::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'position' => 'woocommerce',
				'size'     => 'sm',
			)
		);
		echo '</div>';
	}
}
