<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

// Sample data: replace with real props from the controller once domain models exist.
const kpis = [
    { label: 'Total Karyawan', value: '128', trend: '+4.2%' },
    { label: 'Hadir Hari Ini', value: '112', trend: '+1.8%' },
    { label: 'Menunggu Validasi', value: '9', trend: '-12.0%' },
    { label: 'Rata-rata Skor KPI', value: '86,4', trend: '+2.1%' },
];

const divisions = [
    { name: 'Operasional', score: 91 },
    { name: 'Keuangan', score: 84 },
    { name: 'Pemasaran', score: 78 },
    { name: 'Teknologi', score: 88 },
];

const queue = [
    { name: 'Andi Pratama', item: 'Izin Sakit', date: '24 Des 2026', status: 'Menunggu Validasi' },
    { name: 'Sari Wulandari', item: 'Skor KPI Desember', date: '23 Des 2026', status: 'Tervalidasi' },
    { name: 'Budi Santoso', item: 'Izin Cuti', date: '22 Des 2026', status: 'Ditolak' },
];

const badge = {
    'Menunggu Validasi': 'bg-amber-100 text-amber-700',
    Tervalidasi: 'bg-green-100 text-green-700',
    Ditolak: 'bg-red-100 text-red-700',
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-slate-900">Dashboard</h1>
            <p class="truncate text-xs text-slate-500">Ringkasan karyawan, kehadiran, dan KPI.</p>
        </template>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="kpi in kpis" :key="kpi.label" class="rounded-sm border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium text-slate-600">{{ kpi.label }}</p>
                <p class="mt-2 text-[26px] font-bold tabular-nums text-slate-900">{{ kpi.value }}</p>
                <p class="mt-1 text-xs tabular-nums" :class="kpi.trend.startsWith('-') ? 'text-red-700' : 'text-green-700'">
                    {{ kpi.trend }} <span class="text-slate-400">vs bulan lalu</span>
                </p>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12">
            <section class="rounded-sm border border-slate-200 bg-white p-4 lg:col-span-5">
                <h2 class="text-[15px] font-semibold text-slate-900">Skor KPI per Divisi</h2>
                <div class="mt-4 space-y-4">
                    <div v-for="d in divisions" :key="d.name">
                        <div class="flex justify-between text-[13px]">
                            <span class="text-slate-700">{{ d.name }}</span>
                            <span class="font-medium tabular-nums text-slate-900">{{ d.score }}</span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-sm bg-slate-100">
                            <div class="h-1.5 rounded-sm bg-primary" :style="{ width: d.score + '%' }"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-sm border border-slate-200 bg-white lg:col-span-7">
                <h2 class="border-b border-slate-200 p-4 text-[15px] font-semibold text-slate-900">Antrean Validasi Terbaru</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="bg-slate-50 text-xs font-medium text-slate-600">
                            <tr>
                                <th class="h-10 px-4">Karyawan</th>
                                <th class="px-4">Pengajuan</th>
                                <th class="px-4">Tanggal</th>
                                <th class="px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in queue" :key="row.name" class="border-t border-slate-200 transition-colors duration-150 hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ row.name }}</td>
                                <td class="px-4 text-slate-600">{{ row.item }}</td>
                                <td class="px-4 tabular-nums text-slate-600">{{ row.date }}</td>
                                <td class="px-4">
                                    <span class="rounded-sm px-2 py-0.5 text-xs font-medium" :class="badge[row.status]">{{ row.status }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
