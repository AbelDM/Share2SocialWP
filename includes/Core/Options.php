<?php
/**
 * Centralized plugin options management for Share2SocialWP.
 *
 * Stores clean default settings in wp_options with zero hardcoded demo data.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Options
 */
final class Options {

	/**
	 * In-memory cache of merged options for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * Return the default configuration schema.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			// Active networks in display order.
			'networks'              => array(
				'facebook',
				'x',
				'whatsapp',
				'telegram',
				'linkedin',
				'copy',
			),
			'more_button_enabled'   => true,
			'more_button_mode'      => 'modal', // modal | inline

			// Display positions.
			'positions'             => array(
				'above_content' => false,
				'below_content' => true,
				'in_excerpt'    => false,
				'floating_bar'  => false,
				'mobile_bar'    => true,
				'floating_fab'  => false,
				'fly_in'        => false,
				'exit_popup'    => false,
				'on_image'      => false,
				'woocommerce'   => false,
			),
			'post_types'            => array( 'post' ),
			'floating_side'         => 'left', // left | right
			'floating_hide_mobile'  => true,
			'floating_hide_footer'  => true,
			'mobile_use_web_share'  => true,
			'mobile_whatsapp_cta'   => true,
			'woocommerce_hook'      => 'woocommerce_after_add_to_cart_button',

			// Visual styles & templates.
			'template'              => 'flat', // 15+ templates supported in Phase 2
			'size'                  => 'md',   // sm | md | lg | xl
			'align'                 => 'left', // left | center | right | stretch
			'show_labels'           => true,
			'dark_mode'             => 'auto', // auto | light | dark
			'custom_bg_color'       => '',
			'custom_text_color'     => '',
			'network_colors'        => array(),
			'border_radius'         => 8,
			'button_gap'            => 8,

			// Counters (Hybrid First-Party + optional API sync).
			'counters_enabled'      => true,
			'show_total_counter'    => true,
			'total_counter_label'   => 'COMPARTIR EN',
			'show_button_counters'  => true,
			'min_count_display'     => 0,
			'counter_cache_ttl'     => 3600,
			'share_recovery'        => false,
			'recovery_http_to_https'=> true,
			'recovery_old_format'   => '',
			'api_sync_enabled'      => false,
			'api_fb_token'          => '', // Encrypted via Security::encrypt()
			'print_selector'        => '',

			// Conversion & engagement modules.
			'highlight_to_share'    => false,
			'highlight_networks'    => array( 'x', 'whatsapp', 'copy' ),
			'click_to_tweet_style'  => 'modern',
			'after_share_enabled'   => false,
			'after_share_type'      => 'message', // message | coupon | subscribe
			'after_share_title'     => '',
			'after_share_message'   => '',
			'after_share_coupon'    => '',

			// Social optimization (Open Graph / Twitter Cards / Short URLs).
			'og_tags_enabled'       => false, // Off by default to avoid conflicting with SEO plugins
			'twitter_handle'        => '',
			'short_url_provider'    => 'none', // none | wp_shortlink | bitly
			'bitly_token'           => '',     // Encrypted via Security::encrypt()

			// Analytics & privacy (strictly cookieless / no IP).
			'analytics_enabled'     => true,
			'analytics_retention'   => 365, // days

			// Performance / Zero-JS mode.
			'zero_js_mode'          => true, // Automatically loads JS only when interactive features are enabled

			// GitHub Updater & maintenance.
			'updater_github_user'   => 'AbelDM',
			'delete_data_uninstall' => false,
		);
	}

	/**
	 * Initialize default options on plugin activation without overwriting existing user config.
	 *
	 * @return void
	 */
	public static function initialize_defaults(): void {
		$existing = get_option( S2SWP_OPTION_KEY, null );
		if ( null === $existing ) {
			add_option( S2SWP_OPTION_KEY, self::get_defaults(), '', false );
			self::$cache = null;
		}
	}

	/**
	 * Get all plugin options merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$saved = get_option( S2SWP_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$defaults = self::get_defaults();
		$merged   = array_replace_recursive( $defaults, $saved );

		// Preserve explicit indexed arrays (do not recursively merge list items).
		foreach ( array( 'networks', 'post_types', 'highlight_networks' ) as $list_key ) {
			if ( isset( $saved[ $list_key ] ) && is_array( $saved[ $list_key ] ) ) {
				$merged[ $list_key ] = array_values( $saved[ $list_key ] );
			}
		}

		self::$cache = $merged;
		return self::$cache;
	}

	/**
	 * Get a single option value by key (supports dot notation for nested arrays).
	 *
	 * @param string $key     Option key (e.g. 'template' or 'positions.floating_bar').
	 * @param mixed  $default Fallback value if key does not exist.
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$options = self::all();

		if ( ! str_contains( $key, '.' ) ) {
			return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
		}

		$segments = explode( '.', $key );
		$current  = $options;
		foreach ( $segments as $segment ) {
			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return $default;
			}
			$current = $current[ $segment ];
		}

		return $current;
	}

	/**
	 * Update and persist sanitized options.
	 *
	 * @param array<string, mixed> $new_values Partial or complete settings array.
	 * @return bool
	 */
	public static function update( array $new_values ): bool {
		$current   = self::all();
		$sanitized = self::sanitize( $new_values, $current );
		$updated   = update_option( S2SWP_OPTION_KEY, $sanitized, false );
		self::$cache = $sanitized;
		return $updated;
	}

	/**
	 * Clear in-memory option cache.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Sanitize incoming option values against the strict schema.
	 *
	 * @param array<string, mixed> $input   Raw input values.
	 * @param array<string, mixed> $current Existing options for fallback/preservation.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input, array $current = array() ): array {
		$base = empty( $current ) ? self::get_defaults() : $current;

		if ( isset( $input['networks'] ) && is_array( $input['networks'] ) ) {
			$base['networks'] = Security::sanitize_slug_list( $input['networks'] );
		}

		if ( isset( $input['highlight_networks'] ) && is_array( $input['highlight_networks'] ) ) {
			$base['highlight_networks'] = Security::sanitize_slug_list( $input['highlight_networks'] );
		}

		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$base['post_types'] = Security::sanitize_slug_list( $input['post_types'] );
		}

		if ( isset( $input['positions'] ) && is_array( $input['positions'] ) ) {
			foreach ( $base['positions'] as $pos_key => $pos_val ) {
				if ( array_key_exists( $pos_key, $input['positions'] ) ) {
					$base['positions'][ $pos_key ] = (bool) $input['positions'][ $pos_key ];
				}
			}
		}

		$bool_keys = array(
			'more_button_enabled',
			'floating_hide_mobile',
			'floating_hide_footer',
			'mobile_use_web_share',
			'mobile_whatsapp_cta',
			'show_labels',
			'counters_enabled',
			'show_total_counter',
			'show_button_counters',
			'share_recovery',
			'recovery_http_to_https',
			'api_sync_enabled',
			'highlight_to_share',
			'after_share_enabled',
			'og_tags_enabled',
			'analytics_enabled',
			'zero_js_mode',
			'delete_data_uninstall',
		);

		foreach ( $bool_keys as $bool_key ) {
			if ( array_key_exists( $bool_key, $input ) ) {
				$base[ $bool_key ] = (bool) $input[ $bool_key ];
			}
		}

		$int_bounds = array(
			'border_radius'       => array( 0, 50 ),
			'button_gap'          => array( 0, 32 ),
			'min_count_display'   => array( 0, 1000000 ),
			'counter_cache_ttl'   => array( 300, 86400 ),
			'analytics_retention' => array( 7, 1825 ),
		);

		foreach ( $int_bounds as $int_key => $bounds ) {
			if ( array_key_exists( $int_key, $input ) ) {
				$val              = absint( $input[ $int_key ] );
				$base[ $int_key ] = max( $bounds[0], min( $bounds[1], $val ) );
			}
		}

		$enum_keys = array(
			'more_button_mode'   => array( 'modal', 'inline' ),
			'floating_side'      => array( 'left', 'right' ),
			'size'               => array( 'sm', 'md', 'lg', 'xl' ),
			'align'              => array( 'left', 'center', 'right', 'stretch' ),
			'dark_mode'          => array( 'auto', 'light', 'dark' ),
			'after_share_type'   => array( 'message', 'coupon', 'subscribe' ),
			'short_url_provider' => array( 'none', 'wp_shortlink', 'bitly' ),
		);

		foreach ( $enum_keys as $enum_key => $allowed ) {
			if ( isset( $input[ $enum_key ] ) && in_array( (string) $input[ $enum_key ], $allowed, true ) ) {
				$base[ $enum_key ] = (string) $input[ $enum_key ];
			}
		}

		if ( isset( $input['template'] ) ) {
			$base['template'] = Security::sanitize_network_slug( (string) $input['template'] );
		}

		if ( isset( $input['click_to_tweet_style'] ) ) {
			$base['click_to_tweet_style'] = Security::sanitize_network_slug( (string) $input['click_to_tweet_style'] );
		}

		if ( isset( $input['woocommerce_hook'] ) ) {
			$base['woocommerce_hook'] = sanitize_key( (string) $input['woocommerce_hook'] );
		}

		if ( array_key_exists( 'custom_bg_color', $input ) ) {
			$base['custom_bg_color'] = Security::sanitize_hex_or_empty( (string) $input['custom_bg_color'] );
		}

		if ( array_key_exists( 'custom_text_color', $input ) ) {
			$base['custom_text_color'] = Security::sanitize_hex_or_empty( (string) $input['custom_text_color'] );
		}

		if ( isset( $input['network_colors'] ) && is_array( $input['network_colors'] ) ) {
			$clean_colors = array();
			foreach ( $input['network_colors'] as $net => $hex ) {
				$net_slug = Security::sanitize_network_slug( (string) $net );
				$hex_val  = Security::sanitize_hex_or_empty( (string) $hex );
				if ( '' !== $net_slug && '' !== $hex_val ) {
					$clean_colors[ $net_slug ] = $hex_val;
				}
			}
			$base['network_colors'] = $clean_colors;
		}

		if ( array_key_exists( 'total_counter_label', $input ) ) {
			$label                       = sanitize_text_field( (string) $input['total_counter_label'] );
			$base['total_counter_label'] = '' !== $label ? $label : 'COMPARTIR EN';
		}

		if ( array_key_exists( 'print_selector', $input ) ) {
			$base['print_selector'] = sanitize_text_field( (string) $input['print_selector'] );
		}

		if ( array_key_exists( 'after_share_title', $input ) ) {
			$base['after_share_title'] = sanitize_text_field( (string) $input['after_share_title'] );
		}

		if ( array_key_exists( 'after_share_message', $input ) ) {
			$base['after_share_message'] = wp_kses_post( (string) $input['after_share_message'] );
		}

		if ( array_key_exists( 'after_share_coupon', $input ) ) {
			$base['after_share_coupon'] = sanitize_text_field( (string) $input['after_share_coupon'] );
		}

		if ( array_key_exists( 'twitter_handle', $input ) ) {
			$base['twitter_handle'] = ltrim( sanitize_text_field( (string) $input['twitter_handle'] ), '@' );
		}

		if ( array_key_exists( 'recovery_old_format', $input ) ) {
			$base['recovery_old_format'] = sanitize_text_field( (string) $input['recovery_old_format'] );
		}

		if ( array_key_exists( 'updater_github_user', $input ) ) {
			$gh_user = Security::sanitize_github_user( (string) $input['updater_github_user'] );
			if ( '' !== $gh_user ) {
				$base['updater_github_user'] = $gh_user;
			}
		}

		// Encrypted secret fields: encrypt only when a new non-empty value is submitted.
		foreach ( array( 'api_fb_token', 'bitly_token' ) as $secret_key ) {
			if ( array_key_exists( $secret_key, $input ) ) {
				$raw_secret = trim( (string) $input[ $secret_key ] );
				if ( '' === $raw_secret ) {
					$base[ $secret_key ] = '';
				} elseif ( '********' !== $raw_secret ) {
					$base[ $secret_key ] = Security::encrypt( $raw_secret );
				}
			}
		}

		return $base;
	}
}
