<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DateRangePicker from '@/Components/DateRangePicker.vue';

const props = defineProps({
    positions: { type: Array, default: () => [] },
    positionOptions: { type: Array, default: () => [] },
    summary: {
        type: Object,
        default: () => ({
            positions_count: 0,
            employees_count: 0,
            overall_avg: 0,
            operational_days: 0,
            start_date: '',
            end_date: '',
        }),
    },
    filters: {
        type: Object,
        default: () => ({ search: '', position_id: null, start_date: '', end_date: '', today: '' }),
    },
});

const search = ref(props.filters.search || '');
const positionId = ref(props.filters.position_id ? String(props.filters.position_id) : '');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');

const expandedIds = ref(
    Object.fromEntries(props.positions.map((pos) => [pos.position_id, pos.employees_count > 0])),
);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
        positionId.value = val?.position_id ? String(val.position_id) : '';
        startDate.value = val?.start_date || '';
        endDate.value = val?.end_date || '';
    },
);

watch(
    () => props.positions,
    (rows) => {
        const next = { ...expandedIds.value };
        rows.forEach((row) => {
            if (!(row.position_id in next)) {
                next[row.position_id] = row.employees_count > 0;
            }
        });
        expandedIds.value = next;
    },
);

const formatScore = (value) => `${Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })}`;

const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const dateRangeLabel = computed(() => {
    if (!props.summary.start_date || !props.summary.end_date) {
        return '-';
    }

    if (props.summary.start_date === props.summary.end_date) {
        return formatDate(props.summary.start_date);
    }

    return `${formatDate(props.summary.start_date)} – ${formatDate(props.summary.end_date)}`;
});

const statusClass = (status) =>
    ({
        'Sangat Baik': 'bg-green-100 text-green-700',
        Baik: 'bg-primary-soft text-primary',
        'Kurang Baik': 'bg-amber-100 text-amber-700',
        'Tidak Baik': 'bg-red-100 text-red-700',
        'Tidak Ada Data': 'bg-slate-100 text-slate-600',
    })[status] || 'bg-slate-100 text-slate-600';

const bonusClass = (percent) => {
    if (percent >= 10) {
        return 'bg-green-100 text-green-700';
    }
    if (percent >= 5) {
        return 'bg-primary-soft text-primary';
    }
    if (percent > 0) {
        return 'bg-amber-100 text-amber-700';
    }
    return 'bg-slate-100 text-slate-600';
};

const hasFilters = computed(() => Boolean(props.filters.search || props.filters.position_id));

const toggleExpand = (id) => {
    expandedIds.value = { ...expandedIds.value, [id]: !expandedIds.value[id] };
};

const visit = (params) => {
    router.get(route('reports.index'), params, { preserveState: true, preserveScroll: true, replace: true });
};

const applyFilters = () => {
    visit({
        search: search.value.trim() || undefined,
        position_id: positionId.value || undefined,
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
    });
};

const applyDateRange = ({ dateFrom: from, dateTo: to }) => {
    startDate.value = from;
    endDate.value = to;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    positionId.value = '';
    visit({
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
    });
};
</script>

<template>
    <Head title="Laporan KPI & Assessment" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Laporan</h1>
            <p class="truncate text-xs text-slate-500">
                Ringkasan skor KPI &amp; assessment per jabatan dengan pembobotan akhir 70% KPI + 30% Assessment.
            </p>
        </template>

        <div class="rounded-sm border border-slate-200 bg-white">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
                <form class="flex w-full flex-wrap items-center gap-2" @submit.prevent="applyFilters">
                    <div class="relative min-w-[200px] flex-1">
                        <svg
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                        </svg>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari jabatan atau nama karyawan..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-model="positionId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Jabatan</option>
                        <option v-for="pos in positionOptions" :key="pos.id" :value="String(pos.id)">{{ pos.name }}</option>
                    </select>

                    <DateRangePicker
                        :date-from="startDate"
                        :date-to="endDate"
                        :today="filters.today || ''"
                        :allow-all="false"
                        @apply="applyDateRange"
                    />

                    <button
                        type="submit"
                        class="h-10 rounded-sm border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Cari
                    </button>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="h-10 rounded-sm border border-slate-300 bg-slate-50 px-3 text-sm text-slate-600 transition-colors duration-150 hover:bg-slate-100"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Positions</th>
                            <th class="px-4 text-right">Skor KPI Rata-rata</th>
                            <th class="px-4">Status KPI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!positions.length">
                            <td colspan="3" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data laporan untuk rentang tanggal ini.
                            </td>
                        </tr>
                        <template v-for="pos in positions" :key="pos.position_id">
                            <tr class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 font-medium text-slate-900"
                                        @click="toggleExpand(pos.position_id)"
                                    >
                                        <svg
                                            class="h-4 w-4 text-slate-400 transition-transform duration-150"
                                            :class="expandedIds[pos.position_id] ? 'rotate-90' : ''"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                        </svg>
                                        <span>{{ pos.position_name }}</span>
                                        <span class="rounded-sm bg-slate-100 px-1.5 py-0.5 text-[11px] tabular-nums text-slate-600">
                                            {{ pos.employees_count }}
                                        </span>
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold tabular-nums text-slate-900">
                                    {{ formatScore(pos.avg_kpi_score) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="rounded-sm px-2 py-0.5 text-xs font-medium" :class="statusClass(pos.status_kpi)">
                                        {{ pos.status_kpi }}
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="expandedIds[pos.position_id]" class="border-t border-slate-100 bg-slate-50/70">
                                <td colspan="3" class="px-6 py-3">
                                    <div class="overflow-x-auto rounded-sm border border-slate-200 bg-white">
                                        <table class="w-full text-left text-xs">
                                            <thead class="bg-slate-50 font-medium text-slate-600">
                                                <tr>
                                                    <th class="h-9 px-3">Nama</th>
                                                    <th class="px-3 text-right">Skor Assesment</th>
                                                    <th class="px-3 text-right">KPI Target</th>
                                                    <th class="px-3">Status KPI</th>
                                                    <th class="px-3">Bonus Rekomendasi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-if="!pos.employees.length">
                                                    <td colspan="5" class="px-3 py-4 text-center text-slate-500">
                                                        Belum ada karyawan aktif pada jabatan ini.
                                                    </td>
                                                </tr>
                                                <tr
                                                    v-for="emp in pos.employees"
                                                    :key="emp.employee_id"
                                                    class="border-t border-slate-100"
                                                >
                                                    <td class="px-3 py-2.5">
                                                        <span class="font-medium text-slate-900">{{ emp.name }}</span>
                                                        <span v-if="emp.external_id" class="ml-1.5 tabular-nums text-slate-400">
                                                            {{ emp.external_id }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums text-slate-900">
                                                        {{ formatScore(emp.assessment_score) }}
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums text-slate-900">
                                                        {{ formatScore(emp.kpi_target_score) }}
                                                    </td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                                        <span class="rounded-sm px-2 py-0.5 text-[11px] font-medium" :class="statusClass(emp.status_kpi)">
                                                            {{ emp.status_kpi }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                                        <span class="rounded-sm px-2 py-0.5 text-[11px] font-medium" :class="bonusClass(emp.bonus_percent)">
                                                            {{ emp.bonus_label }}
                                                        </span>
                                                        <span class="ml-2 tabular-nums text-slate-500">
                                                            Skor Akhir: {{ formatScore(emp.final_score) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Positions: </span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ summary.positions_count }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500">Karyawan: </span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ summary.employees_count }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500">Periode: </span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ dateRangeLabel }}</span>
                        <span class="text-xs tabular-nums text-slate-500"> ({{ summary.operational_days }} hari kerja)</span>
                    </div>
                </div>
                <div class="text-sm">
                    <span class="text-xs font-medium text-slate-500">Rata-rata Keseluruhan: </span>
                    <span class="font-semibold tabular-nums text-slate-900">{{ formatScore(summary.overall_avg) }}</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
