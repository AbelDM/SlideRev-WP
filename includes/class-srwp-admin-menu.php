<?php
/**
 * Registro del menú principal con ícono SVG Base64 y pantallas de administración de SlideRevWP.
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Admin_Menu para el panel principal, editor visual y ajustes de SlideRevWP.
 */
class Admin_Menu {

	/**
	 * Slug principal de la página en WP Admin.
	 */
	public const MENU_SLUG = 'sliderevwp';

	/**
	 * Instancia de la base de datos.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Instancia del sistema de actualizaciones.
	 *
	 * @var Updater
	 */
	private Updater $updater;

	/**
	 * Constructor.
	 *
	 * @param Database $database Gestor de BD.
	 * @param Updater  $updater  Gestor de actualizaciones.
	 */
	public function __construct( Database $database, Updater $updater ) {
		$this->database = $database;
		$this->updater  = $updater;
	}

	/**
	 * Registra los hooks de menú, acciones administrativas y estilos del panel.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_srwp_create_slider', array( $this, 'handle_create_slider' ) );
		add_action( 'admin_post_srwp_duplicate_slider', array( $this, 'handle_duplicate_slider' ) );
		add_action( 'admin_post_srwp_delete_slider', array( $this, 'handle_delete_slider' ) );
	}

	/**
	 * Devuelve el ícono SVG monocromático de SlideRevWP codificado en Base64.
	 *
	 * Al usar `fill="black"` sin fondo, WordPress Admin adapta automáticamente
	 * el color del ícono al esquema de colores activo del usuario.
	 *
	 * @return string Data URI `data:image/svg+xml;base64,...`
	 */
	public static function get_menu_icon_base64(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none">'
			. '<path d="M4 7.5C4 6.67 4.67 6 5.5 6H15.5C16.33 6 17 6.67 17 7.5V14.5C17 15.33 16.33 16 15.5 16H5.5C4.67 16 4 15.33 4 14.5V7.5ZM9.5 8.8V13.2L13.4 11L9.5 8.8Z" fill="black" fill-rule="evenodd" clip-rule="evenodd"/>'
			. '<path d="M7.5 3.5C7.5 2.95 7.95 2.5 8.5 2.5H18.5C19.33 2.5 20 3.17 20 4V11.5C20 12.05 19.55 12.5 19 12.5H18.5V7C18.5 5.62 17.38 4.5 16 4.5H7.5V3.5Z" fill="black" fill-opacity="0.65"/>'
			. '<path d="M2 10.5C2 9.95 2.45 9.5 3 9.5V16.5C3 17.33 3.67 18 4.5 18H13.5C13.5 18.55 13.05 19 12.5 19H3.5C2.67 19 2 18.33 2 17.5V10.5Z" fill="black" fill-opacity="0.45"/>'
			. '</svg>';

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Registra el menú principal SlideRevWP y sus submenús.
	 *
	 * @return void
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'SlideRevWP — Dashboard', 'sliderevwp' ),
			__( 'SlideRevWP', 'sliderevwp' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard_page' ),
			self::get_menu_icon_base64(),
			30
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard — SlideRevWP', 'sliderevwp' ),
			__( 'Mis Sliders', 'sliderevwp' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Editor Visual — SlideRevWP', 'sliderevwp' ),
			__( 'Editor Visual', 'sliderevwp' ),
			'manage_options',
			self::MENU_SLUG . '-editor',
			array( $this, 'render_editor_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Estado y Soporte — SlideRevWP', 'sliderevwp' ),
			__( 'Estado y Soporte', 'sliderevwp' ),
			'manage_options',
			self::MENU_SLUG . '-status',
			array( $this, 'render_status_page' )
		);
	}

	/**
	 * Encola estilos ligeros solo en las pantallas propias de SlideRevWP.
	 *
	 * @param string $hook_suffix Sufijo de pantalla actual de WP Admin.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( ! str_contains( $hook_suffix, self::MENU_SLUG ) ) {
			return;
		}

		wp_register_style( 'srwp-admin-dashboard', false, array(), SRWP_VERSION );
		wp_enqueue_style( 'srwp-admin-dashboard' );

		$css = '
			.srwp-wrap { max-width: 1280px; margin: 20px 20px 40px 0; }
			.srwp-header { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px; background:#0f172a; color:#f8fafc; padding:20px 24px; border-radius:12px; margin-bottom:20px; }
			.srwp-brand { display:flex; align-items:center; gap:14px; }
			.srwp-brand-logo { width:40px; height:40px; border-radius:10px; background:rgba(56,189,248,.16); display:flex; align-items:center; justify-content:center; }
			.srwp-brand h1 { color:#fff; margin:0; font-size:22px; line-height:1.2; }
			.srwp-version-badge { display:inline-block; background:#1e293b; color:#38bdf8; border:1px solid rgba(56,189,248,.35); padding:2px 9px; border-radius:999px; font-size:12px; font-weight:600; margin-left:8px; vertical-align:middle; }
			.srwp-header-actions { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
			.srwp-btn-update { background:#38bdf8 !important; border-color:#38bdf8 !important; color:#0f172a !important; font-weight:600 !important; }
			.srwp-btn-whatsapp { background:#16a34a !important; border-color:#16a34a !important; color:#fff !important; font-weight:600 !important; }
			.srwp-stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:16px; margin-bottom:20px; }
			.srwp-stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:18px 20px; }
			.srwp-stat-label { color:#64748b; font-size:12px; text-transform:uppercase; letter-spacing:.05em; font-weight:600; }
			.srwp-stat-value { color:#0f172a; font-size:28px; font-weight:700; margin-top:6px; }
			.srwp-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin-bottom:20px; }
			.srwp-create-bar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
			.srwp-shortcode-code { background:#f1f5f9; padding:4px 8px; border-radius:6px; font-size:12px; user-select:all; }
			.srwp-status-pill { display:inline-block; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:600; }
			.srwp-status-publish { background:#dcfce7; color:#166534; }
			.srwp-status-draft { background:#fef3c7; color:#92400e; }
			.srwp-status-trash { background:#fee2e2; color:#991b1b; }
		';

		wp_add_inline_style( 'srwp-admin-dashboard', $css );

		// Cargar el Editor Visual React SPA y la Biblioteca de Medios de WP solo en la pantalla del editor.
		if ( str_contains( $hook_suffix, self::MENU_SLUG . '-editor' ) ) {
			// Estilo ancho completo sin márgenes laterales de WP Admin para el Editor Visual.
			wp_add_inline_style(
				'srwp-admin-dashboard',
				'body.sliderevwp_page_sliderevwp-editor #wpcontent { padding-left: 0 !important; }
				 body.sliderevwp_page_sliderevwp-editor #wpbody-content { padding-bottom: 0 !important; }
				 body.sliderevwp_page_sliderevwp-editor #wpfooter { display: none !important; }
				 .srwp-editor-fullwrap { margin: 0 !important; padding: 0 !important; max-width: none !important; width: 100% !important; }'
			);

			wp_enqueue_media();

			$editor_js_path  = SRWP_PLUGIN_DIR . 'admin/build/editor.js';
			$editor_css_path = SRWP_PLUGIN_DIR . 'admin/build/editor.css';

			if ( file_exists( $editor_css_path ) ) {
				wp_enqueue_style(
					'srwp-visual-editor',
					SRWP_PLUGIN_URL . 'admin/build/editor.css',
					array(),
					(string) filemtime( $editor_css_path )
				);
			}

			if ( file_exists( $editor_js_path ) ) {
				wp_enqueue_script(
					'srwp-visual-editor',
					SRWP_PLUGIN_URL . 'admin/build/editor.js',
					array(),
					(string) filemtime( $editor_js_path ),
					true
				);

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$slider_id = isset( $_GET['slider_id'] ) ? absint( $_GET['slider_id'] ) : 0;

				wp_localize_script(
					'srwp-visual-editor',
					'srwpEditorConfig',
					array(
						'sliderId'     => $slider_id,
						'restUrl'      => esc_url_raw( rest_url( 'sliderevwp/v1' ) ),
						'restNonce'    => wp_create_nonce( 'wp_rest' ),
						'dashboardUrl' => esc_url_raw( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ),
						'version'      => SRWP_VERSION,
					)
				);
			}
		}
	}

	/**
	 * Renderiza el Dashboard principal de SlideRevWP.
	 *
	 * @return void
	 */
	public function render_dashboard_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'sliderevwp' ), 403 );
		}

		$stats       = $this->database->get_stats();
		$sliders     = $this->database->get_sliders();
		$update_url  = $this->updater->get_check_updates_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) );
		$icon_url    = SRWP_PLUGIN_URL . 'assets/images/sliderevwp-icon.svg';
		$action_msg  = isset( $_GET['srwp_msg'] ) ? sanitize_key( wp_unslash( (string) $_GET['srwp_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap srwp-wrap">
			<div class="srwp-header">
				<div class="srwp-brand">
					<div class="srwp-brand-logo">
						<img src="<?php echo esc_url( $icon_url ); ?>" alt="SlideRevWP" width="24" height="24" />
					</div>
					<div>
						<h1>
							<?php esc_html_e( 'SlideRevWP', 'sliderevwp' ); ?>
							<span class="srwp-version-badge">v<?php echo esc_html( SRWP_VERSION ); ?></span>
						</h1>
						<p style="margin:4px 0 0;color:#94a3b8;font-size:13px;">
							<?php esc_html_e( 'Constructor visual de sliders, carruseles y hero sections de alto rendimiento — por Abel Daza.', 'sliderevwp' ); ?>
						</p>
					</div>
				</div>

				<div class="srwp-header-actions">
					<a href="<?php echo esc_url( $update_url ); ?>" class="button srwp-btn-update">
						<?php esc_html_e( 'Buscar actualizaciones', 'sliderevwp' ); ?>
					</a>
					<a href="<?php echo esc_url( SRWP_SUPPORT_WHATSAPP_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button srwp-btn-whatsapp">
						<?php
						printf(
							/* translators: %s: número de WhatsApp */
							esc_html__( 'Soporte WhatsApp %s', 'sliderevwp' ),
							esc_html( SRWP_SUPPORT_WHATSAPP )
						);
						?>
					</a>
				</div>
			</div>

			<?php $this->render_dashboard_feedback( $action_msg ); ?>

			<div class="srwp-stats-grid">
				<div class="srwp-stat-card">
					<div class="srwp-stat-label"><?php esc_html_e( 'Total de Sliders', 'sliderevwp' ); ?></div>
					<div class="srwp-stat-value"><?php echo esc_html( (string) $stats['total_sliders'] ); ?></div>
				</div>
				<div class="srwp-stat-card">
					<div class="srwp-stat-label"><?php esc_html_e( 'Sliders Publicados', 'sliderevwp' ); ?></div>
					<div class="srwp-stat-value"><?php echo esc_html( (string) $stats['published_sliders'] ); ?></div>
				</div>
				<div class="srwp-stat-card">
					<div class="srwp-stat-label"><?php esc_html_e( 'Total de Diapositivas', 'sliderevwp' ); ?></div>
					<div class="srwp-stat-value"><?php echo esc_html( (string) $stats['total_slides'] ); ?></div>
				</div>
				<div class="srwp-stat-card">
					<div class="srwp-stat-label"><?php esc_html_e( 'Motor Frontend', 'sliderevwp' ); ?></div>
					<div class="srwp-stat-value" style="font-size:20px;padding-top:6px;">Vanilla JS + WAAPI</div>
				</div>
			</div>

			<div class="srwp-card">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Crear Nuevo Slider', 'sliderevwp' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="srwp-create-bar">
					<input type="hidden" name="action" value="srwp_create_slider" />
					<?php wp_nonce_field( 'srwp_create_slider_nonce' ); ?>
					<input type="text" name="srwp_title" class="regular-text" placeholder="<?php esc_attr_e( 'Ej: Hero Principal Home', 'sliderevwp' ); ?>" required />
					<input type="text" name="srwp_alias" class="regular-text" placeholder="<?php esc_attr_e( 'Alias opcional (ej: hero-home)', 'sliderevwp' ); ?>" />
					<button type="submit" class="button button-primary">
						<?php esc_html_e( '+ Crear Slider', 'sliderevwp' ); ?>
					</button>
				</form>
			</div>

			<div class="srwp-card">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Tus Sliders', 'sliderevwp' ); ?></h2>
				<?php if ( empty( $sliders ) ) : ?>
					<p><?php esc_html_e( 'Aún no tienes sliders creados. Usa el formulario superior para crear el primero.', 'sliderevwp' ); ?></p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:60px;"><?php esc_html_e( 'ID', 'sliderevwp' ); ?></th>
								<th><?php esc_html_e( 'Título', 'sliderevwp' ); ?></th>
								<th><?php esc_html_e( 'Shortcode', 'sliderevwp' ); ?></th>
								<th style="width:110px;"><?php esc_html_e( 'Diapositivas', 'sliderevwp' ); ?></th>
								<th style="width:110px;"><?php esc_html_e( 'Estado', 'sliderevwp' ); ?></th>
								<th style="width:240px;"><?php esc_html_e( 'Acciones', 'sliderevwp' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $sliders as $slider ) : ?>
								<?php
								$slider_id     = (int) $slider['id'];
								$editor_url    = admin_url( 'admin.php?page=' . self::MENU_SLUG . '-editor&slider_id=' . $slider_id );
								$duplicate_url = wp_nonce_url(
									admin_url( 'admin-post.php?action=srwp_duplicate_slider&slider_id=' . $slider_id ),
									'srwp_duplicate_slider_' . $slider_id
								);
								$delete_url    = wp_nonce_url(
									admin_url( 'admin-post.php?action=srwp_delete_slider&slider_id=' . $slider_id ),
									'srwp_delete_slider_' . $slider_id
								);
								$status_class  = 'srwp-status-' . sanitize_html_class( (string) $slider['status'] );
								?>
								<tr>
									<td>#<?php echo esc_html( (string) $slider_id ); ?></td>
									<td>
										<strong><?php echo esc_html( (string) $slider['title'] ); ?></strong><br />
										<small style="color:#64748b;"><?php echo esc_html( (string) $slider['alias'] ); ?></small>
									</td>
									<td>
										<code class="srwp-shortcode-code">[sliderevwp alias="<?php echo esc_attr( (string) $slider['alias'] ); ?>"]</code>
									</td>
									<td><?php echo esc_html( (string) ( $slider['slides_count'] ?? 0 ) ); ?></td>
									<td>
										<span class="srwp-status-pill <?php echo esc_attr( $status_class ); ?>">
											<?php echo esc_html( ucfirst( (string) $slider['status'] ) ); ?>
										</span>
									</td>
									<td>
										<a href="<?php echo esc_url( $editor_url ); ?>" class="button button-primary button-small">
											<?php esc_html_e( 'Editar', 'sliderevwp' ); ?>
										</a>
										<a href="<?php echo esc_url( $duplicate_url ); ?>" class="button button-small">
											<?php esc_html_e( 'Duplicar', 'sliderevwp' ); ?>
										</a>
										<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small" style="color:#b91c1c;" onclick="return confirm('<?php echo esc_js( __( '¿Seguro que deseas eliminar este slider y todas sus diapositivas?', 'sliderevwp' ) ); ?>');">
											<?php esc_html_e( 'Eliminar', 'sliderevwp' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza el contenedor raíz del Editor Visual SPA en React (Fase 2).
	 *
	 * @return void
	 */
	public function render_editor_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder al Editor Visual.', 'sliderevwp' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$slider_id = isset( $_GET['slider_id'] ) ? absint( $_GET['slider_id'] ) : 0;
		?>
		<div class="srwp-editor-fullwrap">
			<div id="srwp-visual-editor-root"
				data-slider-id="<?php echo esc_attr( (string) $slider_id ); ?>"
				data-rest-url="<?php echo esc_url( rest_url( 'sliderevwp/v1' ) ); ?>"
				data-rest-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
				<div class="srwp-card">
					<h2><?php esc_html_e( 'Editor Visual SlideRevWP', 'sliderevwp' ); ?></h2>
					<p><?php esc_html_e( 'Cargando interfaz React del Editor Visual... (Se completa en la Fase 2 junto con la REST API).', 'sliderevwp' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>" class="button">
						<?php esc_html_e( 'Volver al Dashboard', 'sliderevwp' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza la página de diagnóstico del sistema y soporte.
	 *
	 * @return void
	 */
	public function render_status_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'sliderevwp' ), 403 );
		}

		$tables_ok   = $this->database->tables_exist();
		$wpb_active  = defined( 'WPB_VC_VERSION' );
		$update_url  = $this->updater->get_check_updates_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '-status' ) );
		?>
		<div class="wrap srwp-wrap">
			<div class="srwp-card">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Estado del Sistema — SlideRevWP', 'sliderevwp' ); ?></h2>
				<table class="widefat striped">
					<tbody>
						<tr>
							<td><strong><?php esc_html_e( 'Versión del Plugin', 'sliderevwp' ); ?></strong></td>
							<td><code>v<?php echo esc_html( SRWP_VERSION ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Versión de PHP', 'sliderevwp' ); ?></strong></td>
							<td><code><?php echo esc_html( PHP_VERSION ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Versión de WordPress', 'sliderevwp' ); ?></strong></td>
							<td><code><?php echo esc_html( (string) get_bloginfo( 'version' ) ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Tablas Personalizadas (srwp_sliders / srwp_slides)', 'sliderevwp' ); ?></strong></td>
							<td>
								<?php
								echo $tables_ok
									? '<span class="srwp-status-pill srwp-status-publish">' . esc_html__( 'Operativas', 'sliderevwp' ) . '</span>'
									: '<span class="srwp-status-pill srwp-status-trash">' . esc_html__( 'No encontradas', 'sliderevwp' ) . '</span>';
								?>
							</td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'WPBakery Page Builder', 'sliderevwp' ); ?></strong></td>
							<td>
								<?php
								echo $wpb_active
									? '<span class="srwp-status-pill srwp-status-publish">' . esc_html__( 'Detectado', 'sliderevwp' ) . ' (v' . esc_html( (string) WPB_VC_VERSION ) . ')</span>'
									: '<span class="srwp-status-pill srwp-status-draft">' . esc_html__( 'No instalado / Inactivo', 'sliderevwp' ) . '</span>';
								?>
							</td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Origen de Actualizaciones (GitHub)', 'sliderevwp' ); ?></strong></td>
							<td><code><?php echo esc_html( SRWP_UPDATE_JSON_URL ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Autor y Soporte Directo', 'sliderevwp' ); ?></strong></td>
							<td>
								Abel Daza —
								<a href="<?php echo esc_url( SRWP_SUPPORT_WHATSAPP_URL ); ?>" target="_blank" rel="noopener noreferrer">
									WhatsApp <?php echo esc_html( SRWP_SUPPORT_WHATSAPP ); ?>
								</a>
							</td>
						</tr>
					</tbody>
				</table>

				<p style="margin-top:16px;">
					<a href="<?php echo esc_url( $update_url ); ?>" class="button button-primary">
						<?php esc_html_e( 'Buscar actualizaciones ahora', 'sliderevwp' ); ?>
					</a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Procesa la creación rápida de un slider desde el Dashboard.
	 *
	 * @return void
	 */
	public function handle_create_slider(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para crear sliders.', 'sliderevwp' ), 403 );
		}

		check_admin_referer( 'srwp_create_slider_nonce' );

		$title = isset( $_POST['srwp_title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['srwp_title'] ) ) : '';
		$alias = isset( $_POST['srwp_alias'] ) ? sanitize_title( wp_unslash( (string) $_POST['srwp_alias'] ) ) : '';

		$slider_id = $this->database->create_slider(
			array(
				'title'  => $title,
				'alias'  => $alias,
				'status' => 'publish',
			)
		);

		if ( is_wp_error( $slider_id ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&srwp_msg=error' ) );
			exit;
		}

		// Crear una primera diapositiva vacía por defecto.
		$this->database->save_slide(
			$slider_id,
			array(
				'slide_order' => 0,
				'params'      => Database::get_default_slide_params(),
				'layers'      => array(),
			)
		);

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&srwp_msg=created' ) );
		exit;
	}

	/**
	 * Procesa la duplicación de un slider desde el Dashboard.
	 *
	 * @return void
	 */
	public function handle_duplicate_slider(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para duplicar sliders.', 'sliderevwp' ), 403 );
		}

		$slider_id = isset( $_GET['slider_id'] ) ? absint( $_GET['slider_id'] ) : 0;
		check_admin_referer( 'srwp_duplicate_slider_' . $slider_id );

		$result = $this->database->duplicate_slider( $slider_id );
		$msg    = is_wp_error( $result ) ? 'error' : 'duplicated';

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&srwp_msg=' . $msg ) );
		exit;
	}

	/**
	 * Procesa la eliminación de un slider desde el Dashboard.
	 *
	 * @return void
	 */
	public function handle_delete_slider(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para eliminar sliders.', 'sliderevwp' ), 403 );
		}

		$slider_id = isset( $_GET['slider_id'] ) ? absint( $_GET['slider_id'] ) : 0;
		check_admin_referer( 'srwp_delete_slider_' . $slider_id );

		$deleted = $this->database->delete_slider( $slider_id );
		$msg     = $deleted ? 'deleted' : 'error';

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&srwp_msg=' . $msg ) );
		exit;
	}

	/**
	 * Muestra mensajes de confirmación tras acciones CRUD del dashboard.
	 *
	 * @param string $code Código de mensaje.
	 * @return void
	 */
	private function render_dashboard_feedback( string $code ): void {
		$messages = array(
			'created'    => array( 'success', __( 'Slider creado correctamente.', 'sliderevwp' ) ),
			'duplicated' => array( 'success', __( 'Slider duplicado correctamente como borrador.', 'sliderevwp' ) ),
			'deleted'    => array( 'success', __( 'Slider eliminado permanentemente.', 'sliderevwp' ) ),
			'error'      => array( 'error', __( 'Ocurrió un error al procesar la solicitud.', 'sliderevwp' ) ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $code ][0] ),
			esc_html( $messages[ $code ][1] )
		);
	}
}
