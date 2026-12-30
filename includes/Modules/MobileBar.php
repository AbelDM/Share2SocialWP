<?php
/**
 * Mobile Fixed Bottom Bar with Native Web Share API (navigator.share) & WhatsApp CTA.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Assets;
use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MobileBar
 */
final class MobileBar {

	/**
	 * Register hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'wp_footer', array( $this, 'render_mobile_bar' ), 25 );
	}

	/**
	 * Render the fixed mobile bottom bar on singular post types.
	 *
	 * @return void
	 */
	public function render_mobile_bar(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}

		if ( ! Options::get( 'positions.mobile_bar', true ) ) {
			return;
		}

		$post_types = (array) Options::get( 'post_types', array( 'post' ) );
		if ( ! is_singular( $post_types ) ) {
			return;
		}

		$use_web_share = (bool) Options::get( 'mobile_use_web_share', true );
		$whatsapp_cta  = (bool) Options::get( 'mobile_whatsapp_cta', true );
		$dark_mode     = (string) Options::get( 'dark_mode', 'auto' );
		$context       = ShareButtons::resolve_context();
		$networks      = (array) Options::get( 'networks', array( 'facebook', 'x', 'whatsapp', 'telegram' ) );

		Assets::request( $use_web_share );

		// Pick up to 3 compact quick-share icons (excluding whatsapp if featured as CTA).
		$quick_networks = array();
		foreach ( $networks as $slug ) {
			if ( $whatsapp_cta && 'whatsapp' === $slug ) {
				continue;
			}
			if ( count( $quick_networks ) >= 3 ) {
				break;
			}
			$quick_networks[] = $slug;
		}

		echo '<nav class="s2swp-mobile-bar" data-theme="' . esc_attr( $dark_mode ) . '"';
		echo ' data-post-id="' . esc_attr( (string) $context['post_id'] ) . '"';
		echo ' data-position="mobile_bar"';
		echo ' data-url="' . esc_url( $context['url'] ) . '"';
		echo ' data-title="' . esc_attr( $context['title'] ) . '"';
		echo ' aria-label="' . esc_attr__( 'Barra móvil para compartir', 'share2socialwp' ) . '">';

		// Highlighted WhatsApp CTA button.
		if ( $whatsapp_cta ) {
			$wa_url = Networks::build_share_url( 'whatsapp', $context );
			echo '<a class="s2swp-mobile-cta s2swp-net-whatsapp" href="' . esc_url( $wa_url ) . '"';
			echo ' target="_blank" rel="' . esc_attr( Security::get_external_rel() ) . '"';
			echo ' data-s2swp-network="whatsapp" data-s2swp-action="0">';
			echo Networks::get_svg( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span>' . esc_html__( 'WhatsApp', 'share2socialwp' ) . '</span>';
			echo '</a>';
		}

		// Secondary compact icons.
		foreach ( $quick_networks as $slug ) {
			echo ShareButtons::render_button( $slug, $context, 0, false, false, 999999 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		// Native Web Share API trigger (Android / iOS share sheet).
		if ( $use_web_share ) {
			echo '<button type="button" class="s2swp-mobile-native" data-s2swp-webshare="1"';
			echo ' data-url="' . esc_url( $context['url'] ) . '"';
			echo ' data-title="' . esc_attr( $context['title'] ) . '"';
			echo ' aria-label="' . esc_attr__( 'Compartir nativo', 'share2socialwp' ) . '">';
			echo Networks::get_svg( 'web_share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span>' . esc_html__( 'Compartir', 'share2socialwp' ) . '</span>';
			echo '</button>';
		}

		echo '</nav>';
	}
}
