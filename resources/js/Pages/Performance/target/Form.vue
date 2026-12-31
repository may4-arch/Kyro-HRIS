<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    target: { type: Object, default: null },
    positions: { type: Array, default: () => [] },
    apiSources: { type: Object, default: () => ({}) },
    positionApiSources: { type: Object, default: () => ({}) },
    positionApiDefaults: { type: Object, default: () => ({}) },
    defaultStartDate: { type: String, default: '' },
    defaultEndDate: { type: String, default: '' },
});

const isEdit = computed(() => Boolean(props.target));
const pageTitle = computed(() => (isEdit.value ? 'Edit Target KPI' : 'Tambah Target KPI'));

const form = useForm({
    position_id: props.target?.position_id ? String(props.target.position_id) : '',
    start_date: props.target?.start_date ?? props.defaultStartDate,
    end_date: props.target?.end_date ?? props.defaultEndDate,
    target_name: props.target?.target_name ?? '',
    api_source: props.target?.api_source ?? '',
    target_value: props.target?.target_value !== undefined && props.target?.target_value !== null ? String(props.target.target_value) : '',
});

const filteredApiSources = computed(() => {
    if (!form.position_id) {
        return [];
    }

    const keys = props.positionApiSources[form.position_id] || Object.keys(props.apiSources);

    return keys
        .filter((key) => Boolean(props.apiSources[key]))
        .map((key) => ({ key, ...props.apiSources[key] }));
});

watch(
    () => form.position_id,
    (posId) => {
        if (!posId) {
            form.api_source = '';
            return;
        }

        const allowed = props.positionApiSources[posId] || [];

        if (!allowed.includes(form.api_source)) {
            form.api_source = props.positionApiDefaults[posId] || allowed[0] || '';
        }
    },
);

const selectedUnitLabel = computed(() => {
    const unit = props.apiSources[form.api_source]?.unit;
    if (unit === 'count') { return 'Satuan: Jumlah transaksi / invoice'; }
    if (unit === 'qty') { return 'Satuan: Total kuantitas (Qty)'; }
    return 'Satuan: Rupiah (Rp)';
});

const targetPlaceholder = computed(() => {
    const unit = props.apiSources[form.api_source]?.unit;
    return unit === 'currency' ? 'Contoh: 50000000' : 'Contoh: 25';
});

const selectClass =
    'mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-slate-400';

const submit = () => {
    if (isEdit.value) {
        form.put(route('kpi-targets.update', props.target.id));
    } else {
        form.post(route('kpi-targets.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('kpi-targets.index')"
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
                v-if="!positions.length"
                class="mb-5 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            >
                Belum ada data jabatan. Tambahkan jabatan terlebih dahulu sebelum membuat target KPI.
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <InputLabel for="position_id" value="Jabatan" />
                    <select id="position_id" v-model="form.position_id" required :disabled="!positions.length" :class="selectClass">
                        <option value="" disabled>Pilih jabatan</option>
                        <option v-for="pos in positions" :key="pos.id" :value="String(pos.id)">{{ pos.name }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.position_id" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="start_date" value="Start Date" />
                        <TextInput id="start_date" v-model="form.start_date" type="date" class="mt-1 block w-full tabular-nums" required />
                        <InputError class="mt-1" :message="form.errors.start_date" />
                    </div>

                    <div>
                        <InputLabel for="end_date" value="End Date" />
                        <TextInput id="end_date" v-model="form.end_date" type="date" class="mt-1 block w-full tabular-nums" required />
                        <InputError class="mt-1" :message="form.errors.end_date" />
                    </div>
                </div>

                <div>
                    <InputLabel for="target_name" value="Nama Target" />
                    <TextInput
                        id="target_name"
                        v-model="form.target_name"
                        type="text"
                        class="mt-1 block w-full"
                        placeholder="Contoh: Target Invoice Penjualan Kasir"
                        required
                    />
                    <InputError class="mt-1" :message="form.errors.target_name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="api_source" value="Sumber API Analisis" />
                        <select
                            id="api_source"
                            v-model="form.api_source"
                            required
                            :disabled="!form.position_id || !filteredApiSources.length"
                            :class="selectClass"
                        >
                            <option value="" disabled>Pilih jabatan terlebih dahulu</option>
                            <option v-for="source in filteredApiSources" :key="source.key" :value="source.key">
                                {{ source.label }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.api_source" />
                    </div>

                    <div>
                        <InputLabel for="target_value" value="Target Value" />
                        <TextInput
                            id="target_value"
                            v-model="form.target_value"
                            type="number"
                            step="0.01"
                            min="0.01"
                            class="mt-1 block w-full tabular-nums"
                            :placeholder="targetPlaceholder"
                            required
                        />
                        <p class="mt-1 text-xs text-slate-500">{{ selectedUnitLabel }}</p>
                        <InputError class="mt-1" :message="form.errors.target_value" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <Link
                        :href="route('kpi-targets.index')"
                        class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <PrimaryButton :disabled="form.processing || !positions.length">
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Target KPI' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
