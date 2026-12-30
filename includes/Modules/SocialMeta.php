<?php
/**
 * Social Optimization module: Optional Open Graph / Twitter Cards & Short URLs.
 *
 * Disabled by default so it never conflicts with SEO plugins unless explicitly
 * turned on by the administrator.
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
 * Class SocialMeta
 */
final class SocialMeta {

	/**
	 * Register wp_head Open Graph output when enabled.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		if ( Options::get( 'og_tags_enabled', false ) ) {
			$loader->add_action( 'wp_head', array( $this, 'output_meta_tags' ), 5 );
		}
	}

	/**
	 * Output Open Graph and Twitter Card meta tags on singular views.
	 *
	 * @return void
	 */
	public function output_meta_tags(): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) ) {
			return;
		}

		$title = wp_strip_all_tags( get_the_title( $post ) );
		$desc  = has_excerpt( $post )
			? wp_strip_all_tags( get_the_excerpt( $post ) )
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '...' );
		$url   = (string) get_permalink( $post );
		$image = has_post_thumbnail( $post ) ? (string) get_the_post_thumbnail_url( $post, 'full' ) : '';
		$site  = (string) get_bloginfo( 'name' );
		$via   = (string) Options::get( 'twitter_handle', '' );

		echo "\n<!-- Share2SocialWP Social Meta -->\n";
		echo '<meta property="og:type" content="article" />' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $site ) . '" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
		if ( '' !== $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
		if ( '' !== $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
		}

		echo '<meta name="twitter:card" content="' . ( '' !== $image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
		if ( '' !== $desc ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" />' . "\n";
		}
		if ( '' !== $image ) {
			echo '<meta name="twitter:image" content="' . esc_url( $image ) . '" />' . "\n";
		}
		if ( '' !== $via ) {
			echo '<meta name="twitter:site" content="@' . esc_attr( $via ) . '" />' . "\n";
		}
	}

	/**
	 * Optionally shorten a post URL according to configured shortener provider.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Canonical URL.
	 * @return string
	 */
	public static function shorten_url( int $post_id, string $url ): string {
		$provider = (string) Options::get( 'short_url_provider', 'none' );

		if ( 'wp_shortlink' === $provider && $post_id > 0 ) {
			$short = wp_get_shortlink( $post_id );
			return '' !== $short ? $short : $url;
		}

		if ( 'bitly' === $provider && $post_id > 0 ) {
			$cached = (string) get_post_meta( $post_id, '_s2swp_bitly_url', true );
			if ( '' !== $cached ) {
				return $cached;
			}

			$token = Security::decrypt( (string) Options::get( 'bitly_token', '' ) );
			if ( '' === $token ) {
				return $url;
			}

			$res = wp_remote_post(
				'https://api-ssl.bitly.com/v4/shorten',
				array(
					'timeout' => 6,
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode( array( 'long_url' => $url ) ),
				)
			);

			if ( ! is_wp_error( $res ) && in_array( (int) wp_remote_retrieve_response_code( $res ), array( 200, 201 ), true ) ) {
				$json = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( is_array( $json ) && ! empty( $json['link'] ) ) {
					$short = esc_url_raw( (string) $json['link'] );
					update_post_meta( $post_id, '_s2swp_bitly_url', $short );
					return $short;
				}
			}
		}

		return $url;
	}
}
