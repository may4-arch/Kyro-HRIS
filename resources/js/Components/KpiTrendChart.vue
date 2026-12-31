<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    series: { type: Array, default: () => [] },
    trendSummary: {
        type: Object,
        default: () => ({
            latest_label: null,
            latest_score: 0,
            previous_label: null,
            previous_score: null,
            delta: 0,
            direction: 'stable',
        }),
    },
    year: { type: Number, required: true },
});

const width = 640;
const height = 240;
const padLeft = 40;
const padRight = 18;
const padTop = 20;
const padBottom = 34;
const plotWidth = width - padLeft - padRight;
const plotHeight = height - padTop - padBottom;
const yTicks = [0, 25, 50, 75, 100];

const hoveredIndex = ref(null);

const formatScore = (value) =>
    Number(value || 0).toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    });

const xFor = (idx) => {
    const count = Math.max(props.series.length - 1, 1);

    return padLeft + (idx / count) * plotWidth;
};

const yFor = (val) => padTop + ((100 - Math.min(100, Math.max(0, Number(val)))) / 100) * plotHeight;

const points = computed(() =>
    props.series.map((item, idx) => ({
        ...item,
        index: idx,
        x: xFor(idx),
        y: item.avg_score !== null ? yFor(item.avg_score) : null,
    })),
);

const activePoints = computed(() => points.value.filter((point) => point.avg_score !== null));

const linePath = computed(() => {
    if (!activePoints.value.length) {
        return '';
    }

    return activePoints.value
        .map((point, idx) => `${idx === 0 ? 'M' : 'L'} ${point.x.toFixed(1)} ${point.y.toFixed(1)}`)
        .join(' ');
});

const areaPath = computed(() => {
    if (activePoints.value.length < 2) {
        return '';
    }

    const first = activePoints.value[0];
    const last = activePoints.value[activePoints.value.length - 1];
    const baseY = padTop + plotHeight;

    return `${linePath.value} L ${last.x.toFixed(1)} ${baseY} L ${first.x.toFixed(1)} ${baseY} Z`;
});

const hoveredPoint = computed(() => {
    if (hoveredIndex.value === null) {
        return null;
    }

    return points.value[hoveredIndex.value] || null;
});

const tooltipLeftPercent = computed(() => {
    if (!hoveredPoint.value) {
        return '50%';
    }

    const ratio = (hoveredPoint.value.x / width) * 100;

    return `${Math.min(82, Math.max(18, ratio)).toFixed(1)}%`;
});

const trendBadgeClass = computed(() => {
    if (props.trendSummary.direction === 'up') {
        return 'bg-green-100 text-green-700';
    }

    if (props.trendSummary.direction === 'down') {
        return 'bg-red-100 text-red-700';
    }

    return 'bg-slate-100 text-slate-600';
});

const trendLabel = computed(() => {
    const delta = Math.abs(Number(props.trendSummary.delta || 0));
    const formatted = formatScore(delta);

    if (props.trendSummary.direction === 'up') {
        return `▲ Naik +${formatted} poin`;
    }

    if (props.trendSummary.direction === 'down') {
        return `▼ Turun -${formatted} poin`;
    }

    return 'Stabil';
});
</script>

<template>
    <section class="flex h-full flex-col rounded-sm border border-slate-200 bg-white">
        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 p-4">
            <div class="min-w-0">
                <h2 class="text-[15px] font-semibold text-slate-900">Tren Skor KPI Karyawan</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pergerakan rata-rata skor KPI bulanan seluruh karyawan tahun {{ year }}
                </p>
            </div>
            <span class="shrink-0 rounded-sm px-2 py-1 text-xs font-medium tabular-nums" :class="trendBadgeClass">
                {{ trendLabel }}
            </span>
        </div>

        <div class="relative flex-1 p-4">
            <div
                v-if="!activePoints.length"
                class="flex h-[240px] flex-col items-center justify-center rounded-sm border border-dashed border-slate-200 bg-slate-50 text-center"
            >
                <p class="text-sm font-medium text-slate-700">Belum ada data evaluasi KPI tahun {{ year }}</p>
                <p class="mt-1 text-xs text-slate-500">Tambahkan Target KPI untuk melihat pergerakan performa bulanan.</p>
            </div>

            <template v-else>
                <div
                    v-if="hoveredPoint && hoveredPoint.avg_score !== null"
                    class="pointer-events-none absolute top-3 z-10 -translate-x-1/2 rounded-sm border border-slate-200 bg-slate-900 px-3 py-2 text-xs text-white transition-opacity duration-150"
                    :style="{ left: tooltipLeftPercent }"
                >
                    <p class="font-semibold">{{ hoveredPoint.label }} {{ year }}</p>
                    <p class="mt-0.5 tabular-nums text-blue-200">
                        Skor KPI: <span class="font-semibold text-white">{{ formatScore(hoveredPoint.avg_score) }}</span>
                    </p>
                    <p class="tabular-nums text-slate-300">
                        {{ hoveredPoint.employees_count }} karyawan · {{ hoveredPoint.achieved_count }} tercapai
                    </p>
                </div>

                <svg
                    :viewBox="`0 0 ${width} ${height}`"
                    class="h-[240px] w-full overflow-visible"
                    role="img"
                    aria-label="Grafik tren skor KPI karyawan bulanan"
                    @mouseleave="hoveredIndex = null"
                >
                    <defs>
                        <linearGradient id="kyroKpiArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0B5ED7" stop-opacity="0.14" />
                            <stop offset="100%" stop-color="#0B5ED7" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>

                    <g v-for="tick in yTicks" :key="tick">
                        <line
                            :x1="padLeft"
                            :x2="width - padRight"
                            :y1="yFor(tick)"
                            :y2="yFor(tick)"
                            stroke="#E2E8F0"
                            stroke-width="1"
                        />
                        <text
                            :x="padLeft - 8"
                            :y="yFor(tick) + 4"
                            text-anchor="end"
                            class="fill-slate-400 text-[11px]"
                            style="font-variant-numeric: tabular-nums"
                        >
                            {{ tick }}
                        </text>
                    </g>

                    <line
                        v-if="hoveredPoint"
                        :x1="hoveredPoint.x"
                        :x2="hoveredPoint.x"
                        :y1="padTop"
                        :y2="padTop + plotHeight"
                        stroke="#CBD5E1"
                        stroke-width="1"
                        stroke-dasharray="3 3"
                    />

                    <path v-if="areaPath" :d="areaPath" fill="url(#kyroKpiArea)" />

                    <path
                        v-if="linePath"
                        :d="linePath"
                        fill="none"
                        stroke="#0B5ED7"
                        stroke-width="2.5"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                    />

                    <g v-for="point in points" :key="point.month">
                        <text
                            :x="point.x"
                            :y="height - 10"
                            text-anchor="middle"
                            class="text-[11px] transition-colors duration-150"
                            :class="hoveredIndex === point.index ? 'fill-primary font-semibold' : 'fill-slate-500'"
                        >
                            {{ point.label }}
                        </text>

                        <circle
                            v-if="point.avg_score !== null"
                            :cx="point.x"
                            :cy="point.y"
                            :r="hoveredIndex === point.index ? 5.5 : 4"
                            fill="#FFFFFF"
                            stroke="#0B5ED7"
                            stroke-width="2.5"
                        />

                        <rect
                            :x="point.x - plotWidth / 24"
                            :y="padTop"
                            :width="plotWidth / 12"
                            :height="plotHeight + 24"
                            fill="transparent"
                            class="cursor-pointer"
                            @mouseenter="hoveredIndex = point.index"
                        />
                    </g>
                </svg>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-xs text-slate-500">
                    <span v-if="trendSummary.previous_label && trendSummary.latest_label" class="tabular-nums">
                        {{ trendSummary.previous_label }}: <strong class="text-slate-700">{{ formatScore(trendSummary.previous_score) }}</strong>
                        &rarr;
                        {{ trendSummary.latest_label }}: <strong class="text-slate-900">{{ formatScore(trendSummary.latest_score) }}</strong>
                    </span>
                    <span v-else-if="trendSummary.latest_label" class="tabular-nums">
                        Periode aktif: <strong class="text-slate-900">{{ trendSummary.latest_label }} ({{ formatScore(trendSummary.latest_score) }})</strong>
                    </span>
                    <span class="text-slate-400">Arahkan kursor ke titik bulan untuk detail</span>
                </div>
            </template>
        </div>
    </section>
</template>
