export function createPenandaanDashboard(data) {
    const charts = [];
    const grid = { color: '#e2e8f0' };
    const numbers = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    const base = { responsive: true, maintainAspectRatio: false };
    const smallBar = { borderRadius: 4, maxBarThickness: 28 };

    return {
        init() {
            this.$nextTick(() => {
                for (const [code, slices] of Object.entries(data.pies)) {
                    const canvas = this.$refs['pie' + code];
                    if (canvas) charts.push(new window.Chart(canvas, this.commodityChart(slices)));
                }
                for (const [ref, panel] of Object.entries(data.tmkPanels)) {
                    const canvas = this.$refs[ref];
                    if (canvas) charts.push(new window.Chart(canvas, this.tmkBarChart(panel.series)));
                }
                for (const [ref, config] of Object.entries({
                    trend: this.trendChart(),
                    categories: this.categoryChart(),
                    findings: this.findingsChart(),
                })) {
                    if (this.$refs[ref]) charts.push(new window.Chart(this.$refs[ref], config));
                }
            });
        },

        destroy() {
            charts.forEach(chart => chart.destroy());
        },

        commodityChart(slices) {
            return {
                type: 'pie',
                plugins: [{
                    id: 'commodityLabels',
                    afterDatasetsDraw(chart) {
                        const { ctx } = chart;
                        const labels = [];
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        chart.getDatasetMeta(0).data.forEach((arc, index) => {
                            const slice = slices[index];
                            if (!slice.count || !arc.circumference) return;

                            const angle = (arc.startAngle + arc.endAngle) / 2;
                            const radius = arc.outerRadius;
                            const distance = arc.circumference > Math.PI * 1.99 ? 0 : radius * 0.63;
                            const x = arc.x + Math.cos(angle) * distance;
                            const y = arc.y + Math.sin(angle) * distance;
                            const text = index === 2 ? 'Lainnya' : slice.label;
                            const count = numbers.format(slice.count);
                            const size = Math.max(10, Math.min(13, Math.floor(radius / 8)));
                            const width = Math.min(radius * 0.92, 84);
                            const height = size * 3 + 12;
                            labels.push({ x, y, text, count, size, width, height, slice });
                        });

                        // Separate adjacent narrow slices while keeping labels on the pie.
                        labels.sort((a, b) => a.x - b.x);
                        for (let i = 1; i < labels.length; i++) {
                            const left = labels[i - 1];
                            const right = labels[i];
                            const overlap = left.width + 3 - (right.x - left.x);
                            if (overlap > 0 && Math.abs(left.y - right.y) < left.height) {
                                left.x -= overlap / 2;
                                right.x += overlap / 2;
                            }
                        }
                        for (const { x, y, text, count, size, width, height, slice } of labels) {
                            ctx.fillStyle = slice.color;
                            ctx.beginPath();
                            ctx.roundRect(x - width / 2, y - height / 2, width, height, 8);
                            ctx.fill();
                            ctx.fillStyle = '#fff';
                            ctx.font = '600 ' + size + 'px Poppins, sans-serif';
                            ctx.fillText(text, x, y - size - 2, width - 6);
                            ctx.font = '700 ' + (size + 2) + 'px Poppins, sans-serif';
                            ctx.fillText(count, x, y, width - 6);
                            ctx.font = '500 ' + size + 'px Poppins, sans-serif';
                            ctx.fillText(slice.share, x, y + size + 2, width - 6);
                        }
                        ctx.restore();
                    },
                }],
                data: {
                    labels: slices.map(slice => slice.label),
                    datasets: [{
                        data: slices.map(slice => slice.count),
                        backgroundColor: slices.map(slice => slice.color),
                        borderColor: '#fff',
                        borderWidth: 2,
                    }],
                },
                options: {
                    ...base,
                    animation: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: {
                            label: item => item.label + ': ' + numbers.format(item.raw) + ' (' + slices[item.dataIndex].share + ')',
                        } },
                    },
                },
            };
        },

        tmkBarChart(series) {
            const labels = Object.keys(data.tmkByCommodity);
            return {
                type: 'bar',
                data: {
                    labels,
                    datasets: series.map(item => ({
                        ...smallBar,
                        label: item.label,
                        data: labels.map(code => data.tmkByCommodity[code][item.key]),
                        backgroundColor: item.color,
                    })),
                },
                options: {
                    ...base,
                    animation: false,
                    layout: { padding: { top: 16 } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, suggestedMax: 1, grid, ticks: { precision: 0 } },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: {
                            label: item => item.dataset.label + ': ' + numbers.format(item.raw),
                        } },
                    },
                },
                plugins: [{
                    id: 'tmkBarCounts',
                    afterDatasetsDraw(chart) {
                        const { ctx } = chart;
                        ctx.save();
                        ctx.font = '600 11px Poppins, sans-serif';
                        ctx.fillStyle = '#334155';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        chart.data.datasets.forEach((dataset, index) => {
                            chart.getDatasetMeta(index).data.forEach((bar, itemIndex) => {
                                ctx.fillText(numbers.format(dataset.data[itemIndex]), bar.x, bar.y - 4, bar.width + 4);
                            });
                        });
                        ctx.restore();
                    },
                }],
            };
        },

        findingsChart() {
            const { rows, series } = data.findings;
            const wrapLabel = label => {
                const lines = [''];
                for (const word of label.split(' ')) {
                    const last = lines.length - 1;
                    const next = (lines[last] + ' ' + word).trim();
                    if (lines[last] && next.length > 25) {
                        lines.push(word);
                    } else {
                        lines[last] = next;
                    }
                }
                return lines;
            };

            return {
                type: 'bar',
                data: {
                    labels: rows.map(row => wrapLabel(row.label)),
                    datasets: series.map(item => ({
                        ...smallBar,
                        maxBarThickness: 19,
                        borderSkipped: false,
                        label: item.label,
                        data: item.counts,
                        backgroundColor: item.color,
                    })),
                },
                options: {
                    ...base,
                    indexAxis: 'y',
                    animation: false,
                    interaction: { mode: 'index', axis: 'y', intersect: true },
                    onClick: (_, hits) => {
                        const url = hits.length ? rows[hits[0].index].url : null;
                        if (url) window.location.assign(url);
                    },
                    onHover: (_, hits, chart) => {
                        chart.canvas.style.cursor = hits.length && rows[hits[0].index].url ? 'pointer' : '';
                    },
                    scales: {
                        x: {
                            stacked: true,
                            beginAtZero: true,
                            suggestedMax: 1,
                            grid,
                            title: { display: true, text: 'Jumlah temuan' },
                            ticks: { precision: 0 },
                        },
                        y: { stacked: true, grid: { display: false }, ticks: { autoSkip: false } },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            filter: item => item.raw > 0,
                            callbacks: {
                                title: items => items.length ? rows[items[0].dataIndex].label : '',
                                label: item => item.dataset.label + ': ' + numbers.format(item.raw) + ' temuan',
                                footer: items => {
                                    if (!items.length) return '';
                                    const row = rows[items[0].dataIndex];
                                    return 'Total: ' + numbers.format(row.total) + ' (' + row.share + ')';
                                },
                            },
                        },
                    },
                },
            };
        },

        trendChart() {
            return {
                type: 'bar',
                data: {
                    labels: data.trend.labels,
                    datasets: [
                        ['MK', 'MK', '#0f766e'],
                        ['TMK', 'TMK', '#be3656'],
                        ['pending', 'Belum Ada Kesimpulan', '#64748b'],
                        ['unknown', 'Status Lain', '#9a6700'],
                    ].filter(([key]) => key !== 'unknown' || data.trend.rows.some(row => row.unknown))
                        .map(([key, label, backgroundColor]) => ({
                            label, backgroundColor, data: data.trend.rows.map(row => row[key]),
                        })),
                },
                options: {
                    ...base,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, grid, ticks: { precision: 0 } },
                    },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 9 } } },
                },
            };
        },

        categoryChart() {
            return {
                type: 'bar',
                data: {
                    labels: data.categories.map(item => item.label.length > 32 ? item.label.slice(0, 31) + '…' : item.label),
                    datasets: [{
                        ...smallBar,
                        data: data.categories.map(item => item.count),
                        backgroundColor: data.categories.map(item => item.selected ? '#115e59' : '#0f766e'),
                    }],
                },
                options: {
                    ...base,
                    indexAxis: 'y',
                    onClick: (_, hits) => {
                        if (hits.length) window.location.assign(data.categories[hits[0].index].url);
                    },
                    onHover: (event, hits) => {
                        event.native.target.style.cursor = hits.length ? 'pointer' : 'default';
                    },
                    scales: {
                        x: { beginAtZero: true, grid, ticks: { precision: 0 } },
                        y: { grid: { display: false } },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: {
                            title: items => data.categories[items[0].dataIndex].label,
                            label: item => numbers.format(item.raw) + ' sampel',
                        } },
                    },
                },
            };
        },
    };
}
