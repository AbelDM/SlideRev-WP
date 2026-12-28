<?php
/**
 * Biblioteca ligera de íconos SVG en línea para botones y capas de SlideRevWP.
 *
 * Cero dependencias externas (sin FontAwesome/Icon fonts que bloqueen el renderizado).
 *
 * @package SlideRevWP
 */

declare(strict_types=1);

namespace SlideRevWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase Icons con catálogo de íconos SVG vectoriales limpios.
 */
class Icons {

	/**
	 * Mapa de claves de ícono a sus paths SVG (viewBox 0 0 24 24).
	 *
	 * @return array<string, string>
	 */
	public static function get_all(): array {
		return array(
			'arrow-right'   => '<path d="M5 12h14M13 5l7 7-7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'arrow-left'    => '<path d="M19 12H5M11 19l-7-7 7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'chevron-right' => '<path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'play'          => '<polygon points="6,4 20,12 6,20" fill="currentColor"/>',
			'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'external-link' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'sparkles'      => '<path d="M12 3l1.9 5.8L20 10.7l-6.1 1.9L12 18.5l-1.9-5.9L4 10.7l6.1-1.9L12 3z" fill="currentColor"/>',
			'star'          => '<polygon points="12,2 15.1,8.3 22,9.3 17,14.1 18.2,21 12,17.8 5.8,21 7,14.1 2,9.3 8.9,8.3" fill="currentColor"/>',
			'check'         => '<path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'bolt'          => '<polygon points="13,2 3,14 12,14 11,22 21,10 12,10" fill="currentColor"/>',
			'whatsapp'      => '<path d="M20.5 11.8a8.5 8.5 0 0 1-12.6 7.5L3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 20.5 11.8z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" fill="none"/><path d="M9.5 9.2c.2-.4.5-.4.8-.4h.6c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c.5.9 1.3 1.7 2.2 2.2l.6-.5c.2-.2.4-.2.6-.1l1.7.7c.3.1.4.3.4.5v.6c0 .3 0 .6-.4.8-.6.4-1.7.5-3.3-.2-1.7-.7-3.4-2.4-4.1-4.1-.7-1.6-.6-2.7-.2-3.3z" fill="currentColor"/>',
			'phone'         => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6.1 6.1l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z" stroke="currentColor" stroke-width="1.9" fill="none"/>',
			'mail'          => '<rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2" fill="none"/><path d="M3 7l9 6 9-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
			'cart'          => '<circle cx="9" cy="20" r="1.5" fill="currentColor"/><circle cx="18" cy="20" r="1.5" fill="currentColor"/><path d="M2 3h3l2.4 12.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.5L22 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'rocket'        => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09zM12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
			'heart'         => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z" fill="currentColor"/>',
			'shield'        => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		);
	}

	/**
	 * Renderiza un ícono SVG seguro por su clave.
	 *
	 * @param string $name Clave del ícono.
	 * @param int    $size Tamaño en píxeles (10 a 64).
	 * @return string SVG HTML o cadena vacía si no existe.
	 */
	public static function render( string $name, int $size = 18 ): string {
		$icons = self::get_all();
		$key   = sanitize_key( $name );

		if ( '' === $key || 'none' === $key || ! isset( $icons[ $key ] ) ) {
			return '';
		}

		$px = max( 10, min( 64, $size ) );

		return sprintf(
			'<svg class="srwp-btn-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="%1$d" height="%1$d" aria-hidden="true" focusable="false">%2$s</svg>',
			$px,
			$icons[ $key ]
		);
	}
}
