# SlideRevWP

Constructor visual profesional de **sliders, carruseles, hero sections y animaciones dinámicas** para WordPress, inspirado en la arquitectura y experiencia de **Slider Revolution (v7.x)**, con un motor frontend ligero en **Vanilla JS + Web Animations API** (sin dependencia de jQuery).

- **Autor:** Abel Daza
- **Soporte / Contacto:** [WhatsApp +51 994447715](https://wa.me/51994447715)
- **Versión actual:** `1.0.0`
- **Requisitos:** WordPress `6.4+` · PHP `8.2+`
- **Licencia:** GPL-2.0-or-later

---

## Características principales

- **Arquitectura OOP + PSR-4 nativo:** Código modular bajo el namespace `SlideRevWP\` sin necesidad de ejecutar `composer install` en producción.
- **Tablas personalizadas de alto rendimiento:** Crea `{$wpdb->prefix}srwp_sliders` y `{$wpdb->prefix}srwp_slides` mediante `dbDelta()` con consultas 100% preparadas (`$wpdb->prepare()`).
- **Editor Visual SPA (React 18 + TypeScript + Zustand):**
  - Panel de capas (`text`, `image`, `button`, `video`, `shape`) con integración nativa con la Biblioteca de Medios de WordPress.
  - Vista previa responsive en 4 breakpoints (`Desktop`, `Laptop`, `Tablet`, `Mobile`) con arrastre directo en el lienzo.
  - Línea de tiempo (timeline) por keyframes y propiedades de entrada, salida y loop.
- **Motor Frontend sin jQuery:**
  - Carga condicional de CSS y JS únicamente en páginas donde existe un slider activo.
  - Animaciones aceleradas por GPU usando **Web Animations API**, escalado proporcional con `ResizeObserver`, `IntersectionObserver`, gestos táctiles y soporte de `prefers-reduced-motion`.
- **Integración nativa con constructores:**
  - **Shortcode:** `[sliderevwp alias="hero-demo"]`
  - **Gutenberg:** Bloque nativo `sliderevwp/slider` con selector dinámico.
  - **WPBakery Page Builder:** Elemento nativo **SlideRevWP** (`sliderevwp_vc`) con selector dinámico, alias manual, offset, clase CSS extra y pestaña *Design Options* (`css_editor`).
- **Actualizaciones automáticas desde GitHub:**
  - Integrado con [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates) (`sliderevwp/info.json`) usando transients de WordPress y los filtros nativos (`pre_set_site_transient_update_plugins`, `plugins_api`, `upgrader_post_install`).
  - Botón explícito **Buscar actualizaciones** en la lista de plugins y en el Dashboard de SlideRevWP.

---

## Estructura del proyecto

```text
sliderevwp/
├── sliderevwp.php                       # Archivo principal, cabeceras WP, PSR-4 autoloader y Singleton
├── info.json                            # Manifiesto de versión para GitHub Updates
├── includes/
│   ├── class-srwp-activator.php         # Activación, Multisite, migraciones y demo inicial
│   ├── class-srwp-database.php          # Tablas personalizadas y CRUD con $wpdb->prepare()
│   ├── class-srwp-admin-menu.php        # Menú WP Admin con SVG Base64 y Dashboard
│   ├── class-srwp-updater.php           # Sistema de actualizaciones vía GitHub (info.json)
│   ├── class-srwp-rest-api.php          # REST API (sliderevwp/v1)
│   ├── class-srwp-shortcode.php         # Shortcode, bloque Gutenberg y carga condicional
│   └── class-srwp-wpbakery.php          # Integración nativa con WPBakery Page Builder
├── admin/                               # Editor Visual SPA (React 18 + TS + Zustand + Vite)
├── blocks/slider/                       # Bloque nativo de Gutenberg
├── public/                              # Motor frontend Vanilla JS + CSS
├── assets/images/sliderevwp-icon.svg    # Ícono vectorial de marca
└── languages/sliderevwp.pot             # Plantilla de traducciones i18n
```

---

## Instalación

1. Descarga el paquete instalable `sliderevwp-1.0.0.zip` desde el repositorio de actualizaciones:
   [`https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/sliderevwp-1.0.0.zip`](https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/sliderevwp-1.0.0.zip)
2. En tu panel de WordPress ve a **Plugins → Añadir nuevo → Subir plugin**, selecciona el ZIP y actívalo.
3. Al activarse se crea automáticamente un slider de ejemplo (`hero-demo`) listo para probar con `[sliderevwp alias="hero-demo"]`.

---

## Desarrollo del Editor Visual (React SPA)

Para modificar o recompilar el bundle del Editor Visual (`admin/build/editor.js` y `admin/build/editor.css`):

```bash
cd admin
npm install
npm run build
```

---

## Sistema de Actualizaciones Automáticas

El plugin consulta periódicamente (con caché por transient de 12 horas) el manifiesto público:

```text
https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/info.json
```

Para publicar una nueva versión:

1. Actualiza la constante `SRWP_VERSION` y la cabecera `Version:` en `sliderevwp.php`.
2. Compila el editor (`cd admin && npm run build`) y genera `sliderevwp-X.Y.Z.zip` con la carpeta raíz `sliderevwp/`.
3. Sube `sliderevwp-X.Y.Z.zip` y el `info.json` actualizado a la carpeta `sliderevwp/` del repositorio [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates).
4. En WordPress, haz clic en **Buscar actualizaciones** desde *Plugins* o desde el *Dashboard de SlideRevWP* para aplicar la nueva versión con un clic.

---

## Soporte

Desarrollado por **Abel Daza** · Soporte directo por WhatsApp: [+51 994447715](https://wa.me/51994447715).
