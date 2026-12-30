<?php
/**
 * Floating display positions module:
 * - Floating Sidebar (left/right, optional hide on mobile & hide on footer)
 * - Floating Circular Expandable FAB
 * - Scroll-triggered Fly-in card
 * - Exit-Intent / timed Pop-up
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
 * Class FloatingBar
 */
final class FloatingBar {

	/**
	 * Register hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'wp_footer', array( $this, 'render_floating_positions' ), 20 );
	}

	/**
	 * Render enabled floating widgets on allowed singular post types.
	 *
	 * @return void
	 */
	public function render_floating_positions(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}

		$post_types = (array) Options::get( 'post_types', array( 'post' ) );
		if ( ! is_singular( $post_types ) ) {
			return;
		}

		$positions = (array) Options::get( 'positions', array() );

		if ( ! empty( $positions['floating_bar'] ) ) {
			$this->render_sidebar();
		}

		if ( ! empty( $positions['floating_fab'] ) ) {
			$this->render_fab();
		}

		if ( ! empty( $positions['fly_in'] ) ) {
			$this->render_fly_in();
		}

		if ( ! empty( $positions['exit_popup'] ) ) {
			$this->render_exit_popup();
		}
	}

	/**
	 * Render the left/right floating vertical sidebar.
	 *
	 * @return void
	 */
	private function render_sidebar(): void {
		$side        = 'right' === Options::get( 'floating_side', 'left' ) ? 'right' : 'left';
		$hide_mobile = (bool) Options::get( 'floating_hide_mobile', true );
		$hide_footer = (bool) Options::get( 'floating_hide_footer', true );

		Assets::request( $hide_footer );

		$classes = array(
			's2swp-floating-sidebar',
			's2swp-side-' . $side,
		);
		if ( $hide_mobile ) {
			$classes[] = 's2swp-hide-mobile';
		}

		echo '<aside class="' . esc_attr( implode( ' ', $classes ) ) . '" data-hide-footer="' . ( $hide_footer ? '1' : '0' ) . '" aria-label="' . esc_attr__( 'Barra flotante para compartir', 'share2socialwp' ) . '">';
		echo ShareButtons::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'position'    => 'floating_bar',
				'vertical'    => true,
				'show_labels' => false,
				'align'       => 'center',
			)
		);
		echo '</aside>';
	}

	/**
	 * Render the circular expandable floating action button (FAB).
	 *
	 * @return void
	 */
	private function render_fab(): void {
		Assets::request( true );
		$dark = (string) Options::get( 'dark_mode', 'auto' );

		echo '<div class="s2swp-fab" data-theme="' . esc_attr( $dark ) . '">';
		echo '<div class="s2swp-fab-panel" hidden>';
		echo ShareButtons::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'position'    => 'floating_fab',
				'vertical'    => true,
				'show_labels' => false,
				'size'        => 'sm',
				'more_button' => false,
			)
		);
		echo '</div>';
		echo '<button type="button" class="s2swp-fab-trigger" aria-expanded="false" aria-label="' . esc_attr__( 'Abrir opciones para compartir', 'share2socialwp' ) . '">';
		echo Networks::get_svg( 'web_share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</button>';
		echo '</div>';
	}

	/**
	 * Render the scroll-triggered Fly-in share box.
	 *
	 * @return void
	 */
	private function render_fly_in(): void {
		Assets::request( true );
		$dark = (string) Options::get( 'dark_mode', 'auto' );

		echo '<div class="s2swp-flyin" data-theme="' . esc_attr( $dark ) . '" hidden role="complementary" aria-label="' . esc_attr__( 'Comparte este contenido', 'share2socialwp' ) . '">';
		echo '<button type="button" class="s2swp-flyin-close" data-s2swp-dismiss="flyin" aria-label="' . esc_attr__( 'Cerrar', 'share2socialwp' ) . '">&times;</button>';
		echo '<p class="s2swp-flyin-title">' . esc_html__( '¿Te resultó útil? Compártelo', 'share2socialwp' ) . '</p>';
		echo ShareButtons::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'position'    => 'fly_in',
				'size'        => 'sm',
				'show_labels' => false,
				'more_button' => false,
				'show_total'  => false,
			)
		);
		echo '</div>';
	}

	/**
	 * Render the Exit-Intent / timed Pop-up share dialog.
	 *
	 * @return void
	 */
	private function render_exit_popup(): void {
		Assets::request( true );
		$dark = (string) Options::get( 'dark_mode', 'auto' );

		echo '<div id="s2swp-exit-popup" class="s2swp-modal s2swp-exit-popup" data-theme="' . esc_attr( $dark ) . '" hidden role="dialog" aria-modal="true" aria-labelledby="s2swp-exit-title">';
		echo '<div class="s2swp-modal-backdrop" data-s2swp-close></div>';
		echo '<div class="s2swp-modal-dialog s2swp-exit-dialog">';
		echo '<button type="button" class="s2swp-modal-close" data-s2swp-close aria-label="' . esc_attr__( 'Cerrar', 'share2socialwp' ) . '">&times;</button>';
		echo '<h3 id="s2swp-exit-title" class="s2swp-modal-title">' . esc_html__( '¡Antes de irte, comparte este artículo!', 'share2socialwp' ) . '</h3>';
		echo '<p class="s2swp-exit-desc">' . esc_html__( 'Ayuda a que más personas descubran este contenido.', 'share2socialwp' ) . '</p>';
		echo ShareButtons::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'position'    => 'exit_popup',
				'align'       => 'center',
				'show_labels' => true,
				'more_button' => false,
			)
		);
		echo '</div></div>';
	}
}
