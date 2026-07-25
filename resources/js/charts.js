const palette = {
    light: {
        surface: '#fcfcfb',
        secondaryInk: '#52514e',
        mutedInk: '#898781',
        gridline: '#e1e0d9',
        seq: '#2a78d6',
        cat1: '#2a78d6',
        cat2: '#eb6834',
    },
    dark: {
        surface: '#1a1a19',
        secondaryInk: '#c3c2b7',
        mutedInk: '#898781',
        gridline: '#2c2c2a',
        seq: '#3987e5',
        cat1: '#3987e5',
        cat2: '#d95926',
    },
};

function currentMode() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

function baseOptions(mode) {
    const c = palette[mode];

    return {
        chart: {
            fontFamily: 'inherit',
            foreColor: c.mutedInk,
            toolbar: { show: false },
            background: 'transparent',
        },
        grid: { borderColor: c.gridline, strokeDashArray: 0 },
        tooltip: { theme: mode },
        dataLabels: { enabled: false },
    };
}

window.renderBarChart = async function (el, { categories, series, label }) {
    const { default: ApexCharts } = await import('apexcharts');
    const mode = currentMode();
    const c = palette[mode];

    const chart = new ApexCharts(el, {
        ...baseOptions(mode),
        chart: { ...baseOptions(mode).chart, type: 'bar', height: 260 },
        series: [{ name: label, data: series }],
        xaxis: { categories, labels: { style: { colors: c.mutedInk } } },
        colors: [c.seq],
        plotOptions: { bar: { horizontal: true, borderRadius: 4, borderRadiusApplication: 'end', barHeight: '55%' } },
        legend: { show: false },
    });

    chart.render();

    return chart;
};

window.renderLineChart = async function (el, { categories, series, label }) {
    const { default: ApexCharts } = await import('apexcharts');
    const mode = currentMode();
    const c = palette[mode];

    const chart = new ApexCharts(el, {
        ...baseOptions(mode),
        chart: { ...baseOptions(mode).chart, type: 'area', height: 260 },
        series: [{ name: label, data: series }],
        xaxis: { categories, labels: { style: { colors: c.mutedInk } } },
        colors: [c.seq],
        stroke: { width: 2, curve: 'smooth' },
        fill: { type: 'solid', opacity: 0.1 },
        markers: { size: 4 },
        legend: { show: false },
    });

    chart.render();

    return chart;
};

window.renderStackedBarChart = async function (el, { categories, seriesData, seriesNames }) {
    const { default: ApexCharts } = await import('apexcharts');
    const mode = currentMode();
    const c = palette[mode];

    const chart = new ApexCharts(el, {
        ...baseOptions(mode),
        chart: { ...baseOptions(mode).chart, type: 'bar', height: 260, stacked: true },
        series: seriesData.map((data, index) => ({ name: seriesNames[index], data })),
        xaxis: { categories, labels: { style: { colors: c.mutedInk } } },
        colors: [c.cat1, c.cat2],
        stroke: { show: true, width: 2, colors: [c.surface] },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, borderRadiusApplication: 'end', barHeight: '55%' } },
        legend: { show: true, position: 'top', labels: { colors: c.secondaryInk }, markers: { shape: 'line' } },
    });

    chart.render();

    return chart;
};
