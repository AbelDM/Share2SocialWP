<?php
/**
 * Universal Shortcode [share2socialwp] & Native Gutenberg Blocks module.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Shortcodes
 */
final class Shortcodes {

	/**
	 * Register universal shortcode and Gutenberg blocks.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		add_shortcode( 'share2socialwp', array( $this, 'render_share_shortcode' ) );
		$loader->add_action( 'init', array( $this, 'register_gutenberg_blocks' ) );
	}

	/**
	 * Universal shortcode [share2socialwp].
	 *
	 * Supported attributes: networks, style, size, counters, align, url, text, labels, more.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_share_shortcode( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'networks'    => '',
				'style'       => '',
				'size'        => '',
				'counters'    => '',
				'align'       => '',
				'url'         => '',
				'text'        => '',
				'labels'      => '',
				'more'        => '',
				'total_label' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'share2socialwp'
		);

		$args = array(
			'position' => 'shortcode',
		);

		if ( '' !== trim( (string) $atts['networks'] ) ) {
			$args['networks'] = Security::sanitize_slug_list( explode( ',', (string) $atts['networks'] ) );
		}

		if ( '' !== trim( (string) $atts['style'] ) ) {
			$args['template'] = Security::sanitize_network_slug( (string) $atts['style'] );
		}

		if ( '' !== trim( (string) $atts['size'] ) ) {
			$args['size'] = sanitize_key( (string) $atts['size'] );
		}

		if ( '' !== trim( (string) $atts['align'] ) ) {
			$args['align'] = sanitize_key( (string) $atts['align'] );
		}

		if ( '' !== trim( (string) $atts['url'] ) ) {
			$args['url'] = esc_url_raw( (string) $atts['url'] );
		}

		if ( '' !== trim( (string) $atts['text'] ) ) {
			$args['title'] = sanitize_text_field( (string) $atts['text'] );
			$args['text']  = $args['title'];
		}

		if ( '' !== $atts['counters'] ) {
			$args['counters'] = filter_var( $atts['counters'], FILTER_VALIDATE_BOOLEAN );
		}

		if ( '' !== $atts['labels'] ) {
			$args['show_labels'] = filter_var( $atts['labels'], FILTER_VALIDATE_BOOLEAN );
		}

		if ( '' !== $atts['more'] ) {
			$args['more_button'] = filter_var( $atts['more'], FILTER_VALIDATE_BOOLEAN );
		}

		if ( '' !== trim( (string) $atts['total_label'] ) ) {
			$args['total_label'] = sanitize_text_field( (string) $atts['total_label'] );
		}

		return ShareButtons::render( $args );
	}

	/**
	 * Register native Gutenberg blocks with server-side rendering.
	 *
	 * @return void
	 */
	public function register_gutenberg_blocks(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			's2swp-blocks-editor',
			S2SWP_PLUGIN_URL . 'admin/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			S2SWP_VERSION,
			true
		);

		wp_register_style(
			's2swp-blocks-style',
			S2SWP_PLUGIN_URL . 'public/css/share2socialwp.css',
			array(),
			S2SWP_VERSION
		);

		wp_localize_script(
			's2swp-blocks-editor',
			's2swpBlocksData',
			array(
				'templates' => ShareButtons::TEMPLATES,
				'defaults'  => array(
					'networks' => implode( ',', (array) Options::get( 'networks', array( 'facebook', 'x', 'whatsapp', 'telegram' ) ) ),
					'style'    => (string) Options::get( 'template', 'flat' ),
					'size'     => (string) Options::get( 'size', 'md' ),
					'align'    => (string) Options::get( 'align', 'left' ),
					'counters' => (bool) Options::get( 'counters_enabled', true ),
					'labels'   => (bool) Options::get( 'show_labels', true ),
				),
			)
		);

		// 1. Share Buttons Block.
		register_block_type(
			'share2socialwp/share-buttons',
			array(
				'api_version'     => 2,
				'editor_script'   => 's2swp-blocks-editor',
				'editor_style'    => 's2swp-blocks-style',
				'attributes'      => array(
					'networks' => array( 'type' => 'string', 'default' => '' ),
					'style'    => array( 'type' => 'string', 'default' => '' ),
					'size'     => array( 'type' => 'string', 'default' => '' ),
					'align'    => array( 'type' => 'string', 'default' => '' ),
					'counters' => array( 'type' => 'boolean', 'default' => true ),
					'labels'   => array( 'type' => 'boolean', 'default' => true ),
					'url'      => array( 'type' => 'string', 'default' => '' ),
					'text'     => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => function ( array $attributes ): string {
					return $this->render_share_shortcode( $attributes );
				},
			)
		);

		// 2. Click to Tweet / Share Quote Block.
		register_block_type(
			'share2socialwp/click-to-tweet',
			array(
				'api_version'     => 2,
				'editor_script'   => 's2swp-blocks-editor',
				'editor_style'    => 's2swp-blocks-style',
				'attributes'      => array(
					'text'  => array( 'type' => 'string', 'default' => '' ),
					'style' => array( 'type' => 'string', 'default' => 'modern' ),
					'via'   => array( 'type' => 'string', 'default' => '' ),
					'cta'   => array( 'type' => 'string', 'default' => __( 'Compartir cita', 'share2socialwp' ) ),
				),
				'render_callback' => static function ( array $attributes ): string {
					if ( '' === trim( (string) ( $attributes['text'] ?? '' ) ) ) {
						return '<p style="padding:12px;border:1px dashed #cbd5e1;border-radius:8px;color:#64748b;">'
							. esc_html__( 'Escribe una cita en el panel lateral para generar la caja Click to Tweet.', 'share2socialwp' )
							. '</p>';
					}
					return ClickToTweet::render( $attributes );
				},
			)
		);
	}
}
