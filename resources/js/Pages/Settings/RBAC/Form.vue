<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    mode: { type: String, required: true },
    role: { type: Object, default: null },
    editUser: { type: Object, default: null },
    roles: { type: Array, default: () => [] },
    availablePermissions: { type: Object, default: () => ({}) },
});

const isEdit = computed(() => (props.mode === 'role' ? Boolean(props.role) : Boolean(props.editUser)));

const pageTitle = computed(() => {
    if (props.mode === 'role') {
        return isEdit.value ? 'Edit Role' : 'Tambah Role';
    }

    return isEdit.value ? 'Edit User' : 'Tambah User';
});

const backUrl = computed(() => route('settings.roles', props.mode === 'user' ? { tab: 'users' } : {}));

const roleForm = useForm({
    display_name: props.role?.display_name || '',
    name: props.role?.name || '',
    description: props.role?.description || '',
    permissions: Array.isArray(props.role?.permissions) ? [...props.role.permissions] : [],
});

const nameTouched = ref(Boolean(props.role?.name));

watch(
    () => roleForm.display_name,
    (value) => {
        if (!isEdit.value && !nameTouched.value) {
            roleForm.name = value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '_')
                .replace(/^_+|_+$/g, '');
        }
    },
);

const groupedPermissions = computed(() => {
    const groups = [];
    const indexMap = new Map();

    for (const [key, label] of Object.entries(props.availablePermissions)) {
        const separator = ' - ';
        const hasSeparator = label.includes(separator);
        const [moduleName, actionLabel] = hasSeparator
            ? label.split(separator, 2)
            : [label, 'Akses'];

        if (!indexMap.has(moduleName)) {
            indexMap.set(moduleName, groups.length);
            groups.push({ name: moduleName, items: [] });
        }

        groups[indexMap.get(moduleName)].items.push({ key, label: actionLabel });
    }

    return groups;
});

const hasWildcard = computed(() => roleForm.permissions.includes('*'));

const toggleWildcard = (event) => {
    roleForm.permissions = event.target.checked ? ['*'] : [];
};

const isGroupAllSelected = (items) =>
    hasWildcard.value || items.every((item) => roleForm.permissions.includes(item.key));

const toggleGroup = (items, checked) => {
    if (hasWildcard.value) {
        return;
    }

    const keys = items.map((item) => item.key);
    const remaining = roleForm.permissions.filter((key) => !keys.includes(key));

    roleForm.permissions = checked ? [...remaining, ...keys] : remaining;
};

const userForm = useForm({
    name: props.editUser?.name || '',
    email: props.editUser?.email || '',
    phone_number: props.editUser?.phone_number || '',
    role_id: props.editUser?.role_id ? String(props.editUser.role_id) : '',
    is_active: props.editUser ? Boolean(props.editUser.is_active) : true,
    password: '',
    password_confirmation: '',
});

const permissionError = computed(() => roleForm.errors.permissions || roleForm.errors['permissions.0']);

const submitRole = () => {
    if (isEdit.value) {
        roleForm.put(route('settings.roles.update', props.role.id));
    } else {
        roleForm.post(route('settings.roles.store'));
    }
};

const submitUser = () => {
    if (isEdit.value) {
        userForm.put(route('settings.users.update', props.editUser.id), {
            onFinish: () => userForm.reset('password', 'password_confirmation'),
        });
    } else {
        userForm.post(route('settings.users.store'), {
            onFinish: () => userForm.reset('password', 'password_confirmation'),
        });
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="backUrl"
                    class="rounded-sm border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                >
                    &lt; Kembali
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-semibold leading-tight text-slate-900">{{ pageTitle }}</h1>
                </div>
            </div>
        </template>

        <div class="max-w-3xl rounded-sm border border-slate-200 bg-white p-6">
            <form v-if="mode === 'role'" class="space-y-5" @submit.prevent="submitRole">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="display_name" value="Nama Tampilan" />
                        <TextInput
                            id="display_name"
                            v-model="roleForm.display_name"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Contoh: Supervisor"
                            required
                            autofocus
                        />
                        <InputError class="mt-1" :message="roleForm.errors.display_name" />
                    </div>

                    <div>
                        <InputLabel for="name" value="Slug / Kode Role" />
                        <TextInput
                            id="name"
                            v-model="roleForm.name"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="contoh: spv"
                            required
                            @input="nameTouched = true"
                        />
                        <InputError class="mt-1" :message="roleForm.errors.name" />
                    </div>
                </div>

                <div>
                    <InputLabel for="description" value="Deskripsi (opsional)" />
                    <textarea
                        id="description"
                        v-model="roleForm.description"
                        rows="2"
                        class="mt-1 block w-full rounded-sm border-slate-300 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        placeholder="Deskripsi singkat tanggung jawab role"
                    />
                    <InputError class="mt-1" :message="roleForm.errors.description" />
                </div>

                <div class="border-t border-slate-200 pt-5">
                    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Permissions</h2>
                            <p class="text-xs text-slate-500">Pilih hak akses yang dimiliki role ini.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-sm border border-primary/30 bg-primary-soft px-3 py-1.5 text-xs font-medium text-primary">
                            <input
                                type="checkbox"
                                :checked="hasWildcard"
                                class="rounded-sm border-primary text-primary focus:ring-primary"
                                @change="toggleWildcard"
                            />
                            Full Access (*)
                        </label>
                    </div>

                    <div class="overflow-hidden rounded-sm border border-slate-200">
                        <div class="hidden grid-cols-12 border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-600 sm:grid">
                            <div class="col-span-4">Modul</div>
                            <div class="col-span-8">Hak Akses</div>
                        </div>

                        <div class="divide-y divide-slate-200">
                            <div
                                v-for="group in groupedPermissions"
                                :key="group.name"
                                class="grid grid-cols-1 gap-2 px-4 py-3 transition-colors duration-150 sm:grid-cols-12 sm:items-center"
                                :class="hasWildcard ? 'bg-slate-50/70' : 'bg-white hover:bg-slate-50/70'"
                            >
                                <div class="sm:col-span-4">
                                    <label
                                        v-if="group.items.length > 1"
                                        class="inline-flex items-center gap-2 text-xs font-semibold"
                                        :class="hasWildcard ? 'cursor-not-allowed text-slate-400' : 'cursor-pointer text-slate-800'"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="isGroupAllSelected(group.items)"
                                            :disabled="hasWildcard"
                                            class="rounded-sm border-slate-300 text-primary focus:ring-primary disabled:opacity-50"
                                            @change="toggleGroup(group.items, $event.target.checked)"
                                        />
                                        <span>{{ group.name }}</span>
                                    </label>
                                    <span
                                        v-else
                                        class="text-xs font-semibold"
                                        :class="hasWildcard ? 'text-slate-400' : 'text-slate-800'"
                                    >
                                        {{ group.name }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap gap-x-5 gap-y-2 sm:col-span-8">
                                    <label
                                        v-for="item in group.items"
                                        :key="item.key"
                                        class="inline-flex items-center gap-2 text-xs"
                                        :class="hasWildcard ? 'cursor-not-allowed text-slate-400' : 'cursor-pointer text-slate-700'"
                                    >
                                        <input
                                            v-model="roleForm.permissions"
                                            type="checkbox"
                                            :value="item.key"
                                            :disabled="hasWildcard"
                                            class="rounded-sm border-slate-300 text-primary focus:ring-primary disabled:opacity-50"
                                        />
                                        <span>{{ item.label }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="permissionError" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="backUrl"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="roleForm.processing">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Role' }}
                    </PrimaryButton>
                </div>
            </form>

            <form v-else class="space-y-4" @submit.prevent="submitUser">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="user_name" value="Nama Lengkap" />
                        <TextInput
                            id="user_name"
                            v-model="userForm.name"
                            type="text"
                            class="mt-1 block w-full"
                            required
                            autofocus
                        />
                        <InputError class="mt-1" :message="userForm.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="user_email" value="Email" />
                        <TextInput
                            id="user_email"
                            v-model="userForm.email"
                            type="email"
                            class="mt-1 block w-full"
                            required
                        />
                        <InputError class="mt-1" :message="userForm.errors.email" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="user_phone" value="No. Telepon (opsional)" />
                        <TextInput
                            id="user_phone"
                            v-model="userForm.phone_number"
                            type="tel"
                            inputmode="numeric"
                            class="mt-1 block w-full"
                        />
                        <InputError class="mt-1" :message="userForm.errors.phone_number" />
                    </div>

                    <div>
                        <InputLabel for="user_role" value="Role" />
                        <select
                            id="user_role"
                            v-model="userForm.role_id"
                            required
                            class="mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        >
                            <option value="" disabled>Pilih role</option>
                            <option v-for="item in roles" :key="item.id" :value="String(item.id)">
                                {{ item.display_name }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="userForm.errors.role_id" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="user_password" :value="isEdit ? 'Password Baru (opsional)' : 'Password'" />
                        <TextInput
                            id="user_password"
                            v-model="userForm.password"
                            type="password"
                            class="mt-1 block w-full"
                            :required="!isEdit"
                            autocomplete="new-password"
                        />
                        <p v-if="isEdit" class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengubah password.</p>
                        <InputError class="mt-1" :message="userForm.errors.password" />
                    </div>

                    <div>
                        <InputLabel for="user_password_confirmation" value="Konfirmasi Password" />
                        <TextInput
                            id="user_password_confirmation"
                            v-model="userForm.password_confirmation"
                            type="password"
                            class="mt-1 block w-full"
                            :required="!isEdit"
                            autocomplete="new-password"
                        />
                        <InputError class="mt-1" :message="userForm.errors.password_confirmation" />
                    </div>
                </div>

                <div class="pt-1">
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <Checkbox v-model:checked="userForm.is_active" />
                        <span class="text-sm text-slate-700">Akun aktif</span>
                    </label>
                    <InputError class="mt-1" :message="userForm.errors.is_active" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="backUrl"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="userForm.processing">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan User' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
