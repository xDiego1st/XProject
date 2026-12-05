/**
 * Super Admin Dashboard Charts Controller
 * Dedicated ES Module for Dashboard ApexCharts & Livewire Event Synchronization.
 * Strictly compliant with Livewire 4 / Alpine CSP & Frontend Separation Rules.
 * Includes smooth animations and automatic Dual-Theme (Light & Dark Mode) adaptation.
 */

function isDarkThemeActive() {
    const html = document.documentElement;
    const body = document.body;
    return (
        html.classList.contains('dark-mode') ||
        body.classList.contains('dark-mode') ||
        html.getAttribute('data-theme') === 'dark' ||
        html.getAttribute('data-bs-theme') === 'dark' ||
        body.getAttribute('data-theme') === 'dark' ||
        body.getAttribute('data-bs-theme') === 'dark'
    );
}

function getThemePalette() {
    const dark = isDarkThemeActive();
    return {
        dark,
        textColor: dark ? '#94a3b8' : '#64748b',
        headingColor: dark ? '#f1f5f9' : '#0f172a',
        gridColor: dark ? 'rgba(148, 163, 184, 0.12)' : '#f1f5f9',
        cardBg: dark ? '#141c26' : '#ffffff',
        tooltipTheme: dark ? 'dark' : 'light',
        radarStroke: dark ? 'rgba(148, 163, 184, 0.18)' : '#e2e8f0',
    };
}

function baseAnimationConfig() {
    return {
        enabled: true,
        easing: 'easeinout',
        speed: 780,
        animateGradually: {
            enabled: true,
            delay: 85,
        },
        dynamicAnimation: {
            enabled: true,
            speed: 420,
        },
    };
}

export function superAdminDashboard() {
    return {
        chartsInstances: {},
        chartData: {},
        _livewireOffHandler: null,
        _themeObserver: null,
        _lastDarkState: null,

        init() {
            if (this.$el && this.$el.dataset && this.$el.dataset.charts) {
                try {
                    this.chartData = JSON.parse(this.$el.dataset.charts);
                } catch (e) {
                    console.error('[Dashboard] Failed to parse initial charts data:', e);
                    this.chartData = {};
                }
            }

            this._lastDarkState = isDarkThemeActive();
            this.initCharts();
            this.observeThemeChanges();
        },

        observeThemeChanges() {
            if (typeof MutationObserver === 'undefined') return;
            const onMutate = () => {
                const nowDark = isDarkThemeActive();
                if (nowDark !== this._lastDarkState) {
                    this._lastDarkState = nowDark;
                    requestAnimationFrame(() => this.renderAllCharts());
                }
            };
            this._themeObserver = new MutationObserver(onMutate);
            this._themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme'] });
            this._themeObserver.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme'] });
        },

        initCharts() {
            requestAnimationFrame(() => {
                setTimeout(() => {
                    this.renderAllCharts();
                }, 80);
            });

            if (typeof window.Livewire !== 'undefined') {
                this._livewireOffHandler = window.Livewire.on('chartsUpdated', (payload) => {
                    if (payload && payload[0] && payload[0].charts) {
                        this.chartData = payload[0].charts;
                    } else if (payload && payload.charts) {
                        this.chartData = payload.charts;
                    }
                    requestAnimationFrame(() => {
                        setTimeout(() => {
                            this.renderAllCharts();
                        }, 60);
                    });
                });
            }

            document.addEventListener('livewire:navigating', () => {
                this.destroyAllCharts();
            }, { once: true });
        },

        destroy() {
            this.destroyAllCharts();
            if (typeof this._livewireOffHandler === 'function') {
                this._livewireOffHandler();
            }
            if (this._themeObserver) {
                this._themeObserver.disconnect();
                this._themeObserver = null;
            }
        },

        destroyAllCharts() {
            Object.keys(this.chartsInstances).forEach((key) => {
                if (this.chartsInstances[key]) {
                    try {
                        this.chartsInstances[key].destroy();
                    } catch (e) {}
                    this.chartsInstances[key] = null;
                }
            });
        },

        safeRender(key, elId, optionsBuilder) {
            const el = document.getElementById(elId);
            if (!el) return;
            const width = el.getBoundingClientRect().width || el.clientWidth;
            if (!width || width < 50) {
                setTimeout(() => {
                    const retryEl = document.getElementById(elId);
                    if (retryEl && (retryEl.getBoundingClientRect().width || retryEl.clientWidth) >= 50) {
                        this.safeRender(key, elId, optionsBuilder);
                    }
                }, 100);
                return;
            }

            if (this.chartsInstances[key]) {
                try {
                    this.chartsInstances[key].destroy();
                } catch (e) {}
                this.chartsInstances[key] = null;
            }

            el.innerHTML = '';
            const options = optionsBuilder();
            if (!options.chart) options.chart = {};
            options.chart.width = '100%';
            options.chart.background = 'transparent';
            options.chart.fontFamily = 'inherit';
            options.chart.animations = baseAnimationConfig();
            options.chart.redrawOnWindowResize = true;
            options.chart.redrawOnParentResize = true;

            try {
                if (typeof window.ApexCharts !== 'undefined') {
                    this.chartsInstances[key] = new window.ApexCharts(el, options);
                    this.chartsInstances[key].render();
                }
            } catch (err) {
                console.warn('[ApexCharts] Safe render error on ' + key + ':', err);
            }
        },

        renderAllCharts() {
            if (typeof window.ApexCharts === 'undefined') return;
            this.renderVisitorTrend();
            this.renderServiceVelocity();
            this.renderServiceCategories();
            this.renderSystemActivity();
            this.renderDevicePlatforms();
            this.renderRevenueStream();
            this.renderDistrictRankings();
            this.renderSlaRadar();
        },

        renderVisitorTrend() {
            this.safeRender('visitorTrend', 'chart-visitor-trend', () => {
                const data = (this.chartData && this.chartData.visitorTrend) || {};
                const t = getThemePalette();
                return {
                    chart: {
                        type: 'area',
                        height: 295,
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        dropShadow: { enabled: true, top: 6, left: 0, blur: 10, opacity: t.dark ? 0.28 : 0.14 },
                    },
                    series: data.series || [],
                    xaxis: {
                        categories: data.categories || [],
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                    },
                    yaxis: {
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                    },
                    colors: ['#3b82f6', '#10b981'],
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 3 },
                    markers: { size: 0, hover: { size: 6, sizeOffset: 2 } },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: t.dark ? 0.42 : 0.38,
                            opacityTo: 0.02,
                            stops: [0, 92, 100],
                        },
                    },
                    tooltip: { theme: t.tooltipTheme, x: { show: true } },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: t.textColor } },
                    grid: { borderColor: t.gridColor, strokeDashArray: 4 },
                };
            });
        },

        renderServiceVelocity() {
            this.safeRender('serviceVelocity', 'chart-service-velocity', () => {
                const data = (this.chartData && this.chartData.serviceVelocity) || {};
                const t = getThemePalette();
                return {
                    chart: {
                        type: 'line',
                        height: 295,
                        toolbar: { show: false },
                        zoom: { enabled: false },
                    },
                    series: data.series || [],
                    xaxis: {
                        categories: data.categories || [],
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                    },
                    yaxis: [
                        { title: { text: 'Jumlah', style: { fontSize: '11px', color: t.textColor } }, labels: { style: { colors: t.textColor } } },
                        { opposite: true, title: { text: '% Capaian', style: { fontSize: '11px', color: t.textColor } }, min: 0, max: 100, labels: { style: { colors: t.textColor } } },
                    ],
                    colors: ['#f59e0b', '#14b8a6', '#6366f1'],
                    stroke: { width: [0, 0, 3], curve: 'smooth' },
                    markers: { size: [0, 0, 4], hover: { size: 6 } },
                    plotOptions: { bar: { columnWidth: '44%', borderRadius: 6, borderRadiusApplication: 'end' } },
                    tooltip: { theme: t.tooltipTheme },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '11px', labels: { colors: t.textColor } },
                    grid: { borderColor: t.gridColor, strokeDashArray: 4 },
                };
            });
        },

        renderServiceCategories() {
            this.safeRender('serviceCategories', 'chart-service-categories', () => {
                const data = (this.chartData && this.chartData.serviceCategories) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'donut', height: 255 },
                    series: data.series || [40, 25, 15, 12, 8],
                    labels: data.labels || [],
                    colors: data.colors || ['#3b82f6', '#06b6d4', '#10b981', '#f59e0b', '#8b5cf6'],
                    stroke: { width: 2, colors: [t.cardBg] },
                    legend: { position: 'bottom', fontSize: '11px', labels: { colors: t.textColor } },
                    tooltip: { theme: t.tooltipTheme },
                    plotOptions: {
                        pie: {
                            expandOnClick: true,
                            donut: {
                                size: '70%',
                                labels: {
                                    show: true,
                                    name: { color: t.textColor, fontSize: '11px' },
                                    value: { color: t.headingColor, fontSize: '18px', fontWeight: 700 },
                                    total: {
                                        show: true,
                                        label: 'Total',
                                        color: t.textColor,
                                        formatter: () => data.total || '0',
                                    },
                                },
                            },
                        },
                    },
                    dataLabels: { enabled: false },
                };
            });
        },

        renderSystemActivity() {
            this.safeRender('systemActivity', 'chart-system-activity', () => {
                const data = (this.chartData && this.chartData.systemActivity) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'bar', height: 255, stacked: true, toolbar: { show: false } },
                    series: data.series || [],
                    xaxis: {
                        categories: data.categories || ['00-04', '04-08', '08-12', '12-16', '16-20', '20-24'],
                        labels: { style: { colors: t.textColor, fontSize: '10.5px' } },
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                    },
                    yaxis: { labels: { style: { colors: t.textColor, fontSize: '10.5px' } } },
                    colors: ['#3b82f6', '#10b981', '#f59e0b', '#6366f1'],
                    plotOptions: { bar: { columnWidth: '44%', borderRadius: 5 } },
                    tooltip: { theme: t.tooltipTheme },
                    legend: { position: 'bottom', fontSize: '10.5px', labels: { colors: t.textColor } },
                    grid: { borderColor: t.gridColor, strokeDashArray: 4 },
                    dataLabels: { enabled: false },
                };
            });
        },

        renderDevicePlatforms() {
            this.safeRender('devicePlatforms', 'chart-device-platforms', () => {
                const data = (this.chartData && this.chartData.devicePlatforms) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'donut', height: 255 },
                    series: data.series || [58, 24, 12, 4, 2],
                    labels: data.labels || ['Android', 'iOS', 'Windows', 'macOS', 'Lainnya'],
                    colors: ['#10b981', '#3b82f6', '#6366f1', '#f59e0b', '#94a3b8'],
                    stroke: { width: 2, colors: [t.cardBg] },
                    tooltip: { theme: t.tooltipTheme },
                    legend: { position: 'bottom', fontSize: '11px', labels: { colors: t.textColor } },
                    plotOptions: {
                        pie: {
                            expandOnClick: true,
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    name: { color: t.textColor, fontSize: '11px' },
                                    value: { color: t.headingColor, fontSize: '18px', fontWeight: 700 },
                                },
                            },
                        },
                    },
                    dataLabels: { enabled: false },
                };
            });
        },

        renderRevenueStream() {
            this.safeRender('revenueStream', 'chart-revenue-stream', () => {
                const data = (this.chartData && this.chartData.revenueStream) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'bar', height: 280, stacked: true, toolbar: { show: false } },
                    series: data.series || [],
                    xaxis: {
                        categories: data.categories || ['Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt'],
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                    },
                    yaxis: {
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                    },
                    colors: ['#3b82f6', '#06b6d4', '#10b981', '#f59e0b'],
                    plotOptions: { bar: { columnWidth: '42%', borderRadius: 5 } },
                    tooltip: { theme: t.tooltipTheme },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '11px', labels: { colors: t.textColor } },
                    grid: { borderColor: t.gridColor, strokeDashArray: 4 },
                    dataLabels: { enabled: false },
                };
            });
        },

        renderDistrictRankings() {
            this.safeRender('districtRankings', 'chart-district-rankings', () => {
                const data = (this.chartData && this.chartData.districtRankings) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'bar', height: 280, toolbar: { show: false } },
                    series: data.series || [],
                    xaxis: {
                        categories: data.categories || [],
                        labels: { style: { colors: t.textColor, fontSize: '10.5px' } },
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                    },
                    yaxis: {
                        labels: { style: { colors: t.textColor, fontSize: '11px' } },
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 6,
                            barHeight: '62%',
                            distributed: true,
                        },
                    },
                    colors: ['#3b82f6', '#6366f1', '#0ea5e9', '#14b8a6', '#10b981', '#f59e0b', '#f97316', '#ec4899'],
                    legend: { show: false },
                    tooltip: { theme: t.tooltipTheme },
                    dataLabels: {
                        enabled: true,
                        textAnchor: 'start',
                        style: { colors: ['#ffffff'], fontSize: '10.5px', fontWeight: 600 },
                        formatter: (val) => val,
                    },
                    grid: { borderColor: t.gridColor, strokeDashArray: 4 },
                };
            });
        },

        renderSlaRadar() {
            this.safeRender('slaRadar', 'chart-sla-radar', () => {
                const data = (this.chartData && this.chartData.slaRadar) || {};
                const t = getThemePalette();
                return {
                    chart: { type: 'radar', height: 295, toolbar: { show: false }, zoom: { enabled: false } },
                    series: data.series || [{ name: 'Capaian SOP (%)', data: [94, 91, 88, 96, 92] }],
                    xaxis: {
                        categories: data.categories || ['Latency DB', 'Cache Ratio', 'Queue Success', 'Security Shield', 'Response Time'],
                        labels: { style: { colors: [t.textColor, t.textColor, t.textColor, t.textColor, t.textColor], fontSize: '10.5px' } },
                    },
                    yaxis: { min: 0, max: 100, tickAmount: 5, show: false },
                    plotOptions: {
                        radar: {
                            polygons: {
                                strokeColors: t.radarStroke,
                                connectorColors: t.radarStroke,
                                fill: { colors: [t.dark ? 'rgba(30, 41, 59, 0.35)' : '#f8fafc', 'transparent'] },
                            },
                        },
                    },
                    colors: ['#6366f1'],
                    stroke: { width: 2.5 },
                    markers: { size: 4.5, colors: ['#6366f1'], strokeColor: t.cardBg, strokeWidth: 2, hover: { size: 7 } },
                    fill: { opacity: 0.32 },
                    tooltip: { theme: t.tooltipTheme },
                };
            });
        },
    };
}

export function registerSuperAdminDashboard() {
    window.superAdminDashboard = superAdminDashboard;

    const register = (alpine) => {
        if (!alpine || alpine.__superAdminDashboardRegistered) return;
        alpine.__superAdminDashboardRegistered = true;
        alpine.data('superAdminDashboard', superAdminDashboard);
    };

    if (window.Alpine) {
        register(window.Alpine);
    }

    document.addEventListener('alpine:init', () => {
        if (window.Alpine) {
            register(window.Alpine);
        }
    });

    document.addEventListener('livewire:init', () => {
        if (window.Alpine) {
            register(window.Alpine);
        }
    });

    document.addEventListener('livewire:navigated', () => {
        if (window.Alpine) {
            register(window.Alpine);
        }
    });
}

registerSuperAdminDashboard();
