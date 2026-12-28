<?php
/**
 * Sistema de actualizaciones automáticas y manuales desde GitHub para SlideRevWP.
 *
 * Consulta un archivo `info.json` público en GitHub utilizando `wp_remote_get()`,
 * cachea la respuesta con transients de WordPress y se integra con los filtros
 * nativos de actualizaciones del núcleo de WordPress.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Updater para gestión de actualizaciones vía GitHub (`info.json`).
 */
class Updater {

	/**
	 * Clave del transient donde se almacena la respuesta de `info.json`.
	 */
	public const TRANSIENT_CACHE_KEY = 'srwp_github_update_info';

	/**
	 * Acción `admin-post` para forzar la comprobación manual de actualizaciones.
	 */
	public const ACTION_CHECK_UPDATES = 'srwp_check_updates';

	/**
	 * Acción de nonce para validar la petición manual de actualizaciones.
	 */
	public const NONCE_CHECK_UPDATES = 'srwp_check_updates_nonce';

	/**
	 * Prefijo del transient por usuario para mostrar el aviso de resultado en WP Admin.
	 */
	private const NOTICE_TRANSIENT_PREFIX = 'srwp_update_notice_';

	/**
	 * URL remota al archivo `info.json` en GitHub.
	 *
	 * @var string
	 */
	private string $info_url;

	/**
	 * Duración de caché en segundos (por defecto 12 horas).
	 *
	 * @var int
	 */
	private int $cache_ttl;

	/**
	 * Constructor del Updater.
	 *
	 * @param string|null $info_url  URL opcional al archivo `info.json`.
	 * @param int         $cache_ttl Tiempo de vida del transient en segundos.
	 */
	public function __construct( ?string $info_url = null, int $cache_ttl = 43200 ) {
		$this->info_url  = $info_url ?? SRWP_UPDATE_JSON_URL;
		$this->cache_ttl = max( 300, $cache_ttl );
	}

	/**
	 * Registra todos los hooks nativos de actualización y enlaces de acción.
	 *
	 * @return void
	 */
	public function register(): void {
		// Filtros nativos del sistema de actualizaciones de WordPress.
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info_modal' ), 20, 3 );
		add_filter( 'upgrader_post_install', array( $this, 'after_install' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache_after_upgrade' ), 10, 2 );

		// Enlaces en la lista de plugins (Plugins > Plugins instalados).
		add_filter( 'plugin_action_links_' . SRWP_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );

		// Endpoint admin-post para el botón "Buscar actualizaciones".
		add_action( 'admin_post_' . self::ACTION_CHECK_UPDATES, array( $this, 'handle_manual_update_check' ) );

		// Mostrar aviso administrativo con el resultado de la búsqueda manual.
		add_action( 'admin_notices', array( $this, 'render_admin_notice' ) );
	}

	/**
	 * Genera una URL firmada con nonce para ejecutar "Buscar actualizaciones".
	 *
	 * @param string $redirect_to URL de retorno tras la comprobación (por defecto la página actual).
	 * @return string
	 */
	public function get_check_updates_url( string $redirect_to = '' ): string {
		$args = array(
			'action' => self::ACTION_CHECK_UPDATES,
		);

		if ( '' !== $redirect_to ) {
			$args['redirect_to'] = $redirect_to;
		}

		$url = add_query_arg( $args, admin_url( 'admin-post.php' ) );

		return wp_nonce_url( $url, self::NONCE_CHECK_UPDATES );
	}

	/**
	 * Añade el enlace "Buscar actualizaciones" y "Dashboard" en la tabla de plugins.
	 *
	 * @param string[] $links Enlaces existentes del plugin.
	 * @return string[]
	 */
	public function add_plugin_action_links( array $links ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$dashboard_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=sliderevwp' ) ),
			esc_html__( 'Dashboard', 'sliderevwp' )
		);

		$check_url = $this->get_check_updates_url( admin_url( 'plugins.php' ) );

		$update_link = sprintf(
			'<a href="%s" style="font-weight:600;color:#2271b1;">%s</a>',
			esc_url( $check_url ),
			esc_html__( 'Buscar actualizaciones', 'sliderevwp' )
		);

		array_unshift( $links, $dashboard_link, $update_link );

		return $links;
	}

	/**
	 * Añade metadatos de soporte (WhatsApp) y enlace rápido en la fila del plugin.
	 *
	 * @param string[] $meta        Metadatos actuales.
	 * @param string   $plugin_file Archivo basename del plugin evaluado.
	 * @return string[]
	 */
	public function add_plugin_row_meta( array $meta, string $plugin_file ): array {
		if ( SRWP_PLUGIN_BASENAME !== $plugin_file ) {
			return $meta;
		}

		$meta[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s (%s)</a>',
			esc_url( SRWP_SUPPORT_WHATSAPP_URL ),
			esc_html__( 'Soporte WhatsApp', 'sliderevwp' ),
			esc_html( SRWP_SUPPORT_WHATSAPP )
		);

		return $meta;
	}

	/**
	 * Consulta el archivo remoto `info.json` en GitHub usando caché por transient.
	 *
	 * @param bool $force_refresh Si es true, omite y limpia el transient antes de consultar.
	 * @return array<string, mixed>|\WP_Error Datos decodificados del JSON o WP_Error.
	 */
	public function fetch_remote_info( bool $force_refresh = false ): array|\WP_Error {
		if ( $force_refresh ) {
			delete_transient( self::TRANSIENT_CACHE_KEY );
		} else {
			$cached = get_transient( self::TRANSIENT_CACHE_KEY );
			if ( is_array( $cached ) && ! empty( $cached['version'] ) ) {
				return $cached;
			}
		}

		/**
		 * Permite sobrescribir la URL del archivo `info.json` de actualizaciones.
		 *
		 * @param string $info_url URL al archivo info.json en GitHub.
		 */
		$remote_url = (string) apply_filters( 'srwp_updater_info_url', $this->info_url );

		$response = wp_remote_get(
			$remote_url,
			array(
				'timeout'    => 12,
				'sslverify'  => true,
				'user-agent' => 'SlideRevWP/' . SRWP_VERSION . '; ' . home_url( '/' ),
				'headers'    => array(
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
				'srwp_updater_http_error',
				sprintf(
					/* translators: %d: código HTTP devuelto por GitHub */
					__( 'El servidor de actualizaciones respondió con el código HTTP %d.', 'sliderevwp' ),
					$status_code
				)
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) || empty( $data['version'] ) || empty( $data['download_url'] ) ) {
			return new \WP_Error(
				'srwp_updater_invalid_json',
				__( 'El archivo info.json remoto no contiene un formato de actualización válido.', 'sliderevwp' )
			);
		}

		$ttl = (int) apply_filters( 'srwp_updater_cache_ttl', $this->cache_ttl );
		set_transient( self::TRANSIENT_CACHE_KEY, $data, max( 300, $ttl ) );

		return $data;
	}

	/**
	 * Inyecta información de actualización en el transient `update_plugins` de WordPress.
	 *
	 * @param mixed $transient Objeto transient de WordPress.
	 * @return mixed
	 */
	public function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) ) {
			return $transient;
		}

		$remote_version = sanitize_text_field( (string) $remote['version'] );
		$requires_wp    = sanitize_text_field( (string) ( $remote['requires'] ?? SRWP_MIN_WP_VERSION ) );
		$requires_php   = sanitize_text_field( (string) ( $remote['requires_php'] ?? SRWP_MIN_PHP_VERSION ) );
		$tested_wp      = sanitize_text_field( (string) ( $remote['tested'] ?? '' ) );
		$download_url   = esc_url_raw( (string) $remote['download_url'] );

		$plugin_obj = (object) array(
			'id'           => SRWP_PLUGIN_BASENAME,
			'slug'         => 'sliderevwp',
			'plugin'       => SRWP_PLUGIN_BASENAME,
			'new_version'  => $remote_version,
			'url'          => esc_url_raw( (string) ( $remote['homepage'] ?? '' ) ),
			'package'      => $download_url,
			'tested'       => $tested_wp,
			'requires'     => $requires_wp,
			'requires_php' => $requires_php,
			'icons'        => is_array( $remote['icons'] ?? null ) ? $remote['icons'] : array(),
			'banners'      => is_array( $remote['banners'] ?? null ) ? $remote['banners'] : array(),
		);

		$is_newer       = version_compare( SRWP_VERSION, $remote_version, '<' );
		$wp_compatible  = version_compare( (string) get_bloginfo( 'version' ), $requires_wp, '>=' );
		$php_compatible = version_compare( PHP_VERSION, $requires_php, '>=' );

		if ( $is_newer && $wp_compatible && $php_compatible ) {
			$transient->response[ SRWP_PLUGIN_BASENAME ] = $plugin_obj;
			unset( $transient->no_update[ SRWP_PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ SRWP_PLUGIN_BASENAME ] = $plugin_obj;
			unset( $transient->response[ SRWP_PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Proporciona los detalles del plugin para el modal "Ver detalles de la versión".
	 *
	 * @param false|object|array<string, mixed> $result Resultado actual del filtro.
	 * @param string                            $action Acción solicitada a `plugins_api`.
	 * @param object                            $args   Argumentos de la solicitud.
	 * @return false|object|array<string, mixed>
	 */
	public function plugin_info_modal( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || 'sliderevwp' !== $args->slug ) {
			return $result;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) ) {
			return $result;
		}

		$sections = array();
		if ( is_array( $remote['sections'] ?? null ) ) {
			foreach ( $remote['sections'] as $key => $html ) {
				$sections[ sanitize_key( (string) $key ) ] = wp_kses_post( (string) $html );
			}
		}

		return (object) array(
			'name'           => sanitize_text_field( (string) ( $remote['name'] ?? 'SlideRevWP' ) ),
			'slug'           => 'sliderevwp',
			'version'        => sanitize_text_field( (string) $remote['version'] ),
			'author'         => wp_kses_post( (string) ( $remote['author'] ?? 'Abel Daza' ) ),
			'author_profile' => esc_url_raw( (string) ( $remote['author_profile'] ?? SRWP_SUPPORT_WHATSAPP_URL ) ),
			'homepage'       => esc_url_raw( (string) ( $remote['homepage'] ?? '' ) ),
			'requires'       => sanitize_text_field( (string) ( $remote['requires'] ?? SRWP_MIN_WP_VERSION ) ),
			'tested'         => sanitize_text_field( (string) ( $remote['tested'] ?? '' ) ),
			'requires_php'   => sanitize_text_field( (string) ( $remote['requires_php'] ?? SRWP_MIN_PHP_VERSION ) ),
			'last_updated'   => sanitize_text_field( (string) ( $remote['last_updated'] ?? '' ) ),
			'download_link'  => esc_url_raw( (string) $remote['download_url'] ),
			'sections'       => $sections,
			'banners'        => is_array( $remote['banners'] ?? null ) ? $remote['banners'] : array(),
			'icons'          => is_array( $remote['icons'] ?? null ) ? $remote['icons'] : array(),
		);
	}

	/**
	 * Garantiza que la carpeta descomprimida desde GitHub conserve el slug `sliderevwp`.
	 *
	 * @param bool|mixed           $response   Respuesta de instalación.
	 * @param array<string, mixed> $hook_extra Metadatos del paquete instalado.
	 * @param array<string, mixed> $result     Resultado con rutas origen/destino.
	 * @return array<string, mixed>|mixed
	 */
	public function after_install( mixed $response, array $hook_extra, array $result ): mixed {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || SRWP_PLUGIN_BASENAME !== $hook_extra['plugin'] ) {
			return $result;
		}

		if ( ! $wp_filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		$proper_destination = trailingslashit( WP_PLUGIN_DIR ) . dirname( SRWP_PLUGIN_BASENAME );
		$current_dest       = isset( $result['destination'] ) ? untrailingslashit( (string) $result['destination'] ) : '';

		if ( '' !== $current_dest && $current_dest !== untrailingslashit( $proper_destination ) && $wp_filesystem ) {
			$wp_filesystem->move( $current_dest, $proper_destination, true );
			$result['destination']      = $proper_destination;
			$result['destination_name'] = dirname( SRWP_PLUGIN_BASENAME );
		}

		if ( is_plugin_active( SRWP_PLUGIN_BASENAME ) ) {
			activate_plugin( SRWP_PLUGIN_BASENAME );
		}

		return $result;
	}

	/**
	 * Limpia la caché de actualizaciones al finalizar una actualización del plugin.
	 *
	 * @param \WP_Upgrader         $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones de la actualización.
	 * @return void
	 */
	public function purge_cache_after_upgrade( \WP_Upgrader $upgrader, array $options ): void {
		if (
			( $options['action'] ?? '' ) === 'update' &&
			( $options['type'] ?? '' ) === 'plugin' &&
			! empty( $options['plugins'] ) &&
			is_array( $options['plugins'] ) &&
			in_array( SRWP_PLUGIN_BASENAME, $options['plugins'], true )
		) {
			delete_transient( self::TRANSIENT_CACHE_KEY );
		}
	}

	/**
	 * Procesa el clic en "Buscar actualizaciones", limpia cachés y guarda el aviso de resultado.
	 *
	 * @return void
	 */
	public function handle_manual_update_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para buscar actualizaciones.', 'sliderevwp' ), 403 );
		}

		check_admin_referer( self::NONCE_CHECK_UPDATES );

		// Limpiar transient propio y caché de actualizaciones de WordPress.
		delete_transient( self::TRANSIENT_CACHE_KEY );
		delete_site_transient( 'update_plugins' );

		$remote = $this->fetch_remote_info( true );

		// Forzar a WordPress a recalcular el transient nativo de actualizaciones.
		if ( function_exists( 'wp_update_plugins' ) ) {
			wp_update_plugins();
		}

		$user_id = get_current_user_id();

		if ( is_wp_error( $remote ) ) {
			set_transient(
				self::NOTICE_TRANSIENT_PREFIX . $user_id,
				array(
					'status'  => 'error',
					'message' => $remote->get_error_message(),
				),
				120
			);
		} else {
			$remote_version = sanitize_text_field( (string) $remote['version'] );
			$changelog_html = wp_kses_post( (string) ( $remote['sections']['changelog'] ?? '' ) );

			if ( version_compare( SRWP_VERSION, $remote_version, '<' ) ) {
				set_transient(
					self::NOTICE_TRANSIENT_PREFIX . $user_id,
					array(
						'status'    => 'update_available',
						'version'   => $remote_version,
						'changelog' => $changelog_html,
					),
					120
				);
			} else {
				set_transient(
					self::NOTICE_TRANSIENT_PREFIX . $user_id,
					array(
						'status'  => 'up_to_date',
						'version' => SRWP_VERSION,
					),
					120
				);
			}
		}

		$redirect_to = isset( $_REQUEST['redirect_to'] )
			? esc_url_raw( wp_unslash( (string) $_REQUEST['redirect_to'] ) )
			: wp_get_referer();

		if ( empty( $redirect_to ) ) {
			$redirect_to = admin_url( 'admin.php?page=sliderevwp' );
		}

		wp_safe_redirect( $redirect_to );
		exit;
	}

	/**
	 * Renderiza el aviso en WP Admin tras una búsqueda manual de actualizaciones.
	 *
	 * @return void
	 */
	public function render_admin_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$key    = self::NOTICE_TRANSIENT_PREFIX . get_current_user_id();
		$notice = get_transient( $key );

		if ( ! is_array( $notice ) || empty( $notice['status'] ) ) {
			return;
		}

		delete_transient( $key );

		if ( 'update_available' === $notice['status'] ) {
			$new_version = esc_html( (string) ( $notice['version'] ?? '' ) );
			$update_url  = wp_nonce_url(
				self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( SRWP_PLUGIN_BASENAME ) ),
				'upgrade-plugin_' . SRWP_PLUGIN_BASENAME
			);

			echo '<div class="notice notice-warning is-dismissible">';
			echo '<p><strong>' . esc_html__( 'SlideRevWP — Nueva actualización disponible:', 'sliderevwp' ) . '</strong> ';
			printf(
				/* translators: 1: nueva versión disponible, 2: versión actual */
				esc_html__( 'La versión %1$s ya está disponible (actualmente tienes la %2$s).', 'sliderevwp' ),
				'<code>v' . $new_version . '</code>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'<code>v' . esc_html( SRWP_VERSION ) . '</code>'
			);
			echo ' <a href="' . esc_url( $update_url ) . '" class="button button-primary button-small" style="margin-left:8px;">'
				. esc_html__( 'Actualizar ahora', 'sliderevwp' ) . '</a></p>';

			if ( ! empty( $notice['changelog'] ) ) {
				echo '<div style="margin:8px 0 12px;padding:10px 14px;background:#f8fafc;border-left:3px solid #2271b1;max-height:180px;overflow:auto;">';
				echo '<strong>' . esc_html__( 'Novedades (Changelog):', 'sliderevwp' ) . '</strong>';
				echo wp_kses_post( (string) $notice['changelog'] );
				echo '</div>';
			}

			echo '</div>';
			return;
		}

		if ( 'up_to_date' === $notice['status'] ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			printf(
				/* translators: %s: versión actual del plugin */
				esc_html__( 'SlideRevWP está actualizado. Ya estás ejecutando la última versión disponible (%s).', 'sliderevwp' ),
				'<strong>v' . esc_html( SRWP_VERSION ) . '</strong>'
			);
			echo '</p></div>';
			return;
		}

		if ( 'error' === $notice['status'] ) {
			echo '<div class="notice notice-error is-dismissible"><p>';
			echo '<strong>' . esc_html__( 'SlideRevWP — No se pudo comprobar actualizaciones:', 'sliderevwp' ) . '</strong> ';
			echo esc_html( (string) ( $notice['message'] ?? __( 'Error desconocido al conectar con GitHub.', 'sliderevwp' ) ) );
			echo '</p></div>';
		}
	}
}
