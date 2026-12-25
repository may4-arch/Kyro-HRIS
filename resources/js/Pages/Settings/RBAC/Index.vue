<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    roles: { type: Object, required: true },
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', tab: 'roles' }) },
    availablePermissions: { type: Object, default: () => ({}) },
});

const activeTab = ref(props.filters.tab === 'users' ? 'users' : 'roles');
const search = ref(props.filters.search || '');
const deleteTarget = ref(null);
const deleting = ref(false);

watch(
    () => props.filters,
    (val) => {
        activeTab.value = val?.tab === 'users' ? 'users' : 'roles';
        search.value = val?.search || '';
    },
);

const currentPaginator = computed(() => (activeTab.value === 'users' ? props.users : props.roles));

const visit = (params) => {
    router.get(route('settings.roles'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const switchTab = (tab) => {
    activeTab.value = tab;
    search.value = '';
    visit({ tab });
};

const submitSearch = () => {
    visit({
        tab: activeTab.value,
        search: search.value.trim() || undefined,
    });
};

const resetSearch = () => {
    search.value = '';
    visit({ tab: activeTab.value });
};

const isWildcard = (permissions) => Array.isArray(permissions) && permissions.includes('*');

const permissionLabel = (key) => props.availablePermissions[key] || key;

const visiblePermissions = (permissions) => (Array.isArray(permissions) ? permissions.slice(0, 3) : []);

const extraPermissionCount = (permissions) =>
    Array.isArray(permissions) && permissions.length > 3 ? permissions.length - 3 : 0;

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
    const url = type === 'role' ? route('settings.roles.destroy', item.id) : route('settings.users.destroy', item.id);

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
    <Head title="User & Role (RBAC)" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">User &amp; Role (RBAC)</h1>
            <p class="truncate text-xs text-slate-500">Kelola role, hak akses permissions, dan akun pengguna.</p>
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
                    :class="activeTab === 'roles' ? 'border-primary text-primary' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    @click="switchTab('roles')"
                >
                    Role &amp; Permissions
                    <span class="ml-1.5 rounded-sm bg-slate-100 px-1.5 py-0.5 text-[11px] tabular-nums text-slate-600">{{ roles.total }}</span>
                </button>
                <button
                    type="button"
                    class="-mb-px border-b-2 px-4 py-3 text-sm font-medium transition-colors duration-150"
                    :class="activeTab === 'users' ? 'border-primary text-primary' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    @click="switchTab('users')"
                >
                    Users
                    <span class="ml-1.5 rounded-sm bg-slate-100 px-1.5 py-0.5 text-[11px] tabular-nums text-slate-600">{{ users.total }}</span>
                </button>
            </div>

            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <form class="flex w-full max-w-md items-center gap-2" @submit.prevent="submitSearch">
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
                            :placeholder="activeTab === 'roles' ? 'Cari nama role...' : 'Cari nama, email, atau no. telepon...'"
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
                        @click="resetSearch"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    v-if="activeTab === 'roles'"
                    :href="route('settings.roles.create')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                >
                    + Tambah Role
                </Link>
                <Link
                    v-else
                    :href="route('settings.users.create')"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                >
                    + Tambah User
                </Link>
            </div>

            <div v-if="activeTab === 'roles'" class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                        <tr>
                            <th class="h-10 px-4">Role</th>
                            <th class="px-4">Deskripsi</th>
                            <th class="px-4">Permissions</th>
                            <th class="px-4 text-right">Total User</th>
                            <th class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!roles.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data role.</td>
                        </tr>
                        <tr
                            v-for="role in roles.data"
                            :key="role.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ role.display_name }}</p>
                                <p class="text-xs text-slate-500">{{ role.name }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ role.description || '-' }}</td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="isWildcard(role.permissions)"
                                    class="inline-block rounded-sm bg-primary-soft px-2 py-0.5 text-xs font-medium text-primary"
                                >
                                    Full Access (*)
                                </span>
                                <div v-else-if="role.permissions?.length" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="perm in visiblePermissions(role.permissions)"
                                        :key="perm"
                                        class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs text-slate-700"
                                    >
                                        {{ permissionLabel(perm) }}
                                    </span>
                                    <span
                                        v-if="extraPermissionCount(role.permissions) > 0"
                                        class="rounded-sm bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 tabular-nums"
                                    >
                                        +{{ extraPermissionCount(role.permissions) }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-slate-400">-</span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ role.users_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('settings.roles.edit', role.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete('role', role)"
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
                            <th class="h-10 px-4">Pengguna</th>
                            <th class="px-4">No. Telepon</th>
                            <th class="px-4">Role</th>
                            <th class="px-4">Status</th>
                            <th class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!users.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data user.</td>
                        </tr>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded bg-primary-soft text-xs font-semibold uppercase text-primary">
                                        {{ user.name.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ user.name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ user.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-slate-600">{{ user.phone_number || '-' }}</td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="user.role"
                                    class="rounded-sm bg-primary-soft px-2 py-0.5 text-xs font-medium text-primary"
                                >
                                    {{ user.role.display_name }}
                                </span>
                                <span v-else class="text-xs text-slate-400">Belum ditetapkan</span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-sm px-2 py-0.5 text-xs font-medium"
                                    :class="user.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                >
                                    {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('settings.users.edit', user.id)"
                                    class="mr-3 text-xs font-medium text-primary hover:text-primary-hover"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-red-700 hover:text-red-800"
                                    @click="askDelete('user', user)"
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
                    Hapus {{ deleteTarget?.type === 'role' ? 'Role' : 'User' }}?
                </h2>
                <p class="mt-2 text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus
                    <span class="font-medium text-slate-900">
                        {{ deleteTarget?.type === 'role' ? deleteTarget?.item?.display_name : deleteTarget?.item?.name }}
                    </span>?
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
