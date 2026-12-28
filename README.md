# SlideRevWP

Constructor visual PRO de **sliders, carruseles, hero sections y animaciones dinámicas** para WordPress, inspirado en la potencia de **Slider Revolution (v7.x)** pero diseñado con una arquitectura moderna, limpia y ultra ligera (**Vanilla JS + Web Animations API**, cero jQuery).

- **Autor:** Abel Daza
- **Soporte / Contacto:** [WhatsApp +51 994447715](https://wa.me/51994447715)
- **Versión actual:** `1.2.0`
- **Requisitos:** WordPress `6.4+` · PHP `8.2+`
- **Licencia:** GPL-2.0-or-later

---

## Novedades v1.2.0

- **Editor Visual en Modo Light y Ancho Completo:** Interfaz clara de alto contraste que ocupa el **100% del ancho y alto de la pantalla** dentro de WP Admin, eliminando distracciones y maximizando el área de diseño.
- **Escalado interactivo con el mouse (8 manejadores):** Redimensiona directamente sobre el lienzo **imágenes, textos, botones, videos y formas** desde cualquiera de sus 8 puntos (`nw`, `n`, `ne`, `e`, `se`, `s`, `sw`, `w`), con insignia de dimensiones en vivo (`W × H px`) y tecla `Shift` para mantener la relación de aspecto.
- **Zoom In / Zoom Out en el Canvas:** Control de zoom del `25%` al `200%` desde la barra superior, píldora flotante en el lienzo (incluye botón *Ajustar a pantalla*), `Ctrl + Rueda del mouse` y atajos `Ctrl +`, `Ctrl -` y `Ctrl 0`.
- **65+ Íconos Open Source ([Lucide Icons](https://lucide.dev/), licencia MIT):** Selector visual con buscador instantáneo en español (`lucide-react` en el editor) y renderizado SVG puro en el frontend (`class-srwp-icons.php`) sin fuentes externas ni CDNs.

---

## Características PRO incluidas

### Opciones de Módulo General (`Auto`, `Full-Width`, `Full-Screen`)
- **Auto:** Contenedor centrado respetando el ancho del breakpoint activo.
- **Full-Width (`100vw`):** Rompe contenedores estrechos del tema de borde a borde.
- **Full-Screen (`100dvh`):** Pantalla completa con **Contenedores Offset** (ej. `#masthead, .site-header`) y **Offset adicional** (`px` o `%`) para descontar dinámicamente la altura del header.
- Control de tipo de módulo (`Hero Scene`, `Slider Estándar`, `Carrusel`), alturas mín/máx, breakpoints (`Desktop`, `Laptop`, `Tablet`, `Mobile`), autoplay, loop, estilos de flechas (`glass`, `minimal`, `solid`, `neon`), bullets (`pill`, `dots`, `line`) y CSS personalizado.

### Botones PRO con Links, Acciones Interactivas, Íconos Lucide y Hover
- Enlaces con URL (`_self` / `_blank`) o acciones interactivas (`nextSlide`, `prevSlide`, `gotoSlide`, `scrollBelow`).
- Más de **65 íconos open source de Lucide** con posición (`left`, `right`, `only`), tamaño y espaciado configurables.
- Estados `:hover` personalizables (color, fondo, borde, escala, elevación `translateY` y `box-shadow`).

### Plantillas de Movimiento, Escenas PRO e Interacciones
- **7 Plantillas de Movimiento (1 clic):** *Cinematic Reveal*, *Clip Reveal Editorial*, *Elastic Pop*, *3D Perspective Flip*, *Skew Kinetic Slide*, *Floating Glow* y *Pulse CTA Magnet*, más **Cascada Automática**.
- **Plantillas de Escena completas:** *Hero SaaS Futurista* y *E-Commerce Oferta Destacada*.
- **Parallax 3D por mouse** con profundidad por capa (`0–10`), **3D Tilt** y efecto **Ken Burns** en fondos de imagen.
- Historial **Undo / Redo** (`Ctrl+Z` / `Ctrl+Y`), atajos de teclado (`Delete`, flechas 1px / `Shift+Flechas` 10px) y **Exportar / Importar JSON** vía REST API (`sliderevwp/v1`).

### Integración con WordPress y Constructores
- **Shortcode:** `[sliderevwp alias="hero-demo"]`
- **Gutenberg:** Bloque nativo `sliderevwp/slider` con selector dinámico.
- **WPBakery Page Builder:** Elemento nativo **SlideRevWP** (`sliderevwp_vc`) con selector dinámico, alias manual, offset, clase CSS extra y *Design Options* (`css_editor`).
- **Carga condicional de assets:** El CSS y JS del frontend solo se encolan en páginas que contienen un slider activo.

---

## Instalación

1. Descarga el paquete instalable más reciente:
   - **GitHub Releases:** [https://github.com/AbelDM/SlideRev-WP/releases/latest](https://github.com/AbelDM/SlideRev-WP/releases/latest)
   - **Paquete directo v1.2.0:** [`sliderevwp-1.2.0.zip`](https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/sliderevwp/sliderevwp-1.2.0.zip)
2. En WordPress ve a **Plugins → Añadir nuevo → Subir plugin**, selecciona el ZIP y actívalo.
3. Si ya tienes una versión anterior instalada, haz clic en **Buscar actualizaciones** en *Plugins* o en el *Dashboard de SlideRevWP* para actualizar con un clic desde [`AbelDM/wp-plugins-updates`](https://github.com/AbelDM/wp-plugins-updates).

---

## Desarrollo del Editor Visual (React SPA)

```bash
cd admin
npm install
npm run build
```

---

## Soporte

Desarrollado por **Abel Daza** · Soporte directo por WhatsApp: [+51 994447715](https://wa.me/51994447715).
