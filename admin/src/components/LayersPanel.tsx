import React from 'react';
import { useEditorStore } from '../store/useEditorStore';
import type { LayerType } from '../types/slider';

const LAYER_TYPES: { type: LayerType; label: string }[] = [
  { type: 'text', label: '+ Texto' },
  { type: 'image', label: '+ Imagen' },
  { type: 'button', label: '+ Botón' },
  { type: 'video', label: '+ Video' },
  { type: 'shape', label: '+ Forma' },
];

/**
 * Panel izquierdo: gestión de diapositivas, creación de capas y pila de capas ordenadas.
 */
export const LayersPanel: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const setActiveSlide = useEditorStore((s) => s.setActiveSlide);
  const addSlide = useEditorStore((s) => s.addSlide);
  const deleteSlide = useEditorStore((s) => s.deleteSlide);
  const addLayer = useEditorStore((s) => s.addLayer);
  const selectLayer = useEditorStore((s) => s.selectLayer);
  const updateLayer = useEditorStore((s) => s.updateLayer);
  const duplicateLayer = useEditorStore((s) => s.duplicateLayer);
  const deleteLayer = useEditorStore((s) => s.deleteLayer);

  if (!slider) return null;

  const activeSlide = slider.slides.find((s) => s.id === activeSlideId) ?? null;

  return (
    <aside className="srwp-ed-sidebar-left">
      <section className="srwp-ed-panel-section">
        <div className="srwp-ed-section-head">
          <h3>Diapositivas ({slider.slides.length})</h3>
          <button type="button" className="srwp-ed-btn-mini" onClick={addSlide}>
            + Nueva
          </button>
        </div>
        <div className="srwp-ed-slides-list">
          {slider.slides.map((slide, idx) => (
            <div
              key={slide.id}
              className={`srwp-ed-slide-item ${slide.id === activeSlideId ? 'is-active' : ''}`}
              onClick={() => setActiveSlide(slide.id)}
            >
              <span>
                #{idx + 1} {slide.params.title || `Slide ${idx + 1}`}
              </span>
              {slider.slides.length > 1 && (
                <button
                  type="button"
                  className="srwp-ed-icon-btn"
                  title="Eliminar diapositiva"
                  onClick={(e) => {
                    e.stopPropagation();
                    deleteSlide(slide.id);
                  }}
                >
                  ×
                </button>
              )}
            </div>
          ))}
        </div>
      </section>

      <section className="srwp-ed-panel-section">
        <div className="srwp-ed-section-head">
          <h3>Añadir Capa</h3>
        </div>
        <div className="srwp-ed-add-layers-grid">
          {LAYER_TYPES.map((item) => (
            <button
              key={item.type}
              type="button"
              className="srwp-ed-layer-add-btn"
              onClick={() => addLayer(item.type)}
            >
              {item.label}
            </button>
          ))}
        </div>
      </section>

      <section className="srwp-ed-panel-section srwp-ed-layers-grow">
        <div className="srwp-ed-section-head">
          <h3>Capas ({activeSlide?.layers.length ?? 0})</h3>
        </div>
        <div className="srwp-ed-layers-list">
          {!activeSlide || activeSlide.layers.length === 0 ? (
            <p className="srwp-ed-empty-hint">No hay capas en esta diapositiva.</p>
          ) : (
            activeSlide.layers.map((layer) => (
              <div
                key={layer.id}
                className={`srwp-ed-layer-row ${layer.id === selectedLayerId ? 'is-selected' : ''}`}
                onClick={() => selectLayer(layer.id)}
              >
                <div className="srwp-ed-layer-meta">
                  <span className="srwp-ed-layer-type">{layer.type}</span>
                  <span className="srwp-ed-layer-name">{layer.name}</span>
                </div>
                <div className="srwp-ed-layer-actions">
                  <button
                    type="button"
                    className="srwp-ed-icon-btn"
                    title={layer.visible === false ? 'Mostrar' : 'Ocultar'}
                    onClick={(e) => {
                      e.stopPropagation();
                      updateLayer(layer.id, { visible: layer.visible === false });
                    }}
                  >
                    {layer.visible === false ? '○' : '●'}
                  </button>
                  <button
                    type="button"
                    className="srwp-ed-icon-btn"
                    title="Duplicar capa"
                    onClick={(e) => {
                      e.stopPropagation();
                      duplicateLayer(layer.id);
                    }}
                  >
                    ⧉
                  </button>
                  <button
                    type="button"
                    className="srwp-ed-icon-btn is-danger"
                    title="Eliminar capa"
                    onClick={(e) => {
                      e.stopPropagation();
                      deleteLayer(layer.id);
                    }}
                  >
                    ×
                  </button>
                </div>
              </div>
            ))
          )}
        </div>
      </section>
    </aside>
  );
};
