import React from 'react';
import { getBootConfig } from '../api/client';
import { useEditorStore } from '../store/useEditorStore';
import type { Breakpoint, LayoutMode } from '../types/slider';

const BREAKPOINTS: { id: Breakpoint; label: string }[] = [
  { id: 'desktop', label: 'Desktop' },
  { id: 'laptop', label: 'Laptop' },
  { id: 'tablet', label: 'Tablet' },
  { id: 'mobile', label: 'Mobile' },
];

const LAYOUT_MODES: { id: LayoutMode; label: string }[] = [
  { id: 'auto', label: 'Auto' },
  { id: 'fullwidth', label: 'Full-Width' },
  { id: 'fullscreen', label: 'Full-Screen' },
];

/**
 * Barra superior PRO del Editor Visual:
 * Metadatos, selector rápido de tamaño (Auto / Full-Width / Full-Screen),
 * breakpoints responsive, Undo/Redo, Export JSON y Guardado.
 */
export const TopBar: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const isSaving = useEditorStore((s) => s.isSaving);
  const isDirty = useEditorStore((s) => s.isDirty);
  const canUndo = useEditorStore((s) => s.past.length > 0);
  const canRedo = useEditorStore((s) => s.future.length > 0);
  const setBreakpoint = useEditorStore((s) => s.setBreakpoint);
  const togglePlay = useEditorStore((s) => s.togglePlay);
  const saveAll = useEditorStore((s) => s.saveAll);
  const undo = useEditorStore((s) => s.undo);
  const redo = useEditorStore((s) => s.redo);
  const exportSliderJson = useEditorStore((s) => s.exportSliderJson);
  const updateSliderMeta = useEditorStore((s) => s.updateSliderMeta);
  const updateSliderParams = useEditorStore((s) => s.updateSliderParams);

  if (!slider) return null;

  const { dashboardUrl } = getBootConfig();
  const dims = slider.params.breakpoints[breakpoint] ?? slider.params.breakpoints.desktop;

  return (
    <header className="srwp-ed-topbar">
      <div className="srwp-ed-topbar-left">
        <a href={dashboardUrl} className="srwp-ed-btn srwp-ed-btn-ghost">
          ← Dashboard
        </a>
        <input
          type="text"
          className="srwp-ed-title-input"
          value={slider.title}
          onChange={(e) => updateSliderMeta({ title: e.target.value })}
          aria-label="Título del slider"
        />
        <div className="srwp-ed-segmented" title="Tamaño del módulo (Auto / Full-Width / Full-Screen)">
          {LAYOUT_MODES.map((mode) => (
            <button
              key={mode.id}
              type="button"
              className={`srwp-ed-seg-btn ${slider.params.layout === mode.id ? 'is-active' : ''}`}
              onClick={() => updateSliderParams({ layout: mode.id })}
            >
              {mode.label}
            </button>
          ))}
        </div>
      </div>

      <div className="srwp-ed-breakpoints" role="tablist" aria-label="Vista previa responsive">
        {BREAKPOINTS.map((bp) => (
          <button
            key={bp.id}
            type="button"
            role="tab"
            aria-selected={breakpoint === bp.id}
            className={`srwp-ed-bp-btn ${breakpoint === bp.id ? 'is-active' : ''}`}
            onClick={() => setBreakpoint(bp.id)}
          >
            {bp.label}
          </button>
        ))}
        <span className="srwp-ed-dims">
          {dims.width}×{dims.height}
        </span>
      </div>

      <div className="srwp-ed-topbar-right">
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          disabled={!canUndo}
          onClick={undo}
          title="Deshacer (Ctrl+Z)"
        >
          ↶
        </button>
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          disabled={!canRedo}
          onClick={redo}
          title="Rehacer (Ctrl+Y)"
        >
          ↷
        </button>
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          onClick={exportSliderJson}
          title="Exportar slider a JSON"
        >
          ↓ JSON
        </button>
        <button type="button" className="srwp-ed-btn srwp-ed-btn-secondary" onClick={togglePlay}>
          {isPlaying ? '■ Stop' : '▶ Play'}
        </button>
        <button
          type="button"
          className={`srwp-ed-btn srwp-ed-btn-primary ${isDirty ? 'has-changes' : ''}`}
          disabled={isSaving}
          onClick={() => void saveAll()}
        >
          {isSaving ? 'Guardando...' : isDirty ? 'Guardar ●' : 'Guardado ✓'}
        </button>
      </div>
    </header>
  );
};
