import React, { useEffect, useRef } from 'react';
import { ICON_CATALOG } from '../data/presets';
import { useEditorStore } from '../store/useEditorStore';
import type { SlideLayer } from '../types/slider';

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

function renderLayerIcon(layer: SlideLayer): React.ReactNode {
  const iconName = layer.icon?.name;
  if (!iconName || iconName === 'none') return null;
  const item = ICON_CATALOG.find((i) => i.id === iconName);
  if (!item || !item.svg) return null;

  const size = layer.icon?.size ?? 18;
  return (
    <svg
      viewBox="0 0 24 24"
      width={size}
      height={size}
      style={{ flexShrink: 0 }}
      dangerouslySetInnerHTML={{ __html: item.svg }}
    />
  );
}

/**
 * Lienzo interactivo PRO con soporte de íconos SVG en botones, atajos de teclado
 * (Ctrl+Z, Ctrl+Y, Delete, flechas) y previsualización animada en vivo.
 */
export const CanvasStage: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const playheadMs = useEditorStore((s) => s.playheadMs);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const selectLayer = useEditorStore((s) => s.selectLayer);
  const updateLayerRect = useEditorStore((s) => s.updateLayerRect);
  const deleteLayer = useEditorStore((s) => s.deleteLayer);
  const undo = useEditorStore((s) => s.undo);
  const redo = useEditorStore((s) => s.redo);

  const stageRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
        return;
      }

      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
        e.preventDefault();
        if (e.shiftKey) redo();
        else undo();
        return;
      }

      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
        e.preventDefault();
        redo();
        return;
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
  }, [undo, redo, deleteLayer, updateLayerRect]);

  if (!slider) return null;
  const activeSlide = slider.slides.find((s) => s.id === activeSlideId);
  if (!activeSlide) return null;

  const dims = slider.params.breakpoints[breakpoint] ?? slider.params.breakpoints.desktop;
  const bg = activeSlide.params.background;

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

    const onMove = (moveEvent: PointerEvent) => {
      const dx = Math.round(moveEvent.clientX - startX);
      const dy = Math.round(moveEvent.clientY - startY);
      updateLayerRect(layer.id, { x: initialX + dx, y: initialY + dy });
    };

    const onUp = () => {
      window.removeEventListener('pointermove', onMove);
      window.removeEventListener('pointerup', onUp);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
  };

  return (
    <main className="srwp-ed-canvas-viewport" onClick={() => selectLayer(null)}>
      <div className="srwp-ed-stage-wrapper">
        <div ref={stageRef} className="srwp-ed-stage" style={stageBackground}>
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

              const iconNode = renderLayerIcon(layer);
              const iconPos = layer.icon?.position ?? 'right';
              const iconGap = layer.icon?.gap ?? 8;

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
                </div>
              );
            })}
        </div>
      </div>
    </main>
  );
};
