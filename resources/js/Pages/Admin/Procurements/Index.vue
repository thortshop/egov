<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    packages: {
        type: Array,
        required: true,
    },
    organizations: {
        type: Array,
        required: true,
    },
    statusTransitions: {
        type: Object,
        required: true,
    },
    statusActionLabels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const createForm = reactive({
    organization_id: props.organizations[0]?.id ?? '',
    name: '',
    pagu_anggaran: '',
    hps: '',
    kak: '',
    processing: false,
});
const specificationForms = reactive({});
const statusForms = reactive({});

function specificationForm(packageItem) {
    if (!specificationForms[packageItem.id]) {
        specificationForms[packageItem.id] = { kak: packageItem.kak, processing: false };
    }

    return specificationForms[packageItem.id];
}

function statusForm(packageItem) {
    if (!statusForms[packageItem.id]) {
        statusForms[packageItem.id] = {
            winner_vendor_id: packageItem.bids.find((bid) => bid.is_valid)?.vendor_id ?? '',
            processing: false,
        };
    }

    return statusForms[packageItem.id];
}

function createPackage() {
    createForm.processing = true;
    router.post('/admin/procurements', {
        organization_id: createForm.organization_id,
        name: createForm.name,
        pagu_anggaran: createForm.pagu_anggaran,
        hps: createForm.hps,
        kak: createForm.kak,
    }, {
        preserveScroll: true,
        onSuccess: () => Object.assign(createForm, {
            name: '',
            pagu_anggaran: '',
            hps: '',
            kak: '',
        }),
        onFinish: () => {
            createForm.processing = false;
        },
    });
}

function updateSpecifications(packageItem) {
    const form = specificationForm(packageItem);
    form.processing = true;
    router.patch(`/admin/procurements/${packageItem.id}/specifications`, {
        kak: form.kak,
    }, {
        preserveScroll: true,
        onFinish: () => {
            form.processing = false;
        },
    });
}

function updateStatus(packageItem) {
    const form = statusForm(packageItem);
    const nextStatus = props.statusTransitions[packageItem.status]?.[0];
    if (!nextStatus) {
        return;
    }

    form.processing = true;
    router.patch(`/admin/procurements/${packageItem.id}/status`, {
        status: nextStatus,
        winner_vendor_id: nextStatus === 'completed' ? form.winner_vendor_id : null,
    }, {
        preserveScroll: true,
        onFinish: () => {
            form.processing = false;
        },
    });
}

function rupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}
</script>

<template>
    <Head title="Pengadaan Barang (Mode PPK)" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Simulasi Pengadaan · Mode PPK
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Pengadaan Barang dan Jasa
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Kelola paket, siklus tender, dan penawaran vendor. Perubahan spesifikasi selama tender berjalan dicatat sebagai indikator anomali simulasi.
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
                @submit.prevent="createPackage"
            >
                <div class="md:col-span-2">
                    <h2 class="font-semibold text-slate-900">Buat Paket Pengadaan</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Dasar hukum: Perpres No. 46 Tahun 2025 Pasal 42. Rujukan dokumen disimpan bersama paket.
                    </p>
                </div>
                <label class="text-sm font-medium text-slate-700">
                    OPD
                    <select v-model="createForm.organization_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option v-for="organization in organizations" :key="organization.id" :value="organization.id">
                            {{ organization.name }}
                        </option>
                    </select>
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Nama Paket
                    <input v-model="createForm.name" required maxlength="255" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Pagu Anggaran (Rp)
                    <input v-model="createForm.pagu_anggaran" required type="number" min="1" step="1" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-sm font-medium text-slate-700">
                    HPS (Rp)
                    <input v-model="createForm.hps" required type="number" min="1" step="1" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    KAK / Spesifikasi Teknis
                    <textarea v-model="createForm.kak" required maxlength="10000" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm" />
                </label>
                <div class="md:col-span-2">
                    <button
                        type="submit"
                        :disabled="createForm.processing"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                    >
                        Simpan Paket Draft
                    </button>
                </div>
            </form>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Daftar Paket &amp; Penawaran</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Paket / OPD</th>
                                <th class="px-4 py-3">Pagu / HPS</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Penawaran Vendor</th>
                                <th class="min-w-80 px-4 py-3">Pengelolaan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 align-top">
                            <tr v-for="packageItem in packages" :key="packageItem.id">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ packageItem.name }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ packageItem.organization.name }}</div>
                                    <div v-if="packageItem.winner" class="mt-2 text-xs font-semibold text-emerald-800">
                                        Pemenang: {{ packageItem.winner.name }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-700">
                                    <div>Pagu: {{ rupiah(packageItem.pagu_anggaran) }}</div>
                                    <div class="mt-1">HPS: {{ rupiah(packageItem.hps) }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold capitalize text-sky-800 ring-1 ring-sky-200">
                                        {{ packageItem.status }}
                                    </span>
                                </td>
                                <td class="min-w-56 px-4 py-4">
                                    <p v-if="!packageItem.bids.length" class="text-xs text-slate-500">
                                        Belum ada penawaran.
                                    </p>
                                    <ul v-else class="divide-y divide-slate-100">
                                        <li v-for="bid in packageItem.bids" :key="bid.id" class="py-2 first:pt-0 last:pb-0">
                                            <div class="font-medium text-slate-800">{{ bid.vendor.name }}</div>
                                            <div class="mt-1 text-xs">{{ rupiah(bid.offered_price) }}</div>
                                            <div class="mt-1 text-xs">
                                                <span :class="bid.is_valid ? 'text-emerald-700' : 'text-rose-700'">
                                                    {{ bid.is_valid ? 'Lulus Evaluasi Harga' : 'Tidak Lulus Evaluasi Harga' }}
                                                </span>
                                                <span v-if="bid.fraud_flag" class="mt-1 block font-semibold text-amber-800">
                                                    {{ bid.fraud_flag }}
                                                </span>
                                            </div>
                                        </li>
                                    </ul>
                                </td>
                                <td class="min-w-80 space-y-3 px-4 py-4">
                                    <form @submit.prevent="updateSpecifications(packageItem)">
                                        <label class="text-xs font-semibold text-slate-800">
                                            KAK / Spesifikasi
                                            <textarea
                                                v-model="specificationForm(packageItem).kak"
                                                required
                                                maxlength="10000"
                                                rows="2"
                                                class="mt-1 w-full rounded-lg border-slate-300 text-xs font-normal"
                                            />
                                        </label>
                                        <button
                                            type="submit"
                                            :disabled="specificationForm(packageItem).processing || packageItem.status === 'completed'"
                                            class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                                        >
                                            Simpan Spesifikasi
                                        </button>
                                    </form>
                                    <form
                                        v-if="statusTransitions[packageItem.status]?.length"
                                        class="space-y-2"
                                        @submit.prevent="updateStatus(packageItem)"
                                    >
                                        <label
                                            v-if="statusTransitions[packageItem.status][0] === 'completed'"
                                            class="block text-xs font-semibold text-slate-700"
                                        >
                                            Pemenang
                                            <select
                                                v-model="statusForm(packageItem).winner_vendor_id"
                                                required
                                                class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            >
                                                <option value="" disabled>Pilih penawaran valid</option>
                                                <option
                                                    v-for="bid in packageItem.bids.filter((item) => item.is_valid)"
                                                    :key="bid.id"
                                                    :value="bid.vendor_id"
                                                >
                                                    {{ bid.vendor.name }} — {{ rupiah(bid.offered_price) }}
                                                </option>
                                            </select>
                                        </label>
                                        <button
                                            type="submit"
                                            :disabled="statusForm(packageItem).processing"
                                            class="rounded-lg bg-indigo-700 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                                        >
                                            {{ statusActionLabels[packageItem.status] }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr v-if="!packages.length">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada paket pengadaan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </MainLayout>
</template>
