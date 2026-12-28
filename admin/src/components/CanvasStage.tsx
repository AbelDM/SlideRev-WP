import React, { useEffect, useRef, useState } from 'react';
import { Maximize2, ZoomIn, ZoomOut } from 'lucide-react';
import { LucideIconRenderer } from '../data/lucideIcons';
import { useEditorStore } from '../store/useEditorStore';
import type { SlideLayer } from '../types/slider';

type ResizeDirection = 'nw' | 'n' | 'ne' | 'e' | 'se' | 's' | 'sw' | 'w';

const RESIZE_HANDLES: ResizeDirection[] = ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'];

function getPlaybackStyle(layer: SlideLayer, playheadMs: number, isPlaying: boolean): React.CSSProperties {
  if (!isPlaying && playheadMs === 0) {
    return {};
  }

  const delay = layer.animations.in.delay ?? 0;
  const duration = Math.max(100, layer.animations.in.duration ?? 600);
  const progress = Math.max(0, Math.min(1, (playheadMs - delay) / duration));

  if (playheadMs < delay) {
    return { opacity: 0, pointerEvents: 'none' };
  }

  const animType = layer.animations.in.type;
  let transform = 'none';
  let filter: string | undefined;
  let clipPath: string | undefined;

  if (animType === 'fadeUp') {
    transform = `translateY(${(1 - progress) * 28}px)`;
  } else if (animType === 'fadeDown') {
    transform = `translateY(${-(1 - progress) * 28}px)`;
  } else if (animType === 'slideLeft') {
    transform = `translateX(${(1 - progress) * 40}px)`;
  } else if (animType === 'slideRight') {
    transform = `translateX(${-(1 - progress) * 40}px)`;
  } else if (animType === 'zoomIn' || animType === 'elasticPop') {
    transform = `scale(${0.82 + progress * 0.18})`;
  } else if (animType === 'blurIn') {
    filter = `blur(${(1 - progress) * 10}px)`;
    transform = `scale(${1.04 - progress * 0.04})`;
  } else if (animType === 'clipReveal') {
    clipPath = `inset(0 ${(1 - progress) * 100}% 0 0)`;
  } else if (animType === 'flip3d') {
    transform = `perspective(900px) rotateX(${(1 - progress) * 65}deg)`;
  } else if (animType === 'skewSlide') {
    transform = `translateX(${(1 - progress) * 44}px) skewX(${(1 - progress) * -10}deg)`;
  }

  return { opacity: progress, transform, filter, clipPath };
}

/**
 * Lienzo interactivo PRO (Light Mode + Ancho Completo):
 * - Zoom In / Zoom Out (botones flotantes, barra superior, Ctrl+Rueda, Ctrl +/-/0)
 * - Escalado con el mouse mediante 8 manejadores en imágenes, textos, botones, videos y formas
 * - Shift al escalar mantiene la proporción de aspecto
 * - Arrastrar capas compensando el nivel de zoom actual
 */
export const CanvasStage: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const zoom = useEditorStore((s) => s.zoom);
  const playheadMs = useEditorStore((s) => s.playheadMs);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const selectLayer = useEditorStore((s) => s.selectLayer);
  const updateLayerRect = useEditorStore((s) => s.updateLayerRect);
  const deleteLayer = useEditorStore((s) => s.deleteLayer);
  const undo = useEditorStore((s) => s.undo);
  const redo = useEditorStore((s) => s.redo);
  const setZoom = useEditorStore((s) => s.setZoom);
  const zoomIn = useEditorStore((s) => s.zoomIn);
  const zoomOut = useEditorStore((s) => s.zoomOut);
  const resetZoom = useEditorStore((s) => s.resetZoom);

  const viewportRef = useRef<HTMLElement | null>(null);
  const [resizingLabel, setResizingLabel] = useState<string | null>(null);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
        return;
      }

      if (e.ctrlKey || e.metaKey) {
        if (e.key === '=' || e.key === '+') {
          e.preventDefault();
          zoomIn();
          return;
        }
        if (e.key === '-') {
          e.preventDefault();
          zoomOut();
          return;
        }
        if (e.key === '0') {
          e.preventDefault();
          resetZoom();
          return;
        }
        if (e.key.toLowerCase() === 'z') {
          e.preventDefault();
          if (e.shiftKey) redo();
          else undo();
          return;
        }
        if (e.key.toLowerCase() === 'y') {
          e.preventDefault();
          redo();
          return;
        }
      }

      const state = useEditorStore.getState();
      if (!state.selectedLayerId || !state.slider) return;

      if (e.key === 'Delete' || e.key === 'Backspace') {
        e.preventDefault();
        deleteLayer(state.selectedLayerId);
        return;
      }

      const step = e.shiftKey ? 10 : 1;
      const slide = state.slider.slides.find((s) => s.id === state.activeSlideId);
      const layer = slide?.layers.find((l) => l.id === state.selectedLayerId);
      if (!layer) return;
      const rect = layer.position[state.breakpoint] ?? layer.position.desktop;

      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        updateLayerRect(layer.id, { x: rect.x - step });
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        updateLayerRect(layer.id, { x: rect.x + step });
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        updateLayerRect(layer.id, { y: rect.y - step });
      } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        updateLayerRect(layer.id, { y: rect.y + step });
      }
    };

    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [undo, redo, deleteLayer, updateLayerRect, zoomIn, zoomOut, resetZoom]);

  if (!slider) return null;
  const activeSlide = slider.slides.find((s) => s.id === activeSlideId);
  if (!activeSlide) return null;

  const dims = slider.params.breakpoints[breakpoint] ?? slider.params.breakpoints.desktop;
  const bg = activeSlide.params.background;

  const handleWheel = (e: React.WheelEvent) => {
    if (!e.ctrlKey && !e.metaKey) return;
    e.preventDefault();
    const delta = e.deltaY < 0 ? 0.08 : -0.08;
    setZoom(zoom + delta);
  };

  const fitCanvasToViewport = () => {
    const vp = viewportRef.current;
    if (!vp) return;
    const availW = Math.max(200, vp.clientWidth - 72);
    const availH = Math.max(200, vp.clientHeight - 72);
    const ratio = Math.min(availW / dims.width, availH / dims.height, 1.5);
    setZoom(Math.max(0.25, Math.round(ratio * 100) / 100));
  };

  const handleLayerPointerDown = (e: React.PointerEvent, layer: SlideLayer) => {
    e.stopPropagation();
    selectLayer(layer.id);
    if (layer.locked) return;

    const rect = layer.position[breakpoint] ?? layer.position.desktop;
    const startX = e.clientX;
    const startY = e.clientY;
    const initialX = rect.x;
    const initialY = rect.y;
    const currentZoom = useEditorStore.getState().zoom || 1;

    const onMove = (moveEvent: PointerEvent) => {
      const dx = Math.round((moveEvent.clientX - startX) / currentZoom);
      const dy = Math.round((moveEvent.clientY - startY) / currentZoom);
      updateLayerRect(layer.id, { x: initialX + dx, y: initialY + dy });
    };

    const onUp = () => {
      window.removeEventListener('pointermove', onMove);
      window.removeEventListener('pointerup', onUp);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
  };

  /**
   * Escalado interactivo con el mouse desde cualquiera de los 8 manejadores.
   */
  const handleResizePointerDown = (
    e: React.PointerEvent,
    layer: SlideLayer,
    dir: ResizeDirection
  ) => {
    e.stopPropagation();
    e.preventDefault();
    if (layer.locked) return;

    const rect = layer.position[breakpoint] ?? layer.position.desktop;
    const startX = e.clientX;
    const startY = e.clientY;
    const init = { ...rect };
    const aspect = init.w / Math.max(1, init.h);
    const currentZoom = useEditorStore.getState().zoom || 1;

    const onMove = (moveEvent: PointerEvent) => {
      const dx = Math.round((moveEvent.clientX - startX) / currentZoom);
      const dy = Math.round((moveEvent.clientY - startY) / currentZoom);

      let nextX = init.x;
      let nextY = init.y;
      let nextW = init.w;
      let nextH = init.h;

      if (dir.includes('e')) {
        nextW = Math.max(24, init.w + dx);
      }
      if (dir.includes('s')) {
        nextH = Math.max(24, init.h + dy);
      }
      if (dir.includes('w')) {
        const proposedW = Math.max(24, init.w - dx);
        nextX = init.x + (init.w - proposedW);
        nextW = proposedW;
      }
      if (dir.includes('n')) {
        const proposedH = Math.max(24, init.h - dy);
        nextY = init.y + (init.h - proposedH);
        nextH = proposedH;
      }

      // Mantener relación de aspecto al presionar Shift en esquinas.
      if (moveEvent.shiftKey && dir.length === 2) {
        nextH = Math.max(24, Math.round(nextW / aspect));
        if (dir.includes('n')) {
          nextY = init.y + (init.h - nextH);
        }
      }

      setResizingLabel(`${nextW} × ${nextH} px`);
      updateLayerRect(layer.id, { x: nextX, y: nextY, w: nextW, h: nextH });
    };

    const onUp = () => {
      setResizingLabel(null);
      window.removeEventListener('pointermove', onMove);
      window.removeEventListener('pointerup', onUp);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
  };

  const stageBackground: React.CSSProperties = {
    width: `${dims.width}px`,
    height: `${dims.height}px`,
    backgroundColor: bg.color || '#0f172a',
    backgroundImage:
      bg.type === 'gradient'
        ? bg.gradient
        : bg.type === 'image' && bg.imageUrl
          ? `url(${bg.imageUrl})`
          : undefined,
    backgroundSize: 'cover',
    backgroundPosition: 'center',
    transform: `scale(${zoom})`,
    transformOrigin: 'top left',
  };

  return (
    <main
      ref={viewportRef}
      className="srwp-ed-canvas-viewport"
      onWheel={handleWheel}
      onClick={() => selectLayer(null)}
    >
      <div
        className="srwp-ed-stage-sizer"
        style={{
          width: `${Math.round(dims.width * zoom)}px`,
          height: `${Math.round(dims.height * zoom)}px`,
        }}
      >
        <div className="srwp-ed-stage" style={stageBackground}>
          {bg.overlay && <div className="srwp-ed-stage-overlay" style={{ background: bg.overlay }} />}

          {activeSlide.layers
            .filter((layer) => layer.visible !== false)
            .map((layer, index) => {
              const rect = layer.position[breakpoint] ?? layer.position.desktop;
              const playbackStyle = getPlaybackStyle(layer, playheadMs, isPlaying);
              const isSelected = layer.id === selectedLayerId;

              const boxStyle: React.CSSProperties = {
                left: `${rect.x}px`,
                top: `${rect.y}px`,
                width: `${rect.w}px`,
                height: `${rect.h}px`,
                zIndex: layer.zIndex ?? index + 1,
                ...playbackStyle,
              };

              const iconPos = layer.icon?.position ?? 'right';
              const iconGap = layer.icon?.gap ?? 8;
              const iconNode = <LucideIconRenderer name={layer.icon?.name} size={layer.icon?.size ?? 18} />;

              return (
                <div
                  key={layer.id}
                  className={`srwp-ed-layer-box ${isSelected ? 'is-selected' : ''}`}
                  style={boxStyle}
                  onPointerDown={(e) => handleLayerPointerDown(e, layer)}
                  onClick={(e) => e.stopPropagation()}
                >
                  {layer.type === 'text' && (
                    <div className="srwp-ed-layer-content" style={layer.styles}>
                      {layer.content}
                    </div>
                  )}

                  {layer.type === 'button' && (
                    <div
                      className="srwp-ed-layer-button"
                      style={{ ...layer.styles, gap: `${iconGap}px` }}
                    >
                      {iconPos === 'left' && iconNode}
                      {iconPos === 'only' ? iconNode : <span>{layer.content || 'Botón'}</span>}
                      {iconPos === 'right' && iconNode}
                    </div>
                  )}

                  {layer.type === 'image' &&
                    (layer.src ? (
                      <img src={layer.src} alt={layer.name} className="srwp-ed-layer-media" style={layer.styles} />
                    ) : (
                      <div className="srwp-ed-media-placeholder">Seleccionar imagen en Propiedades</div>
                    ))}

                  {layer.type === 'video' &&
                    (layer.src ? (
                      <video src={layer.src} className="srwp-ed-layer-media" muted playsInline />
                    ) : (
                      <div className="srwp-ed-media-placeholder">Añadir URL de video MP4/WebM</div>
                    ))}

                  {layer.type === 'shape' && <div className="srwp-ed-layer-shape" style={layer.styles} />}

                  {/* 8 manejadores de escalado con el mouse cuando la capa está seleccionada */}
                  {isSelected && !layer.locked && (
                    <>
                      {RESIZE_HANDLES.map((dir) => (
                        <span
                          key={dir}
                          className={`srwp-ed-resize-handle srwp-handle-${dir}`}
                          onPointerDown={(e) => handleResizePointerDown(e, layer, dir)}
                          title="Arrastra para escalar (Shift mantiene proporción)"
                        />
                      ))}
                      {resizingLabel && <span className="srwp-ed-resize-badge">{resizingLabel}</span>}
                    </>
                  )}
                </div>
              );
            })}
        </div>
      </div>

      {/* Barra flotante de Zoom en la esquina inferior derecha del lienzo */}
      <div className="srwp-ed-floating-zoom" onClick={(e) => e.stopPropagation()}>
        <button type="button" onClick={zoomOut} title="Alejar (Ctrl -)">
          <ZoomOut size={14} />
        </button>
        <button type="button" className="srwp-ed-fz-pct" onClick={resetZoom} title="Restablecer 100%">
          {Math.round(zoom * 100)}%
        </button>
        <button type="button" onClick={zoomIn} title="Acercar (Ctrl +)">
          <ZoomIn size={14} />
        </button>
        <button type="button" onClick={fitCanvasToViewport} title="Ajustar lienzo a la pantalla">
          <Maximize2 size={13} />
        </button>
      </div>
    </main>
  );
};
