<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DateRangePicker from '@/Components/DateRangePicker.vue';
import { hasPermission } from '@/config/navigation';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    summary: {
        type: Object,
        default: () => ({
            count: 0,
            total_amount: 0,
            operational_days: 0,
            date_from: '',
            date_to: '',
        }),
    },
    savedPayroll: { type: Object, default: null },
    salaryTypes: { type: Object, default: () => ({}) },
    statuses: { type: Object, default: () => ({}) },
    filters: {
        type: Object,
        default: () => ({ search: '', salary_type: '', date_from: '', date_to: '', today: '' }),
    },
});

const page = usePage();
const canManage = computed(() => hasPermission(page.props.auth?.permissions, ['payrolls.manage']));

const search = ref(props.filters.search || '');
const salaryType = ref(props.filters.salary_type || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const saving = ref(false);
const updatingStatus = ref(false);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
        salaryType.value = val?.salary_type || '';
        dateFrom.value = val?.date_from || '';
        dateTo.value = val?.date_to || '';
    },
);

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const formatCurrency = (value) => currency.format(Number(value || 0));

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
    if (!props.summary.date_from || !props.summary.date_to) {
        return '-';
    }

    if (props.summary.date_from === props.summary.date_to) {
        return formatDate(props.summary.date_from);
    }

    return `${formatDate(props.summary.date_from)} – ${formatDate(props.summary.date_to)}`;
});

const hasFilters = computed(() => Boolean(props.filters.search || props.filters.salary_type));

const visit = (params) => {
    router.get(route('payrolls.index'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const applyFilters = () => {
    visit({
        search: search.value.trim() || undefined,
        salary_type: salaryType.value || undefined,
        date_from: dateFrom.value || undefined,
        date_to: dateTo.value || undefined,
    });
};

const applyDateRange = ({ dateFrom: from, dateTo: to }) => {
    dateFrom.value = from;
    dateTo.value = to;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    salaryType.value = '';
    visit({
        date_from: dateFrom.value || undefined,
        date_to: dateTo.value || undefined,
    });
};

const savePayroll = () => {
    router.post(
        route('payrolls.store'),
        {
            date_from: props.summary.date_from,
            date_to: props.summary.date_to,
        },
        {
            preserveScroll: true,
            onStart: () => {
                saving.value = true;
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
};

const toggleStatus = () => {
    if (!props.savedPayroll) {
        return;
    }

    const nextStatus = props.savedPayroll.status === 'paid' ? 'draft' : 'paid';

    router.put(
        route('payrolls.update', props.savedPayroll.id),
        { status: nextStatus },
        {
            preserveScroll: true,
            onStart: () => {
                updatingStatus.value = true;
            },
            onFinish: () => {
                updatingStatus.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Payroll" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Payroll</h1>
            <p class="truncate text-xs text-slate-500">Perhitungan take home pay karyawan berdasarkan rentang tanggal absensi.</p>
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
                            placeholder="Cari nama, bank, rekening, atau email..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-model="salaryType"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Tipe</option>
                        <option v-for="(label, key) in salaryTypes" :key="key" :value="key">{{ label }}</option>
                    </select>

                    <DateRangePicker
                        :date-from="dateFrom"
                        :date-to="dateTo"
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

                <div v-if="canManage" class="flex shrink-0 flex-wrap items-center gap-2">
                    <span
                        v-if="savedPayroll"
                        class="rounded-sm px-2.5 py-1 text-xs font-medium"
                        :class="savedPayroll.status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'"
                    >
                        {{ statuses[savedPayroll.status] || savedPayroll.status }}
                    </span>
                    <button
                        v-if="savedPayroll"
                        type="button"
                        :disabled="updatingStatus"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 disabled:opacity-50"
                        @click="toggleStatus"
                    >
                        {{ savedPayroll.status === 'paid' ? 'Set Draft' : 'Tandai Dibayar' }}
                    </button>
                    <button
                        type="button"
                        :disabled="saving"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover disabled:opacity-50"
                        @click="savePayroll"
                    >
                        {{ saving ? 'Menyimpan...' : savedPayroll ? 'Update Payroll' : 'Simpan Payroll' }}
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Date Range</th>
                            <th class="px-4">Nama Karyawan</th>
                            <th class="px-4">No Rekening</th>
                            <th class="px-4">Bank</th>
                            <th class="px-4 text-right">Amount</th>
                            <th class="px-4">Email</th>
                            <th class="px-4">Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rows.length">
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data payroll untuk rentang tanggal ini.
                            </td>
                        </tr>
                        <tr
                            v-for="row in rows"
                            :key="row.employee_id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-600">
                                {{ dateRangeLabel }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ row.employee_name }}</p>
                                <p class="text-xs tabular-nums text-slate-500">
                                    {{ salaryTypes[row.salary_type] || row.salary_type }}
                                    · {{ row.work_days }} hadir
                                    · {{ row.absence_days }} tidak hadir
                                </p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-700">
                                {{ row.bank_account_number || '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">
                                {{ row.bank_name || '-' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <p class="font-semibold tabular-nums text-slate-900">{{ formatCurrency(row.amount) }}</p>
                                <p v-if="row.deduction_rate > 0" class="text-xs tabular-nums text-red-700">
                                    Potongan {{ row.deduction_rate }}%
                                </p>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ row.email || '-' }}</td>
                            <td class="max-w-xs truncate px-4 py-3 text-slate-600">{{ row.address || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Count: </span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ summary.count }}</span>
                        <span class="text-xs text-slate-500"> Karyawan</span>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500">Date: </span>
                        <span class="font-semibold tabular-nums text-slate-900">{{ dateRangeLabel }}</span>
                        <span class="text-xs tabular-nums text-slate-500"> ({{ summary.operational_days }} hari kerja)</span>
                    </div>
                </div>
                <div class="text-sm">
                    <span class="text-xs font-medium text-slate-500">Total Amount: </span>
                    <span class="font-semibold tabular-nums text-slate-900">{{ formatCurrency(summary.total_amount) }}</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
