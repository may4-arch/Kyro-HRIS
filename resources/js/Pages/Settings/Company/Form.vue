<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    company: { type: Object, default: null },
    timezones: { type: Object, default: () => ({ 'Asia/Jakarta': 'WIB (Asia/Jakarta)' }) },
});

const isEdit = computed(() => Boolean(props.company));
const pageTitle = computed(() => (isEdit.value ? 'Edit Perusahaan' : 'Tambah Perusahaan'));

const form = useForm({
    name: props.company?.name ?? '',
    code: props.company?.code ?? '',
    email: props.company?.email ?? '',
    phone: props.company?.phone ?? '',
    npwp: props.company?.npwp ?? '',
    timezone: props.company?.timezone ?? 'Asia/Jakarta',
    address: props.company?.address ?? '',
});

const submit = () => {
    if (isEdit.value) {
        form.put(route('settings.company.update', props.company.id));
    } else {
        form.post(route('settings.company.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('settings.company')"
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
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="name" value="Nama Perusahaan" />
                        <TextInput
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Contoh: PT Kyro Indonesia"
                            required
                            autofocus
                        />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="code" value="Kode Perusahaan (opsional)" />
                        <TextInput
                            id="code"
                            v-model="form.code"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Contoh: KYRO-ID"
                        />
                        <InputError class="mt-1" :message="form.errors.code" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="email" value="Email (opsional)" />
                        <TextInput
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="mt-1 block w-full"
                            placeholder="hr@perusahaan.com"
                        />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="phone" value="No. Telepon (opsional)" />
                        <TextInput
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            class="mt-1 block w-full tabular-nums"
                            placeholder="021-1234567"
                        />
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="npwp" value="NPWP (opsional)" />
                        <TextInput
                            id="npwp"
                            v-model="form.npwp"
                            type="text"
                            class="mt-1 block w-full tabular-nums"
                            placeholder="00.000.000.0-000.000"
                        />
                        <InputError class="mt-1" :message="form.errors.npwp" />
                    </div>

                    <div>
                        <InputLabel for="timezone" value="Zona Waktu" />
                        <select
                            id="timezone"
                            v-model="form.timezone"
                            required
                            class="mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        >
                            <option v-for="(label, key) in timezones" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.timezone" />
                    </div>
                </div>

                <div>
                    <InputLabel for="address" value="Alamat (opsional)" />
                    <textarea
                        id="address"
                        v-model="form.address"
                        rows="3"
                        class="mt-1 block w-full rounded-sm border-slate-300 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        placeholder="Alamat lengkap perusahaan"
                    />
                    <InputError class="mt-1" :message="form.errors.address" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="route('settings.company')"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="form.processing">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Perusahaan' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
