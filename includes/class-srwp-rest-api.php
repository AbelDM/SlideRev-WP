<?php
/**
 * Endpoints REST API de SlideRevWP (`sliderevwp/v1`).
 *
 * Provee operaciones CRUD seguras para sliders, diapositivas y capas
 * consumidas por el Editor Visual React SPA y el bloque de Gutenberg.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Rest_Api para el namespace `sliderevwp/v1`.
 */
class Rest_Api {

	/**
	 * Namespace de la REST API.
	 */
	public const API_NAMESPACE = 'sliderevwp/v1';

	/**
	 * Tipos de capa permitidos en el editor visual.
	 *
	 * @var string[]
	 */
	private const ALLOWED_LAYER_TYPES = array( 'text', 'image', 'button', 'video', 'shape' );

	/**
	 * Breakpoints responsive soportados.
	 *
	 * @var string[]
	 */
	private const ALLOWED_BREAKPOINTS = array( 'desktop', 'laptop', 'tablet', 'mobile' );

	/**
	 * Gestor de base de datos.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Constructor.
	 *
	 * @param Database $database Instancia de Database.
	 */
	public function __construct( Database $database ) {
		$this->database = $database;
	}

	/**
	 * Registra el hook `rest_api_init`.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Declara todas las rutas REST de SlideRevWP.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// Colección de sliders.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_sliders' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
					'args'                => array(
						'status' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
						'search' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Recurso individual de slider.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)',
			array(
				'args' => array(
					'id' => array(
						'type'              => 'integer',
						'validate_callback' => static fn( mixed $param ): bool => is_numeric( $param ) && (int) $param > 0,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Guardado completo atómico (slider + todas las diapositivas y capas).
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/save-all',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_slider_bundle' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Duplicar slider.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/duplicate',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'duplicate_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Crear diapositiva dentro de un slider.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/slides',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_slide' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Actualizar o eliminar una diapositiva específica.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/slides/(?P<slide_id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_slide' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_slide' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Reordenar diapositivas.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/slides/reorder',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'reorder_slides' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Exportar slider completo en formato JSON portable.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/(?P<id>\d+)/export',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'export_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);

		// Importar slider desde JSON portable.
		register_rest_route(
			self::API_NAMESPACE,
			'/sliders/import',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'import_slider' ),
					'permission_callback' => array( $this, 'check_admin_permissions' ),
				),
			)
		);
	}

	/**
	 * Verifica que el usuario tenga capacidad de administración.
	 * WordPress valida automáticamente el header `X-WP-Nonce` en sesiones autenticadas.
	 *
	 * @param WP_REST_Request $request Solicitud REST entrante.
	 * @return bool|WP_Error
	 */
	public function check_admin_permissions( WP_REST_Request $request ): bool|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'srwp_rest_forbidden',
				__( 'No tienes permisos suficientes para administrar SlideRevWP.', 'sliderevwp' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * GET /sliders — Lista todos los sliders.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response
	 */
	public function get_sliders( WP_REST_Request $request ): WP_REST_Response {
		$sliders = $this->database->get_sliders(
			array(
				'status' => (string) ( $request->get_param( 'status' ) ?? '' ),
				'search' => (string) ( $request->get_param( 'search' ) ?? '' ),
			)
		);

		return new WP_REST_Response(
			array(
				'sliders' => $sliders,
				'total'   => count( $sliders ),
			),
			200
		);
	}

	/**
	 * GET /sliders/{id} — Devuelve un slider con todas sus diapositivas y capas.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$slider    = $this->database->get_slider_by_id( $slider_id, true );

		if ( null === $slider ) {
			return new WP_Error(
				'srwp_not_found',
				__( 'Slider no encontrado.', 'sliderevwp' ),
				array( 'status' => 404 )
			);
		}

		return new WP_REST_Response( $slider, 200 );
	}

	/**
	 * POST /sliders — Crea un nuevo slider y su primera diapositiva.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$slider_id = $this->database->create_slider(
			array(
				'title'    => sanitize_text_field( (string) ( $body['title'] ?? __( 'Nuevo Slider', 'sliderevwp' ) ) ),
				'alias'    => sanitize_title( (string) ( $body['alias'] ?? '' ) ),
				'params'   => $this->sanitize_slider_params( $body['params'] ?? Database::get_default_slider_params() ),
				'settings' => $this->sanitize_slider_settings( $body['settings'] ?? Database::get_default_slider_settings() ),
				'status'   => sanitize_key( (string) ( $body['status'] ?? 'publish' ) ),
			)
		);

		if ( is_wp_error( $slider_id ) ) {
			return $slider_id;
		}

		$this->database->save_slide(
			$slider_id,
			array(
				'slide_order' => 0,
				'params'      => Database::get_default_slide_params(),
				'layers'      => array(),
			)
		);

		$slider = $this->database->get_slider_by_id( $slider_id, true );

		return new WP_REST_Response( $slider, 201 );
	}

	/**
	 * PUT/PATCH /sliders/{id} — Actualiza metadatos, params y settings de un slider.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$body      = $request->get_json_params();

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'srwp_invalid_body', __( 'Cuerpo JSON inválido.', 'sliderevwp' ), array( 'status' => 400 ) );
		}

		$payload = array();

		if ( array_key_exists( 'title', $body ) ) {
			$payload['title'] = sanitize_text_field( (string) $body['title'] );
		}
		if ( array_key_exists( 'alias', $body ) ) {
			$payload['alias'] = sanitize_title( (string) $body['alias'] );
		}
		if ( array_key_exists( 'status', $body ) ) {
			$payload['status'] = sanitize_key( (string) $body['status'] );
		}
		if ( array_key_exists( 'params', $body ) ) {
			$payload['params'] = $this->sanitize_slider_params( $body['params'] );
		}
		if ( array_key_exists( 'settings', $body ) ) {
			$payload['settings'] = $this->sanitize_slider_settings( $body['settings'] );
		}

		$updated = $this->database->update_slider( $slider_id, $payload );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		return new WP_REST_Response( $this->database->get_slider_by_id( $slider_id, true ), 200 );
	}

	/**
	 * POST /sliders/{id}/save-all — Guarda slider + todas sus diapositivas en una sola petición.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_slider_bundle( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$body      = $request->get_json_params();

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'srwp_invalid_body', __( 'Cuerpo JSON inválido.', 'sliderevwp' ), array( 'status' => 400 ) );
		}

		$existing = $this->database->get_slider_by_id( $slider_id );
		if ( null === $existing ) {
			return new WP_Error( 'srwp_not_found', __( 'Slider no encontrado.', 'sliderevwp' ), array( 'status' => 404 ) );
		}

		// 1. Actualizar cabecera del slider.
		$slider_payload = array();
		if ( array_key_exists( 'title', $body ) ) {
			$slider_payload['title'] = sanitize_text_field( (string) $body['title'] );
		}
		if ( array_key_exists( 'alias', $body ) ) {
			$slider_payload['alias'] = sanitize_title( (string) $body['alias'] );
		}
		if ( array_key_exists( 'status', $body ) ) {
			$slider_payload['status'] = sanitize_key( (string) $body['status'] );
		}
		if ( array_key_exists( 'params', $body ) ) {
			$slider_payload['params'] = $this->sanitize_slider_params( $body['params'] );
		}
		if ( array_key_exists( 'settings', $body ) ) {
			$slider_payload['settings'] = $this->sanitize_slider_settings( $body['settings'] );
		}

		$slider_updated = $this->database->update_slider( $slider_id, $slider_payload );
		if ( is_wp_error( $slider_updated ) ) {
			return $slider_updated;
		}

		// 2. Sincronizar diapositivas y capas.
		if ( isset( $body['slides'] ) && is_array( $body['slides'] ) ) {
			$kept_ids = array();

			foreach ( $body['slides'] as $index => $raw_slide ) {
				if ( ! is_array( $raw_slide ) ) {
					continue;
				}

				$slide_id = isset( $raw_slide['id'] ) && is_numeric( $raw_slide['id'] ) && (int) $raw_slide['id'] > 0
					? (int) $raw_slide['id']
					: null;

				$saved_id = $this->database->save_slide(
					$slider_id,
					array(
						'slide_order'   => (int) $index,
						'params'        => $this->sanitize_slide_params( $raw_slide['params'] ?? array() ),
						'layers'        => $this->sanitize_layers( $raw_slide['layers'] ?? array() ),
						'static_styles' => wp_strip_all_tags( (string) ( $raw_slide['static_styles'] ?? '' ) ),
					),
					$slide_id
				);

				if ( ! is_wp_error( $saved_id ) ) {
					$kept_ids[] = $saved_id;
				}
			}

			// Eliminar diapositivas quitadas en el editor.
			$current_slides = $this->database->get_slides_by_slider( $slider_id );
			foreach ( $current_slides as $db_slide ) {
				if ( ! in_array( (int) $db_slide['id'], $kept_ids, true ) ) {
					$this->database->delete_slide( (int) $db_slide['id'] );
				}
			}
		}

		return new WP_REST_Response(
			array(
				'saved'  => true,
				'slider' => $this->database->get_slider_by_id( $slider_id, true ),
			),
			200
		);
	}

	/**
	 * DELETE /sliders/{id} — Elimina un slider.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$deleted   = $this->database->delete_slider( $slider_id );

		if ( ! $deleted ) {
			return new WP_Error( 'srwp_delete_failed', __( 'No se pudo eliminar el slider.', 'sliderevwp' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( array( 'deleted' => true, 'id' => $slider_id ), 200 );
	}

	/**
	 * POST /sliders/{id}/duplicate — Duplica un slider existente.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function duplicate_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$new_id    = $this->database->duplicate_slider( $slider_id );

		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		return new WP_REST_Response( $this->database->get_slider_by_id( $new_id, true ), 201 );
	}

	/**
	 * POST /sliders/{id}/slides — Crea una diapositiva nueva.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_slide( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$body      = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$slide_id = $this->database->save_slide(
			$slider_id,
			array(
				'params'        => $this->sanitize_slide_params( $body['params'] ?? Database::get_default_slide_params() ),
				'layers'        => $this->sanitize_layers( $body['layers'] ?? array() ),
				'static_styles' => wp_strip_all_tags( (string) ( $body['static_styles'] ?? '' ) ),
			)
		);

		if ( is_wp_error( $slide_id ) ) {
			return $slide_id;
		}

		return new WP_REST_Response( $this->database->get_slide_by_id( $slide_id ), 201 );
	}

	/**
	 * PUT/PATCH /sliders/{id}/slides/{slide_id} — Actualiza una diapositiva.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_slide( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$slide_id  = absint( $request->get_param( 'slide_id' ) );
		$body      = $request->get_json_params();

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'srwp_invalid_body', __( 'Cuerpo JSON inválido.', 'sliderevwp' ), array( 'status' => 400 ) );
		}

		$saved = $this->database->save_slide(
			$slider_id,
			array(
				'slide_order'   => isset( $body['slide_order'] ) ? absint( $body['slide_order'] ) : 0,
				'params'        => $this->sanitize_slide_params( $body['params'] ?? array() ),
				'layers'        => $this->sanitize_layers( $body['layers'] ?? array() ),
				'static_styles' => wp_strip_all_tags( (string) ( $body['static_styles'] ?? '' ) ),
			),
			$slide_id
		);

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return new WP_REST_Response( $this->database->get_slide_by_id( $slide_id ), 200 );
	}

	/**
	 * DELETE /sliders/{id}/slides/{slide_id} — Elimina una diapositiva.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_slide( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slide_id = absint( $request->get_param( 'slide_id' ) );
		$deleted  = $this->database->delete_slide( $slide_id );

		if ( ! $deleted ) {
			return new WP_Error( 'srwp_slide_not_found', __( 'Diapositiva no encontrada.', 'sliderevwp' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( array( 'deleted' => true, 'id' => $slide_id ), 200 );
	}

	/**
	 * PUT /sliders/{id}/slides/reorder — Reordena las diapositivas de un slider.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function reorder_slides( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$body      = $request->get_json_params();
		$order     = is_array( $body['order'] ?? null ) ? array_map( 'absint', $body['order'] ) : array();

		if ( empty( $order ) ) {
			return new WP_Error( 'srwp_invalid_order', __( 'Lista de orden vacía.', 'sliderevwp' ), array( 'status' => 400 ) );
		}

		$this->database->reorder_slides( $slider_id, $order );

		return new WP_REST_Response(
			array(
				'reordered' => true,
				'slides'    => $this->database->get_slides_by_slider( $slider_id ),
			),
			200
		);
	}

	/**
	 * GET /sliders/{id}/export — Exporta un slider completo en JSON portable.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function export_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slider_id = absint( $request->get_param( 'id' ) );
		$slider    = $this->database->get_slider_by_id( $slider_id, true );

		if ( null === $slider ) {
			return new WP_Error( 'srwp_not_found', __( 'Slider no encontrado.', 'sliderevwp' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response(
			array(
				'plugin'  => 'SlideRevWP',
				'version' => SRWP_VERSION,
				'slider'  => array(
					'title'    => $slider['title'],
					'alias'    => $slider['alias'],
					'params'   => $slider['params'],
					'settings' => $slider['settings'],
					'slides'   => $slider['slides'],
				),
			),
			200
		);
	}

	/**
	 * POST /sliders/import — Importa un slider desde JSON portable.
	 *
	 * @param WP_REST_Request $request Solicitud REST.
	 * @return WP_REST_Response|WP_Error
	 */
	public function import_slider( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$body = $request->get_json_params();
		$data = is_array( $body['slider'] ?? null ) ? $body['slider'] : ( is_array( $body ) ? $body : array() );

		if ( empty( $data['title'] ) ) {
			return new WP_Error( 'srwp_invalid_import', __( 'El archivo JSON de importación no contiene un slider válido.', 'sliderevwp' ), array( 'status' => 400 ) );
		}

		$new_id = $this->database->create_slider(
			array(
				'title'    => sanitize_text_field( (string) $data['title'] ),
				'alias'    => sanitize_title( (string) ( $data['alias'] ?? $data['title'] ) ),
				'params'   => $this->sanitize_slider_params( $data['params'] ?? Database::get_default_slider_params() ),
				'settings' => $this->sanitize_slider_settings( $data['settings'] ?? Database::get_default_slider_settings() ),
				'status'   => 'publish',
			)
		);

		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		$slides = is_array( $data['slides'] ?? null ) ? $data['slides'] : array();
		foreach ( $slides as $idx => $raw_slide ) {
			if ( ! is_array( $raw_slide ) ) {
				continue;
			}
			$this->database->save_slide(
				$new_id,
				array(
					'slide_order'   => (int) $idx,
					'params'        => $this->sanitize_slide_params( $raw_slide['params'] ?? array() ),
					'layers'        => $this->sanitize_layers( $raw_slide['layers'] ?? array() ),
					'static_styles' => wp_strip_all_tags( (string) ( $raw_slide['static_styles'] ?? '' ) ),
				)
			);
		}

		return new WP_REST_Response( $this->database->get_slider_by_id( $new_id, true ), 201 );
	}

	/**
	 * Sanitiza los parámetros globales del slider.
	 *
	 * @param mixed $raw Datos crudos.
	 * @return array<string, mixed>
	 */
	private function sanitize_slider_params( mixed $raw ): array {
		$defaults = Database::get_default_slider_params();
		if ( ! is_array( $raw ) ) {
			return $defaults;
		}

		$allowed_types        = array( 'standard', 'carousel', 'hero' );
		$allowed_layouts      = array( 'auto', 'fullwidth', 'fullscreen' );
		$allowed_parallax     = array( 'off', 'mouse', 'scroll', 'mouse+scroll' );
		$allowed_arrow_styles = array( 'glass', 'minimal', 'solid', 'neon' );
		$allowed_bullet_style = array( 'pill', 'dots', 'line' );

		$breakpoints = array();
		foreach ( self::ALLOWED_BREAKPOINTS as $bp ) {
			$bp_raw             = is_array( $raw['breakpoints'][ $bp ] ?? null ) ? $raw['breakpoints'][ $bp ] : $defaults['breakpoints'][ $bp ];
			$breakpoints[ $bp ] = array(
				'width'  => max( 280, min( 3840, absint( $bp_raw['width'] ?? $defaults['breakpoints'][ $bp ]['width'] ) ) ),
				'height' => max( 160, min( 2160, absint( $bp_raw['height'] ?? $defaults['breakpoints'][ $bp ]['height'] ) ) ),
			);
		}

		$sizing   = is_array( $raw['sizing'] ?? null ) ? $raw['sizing'] : $defaults['sizing'];
		$parallax = is_array( $raw['parallax'] ?? null ) ? $raw['parallax'] : $defaults['parallax'];
		$nav      = is_array( $raw['navigation'] ?? null ) ? $raw['navigation'] : $defaults['navigation'];

		return array(
			'type'        => in_array( $raw['type'] ?? '', $allowed_types, true ) ? (string) $raw['type'] : $defaults['type'],
			'layout'      => in_array( $raw['layout'] ?? '', $allowed_layouts, true ) ? (string) $raw['layout'] : $defaults['layout'],
			'sizing'      => array(
				'minHeight'        => max( 0, min( 2000, absint( $sizing['minHeight'] ?? 0 ) ) ),
				'maxHeight'        => max( 0, min( 3000, absint( $sizing['maxHeight'] ?? 0 ) ) ),
				'fullScreenOffset' => sanitize_text_field( (string) ( $sizing['fullScreenOffset'] ?? '' ) ),
				'offsetContainers' => sanitize_text_field( (string) ( $sizing['offsetContainers'] ?? '' ) ),
				'respectRatio'     => (bool) ( $sizing['respectRatio'] ?? true ),
				'overflowHidden'   => (bool) ( $sizing['overflowHidden'] ?? true ),
			),
			'autoplay'    => (bool) ( $raw['autoplay'] ?? $defaults['autoplay'] ),
			'delay'       => max( 1000, min( 60000, absint( $raw['delay'] ?? $defaults['delay'] ) ) ),
			'loop'        => (bool) ( $raw['loop'] ?? $defaults['loop'] ),
			'parallax'    => array(
				'enabled'   => (bool) ( $parallax['enabled'] ?? false ),
				'type'      => in_array( $parallax['type'] ?? '', $allowed_parallax, true ) ? (string) $parallax['type'] : 'mouse',
				'intensity' => max( 0, min( 100, absint( $parallax['intensity'] ?? 24 ) ) ),
				'tilt3d'    => (bool) ( $parallax['tilt3d'] ?? false ),
			),
			'breakpoints' => $breakpoints,
			'navigation'  => array(
				'arrows'       => (bool) ( $nav['arrows'] ?? true ),
				'arrowsStyle'  => in_array( $nav['arrowsStyle'] ?? '', $allowed_arrow_styles, true ) ? (string) $nav['arrowsStyle'] : 'glass',
				'bullets'      => (bool) ( $nav['bullets'] ?? true ),
				'bulletsStyle' => in_array( $nav['bulletsStyle'] ?? '', $allowed_bullet_style, true ) ? (string) $nav['bulletsStyle'] : 'pill',
				'progressBar'  => (bool) ( $nav['progressBar'] ?? true ),
				'touchSwipe'   => (bool) ( $nav['touchSwipe'] ?? true ),
				'keyboard'     => (bool) ( $nav['keyboard'] ?? true ),
			),
		);
	}

	/**
	 * Sanitiza los ajustes técnicos del slider.
	 *
	 * @param mixed $raw Datos crudos.
	 * @return array<string, mixed>
	 */
	private function sanitize_slider_settings( mixed $raw ): array {
		$defaults = Database::get_default_slider_settings();
		if ( ! is_array( $raw ) ) {
			return $defaults;
		}

		$allowed_lazy = array( 'none', 'smart', 'all' );

		return array(
			'lazyLoad'      => in_array( $raw['lazyLoad'] ?? '', $allowed_lazy, true ) ? (string) $raw['lazyLoad'] : 'smart',
			'pauseOnHover'  => (bool) ( $raw['pauseOnHover'] ?? true ),
			'respectMotion' => (bool) ( $raw['respectMotion'] ?? true ),
			'customCss'     => wp_strip_all_tags( (string) ( $raw['customCss'] ?? '' ) ),
			'customJs'      => current_user_can( 'unfiltered_html' ) ? (string) ( $raw['customJs'] ?? '' ) : '',
		);
	}

	/**
	 * Sanitiza los parámetros de una diapositiva.
	 *
	 * @param mixed $raw Datos crudos.
	 * @return array<string, mixed>
	 */
	private function sanitize_slide_params( mixed $raw ): array {
		$defaults = Database::get_default_slide_params();
		if ( ! is_array( $raw ) ) {
			return $defaults;
		}

		$transition = is_array( $raw['transition'] ?? null ) ? $raw['transition'] : $defaults['transition'];
		$background = is_array( $raw['background'] ?? null ) ? $raw['background'] : $defaults['background'];

		$allowed_transitions = array( 'fade', 'slide', 'zoom', 'blur' );
		$allowed_bg_types    = array( 'color', 'gradient', 'image', 'video' );

		return array(
			'title'      => sanitize_text_field( (string) ( $raw['title'] ?? $defaults['title'] ) ),
			'duration'   => max( 1500, min( 60000, absint( $raw['duration'] ?? $defaults['duration'] ) ) ),
			'transition' => array(
				'type'     => in_array( $transition['type'] ?? '', $allowed_transitions, true ) ? (string) $transition['type'] : 'fade',
				'duration' => max( 150, min( 4000, absint( $transition['duration'] ?? 700 ) ) ),
				'easing'   => sanitize_text_field( (string) ( $transition['easing'] ?? 'cubic-bezier(0.22, 1, 0.36, 1)' ) ),
			),
			'background' => array(
				'type'     => in_array( $background['type'] ?? '', $allowed_bg_types, true ) ? (string) $background['type'] : 'gradient',
				'color'    => sanitize_text_field( (string) ( $background['color'] ?? '#0f172a' ) ),
				'gradient' => sanitize_text_field( (string) ( $background['gradient'] ?? $defaults['background']['gradient'] ) ),
				'imageUrl' => esc_url_raw( (string) ( $background['imageUrl'] ?? '' ) ),
				'videoUrl' => esc_url_raw( (string) ( $background['videoUrl'] ?? '' ) ),
				'overlay'  => sanitize_text_field( (string) ( $background['overlay'] ?? 'rgba(15, 23, 42, 0.25)' ) ),
				'kenBurns' => array(
					'enabled'    => (bool) ( $background['kenBurns']['enabled'] ?? false ),
					'scaleStart' => max( 0.8, min( 2.0, (float) ( $background['kenBurns']['scaleStart'] ?? 1.0 ) ) ),
					'scaleEnd'   => max( 0.8, min( 2.2, (float) ( $background['kenBurns']['scaleEnd'] ?? 1.14 ) ) ),
					'panX'       => max( -200, min( 200, (int) ( $background['kenBurns']['panX'] ?? 20 ) ) ),
					'panY'       => max( -200, min( 200, (int) ( $background['kenBurns']['panY'] ?? -10 ) ) ),
					'duration'   => max( 2000, min( 30000, absint( $background['kenBurns']['duration'] ?? 8000 ) ) ),
				),
			),
		);
	}

	/**
	 * Sanitiza el arreglo de capas de una diapositiva.
	 *
	 * @param mixed $raw_layers Arreglo crudo de capas.
	 * @return array<int, array<string, mixed>>
	 */
	private function sanitize_layers( mixed $raw_layers ): array {
		if ( ! is_array( $raw_layers ) ) {
			return array();
		}

		$clean = array();

		foreach ( $raw_layers as $index => $layer ) {
			if ( ! is_array( $layer ) ) {
				continue;
			}

			$type = in_array( $layer['type'] ?? '', self::ALLOWED_LAYER_TYPES, true )
				? (string) $layer['type']
				: 'text';

			// Sanitizar posiciones por breakpoint.
			$positions = array();
			if ( is_array( $layer['position'] ?? null ) ) {
				foreach ( self::ALLOWED_BREAKPOINTS as $bp ) {
					if ( ! isset( $layer['position'][ $bp ] ) || ! is_array( $layer['position'][ $bp ] ) ) {
						continue;
					}
					$pos              = $layer['position'][ $bp ];
					$positions[ $bp ] = array(
						'x' => (int) ( $pos['x'] ?? 40 ),
						'y' => (int) ( $pos['y'] ?? 40 ),
						'w' => max( 20, (int) ( $pos['w'] ?? 240 ) ),
						'h' => max( 20, (int) ( $pos['h'] ?? 60 ) ),
					);
				}
			}

			if ( empty( $positions ) ) {
				$positions['desktop'] = array( 'x' => 60, 'y' => 60, 'w' => 260, 'h' => 64 );
			}

			// Sanitizar estilos CSS seguros.
			$styles = array();
			if ( is_array( $layer['styles'] ?? null ) ) {
				foreach ( $layer['styles'] as $prop => $val ) {
					$clean_prop = preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $prop );
					if ( '' !== $clean_prop && is_scalar( $val ) ) {
						$styles[ $clean_prop ] = sanitize_text_field( (string) $val );
					}
				}
			}

			// Sanitizar animaciones de entrada, salida y loop.
			$anims = is_array( $layer['animations'] ?? null ) ? $layer['animations'] : array();
			$in    = is_array( $anims['in'] ?? null ) ? $anims['in'] : array();
			$out   = is_array( $anims['out'] ?? null ) ? $anims['out'] : array();
			$loop  = is_array( $anims['loop'] ?? null ) ? $anims['loop'] : array();

			// Sanitizar ícono, acción de clic, hover y parallax por capa.
			$icon          = is_array( $layer['icon'] ?? null ) ? $layer['icon'] : array();
			$action        = is_array( $layer['action'] ?? null ) ? $layer['action'] : array();
			$hover         = is_array( $layer['hover'] ?? null ) ? $layer['hover'] : array();
			$allowed_acts  = array( 'link', 'nextSlide', 'prevSlide', 'gotoSlide', 'scrollBelow', 'none' );
			$allowed_ipos  = array( 'left', 'right', 'only' );

			$clean[] = array(
				'id'            => sanitize_key( (string) ( $layer['id'] ?? 'layer-' . ( $index + 1 ) ) ),
				'type'          => $type,
				'name'          => sanitize_text_field( (string) ( $layer['name'] ?? __( 'Capa', 'sliderevwp' ) ) ),
				'content'       => wp_kses_post( (string) ( $layer['content'] ?? '' ) ),
				'src'           => esc_url_raw( (string) ( $layer['src'] ?? '' ) ),
				'href'          => esc_url_raw( (string) ( $layer['href'] ?? '' ) ),
				'target'        => '_blank' === ( $layer['target'] ?? '' ) ? '_blank' : '_self',
				'rel'           => sanitize_text_field( (string) ( $layer['rel'] ?? '' ) ),
				'icon'          => array(
					'name'     => sanitize_key( (string) ( $icon['name'] ?? 'none' ) ),
					'position' => in_array( $icon['position'] ?? '', $allowed_ipos, true ) ? (string) $icon['position'] : 'right',
					'size'     => max( 10, min( 64, absint( $icon['size'] ?? 18 ) ) ),
					'gap'      => max( 0, min( 40, absint( $icon['gap'] ?? 8 ) ) ),
				),
				'action'        => array(
					'type'        => in_array( $action['type'] ?? '', $allowed_acts, true ) ? (string) $action['type'] : 'link',
					'slideTarget' => absint( $action['slideTarget'] ?? 0 ),
				),
				'hover'         => array(
					'enabled'     => (bool) ( $hover['enabled'] ?? false ),
					'background'  => sanitize_text_field( (string) ( $hover['background'] ?? '' ) ),
					'color'       => sanitize_text_field( (string) ( $hover['color'] ?? '' ) ),
					'borderColor' => sanitize_text_field( (string) ( $hover['borderColor'] ?? '' ) ),
					'scale'       => max( 0.5, min( 1.5, (float) ( $hover['scale'] ?? 1.04 ) ) ),
					'translateY'  => max( -40, min( 40, (int) ( $hover['translateY'] ?? -2 ) ) ),
					'shadow'      => sanitize_text_field( (string) ( $hover['shadow'] ?? '' ) ),
				),
				'parallaxDepth' => max( 0, min( 10, absint( $layer['parallaxDepth'] ?? 0 ) ) ),
				'visible'       => (bool) ( $layer['visible'] ?? true ),
				'locked'        => (bool) ( $layer['locked'] ?? false ),
				'zIndex'        => absint( $layer['zIndex'] ?? ( $index + 1 ) ),
				'position'      => $positions,
				'styles'        => $styles,
				'animations'    => array(
					'in'   => array(
						'type'     => sanitize_key( (string) ( $in['type'] ?? 'fadeUp' ) ),
						'delay'    => max( 0, min( 30000, absint( $in['delay'] ?? 200 ) ) ),
						'duration' => max( 100, min( 10000, absint( $in['duration'] ?? 650 ) ) ),
						'easing'   => sanitize_text_field( (string) ( $in['easing'] ?? 'cubic-bezier(0.22, 1, 0.36, 1)' ) ),
					),
					'out'  => array(
						'type'     => sanitize_key( (string) ( $out['type'] ?? 'fadeOut' ) ),
						'duration' => max( 100, min( 5000, absint( $out['duration'] ?? 400 ) ) ),
					),
					'loop' => array(
						'type'     => sanitize_key( (string) ( $loop['type'] ?? 'none' ) ),
						'duration' => max( 500, min( 15000, absint( $loop['duration'] ?? 3000 ) ) ),
					),
				),
			);
		}

		return $clean;
	}
}
