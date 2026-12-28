/**
 * Definiciones de tipos TypeScript para el Editor Visual de SlideRevWP.
 * Mantienen paridad 1:1 con el esquema JSON de `class-srwp-database.php` y `class-srwp-rest-api.php`.
 */

export type Breakpoint = 'desktop' | 'laptop' | 'tablet' | 'mobile';

export type LayerType = 'text' | 'image' | 'button' | 'video' | 'shape';

export type AnimationInType = 'fadeIn' | 'fadeUp' | 'fadeDown' | 'slideLeft' | 'slideRight' | 'zoomIn' | 'blurIn';
export type AnimationOutType = 'fadeOut' | 'fadeDownOut' | 'zoomOut';
export type AnimationLoopType = 'none' | 'float' | 'pulse' | 'swing';

export interface LayerRect {
  x: number;
  y: number;
  w: number;
  h: number;
}

export interface LayerAnimations {
  in: {
    type: AnimationInType | string;
    delay: number;
    duration: number;
    easing: string;
  };
  out: {
    type: AnimationOutType | string;
    duration: number;
  };
  loop: {
    type: AnimationLoopType | string;
    duration?: number;
  };
}

export interface SlideLayer {
  id: string;
  type: LayerType;
  name: string;
  content: string;
  src?: string;
  href?: string;
  target?: '_self' | '_blank';
  visible?: boolean;
  locked?: boolean;
  zIndex?: number;
  position: Partial<Record<Breakpoint, LayerRect>> & { desktop: LayerRect };
  styles: Record<string, string>;
  animations: LayerAnimations;
}

export interface SlideParams {
  title: string;
  duration: number;
  transition: {
    type: 'fade' | 'slide' | 'zoom' | 'blur';
    duration: number;
    easing: string;
  };
  background: {
    type: 'color' | 'gradient' | 'image' | 'video';
    color: string;
    gradient: string;
    imageUrl: string;
    videoUrl: string;
    overlay: string;
  };
}

export interface Slide {
  id: number;
  slider_id: number;
  slide_order: number;
  params: SlideParams;
  layers: SlideLayer[];
  static_styles: string;
}

export interface SliderParams {
  type: 'standard' | 'carousel' | 'hero';
  layout: 'auto' | 'fullwidth' | 'fullscreen';
  autoplay: boolean;
  delay: number;
  loop: boolean;
  breakpoints: Record<Breakpoint, { width: number; height: number }>;
  navigation: {
    arrows: boolean;
    bullets: boolean;
    progressBar: boolean;
    touchSwipe: boolean;
    keyboard: boolean;
  };
}

export interface SliderSettings {
  lazyLoad: 'none' | 'smart' | 'all';
  pauseOnHover: boolean;
  respectMotion: boolean;
  customCss: string;
  customJs: string;
}

export interface Slider {
  id: number;
  title: string;
  alias: string;
  status: 'publish' | 'draft' | 'trash';
  params: SliderParams;
  settings: SliderSettings;
  slides: Slide[];
  created_at?: string;
  updated_at?: string;
}

export interface EditorBootConfig {
  sliderId: number;
  restUrl: string;
  restNonce: string;
  dashboardUrl: string;
  version: string;
}

declare global {
  interface Window {
    srwpEditorConfig?: EditorBootConfig;
    wp?: {
      media?: (options: Record<string, unknown>) => {
        on: (event: string, cb: () => void) => void;
        state: () => {
          get: (key: string) => {
            first: () => { toJSON: () => { url: string; alt?: string } };
          };
        };
        open: () => void;
      };
    };
  }
}
