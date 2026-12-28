import React from 'react';
import {
  ArrowLeft,
  Download,
  Laptop,
  Monitor,
  Play,
  Redo2,
  Save,
  Smartphone,
  Square,
  Tablet,
  Undo2,
  ZoomIn,
  ZoomOut,
} from 'lucide-react';
import { getBootConfig } from '../api/client';
import { useEditorStore } from '../store/useEditorStore';
import type { Breakpoint, LayoutMode } from '../types/slider';

const BREAKPOINTS: { id: Breakpoint; label: string; icon: React.ReactNode }[] = [
  { id: 'desktop', label: 'Desktop', icon: <Monitor size={14} /> },
  { id: 'laptop', label: 'Laptop', icon: <Laptop size={14} /> },
  { id: 'tablet', label: 'Tablet', icon: <Tablet size={14} /> },
  { id: 'mobile', label: 'Mobile', icon: <Smartphone size={14} /> },
];

const LAYOUT_MODES: { id: LayoutMode; label: string }[] = [
  { id: 'auto', label: 'Auto' },
  { id: 'fullwidth', label: 'Full-Width' },
  { id: 'fullscreen', label: 'Full-Screen' },
];

/**
 * Barra superior Light Mode (ancho completo) del Editor Visual:
 * Selector de Layout, Breakpoints, Zoom In/Out, Undo/Redo, Export JSON y Guardado.
 */
export const TopBar: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const zoom = useEditorStore((s) => s.zoom);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const isSaving = useEditorStore((s) => s.isSaving);
  const isDirty = useEditorStore((s) => s.isDirty);
  const canUndo = useEditorStore((s) => s.past.length > 0);
  const canRedo = useEditorStore((s) => s.future.length > 0);
  const setBreakpoint = useEditorStore((s) => s.setBreakpoint);
  const zoomIn = useEditorStore((s) => s.zoomIn);
  const zoomOut = useEditorStore((s) => s.zoomOut);
  const resetZoom = useEditorStore((s) => s.resetZoom);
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
          <ArrowLeft size={14} /> Dashboard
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
            title={bp.label}
            aria-selected={breakpoint === bp.id}
            className={`srwp-ed-bp-btn ${breakpoint === bp.id ? 'is-active' : ''}`}
            onClick={() => setBreakpoint(bp.id)}
          >
            {bp.icon}
            <span>{bp.label}</span>
          </button>
        ))}
        <span className="srwp-ed-dims">
          {dims.width}×{dims.height}
        </span>

        <div className="srwp-ed-zoom-group" title="Zoom del lienzo (también Ctrl + Rueda)">
          <button type="button" className="srwp-ed-zoom-btn" onClick={zoomOut} title="Zoom Out (Ctrl -)">
            <ZoomOut size={14} />
          </button>
          <button type="button" className="srwp-ed-zoom-label" onClick={resetZoom} title="Restablecer a 100%">
            {Math.round(zoom * 100)}%
          </button>
          <button type="button" className="srwp-ed-zoom-btn" onClick={zoomIn} title="Zoom In (Ctrl +)">
            <ZoomIn size={14} />
          </button>
        </div>
      </div>

      <div className="srwp-ed-topbar-right">
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          disabled={!canUndo}
          onClick={undo}
          title="Deshacer (Ctrl+Z)"
        >
          <Undo2 size={14} />
        </button>
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          disabled={!canRedo}
          onClick={redo}
          title="Rehacer (Ctrl+Y)"
        >
          <Redo2 size={14} />
        </button>
        <button
          type="button"
          className="srwp-ed-btn srwp-ed-btn-ghost"
          onClick={exportSliderJson}
          title="Exportar slider a JSON"
        >
          <Download size={14} /> JSON
        </button>
        <button type="button" className="srwp-ed-btn srwp-ed-btn-secondary" onClick={togglePlay}>
          {isPlaying ? <Square size={13} /> : <Play size={13} />}
          {isPlaying ? 'Stop' : 'Play'}
        </button>
        <button
          type="button"
          className={`srwp-ed-btn srwp-ed-btn-primary ${isDirty ? 'has-changes' : ''}`}
          disabled={isSaving}
          onClick={() => void saveAll()}
        >
          <Save size={14} />
          {isSaving ? 'Guardando...' : isDirty ? 'Guardar' : 'Guardado'}
        </button>
      </div>
    </header>
  );
};
