<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    position: { type: Object, default: null },
    companies: { type: Array, default: () => [] },
    defaultCompanyId: { type: [Number, String], default: null },
});

const isEdit = computed(() => Boolean(props.position));
const pageTitle = computed(() => (isEdit.value ? 'Edit Jabatan' : 'Tambah Jabatan'));

const form = useForm({
    company_id: String(props.position?.company_id ?? props.defaultCompanyId ?? ''),
    name: props.position?.name ?? '',
    base_salary: String(props.position?.base_salary ?? '0'),
});

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const formattedPreview = computed(() => {
    const parsed = Number(form.base_salary);

    return Number.isFinite(parsed) && parsed >= 0 ? currency.format(parsed) : '-';
});

const submit = () => {
    if (isEdit.value) {
        form.put(route('positions.update', props.position.id));
    } else {
        form.post(route('positions.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('positions.index')"
                    class="rounded-sm border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                >
                    &lt; Kembali
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-semibold leading-tight text-slate-900">{{ pageTitle }}</h1>
                </div>
            </div>
        </template>

        <div class="max-w-2xl rounded-sm border border-slate-200 bg-white p-6">
            <div
                v-if="!companies.length"
                class="mb-5 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            >
                Belum ada data perusahaan. Tambahkan perusahaan terlebih dahulu sebelum membuat jabatan.
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <InputLabel for="company_id" value="Perusahaan" />
                    <select
                        id="company_id"
                        v-model="form.company_id"
                        required
                        :disabled="!companies.length"
                        class="mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-slate-400"
                    >
                        <option value="" disabled>Pilih perusahaan</option>
                        <option v-for="company in companies" :key="company.id" :value="String(company.id)">
                            {{ company.name }}
                        </option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.company_id" />
                </div>

                <div>
                    <InputLabel for="name" value="Nama Jabatan" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        placeholder="Contoh: Supervisor Operasional"
                        required
                        autofocus
                    />
                    <InputError class="mt-1" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="base_salary" value="Gaji Pokok" />
                    <TextInput
                        id="base_salary"
                        v-model="form.base_salary"
                        type="number"
                        step="0.01"
                        min="0"
                        class="mt-1 block w-full tabular-nums"
                        required
                    />
                    <p class="mt-1 text-xs tabular-nums text-slate-500">Pratinjau: {{ formattedPreview }}</p>
                    <InputError class="mt-1" :message="form.errors.base_salary" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="route('positions.index')"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="form.processing || !companies.length">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Jabatan' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
