<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

defineProps({
    datasets: {
        type: Array,
        required: true,
    },
    statuses: {
        type: Array,
        required: true,
    },
    sla: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const datasetForm = useForm({
    name: '',
    description: '',
});
const recordForm = useForm({
    year: new Date().getFullYear(),
    value: '',
    unit: '',
    notes: '',
});
const selectedDatasetId = ref('');
const writableDatasets = computed(() => page.props.datasets.filter((dataset) => ['draft', 'submitted'].includes(dataset.status)));

function submitDataset() {
    datasetForm.post('/opd/datasets', {
        preserveScroll: true,
        onSuccess: () => datasetForm.reset(),
    });
}

function submitRecord() {
    if (!selectedDatasetId.value) {
        return;
    }

    recordForm.post(`/opd/datasets/${selectedDatasetId.value}/records`, {
        preserveScroll: true,
        onSuccess: () => recordForm.reset('value', 'unit', 'notes'),
    });
}

function statusLabel(status) {
    return {
        draft: 'Draft',
        submitted: 'Submitted',
        verified: 'Verified',
        published: 'Published',
    }[status] ?? status;
}
</script>

<template>
    <Head title="Satu Data — Produsen OPD" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800 ring-1 ring-sky-200">
                    Satu Data · Produsen Data OPD
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Dataset OPD
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Ajukan dataset dan catat nilai statistik tahunan untuk diperiksa Walidata.
                </p>
            </header>

            <div
                v-if="Object.keys(page.props.errors || {}).length"
                class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                role="alert"
            >
                <p v-for="(message, field) in page.props.errors" :key="field">
                    {{ message }}
                </p>
            </div>

            <form
                class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-2"
                @submit.prevent="submitDataset"
            >
                <div class="md:col-span-2">
                    <h2 class="font-semibold text-slate-900">Ajukan Dataset Baru</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Pengajuan akan berstatus Submitted dan memuat dasar hukum Perpres No. 39 Tahun 2019 tentang Satu Data Indonesia.
                    </p>
                </div>
                <label class="text-sm font-medium text-slate-700">
                    Nama dataset
                    <input
                        v-model="datasetForm.name"
                        required
                        maxlength="255"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    Deskripsi
                    <textarea
                        v-model="datasetForm.description"
                        required
                        maxlength="5000"
                        rows="3"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    />
                </label>
                <div class="md:col-span-2">
                    <button
                        type="submit"
                        :disabled="datasetForm.processing"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                    >
                        Ajukan Dataset
                    </button>
                </div>
            </form>

            <form
                v-if="writableDatasets.length"
                class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-4"
                @submit.prevent="submitRecord"
            >
                <div class="md:col-span-4">
                    <h2 class="font-semibold text-slate-900">Input Data Tahunan</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Batas input diasumsikan pada akhir bulan Desember tahun data; data yang terlambat akan ditandai overdue.
                    </p>
                </div>
                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    Dataset
                    <select
                        v-model="selectedDatasetId"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                        <option disabled value="">Pilih dataset</option>
                        <option v-for="dataset in writableDatasets" :key="dataset.id" :value="dataset.id">
                            {{ dataset.name }}
                        </option>
                    </select>
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Tahun data
                    <input
                        v-model="recordForm.year"
                        type="number"
                        min="1900"
                        max="2100"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Nilai
                    <input
                        v-model="recordForm.value"
                        type="number"
                        min="0"
                        step="0.0001"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Satuan
                    <input
                        v-model="recordForm.unit"
                        required
                        maxlength="100"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <label class="text-sm font-medium text-slate-700 md:col-span-3">
                    Catatan
                    <input
                        v-model="recordForm.notes"
                        maxlength="5000"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <div class="md:col-span-4">
                    <button
                        type="submit"
                        :disabled="recordForm.processing || !selectedDatasetId"
                        class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:opacity-50"
                    >
                        Simpan Data
                    </button>
                </div>
            </form>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Dataset Organisasi</h2>
                </div>
                <div v-if="datasets.length" class="divide-y divide-slate-100">
                    <article v-for="dataset in datasets" :key="dataset.id" class="p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ dataset.name }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ dataset.description }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                {{ statusLabel(dataset.status) }}
                            </span>
                        </div>
                        <div v-if="dataset.records.length" class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="py-2 pr-4">Tahun</th>
                                        <th class="py-2 pr-4">Nilai</th>
                                        <th class="py-2 pr-4">Satuan</th>
                                        <th class="py-2">SLA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="record in dataset.records" :key="record.id" class="border-t border-slate-100">
                                        <td class="py-2 pr-4">{{ record.year }}</td>
                                        <td class="py-2 pr-4">{{ record.value }}</td>
                                        <td class="py-2 pr-4">{{ record.unit }}</td>
                                        <td class="py-2">
                                            <span :class="record.overdue ? 'font-semibold text-rose-700' : 'text-emerald-700'">
                                                {{ record.overdue ? 'Overdue' : 'Sesuai SLA' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-else class="mt-3 text-xs text-slate-500">Belum ada data tahunan.</p>
                    </article>
                </div>
                <p v-else class="px-5 py-8 text-center text-sm text-slate-500">
                    OPD ini belum memiliki dataset.
                </p>
            </section>

            <p class="text-xs text-slate-500">
                Skema data, alur status, dan SLA merupakan asumsi teknis simulasi; nilai yang dimasukkan harus berupa data agregat/sintetis, bukan data pribadi.
            </p>
        </div>
    </MainLayout>
</template>
