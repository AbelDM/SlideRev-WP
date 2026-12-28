import React, { useRef } from 'react';
import { useEditorStore } from '../store/useEditorStore';
import type { SlideLayer } from '../types/slider';

/**
 * Calcula un estilo de previsualización animado según el playheadMs actual.
 */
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
  if (animType === 'fadeUp') {
    transform = `translateY(${(1 - progress) * 28}px)`;
  } else if (animType === 'fadeDown') {
    transform = `translateY(${-(1 - progress) * 28}px)`;
  } else if (animType === 'slideLeft') {
    transform = `translateX(${(1 - progress) * 40}px)`;
  } else if (animType === 'slideRight') {
    transform = `translateX(${-(1 - progress) * 40}px)`;
  } else if (animType === 'zoomIn') {
    transform = `scale(${0.85 + progress * 0.15})`;
  }

  return {
    opacity: progress,
    transform,
  };
}

/**
 * Lienzo interactivo responsive con arrastre directo de capas y vista previa en vivo.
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

  const stageRef = useRef<HTMLDivElement | null>(null);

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
                    <div className="srwp-ed-layer-button" style={layer.styles}>
                      {layer.content || 'Botón'}
                    </div>
                  )}

                  {layer.type === 'image' && (
                    layer.src ? (
                      <img src={layer.src} alt={layer.name} className="srwp-ed-layer-media" style={layer.styles} />
                    ) : (
                      <div className="srwp-ed-media-placeholder">Seleccionar imagen en Propiedades</div>
                    )
                  )}

                  {layer.type === 'video' && (
                    layer.src ? (
                      <video src={layer.src} className="srwp-ed-layer-media" muted playsInline />
                    ) : (
                      <div className="srwp-ed-media-placeholder">Añadir URL de video MP4/WebM</div>
                    )
                  )}

                  {layer.type === 'shape' && <div className="srwp-ed-layer-shape" style={layer.styles} />}
                </div>
              );
            })}
        </div>
      </div>
    </main>
  );
};
