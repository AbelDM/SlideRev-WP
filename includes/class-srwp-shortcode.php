<?php
/**
 * Motor de renderizado frontend: Shortcode `[sliderevwp]`, Bloque Gutenberg y carga condicional de assets.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Shortcode encargada de renderizar sliders y encolar assets solo cuando se utilizan.
 */
class Shortcode {

	/**
	 * Handle registrado para los estilos del motor frontend.
	 */
	public const ASSET_HANDLE = 'sliderevwp-engine';

	/**
	 * Instancia de base de datos.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Contador incremental para generar IDs DOM únicos cuando hay múltiples sliders por página.
	 *
	 * @var int
	 */
	private static int $instance_counter = 0;

	/**
	 * Constructor.
	 *
	 * @param Database $database Gestor de base de datos.
	 */
	public function __construct( Database $database ) {
		$this->database = $database;
	}

	/**
	 * Registra el shortcode, los assets (sin encolarlos aún) y el bloque nativo de Gutenberg.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'sliderevwp', array( $this, 'handle_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'init', array( $this, 'register_gutenberg_block' ) );
	}

	/**
	 * Registra el CSS y JS del motor frontend (Vanilla JS, sin jQuery).
	 * No se encolan todavía; solo se encolan cuando `render_slider()` es invocado.
	 *
	 * @return void
	 */
	public function register_frontend_assets(): void {
		$css_path = SRWP_PLUGIN_DIR . 'public/css/sliderevwp-engine.css';
		$js_path  = SRWP_PLUGIN_DIR . 'public/js/sliderevwp-engine.js';

		$css_ver = file_exists( $css_path ) ? (string) filemtime( $css_path ) : SRWP_VERSION;
		$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : SRWP_VERSION;

		wp_register_style(
			self::ASSET_HANDLE,
			SRWP_PLUGIN_URL . 'public/css/sliderevwp-engine.css',
			array(),
			$css_ver
		);

		wp_register_script(
			self::ASSET_HANDLE,
			SRWP_PLUGIN_URL . 'public/js/sliderevwp-engine.js',
			array(),
			$js_ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Encola los assets del motor frontend bajo demanda.
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets(): void {
		if ( ! wp_style_is( self::ASSET_HANDLE, 'registered' ) ) {
			$this->register_frontend_assets();
		}

		wp_enqueue_style( self::ASSET_HANDLE );
		wp_enqueue_script( self::ASSET_HANDLE );
	}

	/**
	 * Registra el bloque nativo de Gutenberg `sliderevwp/slider`.
	 *
	 * @return void
	 */
	public function register_gutenberg_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$block_dir = SRWP_PLUGIN_DIR . 'blocks/slider';
		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		wp_register_script(
			'srwp-gutenberg-block',
			SRWP_PLUGIN_URL . 'blocks/slider/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
			SRWP_VERSION,
			true
		);

		register_block_type(
			$block_dir,
			array(
				'editor_script'   => 'srwp-gutenberg-block',
				'render_callback' => array( $this, 'render_gutenberg_block' ),
			)
		);
	}

	/**
	 * Callback de renderizado dinámico del bloque de Gutenberg.
	 *
	 * @param array<string, mixed> $attributes Atributos del bloque.
	 * @return string
	 */
	public function render_gutenberg_block( array $attributes ): string {
		return $this->render_slider(
			array(
				'alias'    => (string) ( $attributes['alias'] ?? '' ),
				'offset'   => (string) ( $attributes['offset'] ?? '' ),
				'el_class' => (string) ( $attributes['className'] ?? '' ),
			)
		);
	}

	/**
	 * Callback del shortcode `[sliderevwp alias="nombre"]`.
	 *
	 * @param array<string, mixed>|string $atts Atributos del shortcode.
	 * @return string
	 */
	public function handle_shortcode( array|string $atts ): string {
		$parsed = shortcode_atts(
			array(
				'alias'    => '',
				'id'       => 0,
				'offset'   => '',
				'el_class' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'sliderevwp'
		);

		return $this->render_slider( $parsed );
	}

	/**
	 * Motor único de renderizado reutilizado por Shortcode, Gutenberg y WPBakery.
	 *
	 * @param array<string, mixed> $args Argumentos (`alias`, `id`, `offset`, `el_class`).
	 * @return string HTML seguro listo para imprimir.
	 */
	public function render_slider( array $args ): string {
		$alias = sanitize_title( (string) ( $args['alias'] ?? '' ) );
		$id    = absint( $args['id'] ?? 0 );

		$slider = null;
		if ( '' !== $alias ) {
			$slider = $this->database->get_slider_by_alias( $alias, true );
		} elseif ( $id > 0 ) {
			$slider = $this->database->get_slider_by_id( $id, true );
		}

		if ( null === $slider || ( 'publish' !== $slider['status'] && ! current_user_can( 'manage_options' ) ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return sprintf(
					'<div class="srwp-admin-notice" style="padding:14px 18px;background:#fef3c7;border:1px solid #f59e0b;color:#92400e;border-radius:8px;font-size:13px;">%s</div>',
					esc_html__( 'SlideRevWP: No se encontró un slider publicado con el alias indicado.', 'sliderevwp' )
				);
			}
			return '';
		}

		$slides = is_array( $slider['slides'] ?? null ) ? $slider['slides'] : array();
		if ( empty( $slides ) ) {
			return '';
		}

		// Carga condicional: encolar CSS/JS solo ahora que sabemos que el slider existe.
		$this->enqueue_frontend_assets();

		++self::$instance_counter;
		$uid = 'srwp-slider-' . (int) $slider['id'] . '-' . self::$instance_counter;

		$params   = is_array( $slider['params'] ?? null ) ? $slider['params'] : Database::get_default_slider_params();
		$settings = is_array( $slider['settings'] ?? null ) ? $slider['settings'] : Database::get_default_slider_settings();
		$layout   = sanitize_html_class( (string) ( $params['layout'] ?? 'fullwidth' ) );
		$desktop  = $params['breakpoints']['desktop'] ?? array( 'width' => 1240, 'height' => 640 );

		$extra_classes = array(
			'srwp-slider',
			'srwp-layout-' . $layout,
		);

		$raw_el_class = trim( (string) ( $args['el_class'] ?? '' ) );
		if ( '' !== $raw_el_class ) {
			foreach ( preg_split( '/\s+/', $raw_el_class ) ?: array() as $cls ) {
				$clean_cls = sanitize_html_class( $cls );
				if ( '' !== $clean_cls ) {
					$extra_classes[] = $clean_cls;
				}
			}
		}

		$wrapper_styles = array(
			'--srwp-base-w:' . absint( $desktop['width'] ?? 1240 ) . 'px',
			'--srwp-base-h:' . absint( $desktop['height'] ?? 640 ) . 'px',
		);

		$offset = trim( (string) ( $args['offset'] ?? '' ) );
		if ( '' !== $offset && preg_match( '/^-?\d+(\.\d+)?(px|rem|em|%|vh)?$/', $offset ) ) {
			$margin_val       = is_numeric( $offset ) ? $offset . 'px' : $offset;
			$wrapper_styles[] = 'margin-top:' . $margin_val;
		}

		$client_config = array(
			'uid'        => $uid,
			'alias'      => (string) $slider['alias'],
			'autoplay'   => (bool) ( $params['autoplay'] ?? true ),
			'delay'      => absint( $params['delay'] ?? 6000 ),
			'loop'       => (bool) ( $params['loop'] ?? true ),
			'breakpoints'=> $params['breakpoints'] ?? array(),
			'navigation' => $params['navigation'] ?? array(),
			'settings'   => array(
				'lazyLoad'      => (string) ( $settings['lazyLoad'] ?? 'smart' ),
				'pauseOnHover'  => (bool) ( $settings['pauseOnHover'] ?? true ),
				'respectMotion' => (bool) ( $settings['respectMotion'] ?? true ),
			),
		);

		$config_json = wp_json_encode( $client_config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $uid ); ?>"
			class="<?php echo esc_attr( implode( ' ', $extra_classes ) ); ?>"
			style="<?php echo esc_attr( implode( ';', $wrapper_styles ) ); ?>"
			role="region"
			aria-roledescription="carousel"
			aria-label="<?php echo esc_attr( (string) $slider['title'] ); ?>"
			data-srwp-config="<?php echo esc_attr( is_string( $config_json ) ? $config_json : '{}' ); ?>"
		>
			<div class="srwp-viewport">
				<?php foreach ( $slides as $index => $slide ) : ?>
					<?php echo $this->render_slide_html( $slide, $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>

			<?php if ( count( $slides ) > 1 && ! empty( $params['navigation']['arrows'] ) ) : ?>
				<button type="button" class="srwp-nav-arrow srwp-nav-prev" aria-label="<?php esc_attr_e( 'Diapositiva anterior', 'sliderevwp' ); ?>">
					<span aria-hidden="true">&#8249;</span>
				</button>
				<button type="button" class="srwp-nav-arrow srwp-nav-next" aria-label="<?php esc_attr_e( 'Siguiente diapositiva', 'sliderevwp' ); ?>">
					<span aria-hidden="true">&#8250;</span>
				</button>
			<?php endif; ?>

			<?php if ( count( $slides ) > 1 && ! empty( $params['navigation']['bullets'] ) ) : ?>
				<div class="srwp-bullets" role="tablist" aria-label="<?php esc_attr_e( 'Navegación de diapositivas', 'sliderevwp' ); ?>">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<button
							type="button"
							class="srwp-bullet<?php echo 0 === $index ? ' is-active' : ''; ?>"
							role="tab"
							aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: número de diapositiva */ __( 'Ir a la diapositiva %d', 'sliderevwp' ), $index + 1 ) ); ?>"
							data-srwp-goto="<?php echo esc_attr( (string) $index ); ?>"
						></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $params['navigation']['progressBar'] ) && ! empty( $params['autoplay'] ) ) : ?>
				<div class="srwp-progress-track" aria-hidden="true">
					<div class="srwp-progress-bar"></div>
				</div>
			<?php endif; ?>

			<?php
			$custom_css = trim( (string) ( $settings['customCss'] ?? '' ) );
			if ( '' !== $custom_css ) {
				printf( '<style>%s</style>', wp_strip_all_tags( $custom_css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el HTML seguro de una diapositiva y sus capas.
	 *
	 * @param array<string, mixed> $slide Datos de la diapositiva.
	 * @param int                  $index Índice de diapositiva.
	 * @return string
	 */
	private function render_slide_html( array $slide, int $index ): string {
		$params     = is_array( $slide['params'] ?? null ) ? $slide['params'] : Database::get_default_slide_params();
		$bg         = is_array( $params['background'] ?? null ) ? $params['background'] : array();
		$transition = is_array( $params['transition'] ?? null ) ? $params['transition'] : array();
		$layers     = is_array( $slide['layers'] ?? null ) ? $slide['layers'] : array();

		$bg_styles = array();
		$bg_type   = (string) ( $bg['type'] ?? 'gradient' );

		if ( 'color' === $bg_type && ! empty( $bg['color'] ) ) {
			$bg_styles[] = 'background-color:' . $bg['color'];
		} elseif ( 'gradient' === $bg_type && ! empty( $bg['gradient'] ) ) {
			$bg_styles[] = 'background-image:' . $bg['gradient'];
		} elseif ( 'image' === $bg_type && ! empty( $bg['imageUrl'] ) ) {
			$bg_styles[] = 'background-image:url(' . esc_url( (string) $bg['imageUrl'] ) . ')';
			$bg_styles[] = 'background-size:cover';
			$bg_styles[] = 'background-position:center';
		}

		$slide_meta = wp_json_encode(
			array(
				'duration'   => absint( $params['duration'] ?? 6000 ),
				'transition' => array(
					'type'     => sanitize_key( (string) ( $transition['type'] ?? 'fade' ) ),
					'duration' => absint( $transition['duration'] ?? 700 ),
					'easing'   => (string) ( $transition['easing'] ?? 'cubic-bezier(0.22, 1, 0.36, 1)' ),
				),
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);

		ob_start();
		?>
		<div
			class="srwp-slide<?php echo 0 === $index ? ' is-active' : ''; ?>"
			style="<?php echo esc_attr( implode( ';', $bg_styles ) ); ?>"
			data-srwp-slide-index="<?php echo esc_attr( (string) $index ); ?>"
			data-srwp-slide="<?php echo esc_attr( is_string( $slide_meta ) ? $slide_meta : '{}' ); ?>"
			aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>"
		>
			<?php if ( 'video' === $bg_type && ! empty( $bg['videoUrl'] ) ) : ?>
				<video class="srwp-bg-video" src="<?php echo esc_url( (string) $bg['videoUrl'] ); ?>" autoplay muted loop playsinline></video>
			<?php endif; ?>

			<?php if ( ! empty( $bg['overlay'] ) ) : ?>
				<div class="srwp-slide-overlay" style="background:<?php echo esc_attr( (string) $bg['overlay'] ); ?>;"></div>
			<?php endif; ?>

			<div class="srwp-stage">
				<?php foreach ( $layers as $layer_index => $layer ) : ?>
					<?php
					if ( ! is_array( $layer ) || ( isset( $layer['visible'] ) && false === $layer['visible'] ) ) {
						continue;
					}
					echo $this->render_layer_html( $layer, $layer_index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza una capa individual con sus datos de posición responsive y animaciones.
	 *
	 * @param array<string, mixed> $layer Datos de la capa.
	 * @param int                  $index Índice de capa.
	 * @return string
	 */
	private function render_layer_html( array $layer, int $index ): string {
		$type       = (string) ( $layer['type'] ?? 'text' );
		$positions  = is_array( $layer['position'] ?? null ) ? $layer['position'] : array();
		$desktop    = is_array( $positions['desktop'] ?? null ) ? $positions['desktop'] : array( 'x' => 40, 'y' => 40, 'w' => 260, 'h' => 60 );
		$styles     = is_array( $layer['styles'] ?? null ) ? $layer['styles'] : array();
		$animations = is_array( $layer['animations'] ?? null ) ? $layer['animations'] : array();

		$box_styles = array(
			'left:' . (int) ( $desktop['x'] ?? 0 ) . 'px',
			'top:' . (int) ( $desktop['y'] ?? 0 ) . 'px',
			'width:' . max( 20, (int) ( $desktop['w'] ?? 240 ) ) . 'px',
			'height:' . max( 20, (int) ( $desktop['h'] ?? 60 ) ) . 'px',
			'z-index:' . absint( $layer['zIndex'] ?? ( $index + 1 ) ),
		);

		$inner_styles = $this->compile_inline_styles( $styles );
		$pos_json     = wp_json_encode( $positions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$anim_json    = wp_json_encode( $animations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		ob_start();
		?>
		<div
			class="srwp-layer srwp-layer-<?php echo esc_attr( sanitize_html_class( $type ) ); ?>"
			style="<?php echo esc_attr( implode( ';', $box_styles ) ); ?>"
			data-srwp-positions="<?php echo esc_attr( is_string( $pos_json ) ? $pos_json : '{}' ); ?>"
			data-srwp-anim="<?php echo esc_attr( is_string( $anim_json ) ? $anim_json : '{}' ); ?>"
		>
			<?php if ( 'text' === $type ) : ?>
				<div class="srwp-layer-inner" style="<?php echo esc_attr( $inner_styles ); ?>">
					<?php echo wp_kses_post( (string) ( $layer['content'] ?? '' ) ); ?>
				</div>
			<?php elseif ( 'button' === $type ) : ?>
				<a
					class="srwp-layer-inner srwp-layer-btn"
					href="<?php echo esc_url( (string) ( $layer['href'] ?? '#' ) ); ?>"
					target="<?php echo esc_attr( '_blank' === ( $layer['target'] ?? '' ) ? '_blank' : '_self' ); ?>"
					<?php echo '_blank' === ( $layer['target'] ?? '' ) ? 'rel="noopener noreferrer"' : ''; ?>
					style="<?php echo esc_attr( $inner_styles ); ?>"
				>
					<?php echo esc_html( (string) ( $layer['content'] ?? '' ) ); ?>
				</a>
			<?php elseif ( 'image' === $type && ! empty( $layer['src'] ) ) : ?>
				<img
					class="srwp-layer-media"
					src="<?php echo esc_url( (string) $layer['src'] ); ?>"
					alt="<?php echo esc_attr( (string) ( $layer['name'] ?? '' ) ); ?>"
					loading="lazy"
					decoding="async"
					style="<?php echo esc_attr( $inner_styles ); ?>"
				/>
			<?php elseif ( 'video' === $type && ! empty( $layer['src'] ) ) : ?>
				<video
					class="srwp-layer-media"
					src="<?php echo esc_url( (string) $layer['src'] ); ?>"
					autoplay
					muted
					loop
					playsinline
					style="<?php echo esc_attr( $inner_styles ); ?>"
				></video>
			<?php elseif ( 'shape' === $type ) : ?>
				<div class="srwp-layer-inner srwp-layer-shape" style="<?php echo esc_attr( $inner_styles ); ?>"></div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Convierte un mapa camelCase de estilos CSS a declaraciones CSS en línea seguras.
	 *
	 * @param array<string, mixed> $styles Mapa de propiedades CSS.
	 * @return string
	 */
	private function compile_inline_styles( array $styles ): string {
		$rules = array();

		foreach ( $styles as $prop => $value ) {
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				continue;
			}

			$css_prop = strtolower( (string) preg_replace( '/([a-z])([A-Z])/', '$1-$2', (string) $prop ) );
			$css_prop = preg_replace( '/[^a-z0-9\-]/', '', $css_prop );
			if ( '' === $css_prop ) {
				continue;
			}

			$clean_val = str_replace( array( ';', '{', '}', '<', '>' ), '', trim( (string) $value ) );
			$rules[]   = $css_prop . ':' . $clean_val;
		}

		return implode( ';', $rules );
	}
}
