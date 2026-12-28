<?php
/**
 * Activador, desactivador y migrador de esquema para SlideRevWP.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Activator encargada del ciclo de vida de instalación y actualización de BD.
 */
class Activator {

	/**
	 * Ejecutado al activar el plugin desde WordPress.
	 *
	 * @param bool $network_wide Indica si la activación es a nivel de red en Multisite.
	 * @return void
	 */
	public static function activate( bool $network_wide = false ): void {
		self::check_requirements();

		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::install_single_site();
				restore_current_blog();
			}
		} else {
			self::install_single_site();
		}
	}

	/**
	 * Ejecutado al desactivar el plugin.
	 *
	 * Limpia cachés temporales sin eliminar las tablas ni los sliders creados por el usuario.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		delete_transient( Updater::TRANSIENT_CACHE_KEY );
		delete_site_transient( 'update_plugins' );
		flush_rewrite_rules();
	}

	/**
	 * Verifica si la versión de esquema de BD cambió y ejecuta la actualización.
	 *
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		$installed_db_version = (string) get_option( 'srwp_db_version', '' );

		if ( version_compare( $installed_db_version, SRWP_DB_VERSION, '<' ) ) {
			$database = new Database();
			$database->create_tables();
			update_option( 'srwp_db_version', SRWP_DB_VERSION, false );
		}
	}

	/**
	 * Comprueba los requisitos mínimos de PHP y WordPress antes de activar.
	 *
	 * @return void
	 */
	private static function check_requirements(): void {
		global $wp_version;

		if ( version_compare( PHP_VERSION, SRWP_MIN_PHP_VERSION, '<' ) ) {
			deactivate_plugins( SRWP_PLUGIN_BASENAME );
			wp_die(
				sprintf(
					/* translators: 1: versión mínima de PHP, 2: versión actual de PHP */
					esc_html__( 'SlideRevWP requiere PHP %1$s o superior. Tu servidor ejecuta PHP %2$s.', 'sliderevwp' ),
					esc_html( SRWP_MIN_PHP_VERSION ),
					esc_html( PHP_VERSION )
				),
				esc_html__( 'Requisitos no cumplidos — SlideRevWP', 'sliderevwp' ),
				array( 'back_link' => true )
			);
		}

		if ( version_compare( (string) $wp_version, SRWP_MIN_WP_VERSION, '<' ) ) {
			deactivate_plugins( SRWP_PLUGIN_BASENAME );
			wp_die(
				sprintf(
					/* translators: 1: versión mínima de WordPress, 2: versión actual de WordPress */
					esc_html__( 'SlideRevWP requiere WordPress %1$s o superior. Estás ejecutando WordPress %2$s.', 'sliderevwp' ),
					esc_html( SRWP_MIN_WP_VERSION ),
					esc_html( (string) $wp_version )
				),
				esc_html__( 'Requisitos no cumplidos — SlideRevWP', 'sliderevwp' ),
				array( 'back_link' => true )
			);
		}
	}

	/**
	 * Instala tablas, opciones iniciales y un slider de demostración en el sitio actual.
	 *
	 * @return void
	 */
	private static function install_single_site(): void {
		$database = new Database();
		$database->create_tables();

		update_option( 'srwp_db_version', SRWP_DB_VERSION, false );

		if ( false === get_option( 'srwp_installed_at', false ) ) {
			add_option( 'srwp_installed_at', current_time( 'mysql' ), '', false );
		}

		// Crear un slider de demostración solo si la base de datos está vacía.
		$stats = $database->get_stats();
		if ( 0 === $stats['total_sliders'] ) {
			self::seed_demo_slider( $database );
		}

		flush_rewrite_rules();
	}

	/**
	 * Inserta un slider Hero de demostración con capas animadas para pruebas inmediatas.
	 *
	 * @param Database $database Instancia de base de datos.
	 * @return void
	 */
	private static function seed_demo_slider( Database $database ): void {
		$slider_id = $database->create_slider(
			array(
				'title'    => __( 'Hero Demo SlideRevWP', 'sliderevwp' ),
				'alias'    => 'hero-demo',
				'params'   => Database::get_default_slider_params(),
				'settings' => Database::get_default_slider_settings(),
				'status'   => 'publish',
			)
		);

		if ( is_wp_error( $slider_id ) ) {
			return;
		}

		$demo_layers = array(
			array(
				'id'         => 'layer-badge-1',
				'type'       => 'text',
				'name'       => __( 'Insignia Superior', 'sliderevwp' ),
				'content'    => __( 'MOTOR VISUAL V1.0', 'sliderevwp' ),
				'position'   => array(
					'desktop' => array(
						'x' => 80,
						'y' => 150,
						'w' => 220,
						'h' => 36,
					),
				),
				'styles'     => array(
					'fontSize'      => '12px',
					'fontWeight'    => '700',
					'letterSpacing' => '0.12em',
					'color'         => '#38bdf8',
					'background'    => 'rgba(56, 189, 248, 0.14)',
					'borderRadius'  => '999px',
					'padding'       => '8px 16px',
				),
				'animations' => array(
					'in'   => array(
						'type'     => 'fadeUp',
						'delay'    => 200,
						'duration' => 600,
						'easing'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
					),
					'out'  => array(
						'type'     => 'fadeOut',
						'duration' => 400,
					),
					'loop' => array(
						'type' => 'none',
					),
				),
			),
			array(
				'id'         => 'layer-heading-1',
				'type'       => 'text',
				'name'       => __( 'Título Principal', 'sliderevwp' ),
				'content'    => __( 'Crea Sliders y Hero Sections de Alto Impacto', 'sliderevwp' ),
				'position'   => array(
					'desktop' => array(
						'x' => 80,
						'y' => 205,
						'w' => 760,
						'h' => 140,
					),
				),
				'styles'     => array(
					'fontSize'   => '54px',
					'fontWeight' => '800',
					'lineHeight' => '1.1',
					'color'      => '#ffffff',
				),
				'animations' => array(
					'in'   => array(
						'type'     => 'fadeUp',
						'delay'    => 400,
						'duration' => 750,
						'easing'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
					),
					'out'  => array(
						'type'     => 'fadeOut',
						'duration' => 400,
					),
					'loop' => array(
						'type' => 'none',
					),
				),
			),
			array(
				'id'         => 'layer-cta-1',
				'type'       => 'button',
				'name'       => __( 'Botón CTA', 'sliderevwp' ),
				'content'    => __( 'Explorar SlideRevWP', 'sliderevwp' ),
				'href'       => '#sliderevwp',
				'position'   => array(
					'desktop' => array(
						'x' => 80,
						'y' => 380,
						'w' => 230,
						'h' => 54,
					),
				),
				'styles'     => array(
					'fontSize'     => '16px',
					'fontWeight'   => '600',
					'color'        => '#0f172a',
					'background'   => '#38bdf8',
					'borderRadius' => '10px',
					'padding'      => '14px 28px',
				),
				'animations' => array(
					'in'   => array(
						'type'     => 'zoomIn',
						'delay'    => 650,
						'duration' => 600,
						'easing'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
					),
					'out'  => array(
						'type'     => 'fadeOut',
						'duration' => 350,
					),
					'loop' => array(
						'type' => 'none',
					),
				),
			),
		);

		$database->save_slide(
			$slider_id,
			array(
				'slide_order'   => 0,
				'params'        => Database::get_default_slide_params(),
				'layers'        => $demo_layers,
				'static_styles' => '',
			)
		);
	}
}
