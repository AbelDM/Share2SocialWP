<?php
/**
 * Social Followers Counter module.
 *
 * Displays social profile follower counts via shortcode [s2swp_followers]
 * with clean inline SVG icons, optional manual values, and transient caching.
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
 * Class SocialFollowers
 */
final class SocialFollowers {

	/**
	 * Supported follower profiles metadata.
	 *
	 * @var array<string, array{label: string, color: string, unit: string}>
	 */
	private const PROFILES = array(
		'facebook'  => array( 'label' => 'Facebook', 'color' => '#1877F2', 'unit' => 'Seguidores' ),
		'x'         => array( 'label' => 'X (Twitter)', 'color' => '#0F1419', 'unit' => 'Seguidores' ),
		'whatsapp'  => array( 'label' => 'WhatsApp', 'color' => '#25D366', 'unit' => 'Canal' ),
		'telegram'  => array( 'label' => 'Telegram', 'color' => '#229ED9', 'unit' => 'Miembros' ),
		'linkedin'  => array( 'label' => 'LinkedIn', 'color' => '#0A66C2', 'unit' => 'Seguidores' ),
		'pinterest' => array( 'label' => 'Pinterest', 'color' => '#E60023', 'unit' => 'Seguidores' ),
		'threads'   => array( 'label' => 'Threads', 'color' => '#101010', 'unit' => 'Seguidores' ),
		'bluesky'   => array( 'label' => 'Bluesky', 'color' => '#0085FF', 'unit' => 'Seguidores' ),
		'reddit'    => array( 'label' => 'Reddit', 'color' => '#FF4500', 'unit' => 'Miembros' ),
	);

	/**
	 * Register shortcode hook.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		add_shortcode( 's2swp_followers', array( $this, 'shortcode_callback' ) );
	}

	/**
	 * Shortcode [s2swp_followers] callback.
	 *
	 * Example:
	 * [s2swp_followers facebook="1500" facebook_url="https://facebook.com/..." x="820" x_url="https://x.com/..." columns="3"]
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_callback( array|string $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();

		$columns   = max( 1, min( 6, absint( $atts['columns'] ?? 3 ) ) );
		$style     = in_array( $atts['style'] ?? 'card', array( 'card', 'minimal', 'pill' ), true ) ? (string) $atts['style'] : 'card';
		$dark_mode = (string) Options::get( 'dark_mode', 'auto' );

		$items = array();
		foreach ( self::PROFILES as $slug => $meta ) {
			if ( ! isset( $atts[ $slug ] ) || '' === trim( (string) $atts[ $slug ] ) ) {
				continue;
			}
			$count = absint( $atts[ $slug ] );
			$url   = isset( $atts[ $slug . '_url' ] ) ? esc_url_raw( (string) $atts[ $slug . '_url' ] ) : '#';
			$items[] = array(
				'slug'  => $slug,
				'label' => $meta['label'],
				'color' => $meta['color'],
				'unit'  => $meta['unit'],
				'count' => $count,
				'url'   => '' !== $url ? $url : '#',
			);
		}

		if ( empty( $items ) ) {
			return '';
		}

		Assets::request( false );

		$html  = '<div class="s2swp-followers s2swp-followers-' . esc_attr( $style ) . '" data-theme="' . esc_attr( $dark_mode ) . '" style="--s2swp-f-cols:' . esc_attr( (string) $columns ) . '">';

		foreach ( $items as $item ) {
			$is_ext = str_starts_with( $item['url'], 'http' );
			$html  .= '<a class="s2swp-follower-item" href="' . esc_url( $item['url'] ) . '"';
			if ( $is_ext ) {
				$html .= ' target="_blank" rel="' . esc_attr( Security::get_external_rel() ) . '"';
			}
			$html .= ' style="--s2swp-brand:' . esc_attr( $item['color'] ) . '">';
			$html .= '<span class="s2swp-follower-icon">' . Networks::get_svg( $item['slug'] ) . '</span>';
			$html .= '<span class="s2swp-follower-meta">';
			$html .= '<strong class="s2swp-follower-num">' . esc_html( Counters::format_count( $item['count'] ) ) . '</strong>';
			$html .= '<span class="s2swp-follower-label">' . esc_html( $item['label'] . ' · ' . $item['unit'] ) . '</span>';
			$html .= '</span></a>';
		}

		$html .= '</div>';

		return $html;
	}
}
