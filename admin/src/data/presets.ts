import type { LayerAnimations, SlideLayer, SlideParams } from '../types/slider';

export interface IconItem {
  id: string;
  label: string;
  svg: string;
}

/**
 * Catálogo de íconos SVG (1:1 con `includes/class-srwp-icons.php`).
 */
export const ICON_CATALOG: IconItem[] = [
  { id: 'none', label: 'Sin ícono', svg: '' },
  {
    id: 'arrow-right',
    label: 'Flecha Derecha',
    svg: '<path d="M5 12h14M13 5l7 7-7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'arrow-left',
    label: 'Flecha Izquierda',
    svg: '<path d="M19 12H5M11 19l-7-7 7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'chevron-right',
    label: 'Chevron',
    svg: '<path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  { id: 'play', label: 'Play', svg: '<polygon points="6,4 20,12 6,20" fill="currentColor"/>' },
  {
    id: 'download',
    label: 'Descargar',
    svg: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'external-link',
    label: 'Enlace Externo',
    svg: '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'sparkles',
    label: 'Destellos Pro',
    svg: '<path d="M12 3l1.9 5.8L20 10.7l-6.1 1.9L12 18.5l-1.9-5.9L4 10.7l6.1-1.9L12 3z" fill="currentColor"/>',
  },
  {
    id: 'star',
    label: 'Estrella',
    svg: '<polygon points="12,2 15.1,8.3 22,9.3 17,14.1 18.2,21 12,17.8 5.8,21 7,14.1 2,9.3 8.9,8.3" fill="currentColor"/>',
  },
  {
    id: 'check',
    label: 'Check',
    svg: '<path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  { id: 'bolt', label: 'Rayo', svg: '<polygon points="13,2 3,14 12,14 11,22 21,10 12,10" fill="currentColor"/>' },
  {
    id: 'whatsapp',
    label: 'WhatsApp',
    svg: '<path d="M20.5 11.8a8.5 8.5 0 0 1-12.6 7.5L3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 20.5 11.8z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'phone',
    label: 'Teléfono',
    svg: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6.1 6.1l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z" stroke="currentColor" stroke-width="1.9" fill="none"/>',
  },
  {
    id: 'mail',
    label: 'Correo',
    svg: '<rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2" fill="none"/><path d="M3 7l9 6 9-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
  },
  {
    id: 'cart',
    label: 'Carrito',
    svg: '<circle cx="9" cy="20" r="1.5" fill="currentColor"/><circle cx="18" cy="20" r="1.5" fill="currentColor"/><path d="M2 3h3l2.4 12.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.5L22 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'rocket',
    label: 'Cohete',
    svg: '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09zM12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
  {
    id: 'heart',
    label: 'Corazón',
    svg: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z" fill="currentColor"/>',
  },
  {
    id: 'shield',
    label: 'Escudo',
    svg: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  },
];

export interface MotionPreset {
  id: string;
  label: string;
  description: string;
  animations: LayerAnimations;
}

/**
 * Plantillas de movimiento (Motion Presets) aplicables en 1 clic.
 */
export const MOTION_PRESETS: MotionPreset[] = [
  {
    id: 'cinematic-reveal',
    label: 'Cinematic Reveal',
    description: 'Desenfoque suave + ascenso elegante',
    animations: {
      in: { type: 'blurIn', delay: 200, duration: 850, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      out: { type: 'fadeOut', duration: 400 },
      loop: { type: 'none', duration: 3000 },
    },
  },
  {
    id: 'clip-editorial',
    label: 'Clip Reveal Editorial',
    description: 'Cortina horizontal tipo revista',
    animations: {
      in: { type: 'clipReveal', delay: 250, duration: 800, easing: 'cubic-bezier(0.77, 0, 0.175, 1)' },
      out: { type: 'fadeOut', duration: 350 },
      loop: { type: 'none', duration: 3000 },
    },
  },
  {
    id: 'elastic-pop',
    label: 'Elastic Pop',
    description: 'Entrada con rebote elástico para CTAs',
    animations: {
      in: { type: 'elasticPop', delay: 400, duration: 750, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' },
      out: { type: 'zoomOut', duration: 350 },
      loop: { type: 'none', duration: 3000 },
    },
  },
  {
    id: 'flip-3d',
    label: '3D Perspective Flip',
    description: 'Giro tridimensional sobre el eje X',
    animations: {
      in: { type: 'flip3d', delay: 300, duration: 900, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      out: { type: 'fadeDownOut', duration: 400 },
      loop: { type: 'none', duration: 3000 },
    },
  },
  {
    id: 'skew-slide',
    label: 'Skew Kinetic Slide',
    description: 'Deslizamiento veloz con inclinación',
    animations: {
      in: { type: 'skewSlide', delay: 200, duration: 700, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' },
      out: { type: 'fadeOut', duration: 350 },
      loop: { type: 'none', duration: 3000 },
    },
  },
  {
    id: 'floating-glow',
    label: 'Floating Glow',
    description: 'Entrada suave + flotación continua',
    animations: {
      in: { type: 'fadeUp', delay: 300, duration: 700, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      out: { type: 'fadeOut', duration: 400 },
      loop: { type: 'float', duration: 3400 },
    },
  },
  {
    id: 'cta-pulse',
    label: 'Pulse CTA Magnet',
    description: 'Zoom de entrada + pulso sutil continuo',
    animations: {
      in: { type: 'zoomIn', delay: 550, duration: 600, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      out: { type: 'zoomOut', duration: 350 },
      loop: { type: 'pulse', duration: 2400 },
    },
  },
];

export interface SceneTemplate {
  id: string;
  label: string;
  badge: string;
  params: SlideParams;
  layers: SlideLayer[];
}

/**
 * Plantillas de Escena completas inspiradas en Slider Revolution v7.x.
 */
export const SCENE_TEMPLATES: SceneTemplate[] = [
  {
    id: 'saas-futuristic',
    label: 'Hero SaaS Futurista',
    badge: 'Full-Screen',
    params: {
      title: 'Hero SaaS Futurista',
      duration: 7000,
      transition: { type: 'blur', duration: 800, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      background: {
        type: 'gradient',
        color: '#020617',
        gradient: 'radial-gradient(circle at 20% 20%, #1e1b4b 0%, #0f172a 48%, #020617 100%)',
        imageUrl: '',
        videoUrl: '',
        overlay: 'rgba(2, 6, 23, 0.25)',
      },
    },
    layers: [
      {
        id: 'tpl-saas-orb',
        type: 'shape',
        name: 'Halo Decorativo',
        content: '',
        parallaxDepth: 6,
        visible: true,
        zIndex: 1,
        position: { desktop: { x: 760, y: 80, w: 380, h: 380 } },
        styles: {
          background: 'radial-gradient(circle, rgba(56,189,248,0.35) 0%, rgba(139,92,246,0.08) 65%, transparent 100%)',
          borderRadius: '999px',
        },
        animations: {
          in: { type: 'zoomIn', delay: 100, duration: 1000, easing: 'ease-out' },
          out: { type: 'fadeOut', duration: 400 },
          loop: { type: 'float', duration: 4200 },
        },
      },
      {
        id: 'tpl-saas-badge',
        type: 'text',
        name: 'Insignia PRO',
        content: 'NUEVA GENERACIÓN • MOTOR WAAPI 60FPS',
        parallaxDepth: 2,
        visible: true,
        zIndex: 2,
        position: { desktop: { x: 84, y: 130, w: 340, h: 36 } },
        styles: {
          fontSize: '12px',
          fontWeight: '700',
          letterSpacing: '0.12em',
          color: '#38bdf8',
          background: 'rgba(56, 189, 248, 0.14)',
          border: '1px solid rgba(56, 189, 248, 0.35)',
          borderRadius: '999px',
          padding: '8px 16px',
        },
        animations: {
          in: { type: 'clipReveal', delay: 150, duration: 650, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
          out: { type: 'fadeOut', duration: 350 },
          loop: { type: 'none', duration: 3000 },
        },
      },
      {
        id: 'tpl-saas-title',
        type: 'text',
        name: 'Titular Principal',
        content: 'Diseña Experiencias Visuales que Convierten',
        parallaxDepth: 3,
        visible: true,
        zIndex: 3,
        position: { desktop: { x: 84, y: 190, w: 720, h: 150 } },
        styles: {
          fontSize: '58px',
          fontWeight: '800',
          lineHeight: '1.08',
          color: '#ffffff',
        },
        animations: {
          in: { type: 'blurIn', delay: 300, duration: 850, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
          out: { type: 'fadeOut', duration: 400 },
          loop: { type: 'none', duration: 3000 },
        },
      },
      {
        id: 'tpl-saas-cta1',
        type: 'button',
        name: 'CTA Principal',
        content: 'Comenzar Ahora',
        href: '#contacto',
        target: '_self',
        icon: { name: 'rocket', position: 'right', size: 18, gap: 10 },
        action: { type: 'link' },
        hover: {
          enabled: true,
          background: '#0ea5e9',
          color: '#ffffff',
          scale: 1.05,
          translateY: -3,
          shadow: '0 14px 32px rgba(56, 189, 248, 0.4)',
        },
        parallaxDepth: 4,
        visible: true,
        zIndex: 4,
        position: { desktop: { x: 84, y: 375, w: 230, h: 56 } },
        styles: {
          fontSize: '16px',
          fontWeight: '700',
          color: '#0f172a',
          background: '#38bdf8',
          borderRadius: '12px',
          padding: '14px 26px',
        },
        animations: {
          in: { type: 'elasticPop', delay: 550, duration: 750, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' },
          out: { type: 'zoomOut', duration: 350 },
          loop: { type: 'none', duration: 3000 },
        },
      },
      {
        id: 'tpl-saas-cta2',
        type: 'button',
        name: 'CTA Secundario',
        content: 'Ver Demo',
        href: '#',
        target: '_self',
        icon: { name: 'play', position: 'left', size: 16, gap: 8 },
        action: { type: 'scrollBelow' },
        hover: {
          enabled: true,
          background: 'rgba(255,255,255,0.16)',
          color: '#ffffff',
          scale: 1.04,
          translateY: -2,
        },
        parallaxDepth: 4,
        visible: true,
        zIndex: 5,
        position: { desktop: { x: 334, y: 375, w: 190, h: 56 } },
        styles: {
          fontSize: '15px',
          fontWeight: '600',
          color: '#f8fafc',
          background: 'rgba(255,255,255,0.08)',
          border: '1px solid rgba(255,255,255,0.25)',
          borderRadius: '12px',
          padding: '14px 22px',
        },
        animations: {
          in: { type: 'fadeUp', delay: 700, duration: 650, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
          out: { type: 'fadeOut', duration: 350 },
          loop: { type: 'none', duration: 3000 },
        },
      },
    ],
  },
  {
    id: 'ecommerce-spotlight',
    label: 'E-Commerce Oferta Destacada',
    badge: 'Full-Width',
    params: {
      title: 'E-Commerce Oferta Destacada',
      duration: 6500,
      transition: { type: 'zoom', duration: 750, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
      background: {
        type: 'gradient',
        color: '#111827',
        gradient: 'linear-gradient(120deg, #111827 0%, #312e81 55%, #be185d 100%)',
        imageUrl: '',
        videoUrl: '',
        overlay: 'rgba(17, 24, 39, 0.2)',
      },
    },
    layers: [
      {
        id: 'tpl-ec-tag',
        type: 'text',
        name: 'Etiqueta Descuento',
        content: 'COLECCIÓN 2026 • HASTA 40% OFF',
        parallaxDepth: 2,
        visible: true,
        zIndex: 1,
        position: { desktop: { x: 80, y: 140, w: 300, h: 36 } },
        styles: {
          fontSize: '12px',
          fontWeight: '700',
          color: '#fef08a',
          background: 'rgba(250, 204, 21, 0.16)',
          borderRadius: '8px',
          padding: '8px 14px',
        },
        animations: {
          in: { type: 'skewSlide', delay: 150, duration: 650, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' },
          out: { type: 'fadeOut', duration: 350 },
          loop: { type: 'none', duration: 3000 },
        },
      },
      {
        id: 'tpl-ec-title',
        type: 'text',
        name: 'Título Oferta',
        content: 'Estilo Premium con Envío Express',
        parallaxDepth: 3,
        visible: true,
        zIndex: 2,
        position: { desktop: { x: 80, y: 200, w: 680, h: 145 } },
        styles: {
          fontSize: '56px',
          fontWeight: '800',
          lineHeight: '1.1',
          color: '#ffffff',
        },
        animations: {
          in: { type: 'flip3d', delay: 300, duration: 850, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
          out: { type: 'fadeDownOut', duration: 400 },
          loop: { type: 'none', duration: 3000 },
        },
      },
      {
        id: 'tpl-ec-btn',
        type: 'button',
        name: 'Botón Comprar',
        content: 'Comprar Ahora',
        href: '/tienda',
        target: '_self',
        icon: { name: 'cart', position: 'left', size: 18, gap: 10 },
        action: { type: 'link' },
        hover: {
          enabled: true,
          background: '#facc15',
          color: '#111827',
          scale: 1.06,
          translateY: -3,
          shadow: '0 14px 28px rgba(250, 204, 21, 0.35)',
        },
        parallaxDepth: 5,
        visible: true,
        zIndex: 3,
        position: { desktop: { x: 80, y: 375, w: 230, h: 56 } },
        styles: {
          fontSize: '16px',
          fontWeight: '700',
          color: '#111827',
          background: '#fde047',
          borderRadius: '999px',
          padding: '14px 28px',
        },
        animations: {
          in: { type: 'elasticPop', delay: 550, duration: 750, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' },
          out: { type: 'zoomOut', duration: 350 },
          loop: { type: 'pulse', duration: 2800 },
        },
      },
    ],
  },
];
