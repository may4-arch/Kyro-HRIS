<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    divisions: { type: Array, default: () => [] },
});

const width = 460;
const height = 240;
const padLeft = 38;
const padRight = 14;
const padTop = 26;
const padBottom = 42;
const plotWidth = width - padLeft - padRight;
const plotHeight = height - padTop - padBottom;
const yTicks = [0, 25, 50, 75, 100];

const hoveredIndex = ref(null);

const formatScore = (value) =>
    Number(value || 0).toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    });

const truncateLabel = (name) => {
    const text = String(name || '');

    return text.length > 13 ? `${text.slice(0, 12)}…` : text;
};

const yFor = (val) => padTop + ((100 - Math.min(100, Math.max(0, Number(val)))) / 100) * plotHeight;

const bars = computed(() => {
    const count = props.divisions.length;

    if (!count) {
        return [];
    }

    const slotWidth = plotWidth / count;
    const barWidth = Math.min(54, Math.max(24, slotWidth * 0.56));

    return props.divisions.map((div, idx) => {
        const score = Math.min(100, Math.max(0, Number(div.avg_assessment_score || 0)));
        const barHeight = (score / 100) * plotHeight;
        const x = padLeft + idx * slotWidth + (slotWidth - barWidth) / 2;
        const y = padTop + plotHeight - barHeight;

        return {
            ...div,
            index: idx,
            score,
            x,
            y,
            width: barWidth,
            height: barHeight,
            centerX: x + barWidth / 2,
            isTop: idx === 0,
        };
    });
});

const topDivision = computed(() => (props.divisions.length ? props.divisions[0] : null));
const activeDivision = computed(() => {
    if (hoveredIndex.value !== null && props.divisions[hoveredIndex.value]) {
        return props.divisions[hoveredIndex.value];
    }

    return topDivision.value;
});
</script>

<template>
    <section class="flex h-full flex-col rounded-sm border border-slate-200 bg-white">
        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 p-4">
            <div class="min-w-0">
                <h2 class="text-[15px] font-semibold text-slate-900">Perbandingan Assessment Divisi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Divisi paling rajin berdasarkan kriteria assessment</p>
            </div>
            <span
                v-if="topDivision"
                class="shrink-0 rounded-sm bg-primary-soft px-2 py-1 text-xs font-medium text-primary"
            >
                Terrajin: {{ topDivision.position_name }}
            </span>
        </div>

        <div class="flex-1 p-4">
            <div
                v-if="!bars.length"
                class="flex h-[240px] flex-col items-center justify-center rounded-sm border border-dashed border-slate-200 bg-slate-50 text-center"
            >
                <p class="text-sm font-medium text-slate-700">Belum ada data divisi aktif</p>
                <p class="mt-1 text-xs text-slate-500">Tambahkan divisi dan karyawan untuk melihat perbandingan.</p>
            </div>

            <template v-else>
                <svg
                    :viewBox="`0 0 ${width} ${height}`"
                    class="h-[240px] w-full overflow-visible"
                    role="img"
                    aria-label="Grafik batang perbandingan assessment kriteria antar divisi"
                    @mouseleave="hoveredIndex = null"
                >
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

                    <g
                        v-for="bar in bars"
                        :key="bar.position_id"
                        class="cursor-pointer"
                        @mouseenter="hoveredIndex = bar.index"
                    >
                        <rect
                            :x="bar.x - 6"
                            :y="padTop"
                            :width="bar.width + 12"
                            :height="plotHeight"
                            :fill="hoveredIndex === bar.index ? '#F8FAFC' : 'transparent'"
                        />
                        <rect
                            :x="bar.x"
                            :y="bar.y"
                            :width="bar.width"
                            :height="Math.max(bar.height, 2)"
                            rx="2"
                            :fill="bar.isTop ? '#0B5ED7' : hoveredIndex === bar.index ? '#475569' : '#94A3B8'"
                            class="transition-colors duration-150"
                        />
                        <text
                            :x="bar.centerX"
                            :y="Math.max(bar.y - 6, 12)"
                            text-anchor="middle"
                            class="text-[11px] font-semibold"
                            :class="bar.isTop ? 'fill-primary' : 'fill-slate-700'"
                            style="font-variant-numeric: tabular-nums"
                        >
                            {{ formatScore(bar.score) }}
                        </text>
                        <text
                            :x="bar.centerX"
                            :y="height - 16"
                            text-anchor="middle"
                            class="text-[11px] transition-colors duration-150"
                            :class="hoveredIndex === bar.index || bar.isTop ? 'fill-slate-900 font-medium' : 'fill-slate-500'"
                        >
                            {{ truncateLabel(bar.position_name) }}
                        </text>
                    </g>
                </svg>

                <div
                    v-if="activeDivision"
                    class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-sm border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
                >
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-900">{{ activeDivision.position_name }}</span>
                        <span class="ml-1.5 text-slate-500">({{ activeDivision.employees_count }} karyawan)</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 tabular-nums text-slate-600">
                        <span>Assessment: <strong class="text-slate-900">{{ formatScore(activeDivision.avg_assessment_score) }}</strong></span>
                        <span>Kehadiran: <strong class="text-slate-900">{{ formatScore(activeDivision.avg_attendance_score) }}%</strong></span>
                    </div>
                </div>
            </template>
        </div>
    </section>
</template>
