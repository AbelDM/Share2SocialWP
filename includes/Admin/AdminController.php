<?php
/**
 * Modern SaaS Admin Dashboard Controller for Share2SocialWP.
 *
 * Provides zero-reload tabbed settings, real-time Live Preview, Drag & Drop
 * network ordering, Cookieless Analytics, Leads CSV export, and GitHub Updater UI.
 *
 * @package Share2SocialWP\Admin
 */

declare(strict_types=1);

namespace Share2SocialWP\Admin;

use Share2SocialWP\Core\Database;
use Share2SocialWP\Core\Icon;
use Share2SocialWP\Core\Loader;
use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;
use Share2SocialWP\Core\Updater;
use Share2SocialWP\Modules\Analytics;
use Share2SocialWP\Modules\Networks;
use Share2SocialWP\Modules\ShareButtons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AdminController
 */
final class AdminController {

	/**
	 * Updater instance.
	 *
	 * @var Updater
	 */
	private Updater $updater;

	/**
	 * Constructor.
	 *
	 * @param Updater $updater GitHub updater instance.
	 */
	public function __construct( Updater $updater ) {
		$this->updater = $updater;
	}

	/**
	 * Register admin hooks with the core loader.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'admin_menu', array( $this, 'register_menu' ) );
		$loader->add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Hardened AJAX endpoints (nonce + manage_options).
		$loader->add_action( 'wp_ajax_s2swp_save_settings', array( $this, 'ajax_save_settings' ) );
		$loader->add_action( 'wp_ajax_s2swp_get_analytics', array( $this, 'ajax_get_analytics' ) );
		$loader->add_action( 'wp_ajax_s2swp_reset_settings', array( $this, 'ajax_reset_settings' ) );
		$loader->add_action( 'admin_post_s2swp_export_leads', array( $this, 'handle_export_leads' ) );
	}

	/**
	 * Register top-level admin menu page with custom Base64 SVG icon.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'Share2SocialWP', 'share2socialwp' ),
			__( 'Share2SocialWP', 'share2socialwp' ),
			'manage_options',
			S2SWP_PLUGIN_SLUG,
			array( $this, 'render_page' ),
			Icon::get_menu_icon_data_uri(),
			58
		);
	}

	/**
	 * Enqueue dashboard CSS/JS strictly on the Share2SocialWP admin screen.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'toplevel_page_' . S2SWP_PLUGIN_SLUG !== $hook_suffix ) {
			return;
		}

		// Load the actual frontend CSS so the Live Preview is 100% pixel-identical.
		wp_enqueue_style(
			's2swp-frontend-preview',
			S2SWP_PLUGIN_URL . 'public/css/share2socialwp.css',
			array(),
			S2SWP_VERSION
		);

		wp_enqueue_style(
			's2swp-admin',
			S2SWP_PLUGIN_URL . 'admin/css/admin.css',
			array( 's2swp-frontend-preview' ),
			S2SWP_VERSION
		);

		wp_enqueue_script(
			's2swp-admin',
			S2SWP_PLUGIN_URL . 'admin/js/admin.js',
			array(),
			S2SWP_VERSION,
			true
		);

		$settings = $this->get_masked_settings();

		// Build public post types list for the Positions tab.
		$post_types_raw = get_post_types( array( 'public' => true ), 'objects' );
		$post_types     = array();
		foreach ( $post_types_raw as $pt ) {
			if ( 'attachment' === $pt->name ) {
				continue;
			}
			$post_types[] = array(
				'slug'  => $pt->name,
				'label' => $pt->labels->name ?? $pt->name,
			);
		}

		wp_localize_script(
			's2swp-admin',
			's2swpAdmin',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'exportLeadsUrl' => wp_nonce_url(
					admin_url( 'admin-post.php?action=s2swp_export_leads' ),
					Security::NONCE_PREFIX . 'export_leads'
				),
				'nonces'         => array(
					'save'      => Security::create_nonce( 'admin_save' ),
					'analytics' => Security::create_nonce( 'admin_analytics' ),
					'reset'     => Security::create_nonce( 'admin_reset' ),
					'updates'   => Security::create_nonce( 'check_updates' ),
				),
				'version'        => S2SWP_VERSION,
				'iconUrl'        => Icon::get_asset_icon_url( 128 ),
				'updaterInfoUrl' => $this->updater->get_info_url(),
				'dbStatus'       => Database::get_tables_status(),
				'settings'       => $settings,
				'networks'       => Networks::all(),
				'templates'      => ShareButtons::TEMPLATES,
				'postTypes'      => $post_types,
				'i18n'           => array(
					'saved'          => __( 'Configuración guardada correctamente.', 'share2socialwp' ),
					'saveError'      => __( 'Error al guardar la configuración.', 'share2socialwp' ),
					'checkingUpdate' => __( 'Consultando GitHub...', 'share2socialwp' ),
					'resetConfirm'   => __( '¿Restaurar toda la configuración a los valores por defecto?', 'share2socialwp' ),
					'resetDone'      => __( 'Configuración restaurada.', 'share2socialwp' ),
					'noData'         => __( 'Aún no hay datos registrados en este período.', 'share2socialwp' ),
					'shares'         => __( 'Compartidos', 'share2socialwp' ),
				),
			)
		);
	}

	/**
	 * Return plugin settings with encrypted secrets masked for safe admin display.
	 *
	 * @return array<string, mixed>
	 */
	private function get_masked_settings(): array {
		$settings = Options::all();
		foreach ( array( 'api_fb_token', 'bitly_token' ) as $secret_key ) {
			if ( ! empty( $settings[ $secret_key ] ) ) {
				$settings[ $secret_key ] = '********';
			}
		}
		return $settings;
	}

	/**
	 * Render the admin dashboard mount container.
	 *
	 * @return void
	 */
	public function render_page(): void {
		Security::require_admin();
		?>
		<div class="wrap s2swp-admin-wrap">
			<div id="s2swp-admin-app" class="s2swp-app" aria-live="polite">
				<div class="s2swp-loading-shell">
					<p><?php echo esc_html__( 'Cargando panel de Share2SocialWP...', 'share2socialwp' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: Save sanitized settings.
	 *
	 * @return void
	 */
	public function ajax_save_settings(): void {
		Security::verify_ajax( 'admin_save', 'nonce', true );

		$raw_json = isset( $_POST['settings'] ) ? wp_unslash( (string) $_POST['settings'] ) : '';
		$decoded  = json_decode( $raw_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Datos de configuración inválidos.', 'share2socialwp' ) ),
				400
			);
		}

		Options::update( $decoded );

		wp_send_json_success(
			array(
				'message'        => __( 'Configuración guardada correctamente.', 'share2socialwp' ),
				'settings'       => $this->get_masked_settings(),
				'updaterInfoUrl' => $this->updater->get_info_url(),
			)
		);
	}

	/**
	 * AJAX: Fetch cookieless analytics for 7, 30, or 90 days.
	 *
	 * @return void
	 */
	public function ajax_get_analytics(): void {
		Security::verify_ajax( 'admin_analytics', 'nonce', true );

		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30;
		$data = Analytics::get_dashboard_data( $days );

		wp_send_json_success( $data );
	}

	/**
	 * AJAX: Reset plugin settings to clean defaults.
	 *
	 * @return void
	 */
	public function ajax_reset_settings(): void {
		Security::verify_ajax( 'admin_reset', 'nonce', true );

		$defaults = Options::get_defaults();
		update_option( S2SWP_OPTION_KEY, $defaults, false );
		Options::flush_cache();

		wp_send_json_success(
			array(
				'message'  => __( 'Configuración restaurada a valores por defecto.', 'share2socialwp' ),
				'settings' => $this->get_masked_settings(),
			)
		);
	}

	/**
	 * Handle authenticated CSV export of leads.
	 *
	 * @return void
	 */
	public function handle_export_leads(): void {
		Security::require_admin();

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ) : '';
		if ( ! Security::verify_nonce( $nonce, 'export_leads' ) ) {
			wp_die( esc_html__( 'Token de seguridad inválido.', 'share2socialwp' ), 403 );
		}

		Analytics::stream_leads_csv();
	}
}
