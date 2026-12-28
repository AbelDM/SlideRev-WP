<?php
/**
 * Motor de renderizado frontend PRO: Shortcode `[sliderevwp]`, Bloque Gutenberg,
 * modos Auto / Full-Width / Full-Screen, botones con íconos y acciones, hover dinámico,
 * Ken Burns, Parallax 3D y carga condicional de assets.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Shortcode encargada de renderizar sliders y encolar assets bajo demanda.
 */
class Shortcode {

	/**
	 * Handle registrado para los estilos/scripts del motor frontend.
	 */
	public const ASSET_HANDLE = 'sliderevwp-engine';

	/**
	 * Instancia de base de datos.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Contador incremental para generar IDs DOM únicos por instancia.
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
	 * Registra el shortcode, los assets (sin encolarlos) y el bloque nativo de Gutenberg.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'sliderevwp', array( $this, 'handle_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'init', array( $this, 'register_gutenberg_block' ) );
	}

	/**
	 * Registra CSS y JS del motor frontend (Vanilla JS, cero jQuery).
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
	 * Encola los assets del motor frontend solo cuando se renderiza un slider.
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
	 * Renderizado dinámico del bloque de Gutenberg.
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
	 * @return string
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

		// Carga condicional de CSS/JS.
		$this->enqueue_frontend_assets();

		++self::$instance_counter;
		$uid = 'srwp-slider-' . (int) $slider['id'] . '-' . self::$instance_counter;

		$params   = is_array( $slider['params'] ?? null ) ? $slider['params'] : Database::get_default_slider_params();
		$settings = is_array( $slider['settings'] ?? null ) ? $slider['settings'] : Database::get_default_slider_settings();
		$sizing   = is_array( $params['sizing'] ?? null ) ? $params['sizing'] : array();
		$parallax = is_array( $params['parallax'] ?? null ) ? $params['parallax'] : array();
		$nav      = is_array( $params['navigation'] ?? null ) ? $params['navigation'] : array();
		$layout   = sanitize_html_class( (string) ( $params['layout'] ?? 'fullwidth' ) );
		$desktop  = $params['breakpoints']['desktop'] ?? array( 'width' => 1240, 'height' => 640 );

		$arrows_style  = sanitize_html_class( (string) ( $nav['arrowsStyle'] ?? 'glass' ) );
		$bullets_style = sanitize_html_class( (string) ( $nav['bulletsStyle'] ?? 'pill' ) );

		$extra_classes = array(
			'srwp-slider',
			'srwp-layout-' . $layout,
			'srwp-arrows-' . $arrows_style,
			'srwp-bullets-' . $bullets_style,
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

		if ( ! empty( $sizing['minHeight'] ) ) {
			$wrapper_styles[] = 'min-height:' . absint( $sizing['minHeight'] ) . 'px';
		}
		if ( ! empty( $sizing['maxHeight'] ) ) {
			$wrapper_styles[] = 'max-height:' . absint( $sizing['maxHeight'] ) . 'px';
		}

		$offset = trim( (string) ( $args['offset'] ?? '' ) );
		if ( '' !== $offset && preg_match( '/^-?\d+(\.\d+)?(px|rem|em|%|vh)?$/', $offset ) ) {
			$margin_val       = is_numeric( $offset ) ? $offset . 'px' : $offset;
			$wrapper_styles[] = 'margin-top:' . $margin_val;
		}

		$client_config = array(
			'uid'         => $uid,
			'alias'       => (string) $slider['alias'],
			'layout'      => $layout,
			'sizing'      => array(
				'minHeight'        => absint( $sizing['minHeight'] ?? 0 ),
				'maxHeight'        => absint( $sizing['maxHeight'] ?? 0 ),
				'fullScreenOffset' => (string) ( $sizing['fullScreenOffset'] ?? '' ),
				'offsetContainers' => (string) ( $sizing['offsetContainers'] ?? '' ),
			),
			'parallax'    => array(
				'enabled'   => (bool) ( $parallax['enabled'] ?? false ),
				'type'      => (string) ( $parallax['type'] ?? 'mouse' ),
				'intensity' => absint( $parallax['intensity'] ?? 24 ),
				'tilt3d'    => (bool) ( $parallax['tilt3d'] ?? false ),
			),
			'autoplay'    => (bool) ( $params['autoplay'] ?? true ),
			'delay'       => absint( $params['delay'] ?? 6000 ),
			'loop'        => (bool) ( $params['loop'] ?? true ),
			'breakpoints' => $params['breakpoints'] ?? array(),
			'navigation'  => $nav,
			'settings'    => array(
				'lazyLoad'      => (string) ( $settings['lazyLoad'] ?? 'smart' ),
				'pauseOnHover'  => (bool) ( $settings['pauseOnHover'] ?? true ),
				'respectMotion' => (bool) ( $settings['respectMotion'] ?? true ),
			),
		);

		$config_json = wp_json_encode( $client_config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$hover_css   = array();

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
					<?php echo $this->render_slide_html( $slide, $index, $uid, $hover_css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>

			<?php if ( count( $slides ) > 1 && ! empty( $nav['arrows'] ) ) : ?>
				<button type="button" class="srwp-nav-arrow srwp-nav-prev" aria-label="<?php esc_attr_e( 'Diapositiva anterior', 'sliderevwp' ); ?>">
					<span aria-hidden="true">&#8249;</span>
				</button>
				<button type="button" class="srwp-nav-arrow srwp-nav-next" aria-label="<?php esc_attr_e( 'Siguiente diapositiva', 'sliderevwp' ); ?>">
					<span aria-hidden="true">&#8250;</span>
				</button>
			<?php endif; ?>

			<?php if ( count( $slides ) > 1 && ! empty( $nav['bullets'] ) ) : ?>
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

			<?php if ( ! empty( $nav['progressBar'] ) && ! empty( $params['autoplay'] ) ) : ?>
				<div class="srwp-progress-track" aria-hidden="true">
					<div class="srwp-progress-bar"></div>
				</div>
			<?php endif; ?>

			<?php
			$custom_css = trim( (string) ( $settings['customCss'] ?? '' ) );
			$inline_css = trim( implode( "\n", $hover_css ) . "\n" . $custom_css );
			if ( '' !== $inline_css ) {
				printf( '<style>%s</style>', wp_strip_all_tags( $inline_css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el HTML de una diapositiva con soporte de Ken Burns y capas.
	 *
	 * @param array<string, mixed> $slide     Datos de la diapositiva.
	 * @param int                  $index     Índice de diapositiva.
	 * @param string               $uid       ID único del slider.
	 * @param string[]             $hover_css Acumulador de reglas CSS `:hover` generadas.
	 * @return string
	 */
	private function render_slide_html( array $slide, int $index, string $uid, array &$hover_css ): string {
		$params     = is_array( $slide['params'] ?? null ) ? $slide['params'] : Database::get_default_slide_params();
		$bg         = is_array( $params['background'] ?? null ) ? $params['background'] : array();
		$transition = is_array( $params['transition'] ?? null ) ? $params['transition'] : array();
		$layers     = is_array( $slide['layers'] ?? null ) ? $slide['layers'] : array();
		$ken_burns  = is_array( $bg['kenBurns'] ?? null ) ? $bg['kenBurns'] : array();

		$bg_styles = array();
		$bg_type   = (string) ( $bg['type'] ?? 'gradient' );

		if ( 'color' === $bg_type && ! empty( $bg['color'] ) ) {
			$bg_styles[] = 'background-color:' . $bg['color'];
		} elseif ( 'gradient' === $bg_type && ! empty( $bg['gradient'] ) ) {
			$bg_styles[] = 'background-image:' . $bg['gradient'];
		} elseif ( 'image' === $bg_type && ! empty( $bg['imageUrl'] ) && empty( $ken_burns['enabled'] ) ) {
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
				'kenBurns'   => ! empty( $ken_burns['enabled'] ) ? $ken_burns : null,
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
			<?php if ( 'image' === $bg_type && ! empty( $bg['imageUrl'] ) && ! empty( $ken_burns['enabled'] ) ) : ?>
				<div
					class="srwp-bg-kenburns"
					style="background-image:url('<?php echo esc_url( (string) $bg['imageUrl'] ); ?>');"
					aria-hidden="true"
				></div>
			<?php endif; ?>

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
					echo $this->render_layer_html( $layer, $layer_index, $uid, $index, $hover_css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza una capa individual con soporte de íconos SVG, acciones, parallax y hover.
	 *
	 * @param array<string, mixed> $layer       Datos de la capa.
	 * @param int                  $layer_index Índice de capa.
	 * @param string               $uid         ID único del slider.
	 * @param int                  $slide_index Índice de diapositiva.
	 * @param string[]             $hover_css   Acumulador de CSS hover.
	 * @return string
	 */
	private function render_layer_html( array $layer, int $layer_index, string $uid, int $slide_index, array &$hover_css ): string {
		$type           = (string) ( $layer['type'] ?? 'text' );
		$positions      = is_array( $layer['position'] ?? null ) ? $layer['position'] : array();
		$desktop        = is_array( $positions['desktop'] ?? null ) ? $positions['desktop'] : array( 'x' => 40, 'y' => 40, 'w' => 260, 'h' => 60 );
		$styles         = is_array( $layer['styles'] ?? null ) ? $layer['styles'] : array();
		$animations     = is_array( $layer['animations'] ?? null ) ? $layer['animations'] : array();
		$icon           = is_array( $layer['icon'] ?? null ) ? $layer['icon'] : array();
		$action         = is_array( $layer['action'] ?? null ) ? $layer['action'] : array();
		$hover          = is_array( $layer['hover'] ?? null ) ? $layer['hover'] : array();
		$parallax_depth = absint( $layer['parallaxDepth'] ?? 0 );
		$layer_dom_id   = $uid . '-s' . $slide_index . '-l' . $layer_index;

		// Generar regla CSS :hover dedicada si la capa tiene estado Hover habilitado.
		if ( ! empty( $hover['enabled'] ) ) {
			$h_rules = array();
			if ( ! empty( $hover['background'] ) ) {
				$h_rules[] = 'background:' . $this->clean_css_val( (string) $hover['background'] ) . ' !important';
			}
			if ( ! empty( $hover['color'] ) ) {
				$h_rules[] = 'color:' . $this->clean_css_val( (string) $hover['color'] ) . ' !important';
			}
			if ( ! empty( $hover['borderColor'] ) ) {
				$h_rules[] = 'border-color:' . $this->clean_css_val( (string) $hover['borderColor'] ) . ' !important';
			}
			if ( ! empty( $hover['shadow'] ) ) {
				$h_rules[] = 'box-shadow:' . $this->clean_css_val( (string) $hover['shadow'] ) . ' !important';
			}
			$scale = (float) ( $hover['scale'] ?? 1 );
			$ty    = (int) ( $hover['translateY'] ?? 0 );
			if ( 1.0 !== $scale || 0 !== $ty ) {
				$h_rules[] = sprintf( 'transform:translateY(%dpx) scale(%.2F)', $ty, $scale );
			}
			if ( ! empty( $h_rules ) ) {
				$hover_css[] = sprintf( '#%s .srwp-layer-inner:hover{%s;}', $layer_dom_id, implode( ';', $h_rules ) );
			}
		}

		$box_styles = array(
			'left:' . (int) ( $desktop['x'] ?? 0 ) . 'px',
			'top:' . (int) ( $desktop['y'] ?? 0 ) . 'px',
			'width:' . max( 20, (int) ( $desktop['w'] ?? 240 ) ) . 'px',
			'height:' . max( 20, (int) ( $desktop['h'] ?? 60 ) ) . 'px',
			'z-index:' . absint( $layer['zIndex'] ?? ( $layer_index + 1 ) ),
		);

		$inner_styles = $this->compile_inline_styles( $styles );
		$pos_json     = wp_json_encode( $positions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$anim_json    = wp_json_encode( $animations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $layer_dom_id ); ?>"
			class="srwp-layer srwp-layer-<?php echo esc_attr( sanitize_html_class( $type ) ); ?>"
			style="<?php echo esc_attr( implode( ';', $box_styles ) ); ?>"
			data-srwp-positions="<?php echo esc_attr( is_string( $pos_json ) ? $pos_json : '{}' ); ?>"
			data-srwp-anim="<?php echo esc_attr( is_string( $anim_json ) ? $anim_json : '{}' ); ?>"
			<?php if ( $parallax_depth > 0 ) : ?>
				data-srwp-parallax-depth="<?php echo esc_attr( (string) $parallax_depth ); ?>"
			<?php endif; ?>
		>
			<?php if ( 'text' === $type ) : ?>
				<div class="srwp-layer-inner" style="<?php echo esc_attr( $inner_styles ); ?>">
					<?php echo wp_kses_post( (string) ( $layer['content'] ?? '' ) ); ?>
				</div>
			<?php elseif ( 'button' === $type ) : ?>
				<?php
				$action_type  = (string) ( $action['type'] ?? 'link' );
				$slide_target = absint( $action['slideTarget'] ?? 0 );
				$icon_svg     = Icons::render( (string) ( $icon['name'] ?? 'none' ), absint( $icon['size'] ?? 18 ) );
				$icon_pos     = (string) ( $icon['position'] ?? 'right' );
				$icon_gap     = absint( $icon['gap'] ?? 8 );
				$btn_style    = trim( $inner_styles . ';gap:' . $icon_gap . 'px' );
				$href         = 'link' === $action_type ? esc_url( (string) ( $layer['href'] ?? '#' ) ) : '#';
				$target       = '_blank' === ( $layer['target'] ?? '' ) ? '_blank' : '_self';
				?>
				<a
					class="srwp-layer-inner srwp-layer-btn"
					href="<?php echo '' !== $href ? $href : '#'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"
					target="<?php echo esc_attr( $target ); ?>"
					<?php echo '_blank' === $target ? 'rel="noopener noreferrer"' : ''; ?>
					<?php if ( 'link' !== $action_type ) : ?>
						data-srwp-action="<?php echo esc_attr( $action_type ); ?>"
						data-srwp-slide-target="<?php echo esc_attr( (string) $slide_target ); ?>"
					<?php endif; ?>
					style="<?php echo esc_attr( $btn_style ); ?>"
				>
					<?php if ( 'left' === $icon_pos && '' !== $icon_svg ) : ?>
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php if ( 'only' === $icon_pos && '' !== $icon_svg ) : ?>
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<span><?php echo esc_html( (string) ( $layer['content'] ?? '' ) ); ?></span>
					<?php endif; ?>
					<?php if ( 'right' === $icon_pos && '' !== $icon_svg ) : ?>
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
				</a>
			<?php elseif ( 'image' === $type && ! empty( $layer['src'] ) ) : ?>
				<img
					class="srwp-layer-media srwp-layer-inner"
					src="<?php echo esc_url( (string) $layer['src'] ); ?>"
					alt="<?php echo esc_attr( (string) ( $layer['name'] ?? '' ) ); ?>"
					loading="lazy"
					decoding="async"
					style="<?php echo esc_attr( $inner_styles ); ?>"
				/>
			<?php elseif ( 'video' === $type && ! empty( $layer['src'] ) ) : ?>
				<video
					class="srwp-layer-media srwp-layer-inner"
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
	 * Limpia un valor CSS individual para prevenir inyección.
	 *
	 * @param string $value Valor CSS.
	 * @return string
	 */
	private function clean_css_val( string $value ): string {
		return str_replace( array( ';', '{', '}', '<', '>' ), '', trim( $value ) );
	}

	/**
	 * Convierte un mapa camelCase de estilos CSS a declaraciones en línea seguras.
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

			$rules[] = $css_prop . ':' . $this->clean_css_val( (string) $value );
		}

		return implode( ';', $rules );
	}
}
