import { create } from 'zustand';
import { sliderApi } from '../api/client';
import { MOTION_PRESETS, SCENE_TEMPLATES } from '../data/presets';
import type {
  Breakpoint,
  LayerRect,
  LayerType,
  Slide,
  SlideLayer,
  Slider,
  SliderParams,
  SliderSettings,
} from '../types/slider';

const MAX_HISTORY = 30;

interface EditorState {
  slider: Slider | null;
  past: Slider[];
  future: Slider[];
  activeSlideId: number | null;
  selectedLayerId: string | null;
  breakpoint: Breakpoint;
  zoom: number;
  playheadMs: number;
  isPlaying: boolean;
  isLoading: boolean;
  isSaving: boolean;
  isDirty: boolean;
  toast: { type: 'success' | 'error'; message: string } | null;

  // Acciones de carga, guardado y exportación
  loadSlider: (sliderId: number) => Promise<void>;
  saveAll: () => Promise<void>;
  exportSliderJson: () => void;
  clearToast: () => void;

  // Historial Undo / Redo
  undo: () => void;
  redo: () => void;

  // Metadatos, Zoom y Módulo General
  setBreakpoint: (bp: Breakpoint) => void;
  setZoom: (zoom: number) => void;
  zoomIn: () => void;
  zoomOut: () => void;
  resetZoom: () => void;
  setActiveSlide: (slideId: number) => void;
  selectLayer: (layerId: string | null) => void;
  updateSliderMeta: (patch: Partial<Pick<Slider, 'title' | 'alias' | 'status'>>) => void;
  updateSliderParams: (patch: Partial<SliderParams>) => void;
  updateSliderSettings: (patch: Partial<SliderSettings>) => void;

  // Operaciones sobre diapositivas y plantillas
  addSlide: () => void;
  deleteSlide: (slideId: number) => void;
  updateActiveSlideParams: (patch: Partial<Slide['params']>) => void;
  applySceneTemplate: (templateId: string) => void;

  // Operaciones sobre capas y plantillas de movimiento
  addLayer: (type: LayerType) => void;
  updateLayer: (layerId: string, patch: Partial<SlideLayer>) => void;
  updateLayerRect: (layerId: string, rect: Partial<LayerRect>) => void;
  updateLayerStyle: (layerId: string, prop: string, value: string) => void;
  duplicateLayer: (layerId: string) => void;
  deleteLayer: (layerId: string) => void;
  applyMotionPreset: (layerId: string, presetId: string) => void;
  applyStaggerCascade: () => void;

  // Línea de tiempo
  setPlayheadMs: (ms: number) => void;
  togglePlay: () => void;
  stopPlayback: () => void;
}

function pushHistory(state: EditorState, nextSlider: Slider) {
  const past = state.slider
    ? [...state.past.slice(-(MAX_HISTORY - 1)), structuredClone(state.slider)]
    : state.past;
  return {
    slider: nextSlider,
    past,
    future: [],
    isDirty: true,
  };
}

function buildDefaultLayer(type: LayerType, count: number): SlideLayer {
  const id = `layer-${type}-${Date.now().toString(36)}-${count}`;
  const baseRect: LayerRect = { x: 80 + count * 18, y: 90 + count * 18, w: 320, h: 64 };

  const base: SlideLayer = {
    id,
    type,
    name: `${type.charAt(0).toUpperCase() + type.slice(1)} ${count + 1}`,
    content: '',
    parallaxDepth: 0,
    visible: true,
    locked: false,
    zIndex: count + 1,
    position: { desktop: baseRect },
    styles: {},
    animations: {
      in: {
        type: 'fadeUp',
        delay: 250 + count * 150,
        duration: 650,
        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
      },
      out: { type: 'fadeOut', duration: 400 },
      loop: { type: 'none', duration: 3000 },
    },
  };

  switch (type) {
    case 'text':
      return {
        ...base,
        content: 'Nuevo Titular Dinámico',
        position: { desktop: { ...baseRect, w: 460, h: 72 } },
        styles: {
          fontSize: '42px',
          fontWeight: '700',
          lineHeight: '1.15',
          color: '#ffffff',
        },
      };
    case 'button':
      return {
        ...base,
        content: 'Explorar Ahora',
        href: 'https://',
        target: '_self',
        icon: { name: 'arrow-right', position: 'right', size: 18, gap: 8 },
        action: { type: 'link' },
        hover: {
          enabled: true,
          background: '#0ea5e9',
          color: '#ffffff',
          scale: 1.04,
          translateY: -2,
          shadow: '0 10px 24px rgba(56, 189, 248, 0.35)',
        },
        position: { desktop: { ...baseRect, w: 230, h: 54 } },
        styles: {
          fontSize: '15px',
          fontWeight: '600',
          color: '#0f172a',
          background: '#38bdf8',
          borderRadius: '10px',
          padding: '12px 24px',
        },
      };
    case 'image':
      return {
        ...base,
        src: '',
        position: { desktop: { ...baseRect, w: 360, h: 240 } },
        styles: { borderRadius: '12px', objectFit: 'cover' },
      };
    case 'video':
      return {
        ...base,
        src: '',
        position: { desktop: { ...baseRect, w: 480, h: 270 } },
        styles: { borderRadius: '12px' },
      };
    case 'shape':
      return {
        ...base,
        position: { desktop: { ...baseRect, w: 240, h: 240 } },
        styles: {
          background: 'rgba(56, 189, 248, 0.25)',
          borderRadius: '24px',
          border: '1px solid rgba(56, 189, 248, 0.5)',
        },
      };
  }
}

export const useEditorStore = create<EditorState>((set, get) => ({
  slider: null,
  past: [],
  future: [],
  activeSlideId: null,
  selectedLayerId: null,
  breakpoint: 'desktop',
  zoom: 0.85,
  playheadMs: 0,
  isPlaying: false,
  isLoading: false,
  isSaving: false,
  isDirty: false,
  toast: null,

  loadSlider: async (sliderId: number) => {
    set({ isLoading: true, toast: null });
    try {
      let targetId = sliderId;
      if (!targetId) {
        const list = await sliderApi.listSliders();
        if (list.sliders.length > 0) {
          targetId = list.sliders[0].id;
        }
      }

      if (!targetId) {
        set({ isLoading: false, slider: null });
        return;
      }

      const slider = await sliderApi.getSlider(targetId);
      const firstSlide = slider.slides[0] ?? null;
      set({
        slider,
        past: [],
        future: [],
        activeSlideId: firstSlide ? firstSlide.id : null,
        selectedLayerId: firstSlide?.layers[0]?.id ?? null,
        isLoading: false,
        isDirty: false,
      });
    } catch (err) {
      set({
        isLoading: false,
        toast: { type: 'error', message: err instanceof Error ? err.message : 'Error al cargar el slider.' },
      });
    }
  },

  saveAll: async () => {
    const { slider } = get();
    if (!slider) return;

    set({ isSaving: true, toast: null });
    try {
      const result = await sliderApi.saveSliderBundle(slider);
      const activeSlideStillExists = result.slider.slides.some((s) => s.id === get().activeSlideId);
      set({
        slider: result.slider,
        activeSlideId: activeSlideStillExists ? get().activeSlideId : (result.slider.slides[0]?.id ?? null),
        isSaving: false,
        isDirty: false,
        toast: { type: 'success', message: 'Cambios guardados correctamente.' },
      });
    } catch (err) {
      set({
        isSaving: false,
        toast: { type: 'error', message: err instanceof Error ? err.message : 'Error al guardar.' },
      });
    }
  },

  exportSliderJson: () => {
    const { slider } = get();
    if (!slider) return;
    const payload = JSON.stringify({ plugin: 'SlideRevWP', version: '1.1.0', slider }, null, 2);
    const blob = new Blob([payload], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `sliderevwp-${slider.alias || slider.id}.json`;
    link.click();
    URL.revokeObjectURL(url);
    set({ toast: { type: 'success', message: 'Slider exportado en formato JSON.' } });
  },

  clearToast: () => set({ toast: null }),

  undo: () =>
    set((state) => {
      if (!state.slider || state.past.length === 0) return state;
      const previous = state.past[state.past.length - 1];
      return {
        slider: previous,
        past: state.past.slice(0, -1),
        future: [structuredClone(state.slider), ...state.future].slice(0, MAX_HISTORY),
        isDirty: true,
      };
    }),

  redo: () =>
    set((state) => {
      if (!state.slider || state.future.length === 0) return state;
      const next = state.future[0];
      return {
        slider: next,
        past: [...state.past, structuredClone(state.slider)].slice(-MAX_HISTORY),
        future: state.future.slice(1),
        isDirty: true,
      };
    }),

  setBreakpoint: (breakpoint) => set({ breakpoint }),
  setZoom: (zoom) => set({ zoom: Math.max(0.25, Math.min(2, Math.round(zoom * 100) / 100)) }),
  zoomIn: () => set((s) => ({ zoom: Math.min(2, Math.round((s.zoom + 0.1) * 100) / 100) })),
  zoomOut: () => set((s) => ({ zoom: Math.max(0.25, Math.round((s.zoom - 0.1) * 100) / 100) })),
  resetZoom: () => set({ zoom: 1 }),

  setActiveSlide: (slideId) => {
    const slide = get().slider?.slides.find((s) => s.id === slideId);
    set({
      activeSlideId: slideId,
      selectedLayerId: slide?.layers[0]?.id ?? null,
      playheadMs: 0,
      isPlaying: false,
    });
  },

  selectLayer: (selectedLayerId) => set({ selectedLayerId }),

  updateSliderMeta: (patch) =>
    set((state) => {
      if (!state.slider) return state;
      return pushHistory(state, { ...state.slider, ...patch });
    }),

  updateSliderParams: (patch) =>
    set((state) => {
      if (!state.slider) return state;
      return pushHistory(state, {
        ...state.slider,
        params: { ...state.slider.params, ...patch },
      });
    }),

  updateSliderSettings: (patch) =>
    set((state) => {
      if (!state.slider) return state;
      return pushHistory(state, {
        ...state.slider,
        settings: { ...state.slider.settings, ...patch },
      });
    }),

  addSlide: () =>
    set((state) => {
      if (!state.slider) return state;
      const tempId = -Date.now();
      const order = state.slider.slides.length;
      const newSlide: Slide = {
        id: tempId,
        slider_id: state.slider.id,
        slide_order: order,
        params: {
          title: `Diapositiva ${order + 1}`,
          duration: 6000,
          transition: { type: 'fade', duration: 700, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
          background: {
            type: 'gradient',
            color: '#0f172a',
            gradient: 'linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #0e7490 100%)',
            imageUrl: '',
            videoUrl: '',
            overlay: 'rgba(15, 23, 42, 0.2)',
          },
        },
        layers: [],
        static_styles: '',
      };

      return {
        ...pushHistory(state, { ...state.slider, slides: [...state.slider.slides, newSlide] }),
        activeSlideId: tempId,
        selectedLayerId: null,
      };
    }),

  deleteSlide: (slideId) =>
    set((state) => {
      if (!state.slider || state.slider.slides.length <= 1) return state;
      const remaining = state.slider.slides.filter((s) => s.id !== slideId);
      const nextActive = state.activeSlideId === slideId ? remaining[0].id : state.activeSlideId;
      return {
        ...pushHistory(state, { ...state.slider, slides: remaining }),
        activeSlideId: nextActive,
        selectedLayerId: null,
      };
    }),

  updateActiveSlideParams: (patch) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((slide) =>
          slide.id === state.activeSlideId ? { ...slide, params: { ...slide.params, ...patch } } : slide
        ),
      };
      return pushHistory(state, nextSlider);
    }),

  applySceneTemplate: (templateId) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const tpl = SCENE_TEMPLATES.find((t) => t.id === templateId);
      if (!tpl) return state;

      const clonedLayers = structuredClone(tpl.layers).map((l, idx) => ({
        ...l,
        id: `${l.id}-${Date.now().toString(36)}-${idx}`,
      }));

      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((slide) =>
          slide.id === state.activeSlideId
            ? { ...slide, params: structuredClone(tpl.params), layers: clonedLayers }
            : slide
        ),
      };

      return {
        ...pushHistory(state, nextSlider),
        selectedLayerId: clonedLayers[0]?.id ?? null,
        toast: { type: 'success', message: `Plantilla "${tpl.label}" aplicada a la diapositiva.` },
      };
    }),

  addLayer: (type) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const slide = state.slider.slides.find((s) => s.id === state.activeSlideId);
      if (!slide) return state;

      const newLayer = buildDefaultLayer(type, slide.layers.length);
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId ? { ...s, layers: [...s.layers, newLayer] } : s
        ),
      };

      return {
        ...pushHistory(state, nextSlider),
        selectedLayerId: newLayer.id,
      };
    }),

  updateLayer: (layerId, patch) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId
            ? { ...s, layers: s.layers.map((l) => (l.id === layerId ? { ...l, ...patch } : l)) }
            : s
        ),
      };
      return pushHistory(state, nextSlider);
    }),

  updateLayerRect: (layerId, rectPatch) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const bp = state.breakpoint;
      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((s) =>
            s.id === state.activeSlideId
              ? {
                  ...s,
                  layers: s.layers.map((l) => {
                    if (l.id !== layerId) return l;
                    const current = l.position[bp] ?? l.position.desktop;
                    return { ...l, position: { ...l.position, [bp]: { ...current, ...rectPatch } } };
                  }),
                }
              : s
          ),
        },
        isDirty: true,
      };
    }),

  updateLayerStyle: (layerId, prop, value) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId
            ? {
                ...s,
                layers: s.layers.map((l) =>
                  l.id === layerId ? { ...l, styles: { ...l.styles, [prop]: value } } : l
                ),
              }
            : s
        ),
      };
      return pushHistory(state, nextSlider);
    }),

  duplicateLayer: (layerId) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const slide = state.slider.slides.find((s) => s.id === state.activeSlideId);
      const source = slide?.layers.find((l) => l.id === layerId);
      if (!slide || !source) return state;

      const clone: SlideLayer = {
        ...structuredClone(source),
        id: `layer-${source.type}-${Date.now().toString(36)}`,
        name: `${source.name} (Copia)`,
        position: {
          ...source.position,
          desktop: {
            ...source.position.desktop,
            x: source.position.desktop.x + 24,
            y: source.position.desktop.y + 24,
          },
        },
      };

      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId ? { ...s, layers: [...s.layers, clone] } : s
        ),
      };

      return {
        ...pushHistory(state, nextSlider),
        selectedLayerId: clone.id,
      };
    }),

  deleteLayer: (layerId) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId ? { ...s, layers: s.layers.filter((l) => l.id !== layerId) } : s
        ),
      };
      return {
        ...pushHistory(state, nextSlider),
        selectedLayerId: state.selectedLayerId === layerId ? null : state.selectedLayerId,
      };
    }),

  applyMotionPreset: (layerId, presetId) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const preset = MOTION_PRESETS.find((p) => p.id === presetId);
      if (!preset) return state;

      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId
            ? {
                ...s,
                layers: s.layers.map((l) =>
                  l.id === layerId ? { ...l, animations: structuredClone(preset.animations) } : l
                ),
              }
            : s
        ),
      };

      return {
        ...pushHistory(state, nextSlider),
        toast: { type: 'success', message: `Preset "${preset.label}" aplicado.` },
      };
    }),

  applyStaggerCascade: () =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const nextSlider: Slider = {
        ...state.slider,
        slides: state.slider.slides.map((s) =>
          s.id === state.activeSlideId
            ? {
                ...s,
                layers: s.layers.map((l, idx) => ({
                  ...l,
                  animations: {
                    ...l.animations,
                    in: { ...l.animations.in, delay: 150 + idx * 200 },
                  },
                })),
              }
            : s
        ),
      };

      return {
        ...pushHistory(state, nextSlider),
        toast: { type: 'success', message: 'Cascada cinematográfica aplicada a todas las capas.' },
      };
    }),

  setPlayheadMs: (playheadMs) => set({ playheadMs }),
  togglePlay: () => set((state) => ({ isPlaying: !state.isPlaying })),
  stopPlayback: () => set({ isPlaying: false, playheadMs: 0 }),
}));
