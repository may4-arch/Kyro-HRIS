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
    attendances: { type: Object, required: true },
    employees: { type: Array, default: () => [] },
    statuses: { type: Object, default: () => ({}) },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
            employee_id: null,
            date_from: '',
            date_to: '',
            all_dates: false,
            today: '',
        }),
    },
});

const page = usePage();
const canManage = computed(() => hasPermission(page.props.auth?.permissions, ['attendances.manage']));

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const employeeId = ref(props.filters.employee_id ? String(props.filters.employee_id) : '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const allDates = ref(Boolean(props.filters.all_dates));
const deleteTarget = ref(null);
const deleting = ref(false);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
        status.value = val?.status || '';
        employeeId.value = val?.employee_id ? String(val.employee_id) : '';
        dateFrom.value = val?.date_from || '';
        dateTo.value = val?.date_to || '';
        allDates.value = Boolean(val?.all_dates);
    },
);

const isDefaultToday = computed(
    () =>
        !props.filters.all_dates &&
        Boolean(props.filters.today) &&
        props.filters.date_from === props.filters.today &&
        props.filters.date_to === props.filters.today,
);

const hasFilters = computed(() =>
    Boolean(
        props.filters.search ||
            props.filters.status ||
            props.filters.employee_id ||
            !isDefaultToday.value,
    ),
);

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

const formatTime = (value) => {
    if (!value || String(value).length < 16) {
        return '-';
    }

    return String(value).slice(11, 19);
};

const statusClass = (value) =>
    ({
        hadir: 'bg-green-100 text-green-700',
        telat: 'bg-amber-100 text-amber-700',
        izin: 'bg-primary-soft text-primary',
        sakit: 'bg-primary-soft text-primary',
        cuti: 'bg-primary-soft text-primary',
        alpa: 'bg-red-100 text-red-700',
    })[value] || 'bg-slate-100 text-slate-700';

const visit = (params) => {
    router.get(route('attendances.index'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const applyFilters = () => {
    visit({
        search: search.value.trim() || undefined,
        status: status.value || undefined,
        employee_id: employeeId.value || undefined,
        all_dates: allDates.value ? 1 : undefined,
        date_from: allDates.value ? undefined : dateFrom.value || undefined,
        date_to: allDates.value ? undefined : dateTo.value || undefined,
    });
};

const applyDateRange = ({ dateFrom: from, dateTo: to, allDates: all }) => {
    dateFrom.value = from;
    dateTo.value = to;
    allDates.value = all;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    employeeId.value = '';
    allDates.value = false;
    dateFrom.value = props.filters.today || '';
    dateTo.value = props.filters.today || '';
    visit({});
};

const askDelete = (attendance) => {
    deleteTarget.value = attendance;
};

const cancelDelete = () => {
    if (!deleting.value) {
        deleteTarget.value = null;
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(route('attendances.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const pageLabel = (label) =>
    String(label)
        .replace('&laquo; Previous', 'Prev')
        .replace('Next &raquo;', 'Next')
        .replace('&laquo;', '')
        .replace('&raquo;', '')
        .trim();
</script>

<template>
    <Head title="Time & Attendance" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Time &amp; Attendance</h1>
            <p class="truncate text-xs text-slate-500">Log absensi harian karyawan.</p>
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
                            placeholder="Cari nama, PIN, atau catatan..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-model="employeeId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Karyawan</option>
                        <option v-for="emp in employees" :key="emp.id" :value="String(emp.id)">
                            {{ emp.name }}
                        </option>
                    </select>

                    <select
                        v-model="status"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Status</option>
                        <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                    </select>

                    <DateRangePicker
                        :date-from="dateFrom"
                        :date-to="dateTo"
                        :today="filters.today || ''"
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

                <div v-if="canManage" class="flex shrink-0 items-center gap-2">
                    <Link
                        :href="route('attendances.create')"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                    >
                        + Tambah Absensi
                    </Link>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Tanggal</th>
                            <th class="px-4">Karyawan</th>
                            <th class="px-4">Clock In</th>
                            <th class="px-4">Clock Out</th>
                            <th class="px-4">Status</th>
                            <th class="px-4">Catatan</th>
                            <th v-if="canManage" class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!attendances.data.length">
                            <td :colspan="canManage ? 7 : 6" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data absensi.
                            </td>
                        </tr>
                        <tr
                            v-for="row in attendances.data"
                            :key="row.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-700">
                                {{ formatDate(row.date) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded bg-primary-soft text-xs font-semibold uppercase text-primary">
                                        {{ row.employee?.name?.charAt(0) || '?' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ row.employee?.name || '-' }}</p>
                                        <p class="truncate text-xs tabular-nums text-slate-500">
                                            {{ row.employee?.position?.name || 'Belum ada jabatan' }}
                                            <span v-if="row.employee?.external_id"> · {{ row.employee.external_id }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-900">{{ formatTime(row.clock_in) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-900">{{ formatTime(row.clock_out) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="rounded-sm px-2 py-0.5 text-xs font-medium" :class="statusClass(row.status)">
                                    {{ statuses[row.status] || row.status }}
                                </span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-slate-600">{{ row.note || '-' }}</td>
                            <td v-if="canManage" class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('attendances.edit', row.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete(row)"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs tabular-nums text-slate-500">
                    Menampilkan {{ attendances.from || 0 }}–{{ attendances.to || 0 }} dari {{ attendances.total }} data
                </p>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in attendances.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="inline-flex h-8 min-w-[32px] items-center justify-center rounded-sm border px-2 text-xs font-medium tabular-nums transition-colors duration-150"
                            :class="
                                link.active
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            "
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
                <h2 class="text-base font-semibold text-slate-900">Hapus Data Absensi?</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus absensi
                    <span class="font-medium text-slate-900">{{ deleteTarget?.employee?.name }}</span>
                    pada tanggal <span class="font-medium tabular-nums text-slate-900">{{ formatDate(deleteTarget?.date) }}</span>?
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="cancelDelete">Batal</SecondaryButton>
                    <DangerButton :disabled="deleting" @click="confirmDelete">Hapus</DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
