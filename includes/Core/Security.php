<?php
/**
 * Hardened security utilities for Share2SocialWP.
 *
 * Handles capability checks, nonce verification, input sanitization,
 * external link safety attributes, and OpenSSL API key encryption.
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Security
 */
final class Security {

	/**
	 * Nonce action prefix.
	 *
	 * @var string
	 */
	public const NONCE_PREFIX = 's2swp_nonce_';

	/**
	 * Preferred OpenSSL cipher for authenticated encryption.
	 *
	 * @var string
	 */
	private const CIPHER_GCM = 'aes-256-gcm';

	/**
	 * Fallback OpenSSL cipher with HMAC-SHA256 authentication.
	 *
	 * @var string
	 */
	private const CIPHER_CBC = 'aes-256-cbc';

	/**
	 * Prefix identifying encrypted payloads stored in wp_options.
	 *
	 * @var string
	 */
	private const ENC_PREFIX = 's2swp_enc_v1:';

	/**
	 * Check whether the current user has administrator capability.
	 *
	 * @return bool
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Abort execution if current user cannot manage options.
	 *
	 * @return void
	 */
	public static function require_admin(): void {
		if ( ! self::can_manage() ) {
			wp_die(
				esc_html__( 'No tienes permisos suficientes para realizar esta acción.', 'share2socialwp' ),
				esc_html__( 'Acceso denegado', 'share2socialwp' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Create a namespaced WordPress nonce.
	 *
	 * @param string $action Action identifier (without prefix).
	 * @return string
	 */
	public static function create_nonce( string $action ): string {
		return wp_create_nonce( self::NONCE_PREFIX . $action );
	}

	/**
	 * Verify a namespaced WordPress nonce.
	 *
	 * @param string $nonce  Nonce token from request.
	 * @param string $action Action identifier (without prefix).
	 * @return bool
	 */
	public static function verify_nonce( string $nonce, string $action ): bool {
		if ( '' === $nonce ) {
			return false;
		}
		return (bool) wp_verify_nonce( $nonce, self::NONCE_PREFIX . $action );
	}

	/**
	 * Verify AJAX nonce and optionally require manage_options capability.
	 *
	 * Sends a JSON 403 response and exits on failure.
	 *
	 * @param string $action        Action identifier (without prefix).
	 * @param string $query_arg     Request key containing the nonce.
	 * @param bool   $require_admin Whether manage_options is required.
	 * @return void
	 */
	public static function verify_ajax( string $action, string $query_arg = 'nonce', bool $require_admin = true ): void {
		$valid_nonce = check_ajax_referer( self::NONCE_PREFIX . $action, $query_arg, false );

		if ( false === $valid_nonce ) {
			wp_send_json_error(
				array( 'message' => __( 'Token de seguridad inválido o expirado.', 'share2socialwp' ) ),
				403
			);
		}

		if ( $require_admin && ! self::can_manage() ) {
			wp_send_json_error(
				array( 'message' => __( 'Permisos insuficientes.', 'share2socialwp' ) ),
				403
			);
		}
	}

	/**
	 * REST API permission callback for administrator-only routes.
	 *
	 * @param \WP_REST_Request $request REST request instance.
	 * @return bool|\WP_Error
	 */
	public static function rest_admin_permission( \WP_REST_Request $request ): bool|\WP_Error {
		if ( ! self::can_manage() ) {
			return new \WP_Error(
				's2swp_forbidden',
				__( 'No tienes permisos para acceder a este recurso.', 'share2socialwp' ),
				array( 'status' => 403 )
			);
		}

		$nonce = (string) $request->get_header( 'X-WP-Nonce' );
		if ( '' !== $nonce && ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error(
				's2swp_invalid_nonce',
				__( 'Nonce REST inválido.', 'share2socialwp' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Derive a 32-byte binary encryption key from wp_salt('auth').
	 *
	 * @return string
	 */
	private static function get_encryption_key(): string {
		return hash( 'sha256', wp_salt( 'auth' ) . '|s2swp_api_key_v1', true );
	}

	/**
	 * Encrypt a sensitive string (e.g., API token) using OpenSSL.
	 *
	 * Uses AES-256-GCM when available, with an authenticated AES-256-CBC + HMAC fallback.
	 *
	 * @param string $plaintext Plain secret string.
	 * @return string Encrypted payload prefixed with s2swp_enc_v1:, or empty string if empty input.
	 */
	public static function encrypt( string $plaintext ): string {
		$plaintext = trim( $plaintext );
		if ( '' === $plaintext ) {
			return '';
		}

		// Already encrypted: avoid double-encryption.
		if ( str_starts_with( $plaintext, self::ENC_PREFIX ) ) {
			return $plaintext;
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}

		$key     = self::get_encryption_key();
		$ciphers = array_map( 'strtolower', openssl_get_cipher_methods() );

		try {
			if ( in_array( self::CIPHER_GCM, $ciphers, true ) ) {
				$iv_length  = (int) openssl_cipher_iv_length( self::CIPHER_GCM );
				$iv         = random_bytes( $iv_length );
				$tag        = '';
				$ciphertext = openssl_encrypt(
					$plaintext,
					self::CIPHER_GCM,
					$key,
					OPENSSL_RAW_DATA,
					$iv,
					$tag,
					'',
					16
				);

				if ( false === $ciphertext ) {
					return '';
				}

				$payload = array(
					'm' => 'gcm',
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'i' => base64_encode( $iv ),
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					't' => base64_encode( $tag ),
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'c' => base64_encode( $ciphertext ),
				);

				$encoded = wp_json_encode( $payload );
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				return false !== $encoded ? self::ENC_PREFIX . base64_encode( $encoded ) : '';
			}

			// Fallback: AES-256-CBC + HMAC-SHA256 (Encrypt-then-MAC).
			$iv_length  = (int) openssl_cipher_iv_length( self::CIPHER_CBC );
			$iv         = random_bytes( $iv_length );
			$ciphertext = openssl_encrypt(
				$plaintext,
				self::CIPHER_CBC,
				$key,
				OPENSSL_RAW_DATA,
				$iv
			);

			if ( false === $ciphertext ) {
				return '';
			}

			$mac     = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );
			$payload = array(
				'm' => 'cbc',
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'i' => base64_encode( $iv ),
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'h' => base64_encode( $mac ),
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'c' => base64_encode( $ciphertext ),
			);

			$encoded = wp_json_encode( $payload );
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			return false !== $encoded ? self::ENC_PREFIX . base64_encode( $encoded ) : '';
		} catch ( \Throwable $e ) {
			return '';
		}
	}

	/**
	 * Decrypt a secret encrypted with Security::encrypt().
	 *
	 * @param string $stored Encrypted payload.
	 * @return string Decrypted plaintext, or empty string on failure.
	 */
	public static function decrypt( string $stored ): string {
		if ( '' === $stored || ! str_starts_with( $stored, self::ENC_PREFIX ) ) {
			return '';
		}

		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw_b64 = substr( $stored, strlen( self::ENC_PREFIX ) );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$json = base64_decode( $raw_b64, true );
		if ( false === $json ) {
			return '';
		}

		$payload = json_decode( $json, true );
		if ( ! is_array( $payload ) || empty( $payload['m'] ) || empty( $payload['i'] ) || empty( $payload['c'] ) ) {
			return '';
		}

		$key = self::get_encryption_key();
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$iv = base64_decode( (string) $payload['i'], true );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$ciphertext = base64_decode( (string) $payload['c'], true );

		if ( false === $iv || false === $ciphertext ) {
			return '';
		}

		if ( 'gcm' === $payload['m'] && ! empty( $payload['t'] ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$tag = base64_decode( (string) $payload['t'], true );
			if ( false === $tag ) {
				return '';
			}

			$decrypted = openssl_decrypt(
				$ciphertext,
				self::CIPHER_GCM,
				$key,
				OPENSSL_RAW_DATA,
				$iv,
				$tag
			);

			return false !== $decrypted ? $decrypted : '';
		}

		if ( 'cbc' === $payload['m'] && ! empty( $payload['h'] ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$mac      = base64_decode( (string) $payload['h'], true );
			$expected = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );

			if ( false === $mac || ! hash_equals( $expected, $mac ) ) {
				return '';
			}

			$decrypted = openssl_decrypt(
				$ciphertext,
				self::CIPHER_CBC,
				$key,
				OPENSSL_RAW_DATA,
				$iv
			);

			return false !== $decrypted ? $decrypted : '';
		}

		return '';
	}

	/**
	 * Sanitize a social network slug (lowercase alphanumeric, underscore, hyphen).
	 *
	 * @param string $slug Raw slug.
	 * @return string
	 */
	public static function sanitize_network_slug( string $slug ): string {
		return (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( trim( $slug ) ) );
	}

	/**
	 * Sanitize an array of slugs preserving order and uniqueness.
	 *
	 * @param array<int, mixed> $slugs Raw list of slugs.
	 * @return array<int, string>
	 */
	public static function sanitize_slug_list( array $slugs ): array {
		$clean = array();
		foreach ( $slugs as $slug ) {
			if ( ! is_scalar( $slug ) ) {
				continue;
			}
			$sanitized = self::sanitize_network_slug( (string) $slug );
			if ( '' !== $sanitized && ! in_array( $sanitized, $clean, true ) ) {
				$clean[] = $sanitized;
			}
		}
		return $clean;
	}

	/**
	 * Sanitize a hex color or return empty string if blank/invalid.
	 *
	 * @param string $color Raw hex color string.
	 * @return string
	 */
	public static function sanitize_hex_or_empty( string $color ): string {
		$color = trim( $color );
		if ( '' === $color ) {
			return '';
		}
		$sanitized = sanitize_hex_color( $color );
		return is_string( $sanitized ) ? $sanitized : '';
	}

	/**
	 * Sanitize a GitHub username (alphanumeric and single hyphens, max 39 chars).
	 *
	 * @param string $username Raw username.
	 * @return string
	 */
	public static function sanitize_github_user( string $username ): string {
		$username = trim( $username );
		$username = (string) preg_replace( '/[^a-zA-Z0-9-]/', '', $username );
		return substr( $username, 0, 39 );
	}

	/**
	 * Return the standard hardened rel attribute for external share links.
	 *
	 * @return string
	 */
	public static function get_external_rel(): string {
		return 'noopener noreferrer nofollow';
	}
}
