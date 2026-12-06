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

const thresholdLinePlugin = {
    id: 'thresholdLine',
    afterDatasetsDraw(chart, _args, pluginOptions) {
        const list = Array.isArray(chart.options?.plugins?.thresholdLines)
            ? chart.options.plugins.thresholdLines
            : (pluginOptions && typeof pluginOptions.value === 'number' ? [pluginOptions] : []);

        if (list.length === 0) return;

        const { ctx, chartArea, scales } = chart;
        const yScale = scales?.y;
        if (!yScale || !chartArea) return;

        list.forEach((line) => {
            if (!line || typeof line.value !== 'number') return;

            const y = yScale.getPixelForValue(line.value);
            if (y < chartArea.top - 2 || y > chartArea.bottom + 2) return;

            const clampedY = Math.min(Math.max(y, chartArea.top), chartArea.bottom);
            const color = line.color || '#B91C1C';

            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.strokeStyle = color;
            ctx.lineWidth = 1.5;
            ctx.moveTo(chartArea.left, clampedY);
            ctx.lineTo(chartArea.right, clampedY);
            ctx.stroke();

            if (line.label) {
                ctx.setLineDash([]);
                ctx.fillStyle = color;
                ctx.font = '600 11px Inter, sans-serif';
                ctx.textAlign = 'right';
                const nearBottom = clampedY + 18 > chartArea.bottom;
                ctx.textBaseline = nearBottom ? 'bottom' : 'top';
                ctx.fillText(line.label, chartArea.right - 4, nearBottom ? clampedY - 4 : clampedY + 4);
            }

            ctx.restore();
        });
    },
};

const barValueLabelsPlugin = {
    id: 'barValueLabels',
    afterDatasetsDraw(chart, _args, pluginOptions) {
        if (!pluginOptions || !Array.isArray(pluginOptions.labels)) return;

        const { ctx } = chart;
        const meta = chart.getDatasetMeta(0);
        if (!meta || !Array.isArray(meta.data)) return;

        ctx.save();
        ctx.fillStyle = pluginOptions.color || '#0F172A';
        ctx.font = '600 11px Inter, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';

        meta.data.forEach((bar, index) => {
            const label = pluginOptions.labels[index];
            if (!label) return;
            ctx.fillText(String(label), bar.x, bar.y - 6);
        });

        ctx.restore();
    },
};

Chart.register(thresholdLinePlugin, barValueLabelsPlugin);

export function initCharts() {
    const inkColor = resolveCssToken('--color-ink', '#0F172A');
    const mutedColor = resolveCssToken('--color-ink-muted', '#64748B');
    const gridColor = resolveCssToken('--color-border-subtle', '#E2E8F0');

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
                    const color = resolveCssToken(resolved.borderColorToken, '#0F766E');
                    resolved.borderColor = color;
                    delete resolved.borderColorToken;
                }

                if (resolved.backgroundColorToken) {
                    const color = resolveCssToken(resolved.backgroundColorToken, '#0F766E');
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

        options.scales = options.scales ?? {};
        const axisKeys = new Set(['x', 'y', ...Object.keys(options.scales)]);
        axisKeys.forEach((axisKey) => {
            const axis = options.scales[axisKey] ?? {};
            axis.ticks = { color: mutedColor, ...(axis.ticks ?? {}) };
            axis.grid = { color: gridColor, ...(axis.grid ?? {}) };
            options.scales[axisKey] = axis;
        });

        config.options = options;

        const existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }

        new Chart(canvas, config);
    });
}
