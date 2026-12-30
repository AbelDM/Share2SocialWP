<?php
/**
 * Native WPBakery Page Builder elements for Share2SocialWP.
 *
 * Registers "Share2SocialWP Buttons" and "Share2SocialWP Click to Tweet"
 * elements inside WPBakery when vc_map() is available.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Loader;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPBakery
 */
final class WPBakery {

	/**
	 * Register WPBakery mapping on vc_before_init.
	 *
	 * @param Loader $loader Core hook loader.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->add_action( 'vc_before_init', array( $this, 'map_elements' ) );
	}

	/**
	 * Register native WPBakery elements via vc_map().
	 *
	 * @return void
	 */
	public function map_elements(): void {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$template_options = array( __( 'Usar global', 'share2socialwp' ) => '' );
		foreach ( ShareButtons::TEMPLATES as $tpl ) {
			$template_options[ ucfirst( $tpl ) ] = $tpl;
		}

		// 1. Share Buttons Element.
		vc_map(
			array(
				'name'        => __( 'Share2SocialWP — Botones', 'share2socialwp' ),
				'base'        => 'share2socialwp',
				'category'    => __( 'Social', 'share2socialwp' ),
				'description' => __( 'Inserta botones sociales ultraligeros y Zero-JS.', 'share2socialwp' ),
				'params'      => array(
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Redes (separadas por coma)', 'share2socialwp' ),
						'param_name'  => 'networks',
						'value'       => 'facebook,x,whatsapp,telegram,linkedin,copy',
						'description' => __( 'Ej: facebook,x,whatsapp,telegram,linkedin,pinterest,copy', 'share2socialwp' ),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Plantilla CSS', 'share2socialwp' ),
						'param_name' => 'style',
						'value'      => $template_options,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Tamaño', 'share2socialwp' ),
						'param_name' => 'size',
						'value'      => array(
							__( 'Usar global', 'share2socialwp' )  => '',
							__( 'Pequeño (S)', 'share2socialwp' )  => 'sm',
							__( 'Mediano (M)', 'share2socialwp' )  => 'md',
							__( 'Grande (L)', 'share2socialwp' )   => 'lg',
							__( 'Extra Grande (XL)', 'share2socialwp' ) => 'xl',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Alineación', 'share2socialwp' ),
						'param_name' => 'align',
						'value'      => array(
							__( 'Usar global', 'share2socialwp' )     => '',
							__( 'Izquierda', 'share2socialwp' )       => 'left',
							__( 'Centro', 'share2socialwp' )          => 'center',
							__( 'Derecha', 'share2socialwp' )         => 'right',
							__( 'Ancho completo', 'share2socialwp' )  => 'stretch',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Mostrar contadores', 'share2socialwp' ),
						'param_name' => 'counters',
						'value'      => array(
							__( 'Sí', 'share2socialwp' ) => 'true',
							__( 'No', 'share2socialwp' ) => 'false',
						),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'URL personalizada (opcional)', 'share2socialwp' ),
						'param_name' => 'url',
						'value'      => '',
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Texto personalizado (opcional)', 'share2socialwp' ),
						'param_name' => 'text',
						'value'      => '',
					),
				),
			)
		);

		// 2. Click to Tweet / Share Quote Element.
		vc_map(
			array(
				'name'        => __( 'Share2SocialWP — Click to Tweet', 'share2socialwp' ),
				'base'        => 's2swp_quote',
				'category'    => __( 'Social', 'share2socialwp' ),
				'description' => __( 'Caja citable compartible en X y WhatsApp.', 'share2socialwp' ),
				'params'      => array(
					array(
						'type'        => 'textarea',
						'heading'     => __( 'Texto de la cita', 'share2socialwp' ),
						'param_name'  => 'text',
						'value'       => '',
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Estilo visual', 'share2socialwp' ),
						'param_name' => 'style',
						'value'      => array(
							'Moderno'     => 'modern',
							'Minimalista' => 'minimal',
							'Oscuro'      => 'dark',
							'Acento'      => 'accent',
						),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Texto del botón CTA', 'share2socialwp' ),
						'param_name' => 'cta',
						'value'      => __( 'Compartir cita', 'share2socialwp' ),
					),
				),
			)
		);
	}
}
