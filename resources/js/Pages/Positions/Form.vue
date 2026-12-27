<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    mode: { type: String, default: 'position' },
    position: { type: Object, default: null },
    criterion: { type: Object, default: null },
    companies: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    defaultCompanyId: { type: [Number, String], default: null },
    defaultPositionId: { type: [Number, String], default: null },
});

const isEdit = computed(() =>
    props.mode === 'criteria' ? Boolean(props.criterion) : Boolean(props.position),
);

const pageTitle = computed(() => {
    if (props.mode === 'criteria') {
        return isEdit.value ? 'Edit Kriteria Penilaian' : 'Tambah Kriteria Penilaian';
    }

    return isEdit.value ? 'Edit Jabatan' : 'Tambah Jabatan';
});

const backUrl = computed(() =>
    route('positions.index', props.mode === 'criteria' ? { tab: 'criteria' } : {}),
);

const positionForm = useForm({
    company_id: String(props.position?.company_id ?? props.defaultCompanyId ?? ''),
    name: props.position?.name ?? '',
    attendance_penalty:
        props.position?.attendance_penalty !== undefined && props.position?.attendance_penalty !== null
            ? String(props.position.attendance_penalty)
            : '',
    day_penalty:
        props.position?.day_penalty !== undefined && props.position?.day_penalty !== null
            ? String(props.position.day_penalty)
            : '',
});

const criterionForm = useForm({
    position_id: String(props.criterion?.position_id ?? props.defaultPositionId ?? ''),
    name: props.criterion?.name ?? '',
    weight: props.criterion?.weight !== undefined && props.criterion?.weight !== null ? String(props.criterion.weight) : '',
});

const remainingWeight = computed(() => {
    const selected = props.positions.find((pos) => String(pos.id) === String(criterionForm.position_id));

    if (!selected) {
        return null;
    }

    let used = Number(selected.total_weight || 0);

    if (props.criterion && String(props.criterion.position_id) === String(selected.id)) {
        used -= Number(props.criterion.weight || 0);
    }

    return Math.max(0, Math.round((100 - used) * 100) / 100);
});

const formatPercent = (value) => `${Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })}%`;

const submitPosition = () => {
    if (isEdit.value) {
        positionForm.put(route('positions.update', props.position.id));
    } else {
        positionForm.post(route('positions.store'));
    }
};

const submitCriterion = () => {
    if (isEdit.value) {
        criterionForm.put(route('positions.criteria.update', props.criterion.id));
    } else {
        criterionForm.post(route('positions.criteria.store'));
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

        <div class="max-w-2xl rounded-sm border border-slate-200 bg-white p-6">
            <template v-if="mode === 'position'">
                <div
                    v-if="!companies.length"
                    class="mb-5 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
                >
                    Belum ada data perusahaan. Tambahkan perusahaan terlebih dahulu sebelum membuat jabatan.
                </div>

                <form class="space-y-4" @submit.prevent="submitPosition">
                    <div>
                        <InputLabel for="company_id" value="Perusahaan" />
                        <select
                            id="company_id"
                            v-model="positionForm.company_id"
                            required
                            :disabled="!companies.length"
                            class="mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-slate-400"
                        >
                            <option value="" disabled>Pilih perusahaan</option>
                            <option v-for="company in companies" :key="company.id" :value="String(company.id)">
                                {{ company.name }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="positionForm.errors.company_id" />
                    </div>

                    <div>
                        <InputLabel for="name" value="Nama Jabatan" />
                        <TextInput
                            id="name"
                            v-model="positionForm.name"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Contoh: Supervisor Operasional"
                            required
                            autofocus
                        />
                        <InputError class="mt-1" :message="positionForm.errors.name" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="attendance_penalty" value="Attendance Penalty (%)" />
                            <TextInput
                                id="attendance_penalty"
                                v-model="positionForm.attendance_penalty"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                class="mt-1 block w-full tabular-nums"
                                placeholder="Contoh: 5"
                                :required="positionForm.day_penalty !== ''"
                            />
                            <InputError class="mt-1" :message="positionForm.errors.attendance_penalty" />
                        </div>

                        <div>
                            <InputLabel for="day_penalty" value="Day Penalty (Hari)" />
                            <TextInput
                                id="day_penalty"
                                v-model="positionForm.day_penalty"
                                type="number"
                                step="1"
                                min="1"
                                max="365"
                                class="mt-1 block w-full tabular-nums"
                                placeholder="Contoh: 3"
                                :required="positionForm.attendance_penalty !== ''"
                            />
                            <InputError class="mt-1" :message="positionForm.errors.day_penalty" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                        <Link
                            :href="backUrl"
                            class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <PrimaryButton :disabled="positionForm.processing || !companies.length">
                            {{ isEdit ? 'Simpan Perubahan' : 'Simpan Jabatan' }}
                        </PrimaryButton>
                    </div>
                </form>
            </template>

            <template v-else>
                <div
                    v-if="!positions.length"
                    class="mb-5 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
                >
                    Belum ada data jabatan. Tambahkan jabatan terlebih dahulu sebelum membuat kriteria penilaian.
                </div>

                <form class="space-y-4" @submit.prevent="submitCriterion">
                    <div>
                        <InputLabel for="position_id" value="Jabatan" />
                        <select
                            id="position_id"
                            v-model="criterionForm.position_id"
                            required
                            :disabled="!positions.length"
                            class="mt-1 h-10 w-full rounded-sm border-slate-300 text-sm text-slate-900 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-slate-400"
                        >
                            <option value="" disabled>Pilih jabatan</option>
                            <option v-for="pos in positions" :key="pos.id" :value="String(pos.id)">
                                {{ pos.name }} (terpakai {{ formatPercent(pos.total_weight) }})
                            </option>
                        </select>
                        <InputError class="mt-1" :message="criterionForm.errors.position_id" />
                    </div>

                    <div>
                        <InputLabel for="criteria_name" value="Nama Kriteria Penilaian" />
                        <TextInput
                            id="criteria_name"
                            v-model="criterionForm.name"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Contoh: Kedisiplinan, Target Penjualan"
                            required
                            autofocus
                        />
                        <InputError class="mt-1" :message="criterionForm.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="weight" value="Bobot (%)" />
                        <TextInput
                            id="weight"
                            v-model="criterionForm.weight"
                            type="number"
                            step="0.01"
                            min="0.01"
                            max="100"
                            class="mt-1 block w-full tabular-nums"
                            placeholder="Contoh: 30"
                            required
                        />
                        <p v-if="remainingWeight !== null" class="mt-1 text-xs tabular-nums text-slate-500">
                            Sisa bobot tersedia: {{ formatPercent(remainingWeight) }}
                        </p>
                        <InputError class="mt-1" :message="criterionForm.errors.weight" />
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                        <Link
                            :href="backUrl"
                            class="inline-flex h-10 items-center rounded-sm border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <PrimaryButton :disabled="criterionForm.processing || !positions.length">
                            {{ isEdit ? 'Simpan Perubahan' : 'Simpan Kriteria' }}
                        </PrimaryButton>
                    </div>
                </form>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
