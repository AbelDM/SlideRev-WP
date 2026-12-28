<?php
/**
 * Plugin Name:       SlideRevWP
 * Plugin URI:        https://github.com/AbelDM/SlideRev-WP
 * Description:       Constructor visual profesional de sliders, carruseles, hero sections y animaciones dinámicas con motor Vanilla JS, editor React, soporte para Gutenberg y WPBakery Page Builder.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sliderevwp
 * Domain Path:       /languages
 *
 * Soporte / Contacto: WhatsApp +51 994447715
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

// Evitar acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constantes globales del plugin SlideRevWP.
 */
define( 'SRWP_VERSION', '1.2.0' );
define( 'SRWP_DB_VERSION', '1.0.0' );
define( 'SRWP_MIN_PHP_VERSION', '8.2' );
define( 'SRWP_MIN_WP_VERSION', '6.4' );
define( 'SRWP_PLUGIN_FILE', __FILE__ );
define( 'SRWP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SRWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SRWP_TEXT_DOMAIN', 'sliderevwp' );
define( 'SRWP_SUPPORT_WHATSAPP', '+51 994447715' );
define( 'SRWP_SUPPORT_WHATSAPP_URL', 'https://wa.me/51994447715' );
define( 'SRWP_UPDATE_JSON_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/info.json' );

/**
 * Autoloader PSR-4 nativo (sin dependencia obligatoria de Composer en producción).
 *
 * Mapea el namespace `SlideRevWP\` tanto a archivos con convención WordPress
 * (`includes/class-srwp-{kebab-case}.php`) como a rutas PSR-4 estándar (`includes/{Sub}/{Class}.php`).
 */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'SlideRevWP\\';

		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$parts          = explode( '\\', $relative_class );
		$class_name     = array_pop( $parts );

		// Convertir subdirectorios de namespace a minúsculas para convención WP.
		$sub_dir_wp = '';
		if ( ! empty( $parts ) ) {
			$sub_dir_wp = implode( DIRECTORY_SEPARATOR, array_map( 'strtolower', $parts ) ) . DIRECTORY_SEPARATOR;
		}

		// Convertir nombre de clase (Admin_Menu, Rest_Api, WPBakery) a kebab-case (admin-menu, rest-api, wpbakery).
		$kebab_name = strtolower( str_replace( '_', '-', $class_name ) );
		$wp_file    = SRWP_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . $sub_dir_wp . 'class-srwp-' . $kebab_name . '.php';

		if ( is_readable( $wp_file ) ) {
			require_once $wp_file;
			return;
		}

		// Respaldo PSR-4 estándar para sub-clases futuras.
		$psr4_file = SRWP_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';

		if ( is_readable( $psr4_file ) ) {
			require_once $psr4_file;
		}
	}
);

/**
 * Hooks de activación y desactivación del plugin.
 */
register_activation_hook( __FILE__, array( Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Activator::class, 'deactivate' ) );

/**
 * Clase contenedora principal del plugin (Patrón Singleton).
 *
 * Orquesta la inicialización de componentes en backend, API REST,
 * actualizaciones desde GitHub, frontend y constructores visuales.
 */
final class Plugin {

	/**
	 * Instancia única del plugin.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Gestor de base de datos personalizada.
	 *
	 * @var Database
	 */
	public Database $database;

	/**
	 * Gestor del menú y vistas de administración.
	 *
	 * @var Admin_Menu|null
	 */
	public ?Admin_Menu $admin_menu = null;

	/**
	 * Gestor de actualizaciones desde GitHub.
	 *
	 * @var Updater|null
	 */
	public ?Updater $updater = null;

	/**
	 * Devuelve la instancia única de SlideRevWP\Plugin.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor privado para garantizar el patrón Singleton.
	 */
	private function __construct() {
		$this->database = new Database();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'init_components' ), 10 );
	}

	/**
	 * Evita la clonación del Singleton.
	 */
	private function __clone() {}

	/**
	 * Evita la deserialización del Singleton.
	 *
	 * @throws \LogicException Siempre que se intente deserializar.
	 */
	public function __wakeup(): void {
		throw new \LogicException( 'No se permite deserializar la instancia de SlideRevWP\\Plugin.' );
	}

	/**
	 * Carga el dominio de traducciones del plugin.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			SRWP_TEXT_DOMAIN,
			false,
			dirname( SRWP_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Inicializa los subsistemas del plugin de forma segura.
	 *
	 * @return void
	 */
	public function init_components(): void {
		// Verificar compatibilidad de versión de PHP antes de arrancar.
		if ( version_compare( PHP_VERSION, SRWP_MIN_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'render_php_version_notice' ) );
			return;
		}

		// Ejecutar migración automática de esquema si cambió SRWP_DB_VERSION.
		Activator::maybe_upgrade();

		// Sistema de actualizaciones desde GitHub (requerido en admin y cron de WP).
		$this->updater = new Updater();
		$this->updater->register();

		// Menú y dashboard de administración.
		if ( is_admin() ) {
			$this->admin_menu = new Admin_Menu( $this->database, $this->updater );
			$this->admin_menu->register();
		}

		// Endpoints REST API (Fase 2).
		if ( class_exists( Rest_Api::class ) ) {
			$rest_api = new Rest_Api( $this->database );
			$rest_api->register();
		}

		// Motor frontend: Shortcode y Bloque de Gutenberg (Fase 3).
		$shortcode = null;
		if ( class_exists( Shortcode::class ) ) {
			$shortcode = new Shortcode( $this->database );
			$shortcode->register();
		}

		// Integración nativa con WPBakery Page Builder (Fase 3).
		if ( class_exists( WPBakery::class ) ) {
			$wpbakery = new WPBakery( $this->database, $shortcode );
			$wpbakery->register();
		}
	}

	/**
	 * Muestra un aviso en WP Admin si el servidor no cumple con PHP 8.2+.
	 *
	 * @return void
	 */
	public function render_php_version_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$message = sprintf(
			/* translators: 1: versión mínima de PHP, 2: versión actual de PHP */
			esc_html__( 'SlideRevWP requiere PHP %1$s o superior. Tu servidor está ejecutando PHP %2$s.', 'sliderevwp' ),
			SRWP_MIN_PHP_VERSION,
			PHP_VERSION
		);

		printf( '<div class="notice notice-error"><p><strong>%s</strong></p></div>', $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Función auxiliar global para acceder a la instancia principal de SlideRevWP.
 *
 * @return Plugin
 */
function sliderevwp(): Plugin {
	return Plugin::instance();
}

// Arrancar SlideRevWP.
sliderevwp();
