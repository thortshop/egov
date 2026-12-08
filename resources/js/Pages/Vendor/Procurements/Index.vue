<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    vendor: {
        type: Object,
        required: true,
    },
    packages: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const bidForms = reactive({});

function bidForm(packageItem) {
    if (!bidForms[packageItem.id]) {
        bidForms[packageItem.id] = {
            offered_price: packageItem.bids[0]?.offered_price ?? '',
            processing: false,
        };
    }

    return bidForms[packageItem.id];
}

function submitBid(packageItem) {
    const form = bidForm(packageItem);
    form.processing = true;
    router.post(`/vendor/procurements/${packageItem.id}/bids`, {
        offered_price: form.offered_price,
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
    <Head title="Tender Terbuka (Vendor)" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                    Portal Vendor
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Tender Terbuka
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ vendor.name }} · NPWP sintetis {{ vendor.npwp }}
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

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Paket Tender Berstatus Open</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Paket / OPD</th>
                                <th class="px-4 py-3">Pagu / HPS</th>
                                <th class="min-w-64 px-4 py-3">KAK / Spesifikasi</th>
                                <th class="min-w-64 px-4 py-3">Penawaran Anda</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 align-top">
                            <tr v-for="packageItem in packages" :key="packageItem.id">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ packageItem.name }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ packageItem.organization.name }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-700">
                                    <div>Pagu: {{ rupiah(packageItem.pagu_anggaran) }}</div>
                                    <div class="mt-1">HPS: {{ rupiah(packageItem.hps) }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="whitespace-pre-line text-sm text-slate-700">{{ packageItem.kak }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p v-if="packageItem.bids.length" class="mb-2 text-xs text-slate-600">
                                        Penawaran saat ini: {{ rupiah(packageItem.bids[0].offered_price) }}
                                        · {{ packageItem.bids[0].is_valid ? 'Lulus evaluasi harga' : 'Tidak lulus evaluasi harga' }}
                                    </p>
                                    <form class="flex min-w-56 items-end gap-2" @submit.prevent="submitBid(packageItem)">
                                        <label class="flex-1 text-xs font-semibold text-slate-700">
                                            Harga (Rp)
                                            <input
                                                v-model="bidForm(packageItem).offered_price"
                                                required
                                                type="number"
                                                min="1"
                                                step="1"
                                                class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                                            >
                                        </label>
                                        <button
                                            type="submit"
                                            :disabled="bidForm(packageItem).processing"
                                            class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                                        >
                                            Kirim
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr v-if="!packages.length">
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada paket dengan tender terbuka.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </MainLayout>
</template>
