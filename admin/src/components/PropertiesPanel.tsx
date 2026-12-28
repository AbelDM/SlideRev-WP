import React, { useState } from 'react';
import { useEditorStore } from '../store/useEditorStore';

type InspectorTab = 'layer' | 'style' | 'animation' | 'slide';

/**
 * Panel derecho de propiedades: contenido, posición responsive, tipografía,
 * fondo de diapositiva y animaciones de entrada/salida/loop.
 */
export const PropertiesPanel: React.FC = () => {
  const [tab, setTab] = useState<InspectorTab>('layer');

  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const updateLayer = useEditorStore((s) => s.updateLayer);
  const updateLayerRect = useEditorStore((s) => s.updateLayerRect);
  const updateLayerStyle = useEditorStore((s) => s.updateLayerStyle);
  const updateActiveSlideParams = useEditorStore((s) => s.updateActiveSlideParams);

  if (!slider) return null;
  const activeSlide = slider.slides.find((s) => s.id === activeSlideId) ?? null;
  const layer = activeSlide?.layers.find((l) => l.id === selectedLayerId) ?? null;
  const rect = layer ? (layer.position[breakpoint] ?? layer.position.desktop) : null;

  /**
   * Abre la Biblioteca de Medios nativa de WordPress cuando está disponible.
   */
  const openWpMediaPicker = (onSelectUrl: (url: string) => void) => {
    if (!window.wp?.media) return;
    const frame = window.wp.media({
      title: 'Seleccionar recurso multimedia',
      button: { text: 'Usar este archivo' },
      multiple: false,
    });
    frame.on('select', () => {
      const attachment = frame.state().get('selection').first().toJSON();
      if (attachment?.url) {
        onSelectUrl(attachment.url);
      }
    });
    frame.open();
  };

  return (
    <aside className="srwp-ed-sidebar-right">
      <div className="srwp-ed-inspector-tabs">
        <button type="button" className={tab === 'layer' ? 'is-active' : ''} onClick={() => setTab('layer')}>
          Capa
        </button>
        <button type="button" className={tab === 'style' ? 'is-active' : ''} onClick={() => setTab('style')}>
          Estilo
        </button>
        <button type="button" className={tab === 'animation' ? 'is-active' : ''} onClick={() => setTab('animation')}>
          Animación
        </button>
        <button type="button" className={tab === 'slide' ? 'is-active' : ''} onClick={() => setTab('slide')}>
          Fondo
        </button>
      </div>

      <div className="srwp-ed-inspector-body">
        {tab === 'slide' && activeSlide && (
          <div className="srwp-ed-form-stack">
            <label className="srwp-ed-field">
              <span>Título de Diapositiva</span>
              <input
                type="text"
                value={activeSlide.params.title}
                onChange={(e) => updateActiveSlideParams({ title: e.target.value })}
              />
            </label>

            <label className="srwp-ed-field">
              <span>Duración (ms)</span>
              <input
                type="number"
                min={1500}
                max={60000}
                step={250}
                value={activeSlide.params.duration}
                onChange={(e) => updateActiveSlideParams({ duration: Number(e.target.value) || 6000 })}
              />
            </label>

            <label className="srwp-ed-field">
              <span>Tipo de Fondo</span>
              <select
                value={activeSlide.params.background.type}
                onChange={(e) =>
                  updateActiveSlideParams({
                    background: {
                      ...activeSlide.params.background,
                      type: e.target.value as 'color' | 'gradient' | 'image' | 'video',
                    },
                  })
                }
              >
                <option value="color">Color sólido</option>
                <option value="gradient">Degradado CSS</option>
                <option value="image">Imagen</option>
                <option value="video">Video MP4</option>
              </select>
            </label>

            {activeSlide.params.background.type === 'color' && (
              <label className="srwp-ed-field">
                <span>Color de Fondo</span>
                <input
                  type="color"
                  value={activeSlide.params.background.color}
                  onChange={(e) =>
                    updateActiveSlideParams({
                      background: { ...activeSlide.params.background, color: e.target.value },
                    })
                  }
                />
              </label>
            )}

            {activeSlide.params.background.type === 'gradient' && (
              <label className="srwp-ed-field">
                <span>CSS Gradient</span>
                <textarea
                  rows={3}
                  value={activeSlide.params.background.gradient}
                  onChange={(e) =>
                    updateActiveSlideParams({
                      background: { ...activeSlide.params.background, gradient: e.target.value },
                    })
                  }
                />
              </label>
            )}

            {activeSlide.params.background.type === 'image' && (
              <div className="srwp-ed-field">
                <span>URL de Imagen de Fondo</span>
                <input
                  type="url"
                  value={activeSlide.params.background.imageUrl}
                  onChange={(e) =>
                    updateActiveSlideParams({
                      background: { ...activeSlide.params.background, imageUrl: e.target.value },
                    })
                  }
                />
                <button
                  type="button"
                  className="srwp-ed-btn srwp-ed-btn-secondary"
                  onClick={() =>
                    openWpMediaPicker((url) =>
                      updateActiveSlideParams({
                        background: { ...activeSlide.params.background, imageUrl: url },
                      })
                    )
                  }
                >
                  Abrir Biblioteca WP
                </button>
              </div>
            )}

            <label className="srwp-ed-field">
              <span>Overlay (RGBA)</span>
              <input
                type="text"
                value={activeSlide.params.background.overlay}
                onChange={(e) =>
                  updateActiveSlideParams({
                    background: { ...activeSlide.params.background, overlay: e.target.value },
                  })
                }
              />
            </label>
          </div>
        )}

        {tab !== 'slide' && !layer && (
          <p className="srwp-ed-empty-hint">Selecciona una capa en el lienzo o en el panel izquierdo para editar sus propiedades.</p>
        )}

        {tab === 'layer' && layer && rect && (
          <div className="srwp-ed-form-stack">
            <label className="srwp-ed-field">
              <span>Nombre de Capa</span>
              <input
                type="text"
                value={layer.name}
                onChange={(e) => updateLayer(layer.id, { name: e.target.value })}
              />
            </label>

            {(layer.type === 'text' || layer.type === 'button') && (
              <label className="srwp-ed-field">
                <span>Contenido</span>
                <textarea
                  rows={3}
                  value={layer.content}
                  onChange={(e) => updateLayer(layer.id, { content: e.target.value })}
                />
              </label>
            )}

            {layer.type === 'button' && (
              <label className="srwp-ed-field">
                <span>Enlace (URL)</span>
                <input
                  type="url"
                  value={layer.href ?? ''}
                  onChange={(e) => updateLayer(layer.id, { href: e.target.value })}
                />
              </label>
            )}

            {(layer.type === 'image' || layer.type === 'video') && (
              <div className="srwp-ed-field">
                <span>URL Multimedia</span>
                <input
                  type="url"
                  value={layer.src ?? ''}
                  onChange={(e) => updateLayer(layer.id, { src: e.target.value })}
                />
                <button
                  type="button"
                  className="srwp-ed-btn srwp-ed-btn-secondary"
                  onClick={() => openWpMediaPicker((url) => updateLayer(layer.id, { src: url }))}
                >
                  Elegir desde Medios WP
                </button>
              </div>
            )}

            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>X ({breakpoint})</span>
                <input
                  type="number"
                  value={rect.x}
                  onChange={(e) => updateLayerRect(layer.id, { x: Number(e.target.value) })}
                />
              </label>
              <label className="srwp-ed-field">
                <span>Y ({breakpoint})</span>
                <input
                  type="number"
                  value={rect.y}
                  onChange={(e) => updateLayerRect(layer.id, { y: Number(e.target.value) })}
                />
              </label>
              <label className="srwp-ed-field">
                <span>Ancho (px)</span>
                <input
                  type="number"
                  min={20}
                  value={rect.w}
                  onChange={(e) => updateLayerRect(layer.id, { w: Number(e.target.value) })}
                />
              </label>
              <label className="srwp-ed-field">
                <span>Alto (px)</span>
                <input
                  type="number"
                  min={20}
                  value={rect.h}
                  onChange={(e) => updateLayerRect(layer.id, { h: Number(e.target.value) })}
                />
              </label>
            </div>
          </div>
        )}

        {tab === 'style' && layer && (
          <div className="srwp-ed-form-stack">
            <label className="srwp-ed-field">
              <span>Tamaño de Fuente (ej: 42px)</span>
              <input
                type="text"
                value={layer.styles.fontSize ?? ''}
                onChange={(e) => updateLayerStyle(layer.id, 'fontSize', e.target.value)}
              />
            </label>
            <label className="srwp-ed-field">
              <span>Peso de Fuente</span>
              <select
                value={layer.styles.fontWeight ?? '600'}
                onChange={(e) => updateLayerStyle(layer.id, 'fontWeight', e.target.value)}
              >
                <option value="400">Regular (400)</option>
                <option value="500">Medium (500)</option>
                <option value="600">SemiBold (600)</option>
                <option value="700">Bold (700)</option>
                <option value="800">ExtraBold (800)</option>
              </select>
            </label>
            <label className="srwp-ed-field">
              <span>Color de Texto</span>
              <input
                type="text"
                value={layer.styles.color ?? '#ffffff'}
                onChange={(e) => updateLayerStyle(layer.id, 'color', e.target.value)}
              />
            </label>
            <label className="srwp-ed-field">
              <span>Fondo (Color / RGBA)</span>
              <input
                type="text"
                value={layer.styles.background ?? ''}
                onChange={(e) => updateLayerStyle(layer.id, 'background', e.target.value)}
              />
            </label>
            <label className="srwp-ed-field">
              <span>Border Radius</span>
              <input
                type="text"
                value={layer.styles.borderRadius ?? '0px'}
                onChange={(e) => updateLayerStyle(layer.id, 'borderRadius', e.target.value)}
              />
            </label>
            <label className="srwp-ed-field">
              <span>Padding</span>
              <input
                type="text"
                value={layer.styles.padding ?? ''}
                onChange={(e) => updateLayerStyle(layer.id, 'padding', e.target.value)}
              />
            </label>
          </div>
        )}

        {tab === 'animation' && layer && (
          <div className="srwp-ed-form-stack">
            <label className="srwp-ed-field">
              <span>Animación de Entrada</span>
              <select
                value={layer.animations.in.type}
                onChange={(e) =>
                  updateLayer(layer.id, {
                    animations: {
                      ...layer.animations,
                      in: { ...layer.animations.in, type: e.target.value },
                    },
                  })
                }
              >
                <option value="fadeIn">Fade In</option>
                <option value="fadeUp">Fade Up</option>
                <option value="fadeDown">Fade Down</option>
                <option value="slideLeft">Slide Left</option>
                <option value="slideRight">Slide Right</option>
                <option value="zoomIn">Zoom In</option>
                <option value="blurIn">Blur In</option>
              </select>
            </label>

            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Retardo Entrada (ms)</span>
                <input
                  type="number"
                  min={0}
                  step={50}
                  value={layer.animations.in.delay}
                  onChange={(e) =>
                    updateLayer(layer.id, {
                      animations: {
                        ...layer.animations,
                        in: { ...layer.animations.in, delay: Number(e.target.value) || 0 },
                      },
                    })
                  }
                />
              </label>
              <label className="srwp-ed-field">
                <span>Duración Entrada (ms)</span>
                <input
                  type="number"
                  min={100}
                  step={50}
                  value={layer.animations.in.duration}
                  onChange={(e) =>
                    updateLayer(layer.id, {
                      animations: {
                        ...layer.animations,
                        in: { ...layer.animations.in, duration: Number(e.target.value) || 600 },
                      },
                    })
                  }
                />
              </label>
            </div>

            <label className="srwp-ed-field">
              <span>Animación de Salida</span>
              <select
                value={layer.animations.out.type}
                onChange={(e) =>
                  updateLayer(layer.id, {
                    animations: {
                      ...layer.animations,
                      out: { ...layer.animations.out, type: e.target.value },
                    },
                  })
                }
              >
                <option value="fadeOut">Fade Out</option>
                <option value="fadeDownOut">Fade Down Out</option>
                <option value="zoomOut">Zoom Out</option>
              </select>
            </label>

            <label className="srwp-ed-field">
              <span>Animación en Bucle (Loop)</span>
              <select
                value={layer.animations.loop.type}
                onChange={(e) =>
                  updateLayer(layer.id, {
                    animations: {
                      ...layer.animations,
                      loop: { ...layer.animations.loop, type: e.target.value },
                    },
                  })
                }
              >
                <option value="none">Ninguno</option>
                <option value="float">Flotar suave (Float)</option>
                <option value="pulse">Pulso (Pulse)</option>
                <option value="swing">Oscilar (Swing)</option>
              </select>
            </label>
          </div>
        )}
      </div>
    </aside>
  );
};
