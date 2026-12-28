import React, { useEffect } from 'react';
import { getBootConfig } from './api/client';
import { CanvasStage } from './components/CanvasStage';
import { LayersPanel } from './components/LayersPanel';
import { PropertiesPanel } from './components/PropertiesPanel';
import { TimelinePanel } from './components/TimelinePanel';
import { TopBar } from './components/TopBar';
import { useEditorStore } from './store/useEditorStore';

/**
 * Componente raíz del Editor Visual SPA de SlideRevWP.
 */
export const App: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const isLoading = useEditorStore((s) => s.isLoading);
  const toast = useEditorStore((s) => s.toast);
  const loadSlider = useEditorStore((s) => s.loadSlider);
  const clearToast = useEditorStore((s) => s.clearToast);

  useEffect(() => {
    const { sliderId } = getBootConfig();
    void loadSlider(sliderId);
  }, [loadSlider]);

  useEffect(() => {
    if (!toast) return;
    const timer = window.setTimeout(clearToast, 3500);
    return () => window.clearTimeout(timer);
  }, [toast, clearToast]);

  if (isLoading) {
    return (
      <div className="srwp-ed-shell" style={{ alignItems: 'center', justifyContent: 'center' }}>
        <p>Cargando Editor Visual de SlideRevWP...</p>
      </div>
    );
  }

  if (!slider) {
    return (
      <div className="srwp-ed-shell" style={{ alignItems: 'center', justifyContent: 'center', gap: 12 }}>
        <p>No se encontró ningún slider para editar. Crea uno desde el Dashboard.</p>
        <a href={getBootConfig().dashboardUrl} className="srwp-ed-btn srwp-ed-btn-primary">
          Volver al Dashboard
        </a>
      </div>
    );
  }

  return (
    <div className="srwp-ed-shell">
      <TopBar />
      <div className="srwp-ed-workspace">
        <LayersPanel />
        <CanvasStage />
        <PropertiesPanel />
      </div>
      <TimelinePanel />
      {toast && <div className={`srwp-ed-toast is-${toast.type}`}>{toast.message}</div>}
    </div>
  );
};
