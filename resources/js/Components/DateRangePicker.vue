<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    dateFrom: { type: String, default: '' },
    dateTo: { type: String, default: '' },
    today: { type: String, default: '' },
    allowAll: { type: Boolean, default: true },
});

const emit = defineEmits(['apply']);

const root = ref(null);
const open = ref(false);
const draftFrom = ref(props.dateFrom);
const draftTo = ref(props.dateTo);

const toLocalIso = (date) => {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
};

const baseToday = () => props.today || toLocalIso(new Date());

const parseLocalDate = (iso) => new Date(`${iso}T00:00:00`);

const formatShort = (iso) => {
    if (!iso) {
        return '';
    }

    return parseLocalDate(iso).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const displayLabel = computed(() => {
    const from = props.dateFrom;
    const to = props.dateTo;

    if (!from && !to) {
        return 'Semua Tanggal';
    }

    if (from && to && from === to) {
        return from === props.today ? `Hari Ini (${formatShort(from)})` : formatShort(from);
    }

    if (from && to) {
        return `${formatShort(from)} – ${formatShort(to)}`;
    }

    if (from) {
        return `Dari ${formatShort(from)}`;
    }

    return `Sampai ${formatShort(to)}`;
});

watch(
    () => [props.dateFrom, props.dateTo],
    ([from, to]) => {
        draftFrom.value = from || '';
        draftTo.value = to || '';
    },
);

const toggle = () => {
    if (!open.value) {
        draftFrom.value = props.dateFrom || '';
        draftTo.value = props.dateTo || '';
    }
    open.value = !open.value;
};

const close = () => {
    open.value = false;
};

const applyPreset = (preset) => {
    const todayIso = baseToday();
    const todayDate = parseLocalDate(todayIso);

    if (preset === 'today') {
        emit('apply', { dateFrom: todayIso, dateTo: todayIso, allDates: false });
    } else if (preset === 'last7') {
        const start = new Date(todayDate.getFullYear(), todayDate.getMonth(), todayDate.getDate() - 6);
        emit('apply', { dateFrom: toLocalIso(start), dateTo: todayIso, allDates: false });
    } else if (preset === 'month') {
        const start = new Date(todayDate.getFullYear(), todayDate.getMonth(), 1);
        emit('apply', { dateFrom: toLocalIso(start), dateTo: todayIso, allDates: false });
    } else {
        emit('apply', { dateFrom: '', dateTo: '', allDates: true });
    }

    close();
};

const applyDraft = () => {
    let from = draftFrom.value || '';
    let to = draftTo.value || '';

    if (!from && !to) {
        if (!props.allowAll) {
            return;
        }

        emit('apply', { dateFrom: '', dateTo: '', allDates: true });
        close();
        return;
    }

    if (from && to && from > to) {
        [from, to] = [to, from];
    }

    emit('apply', { dateFrom: from, dateTo: to, allDates: false });
    close();
};

const onOutsideClick = (event) => {
    if (open.value && root.value && !root.value.contains(event.target)) {
        close();
    }
};

const onKeydown = (event) => {
    if (open.value && event.key === 'Escape') {
        close();
    }
};

onMounted(() => {
    document.addEventListener('mousedown', onOutsideClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutsideClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            :aria-expanded="open"
            aria-label="Pilih rentang tanggal"
            class="inline-flex h-10 items-center gap-2 rounded-sm border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            @click="toggle"
        >
            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"
                />
            </svg>
            <span class="whitespace-nowrap">{{ displayLabel }}</span>
            <svg
                class="h-4 w-4 shrink-0 text-slate-400"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
        </button>

        <div
            v-if="open"
            class="absolute left-0 top-full z-30 mt-1 w-72 rounded-sm border border-slate-200 bg-white p-3 shadow-sm"
        >
            <div class="mb-3 grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    class="rounded-sm border border-slate-200 px-2 py-1.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    @click="applyPreset('today')"
                >
                    Hari Ini
                </button>
                <button
                    type="button"
                    class="rounded-sm border border-slate-200 px-2 py-1.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    @click="applyPreset('last7')"
                >
                    7 Hari
                </button>
                <button
                    type="button"
                    class="rounded-sm border border-slate-200 px-2 py-1.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    @click="applyPreset('month')"
                >
                    Bulan Ini
                </button>
                <button
                    v-if="allowAll"
                    type="button"
                    class="rounded-sm border border-slate-200 px-2 py-1.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    @click="applyPreset('all')"
                >
                    Semua
                </button>
            </div>

            <div class="space-y-2 border-t border-slate-200 pt-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                    <input
                        v-model="draftFrom"
                        type="date"
                        class="h-9 w-full rounded-sm border-slate-300 text-sm tabular-nums text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                    <input
                        v-model="draftTo"
                        type="date"
                        class="h-9 w-full rounded-sm border-slate-300 text-sm tabular-nums text-slate-700 transition-colors duration-150 focus:border-primary focus:ring-1 focus:ring-primary"
                    />
                </div>
            </div>

            <div class="mt-3 flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
                <button
                    type="button"
                    class="h-8 rounded-sm border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                    @click="close"
                >
                    Batal
                </button>
                <button
                    type="button"
                    class="h-8 rounded-sm bg-primary px-3 text-xs font-semibold text-white transition-colors duration-150 hover:bg-primary-hover"
                    @click="applyDraft"
                >
                    Terapkan
                </button>
            </div>
        </div>
    </div>
</template>
