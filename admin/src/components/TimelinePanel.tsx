import React, { useEffect } from 'react';
import { useEditorStore } from '../store/useEditorStore';

/**
 * Línea de tiempo por keyframes (Timeline) para controlar el retardo y
 * duración de entrada/salida de cada capa en milisegundos.
 */
export const TimelinePanel: React.FC = () => {
  const slider = useEditorStore((s) => s.slider);
  const activeSlideId = useEditorStore((s) => s.activeSlideId);
  const selectedLayerId = useEditorStore((s) => s.selectedLayerId);
  const playheadMs = useEditorStore((s) => s.playheadMs);
  const isPlaying = useEditorStore((s) => s.isPlaying);
  const setPlayheadMs = useEditorStore((s) => s.setPlayheadMs);
  const togglePlay = useEditorStore((s) => s.togglePlay);
  const stopPlayback = useEditorStore((s) => s.stopPlayback);
  const selectLayer = useEditorStore((s) => s.selectLayer);

  const activeSlide = slider?.slides.find((s) => s.id === activeSlideId) ?? null;
  const totalDuration = activeSlide?.params.duration ?? 6000;

  useEffect(() => {
    if (!isPlaying) return;
    let rafId = 0;
    let lastTime = performance.now();

    const tick = (now: number) => {
      const delta = now - lastTime;
      lastTime = now;
      const nextMs = useEditorStore.getState().playheadMs + delta;
      if (nextMs >= totalDuration) {
        setPlayheadMs(0);
      } else {
        setPlayheadMs(Math.round(nextMs));
      }
      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(rafId);
  }, [isPlaying, totalDuration, setPlayheadMs]);

  if (!activeSlide) return null;

  const playheadPct = Math.min(100, (playheadMs / totalDuration) * 100);

  return (
    <section className="srwp-ed-timeline">
      <div className="srwp-ed-timeline-controls">
        <button type="button" className="srwp-ed-btn-mini" onClick={togglePlay}>
          {isPlaying ? '⏸ Pausa' : '▶ Play'}
        </button>
        <button type="button" className="srwp-ed-btn-mini" onClick={stopPlayback}>
          ■ Reset
        </button>
        <span className="srwp-ed-timecode">
          {(playheadMs / 1000).toFixed(2)}s / {(totalDuration / 1000).toFixed(2)}s
        </span>
        <input
          type="range"
          min={0}
          max={totalDuration}
          step={50}
          value={playheadMs}
          onChange={(e) => setPlayheadMs(Number(e.target.value))}
          className="srwp-ed-scrubber"
          aria-label="Línea de tiempo"
        />
      </div>

      <div className="srwp-ed-timeline-tracks">
        <div className="srwp-ed-playhead-line" style={{ left: `calc(180px + (100% - 180px) * ${playheadPct / 100})` }} />
        {activeSlide.layers.map((layer) => {
          const delayPct = Math.min(95, (layer.animations.in.delay / totalDuration) * 100);
          const durPct = Math.max(4, Math.min(100 - delayPct, (layer.animations.in.duration / totalDuration) * 100));

          return (
            <div
              key={layer.id}
              className={`srwp-ed-track-row ${layer.id === selectedLayerId ? 'is-selected' : ''}`}
              onClick={() => selectLayer(layer.id)}
            >
              <div className="srwp-ed-track-label">{layer.name}</div>
              <div className="srwp-ed-track-lane">
                <div
                  className="srwp-ed-keyframe-bar"
                  style={{ left: `${delayPct}%`, width: `${durPct}%` }}
                  title={`Entrada: ${layer.animations.in.type} (${layer.animations.in.delay}ms → ${layer.animations.in.delay + layer.animations.in.duration}ms)`}
                >
                  <span>{layer.animations.in.type}</span>
                </div>
              </div>
            </div>
          );
        })}
      </div>
    </section>
  );
};
