# SlideRevWP

Constructor visual PRO de **sliders, carruseles, hero sections y animaciones dinámicas** para WordPress, inspirado en la potencia de **Slider Revolution (v7.x)** pero diseñado desde cero con una arquitectura moderna, limpia y ultra ligera (**Vanilla JS + Web Animations API**, cero jQuery).

- **Autor:** Abel Daza
- **Soporte / Contacto:** [WhatsApp +51 994447715](https://wa.me/51994447715)
- **Versión actual:** `1.1.0`
- **Requisitos:** WordPress `6.4+` · PHP `8.2+`
- **Licencia:** GPL-2.0-or-later

---

## Novedades y Funciones PRO (v1.1.0)

### 1. Opciones de Módulo General (`Auto`, `Full-Width`, `Full-Screen`)
- **Auto:** Contenedor centrado que respeta el ancho máximo configurado en el breakpoint activo.
- **Full-Width (`100vw`):** Rompe automáticamente contenedores estrechos del tema para cubrir de borde a borde sin desbordamiento.
- **Full-Screen (`100dvh`):** Pantalla completa real con **Contenedores Offset** (ej. `#masthead, .site-header`) y **Offset adicional** (`px` o `%`) para descontar dinámicamente la altura del header en tiempo real.
- Control completo de **Tipo de Módulo** (`Hero Scene`, `Slider Estándar`, `Carrusel`), alturas mínimas/máximas, dimensiones por breakpoint (`Desktop`, `Laptop`, `Tablet`, `Mobile`), autoplay, loop, pausa al hover, estilos de flechas (`glass`, `minimal`, `solid`, `neon`), estilos de bullets (`pill`, `dots`, `line`) y CSS personalizado.

### 2. Botones PRO con Links, Acciones Interactivas, Íconos SVG y Hover
- **Enlaces y Acciones:** Configura una URL con destino (`_self` / `_blank`) o acciones interactivas integradas: `nextSlide`, `prevSlide`, `gotoSlide` (número de diapositiva) y `scrollBelow` (desplazamiento suave debajo del slider).
- **18 Íconos SVG nativos integrados:** `arrow-right`, `arrow-left`, `chevron-right`, `play`, `download`, `external-link`, `sparkles`, `star`, `check`, `bolt`, `whatsapp`, `phone`, `mail`, `cart`, `rocket`, `heart`, `shield` — cero dependencias de fuentes externas, con posición (`left`, `right`, `only`), tamaño y espaciado configurables.
- **Estados Hover personalizables:** Color de texto, fondo, borde, escala, elevación `translateY` y `box-shadow` generados de forma aislada por capa.

### 3. Plantillas de Movimiento, Escenas PRO e Interacciones
- **7 Plantillas de Movimiento (1 clic):** *Cinematic Reveal*, *Clip Reveal Editorial*, *Elastic Pop*, *3D Perspective Flip*, *Skew Kinetic Slide*, *Floating Glow* y *Pulse CTA Magnet*, además de **Cascada Automática** para escalonar la entrada de todas las capas.
- **Plantillas de Escena completas:** *Hero SaaS Futurista* y *E-Commerce Oferta Destacada* listas para aplicar en 1 clic.
- **Parallax 3D interactivo por mouse:** Profundidad independiente por capa (`0` a `10`) e inclinación 3D opcional del escenario (*3D Tilt*).
- **Efecto Ken Burns:** Zoom + paneo cinemático acelerado por GPU en fondos de imagen.

### 4. Ventajas técnicas frente a constructores tradicionales
- **Cero jQuery + Web Animations API:** Motor frontend ligero (< 12 KB sin comprimir) con carga condicional (solo se encola en páginas donde existe un slider).
- **Tablas personalizadas (`dbDelta`):** `{$wpdb->prefix}srwp_sliders` y `{$wpdb->prefix}srwp_slides` con consultas 100% preparadas (`$wpdb->prepare()`).
- **Editor Visual SPA de productividad:** Historial **Undo / Redo** (`Ctrl+Z` / `Ctrl+Y`), atajos de teclado (`Delete`, flechas 1px / `Shift+Flechas` 10px) y **Exportar / Importar JSON** vía REST API (`sliderevwp/v1`).
- **Constructores soportados:** Shortcode `[sliderevwp alias="hero-demo"]`, bloque nativo de **Gutenberg** (`sliderevwp/slider`) y elemento nativo de **WPBakery Page Builder** (`sliderevwp_vc` con *Design Options*).

---

## Estructura del proyecto

```text
sliderevwp/
├── sliderevwp.php                       # Archivo principal, cabeceras WP, PSR-4 autoloader y Singleton
├── info.json                            # Manifiesto de versión para GitHub Updates
├── includes/
│   ├── class-srwp-activator.php         # Activación, Multisite, migraciones y demo inicial
│   ├── class-srwp-database.php          # Tablas personalizadas y CRUD con $wpdb->prepare()
│   ├── class-srwp-icons.php             # Catálogo nativo de 18 íconos SVG vectoriales
│   ├── class-srwp-admin-menu.php        # Menú WP Admin con SVG Base64 y Dashboard
│   ├── class-srwp-updater.php           # Sistema de actualizaciones vía GitHub (info.json)
│   ├── class-srwp-rest-api.php          # REST API (sliderevwp/v1) + Export/Import JSON
│   ├── class-srwp-shortcode.php         # Shortcode, bloque Gutenberg, hover CSS y carga condicional
│   └── class-srwp-wpbakery.php          # Integración nativa con WPBakery Page Builder
├── admin/                               # Editor Visual SPA (React 18 + TS + Zustand + Vite)
├── blocks/slider/                       # Bloque nativo de Gutenberg
├── public/                              # Motor frontend Vanilla JS + CSS (WAAPI + Parallax + Ken Burns)
├── assets/images/sliderevwp-icon.svg    # Ícono vectorial de marca
└── languages/sliderevwp.pot             # Plantilla de traducciones i18n
```

---

## Instalación

1. Descarga el paquete instalable más reciente:
   - **GitHub Releases:** [https://github.com/AbelDM/SlideRev-WP/releases/latest](https://github.com/AbelDM/SlideRev-WP/releases/latest)
   - **Paquete directo v1.1.0:** [`sliderevwp-1.1.0.zip`](https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/sliderevwp-1.1.0.zip)
2. En WordPress ve a **Plugins → Añadir nuevo → Subir plugin**, selecciona el ZIP y actívalo.
3. Prueba el slider de demostración con `[sliderevwp alias="hero-demo"]`, el bloque **SlideRevWP Slider** en Gutenberg o el elemento **SlideRevWP** en WPBakery.

---

## Desarrollo del Editor Visual (React SPA)

```bash
cd admin
npm install
npm run build
```

---

## Sistema de Actualizaciones Automáticas

El plugin consulta el manifiesto público en [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates):

```text
https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/info.json
```

Desde WordPress puedes hacer clic en **Buscar actualizaciones** (en la lista de plugins o en el Dashboard de SlideRevWP) para limpiar la caché y aplicar nuevas versiones con un clic.

---

## Soporte

Desarrollado por **Abel Daza** · Soporte directo por WhatsApp: [+51 994447715](https://wa.me/51994447715).
