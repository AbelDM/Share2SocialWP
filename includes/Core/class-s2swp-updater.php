<?php
/**
 * GitHub-based automatic update engine for Share2SocialWP.
 *
 * Fetches remote metadata from:
 * https://raw.githubusercontent.com/[USUARIO]/wp-plugins-updates/main/share2socialwp/info.json
 *
 * @package Share2SocialWP\Core
 */

declare(strict_types=1);

namespace Share2SocialWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Updater
 */
final class Updater {

	/**
	 * Transient key used to cache remote info.json response.
	 *
	 * @var string
	 */
	public const TRANSIENT_KEY = 's2swp_update_check';

	/**
	 * Transient key for one-shot admin notice after manual check.
	 *
	 * @var string
	 */
	private const NOTICE_TRANSIENT_PREFIX = 's2swp_update_notice_';

	/**
	 * Query parameter triggering a manual check from the Plugins list table.
	 *
	 * @var string
	 */
	public const CHECK_ACTION = 's2swp_manual_update_check';

	/**
	 * Cache lifetime in seconds (12 hours).
	 *
	 * @var int
	 */
	private const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/**
	 * HTTP request timeout in seconds.
	 *
	 * @var int
	 */
	private const HTTP_TIMEOUT = 10;

	/**
	 * Register updater hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		$loader->add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		$loader->add_filter( 'plugin_action_links_' . S2SWP_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );

		$loader->add_action( 'admin_init', array( $this, 'handle_manual_check_request' ) );
		$loader->add_action( 'admin_notices', array( $this, 'render_manual_check_notice' ) );
		$loader->add_action( 'wp_ajax_s2swp_check_updates', array( $this, 'ajax_check_updates' ) );
		$loader->add_action( 'upgrader_process_complete', array( $this, 'purge_cache_after_upgrade' ), 10, 2 );
	}

	/**
	 * Build the remote info.json URL for the configured GitHub repository.
	 *
	 * @return string
	 */
	public function get_info_url(): string {
		$github_user = defined( 'S2SWP_GITHUB_USER' )
			? Security::sanitize_github_user( (string) S2SWP_GITHUB_USER )
			: Security::sanitize_github_user( (string) Options::get( 'updater_github_user', 'AbelDM' ) );

		if ( '' === $github_user ) {
			$github_user = 'AbelDM';
		}

		$url = sprintf(
			'https://raw.githubusercontent.com/%s/wp-plugins-updates/main/share2socialwp/info.json',
			rawurlencode( $github_user )
		);

		/**
		 * Filter the remote info.json URL used by the Share2SocialWP updater.
		 *
		 * @param string $url Default GitHub raw URL.
		 */
		return (string) apply_filters( 's2swp_updater_info_url', $url );
	}

	/**
	 * Fetch remote update metadata from GitHub (cached for 12 hours unless forced).
	 *
	 * @param bool $force_refresh Whether to bypass and refresh the transient cache.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function fetch_remote_info( bool $force_refresh = false ): array|\WP_Error {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) && ! empty( $cached['version'] ) ) {
				return $cached;
			}
		} else {
			delete_transient( self::TRANSIENT_KEY );
		}

		$response = wp_remote_get(
			$this->get_info_url(),
			array(
				'timeout'   => self::HTTP_TIMEOUT,
				'sslverify' => true,
				'headers'   => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status_code ) {
			return new \WP_Error(
				's2swp_updater_http_error',
				sprintf(
					/* translators: %d: HTTP response status code */
					__( 'El servidor de actualizaciones respondió con código HTTP %d.', 'share2socialwp' ),
					$status_code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) || empty( $data['version'] ) ) {
			return new \WP_Error(
				's2swp_updater_invalid_json',
				__( 'El archivo info.json remoto no contiene un formato válido.', 'share2socialwp' )
			);
		}

		$sanitized = $this->sanitize_remote_payload( $data );
		set_transient( self::TRANSIENT_KEY, $sanitized, self::CACHE_TTL );

		return $sanitized;
	}

	/**
	 * Sanitize decoded JSON metadata from remote info.json.
	 *
	 * @param array<string, mixed> $raw Raw decoded JSON array.
	 * @return array<string, mixed>
	 */
	private function sanitize_remote_payload( array $raw ): array {
		$sections = array();
		if ( ! empty( $raw['sections'] ) && is_array( $raw['sections'] ) ) {
			foreach ( $raw['sections'] as $key => $html ) {
				$sections[ sanitize_key( (string) $key ) ] = wp_kses_post( (string) $html );
			}
		}

		$icons = array(
			'1x'  => Icon::get_asset_icon_url( 128 ),
			'2x'  => Icon::get_asset_icon_url( 256 ),
			'svg' => Icon::get_asset_icon_url( 256 ),
		);
		if ( ! empty( $raw['icons'] ) && is_array( $raw['icons'] ) ) {
			foreach ( $raw['icons'] as $size_key => $icon_url ) {
				$clean_url = esc_url_raw( (string) $icon_url );
				if ( '' !== $clean_url ) {
					$icons[ sanitize_key( (string) $size_key ) ] = $clean_url;
				}
			}
		}

		$banners = array();
		if ( ! empty( $raw['banners'] ) && is_array( $raw['banners'] ) ) {
			foreach ( $raw['banners'] as $banner_key => $banner_url ) {
				$clean_url = esc_url_raw( (string) $banner_url );
				if ( '' !== $clean_url ) {
					$banners[ sanitize_key( (string) $banner_key ) ] = $clean_url;
				}
			}
		}

		return array(
			'name'         => sanitize_text_field( (string) ( $raw['name'] ?? 'Share2SocialWP' ) ),
			'slug'         => S2SWP_PLUGIN_SLUG,
			'version'      => sanitize_text_field( (string) $raw['version'] ),
			'author'       => wp_kses_post( (string) ( $raw['author'] ?? 'Abel Daza' ) ),
			'homepage'     => esc_url_raw( (string) ( $raw['homepage'] ?? 'https://wa.me/51994447715' ) ),
			'download_url' => esc_url_raw( (string) ( $raw['download_url'] ?? '' ) ),
			'requires'     => sanitize_text_field( (string) ( $raw['requires'] ?? '6.2' ) ),
			'tested'       => sanitize_text_field( (string) ( $raw['tested'] ?? get_bloginfo( 'version' ) ) ),
			'requires_php' => sanitize_text_field( (string) ( $raw['requires_php'] ?? '8.1' ) ),
			'last_updated' => sanitize_text_field( (string) ( $raw['last_updated'] ?? '' ) ),
			'sections'     => $sections,
			'icons'        => $icons,
			'banners'      => $banners,
		);
	}

	/**
	 * Inject available update into WordPress update_plugins transient.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public function inject_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) ) {
			return $transient;
		}

		$is_newer       = version_compare( S2SWP_VERSION, (string) $remote['version'], '<' );
		$wp_compatible  = version_compare( (string) get_bloginfo( 'version' ), (string) $remote['requires'], '>=' );
		$php_compatible = version_compare( PHP_VERSION, (string) $remote['requires_php'], '>=' );

		$update_obj               = new \stdClass();
		$update_obj->slug         = S2SWP_PLUGIN_SLUG;
		$update_obj->plugin       = S2SWP_PLUGIN_BASENAME;
		$update_obj->new_version  = (string) $remote['version'];
		$update_obj->tested       = (string) $remote['tested'];
		$update_obj->requires     = (string) $remote['requires'];
		$update_obj->requires_php = (string) $remote['requires_php'];
		$update_obj->url          = (string) $remote['homepage'];
		$update_obj->package      = (string) $remote['download_url'];
		$update_obj->icons        = (array) $remote['icons'];

		if ( $is_newer && $wp_compatible && $php_compatible && '' !== $update_obj->package ) {
			$transient->response[ S2SWP_PLUGIN_BASENAME ] = $update_obj;
			unset( $transient->no_update[ S2SWP_PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ S2SWP_PLUGIN_BASENAME ] = $update_obj;
			unset( $transient->response[ S2SWP_PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Provide plugin details and changelog for the WordPress plugin details modal.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public function plugin_info( false|object|array $result, string $action, object $args ): false|object|array {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || S2SWP_PLUGIN_SLUG !== $args->slug ) {
			return $result;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) ) {
			return $result;
		}

		$info                = new \stdClass();
		$info->name          = (string) $remote['name'];
		$info->slug          = S2SWP_PLUGIN_SLUG;
		$info->version       = (string) $remote['version'];
		$info->author        = (string) $remote['author'];
		$info->homepage      = (string) $remote['homepage'];
		$info->requires      = (string) $remote['requires'];
		$info->tested        = (string) $remote['tested'];
		$info->requires_php  = (string) $remote['requires_php'];
		$info->last_updated  = (string) $remote['last_updated'];
		$info->download_link = (string) $remote['download_url'];
		$info->sections      = (array) $remote['sections'];
		$info->icons         = (array) $remote['icons'];
		$info->banners       = (array) $remote['banners'];

		return $info;
	}

	/**
	 * Add Settings and "Buscar actualizaciones" action links in Plugins list table.
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string>
	 */
	public function add_action_links( array $links ): array {
		if ( ! Security::can_manage() ) {
			return $links;
		}

		$settings_url = admin_url( 'admin.php?page=' . S2SWP_PLUGIN_SLUG );
		$check_url    = wp_nonce_url(
			add_query_arg(
				array(
					self::CHECK_ACTION => '1',
				),
				admin_url( 'plugins.php' )
			),
			Security::NONCE_PREFIX . 'manual_update_check'
		);

		$custom_links = array(
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $settings_url ),
				esc_html__( 'Ajustes', 'share2socialwp' )
			),
			'check_updates' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $check_url ),
				esc_html__( 'Buscar actualizaciones', 'share2socialwp' )
			),
		);

		return array_merge( $custom_links, $links );
	}

	/**
	 * Handle manual update check triggered from plugin_action_links.
	 *
	 * @return void
	 */
	public function handle_manual_check_request(): void {
		if ( empty( $_GET[ self::CHECK_ACTION ] ) ) {
			return;
		}

		Security::require_admin();

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ) : '';
		if ( ! Security::verify_nonce( $nonce, 'manual_update_check' ) ) {
			wp_die( esc_html__( 'Enlace de verificación inválido o expirado.', 'share2socialwp' ), 403 );
		}

		$result = $this->run_immediate_check();

		$notice_key = self::NOTICE_TRANSIENT_PREFIX . get_current_user_id();
		set_transient( $notice_key, $result, 60 );

		wp_safe_redirect( remove_query_arg( array( self::CHECK_ACTION, '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Render admin notice after manual update check.
	 *
	 * @return void
	 */
	public function render_manual_check_notice(): void {
		if ( ! Security::can_manage() ) {
			return;
		}

		$notice_key = self::NOTICE_TRANSIENT_PREFIX . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}

		delete_transient( $notice_key );

		$css_class = match ( $notice['status'] ?? 'info' ) {
			'update_available' => 'notice-warning',
			'error'            => 'notice-error',
			default            => 'notice-success',
		};

		printf(
			'<div class="notice %s is-dismissible"><p><strong>Share2SocialWP:</strong> %s</p></div>',
			esc_attr( $css_class ),
			esc_html( (string) $notice['message'] )
		);
	}

	/**
	 * AJAX handler for "Buscar actualizaciones" button inside the plugin settings page.
	 *
	 * @return void
	 */
	public function ajax_check_updates(): void {
		Security::verify_ajax( 'check_updates', 'nonce', true );

		$result = $this->run_immediate_check();

		if ( 'error' === $result['status'] ) {
			wp_send_json_error( $result, 200 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Clear transient, query remote info.json immediately, and refresh WP update transient.
	 *
	 * @return array{status: string, message: string, current_version: string, remote_version: string, download_url: string}
	 */
	public function run_immediate_check(): array {
		delete_transient( self::TRANSIENT_KEY );
		$remote = $this->fetch_remote_info( true );

		if ( is_wp_error( $remote ) ) {
			return array(
				'status'          => 'error',
				'message'         => $remote->get_error_message(),
				'current_version' => S2SWP_VERSION,
				'remote_version'  => '',
				'download_url'    => '',
			);
		}

		// Force WordPress to re-evaluate plugin updates immediately.
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		$remote_version = (string) $remote['version'];
		if ( version_compare( S2SWP_VERSION, $remote_version, '<' ) ) {
			return array(
				'status'          => 'update_available',
				'message'         => sprintf(
					/* translators: 1: Remote version, 2: Current version */
					__( 'Nueva versión disponible: %1$s (actual: %2$s). Puedes actualizar desde la página de Plugins.', 'share2socialwp' ),
					$remote_version,
					S2SWP_VERSION
				),
				'current_version' => S2SWP_VERSION,
				'remote_version'  => $remote_version,
				'download_url'    => (string) $remote['download_url'],
			);
		}

		return array(
			'status'          => 'up_to_date',
			'message'         => sprintf(
				/* translators: %s: Current version */
				__( 'Share2SocialWP está al día (versión %s).', 'share2socialwp' ),
				S2SWP_VERSION
			),
			'current_version' => S2SWP_VERSION,
			'remote_version'  => $remote_version,
			'download_url'    => '',
		);
	}

	/**
	 * Purge cached update metadata after WordPress completes a plugin upgrade.
	 *
	 * @param \WP_Upgrader         $upgrader Upgrader instance.
	 * @param array<string, mixed> $options  Upgrade options.
	 * @return void
	 */
	public function purge_cache_after_upgrade( \WP_Upgrader $upgrader, array $options ): void {
		if (
			isset( $options['action'], $options['type'] )
			&& 'update' === $options['action']
			&& 'plugin' === $options['type']
		) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}
}
