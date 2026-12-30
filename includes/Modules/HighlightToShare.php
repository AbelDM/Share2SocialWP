<?php
/**
 * Highlight to Share (Contextual Text Citation) module.
 *
 * Detects when a reader selects text inside post content and displays a
 * lightweight floating micro-toolbar with X (Twitter), WhatsApp, and Copy Quote.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Assets;
use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HighlightToShare
 */
final class HighlightToShare {

	/**
	 * Register hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'wp_footer', array( $this, 'render_toolbar' ), 28 );
	}

	/**
	 * Render the hidden floating highlight micro-toolbar on singular posts.
	 *
	 * @return void
	 */
	public function render_toolbar(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}

		if ( ! Options::get( 'highlight_to_share', false ) ) {
			return;
		}

		$post_types = (array) Options::get( 'post_types', array( 'post' ) );
		if ( ! is_singular( $post_types ) ) {
			return;
		}

		Assets::request( true );

		$context = ShareButtons::resolve_context();
		$via     = (string) Options::get( 'twitter_handle', '' );
		$nets    = (array) Options::get( 'highlight_networks', array( 'x', 'whatsapp', 'copy' ) );

		echo '<div id="s2swp-highlight-bar" class="s2swp-highlight-bar" hidden role="toolbar"';
		echo ' data-post-id="' . esc_attr( (string) $context['post_id'] ) . '"';
		echo ' data-url="' . esc_url( $context['url'] ) . '"';
		echo ' data-via="' . esc_attr( $via ) . '"';
		echo ' aria-label="' . esc_attr__( 'Compartir texto seleccionado', 'share2socialwp' ) . '">';

		foreach ( $nets as $slug ) {
			if ( ! in_array( $slug, array( 'x', 'whatsapp', 'copy' ), true ) ) {
				continue;
			}
			$net   = Networks::get( $slug );
			$label = $net ? (string) $net['label'] : ucfirst( $slug );
			echo '<button type="button" class="s2swp-hl-btn" data-s2swp-hl="' . esc_attr( $slug ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">';
			echo Networks::get_svg( $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</button>';
		}

		echo '</div>';
	}
}
