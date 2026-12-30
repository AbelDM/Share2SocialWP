<?php
/**
 * After Share Actions & Cookieless Lead Capture / Subscribe Forms module.
 *
 * Displays configurable post-share conversion modal (Thank-you message, Discount
 * coupon, or Compact Subscribe Form) and stores leads cleanly in {prefix}s2swp_leads
 * without storing visitor IP addresses or setting cookies.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Assets;
use Share2SocialWP\Core\Database;
use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SubscribeForms
 */
final class SubscribeForms {

	/**
	 * Register hooks and shortcode with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		add_shortcode( 's2swp_subscribe', array( $this, 'shortcode_callback' ) );

		$loader->add_action( 'wp_footer', array( $this, 'render_after_share_modal' ), 32 );
		$loader->add_action( 'wp_ajax_s2swp_subscribe', array( $this, 'ajax_subscribe' ) );
		$loader->add_action( 'wp_ajax_nopriv_s2swp_subscribe', array( $this, 'ajax_subscribe' ) );
	}

	/**
	 * Shortcode [s2swp_subscribe] for embedding a compact lead capture form anywhere.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_callback( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'title'   => __( 'Suscríbete para recibir nuevos artículos', 'share2socialwp' ),
				'button'  => __( 'Suscribirme', 'share2socialwp' ),
				'context' => 'shortcode',
			),
			is_array( $atts ) ? $atts : array(),
			's2swp_subscribe'
		);

		Assets::request( true );

		$dark    = (string) Options::get( 'dark_mode', 'auto' );
		$post_id = (int) get_the_ID();

		return '<div class="s2swp-subscribe-box" data-theme="' . esc_attr( $dark ) . '">'
			. '<p class="s2swp-subscribe-title">' . esc_html( (string) $atts['title'] ) . '</p>'
			. self::render_form_markup( $post_id, sanitize_key( (string) $atts['context'] ), (string) $atts['button'] )
			. '</div>';
	}

	/**
	 * Render the After Share Actions modal in wp_footer when enabled.
	 *
	 * @return void
	 */
	public function render_after_share_modal(): void {
		if ( is_admin() || is_feed() || ! Options::get( 'after_share_enabled', false ) ) {
			return;
		}

		$post_types = (array) Options::get( 'post_types', array( 'post' ) );
		if ( ! is_singular( $post_types ) ) {
			return;
		}

		Assets::request( true );

		$type    = (string) Options::get( 'after_share_type', 'message' );
		$title   = (string) Options::get( 'after_share_title', '' );
		$message = (string) Options::get( 'after_share_message', '' );
		$coupon  = (string) Options::get( 'after_share_coupon', '' );
		$dark    = (string) Options::get( 'dark_mode', 'auto' );
		$post_id = (int) get_the_ID();

		if ( '' === $title ) {
			$title = __( '¡Gracias por compartir!', 'share2socialwp' );
		}

		echo '<div id="s2swp-after-share-modal" class="s2swp-modal" data-theme="' . esc_attr( $dark ) . '" hidden role="dialog" aria-modal="true" aria-labelledby="s2swp-after-title">';
		echo '<div class="s2swp-modal-backdrop" data-s2swp-close></div>';
		echo '<div class="s2swp-modal-dialog s2swp-after-dialog">';
		echo '<button type="button" class="s2swp-modal-close" data-s2swp-close aria-label="' . esc_attr__( 'Cerrar', 'share2socialwp' ) . '">&times;</button>';
		echo '<h3 id="s2swp-after-title" class="s2swp-modal-title">' . esc_html( $title ) . '</h3>';

		if ( '' !== $message ) {
			echo '<div class="s2swp-after-message">' . wp_kses_post( wpautop( $message ) ) . '</div>';
		}

		if ( 'coupon' === $type && '' !== $coupon ) {
			echo '<div class="s2swp-coupon-box">';
			echo '<code class="s2swp-coupon-code">' . esc_html( $coupon ) . '</code>';
			echo '<button type="button" class="s2swp-coupon-copy" data-s2swp-copy-text="' . esc_attr( $coupon ) . '">' . esc_html__( 'Copiar cupón', 'share2socialwp' ) . '</button>';
			echo '</div>';
		} elseif ( 'subscribe' === $type ) {
			echo self::render_form_markup( $post_id, 'after_share', __( 'Suscribirme', 'share2socialwp' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</div></div>';
	}

	/**
	 * Build reusable compact subscribe form HTML.
	 *
	 * @param int    $post_id Source post ID.
	 * @param string $context Context identifier (after_share | shortcode).
	 * @param string $btn_txt Submit button text.
	 * @return string
	 */
	private static function render_form_markup( int $post_id, string $context, string $btn_txt ): string {
		$html  = '<form class="s2swp-lead-form" data-post-id="' . esc_attr( (string) $post_id ) . '" data-context="' . esc_attr( $context ) . '">';
		$html .= '<input type="text" name="name" class="s2swp-lead-input" placeholder="' . esc_attr__( 'Tu nombre (opcional)', 'share2socialwp' ) . '" maxlength="120" />';
		$html .= '<input type="email" name="email" class="s2swp-lead-input" placeholder="' . esc_attr__( 'Tu correo electrónico', 'share2socialwp' ) . '" required maxlength="190" />';
		$html .= '<button type="submit" class="s2swp-lead-submit">' . esc_html( $btn_txt ) . '</button>';
		$html .= '<p class="s2swp-lead-status" aria-live="polite"></p>';
		$html .= '</form>';
		return $html;
	}

	/**
	 * AJAX handler for storing a new lead in {prefix}s2swp_leads (zero IP, prepared SQL).
	 *
	 * @return void
	 */
	public function ajax_subscribe(): void {
		Security::verify_ajax( 'frontend_share', 'nonce', false );

		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( (string) $_POST['context'] ) ) : 'after_share';

		if ( '' === $email || ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Ingresa un correo electrónico válido.', 'share2socialwp' ) ),
				400
			);
		}

		global $wpdb;
		$table = Database::table_leads();
		$now   = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO `{$table}` (email, name, source_post_id, source_context, consent, created_at)
				 VALUES (%s, %s, %d, %s, 1, %s)
				 ON DUPLICATE KEY UPDATE name = IF(%s <> '', %s, name)",
				$email,
				$name,
				$post_id,
				$context,
				$now,
				$name,
				$name
			)
		);

		if ( false === $inserted ) {
			wp_send_json_error(
				array( 'message' => __( 'No se pudo guardar tu suscripción. Intenta nuevamente.', 'share2socialwp' ) ),
				500
			);
		}

		wp_send_json_success(
			array( 'message' => __( '¡Suscripción confirmada! Gracias por unirte.', 'share2socialwp' ) )
		);
	}
}
