import React, { useMemo, useState } from 'react';
import { LUCIDE_ICON_CATALOG } from '../data/lucideIcons';
import { MOTION_PRESETS, SCENE_TEMPLATES } from '../data/presets';
import { useEditorStore } from '../store/useEditorStore';
import type { LayoutMode, LayerActionType, ModuleType } from '../types/slider';

type InspectorTab = 'module' | 'layer' | 'style' | 'animation' | 'slide';

/**
 * Panel derecho PRO de propiedades:
 * - Módulo: Opciones generales (Auto / Full-Width / Full-Screen, Offset Containers, Autoplay, Parallax, Navegación, Custom CSS)
 * - Capa: Contenido, Botones con URL/Target/Acciones/Íconos SVG, Posición responsive y Parallax Depth
 * - Estilo: Tipografía, colores, sombra y Estados Hover personalizables
 * - Animación: Plantillas de Movimiento (1 clic), Cascada automática, Entrada/Salida/Loop
 * - Fondo: Color/Gradiente/Imagen/Video, Ken Burns y Plantillas de Escena PRO
 */
export const PropertiesPanel: React.FC = () => {
  const [tab, setTab] = useState<InspectorTab>('module');
  const [iconQuery, setIconQuery] = useState('');

  const filteredIcons = useMemo(() => {
    const q = iconQuery.trim().toLowerCase();
    if (!q) return LUCIDE_ICON_CATALOG;
    return LUCIDE_ICON_CATALOG.filter(
      (ic) =>
        ic.id.includes(q) ||
        ic.label.toLowerCase().includes(q) ||
        ic.tags.toLowerCase().includes(q)
    );
  }, [iconQuery]);

  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const updateSliderParams = useEditorStore((s) => s.updateSliderParams);
  const updateSliderSettings = useEditorStore((s) => s.updateSliderSettings);
  const updateLayer = useEditorStore((s) => s.updateLayer);
  const updateLayerRect = useEditorStore((s) => s.updateLayerRect);
  const updateLayerStyle = useEditorStore((s) => s.updateLayerStyle);
  const updateActiveSlideParams = useEditorStore((s) => s.updateActiveSlideParams);
  const applyMotionPreset = useEditorStore((s) => s.applyMotionPreset);
  const applyStaggerCascade = useEditorStore((s) => s.applyStaggerCascade);
  const applySceneTemplate = useEditorStore((s) => s.applySceneTemplate);

  if (!slider) return null;
  const activeSlide = slider.slides.find((s) => s.id === activeSlideId) ?? null;
  const layer = activeSlide?.layers.find((l) => l.id === selectedLayerId) ?? null;
  const rect = layer ? (layer.position[breakpoint] ?? layer.position.desktop) : null;

  const sizing = slider.params.sizing ?? {
    minHeight: 0,
    maxHeight: 0,
    fullScreenOffset: '',
    offsetContainers: '',
    respectRatio: true,
    overflowHidden: true,
  };

  const parallax = slider.params.parallax ?? {
    enabled: false,
    type: 'mouse' as const,
    intensity: 24,
    tilt3d: false,
  };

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
      <div className="srwp-ed-inspector-tabs srwp-ed-tabs-5">
        <button type="button" className={tab === 'module' ? 'is-active' : ''} onClick={() => setTab('module')}>
          Módulo
        </button>
        <button type="button" className={tab === 'layer' ? 'is-active' : ''} onClick={() => setTab('layer')}>
          Capa
        </button>
        <button type="button" className={tab === 'style' ? 'is-active' : ''} onClick={() => setTab('style')}>
          Estilo
        </button>
        <button type="button" className={tab === 'animation' ? 'is-active' : ''} onClick={() => setTab('animation')}>
          Motion
        </button>
        <button type="button" className={tab === 'slide' ? 'is-active' : ''} onClick={() => setTab('slide')}>
          Fondo
        </button>
      </div>

      <div className="srwp-ed-inspector-body">
        {/* ==================== PESTAÑA MÓDULO GENERAL ==================== */}
        {tab === 'module' && (
          <div className="srwp-ed-form-stack">
            <div className="srwp-ed-group-title">Tamaño y Diseño del Módulo</div>

            <label className="srwp-ed-field">
              <span>Modo de Tamaño</span>
              <select
                value={slider.params.layout}
                onChange={(e) => updateSliderParams({ layout: e.target.value as LayoutMode })}
              >
                <option value="auto">Auto (Contenedor centrado)</option>
                <option value="fullwidth">Full-Width (Ancho completo 100vw)</option>
                <option value="fullscreen">Full-Screen (Pantalla completa 100vh)</option>
              </select>
            </label>

            <label className="srwp-ed-field">
              <span>Tipo de Módulo</span>
              <select
                value={slider.params.type}
                onChange={(e) => updateSliderParams({ type: e.target.value as ModuleType })}
              >
                <option value="hero">Hero Scene (Escena Hero)</option>
                <option value="standard">Slider Estándar</option>
                <option value="carousel">Carrusel Dinámico</option>
              </select>
            </label>

            {slider.params.layout === 'fullscreen' && (
              <>
                <label className="srwp-ed-field">
                  <span>Contenedores Offset (Header del tema)</span>
                  <input
                    type="text"
                    placeholder="#masthead, .site-header"
                    value={sizing.offsetContainers}
                    onChange={(e) =>
                      updateSliderParams({ sizing: { ...sizing, offsetContainers: e.target.value } })
                    }
                  />
                </label>
                <label className="srwp-ed-field">
                  <span>Offset adicional (px o %)</span>
                  <input
                    type="text"
                    placeholder="Ej: 60px o 10%"
                    value={sizing.fullScreenOffset}
                    onChange={(e) =>
                      updateSliderParams({ sizing: { ...sizing, fullScreenOffset: e.target.value } })
                    }
                  />
                </label>
              </>
            )}

            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Altura Mín (px)</span>
                <input
                  type="number"
                  min={0}
                  value={sizing.minHeight}
                  onChange={(e) =>
                    updateSliderParams({ sizing: { ...sizing, minHeight: Number(e.target.value) || 0 } })
                  }
                />
              </label>
              <label className="srwp-ed-field">
                <span>Altura Máx (px)</span>
                <input
                  type="number"
                  min={0}
                  value={sizing.maxHeight}
                  onChange={(e) =>
                    updateSliderParams({ sizing: { ...sizing, maxHeight: Number(e.target.value) || 0 } })
                  }
                />
              </label>
            </div>

            <div className="srwp-ed-group-title">Dimensiones ({breakpoint})</div>
            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Ancho Base</span>
                <input
                  type="number"
                  min={280}
                  max={3840}
                  value={slider.params.breakpoints[breakpoint]?.width ?? 1240}
                  onChange={(e) =>
                    updateSliderParams({
                      breakpoints: {
                        ...slider.params.breakpoints,
                        [breakpoint]: {
                          ...slider.params.breakpoints[breakpoint],
                          width: Number(e.target.value) || 1240,
                        },
                      },
                    })
                  }
                />
              </label>
              <label className="srwp-ed-field">
                <span>Alto Base</span>
                <input
                  type="number"
                  min={160}
                  max={2160}
                  value={slider.params.breakpoints[breakpoint]?.height ?? 640}
                  onChange={(e) =>
                    updateSliderParams({
                      breakpoints: {
                        ...slider.params.breakpoints,
                        [breakpoint]: {
                          ...slider.params.breakpoints[breakpoint],
                          height: Number(e.target.value) || 640,
                        },
                      },
                    })
                  }
                />
              </label>
            </div>

            <div className="srwp-ed-group-title">Reproducción y Navegación</div>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.params.autoplay}
                onChange={(e) => updateSliderParams({ autoplay: e.target.checked })}
              />
              <span>Reproducción automática (Autoplay)</span>
            </label>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.params.loop}
                onChange={(e) => updateSliderParams({ loop: e.target.checked })}
              />
              <span>Bucle infinito (Loop)</span>
            </label>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.settings.pauseOnHover}
                onChange={(e) => updateSliderSettings({ pauseOnHover: e.target.checked })}
              />
              <span>Pausar al pasar el mouse</span>
            </label>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.params.navigation.arrows}
                onChange={(e) =>
                  updateSliderParams({
                    navigation: { ...slider.params.navigation, arrows: e.target.checked },
                  })
                }
              />
              <span>Mostrar flechas de navegación</span>
            </label>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.params.navigation.bullets}
                onChange={(e) =>
                  updateSliderParams({
                    navigation: { ...slider.params.navigation, bullets: e.target.checked },
                  })
                }
              />
              <span>Mostrar indicadores (bullets)</span>
            </label>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={slider.params.navigation.progressBar}
                onChange={(e) =>
                  updateSliderParams({
                    navigation: { ...slider.params.navigation, progressBar: e.target.checked },
                  })
                }
              />
              <span>Mostrar barra de progreso</span>
            </label>

            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Estilo Flechas</span>
                <select
                  value={slider.params.navigation.arrowsStyle ?? 'glass'}
                  onChange={(e) =>
                    updateSliderParams({
                      navigation: {
                        ...slider.params.navigation,
                        arrowsStyle: e.target.value as 'glass' | 'minimal' | 'solid' | 'neon',
                      },
                    })
                  }
                >
                  <option value="glass">Glass</option>
                  <option value="minimal">Minimal</option>
                  <option value="solid">Sólido</option>
                  <option value="neon">Neón</option>
                </select>
              </label>
              <label className="srwp-ed-field">
                <span>Delay Global (ms)</span>
                <input
                  type="number"
                  min={1500}
                  step={500}
                  value={slider.params.delay}
                  onChange={(e) => updateSliderParams({ delay: Number(e.target.value) || 6000 })}
                />
              </label>
            </div>

            <div className="srwp-ed-group-title">Parallax Interactivo 3D</div>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={parallax.enabled}
                onChange={(e) =>
                  updateSliderParams({ parallax: { ...parallax, enabled: e.target.checked } })
                }
              />
              <span>Activar Parallax por Mouse / Scroll</span>
            </label>
            {parallax.enabled && (
              <>
                <label className="srwp-ed-field">
                  <span>Intensidad ({parallax.intensity}px)</span>
                  <input
                    type="range"
                    min={5}
                    max={60}
                    value={parallax.intensity}
                    onChange={(e) =>
                      updateSliderParams({
                        parallax: { ...parallax, intensity: Number(e.target.value) },
                      })
                    }
                  />
                </label>
                <label className="srwp-ed-checkbox">
                  <input
                    type="checkbox"
                    checked={parallax.tilt3d}
                    onChange={(e) =>
                      updateSliderParams({ parallax: { ...parallax, tilt3d: e.target.checked } })
                    }
                  />
                  <span>Inclinación 3D del escenario (3D Tilt)</span>
                </label>
              </>
            )}

            <label className="srwp-ed-field">
              <span>CSS Personalizado del Módulo</span>
              <textarea
                rows={3}
                placeholder=".srwp-slider { ... }"
                value={slider.settings.customCss}
                onChange={(e) => updateSliderSettings({ customCss: e.target.value })}
              />
            </label>
          </div>
        )}

        {/* ==================== PESTAÑA FONDO + KEN BURNS + PLANTILLAS ==================== */}
        {tab === 'slide' && activeSlide && (
          <div className="srwp-ed-form-stack">
            <div className="srwp-ed-group-title">Plantillas de Escena PRO (1 Clic)</div>
            <div className="srwp-ed-presets-list">
              {SCENE_TEMPLATES.map((tpl) => (
                <button
                  key={tpl.id}
                  type="button"
                  className="srwp-ed-preset-card"
                  onClick={() => applySceneTemplate(tpl.id)}
                >
                  <strong>{tpl.label}</strong>
                  <span>{tpl.badge}</span>
                </button>
              ))}
            </div>

            <div className="srwp-ed-group-title">Fondo de Diapositiva</div>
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

                <label className="srwp-ed-checkbox" style={{ marginTop: 8 }}>
                  <input
                    type="checkbox"
                    checked={Boolean(activeSlide.params.background.kenBurns?.enabled)}
                    onChange={(e) =>
                      updateActiveSlideParams({
                        background: {
                          ...activeSlide.params.background,
                          kenBurns: {
                            scaleStart: 1,
                            scaleEnd: 1.15,
                            panX: 20,
                            panY: -10,
                            duration: 8000,
                            ...(activeSlide.params.background.kenBurns ?? {}),
                            enabled: e.target.checked,
                          },
                        },
                      })
                    }
                  />
                  <span>Efecto Ken Burns (Zoom + Paneo Cinemático)</span>
                </label>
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

        {tab !== 'slide' && tab !== 'module' && !layer && (
          <p className="srwp-ed-empty-hint">
            Selecciona una capa en el lienzo o en el panel izquierdo para editar sus propiedades.
          </p>
        )}

        {/* ==================== PESTAÑA CAPA (BOTONES CON LINKS, ACCIONES E ÍCONOS) ==================== */}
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
                <span>Texto / Etiqueta</span>
                <textarea
                  rows={2}
                  value={layer.content}
                  onChange={(e) => updateLayer(layer.id, { content: e.target.value })}
                />
              </label>
            )}

            {/* Controles PRO para Botones (y enlaces interactivos) */}
            {layer.type === 'button' && (
              <>
                <div className="srwp-ed-group-title">Enlace y Acción del Botón</div>
                <label className="srwp-ed-field">
                  <span>Acción al hacer clic</span>
                  <select
                    value={layer.action?.type ?? 'link'}
                    onChange={(e) =>
                      updateLayer(layer.id, {
                        action: {
                          ...(layer.action ?? { type: 'link' }),
                          type: e.target.value as LayerActionType,
                        },
                      })
                    }
                  >
                    <option value="link">Abrir Enlace (URL)</option>
                    <option value="nextSlide">Ir a Siguiente Diapositiva</option>
                    <option value="prevSlide">Ir a Diapositiva Anterior</option>
                    <option value="gotoSlide">Ir a Diapositiva Específica</option>
                    <option value="scrollBelow">Desplazar debajo del Slider</option>
                  </select>
                </label>

                {(layer.action?.type ?? 'link') === 'link' && (
                  <>
                    <label className="srwp-ed-field">
                      <span>URL de Destino</span>
                      <input
                        type="url"
                        placeholder="https://tusitio.com/contacto"
                        value={layer.href ?? ''}
                        onChange={(e) => updateLayer(layer.id, { href: e.target.value })}
                      />
                    </label>
                    <label className="srwp-ed-field">
                      <span>Abrir en</span>
                      <select
                        value={layer.target ?? '_self'}
                        onChange={(e) =>
                          updateLayer(layer.id, { target: e.target.value as '_self' | '_blank' })
                        }
                      >
                        <option value="_self">Misma pestaña (_self)</option>
                        <option value="_blank">Nueva pestaña (_blank)</option>
                      </select>
                    </label>
                  </>
                )}

                {layer.action?.type === 'gotoSlide' && (
                  <label className="srwp-ed-field">
                    <span>Número de Diapositiva (1, 2, 3...)</span>
                    <input
                      type="number"
                      min={1}
                      value={(layer.action.slideTarget ?? 0) + 1}
                      onChange={(e) =>
                        updateLayer(layer.id, {
                          action: {
                            type: 'gotoSlide',
                            slideTarget: Math.max(0, (Number(e.target.value) || 1) - 1),
                          },
                        })
                      }
                    />
                  </label>
                )}

                <div className="srwp-ed-group-title">Íconos Open Source (Lucide — {LUCIDE_ICON_CATALOG.length - 1})</div>
                <input
                  type="search"
                  className="srwp-ed-icon-search"
                  placeholder="Buscar ícono (ej: flecha, tienda, play, whatsapp...)"
                  value={iconQuery}
                  onChange={(e) => setIconQuery(e.target.value)}
                />
                <div className="srwp-ed-icon-grid">
                  {filteredIcons.map((ic) => {
                    const selected = (layer.icon?.name ?? 'none') === ic.id;
                    const IconComp = ic.component;
                    return (
                      <button
                        key={ic.id}
                        type="button"
                        title={ic.label}
                        className={`srwp-ed-icon-cell ${selected ? 'is-selected' : ''}`}
                        onClick={() =>
                          updateLayer(layer.id, {
                            icon: {
                              position: layer.icon?.position ?? 'right',
                              size: layer.icon?.size ?? 18,
                              gap: layer.icon?.gap ?? 8,
                              name: ic.id,
                            },
                          })
                        }
                      >
                        {IconComp ? <IconComp size={16} strokeWidth={2} /> : <span style={{ fontSize: 11 }}>∅</span>}
                      </button>
                    );
                  })}
                </div>

                {layer.icon?.name && layer.icon.name !== 'none' && (
                  <div className="srwp-ed-field-grid">
                    <label className="srwp-ed-field">
                      <span>Posición Ícono</span>
                      <select
                        value={layer.icon.position}
                        onChange={(e) =>
                          updateLayer(layer.id, {
                            icon: {
                              ...layer.icon!,
                              position: e.target.value as 'left' | 'right' | 'only',
                            },
                          })
                        }
                      >
                        <option value="left">Izquierda</option>
                        <option value="right">Derecha</option>
                        <option value="only">Solo ícono</option>
                      </select>
                    </label>
                    <label className="srwp-ed-field">
                      <span>Tamaño (px)</span>
                      <input
                        type="number"
                        min={12}
                        max={48}
                        value={layer.icon.size}
                        onChange={(e) =>
                          updateLayer(layer.id, {
                            icon: { ...layer.icon!, size: Number(e.target.value) || 18 },
                          })
                        }
                      />
                    </label>
                  </div>
                )}
              </>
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

            <div className="srwp-ed-group-title">Posición ({breakpoint}) y Profundidad</div>
            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>X</span>
                <input
                  type="number"
                  value={rect.x}
                  onChange={(e) => updateLayerRect(layer.id, { x: Number(e.target.value) })}
                />
              </label>
              <label className="srwp-ed-field">
                <span>Y</span>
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

            <label className="srwp-ed-field">
              <span>Profundidad Parallax Mouse (0–10): {layer.parallaxDepth ?? 0}</span>
              <input
                type="range"
                min={0}
                max={10}
                value={layer.parallaxDepth ?? 0}
                onChange={(e) => updateLayer(layer.id, { parallaxDepth: Number(e.target.value) })}
              />
            </label>
          </div>
        )}

        {/* ==================== PESTAÑA ESTILO + HOVER INTERACTIVO ==================== */}
        {tab === 'style' && layer && (
          <div className="srwp-ed-form-stack">
            <div className="srwp-ed-group-title">Apariencia Normal</div>
            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Fuente (px)</span>
                <input
                  type="text"
                  value={layer.styles.fontSize ?? ''}
                  onChange={(e) => updateLayerStyle(layer.id, 'fontSize', e.target.value)}
                />
              </label>
              <label className="srwp-ed-field">
                <span>Peso</span>
                <select
                  value={layer.styles.fontWeight ?? '600'}
                  onChange={(e) => updateLayerStyle(layer.id, 'fontWeight', e.target.value)}
                >
                  <option value="400">400</option>
                  <option value="500">500</option>
                  <option value="600">600</option>
                  <option value="700">700</option>
                  <option value="800">800</option>
                </select>
              </label>
            </div>
            <label className="srwp-ed-field">
              <span>Color de Texto</span>
              <input
                type="text"
                value={layer.styles.color ?? '#ffffff'}
                onChange={(e) => updateLayerStyle(layer.id, 'color', e.target.value)}
              />
            </label>
            <label className="srwp-ed-field">
              <span>Fondo (Color / RGBA / Gradient)</span>
              <input
                type="text"
                value={layer.styles.background ?? ''}
                onChange={(e) => updateLayerStyle(layer.id, 'background', e.target.value)}
              />
            </label>
            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Radius</span>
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

            <div className="srwp-ed-group-title">Interacción Hover Personalizable</div>
            <label className="srwp-ed-checkbox">
              <input
                type="checkbox"
                checked={Boolean(layer.hover?.enabled)}
                onChange={(e) =>
                  updateLayer(layer.id, {
                    hover: {
                      scale: 1.04,
                      translateY: -2,
                      ...(layer.hover ?? {}),
                      enabled: e.target.checked,
                    },
                  })
                }
              />
              <span>Activar estado Hover avanzado</span>
            </label>

            {layer.hover?.enabled && (
              <>
                <div className="srwp-ed-field-grid">
                  <label className="srwp-ed-field">
                    <span>Fondo Hover</span>
                    <input
                      type="text"
                      placeholder="#0ea5e9"
                      value={layer.hover.background ?? ''}
                      onChange={(e) =>
                        updateLayer(layer.id, {
                          hover: { ...layer.hover!, background: e.target.value },
                        })
                      }
                    />
                  </label>
                  <label className="srwp-ed-field">
                    <span>Color Hover</span>
                    <input
                      type="text"
                      placeholder="#ffffff"
                      value={layer.hover.color ?? ''}
                      onChange={(e) =>
                        updateLayer(layer.id, {
                          hover: { ...layer.hover!, color: e.target.value },
                        })
                      }
                    />
                  </label>
                </div>
                <div className="srwp-ed-field-grid">
                  <label className="srwp-ed-field">
                    <span>Escala Hover</span>
                    <input
                      type="number"
                      step={0.02}
                      min={0.8}
                      max={1.3}
                      value={layer.hover.scale ?? 1.04}
                      onChange={(e) =>
                        updateLayer(layer.id, {
                          hover: { ...layer.hover!, scale: Number(e.target.value) || 1 },
                        })
                      }
                    />
                  </label>
                  <label className="srwp-ed-field">
                    <span>Elevación Y (px)</span>
                    <input
                      type="number"
                      min={-20}
                      max={20}
                      value={layer.hover.translateY ?? -2}
                      onChange={(e) =>
                        updateLayer(layer.id, {
                          hover: { ...layer.hover!, translateY: Number(e.target.value) || 0 },
                        })
                      }
                    />
                  </label>
                </div>
                <label className="srwp-ed-field">
                  <span>Sombra Hover (box-shadow)</span>
                  <input
                    type="text"
                    placeholder="0 12px 28px rgba(56,189,248,0.4)"
                    value={layer.hover.shadow ?? ''}
                    onChange={(e) =>
                      updateLayer(layer.id, {
                        hover: { ...layer.hover!, shadow: e.target.value },
                      })
                    }
                  />
                </label>
              </>
            )}
          </div>
        )}

        {/* ==================== PESTAÑA MOTION / PLANTILLAS DE MOVIMIENTO ==================== */}
        {tab === 'animation' && layer && (
          <div className="srwp-ed-form-stack">
            <div className="srwp-ed-group-title">Plantillas de Movimiento (1 Clic)</div>
            <div className="srwp-ed-presets-list">
              {MOTION_PRESETS.map((preset) => (
                <button
                  key={preset.id}
                  type="button"
                  className="srwp-ed-preset-card"
                  onClick={() => applyMotionPreset(layer.id, preset.id)}
                >
                  <strong>{preset.label}</strong>
                  <span>{preset.description}</span>
                </button>
              ))}
            </div>

            <button
              type="button"
              className="srwp-ed-btn srwp-ed-btn-secondary"
              onClick={applyStaggerCascade}
            >
              ⚡ Aplicar Cascada Automática a todas las capas
            </button>

            <div className="srwp-ed-group-title">Ajuste Fino de Entrada / Salida / Loop</div>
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
                <option value="blurIn">Blur In Cinemático</option>
                <option value="clipReveal">Clip Reveal Editorial</option>
                <option value="flip3d">3D Flip Perspective</option>
                <option value="skewSlide">Skew Kinetic Slide</option>
                <option value="elasticPop">Elastic Pop</option>
              </select>
            </label>

            <div className="srwp-ed-field-grid">
              <label className="srwp-ed-field">
                <span>Retardo (ms)</span>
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
                <span>Duración (ms)</span>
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
                <option value="glow">Brillo Neón (Glow)</option>
              </select>
            </label>
          </div>
        )}
      </div>
    </aside>
  );
};
