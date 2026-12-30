<?php
/**
 * Core Frontend Share Buttons Rendering Engine.
 *
 * Implements Zero-JS by default (pure <a> links with rel="noopener noreferrer nofollow"),
 * 16 modern CSS templates, Dark Mode support, custom global/per-network colors,
 * "More networks" modal/inline expansion, and static content/excerpt placement.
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
 * Class ShareButtons
 */
final class ShareButtons {

	/**
	 * Supported CSS template slugs (16 modern templates).
	 *
	 * @var array<int, string>
	 */
	public const TEMPLATES = array(
		'flat',
		'metro',
		'outline',
		'pill',
		'minimal',
		'gradient',
		'3d',
		'glass',
		'rounded',
		'circle',
		'square',
		'shadow',
		'underline',
		'soft',
		'neon',
		'monochrome',
	);

	/**
	 * Whether the "More networks" modal has already been printed in wp_footer.
	 *
	 * @var bool
	 */
	private static bool $modal_queued = false;

	/**
	 * Context data stored for the shared "More networks" modal.
	 *
	 * @var array<string, mixed>
	 */
	private static array $modal_context = array();

	/**
	 * Register frontend hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_filter( 'the_content', array( $this, 'inject_into_content' ), 20 );
		$loader->add_filter( 'the_excerpt', array( $this, 'inject_into_excerpt' ), 20 );
		$loader->add_action( 'wp_footer', array( $this, 'render_more_modal' ), 14 );
	}

	/**
	 * Inject share buttons above and/or below singular post content.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public function inject_into_content( string $content ): string {
		if ( is_admin() || is_feed() || ! is_main_query() || ! in_the_loop() ) {
			return $content;
		}

		$post_types = (array) Options::get( 'post_types', array( 'post' ) );
		if ( ! is_singular( $post_types ) ) {
			return $content;
		}

		$above = (bool) Options::get( 'positions.above_content', false );
		$below = (bool) Options::get( 'positions.below_content', true );

		if ( ! $above && ! $below ) {
			return $content;
		}

		$output = $content;

		if ( $above ) {
			$output = self::render( array( 'position' => 'above_content' ) ) . $output;
		}

		if ( $below ) {
			$output .= self::render( array( 'position' => 'below_content' ) );
		}

		return $output;
	}

	/**
	 * Inject share buttons inside post excerpts on archives/home when enabled.
	 *
	 * @param string $excerpt Post excerpt HTML.
	 * @return string
	 */
	public function inject_into_excerpt( string $excerpt ): string {
		if ( is_admin() || is_feed() || ! Options::get( 'positions.in_excerpt', false ) ) {
			return $excerpt;
		}

		return $excerpt . self::render(
			array(
				'position'    => 'in_excerpt',
				'size'        => 'sm',
				'show_labels' => false,
				'more_button' => false,
			)
		);
	}

	/**
	 * Build current post/page sharing context.
	 *
	 * @param array<string, mixed> $overrides Optional overrides (url, title, text, image, post_id).
	 * @return array{post_id: int, url: string, title: string, text: string, image: string}
	 */
	public static function resolve_context( array $overrides = array() ): array {
		$post_id = isset( $overrides['post_id'] ) ? absint( $overrides['post_id'] ) : (int) get_the_ID();

		$url = ! empty( $overrides['url'] )
			? esc_url_raw( (string) $overrides['url'] )
			: ( $post_id > 0 ? (string) get_permalink( $post_id ) : home_url( '/' ) );

		if ( empty( $overrides['url'] ) && $post_id > 0 ) {
			$url = SocialMeta::shorten_url( $post_id, $url );
		}

		$title = ! empty( $overrides['title'] )
			? sanitize_text_field( (string) $overrides['title'] )
			: ( $post_id > 0 ? wp_strip_all_tags( (string) get_the_title( $post_id ) ) : (string) get_bloginfo( 'name' ) );

		$text = ! empty( $overrides['text'] )
			? sanitize_text_field( (string) $overrides['text'] )
			: $title;

		$image = ! empty( $overrides['image'] )
			? esc_url_raw( (string) $overrides['image'] )
			: ( $post_id > 0 && has_post_thumbnail( $post_id ) ? (string) get_the_post_thumbnail_url( $post_id, 'large' ) : '' );

		return array(
			'post_id' => $post_id,
			'url'     => $url,
			'title'   => $title,
			'text'    => $text,
			'image'   => $image,
		);
	}

	/**
	 * Render a complete share button bar HTML string.
	 *
	 * Works in pure Zero-JS mode using semantic <a> links. Automatically requests
	 * CSS (and deferred JS only if interactive features are active).
	 *
	 * @param array<string, mixed> $args Rendering configuration overrides.
	 * @return string
	 */
	public static function render( array $args = array() ): string {
		$options = Options::all();

		$networks = isset( $args['networks'] ) && is_array( $args['networks'] )
			? Security::sanitize_slug_list( $args['networks'] )
			: (array) ( $options['networks'] ?? array() );

		if ( empty( $networks ) ) {
			return '';
		}

		$template = isset( $args['template'] )
			? Security::sanitize_network_slug( (string) $args['template'] )
			: (string) ( $options['template'] ?? 'flat' );
		if ( ! in_array( $template, self::TEMPLATES, true ) ) {
			$template = 'flat';
		}

		$size = isset( $args['size'] ) && in_array( $args['size'], array( 'sm', 'md', 'lg', 'xl' ), true )
			? (string) $args['size']
			: (string) ( $options['size'] ?? 'md' );

		$align = isset( $args['align'] ) && in_array( $args['align'], array( 'left', 'center', 'right', 'stretch' ), true )
			? (string) $args['align']
			: (string) ( $options['align'] ?? 'left' );

		$position      = isset( $args['position'] ) ? Security::sanitize_network_slug( (string) $args['position'] ) : 'inline';
		$show_labels   = array_key_exists( 'show_labels', $args ) ? (bool) $args['show_labels'] : (bool) ( $options['show_labels'] ?? true );
		$counters_on   = array_key_exists( 'counters', $args ) ? (bool) $args['counters'] : (bool) ( $options['counters_enabled'] ?? true );
		$show_total    = $counters_on && ( array_key_exists( 'show_total', $args ) ? (bool) $args['show_total'] : (bool) ( $options['show_total_counter'] ?? true ) );
		$show_btn_cnt  = $counters_on && ( array_key_exists( 'show_button_counters', $args ) ? (bool) $args['show_button_counters'] : (bool) ( $options['show_button_counters'] ?? true ) );
		$min_count     = absint( $options['min_count_display'] ?? 0 );
		$more_enabled  = array_key_exists( 'more_button', $args ) ? (bool) $args['more_button'] : (bool) ( $options['more_button_enabled'] ?? true );
		$more_mode     = (string) ( $options['more_button_mode'] ?? 'modal' );
		$dark_mode     = (string) ( $options['dark_mode'] ?? 'auto' );
		$extra_class   = isset( $args['class'] ) ? sanitize_html_class( (string) $args['class'] ) : '';
		$is_vertical   = ! empty( $args['vertical'] );

		$context = self::resolve_context( $args );

		// Request CSS (and JS only when interactive features are used in this instance).
		$instance_needs_js = $counters_on
			|| $more_enabled
			|| in_array( 'copy', $networks, true )
			|| in_array( 'print', $networks, true )
			|| in_array( 'pdf', $networks, true )
			|| in_array( 'web_share', $networks, true )
			|| ! empty( $options['analytics_enabled'] );
		Assets::request( $instance_needs_js );

		$counts = $counters_on ? Counters::get_counts( $context['post_id'], $context['url'] ) : array(
			'total'    => 0,
			'networks' => array(),
		);

		// Inline CSS variables for radius, gap, and optional global overrides.
		$style_vars = array(
			'--s2swp-radius:' . absint( $options['border_radius'] ?? 8 ) . 'px',
			'--s2swp-gap:' . absint( $options['button_gap'] ?? 8 ) . 'px',
		);
		if ( ! empty( $options['custom_bg_color'] ) ) {
			$style_vars[] = '--s2swp-global-bg:' . esc_attr( (string) $options['custom_bg_color'] );
		}
		if ( ! empty( $options['custom_text_color'] ) ) {
			$style_vars[] = '--s2swp-global-fg:' . esc_attr( (string) $options['custom_text_color'] );
		}

		$wrapper_classes = array(
			's2swp-bar',
			's2swp-tpl-' . $template,
			's2swp-size-' . $size,
			's2swp-align-' . $align,
			's2swp-pos-' . $position,
			$show_labels ? 's2swp-has-labels' : 's2swp-icons-only',
		);

		if ( $is_vertical ) {
			$wrapper_classes[] = 's2swp-vertical';
		}
		if ( '' !== $extra_class ) {
			$wrapper_classes[] = $extra_class;
		}

		$network_colors = is_array( $options['network_colors'] ?? null ) ? $options['network_colors'] : array();

		$html  = '<div class="' . esc_attr( implode( ' ', $wrapper_classes ) ) . '"';
		$html .= ' data-theme="' . esc_attr( $dark_mode ) . '"';
		$html .= ' data-post-id="' . esc_attr( (string) $context['post_id'] ) . '"';
		$html .= ' data-position="' . esc_attr( $position ) . '"';
		$html .= ' data-url="' . esc_url( $context['url'] ) . '"';
		$html .= ' data-title="' . esc_attr( $context['title'] ) . '"';
		$html .= ' style="' . esc_attr( implode( ';', $style_vars ) ) . '"';
		$html .= ' role="region" aria-label="' . esc_attr__( 'Compartir en redes sociales', 'share2socialwp' ) . '">';

		// Total counter badge.
		if ( $show_total && $counts['total'] >= $min_count ) {
			$total_label = isset( $args['total_label'] ) && '' !== trim( (string) $args['total_label'] )
				? sanitize_text_field( (string) $args['total_label'] )
				: (string) ( $options['total_counter_label'] ?? 'COMPARTIR EN' );

			$html .= '<div class="s2swp-total" aria-live="polite">';
			$html .= '<span class="s2swp-total-num" data-s2swp-total="' . esc_attr( (string) $context['post_id'] ) . '">'
				. esc_html( Counters::format_count( $counts['total'] ) ) . '</span>';
			$html .= '<span class="s2swp-total-label">' . esc_html( $total_label ) . '</span>';
			$html .= '</div>';
		}

		$html .= '<div class="s2swp-list">';

		foreach ( $networks as $slug ) {
			$html .= self::render_button(
				$slug,
				$context,
				$counts['networks'][ $slug ] ?? 0,
				$show_labels,
				$show_btn_cnt,
				$min_count,
				$network_colors
			);
		}

		// "More networks" (+) button.
		if ( $more_enabled ) {
			if ( 'inline' === $more_mode ) {
				$remaining = array_diff( array_keys( Networks::all() ), $networks, array( 'web_share' ) );
				if ( ! empty( $remaining ) ) {
					$html .= '<button type="button" class="s2swp-btn s2swp-btn-more" data-s2swp-more="inline" aria-expanded="false" aria-label="' . esc_attr__( 'Más redes sociales', 'share2socialwp' ) . '">';
					$html .= '<span class="s2swp-btn-icon">' . Networks::get_more_svg() . '</span>';
					$html .= '</button>';
					$html .= '<div class="s2swp-inline-more" hidden>';
					foreach ( $remaining as $rem_slug ) {
						$html .= self::render_button(
							$rem_slug,
							$context,
							$counts['networks'][ $rem_slug ] ?? 0,
							$show_labels,
							$show_btn_cnt,
							$min_count,
							$network_colors
						);
					}
					$html .= '</div>';
				}
			} else {
				self::$modal_queued  = true;
				self::$modal_context = $context;
				$html .= '<button type="button" class="s2swp-btn s2swp-btn-more" data-s2swp-more="modal" aria-haspopup="dialog" aria-label="' . esc_attr__( 'Más redes sociales', 'share2socialwp' ) . '">';
				$html .= '<span class="s2swp-btn-icon">' . Networks::get_more_svg() . '</span>';
				$html .= '</button>';
			}
		}

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Render a single network share button as a pure semantic <a> link (Zero-JS safe).
	 *
	 * @param string                $slug           Network slug.
	 * @param array<string, mixed>  $context        Post share context.
	 * @param int                   $count          Current count for this network.
	 * @param bool                  $show_labels    Whether to show text label.
	 * @param bool                  $show_counter   Whether to show individual counter.
	 * @param int                   $min_count      Minimum count threshold.
	 * @param array<string, string> $network_colors Custom per-network color overrides.
	 * @return string
	 */
	public static function render_button(
		string $slug,
		array $context,
		int $count,
		bool $show_labels,
		bool $show_counter,
		int $min_count,
		array $network_colors = array()
	): string {
		$network = Networks::get( $slug );
		if ( null === $network ) {
			return '';
		}

		$share_url   = Networks::build_share_url( $slug, $context );
		$brand_hex   = ! empty( $network_colors[ $slug ] ) ? $network_colors[ $slug ] : (string) $network['color'];
		$is_action   = ! empty( $network['is_action'] );
		$is_js_btn   = in_array( $slug, array( 'copy', 'print', 'pdf', 'web_share' ), true );
		$label       = (string) $network['label'];

		if ( $is_js_btn ) {
			$btn  = '<button type="button" class="s2swp-btn s2swp-net-' . esc_attr( $slug ) . '"';
			$btn .= ' data-s2swp-network="' . esc_attr( $slug ) . '"';
			$btn .= ' data-s2swp-url="' . esc_url( (string) ( $context['url'] ?? '' ) ) . '"';
			$btn .= ' data-s2swp-action="1"';
			$btn .= ' style="--s2swp-brand:' . esc_attr( $brand_hex ) . '"';
			$btn .= ' aria-label="' . esc_attr( $label ) . '">';
		} else {
			$target_attr = ( ! $is_action ) ? ' target="_blank"' : '';
			$rel_attr    = ( ! $is_action ) ? ' rel="' . esc_attr( Security::get_external_rel() ) . '"' : '';

			$btn  = '<a class="s2swp-btn s2swp-net-' . esc_attr( $slug ) . '"';
			$btn .= ' href="' . esc_url( $share_url ) . '"';
			$btn .= $target_attr . $rel_attr;
			$btn .= ' data-s2swp-network="' . esc_attr( $slug ) . '"';
			$btn .= ' data-s2swp-action="' . ( $is_action ? '1' : '0' ) . '"';
			$btn .= ' style="--s2swp-brand:' . esc_attr( $brand_hex ) . '"';
			$btn .= ' aria-label="' . esc_attr( sprintf( /* translators: %s: Social network name */ __( 'Compartir en %s', 'share2socialwp' ), $label ) ) . '">';
		}

		$btn .= '<span class="s2swp-btn-icon">' . Networks::get_svg( $slug ) . '</span>';

		if ( $show_labels ) {
			$btn .= '<span class="s2swp-btn-label">' . esc_html( $label ) . '</span>';
		}

		if ( $show_counter && $count >= $min_count ) {
			$btn .= '<span class="s2swp-btn-count" data-s2swp-count="' . esc_attr( $slug ) . '">'
				. esc_html( Counters::format_count( $count ) ) . '</span>';
		}

		$btn .= $is_js_btn ? '</button>' : '</a>';

		return $btn;
	}

	/**
	 * Render the clean "More networks" modal once in wp_footer when requested.
	 *
	 * @return void
	 */
	public function render_more_modal(): void {
		if ( ! self::$modal_queued || is_admin() ) {
			return;
		}

		$context = ! empty( self::$modal_context ) ? self::$modal_context : self::resolve_context();
		$all     = Networks::all();
		$dark    = (string) Options::get( 'dark_mode', 'auto' );

		echo '<div id="s2swp-more-modal" class="s2swp-modal" data-theme="' . esc_attr( $dark ) . '" hidden role="dialog" aria-modal="true" aria-labelledby="s2swp-modal-title">';
		echo '<div class="s2swp-modal-backdrop" data-s2swp-close></div>';
		echo '<div class="s2swp-modal-dialog">';
		echo '<div class="s2swp-modal-header">';
		echo '<h3 id="s2swp-modal-title" class="s2swp-modal-title">' . esc_html__( 'Compartir en más redes', 'share2socialwp' ) . '</h3>';
		echo '<button type="button" class="s2swp-modal-close" data-s2swp-close aria-label="' . esc_attr__( 'Cerrar', 'share2socialwp' ) . '">&times;</button>';
		echo '</div>';
		echo '<div class="s2swp-modal-grid s2swp-bar s2swp-tpl-flat s2swp-size-md" data-post-id="' . esc_attr( (string) $context['post_id'] ) . '" data-position="more_modal" data-url="' . esc_url( $context['url'] ) . '" data-title="' . esc_attr( $context['title'] ) . '">';

		foreach ( $all as $slug => $net ) {
			if ( 'web_share' === $slug ) {
				continue;
			}
			echo self::render_button( $slug, $context, 0, true, false, 999999 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</div></div></div>';
	}
}
