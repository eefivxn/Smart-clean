// =============================================
//   Smart Clean — Dashboard admin (Chart.js)
//   Membaca data dari <script id="dash-data"> (JSON dari PHP).
// =============================================
(function () {
    'use strict';

    /* ── Refresh otomatis (tidak bergantung pada Chart.js) ─────────── */
    var STORE_KEY = 'sc_dash_autorefresh';
    function ssGet(k) { try { return window.sessionStorage.getItem(k); } catch (e) { return null; } }
    function ssSet(k, v) { try { window.sessionStorage.setItem(k, v); } catch (e) { /* abaikan */ } }

    var chk = document.getElementById('autoRefreshChk');
    var timer = null;
    function stopTimer() { if (timer) { clearInterval(timer); timer = null; } }
    function startTimer() {
        stopTimer();
        timer = setInterval(function () { window.location.reload(); }, 60000);
    }
    if (chk) {
        // Status checkbox disimpan agar tetap aktif setelah halaman dimuat ulang.
        chk.checked = ssGet(STORE_KEY) === '1';
        if (chk.checked) startTimer();
        chk.addEventListener('change', function () {
            ssSet(STORE_KEY, chk.checked ? '1' : '0');
            if (chk.checked) startTimer(); else stopTimer();
        });
    }

    /* ── Data dari PHP ──────────────────────────────────────────────── */
    var dataEl = document.getElementById('dash-data');
    if (!dataEl) return;
    var D;
    try { D = JSON.parse(dataEl.textContent); } catch (e) { console.error('dash-data tidak valid', e); return; }
    if (!D || !D.cur || !D.prev) return;

    function showFallback(message) {
        document.querySelectorAll('.chart-wrap, .kpi-card__sparkline').forEach(function (box) {
            if (box.classList.contains('kpi-card__sparkline')) { box.style.display = 'none'; return; }
            box.innerHTML = '<div class="chart-fallback">' + message + '</div>';
        });
    }
    if (typeof window.Chart === 'undefined') {
        showFallback('Grafik tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.');
        return;
    }

    /* ── Gaya bersama ───────────────────────────────────────────────── */
    var CYAN = '#12a6f0', CYAN_SOFT = 'rgba(18,166,240,.55)', BLUE = '#2e5bff', PURPLE = '#6c3fe0', GRAY = '#b5b5b5';
    var GRID = '#ececec';

    Chart.defaults.font.family = "'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#616161';

    function rp(v) { return 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID'); }
    function rpShort(v) {
        v = Number(v) || 0;
        if (v >= 1e6) return 'Rp ' + (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        if (v >= 1e3) return 'Rp ' + Math.round(v / 1e3).toLocaleString('id-ID') + ' rb';
        return 'Rp ' + Math.round(v);
    }
    function nums(a) { return (a || []).map(function (x) { return Number(x) || 0; }); }

    function areaGradient(ctx) {
        var chart = ctx.chart, area = chart.chartArea;
        if (!area) return 'rgba(18,166,240,.12)';
        var g = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
        g.addColorStop(0, 'rgba(18,166,240,.25)');
        g.addColorStop(1, 'rgba(18,166,240,0)');
        return g;
    }

    function allZero(arr) { return nums(arr).every(function (v) { return v === 0; }); }
    // Keterangan di atas grafik yang belum punya data (garis datar di nol bisa terlihat seperti "grafik tidak ada").
    function addEmptyNote(el) {
        var box = el.parentNode;
        if (!box || box.querySelector('.chart-empty')) return;
        var note = document.createElement('div');
        note.className = 'chart-empty';
        var title = document.createElement('strong');
        title.textContent = D.range === 'today' ? 'Belum ada pesanan hari ini' : 'Belum ada data pada periode ini';
        var hint = document.createElement('span');
        hint.textContent = 'Coba pilih rentang waktu yang lebih panjang.';
        note.appendChild(title); note.appendChild(hint);
        box.appendChild(note);
    }

    function safe(name, fn) {
        try { fn(); } catch (e) { console.error('Gagal membuat grafik ' + name, e); }
    }
    function canvas(id) { return document.getElementById(id); }

    /* ── Line chart: periode ini (solid) vs sebelumnya (putus-putus) ── */
    function lineChart(id, key, o) {
        var el = canvas(id);
        if (!el) return;
        var cur = nums(D.cur[key]), prev = nums(D.prev[key]);
        new Chart(el, {
            type: 'line',
            data: {
                labels: D.labels,
                datasets: [
                    { label: 'Periode ini', data: cur, borderColor: CYAN, backgroundColor: areaGradient, fill: true,
                      cubicInterpolationMode: 'monotone', borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, pointHoverBackgroundColor: CYAN },
                    { label: 'Periode sebelumnya', data: prev, borderColor: CYAN_SOFT, borderDash: [2, 4], fill: false,
                      cubicInterpolationMode: 'monotone', borderWidth: 1.5, pointRadius: 0, pointHoverRadius: 3 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 22, boxHeight: 2, usePointStyle: false, padding: 12 } },
                    tooltip: {
                        callbacks: {
                            title: function (items) { return items.length ? D.labels[items[0].dataIndex] : ''; },
                            label: function (c) {
                                var when = c.datasetIndex === 1 && D.prevLabels ? ' (' + D.prevLabels[c.dataIndex] + ')' : '';
                                return c.dataset.label + when + ': ' + o.fmt(c.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false },
                         ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7 } },
                    y: { beginAtZero: true, suggestedMax: o.suggestedMax, border: { display: false },
                         grid: { color: GRID },
                         ticks: { maxTicksLimit: 4, precision: 0, callback: function (v) { return o.axis(v); } } }
                }
            }
        });
        if (allZero(D.cur[key]) && allZero(D.prev[key])) addEmptyNote(el);
    }

    safe('pesanan', function () {
        lineChart('chart-orders', 'orders', { fmt: function (v) { return String(Math.round(v)) + ' pesanan'; },
            axis: function (v) { return v; }, suggestedMax: 4 });
    });
    safe('pendapatan', function () {
        lineChart('chart-revenue', 'revenue', { fmt: rp, axis: rpShort, suggestedMax: 100000 });
    });
    safe('aov', function () {
        lineChart('chart-aov', 'aov', { fmt: rp, axis: rpShort, suggestedMax: 100000 });
    });
    safe('penyelesaian', function () {
        lineChart('chart-completion', 'completion', {
            fmt: function (v) { return (Math.round(v * 10) / 10).toLocaleString('id-ID') + '%'; },
            axis: function (v) { return v + '%'; }, suggestedMax: 100 });
    });

    /* ── Sparkline KPI ──────────────────────────────────────────────── */
    function spark(id, key) {
        var el = canvas(id);
        if (!el) return;
        new Chart(el, {
            type: 'line',
            data: { labels: D.labels, datasets: [{ data: nums(D.cur[key]), borderColor: CYAN, backgroundColor: areaGradient,
                    fill: true, cubicInterpolationMode: 'monotone', borderWidth: 1.5, pointRadius: 0 }] },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false, beginAtZero: true, suggestedMax: 2 } },
                events: []
            }
        });
    }
    safe('spark pesanan', function () { spark('spark-orders', 'orders'); });
    safe('spark selesai', function () { spark('spark-done', 'done'); });
    safe('spark pendapatan', function () { spark('spark-revenue', 'revenue'); });

    /* ── Donut metode pembayaran (4 kategori) ───────────────────────── */
    safe('pembayaran', function () {
        var el = canvas('chart-payment');
        if (!el || !D.payment) return;
        var labels = D.payment.labels || [];
        var values = nums(D.payment.values);
        var colors = [CYAN, BLUE, PURPLE, GRAY];
        var total = values.reduce(function (a, b) { return a + b; }, 0);

        var centerText = {
            id: 'centerText',
            afterDraw: function (chart) {
                var arc = chart.getDatasetMeta(0).data[0];
                if (!arc) return;
                var c = chart.ctx;
                c.save();
                c.textAlign = 'center';
                c.textBaseline = 'middle';
                c.fillStyle = '#303030';
                c.font = "650 24px 'Inter', system-ui, sans-serif";
                c.fillText(String(total), arc.x, arc.y - 6);
                c.fillStyle = '#616161';
                c.font = "11px 'Inter', system-ui, sans-serif";
                c.fillText('pesanan', arc.x, arc.y + 14);
                c.restore();
            }
        };

        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: total > 0 ? values : [1],            // cincin abu-abu jika belum ada data
                    backgroundColor: total > 0 ? colors : ['#ececec'],
                    borderWidth: total > 0 ? 2 : 0,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '78%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        onClick: function () {},
                        labels: {
                            boxWidth: 8, boxHeight: 8, usePointStyle: true, padding: 10,
                            generateLabels: function () {
                                return labels.map(function (name, i) {
                                    return { text: name + ' (' + values[i] + ')', fontColor: '#616161', fillStyle: colors[i], strokeStyle: colors[i],
                                             lineWidth: 0, hidden: false, index: i, pointStyle: 'circle' };
                                });
                            }
                        }
                    },
                    tooltip: {
                        enabled: total > 0,
                        callbacks: { label: function (c) { return c.label + ': ' + c.parsed + ' pesanan'; } }
                    }
                }
            },
            plugins: [centerText]
        });
    });
})();
