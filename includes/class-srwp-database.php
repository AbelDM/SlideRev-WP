<?php
/**
 * Gestor de tablas personalizadas y operaciones CRUD de SlideRevWP.
 *
 * Utiliza exclusivamente consultas preparadas con `$wpdb->prepare()` y
 * almacenamiento JSON estructurado en tablas propias.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Database para administrar `srwp_sliders` y `srwp_slides`.
 */
class Database {

	/**
	 * Estados permitidos para un slider.
	 *
	 * @var string[]
	 */
	public const ALLOWED_STATUSES = array( 'publish', 'draft', 'trash' );

	/**
	 * Devuelve el nombre completo de la tabla de sliders con el prefijo de WP.
	 *
	 * @return string
	 */
	public function get_sliders_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'srwp_sliders';
	}

	/**
	 * Devuelve el nombre completo de la tabla de diapositivas con el prefijo de WP.
	 *
	 * @return string
	 */
	public function get_slides_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'srwp_slides';
	}

	/**
	 * Crea o actualiza las tablas personalizadas usando `dbDelta()`.
	 *
	 * @return void
	 */
	public function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$sliders_table   = $this->get_sliders_table();
		$slides_table    = $this->get_slides_table();

		$sql_sliders = "CREATE TABLE {$sliders_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			alias varchar(191) NOT NULL,
			params longtext NULL,
			settings longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'publish',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY alias (alias),
			KEY status (status)
		) {$charset_collate};";

		$sql_slides = "CREATE TABLE {$slides_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slider_id bigint(20) unsigned NOT NULL,
			slide_order int(11) unsigned NOT NULL DEFAULT 0,
			params longtext NULL,
			layers longtext NULL,
			static_styles longtext NULL,
			PRIMARY KEY  (id),
			KEY slider_id (slider_id),
			KEY slider_order (slider_id, slide_order)
		) {$charset_collate};";

		dbDelta( $sql_sliders );
		dbDelta( $sql_slides );
	}

	/**
	 * Verifica si ambas tablas personalizadas existen en la base de datos.
	 *
	 * @return bool
	 */
	public function tables_exist(): bool {
		global $wpdb;

		$sliders_table = $this->get_sliders_table();
		$slides_table  = $this->get_slides_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sliders_found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $sliders_table ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$slides_found  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $slides_table ) );

		return ( $sliders_found === $sliders_table && $slides_found === $slides_table );
	}

	/**
	 * Obtiene un listado paginado y filtrable de sliders con conteo de diapositivas.
	 *
	 * @param array<string, mixed> $args Argumentos de filtro y ordenamiento.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_sliders( array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'status'  => '',
			'search'  => '',
			'orderby' => 'updated_at',
			'order'   => 'DESC',
			'limit'   => 100,
			'offset'  => 0,
		);

		$args = wp_parse_args( $args, $defaults );

		$sliders_table = $this->get_sliders_table();
		$slides_table  = $this->get_slides_table();

		$allowed_orderby = array( 'id', 'title', 'alias', 'status', 'created_at', 'updated_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'updated_at';
		$order           = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';

		$where  = array( '1=1' );
		$values = array();

		if ( '' !== $args['status'] && in_array( $args['status'], self::ALLOWED_STATUSES, true ) ) {
			$where[]  = 's.status = %s';
			$values[] = $args['status'];
		}

		if ( '' !== trim( (string) $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( (string) $args['search'] ) ) . '%';
			$where[]  = '(s.title LIKE %s OR s.alias LIKE %s)';
			$values[] = $like;
			$values[] = $like;
		}

		$limit    = max( 1, min( 500, absint( $args['limit'] ) ) );
		$offset   = max( 0, absint( $args['offset'] ) );
		$values[] = $limit;
		$values[] = $offset;

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT s.*, COUNT(sl.id) AS slides_count
				FROM {$sliders_table} AS s
				LEFT JOIN {$slides_table} AS sl ON sl.slider_id = s.id
				WHERE {$where_sql}
				GROUP BY s.id
				ORDER BY s.{$orderby} {$order}
				LIMIT %d OFFSET %d";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $values ), ARRAY_A );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( $this, 'hydrate_slider_row' ), $rows );
	}

	/**
	 * Obtiene un slider por su ID.
	 *
	 * @param int  $id             ID del slider.
	 * @param bool $include_slides Si debe incluir sus diapositivas ordenadas.
	 * @return array<string, mixed>|null
	 */
	public function get_slider_by_id( int $id, bool $include_slides = false ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}

		$table = $this->get_sliders_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		$slider = $this->hydrate_slider_row( $row );

		if ( $include_slides ) {
			$slider['slides'] = $this->get_slides_by_slider( (int) $slider['id'] );
		}

		return $slider;
	}

	/**
	 * Obtiene un slider por su alias único.
	 *
	 * @param string $alias          Alias del slider.
	 * @param bool   $include_slides Si debe incluir sus diapositivas ordenadas.
	 * @return array<string, mixed>|null
	 */
	public function get_slider_by_alias( string $alias, bool $include_slides = false ): ?array {
		global $wpdb;

		$clean_alias = sanitize_title( $alias );
		if ( '' === $clean_alias ) {
			return null;
		}

		$table = $this->get_sliders_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE alias = %s LIMIT 1", $clean_alias ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		$slider = $this->hydrate_slider_row( $row );

		if ( $include_slides ) {
			$slider['slides'] = $this->get_slides_by_slider( (int) $slider['id'] );
		}

		return $slider;
	}

	/**
	 * Crea un nuevo slider en la base de datos.
	 *
	 * @param array<string, mixed> $data Datos del slider.
	 * @return int|WP_Error ID insertado o WP_Error en caso de fallo.
	 */
	public function create_slider( array $data ): int|WP_Error {
		global $wpdb;

		$title = sanitize_text_field( (string) ( $data['title'] ?? '' ) );
		if ( '' === $title ) {
			return new WP_Error(
				'srwp_empty_title',
				__( 'El título del slider es obligatorio.', 'sliderevwp' ),
				array( 'status' => 400 )
			);
		}

		$raw_alias = (string) ( $data['alias'] ?? '' );
		$alias     = $this->generate_unique_alias( '' !== $raw_alias ? $raw_alias : $title );

		$status = (string) ( $data['status'] ?? 'publish' );
		if ( ! in_array( $status, self::ALLOWED_STATUSES, true ) ) {
			$status = 'publish';
		}

		$params   = $this->encode_json( $data['params'] ?? self::get_default_slider_params() );
		$settings = $this->encode_json( $data['settings'] ?? self::get_default_slider_settings() );
		$now      = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$this->get_sliders_table(),
			array(
				'title'      => $title,
				'alias'      => $alias,
				'params'     => $params,
				'settings'   => $settings,
				'status'     => $status,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error(
				'srwp_db_insert_error',
				__( 'No se pudo crear el slider en la base de datos.', 'sliderevwp' ),
				array( 'status' => 500 )
			);
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Actualiza un slider existente.
	 *
	 * @param int                  $id   ID del slider.
	 * @param array<string, mixed> $data Campos a actualizar.
	 * @return bool|WP_Error
	 */
	public function update_slider( int $id, array $data ): bool|WP_Error {
		global $wpdb;

		$existing = $this->get_slider_by_id( $id );
		if ( null === $existing ) {
			return new WP_Error(
				'srwp_slider_not_found',
				__( 'El slider solicitado no existe.', 'sliderevwp' ),
				array( 'status' => 404 )
			);
		}

		$update_data   = array();
		$update_format = array();

		if ( array_key_exists( 'title', $data ) ) {
			$title = sanitize_text_field( (string) $data['title'] );
			if ( '' === $title ) {
				return new WP_Error(
					'srwp_empty_title',
					__( 'El título del slider no puede estar vacío.', 'sliderevwp' ),
					array( 'status' => 400 )
				);
			}
			$update_data['title'] = $title;
			$update_format[]      = '%s';
		}

		if ( array_key_exists( 'alias', $data ) ) {
			$alias                = $this->generate_unique_alias( (string) $data['alias'], $id );
			$update_data['alias'] = $alias;
			$update_format[]      = '%s';
		}

		if ( array_key_exists( 'params', $data ) ) {
			$update_data['params'] = $this->encode_json( $data['params'] );
			$update_format[]       = '%s';
		}

		if ( array_key_exists( 'settings', $data ) ) {
			$update_data['settings'] = $this->encode_json( $data['settings'] );
			$update_format[]         = '%s';
		}

		if ( array_key_exists( 'status', $data ) && in_array( $data['status'], self::ALLOWED_STATUSES, true ) ) {
			$update_data['status'] = (string) $data['status'];
			$update_format[]       = '%s';
		}

		if ( empty( $update_data ) ) {
			return true;
		}

		$update_data['updated_at'] = current_time( 'mysql' );
		$update_format[]           = '%s';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$this->get_sliders_table(),
			$update_data,
			array( 'id' => $id ),
			$update_format,
			array( '%d' )
		);

		if ( false === $updated ) {
			return new WP_Error(
				'srwp_db_update_error',
				__( 'No se pudo actualizar el slider en la base de datos.', 'sliderevwp' ),
				array( 'status' => 500 )
			);
		}

		return true;
	}

	/**
	 * Elimina un slider y todas sus diapositivas asociadas.
	 *
	 * @param int $id ID del slider.
	 * @return bool
	 */
	public function delete_slider( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		// Eliminar primero las diapositivas hijas.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete(
			$this->get_slides_table(),
			array( 'slider_id' => $id ),
			array( '%d' )
		);

		// Eliminar el slider principal.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			$this->get_sliders_table(),
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Duplica un slider existente junto con todas sus diapositivas.
	 *
	 * @param int $id ID del slider origen.
	 * @return int|WP_Error ID del nuevo slider duplicado o WP_Error.
	 */
	public function duplicate_slider( int $id ): int|WP_Error {
		$source = $this->get_slider_by_id( $id, true );
		if ( null === $source ) {
			return new WP_Error(
				'srwp_slider_not_found',
				__( 'El slider a duplicar no existe.', 'sliderevwp' ),
				array( 'status' => 404 )
			);
		}

		$new_id = $this->create_slider(
			array(
				/* translators: %s: título del slider original */
				'title'    => sprintf( __( '%s (Copia)', 'sliderevwp' ), (string) $source['title'] ),
				'alias'    => (string) $source['alias'] . '-copia',
				'params'   => $source['params'],
				'settings' => $source['settings'],
				'status'   => 'draft',
			)
		);

		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		$slides = is_array( $source['slides'] ?? null ) ? $source['slides'] : array();
		foreach ( $slides as $slide ) {
			$this->save_slide(
				$new_id,
				array(
					'slide_order'   => (int) ( $slide['slide_order'] ?? 0 ),
					'params'        => $slide['params'] ?? array(),
					'layers'        => $slide['layers'] ?? array(),
					'static_styles' => (string) ( $slide['static_styles'] ?? '' ),
				)
			);
		}

		return $new_id;
	}

	/**
	 * Obtiene todas las diapositivas de un slider ordenadas ascendentemente.
	 *
	 * @param int $slider_id ID del slider.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_slides_by_slider( int $slider_id ): array {
		global $wpdb;

		if ( $slider_id <= 0 ) {
			return array();
		}

		$table = $this->get_slides_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE slider_id = %d ORDER BY slide_order ASC, id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$slider_id
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( $this, 'hydrate_slide_row' ), $rows );
	}

	/**
	 * Obtiene una diapositiva por su ID.
	 *
	 * @param int $slide_id ID de la diapositiva.
	 * @return array<string, mixed>|null
	 */
	public function get_slide_by_id( int $slide_id ): ?array {
		global $wpdb;

		if ( $slide_id <= 0 ) {
			return null;
		}

		$table = $this->get_slides_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $slide_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate_slide_row( $row ) : null;
	}

	/**
	 * Crea o actualiza una diapositiva perteneciente a un slider.
	 *
	 * @param int                  $slider_id ID del slider padre.
	 * @param array<string, mixed> $data      Datos de la diapositiva.
	 * @param int|null             $slide_id  ID de la diapositiva para actualizar (null para crear).
	 * @return int|WP_Error
	 */
	public function save_slide( int $slider_id, array $data, ?int $slide_id = null ): int|WP_Error {
		global $wpdb;

		if ( $slider_id <= 0 ) {
			return new WP_Error(
				'srwp_invalid_slider_id',
				__( 'ID de slider no válido.', 'sliderevwp' ),
				array( 'status' => 400 )
			);
		}

		$table         = $this->get_slides_table();
		$params        = $this->encode_json( $data['params'] ?? self::get_default_slide_params() );
		$layers        = $this->encode_json( $data['layers'] ?? array() );
		$static_styles = wp_strip_all_tags( (string) ( $data['static_styles'] ?? '' ) );

		if ( null !== $slide_id && $slide_id > 0 ) {
			$update_data = array(
				'params'        => $params,
				'layers'        => $layers,
				'static_styles' => $static_styles,
			);
			$formats     = array( '%s', '%s', '%s' );

			if ( array_key_exists( 'slide_order', $data ) ) {
				$update_data['slide_order'] = absint( $data['slide_order'] );
				$formats[]                  = '%d';
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				$update_data,
				array(
					'id'        => $slide_id,
					'slider_id' => $slider_id,
				),
				$formats,
				array( '%d', '%d' )
			);

			if ( false === $updated ) {
				return new WP_Error(
					'srwp_slide_update_error',
					__( 'Error al actualizar la diapositiva.', 'sliderevwp' ),
					array( 'status' => 500 )
				);
			}

			$this->touch_slider_timestamp( $slider_id );
			return $slide_id;
		}

		$slide_order = array_key_exists( 'slide_order', $data )
			? absint( $data['slide_order'] )
			: $this->get_next_slide_order( $slider_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'slider_id'     => $slider_id,
				'slide_order'   => $slide_order,
				'params'        => $params,
				'layers'        => $layers,
				'static_styles' => $static_styles,
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error(
				'srwp_slide_insert_error',
				__( 'Error al crear la diapositiva.', 'sliderevwp' ),
				array( 'status' => 500 )
			);
		}

		$this->touch_slider_timestamp( $slider_id );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Elimina una diapositiva por su ID.
	 *
	 * @param int $slide_id ID de la diapositiva.
	 * @return bool
	 */
	public function delete_slide( int $slide_id ): bool {
		global $wpdb;

		$slide = $this->get_slide_by_id( $slide_id );
		if ( null === $slide ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			$this->get_slides_table(),
			array( 'id' => $slide_id ),
			array( '%d' )
		);

		if ( false !== $deleted && $deleted > 0 ) {
			$this->touch_slider_timestamp( (int) $slide['slider_id'] );
			return true;
		}

		return false;
	}

	/**
	 * Reordena las diapositivas de un slider según un array ordenado de IDs.
	 *
	 * @param int   $slider_id   ID del slider.
	 * @param int[] $ordered_ids Array de IDs en el nuevo orden.
	 * @return bool
	 */
	public function reorder_slides( int $slider_id, array $ordered_ids ): bool {
		global $wpdb;

		if ( $slider_id <= 0 || empty( $ordered_ids ) ) {
			return false;
		}

		$table = $this->get_slides_table();
		$order = 0;

		foreach ( $ordered_ids as $raw_id ) {
			$slide_id = absint( $raw_id );
			if ( $slide_id <= 0 ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array( 'slide_order' => $order ),
				array(
					'id'        => $slide_id,
					'slider_id' => $slider_id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);

			++$order;
		}

		$this->touch_slider_timestamp( $slider_id );
		return true;
	}

	/**
	 * Devuelve estadísticas generales para el dashboard de administración.
	 *
	 * @return array{total_sliders: int, published_sliders: int, total_slides: int}
	 */
	public function get_stats(): array {
		global $wpdb;

		$sliders_table = $this->get_sliders_table();
		$slides_table  = $this->get_slides_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_sliders = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$sliders_table}" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$published_sliders = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(id) FROM {$sliders_table} WHERE status = %s", 'publish' ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_slides = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$slides_table}" );

		return array(
			'total_sliders'     => $total_sliders,
			'published_sliders' => $published_sliders,
			'total_slides'      => $total_slides,
		);
	}

	/**
	 * Genera un alias único y limpio (slug URL-safe) para la tabla de sliders.
	 *
	 * @param string $base_alias Texto base para el alias.
	 * @param int    $exclude_id ID de slider a excluir (útil en actualizaciones).
	 * @return string
	 */
	public function generate_unique_alias( string $base_alias, int $exclude_id = 0 ): string {
		global $wpdb;

		$slug = sanitize_title( $base_alias );
		if ( '' === $slug ) {
			$slug = 'slider-' . wp_generate_password( 6, false, false );
		}

		$slug      = substr( $slug, 0, 175 );
		$candidate = $slug;
		$suffix    = 2;
		$table     = $this->get_sliders_table();

		while ( true ) {
			if ( $exclude_id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$table} WHERE alias = %s AND id != %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$candidate,
						$exclude_id
					)
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$table} WHERE alias = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$candidate
					)
				);
			}

			if ( null === $exists ) {
				return $candidate;
			}

			$candidate = $slug . '-' . $suffix;
			++$suffix;
		}
	}

	/**
	 * Codifica de forma segura un arreglo u objeto a JSON válido.
	 *
	 * @param mixed $value Valor a serializar.
	 * @return string
	 */
	public function encode_json( mixed $value ): string {
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$value = $decoded;
			} else {
				$value = array();
			}
		}

		$encoded = wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		return is_string( $encoded ) ? $encoded : '{}';
	}

	/**
	 * Decodifica una cadena JSON de forma segura devolviendo siempre un array.
	 *
	 * @param string|null          $json    Cadena JSON almacenada.
	 * @param array<string, mixed> $default Valor por defecto si falla la decodificación.
	 * @return array<string, mixed>
	 */
	public function decode_json( ?string $json, array $default = array() ): array {
		if ( null === $json || '' === trim( $json ) ) {
			return $default;
		}

		$decoded = json_decode( $json, true );

		return ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) ? $decoded : $default;
	}

	/**
	 * Parámetros por defecto para un slider nuevo (estilo Slider Revolution v7.x).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_slider_params(): array {
		return array(
			'type'        => 'hero', // standard | carousel | hero.
			'layout'      => 'fullwidth', // auto | fullwidth | fullscreen.
			'sizing'      => array(
				'minHeight'        => 0,
				'maxHeight'        => 0,
				'fullScreenOffset' => '', // Ej: "60px" o "10%".
				'offsetContainers' => '', // Ej: "#masthead, .site-header".
				'respectRatio'     => true,
				'overflowHidden'   => true,
			),
			'autoplay'    => true,
			'delay'       => 6000,
			'loop'        => true,
			'parallax'    => array(
				'enabled'   => true,
				'type'      => 'mouse', // off | mouse | scroll | mouse+scroll.
				'intensity' => 24,
				'tilt3d'    => false,
			),
			'breakpoints' => array(
				'desktop' => array(
					'width'  => 1240,
					'height' => 640,
				),
				'laptop'  => array(
					'width'  => 1024,
					'height' => 560,
				),
				'tablet'  => array(
					'width'  => 778,
					'height' => 520,
				),
				'mobile'  => array(
					'width'  => 480,
					'height' => 620,
				),
			),
			'navigation'  => array(
				'arrows'      => true,
				'arrowsStyle' => 'glass', // glass | minimal | solid | neon.
				'bullets'     => true,
				'bulletsStyle'=> 'pill', // pill | dots | line.
				'progressBar' => true,
				'touchSwipe'  => true,
				'keyboard'    => true,
			),
		);
	}

	/**
	 * Configuración técnica por defecto para un slider nuevo.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_slider_settings(): array {
		return array(
			'lazyLoad'     => 'smart', // none | smart | all.
			'pauseOnHover' => true,
			'respectMotion'=> true, // Respetar prefers-reduced-motion.
			'customCss'    => '',
			'customJs'     => '',
		);
	}

	/**
	 * Parámetros por defecto para una diapositiva nueva.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_slide_params(): array {
		return array(
			'title'      => __( 'Diapositiva 1', 'sliderevwp' ),
			'duration'   => 6000,
			'transition' => array(
				'type'     => 'fade', // fade | slide | zoom | blur.
				'duration' => 700,
				'easing'   => 'cubic-bezier(0.22, 1, 0.36, 1)',
			),
			'background' => array(
				'type'     => 'gradient', // color | gradient | image | video.
				'color'    => '#0f172a',
				'gradient' => 'linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #312e81 100%)',
				'imageUrl' => '',
				'videoUrl' => '',
				'overlay'  => 'rgba(15, 23, 42, 0.25)',
				'kenBurns' => array(
					'enabled'    => false,
					'scaleStart' => 1.0,
					'scaleEnd'   => 1.14,
					'panX'       => 20,
					'panY'       => -10,
					'duration'   => 8000,
				),
			),
		);
	}

	/**
	 * Hidrata una fila cruda de `srwp_sliders` convirtiendo tipos y decodificando JSON.
	 *
	 * @param array<string, mixed> $row Fila proveniente de `$wpdb`.
	 * @return array<string, mixed>
	 */
	private function hydrate_slider_row( array $row ): array {
		$hydrated = array(
			'id'         => (int) ( $row['id'] ?? 0 ),
			'title'      => (string) ( $row['title'] ?? '' ),
			'alias'      => (string) ( $row['alias'] ?? '' ),
			'params'     => $this->decode_json( $row['params'] ?? null, self::get_default_slider_params() ),
			'settings'   => $this->decode_json( $row['settings'] ?? null, self::get_default_slider_settings() ),
			'status'     => (string) ( $row['status'] ?? 'publish' ),
			'created_at' => (string) ( $row['created_at'] ?? '' ),
			'updated_at' => (string) ( $row['updated_at'] ?? '' ),
		);

		if ( isset( $row['slides_count'] ) ) {
			$hydrated['slides_count'] = (int) $row['slides_count'];
		}

		return $hydrated;
	}

	/**
	 * Hidrata una fila cruda de `srwp_slides`.
	 *
	 * @param array<string, mixed> $row Fila proveniente de `$wpdb`.
	 * @return array<string, mixed>
	 */
	private function hydrate_slide_row( array $row ): array {
		return array(
			'id'            => (int) ( $row['id'] ?? 0 ),
			'slider_id'     => (int) ( $row['slider_id'] ?? 0 ),
			'slide_order'   => (int) ( $row['slide_order'] ?? 0 ),
			'params'        => $this->decode_json( $row['params'] ?? null, self::get_default_slide_params() ),
			'layers'        => $this->decode_json( $row['layers'] ?? null, array() ),
			'static_styles' => (string) ( $row['static_styles'] ?? '' ),
		);
	}

	/**
	 * Calcula el siguiente índice `slide_order` disponible para un slider.
	 *
	 * @param int $slider_id ID del slider.
	 * @return int
	 */
	private function get_next_slide_order( int $slider_id ): int {
		global $wpdb;

		$table = $this->get_slides_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$max = $wpdb->get_var(
			$wpdb->prepare( "SELECT MAX(slide_order) FROM {$table} WHERE slider_id = %d", $slider_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		return null === $max ? 0 : ( (int) $max + 1 );
	}

	/**
	 * Actualiza el campo `updated_at` del slider padre cuando cambian sus diapositivas.
	 *
	 * @param int $slider_id ID del slider.
	 * @return void
	 */
	private function touch_slider_timestamp( int $slider_id ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->get_sliders_table(),
			array( 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $slider_id ),
			array( '%s' ),
			array( '%d' )
		);
	}
}
