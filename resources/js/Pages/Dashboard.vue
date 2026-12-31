<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import KpiTrendChart from '@/Components/KpiTrendChart.vue';
import DivisionAssessmentBarChart from '@/Components/DivisionAssessmentBarChart.vue';
import { hasPermission } from '@/config/navigation';

const props = defineProps({
    year: { type: Number, required: true },
    availableYears: { type: Array, default: () => [] },
    cards: {
        type: Object,
        default: () => ({
            total_employees: 0,
            total_divisions: 0,
            all_employees_count: 0,
            targets_achieved_year: 0,
            targets_total_evaluations: 0,
            achievement_rate: 0,
            avg_assessment_score: 0,
            avg_kpi_score: 0,
            operational_days: 0,
        }),
    },
    kpiTrend: { type: Array, default: () => [] },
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
    divisionAssessments: { type: Array, default: () => [] },
    employeePerformances: { type: Array, default: () => [] },
});

const page = usePage();
const canViewReports = computed(() => hasPermission(page.props.auth?.permissions, ['reports.all']));

const formatNumber = (value) =>
    Number(value || 0).toLocaleString('id-ID', {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    });

const changeYear = (event) => {
    router.get(
        route('dashboard'),
        { year: Number(event.target.value) },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const statusBadgeClass = (status) =>
    ({
        'Sangat Baik': 'bg-green-100 text-green-700',
        Baik: 'bg-primary-soft text-primary',
        'Kurang Baik': 'bg-amber-100 text-amber-700',
        'Tidak Baik': 'bg-red-100 text-red-700',
    })[status] || 'bg-slate-100 text-slate-700';

const trendText = computed(() => {
    const delta = Math.abs(Number(props.trendSummary.delta || 0));

    if (props.trendSummary.direction === 'up') {
        return `▲ +${formatNumber(delta)} vs ${props.trendSummary.previous_label}`;
    }

    if (props.trendSummary.direction === 'down') {
        return `▼ -${formatNumber(delta)} vs ${props.trendSummary.previous_label}`;
    }

    return 'Stabil';
});

const trendTextClass = computed(() => {
    if (props.trendSummary.direction === 'up') {
        return 'text-green-700';
    }

    if (props.trendSummary.direction === 'down') {
        return 'text-red-700';
    }

    return 'text-slate-500';
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex w-full items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold leading-tight text-slate-900">Dashboard</h1>
                    <p class="truncate text-xs text-slate-500">
                        Ringkasan karyawan, target tahunan, assessment kriteria, dan performa KPI.
                    </p>
                </div>
                <select
                    :value="year"
                    aria-label="Pilih Tahun"
                    class="h-9 shrink-0 rounded-sm border-slate-300 text-xs font-medium tabular-nums text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                    @change="changeYear"
                >
                    <option v-for="yr in availableYears" :key="yr" :value="yr">Tahun {{ yr }}</option>
                </select>
            </div>
        </template>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-600">Total Karyawan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-primary-soft text-primary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-[26px] font-bold leading-tight tabular-nums text-slate-900">
                    {{ cards.total_employees }}
                </p>
                <p class="mt-1 text-xs tabular-nums text-slate-500">
                    Aktif di {{ cards.total_divisions }} divisi
                    <span v-if="cards.all_employees_count > cards.total_employees">
                        · {{ cards.all_employees_count }} total terdaftar
                    </span>
                </p>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-600">Tercapai Target Tahun Ini</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-green-100 text-green-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-[26px] font-bold leading-tight tabular-nums text-slate-900">
                    {{ cards.targets_achieved_year }}
                </p>
                <p class="mt-1 text-xs tabular-nums text-slate-500">
                    dari {{ cards.targets_total_evaluations }} evaluasi ·
                    <span class="font-medium text-green-700">{{ formatNumber(cards.achievement_rate) }}%</span>
                </p>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-600">Rata-rata Assessment Kriteria</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-primary-soft text-primary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-[26px] font-bold leading-tight tabular-nums text-slate-900">
                    {{ formatNumber(cards.avg_assessment_score) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Rata-rata dari seluruh karyawan aktif
                </p>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-600">Rata-rata Skor KPI</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-primary-soft text-primary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-[26px] font-bold leading-tight tabular-nums text-slate-900">
                    {{ formatNumber(cards.avg_kpi_score) }}
                </p>
                <p class="mt-1 text-xs tabular-nums">
                    <span :class="trendTextClass" class="font-medium">{{ trendText }}</span>
                    <span class="text-slate-400"> · seluruh divisi</span>
                </p>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <KpiTrendChart :series="kpiTrend" :trend-summary="trendSummary" :year="year" />
            </div>
            <div class="lg:col-span-5">
                <DivisionAssessmentBarChart :divisions="divisionAssessments" />
            </div>
        </div>

        <section class="mt-4 rounded-sm border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 p-4">
                <div>
                    <h2 class="text-[15px] font-semibold text-slate-900">Ringkasan Performa Karyawan</h2>
                    <p class="mt-0.5 text-xs tabular-nums text-slate-500">
                        Berdasarkan {{ cards.operational_days }} hari operasional dan evaluasi KPI tahun {{ year }}
                    </p>
                </div>
                <Link
                    v-if="canViewReports"
                    :href="route('reports.index')"
                    class="rounded-sm border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    Lihat Laporan Lengkap
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Karyawan</th>
                            <th class="px-4">Divisi</th>
                            <th class="px-4 text-right">Kehadiran</th>
                            <th class="px-4 text-right">Assessment</th>
                            <th class="px-4 text-right">Skor KPI</th>
                            <th class="px-4 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!employeePerformances.length">
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data karyawan aktif.
                            </td>
                        </tr>
                        <tr
                            v-for="row in employeePerformances"
                            :key="row.employee_id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded bg-primary-soft text-xs font-semibold uppercase text-primary">
                                        {{ row.name?.charAt(0) || '?' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ row.name }}</p>
                                        <p class="truncate text-xs tabular-nums text-slate-500">{{ row.external_id || '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 text-slate-700">{{ row.position_name }}</td>
                            <td class="px-4 text-right tabular-nums text-slate-700">{{ formatNumber(row.attendance_score) }}%</td>
                            <td class="px-4 text-right tabular-nums text-slate-700">{{ formatNumber(row.assessment_score) }}</td>
                            <td class="px-4 text-right tabular-nums">
                                <span class="font-semibold text-slate-900">{{ formatNumber(row.final_kpi_score) }}</span>
                                <span
                                    v-if="row.direction === 'up'"
                                    class="ml-1 text-[11px] font-medium text-green-700"
                                >
                                    ▲
                                </span>
                                <span
                                    v-else-if="row.direction === 'down'"
                                    class="ml-1 text-[11px] font-medium text-red-700"
                                >
                                    ▼
                                </span>
                            </td>
                            <td class="px-4 text-right whitespace-nowrap">
                                <span class="rounded-sm px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(row.status_kpi)">
                                    {{ row.status_kpi }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
