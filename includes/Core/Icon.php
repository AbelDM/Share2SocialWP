<?php
/**
 * Custom minimalist SVG plugin icon provider.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Icon
 *
 * Generates the minimalist Base64-encoded SVG menu icon representing
 * stylized share/connection nodes without relying on Dashicons.
 */
final class Icon {

	/**
	 * Return the raw minimalist SVG markup for the WordPress admin sidebar.
	 *
	 * Uses a clean 20x20 viewBox and currentColor/neutral fill so WordPress
	 * automatically adapts the icon to admin color schemes.
	 *
	 * @return string
	 */
	public static function get_menu_svg(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="20" height="20" fill="none">'
			. '<path d="M13.5 5.2L6.5 10l7 4.8" stroke="#a7aaad" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
			. '<circle cx="14.5" cy="4.5" r="2.6" fill="#a7aaad"/>'
			. '<circle cx="5.2" cy="10" r="2.8" fill="#a7aaad"/>'
			. '<circle cx="14.5" cy="15.5" r="2.6" fill="#a7aaad"/>'
			. '</svg>';
	}

	/**
	 * Return the data URI (Base64) suitable for add_menu_page().
	 *
	 * @return string
	 */
	public static function get_menu_icon_data_uri(): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return 'data:image/svg+xml;base64,' . base64_encode( self::get_menu_svg() );
	}

	/**
	 * Return the URL of a plugin directory SVG asset (128 or 256).
	 *
	 * @param int $size Icon size (128 or 256).
	 * @return string
	 */
	public static function get_asset_icon_url( int $size = 128 ): string {
		$valid_size = ( 256 === $size ) ? 256 : 128;
		return S2SWP_PLUGIN_URL . 'assets/images/icon-' . $valid_size . 'x' . $valid_size . '.svg';
	}
}
