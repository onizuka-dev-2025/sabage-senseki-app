// K/D比の推移グラフ。Chart.js は、グラフを表示するときだけ読み込む
document.addEventListener('alpine:init', () => {
    window.Alpine.data('kdChart', (points) => {
        let chart = null;
        let destroyed = false;

        return {
            async init() {
                const { Chart, CategoryScale, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip } = await import('chart.js');

                // 読み込みの途中で期間やタブが切り替わったら、描かずに終わる
                if (destroyed) return;

                Chart.register(CategoryScale, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

                const color = getComputedStyle(document.documentElement).getPropertyValue('--color-accent').trim();

                chart = new Chart(this.$refs.canvas, {
                    type: 'line',
                    data: {
                        labels: points.map((point) => point.label),
                        datasets: [{
                            data: points.map((point) => point.value),
                            borderColor: color,
                            backgroundColor: `${color}14`,
                            pointBackgroundColor: color,
                            borderWidth: 2,
                            pointRadius: points.length > 40 ? 0 : 4,
                            pointHitRadius: 16,
                            fill: true,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        animation: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
                            y: { beginAtZero: true, ticks: { maxTicksLimit: 5, callback: (value) => value.toFixed(1) } },
                        },
                        plugins: {
                            tooltip: {
                                displayColors: false,
                                callbacks: {
                                    title: ([item]) => points[item.dataIndex].date,
                                    label: (item) => `K/D比 ${points[item.dataIndex].text}`,
                                },
                            },
                        },
                    },
                });
            },
            destroy() {
                destroyed = true;
                chart?.destroy();
            },
        };
    });
});
