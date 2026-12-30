<?php
/**
 * Click to Tweet / Share Quote module.
 *
 * Provides shortcode [s2swp_quote], Classic Editor TinyMCE button, and server-side
 * renderer for the Gutenberg Click to Tweet block. Works in Zero-JS mode.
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
 * Class ClickToTweet
 */
final class ClickToTweet {

	/**
	 * Allowed quote box visual styles.
	 *
	 * @var array<int, string>
	 */
	public const STYLES = array( 'modern', 'minimal', 'dark', 'accent' );

	/**
	 * Register shortcode and Classic Editor TinyMCE hooks.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		add_shortcode( 's2swp_quote', array( $this, 'shortcode_callback' ) );

		if ( is_admin() ) {
			$loader->add_action( 'admin_head', array( $this, 'register_tinymce_button' ) );
		}
	}

	/**
	 * Shortcode [s2swp_quote] callback.
	 *
	 * @param array<string, mixed>|string $atts    Shortcode attributes.
	 * @param string|null                 $content Optional enclosed quote text.
	 * @return string
	 */
	public function shortcode_callback( array|string $atts = array(), ?string $content = null ): string {
		$atts = shortcode_atts(
			array(
				'text'  => '',
				'style' => (string) Options::get( 'click_to_tweet_style', 'modern' ),
				'via'   => (string) Options::get( 'twitter_handle', '' ),
				'url'   => '',
				'cta'   => __( 'Compartir cita', 'share2socialwp' ),
			),
			is_array( $atts ) ? $atts : array(),
			's2swp_quote'
		);

		$quote = '' !== trim( (string) $atts['text'] ) ? (string) $atts['text'] : (string) $content;
		return self::render(
			array(
				'text'  => $quote,
				'style' => (string) $atts['style'],
				'via'   => (string) $atts['via'],
				'url'   => (string) $atts['url'],
				'cta'   => (string) $atts['cta'],
			)
		);
	}

	/**
	 * Render a quotable Click-to-Tweet box (pure Zero-JS <a> links).
	 *
	 * @param array<string, mixed> $args Quote rendering options.
	 * @return string
	 */
	public static function render( array $args ): string {
		$text = trim( wp_strip_all_tags( (string) ( $args['text'] ?? '' ) ) );
		if ( '' === $text ) {
			return '';
		}

		$style = Security::sanitize_network_slug( (string) ( $args['style'] ?? 'modern' ) );
		if ( ! in_array( $style, self::STYLES, true ) ) {
			$style = 'modern';
		}

		$context = ShareButtons::resolve_context(
			array(
				'url'   => (string) ( $args['url'] ?? '' ),
				'title' => $text,
			)
		);

		$via       = ltrim( sanitize_text_field( (string) ( $args['via'] ?? Options::get( 'twitter_handle', '' ) ) ), '@' );
		$via_param = '' !== $via ? '&via=' . rawurlencode( $via ) : '';
		$x_url     = 'https://twitter.com/intent/tweet?text=' . rawurlencode( $text ) . '&url=' . rawurlencode( $context['url'] ) . $via_param;
		$wa_url    = 'https://api.whatsapp.com/send?text=' . rawurlencode( '"' . $text . '" ' . $context['url'] );
		$cta       = sanitize_text_field( (string) ( $args['cta'] ?? __( 'Compartir cita', 'share2socialwp' ) ) );
		$dark_mode = (string) Options::get( 'dark_mode', 'auto' );

		Assets::request( false );

		$html  = '<figure class="s2swp-quote s2swp-quote-' . esc_attr( $style ) . '" data-theme="' . esc_attr( $dark_mode ) . '"';
		$html .= ' data-post-id="' . esc_attr( (string) $context['post_id'] ) . '" data-position="click_to_tweet" data-url="' . esc_url( $context['url'] ) . '">';
		$html .= '<blockquote class="s2swp-quote-text">' . esc_html( $text ) . '</blockquote>';
		$html .= '<figcaption class="s2swp-quote-footer">';
		$html .= '<a class="s2swp-quote-cta" href="' . esc_url( $x_url ) . '" target="_blank" rel="' . esc_attr( Security::get_external_rel() ) . '" data-s2swp-network="x" data-s2swp-action="0">';
		$html .= Networks::get_svg( 'x' ) . '<span>' . esc_html( $cta ) . '</span>';
		$html .= '</a>';
		$html .= '<a class="s2swp-quote-wa" href="' . esc_url( $wa_url ) . '" target="_blank" rel="' . esc_attr( Security::get_external_rel() ) . '" data-s2swp-network="whatsapp" data-s2swp-action="0" aria-label="WhatsApp">';
		$html .= Networks::get_svg( 'whatsapp' );
		$html .= '</a>';
		$html .= '</figcaption></figure>';

		return $html;
	}

	/**
	 * Register the Click to Tweet button in the Classic TinyMCE Editor.
	 *
	 * @return void
	 */
	public function register_tinymce_button(): void {
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		if ( 'true' !== get_user_option( 'rich_editing' ) ) {
			return;
		}

		add_filter(
			'mce_external_plugins',
			static function ( array $plugins ): array {
				$plugins['s2swp_quote'] = S2SWP_PLUGIN_URL . 'admin/js/tinymce-quote.js';
				return $plugins;
			}
		);

		add_filter(
			'mce_buttons',
			static function ( array $buttons ): array {
				$buttons[] = 's2swp_quote';
				return $buttons;
			}
		);
	}
}
