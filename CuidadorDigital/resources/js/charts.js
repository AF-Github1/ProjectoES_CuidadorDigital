import Chart from 'chart.js/auto';

function resolveCssToken(token, fallback) {
    if (!token) return fallback;
    const value = getComputedStyle(document.documentElement)
        .getPropertyValue(token)
        .trim();
    return value || fallback;
}

function hexToRgba(color, alpha) {
    if (alpha === undefined || alpha === null) return color;
    const hex = color.replace('#', '').trim();
    if (!/^[0-9a-fA-F]{6}$/.test(hex)) return color;
    const r = parseInt(hex.slice(0, 2), 16);
    const g = parseInt(hex.slice(2, 4), 16);
    const b = parseInt(hex.slice(4, 6), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

export function initCharts() {
    const inkColor = resolveCssToken('--color-ink', '#1a1816');
    const mutedColor = resolveCssToken('--color-ink-muted', '#57534e');
    const gridColor = resolveCssToken('--color-accent-200', '#e7e5e4');

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const raw = canvas.getAttribute('data-chart');
        if (!raw) return;

        let config;
        try {
            config = JSON.parse(raw);
        } catch {
            return;
        }

        if (Array.isArray(config?.data?.datasets)) {
            config.data.datasets = config.data.datasets.map((dataset) => {
                const resolved = { ...dataset };

                if (resolved.borderColorToken) {
                    const color = resolveCssToken(resolved.borderColorToken, '#fc9003');
                    resolved.borderColor = color;
                    delete resolved.borderColorToken;
                }

                if (resolved.backgroundColorToken) {
                    const color = resolveCssToken(resolved.backgroundColorToken, '#fc9003');
                    resolved.backgroundColor = resolved.backgroundAlpha !== undefined
                        ? hexToRgba(color, resolved.backgroundAlpha)
                        : color;
                    delete resolved.backgroundColorToken;
                    delete resolved.backgroundAlpha;
                }

                return resolved;
            });
        }

        const options = config.options ?? {};
        options.responsive = options.responsive ?? true;
        options.maintainAspectRatio = options.maintainAspectRatio ?? false;

        options.plugins = options.plugins ?? {};
        options.plugins.legend = {
            labels: {
                color: inkColor,
                font: { family: 'Inter, sans-serif', size: 12 },
            },
            ...(options.plugins.legend ?? {}),
        };

        if (options.scales) {
            Object.keys(options.scales).forEach((axisKey) => {
                const axis = options.scales[axisKey] ?? {};
                axis.ticks = { color: mutedColor, ...(axis.ticks ?? {}) };
                axis.grid = { color: gridColor, ...(axis.grid ?? {}) };
                options.scales[axisKey] = axis;
            });
        }

        config.options = options;

        const existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }

        new Chart(canvas, config);
    });
}
