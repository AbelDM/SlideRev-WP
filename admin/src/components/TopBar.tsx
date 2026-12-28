import React from 'react';
import { getBootConfig } from '../api/client';
import { useEditorStore } from '../store/useEditorStore';
import type { Breakpoint } from '../types/slider';

const BREAKPOINTS: { id: Breakpoint; label: string }[] = [
  { id: 'desktop', label: 'Desktop' },
  { id: 'laptop', label: 'Laptop' },
  { id: 'tablet', label: 'Tablet' },
  { id: 'mobile', label: 'Mobile' },
];

/**
 * Barra superior del Editor Visual: metadatos del slider, selector responsive,
 * control de previsualización y botón de guardado en REST API.
 */
export const TopBar: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const breakpoint = useEditorStore((s) => s.breakpoint);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const isSaving = useEditorStore((s) => s.isSaving);
  const isDirty = useEditorStore((s) => s.isDirty);
  const setBreakpoint = useEditorStore((s) => s.setBreakpoint);
  const togglePlay = useEditorStore((s) => s.togglePlay);
  const saveAll = useEditorStore((s) => s.saveAll);
  const updateSliderMeta = useEditorStore((s) => s.updateSliderMeta);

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
        <span className="srwp-ed-alias-pill">[sliderevwp alias=&quot;{slider.alias}&quot;]</span>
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
          {dims.width} × {dims.height}px
        </span>
      </div>

      <div className="srwp-ed-topbar-right">
        <button type="button" className="srwp-ed-btn srwp-ed-btn-secondary" onClick={togglePlay}>
          {isPlaying ? '■ Detener' : '▶ Previsualizar'}
        </button>
        <button
          type="button"
          className={`srwp-ed-btn srwp-ed-btn-primary ${isDirty ? 'has-changes' : ''}`}
          disabled={isSaving}
          onClick={() => void saveAll()}
        >
          {isSaving ? 'Guardando...' : isDirty ? 'Guardar cambios ●' : 'Guardado ✓'}
        </button>
      </div>
    </header>
  );
};
