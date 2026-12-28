import type { EditorBootConfig, Slider } from '../types/slider';

/**
 * Cliente HTTP tipado para la REST API de SlideRevWP (`sliderevwp/v1`).
 * Adjunta automáticamente el header `X-WP-Nonce` requerido por WordPress.
 */
export function getBootConfig(): EditorBootConfig {
  if (window.srwpEditorConfig) {
    return window.srwpEditorConfig;
  }

  const root = document.getElementById('srwp-visual-editor-root');
  return {
    sliderId: Number(root?.dataset.sliderId ?? 0),
    restUrl: root?.dataset.restUrl ?? '/wp-json/sliderevwp/v1',
    restNonce: root?.dataset.restNonce ?? '',
    dashboardUrl: '/wp-admin/admin.php?page=sliderevwp',
    version: '1.0.0',
  };
}

async function request<T>(endpoint: string, init: RequestInit = {}): Promise<T> {
  const { restUrl, restNonce } = getBootConfig();
  const url = `${restUrl.replace(/\/$/, '')}${endpoint}`;

  const response = await fetch(url, {
    ...init,
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-WP-Nonce': restNonce,
      ...(init.headers ?? {}),
    },
  });

  if (!response.ok) {
    let message = `Error HTTP ${response.status}`;
    try {
      const errorData = (await response.json()) as { message?: string };
      if (errorData.message) {
        message = errorData.message;
      }
    } catch {
      // Mantener mensaje por defecto si la respuesta no es JSON.
    }
    throw new Error(message);
  }

  return (await response.json()) as T;
}

export const sliderApi = {
  listSliders: () => request<{ sliders: Slider[]; total: number }>('/sliders'),

  getSlider: (id: number) => request<Slider>(`/sliders/${id}`),

  saveSliderBundle: (slider: Slider) =>
    request<{ saved: boolean; slider: Slider }>(`/sliders/${slider.id}/save-all`, {
      method: 'POST',
      body: JSON.stringify({
        title: slider.title,
        alias: slider.alias,
        status: slider.status,
        params: slider.params,
        settings: slider.settings,
        slides: slider.slides,
      }),
    }),
};
