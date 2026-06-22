/* =================================================================
   charts.js — Chart.js 圖表設定
   依頁面存在的 canvas 自動初始化
   - dashboard.php：weekChart
   - analytics.php：masteryChart / timeChart / errorChart
   ================================================================= */
(function () {
    'use strict';
    if (typeof Chart === 'undefined') return;

    // 全域風格
    Chart.defaults.font.family = "'Inter','Noto Sans TC',system-ui,sans-serif";
    Chart.defaults.font.size = 12.5;
    Chart.defaults.color = '#6B7280';
    Chart.defaults.plugins.legend.display = false;

    const PRIMARY = '#2563EB';
    const INDIGO = '#4F46E5';
    const GRID = '#EEF0F3';

    const tooltip = {
        backgroundColor: '#111827',
        padding: 12,
        cornerRadius: 10,
        titleFont: { weight: '700', size: 13 },
        bodyFont: { size: 12.5 },
        displayColors: false,
        boxPadding: 4
    };

    /* ---------- dashboard：本週學習進度（折線） ---------- */
    const weekEl = document.getElementById('weekChart');
    if (weekEl) {
        const data = (window.CHART_DATA && window.CHART_DATA.weekTime) || {
            labels: ['週一', '週二', '週三', '週四', '週五', '週六', '週日'],
            values: [0.5, 1.2, 0.8, 1.0, 0.6, 0.9, 1.5]
        };
        const ctx = weekEl.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, 240);
        grad.addColorStop(0, 'rgba(37,99,235,0.18)');
        grad.addColorStop(1, 'rgba(37,99,235,0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    borderColor: PRIMARY,
                    backgroundColor: grad,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: PRIMARY,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { tooltip: Object.assign({}, tooltip, { callbacks: { label: (c) => c.parsed.y + ' 小時' } }) },
                scales: {
                    y: { beginAtZero: true, grid: { color: GRID, drawBorder: false }, ticks: { stepSize: 0.5, callback: (v) => v + 'h' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    /* ---------- analytics：各章節掌握度（長條） ---------- */
    const masteryEl = document.getElementById('masteryChart');
    if (masteryEl && window.CHART_DATA) {
        const d = window.CHART_DATA.mastery;
        const colors = d.values.map((v) => v >= 70 ? '#10B981' : v >= 50 ? '#F59E0B' : '#EF4444');
        new Chart(masteryEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{ data: d.values, backgroundColor: colors, borderRadius: 8, maxBarThickness: 46 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { tooltip: Object.assign({}, tooltip, { callbacks: { label: (c) => '掌握度 ' + c.parsed.y + '%' } }) },
                scales: {
                    y: { beginAtZero: true, max: 100, grid: { color: GRID, drawBorder: false }, ticks: { stepSize: 20, callback: (v) => v + '%' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { weight: '600' } } }
                }
            }
        });
    }

    /* ---------- analytics：本週學習時間（折線） ---------- */
    const timeEl = document.getElementById('timeChart');
    if (timeEl && window.CHART_DATA) {
        const d = window.CHART_DATA.weekTime;
        const ctx = timeEl.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, 220);
        grad.addColorStop(0, 'rgba(16,185,129,0.18)');
        grad.addColorStop(1, 'rgba(16,185,129,0.0)');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    data: d.values, borderColor: '#10B981', backgroundColor: grad,
                    borderWidth: 2.5, fill: true, tension: 0.4,
                    pointBackgroundColor: '#fff', pointBorderColor: '#10B981', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { tooltip: Object.assign({}, tooltip, { callbacks: { label: (c) => c.parsed.y + ' 小時' } }) },
                scales: {
                    y: { beginAtZero: true, grid: { color: GRID, drawBorder: false }, ticks: { callback: (v) => v + 'h' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    /* ---------- analytics：題型錯誤比例（甜甜圈） ---------- */
    const errEl = document.getElementById('errorChart');
    if (errEl && window.CHART_DATA) {
        const d = window.CHART_DATA.errorRatio;
        new Chart(errEl.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: d.labels,
                datasets: [{
                    data: d.values,
                    backgroundColor: ['#2563EB', '#4F46E5', '#F59E0B', '#10B981'],
                    borderWidth: 3, borderColor: '#fff', hoverOffset: 6
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '64%',
                plugins: {
                    legend: { display: true, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12 } } },
                    tooltip: Object.assign({}, tooltip, { callbacks: { label: (c) => c.label + '：' + c.parsed + '%' } })
                }
            }
        });
    }
})();
