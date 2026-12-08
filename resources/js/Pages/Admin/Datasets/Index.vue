<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    datasets: {
        type: Array,
        required: true,
    },
    statuses: {
        type: Array,
        required: true,
    },
    activeStatus: {
        type: String,
        required: true,
    },
});

const page = usePage();
const statusFilter = ref(props.activeStatus);

function filterDatasets() {
    router.get('/admin/datasets', statusFilter.value ? { status: statusFilter.value } : {}, {
        preserveState: true,
        replace: true,
    });
}

function verifyDataset(datasetId) {
    router.post(`/admin/datasets/${datasetId}/verify`, {}, { preserveScroll: true });
}

function publishDataset(datasetId) {
    router.post(`/admin/datasets/${datasetId}/publish`, {}, { preserveScroll: true });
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
    <Head title="Satu Data — Walidata" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Satu Data · Walidata Diskominfo
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Verifikasi Dataset
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Tinjau dataset dari seluruh OPD, verifikasi metadata, lalu publikasikan dataset yang telah diverifikasi.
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

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <label class="block max-w-sm text-sm font-medium text-slate-700">
                    Filter status
                    <select
                        v-model="statusFilter"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        @change="filterDatasets"
                    >
                        <option value="">Semua status</option>
                        <option v-for="status in statuses" :key="status" :value="status">
                            {{ statusLabel(status) }}
                        </option>
                    </select>
                </label>
            </section>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Dataset</th>
                                <th class="px-5 py-3">Produsen</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Data</th>
                                <th class="px-5 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="dataset in datasets" :key="dataset.id" class="align-top">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ dataset.name }}</p>
                                    <p class="mt-1 max-w-md text-xs text-slate-500">{{ dataset.description }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-700">{{ dataset.organization.name }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ statusLabel(dataset.status) }}
                                    </span>
                                    <p v-if="dataset.published_at" class="mt-2 text-xs text-slate-500">
                                        Terbit {{ dataset.published_at }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <ul v-if="dataset.records.length" class="space-y-1">
                                        <li v-for="record in dataset.records" :key="record.id" class="text-xs text-slate-700">
                                            {{ record.year }}: {{ record.value }} {{ record.unit }}
                                            <span v-if="record.overdue" class="font-semibold text-rose-700">(Overdue)</span>
                                        </li>
                                    </ul>
                                    <span v-else class="text-xs text-slate-500">Belum ada data</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            v-if="dataset.status === 'submitted'"
                                            type="button"
                                            class="rounded-lg bg-indigo-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800"
                                            @click="verifyDataset(dataset.id)"
                                        >
                                            Verifikasi
                                        </button>
                                        <button
                                            v-if="dataset.status === 'verified'"
                                            type="button"
                                            class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800"
                                            @click="publishDataset(dataset.id)"
                                        >
                                            Publish
                                        </button>
                                        <span v-if="!['submitted', 'verified'].includes(dataset.status)" class="text-xs text-slate-400">
                                            Tidak ada aksi
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!datasets.length">
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                    Tidak ada dataset untuk filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <p class="text-xs text-slate-500">
                Dasar hukum: Perpres No. 39 Tahun 2019 tentang Satu Data Indonesia. Status, alur verifikasi, dan detail teknis ditandai sebagai asumsi simulasi.
            </p>
        </div>
    </MainLayout>
</template>
