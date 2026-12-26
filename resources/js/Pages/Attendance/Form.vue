<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    attendance: { type: Object, default: null },
    employees: { type: Array, default: () => [] },
    statuses: { type: Object, default: () => ({}) },
});

const isEdit = computed(() => Boolean(props.attendance));
const pageTitle = computed(() => (isEdit.value ? 'Edit Absensi' : 'Tambah Absensi'));

const extractTime = (value) => (value && String(value).length >= 16 ? String(value).slice(11, 16) : '');
const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    employee_id: props.attendance?.employee_id ? String(props.attendance.employee_id) : '',
    date: props.attendance?.date ?? today,
    clock_in: extractTime(props.attendance?.clock_in),
    clock_out: extractTime(props.attendance?.clock_out),
    status: props.attendance?.status ?? 'hadir',
    note: props.attendance?.note ?? '',
});

const selectClass =
    'mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-slate-400';

const submit = () => {
    if (isEdit.value) {
        form.put(route('attendances.update', props.attendance.id));
    } else {
        form.post(route('attendances.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('attendances.index')"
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
                v-if="!employees.length"
                class="mb-5 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            >
                Belum ada data karyawan. Tambahkan karyawan terlebih dahulu.
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <InputLabel for="employee_id" value="Karyawan" />
                    <select id="employee_id" v-model="form.employee_id" required :disabled="!employees.length" :class="selectClass">
                        <option value="" disabled>Pilih karyawan</option>
                        <option v-for="emp in employees" :key="emp.id" :value="String(emp.id)">
                            {{ emp.name }} {{ emp.external_id ? `(${emp.external_id})` : '' }}
                        </option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.employee_id" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="date" value="Tanggal" />
                        <TextInput id="date" v-model="form.date" type="date" class="mt-1 block w-full tabular-nums" required />
                        <InputError class="mt-1" :message="form.errors.date" />
                    </div>

                    <div>
                        <InputLabel for="status" value="Status" />
                        <select id="status" v-model="form.status" required :class="selectClass">
                            <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.status" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="clock_in" value="Clock In (opsional)" />
                        <TextInput id="clock_in" v-model="form.clock_in" type="time" class="mt-1 block w-full tabular-nums" />
                        <InputError class="mt-1" :message="form.errors.clock_in" />
                    </div>

                    <div>
                        <InputLabel for="clock_out" value="Clock Out (opsional)" />
                        <TextInput id="clock_out" v-model="form.clock_out" type="time" class="mt-1 block w-full tabular-nums" />
                        <InputError class="mt-1" :message="form.errors.clock_out" />
                    </div>
                </div>

                <div>
                    <InputLabel for="note" value="Catatan (opsional)" />
                    <textarea
                        id="note"
                        v-model="form.note"
                        rows="3"
                        class="mt-1 block w-full rounded-sm border-slate-300 text-sm text-slate-900 placeholder-slate-400 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                        placeholder="Keterangan izin, sakit, cuti, atau koreksi jam"
                    />
                    <InputError class="mt-1" :message="form.errors.note" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="route('attendances.index')"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="form.processing || !employees.length">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Absensi' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
