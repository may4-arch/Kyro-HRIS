<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { hasPermission } from '@/config/navigation';

const props = defineProps({
    employees: { type: Object, required: true },
    positions: { type: Array, default: () => [] },
    statuses: { type: Object, default: () => ({}) },
    contractTypes: { type: Object, default: () => ({}) },
    salaryTypes: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ search: '', status: '', position_id: null }) },
});

const page = usePage();
const canManage = computed(() => hasPermission(page.props.auth?.permissions, ['employees.manage']));

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const positionId = ref(props.filters.position_id ? String(props.filters.position_id) : '');
const deleteTarget = ref(null);
const deleting = ref(false);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
        status.value = val?.status || '';
        positionId.value = val?.position_id ? String(val.position_id) : '';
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

    return new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const statusClass = (value) =>
    ({
        active: 'bg-green-100 text-green-700',
        resigned: 'bg-amber-100 text-amber-700',
        terminated: 'bg-red-100 text-red-700',
    })[value] || 'bg-slate-100 text-slate-700';

const hasFilters = computed(() => props.filters.search || props.filters.status || props.filters.position_id);

const visit = (params) => {
    router.get(route('employees.index'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const applyFilters = () => {
    visit({
        search: search.value.trim() || undefined,
        status: status.value || undefined,
        position_id: positionId.value || undefined,
    });
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    positionId.value = '';
    visit({});
};

const askDelete = (employee) => {
    deleteTarget.value = employee;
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
    router.delete(route('employees.destroy', deleteTarget.value.id), {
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
    <Head title="Employee" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Employee</h1>
            <p class="truncate text-xs text-slate-500">Kelola data karyawan, kontrak, dan skema gaji.</p>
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
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
                <form class="flex w-full flex-wrap items-center gap-2 lg:max-w-3xl lg:flex-nowrap" @submit.prevent="applyFilters">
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
                            placeholder="Cari nama, telepon, atau ID eksternal..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-model="status"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Status</option>
                        <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                    </select>

                    <select
                        v-model="positionId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Jabatan</option>
                        <option v-for="position in positions" :key="position.id" :value="String(position.id)">
                            {{ position.name }}
                        </option>
                    </select>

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
                        :href="route('employees.create')"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                    >
                        + Tambah Karyawan
                    </Link>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Karyawan</th>
                            <th class="px-4">Jabatan</th>
                            <th class="px-4">Kontrak</th>
                            <th class="px-4">Tanggal Masuk</th>
                            <th class="px-4 text-right">Gaji</th>
                            <th class="px-4">Status</th>
                            <th v-if="canManage" class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!employees.data.length">
                            <td :colspan="canManage ? 7 : 6" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data karyawan.
                            </td>
                        </tr>
                        <tr
                            v-for="employee in employees.data"
                            :key="employee.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded bg-primary-soft text-xs font-semibold uppercase text-primary">
                                        {{ employee.name.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ employee.name }}</p>
                                        <p class="truncate text-xs tabular-nums text-slate-500">
                                            {{ employee.phone || '-' }}
                                            <span v-if="employee.external_id"> · ID {{ employee.external_id }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ employee.position?.name || '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                    {{ contractTypes[employee.contract_type] || employee.contract_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-slate-600">{{ formatDate(employee.join_date) }}</td>
                            <td class="px-4 py-3 text-right">
                                <p class="tabular-nums text-slate-900">{{ formatCurrency(employee.salary_rate) }}</p>
                                <p class="text-xs text-slate-500">{{ salaryTypes[employee.salary_type] || employee.salary_type }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm px-2 py-0.5 text-xs font-medium" :class="statusClass(employee.status)">
                                    {{ statuses[employee.status] || employee.status }}
                                </span>
                            </td>
                            <td v-if="canManage" class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('employees.edit', employee.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete(employee)"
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
                    Menampilkan {{ employees.from || 0 }}–{{ employees.to || 0 }} dari {{ employees.total }} data
                </p>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in employees.links" :key="idx">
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
                <h2 class="text-base font-semibold text-slate-900">Hapus Karyawan?</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus karyawan
                    <span class="font-medium text-slate-900">{{ deleteTarget?.name }}</span>?
                    Tindakan ini tidak dapat dibatalkan.
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="cancelDelete">Batal</SecondaryButton>
                    <DangerButton :disabled="deleting" @click="confirmDelete">Hapus</DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
