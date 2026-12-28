/**
 * Definiciones de tipos TypeScript v1.1.0 para el Editor Visual PRO de SlideRevWP.
 */

export type Breakpoint = 'desktop' | 'laptop' | 'tablet' | 'mobile';
export type LayoutMode = 'auto' | 'fullwidth' | 'fullscreen';
export type ModuleType = 'standard' | 'carousel' | 'hero';
export type LayerType = 'text' | 'image' | 'button' | 'video' | 'shape';

export type AnimationInType =
  | 'fadeIn'
  | 'fadeUp'
  | 'fadeDown'
  | 'slideLeft'
  | 'slideRight'
  | 'zoomIn'
  | 'blurIn'
  | 'clipReveal'
  | 'flip3d'
  | 'skewSlide'
  | 'elasticPop';

export type AnimationOutType = 'fadeOut' | 'fadeDownOut' | 'zoomOut';
export type AnimationLoopType = 'none' | 'float' | 'pulse' | 'swing' | 'glow';

export type LayerActionType = 'link' | 'nextSlide' | 'prevSlide' | 'gotoSlide' | 'scrollBelow' | 'none';

export interface LayerRect {
  x: number;
  y: number;
  w: number;
  h: number;
}

export interface LayerIconConfig {
  name: string;
  position: 'left' | 'right' | 'only';
  size: number;
  gap: number;
}

export interface LayerActionConfig {
  type: LayerActionType;
  slideTarget?: number;
}

export interface LayerHoverConfig {
  enabled: boolean;
  background?: string;
  color?: string;
  borderColor?: string;
  scale?: number;
  translateY?: number;
  shadow?: string;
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
  rel?: string;
  icon?: LayerIconConfig;
  action?: LayerActionConfig;
  hover?: LayerHoverConfig;
  parallaxDepth?: number;
  visible?: boolean;
  locked?: boolean;
  zIndex?: number;
  position: Partial<Record<Breakpoint, LayerRect>> & { desktop: LayerRect };
  styles: Record<string, string>;
  animations: LayerAnimations;
}

export interface KenBurnsConfig {
  enabled: boolean;
  scaleStart: number;
  scaleEnd: number;
  panX: number;
  panY: number;
  duration: number;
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
    kenBurns?: KenBurnsConfig;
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

export interface SliderSizing {
  minHeight: number;
  maxHeight: number;
  fullScreenOffset: string;
  offsetContainers: string;
  respectRatio: boolean;
  overflowHidden: boolean;
}

export interface SliderParallax {
  enabled: boolean;
  type: 'off' | 'mouse' | 'scroll' | 'mouse+scroll';
  intensity: number;
  tilt3d: boolean;
}

export interface SliderParams {
  type: ModuleType;
  layout: LayoutMode;
  sizing?: SliderSizing;
  autoplay: boolean;
  delay: number;
  loop: boolean;
  parallax?: SliderParallax;
  breakpoints: Record<Breakpoint, { width: number; height: number }>;
  navigation: {
    arrows: boolean;
    arrowsStyle?: 'glass' | 'minimal' | 'solid' | 'neon';
    bullets: boolean;
    bulletsStyle?: 'pill' | 'dots' | 'line';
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
