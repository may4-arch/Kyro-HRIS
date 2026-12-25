<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    companies: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const search = ref(props.filters.search || '');
const deleteTarget = ref(null);
const deleting = ref(false);

watch(
    () => props.filters,
    (val) => {
        search.value = val?.search || '';
    },
);

const visit = (params) => {
    router.get(route('settings.company'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const applyFilters = () => {
    visit({ search: search.value.trim() || undefined });
};

const resetFilters = () => {
    search.value = '';
    visit({});
};

const askDelete = (company) => {
    deleteTarget.value = company;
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
    router.delete(route('settings.company.destroy', deleteTarget.value.id), {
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
    <Head title="Company" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Company</h1>
            <p class="truncate text-xs text-slate-500">Kelola profil perusahaan, kontak, NPWP, dan zona waktu.</p>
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
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <form class="flex w-full max-w-md items-center gap-2" @submit.prevent="applyFilters">
                    <div class="relative flex-1">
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
                            placeholder="Cari nama, kode, email, atau telepon..."
                            class="h-10 w-full rounded-sm border-slate-300 pl-9 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                    </div>
                    <button
                        type="submit"
                        class="h-10 rounded-sm border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Cari
                    </button>
                    <button
                        v-if="filters.search"
                        type="button"
                        class="h-10 rounded-sm border border-slate-300 bg-slate-50 px-3 text-sm text-slate-600 transition-colors duration-150 hover:bg-slate-100"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('settings.company.create')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                >
                    + Tambah Perusahaan
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Perusahaan</th>
                            <th class="px-4">Kontak</th>
                            <th class="px-4">NPWP</th>
                            <th class="px-4">Timezone</th>
                            <th class="px-4 text-right">Jabatan</th>
                            <th class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!companies.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data perusahaan.</td>
                        </tr>
                        <tr
                            v-for="company in companies.data"
                            :key="company.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ company.name }}</p>
                                <p v-if="company.code" class="text-xs text-slate-500">{{ company.code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-slate-700">{{ company.email || '-' }}</p>
                                <p v-if="company.phone" class="text-xs tabular-nums text-slate-500">{{ company.phone }}</p>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-slate-600">{{ company.npwp || '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                    {{ company.timezone }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ company.positions_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('settings.company.edit', company.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete(company)"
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
                    Menampilkan {{ companies.from || 0 }}–{{ companies.to || 0 }} dari {{ companies.total }} data
                </p>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, idx) in companies.links" :key="idx">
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
                <h2 class="text-base font-semibold text-slate-900">Hapus Perusahaan?</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus perusahaan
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
