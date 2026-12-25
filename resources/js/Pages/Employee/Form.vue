<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    employee: { type: Object, default: null },
    positions: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    statuses: { type: Object, default: () => ({}) },
    contractTypes: { type: Object, default: () => ({}) },
    salaryTypes: { type: Object, default: () => ({}) },
});

const isEdit = computed(() => Boolean(props.employee));
const pageTitle = computed(() => (isEdit.value ? 'Edit Karyawan' : 'Tambah Karyawan'));

const form = useForm({
    name: props.employee?.name ?? '',
    external_id: props.employee?.external_id ? String(props.employee.external_id) : '',
    position_id: props.employee?.position_id ? String(props.employee.position_id) : '',
    user_id: props.employee?.user_id ? String(props.employee.user_id) : '',
    phone: props.employee?.phone ?? '',
    address: props.employee?.address ?? '',
    join_date: props.employee?.join_date ?? '',
    contract_type: props.employee?.contract_type ?? 'pkwt',
    salary_type: props.employee?.salary_type ?? 'bulanan',
    salary_rate: String(props.employee?.salary_rate ?? '0'),
    bank_name: props.employee?.bank_name ?? '',
    bank_account_number: props.employee?.bank_account_number ?? '',
    status: props.employee?.status ?? 'active',
});

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const salaryPreview = computed(() => {
    const parsed = Number(form.salary_rate);

    return Number.isFinite(parsed) && parsed >= 0 ? currency.format(parsed) : '-';
});

const selectClass =
    'mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary';

const submit = () => {
    if (isEdit.value) {
        form.put(route('employees.update', props.employee.id));
    } else {
        form.post(route('employees.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('employees.index')"
                    class="rounded-sm border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                >
                    &lt; Kembali
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-semibold leading-tight text-slate-900">{{ pageTitle }}</h1>
                </div>
            </div>
        </template>

        <form class="max-w-3xl space-y-5" @submit.prevent="submit">
            <section class="rounded-sm border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-[15px] font-semibold text-slate-900">Data Pribadi</h2>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="name" value="Nama Lengkap" />
                            <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus />
                            <InputError class="mt-1" :message="form.errors.name" />
                        </div>

                        <div>
                            <InputLabel for="external_id" value="ID Eksternal (opsional)" />
                            <TextInput
                                id="external_id"
                                v-model="form.external_id"
                                type="text"
                                class="mt-1 block w-full tabular-nums"
                                placeholder="ID/PIN dari sistem absensi"
                            />
                            <InputError class="mt-1" :message="form.errors.external_id" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="phone" value="No. Telepon (opsional)" />
                            <TextInput id="phone" v-model="form.phone" type="tel" class="mt-1 block w-full tabular-nums" />
                            <InputError class="mt-1" :message="form.errors.phone" />
                        </div>

                        <div>
                            <InputLabel for="user_id" value="Akun Login (opsional)" />
                            <select id="user_id" v-model="form.user_id" :class="selectClass">
                                <option value="">Tanpa akun login</option>
                                <option v-for="user in users" :key="user.id" :value="String(user.id)">
                                    {{ user.name }} ({{ user.email }})
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.user_id" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="address" value="Alamat (opsional)" />
                        <textarea
                            id="address"
                            v-model="form.address"
                            rows="2"
                            class="mt-1 block w-full rounded-sm border-slate-300 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        />
                        <InputError class="mt-1" :message="form.errors.address" />
                    </div>
                </div>
            </section>

            <section class="rounded-sm border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-[15px] font-semibold text-slate-900">Kepegawaian</h2>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="position_id" value="Jabatan (opsional)" />
                            <select id="position_id" v-model="form.position_id" :class="selectClass">
                                <option value="">Belum ditetapkan</option>
                                <option v-for="position in positions" :key="position.id" :value="String(position.id)">
                                    {{ position.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.position_id" />
                        </div>

                        <div>
                            <InputLabel for="join_date" value="Tanggal Masuk (opsional)" />
                            <TextInput id="join_date" v-model="form.join_date" type="date" class="mt-1 block w-full tabular-nums" />
                            <InputError class="mt-1" :message="form.errors.join_date" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="contract_type" value="Jenis Kontrak" />
                            <select id="contract_type" v-model="form.contract_type" required :class="selectClass">
                                <option v-for="(label, key) in contractTypes" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.contract_type" />
                        </div>

                        <div>
                            <InputLabel for="status" value="Status" />
                            <select id="status" v-model="form.status" required :class="selectClass">
                                <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.status" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-sm border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-[15px] font-semibold text-slate-900">Gaji &amp; Rekening</h2>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="salary_type" value="Skema Gaji" />
                            <select id="salary_type" v-model="form.salary_type" required :class="selectClass">
                                <option v-for="(label, key) in salaryTypes" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.salary_type" />
                        </div>

                        <div>
                            <InputLabel
                                for="salary_rate"
                                :value="form.salary_type === 'harian' ? 'Gaji Harian' : 'Gaji Bulanan'"
                            />
                            <TextInput
                                id="salary_rate"
                                v-model="form.salary_rate"
                                type="number"
                                step="0.01"
                                min="0"
                                class="mt-1 block w-full tabular-nums"
                                required
                            />
                            <p class="mt-1 text-xs tabular-nums text-slate-500">Pratinjau: {{ salaryPreview }}</p>
                            <InputError class="mt-1" :message="form.errors.salary_rate" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="bank_name" value="Nama Bank (opsional)" />
                            <TextInput id="bank_name" v-model="form.bank_name" type="text" class="mt-1 block w-full" />
                            <InputError class="mt-1" :message="form.errors.bank_name" />
                        </div>

                        <div>
                            <InputLabel for="bank_account_number" value="No. Rekening (opsional)" />
                            <TextInput
                                id="bank_account_number"
                                v-model="form.bank_account_number"
                                type="text"
                                class="mt-1 block w-full tabular-nums"
                            />
                            <InputError class="mt-1" :message="form.errors.bank_account_number" />
                        </div>
                    </div>
                </div>
            </section>

            <div class="flex items-center justify-end gap-2">
                <Link
                    :href="route('employees.index')"
                    class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    Batal
                </Link>
                <PrimaryButton :disabled="form.processing">
                    {{ isEdit ? 'Simpan Perubahan' : 'Simpan Karyawan' }}
                </PrimaryButton>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
