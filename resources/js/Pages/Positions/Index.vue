<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { hasPermission } from '@/config/navigation';

const props = defineProps({
    positions: { type: Object, required: true },
    criteria: { type: Object, required: true },
    companies: { type: Array, default: () => [] },
    allPositions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ tab: 'positions', search: '', company_id: null, position_id: null }) },
});

const page = usePage();
const canManage = computed(() => hasPermission(page.props.auth?.permissions, ['positions.manage']));

const activeTab = ref(props.filters.tab === 'criteria' ? 'criteria' : 'positions');
const search = ref(props.filters.search || '');
const companyId = ref(props.filters.company_id ? String(props.filters.company_id) : '');
const positionId = ref(props.filters.position_id ? String(props.filters.position_id) : '');
const deleteTarget = ref(null);
const deleting = ref(false);

watch(
    () => props.filters,
    (val) => {
        activeTab.value = val?.tab === 'criteria' ? 'criteria' : 'positions';
        search.value = val?.search || '';
        companyId.value = val?.company_id ? String(val.company_id) : '';
        positionId.value = val?.position_id ? String(val.position_id) : '';
    },
);

const currentPaginator = computed(() => (activeTab.value === 'criteria' ? props.criteria : props.positions));

const hasActiveFilters = computed(() =>
    Boolean(
        props.filters.search ||
            (activeTab.value === 'positions' && props.filters.company_id) ||
            (activeTab.value === 'criteria' && props.filters.position_id),
    ),
);

const formatWeight = (value) => `${Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })}%`;

const visit = (params) => {
    router.get(route('positions.index'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const switchTab = (tab) => {
    activeTab.value = tab;
    search.value = '';
    companyId.value = '';
    positionId.value = '';
    visit({ tab });
};

const applyFilters = () => {
    if (activeTab.value === 'criteria') {
        visit({
            tab: 'criteria',
            search: search.value.trim() || undefined,
            position_id: positionId.value || undefined,
        });
    } else {
        visit({
            tab: 'positions',
            search: search.value.trim() || undefined,
            company_id: companyId.value || undefined,
        });
    }
};

const resetFilters = () => {
    search.value = '';
    companyId.value = '';
    positionId.value = '';
    visit({ tab: activeTab.value });
};

const askDelete = (type, item) => {
    deleteTarget.value = { type, item };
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

    const { type, item } = deleteTarget.value;
    const url =
        type === 'criteria'
            ? route('positions.criteria.destroy', item.id)
            : route('positions.destroy', item.id);

    deleting.value = true;
    router.delete(url, {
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
    <Head title="Positions" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Positions</h1>
            <p class="truncate text-xs text-slate-500">Kelola jabatan dan kriteria penilaian KPI.</p>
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
            <div class="flex border-b border-slate-200 px-4">
                <button
                    type="button"
                    class="-mb-px border-b-2 px-4 py-3 text-sm font-medium transition-colors duration-150"
                    :class="activeTab === 'positions' ? 'border-primary text-primary' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    @click="switchTab('positions')"
                >
                    Positions
                    <span class="ml-1.5 rounded-sm bg-slate-100 px-1.5 py-0.5 text-[11px] tabular-nums text-slate-600">{{ positions.total }}</span>
                </button>
                <button
                    type="button"
                    class="-mb-px border-b-2 px-4 py-3 text-sm font-medium transition-colors duration-150"
                    :class="activeTab === 'criteria' ? 'border-primary text-primary' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    @click="switchTab('criteria')"
                >
                    Assessment Criteria
                    <span class="ml-1.5 rounded-sm bg-slate-100 px-1.5 py-0.5 text-[11px] tabular-nums text-slate-600">{{ criteria.total }}</span>
                </button>
            </div>

            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <form class="flex w-full max-w-xl flex-wrap items-center gap-2 sm:flex-nowrap" @submit.prevent="applyFilters">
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
                            :placeholder="activeTab === 'criteria' ? 'Cari nama kriteria atau jabatan...' : 'Cari nama jabatan...'"
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <select
                        v-if="activeTab === 'positions' && companies.length > 1"
                        v-model="companyId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Perusahaan</option>
                        <option v-for="company in companies" :key="company.id" :value="String(company.id)">
                            {{ company.name }}
                        </option>
                    </select>

                    <select
                        v-if="activeTab === 'criteria' && allPositions.length > 0"
                        v-model="positionId"
                        class="h-10 rounded-sm border-slate-300 text-sm text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        @change="applyFilters"
                    >
                        <option value="">Semua Jabatan</option>
                        <option v-for="pos in allPositions" :key="pos.id" :value="String(pos.id)">
                            {{ pos.name }}
                        </option>
                    </select>

                    <button
                        type="submit"
                        class="h-10 rounded-sm border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Cari
                    </button>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="h-10 rounded-sm border border-slate-300 bg-slate-50 px-3 text-sm text-slate-600 transition-colors duration-150 hover:bg-slate-100"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </form>

                <template v-if="canManage">
                    <Link
                        v-if="activeTab === 'positions'"
                        :href="route('positions.create')"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                    >
                        + Tambah Jabatan
                    </Link>
                    <Link
                        v-else
                        :href="route('positions.criteria.create', positionId ? { position_id: positionId } : {})"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                    >
                        + Tambah Kriteria
                    </Link>
                </template>
            </div>

            <div v-if="activeTab === 'positions'" class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Jabatan</th>
                            <th class="px-4">Perusahaan</th>
                            <th class="px-4 text-right">Attendance Penalty</th>
                            <th class="px-4 text-right">Day Penalty</th>
                            <th class="px-4 text-right">Karyawan</th>
                            <th v-if="canManage" class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!positions.data.length">
                            <td :colspan="canManage ? 6 : 5" class="px-4 py-8 text-center text-slate-500">Tidak ada data jabatan.</td>
                        </tr>
                        <tr
                            v-for="position in positions.data"
                            :key="position.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3 font-medium text-slate-900">{{ position.name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ position.company?.name || '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-900">
                                {{ position.attendance_penalty !== null && position.attendance_penalty !== undefined ? formatWeight(position.attendance_penalty) : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">
                                {{ position.day_penalty !== null && position.day_penalty !== undefined ? `${position.day_penalty} hari` : '-' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">
                                {{ position.employees_count }}
                            </td>
                            <td v-if="canManage" class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('positions.edit', position.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete('position', position)"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Kriteria Penilaian</th>
                            <th class="px-4">Jabatan</th>
                            <th class="px-4 text-right">Bobot</th>
                            <th v-if="canManage" class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!criteria.data.length">
                            <td :colspan="canManage ? 4 : 3" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data kriteria penilaian.
                            </td>
                        </tr>
                        <tr
                            v-for="item in criteria.data"
                            :key="item.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3 font-medium text-slate-900">{{ item.name }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm bg-primary-soft px-2 py-0.5 text-xs font-medium text-primary">
                                    {{ item.position?.name || '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-900">
                                {{ formatWeight(item.weight) }}
                            </td>
                            <td v-if="canManage" class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('positions.criteria.edit', item.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete('criteria', item)"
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
                    Menampilkan {{ currentPaginator.from || 0 }}–{{ currentPaginator.to || 0 }} dari {{ currentPaginator.total }} data
                </p>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in currentPaginator.links" :key="idx">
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
                <h2 class="text-base font-semibold text-slate-900">
                    Hapus {{ deleteTarget?.type === 'criteria' ? 'Kriteria Penilaian' : 'Jabatan' }}?
                </h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus
                    <span class="font-medium text-slate-900">{{ deleteTarget?.item?.name }}</span>?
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
