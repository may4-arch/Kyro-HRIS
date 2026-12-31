<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DateRangePicker from '@/Components/DateRangePicker.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { hasPermission } from '@/config/navigation';

const props = defineProps({
    targets: { type: Object, required: true },
    positions: { type: Array, default: () => [] },
    apiSources: { type: Object, default: () => ({}) },
    filters: {
        type: Object,
        default: () => ({ search: '', position_id: null, start_date: '', end_date: '', all_dates: false, today: '' }),
    },
});

const page = usePage();
const canManage = computed(() => hasPermission(page.props.auth?.permissions, ['kpi_targets.manage']));

const search = ref(props.filters.search || '');
const positionId = ref(props.filters.position_id ? String(props.filters.position_id) : '');
const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const allDates = ref(Boolean(props.filters.all_dates));
const deleteTarget = ref(null);
const deleting = ref(false);

const expandedIds = ref(
    Object.fromEntries(props.targets.data.map((t) => [t.id, Boolean(t.evaluations?.length)])),
);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
        positionId.value = val?.position_id ? String(val.position_id) : '';
        startDate.value = val?.start_date || '';
        endDate.value = val?.end_date || '';
        allDates.value = Boolean(val?.all_dates);
    },
);

watch(
    () => props.targets.data,
    (rows) => {
        const next = { ...expandedIds.value };
        rows.forEach((row) => {
            if (!(row.id in next)) {
                next[row.id] = Boolean(row.evaluations?.length);
            }
        });
        expandedIds.value = next;
    },
);

const numberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
const currencyFormatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

const sourceMeta = (key) => props.apiSources[key] || { label: key || '-', unit: 'currency' };

const formatValue = (value, apiSource) =>
    sourceMeta(apiSource).unit === 'currency'
        ? currencyFormatter.format(Number(value || 0))
        : numberFormatter.format(Number(value || 0));

const formatScore = (value) => `${Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })}%`;

const formatDate = (value) => {
    if (!value) { return '-'; }
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatDateRange = (from, to) => {
    if (!from && !to) { return '-'; }
    if (from === to) { return formatDate(from); }
    return `${formatDate(from)} – ${formatDate(to)}`;
};

const scoreBadge = (score) => {
    const val = Number(score || 0);
    if (val >= 100) { return { label: 'Tercapai', class: 'bg-green-100 text-green-700' }; }
    if (val > 0) { return { label: 'Proses', class: 'bg-amber-100 text-amber-700' }; }
    return { label: 'Belum', class: 'bg-slate-100 text-slate-600' };
};

const hasFilters = computed(() =>
    Boolean(props.filters.search || props.filters.position_id || props.filters.start_date || props.filters.end_date),
);

const toggleExpand = (id) => {
    expandedIds.value = { ...expandedIds.value, [id]: !expandedIds.value[id] };
};

const visit = (params) => {
    router.get(route('kpi-targets.index'), params, { preserveState: true, preserveScroll: true, replace: true });
};

const applyFilters = () => {
    visit({
        search: search.value.trim() || undefined,
        position_id: positionId.value || undefined,
        all_dates: allDates.value ? 1 : undefined,
        start_date: allDates.value ? undefined : startDate.value || undefined,
        end_date: allDates.value ? undefined : endDate.value || undefined,
    });
};

const applyDateRange = ({ dateFrom: from, dateTo: to, allDates: all }) => {
    startDate.value = from;
    endDate.value = to;
    allDates.value = all;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    positionId.value = '';
    startDate.value = '';
    endDate.value = '';
    allDates.value = false;
    visit({});
};

const askDelete = (target) => { deleteTarget.value = target; };
const cancelDelete = () => { if (!deleting.value) { deleteTarget.value = null; } };
const confirmDelete = () => {
    if (!deleteTarget.value) { return; }
    deleting.value = true;
    router.delete(route('kpi-targets.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => { deleting.value = false; deleteTarget.value = null; },
    });
};

const pageLabel = (label) =>
    String(label).replace('&laquo; Previous', 'Prev').replace('Next &raquo;', 'Next').replace('&laquo;', '').replace('&raquo;', '').trim();
</script>

<template>
    <Head title="Target KPI" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Target KPI</h1>
            <p class="truncate text-xs text-slate-500">Target KPI per jabatan dengan analisis evaluasi otomatis dari API.</p>
        </template>

        <div
            v-if="$page.props.flash?.success"
            class="mb-4 rounded-sm border border-green-200 bg-green-50 px-4 py-2.5 text-sm text-green-700"
        >
            {{ $page.props.flash.success }}
        </div>
        <div
            v-if="$page.props.flash?.error"
            class="mb-4 rounded-sm border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700"
        >
            {{ $page.props.flash.error }}
        </div>

        <div class="rounded-sm border border-slate-200 bg-white">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 xl:flex-row xl:items-center xl:justify-between">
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
                            placeholder="Cari nama target atau jabatan..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-model="positionId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Jabatan</option>
                        <option v-for="pos in positions" :key="pos.id" :value="String(pos.id)">{{ pos.name }}</option>
                    </select>

                    <DateRangePicker
                        :date-from="startDate"
                        :date-to="endDate"
                        :today="filters.today || ''"
                        :allow-all="true"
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

                <Link
                    v-if="canManage"
                    :href="route('kpi-targets.create')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                >
                    + Tambah Target KPI
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Position</th>
                            <th class="px-4">Tanggal</th>
                            <th class="px-4">Nama</th>
                            <th class="px-4 text-right">Target Value</th>
                            <th v-if="canManage" class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!targets.data.length">
                            <td :colspan="canManage ? 5 : 4" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data target KPI.
                            </td>
                        </tr>
                        <template v-for="target in targets.data" :key="target.id">
                            <tr class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 font-medium text-slate-900"
                                        @click="toggleExpand(target.id)"
                                    >
                                        <svg
                                            class="h-4 w-4 text-slate-400 transition-transform duration-150"
                                            :class="expandedIds[target.id] ? 'rotate-90' : ''"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                        </svg>
                                        <span>{{ target.position?.name || '-' }}</span>
                                    </button>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-700">
                                    {{ formatDateRange(target.start_date, target.end_date) }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ target.target_name }}</p>
                                    <span
                                        v-if="target.api_source"
                                        class="mt-0.5 inline-block rounded-sm bg-primary-soft px-1.5 py-0.5 text-[11px] font-medium text-primary"
                                    >
                                        {{ sourceMeta(target.api_source).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold tabular-nums text-slate-900">
                                    {{ formatValue(target.target_value, target.api_source) }}
                                </td>
                                <td v-if="canManage" class="px-4 py-3 text-right whitespace-nowrap">
                                    <Link
                                        :href="route('kpi-targets.edit', target.id)"
                                        class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="text-xs font-medium text-red-700 hover:text-red-800"
                                        @click="askDelete(target)"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="expandedIds[target.id]" class="border-t border-slate-100 bg-slate-50/70">
                                <td :colspan="canManage ? 5 : 4" class="px-6 py-3">
                                    <div class="overflow-x-auto rounded-sm border border-slate-200 bg-white">
                                        <table class="w-full text-left text-xs">
                                            <thead class="bg-slate-50 font-medium text-slate-600">
                                                <tr>
                                                    <th class="h-9 px-3">Karyawan</th>
                                                    <th class="px-3">Kpi Score</th>
                                                    <th class="px-3">Tanggal tercapai</th>
                                                    <th class="px-3 text-right">Nilai Aktual</th>
                                                    <th class="px-3 text-right">Skor KPI</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-if="!target.evaluations?.length">
                                                    <td colspan="5" class="px-3 py-4 text-center text-slate-500">
                                                        Belum ada karyawan aktif pada jabatan ini.
                                                    </td>
                                                </tr>
                                                <tr
                                                    v-for="ev in target.evaluations"
                                                    :key="ev.id"
                                                    class="border-t border-slate-100"
                                                >
                                                    <td class="px-3 py-2.5">
                                                        <span class="font-medium text-slate-900">{{ ev.employee?.name || '-' }}</span>
                                                        <span v-if="ev.employee?.external_id" class="ml-1.5 tabular-nums text-slate-400">
                                                            {{ ev.employee.external_id }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                                        <span class="rounded-sm px-2 py-0.5 text-[11px] font-medium" :class="scoreBadge(ev.kpi_score).class">
                                                            {{ scoreBadge(ev.kpi_score).label }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2.5 whitespace-nowrap tabular-nums text-slate-600">
                                                        {{ formatDate(ev.achieved_at) }}
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums text-slate-900">
                                                        {{ formatValue(ev.actual_value, target.api_source) }}
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right whitespace-nowrap font-semibold tabular-nums text-slate-900">
                                                        {{ formatScore(ev.kpi_score) }}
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

            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs tabular-nums text-slate-500">
                    Menampilkan {{ targets.from || 0 }}–{{ targets.to || 0 }} dari {{ targets.total }} data
                </p>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in targets.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="inline-flex h-8 min-w-[32px] items-center justify-center rounded-sm border px-2 text-xs font-medium tabular-nums transition-colors duration-150"
                            :class="link.active ? 'border-primary bg-primary text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                        >
                            {{ pageLabel(link.label) }}
                        </Link>
                        <span
                            v-else
                            class="inline-flex h-8 min-w-[32px] items-center justify-center rounded-sm border border-slate-200 bg-slate-50 px-2 text-xs text-slate-400"
                        >
                            {{ pageLabel(link.label) }}
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <Modal :show="Boolean(deleteTarget)" max-width="md" @close="cancelDelete">
            <div class="p-6">
                <h2 class="text-base font-semibold text-slate-900">Hapus Target KPI?</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus target
                    <span class="font-medium text-slate-900">{{ deleteTarget?.target_name }}</span>?
                    Seluruh hasil evaluasi terkait juga akan dihapus.
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="cancelDelete">Batal</SecondaryButton>
                    <DangerButton :disabled="deleting" @click="confirmDelete">Hapus</DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
