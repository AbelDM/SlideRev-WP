<?php
/**
 * Integración nativa de SlideRevWP con WPBakery Page Builder.
 *
 * Detecta de forma segura si WPBakery está activo (`defined('WPB_VC_VERSION')` en `vc_before_init`),
 * registra el elemento `SlideRevWP` con `vc_map()` usando el ícono SVG oficial y reutiliza
 * el motor de renderizado de `Shortcode` para garantizar paridad visual y carga condicional.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase WPBakery para el elemento nativo `[sliderevwp_vc]`.
 */
class WPBakery {

	/**
	 * Tag del shortcode registrado para WPBakery.
	 */
	public const SHORTCODE_TAG = 'sliderevwp_vc';

	/**
	 * Gestor de base de datos.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Motor de renderizado compartido.
	 *
	 * @var Shortcode
	 */
	private Shortcode $shortcode;

	/**
	 * Constructor.
	 *
	 * @param Database       $database  Gestor de base de datos.
	 * @param Shortcode|null $shortcode Motor de shortcode compartido.
	 */
	public function __construct( Database $database, ?Shortcode $shortcode = null ) {
		$this->database  = $database;
		$this->shortcode = $shortcode ?? new Shortcode( $database );
	}

	/**
	 * Registra los hooks de integración segura con WPBakery Page Builder.
	 *
	 * @return void
	 */
	public function register(): void {
		// Registrar siempre el shortcode para que el contenido publicado siga funcionando.
		add_shortcode( self::SHORTCODE_TAG, array( $this, 'render_element' ) );

		// Mapear el elemento únicamente cuando WPBakery está instalado y activo.
		add_action( 'vc_before_init', array( $this, 'map_vc_element' ) );
	}

	/**
	 * Registra el elemento "SlideRevWP" en el catálogo de WPBakery mediante `vc_map()`.
	 *
	 * @return void
	 */
	public function map_vc_element(): void {
		if ( ! defined( 'WPB_VC_VERSION' ) || ! function_exists( 'vc_map' ) ) {
			return;
		}

		vc_map(
			array(
				'name'        => __( 'SlideRevWP', 'sliderevwp' ),
				'description' => __( 'Inserta un slider, carrusel o hero section creado con SlideRevWP.', 'sliderevwp' ),
				'base'        => self::SHORTCODE_TAG,
				'category'    => __( 'Content', 'sliderevwp' ),
				'icon'        => SRWP_PLUGIN_URL . 'assets/images/sliderevwp-icon.svg',
				'params'      => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Seleccionar Slider', 'sliderevwp' ),
						'param_name'  => 'slider_alias',
						'value'       => $this->get_slider_dropdown_options(),
						'admin_label' => true,
						'save_always' => true,
						'description' => __( 'Elige uno de tus sliders guardados en SlideRevWP.', 'sliderevwp' ),
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Alias manual (Opcional)', 'sliderevwp' ),
						'param_name'  => 'manual_alias',
						'value'       => '',
						'admin_label' => true,
						'description' => __( 'Si escribes un alias manualmente aquí, tendrá prioridad sobre el selector superior.', 'sliderevwp' ),
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Offset / Margen superior', 'sliderevwp' ),
						'param_name'  => 'offset',
						'value'       => '',
						'description' => __( 'Ejemplo: 0px, 40px o -20px para superponer bajo un header transparente.', 'sliderevwp' ),
					),
					array(
						'type'        => 'textfield',
						'heading'     => __( 'Clase CSS extra', 'sliderevwp' ),
						'param_name'  => 'el_class',
						'value'       => '',
						'description' => __( 'Añade clases CSS personalizadas separadas por espacio.', 'sliderevwp' ),
					),
					array(
						'type'       => 'css_editor',
						'heading'    => __( 'Caja CSS', 'sliderevwp' ),
						'param_name' => 'css',
						'group'      => __( 'Opciones de diseño', 'sliderevwp' ),
					),
				),
			)
		);
	}

	/**
	 * Renderiza el elemento de WPBakery reutilizando `Shortcode::render_slider()`.
	 *
	 * @param array<string, mixed>|string $atts Atributos configurados en el modal de WPBakery.
	 * @return string
	 */
	public function render_element( array|string $atts ): string {
		$parsed = shortcode_atts(
			array(
				'slider_alias' => '',
				'manual_alias' => '',
				'offset'       => '',
				'el_class'     => '',
				'css'          => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE_TAG
		);

		$effective_alias = '' !== trim( (string) $parsed['manual_alias'] )
			? (string) $parsed['manual_alias']
			: (string) $parsed['slider_alias'];

		// Integración estándar con Design Options (`css_editor`) de WPBakery.
		$vc_css_class = '';
		if ( ! empty( $parsed['css'] ) && function_exists( 'vc_shortcode_custom_css_class' ) ) {
			$vc_css_class = (string) apply_filters(
				defined( 'VC_SHORTCODE_CUSTOM_CSS_FILTER_TAG' ) ? VC_SHORTCODE_CUSTOM_CSS_FILTER_TAG : 'vc_shortcodes_css_class',
				vc_shortcode_custom_css_class( (string) $parsed['css'], ' ' ),
				self::SHORTCODE_TAG,
				$parsed
			);
		}

		$combined_classes = trim( (string) $parsed['el_class'] . ' ' . $vc_css_class );

		return $this->shortcode->render_slider(
			array(
				'alias'    => $effective_alias,
				'offset'   => (string) $parsed['offset'],
				'el_class' => $combined_classes,
			)
		);
	}

	/**
	 * Construye el array asociativo `Etiqueta => alias` para el dropdown de WPBakery
	 * consultando dinámicamente `{$wpdb->prefix}srwp_sliders`.
	 *
	 * @return array<string, string>
	 */
	private function get_slider_dropdown_options(): array {
		$options = array(
			__( '— Seleccionar un Slider —', 'sliderevwp' ) => '',
		);

		if ( ! $this->database->tables_exist() ) {
			return $options;
		}

		$sliders = $this->database->get_sliders(
			array(
				'status'  => 'publish',
				'orderby' => 'title',
				'order'   => 'ASC',
				'limit'   => 200,
			)
		);

		foreach ( $sliders as $slider ) {
			$label             = sprintf( '%s (%s)', (string) $slider['title'], (string) $slider['alias'] );
			$options[ $label ] = (string) $slider['alias'];
		}

		return $options;
	}
}
