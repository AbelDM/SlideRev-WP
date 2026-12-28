import { create } from 'zustand';
import { sliderApi } from '../api/client';
import type { Breakpoint, LayerRect, LayerType, Slide, SlideLayer, Slider } from '../types/slider';

interface EditorState {
  slider: Slider | null;
  activeSlideId: number | null;
  selectedLayerId: string | null;
  breakpoint: Breakpoint;
  playheadMs: number;
  isPlaying: boolean;
  isLoading: boolean;
  isSaving: boolean;
  isDirty: boolean;
  toast: { type: 'success' | 'error'; message: string } | null;

  // Acciones de carga y guardado
  loadSlider: (sliderId: number) => Promise<void>;
  saveAll: () => Promise<void>;
  clearToast: () => void;

  // Metadatos y navegación
  setBreakpoint: (bp: Breakpoint) => void;
  setActiveSlide: (slideId: number) => void;
  selectLayer: (layerId: string | null) => void;
  updateSliderMeta: (patch: Partial<Pick<Slider, 'title' | 'alias' | 'status'>>) => void;

  // Operaciones sobre diapositivas
  addSlide: () => void;
  deleteSlide: (slideId: number) => void;
  updateActiveSlideParams: (patch: Partial<Slide['params']>) => void;

  // Operaciones sobre capas
  addLayer: (type: LayerType) => void;
  updateLayer: (layerId: string, patch: Partial<SlideLayer>) => void;
  updateLayerRect: (layerId: string, rect: Partial<LayerRect>) => void;
  updateLayerStyle: (layerId: string, prop: string, value: string) => void;
  duplicateLayer: (layerId: string) => void;
  deleteLayer: (layerId: string) => void;

  // Línea de tiempo
  setPlayheadMs: (ms: number) => void;
  togglePlay: () => void;
  stopPlayback: () => void;
}

/**
 * Crea una capa preconfigurada según su tipo.
 */
function buildDefaultLayer(type: LayerType, count: number): SlideLayer {
  const id = `layer-${type}-${Date.now().toString(36)}-${count}`;
  const baseRect: LayerRect = { x: 80 + count * 18, y: 90 + count * 18, w: 320, h: 64 };

  const base: SlideLayer = {
    id,
    type,
    name: `${type.charAt(0).toUpperCase() + type.slice(1)} ${count + 1}`,
    content: '',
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
        content: 'Llamada a la Acción',
        href: '#',
        target: '_self',
        position: { desktop: { ...baseRect, w: 220, h: 52 } },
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
        styles: {
          borderRadius: '12px',
          objectFit: 'cover',
        },
      };
    case 'video':
      return {
        ...base,
        src: '',
        position: { desktop: { ...baseRect, w: 480, h: 270 } },
        styles: {
          borderRadius: '12px',
        },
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
  activeSlideId: null,
  selectedLayerId: null,
  breakpoint: 'desktop',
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

  clearToast: () => set({ toast: null }),

  setBreakpoint: (breakpoint) => set({ breakpoint }),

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
      return { slider: { ...state.slider, ...patch }, isDirty: true };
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
        slider: { ...state.slider, slides: [...state.slider.slides, newSlide] },
        activeSlideId: tempId,
        selectedLayerId: null,
        isDirty: true,
      };
    }),

  deleteSlide: (slideId) =>
    set((state) => {
      if (!state.slider || state.slider.slides.length <= 1) return state;
      const remaining = state.slider.slides.filter((s) => s.id !== slideId);
      const nextActive = state.activeSlideId === slideId ? remaining[0].id : state.activeSlideId;
      return {
        slider: { ...state.slider, slides: remaining },
        activeSlideId: nextActive,
        selectedLayerId: null,
        isDirty: true,
      };
    }),

  updateActiveSlideParams: (patch) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((slide) =>
            slide.id === state.activeSlideId
              ? { ...slide, params: { ...slide.params, ...patch } }
              : slide
          ),
        },
        isDirty: true,
      };
    }),

  addLayer: (type) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      const slide = state.slider.slides.find((s) => s.id === state.activeSlideId);
      if (!slide) return state;

      const newLayer = buildDefaultLayer(type, slide.layers.length);
      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((s) =>
            s.id === state.activeSlideId ? { ...s, layers: [...s.layers, newLayer] } : s
          ),
        },
        selectedLayerId: newLayer.id,
        isDirty: true,
      };
    }),

  updateLayer: (layerId, patch) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((s) =>
            s.id === state.activeSlideId
              ? {
                  ...s,
                  layers: s.layers.map((l) => (l.id === layerId ? { ...l, ...patch } : l)),
                }
              : s
          ),
        },
        isDirty: true,
      };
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
                    return {
                      ...l,
                      position: {
                        ...l.position,
                        [bp]: { ...current, ...rectPatch },
                      },
                    };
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
      return {
        slider: {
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
        },
        isDirty: true,
      };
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

      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((s) =>
            s.id === state.activeSlideId ? { ...s, layers: [...s.layers, clone] } : s
          ),
        },
        selectedLayerId: clone.id,
        isDirty: true,
      };
    }),

  deleteLayer: (layerId) =>
    set((state) => {
      if (!state.slider || state.activeSlideId === null) return state;
      return {
        slider: {
          ...state.slider,
          slides: state.slider.slides.map((s) =>
            s.id === state.activeSlideId
              ? { ...s, layers: s.layers.filter((l) => l.id !== layerId) }
              : s
          ),
        },
        selectedLayerId: state.selectedLayerId === layerId ? null : state.selectedLayerId,
        isDirty: true,
      };
    }),

  setPlayheadMs: (playheadMs) => set({ playheadMs }),
  togglePlay: () => set((state) => ({ isPlaying: !state.isPlaying })),
  stopPlayback: () => set({ isPlaying: false, playheadMs: 0 }),
}));
