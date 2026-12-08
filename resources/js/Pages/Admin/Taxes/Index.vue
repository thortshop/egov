<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    taxObjects: {
        type: Array,
        required: true,
    },
    totalRevenue: {
        type: Number,
        required: true,
    },
    overdueBills: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const issueForm = reactive({
    tax_object_id: props.taxObjects[0]?.id ?? '',
    amount: '',
    due_date: '',
    processing: false,
});

function issueBill() {
    issueForm.processing = true;
    router.post('/admin/taxes/bills', {
        tax_object_id: issueForm.tax_object_id,
        amount: issueForm.amount,
        due_date: issueForm.due_date,
    }, {
        preserveScroll: true,
        onSuccess: () => Object.assign(issueForm, {
            amount: '',
            due_date: '',
        }),
        onFinish: () => {
            issueForm.processing = false;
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

function statusLabel(status) {
    return {
        paid: 'Lunas',
        unpaid: 'Belum Dibayar',
        overdue: 'Overdue / Tunggakan',
    }[status] ?? status;
}
</script>

<template>
    <Head title="Pajak Daerah (Mode Bapenda)" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Simulasi Pajak Daerah · Mode Bapenda
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Pajak Daerah (PBB-P2)
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Kelola penerbitan tagihan dan pantau penerimaan serta tunggakan simulasi.
                </p>
            </header>

            <section class="grid gap-4 sm:grid-cols-2">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-sm font-medium text-slate-500">Total pendapatan terkumpul</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-800">{{ rupiah(totalRevenue) }}</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-sm font-medium text-slate-500">Jumlah tunggakan</p>
                    <p class="mt-2 text-2xl font-bold text-rose-700">{{ overdueBills.length }}</p>
                </article>
            </section>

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
                class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-3"
                @submit.prevent="issueBill"
            >
                <div class="md:col-span-3">
                    <h2 class="font-semibold text-slate-900">Terbitkan Tagihan</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Dasar hukum: UU No. 1 Tahun 2022 tentang HKPD. Nilai teknis tagihan merupakan asumsi simulasi.
                    </p>
                </div>
                <label class="text-sm font-medium text-slate-700">
                    Objek pajak
                    <select
                        v-model="issueForm.tax_object_id"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                        <option v-for="taxObject in taxObjects" :key="taxObject.id" :value="taxObject.id">
                            {{ taxObject.citizen.name }} — {{ taxObject.address }}
                        </option>
                    </select>
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Jumlah tagihan (Rp)
                    <input
                        v-model="issueForm.amount"
                        required
                        type="number"
                        min="1"
                        step="1"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <label class="text-sm font-medium text-slate-700">
                    Jatuh tempo
                    <input
                        v-model="issueForm.due_date"
                        required
                        type="date"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                </label>
                <div class="md:col-span-3">
                    <button
                        type="submit"
                        :disabled="issueForm.processing || !taxObjects.length"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                    >
                        Terbitkan Tagihan
                    </button>
                </div>
            </form>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Daftar Objek Pajak</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Wajib Pajak / Alamat</th>
                                <th class="px-4 py-3">Luas tanah / bangunan</th>
                                <th class="px-4 py-3">NJOP</th>
                                <th class="px-4 py-3">Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="taxObject in taxObjects" :key="taxObject.id">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ taxObject.citizen.name }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ taxObject.address }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-700">
                                    {{ taxObject.land_area }} m² / {{ taxObject.building_area }} m²
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-700">
                                    {{ rupiah(taxObject.njop_value) }}
                                </td>
                                <td class="px-4 py-4">
                                    <ul class="space-y-2">
                                        <li v-for="bill in taxObject.bills" :key="bill.id" class="text-xs">
                                            <span class="font-medium">{{ rupiah(bill.amount) }}</span>
                                            <span class="text-slate-500"> · {{ bill.due_date }} · {{ statusLabel(bill.status) }}</span>
                                        </li>
                                        <li v-if="!taxObject.bills.length" class="text-xs text-slate-500">
                                            Belum ada tagihan.
                                        </li>
                                    </ul>
                                </td>
                            </tr>
                            <tr v-if="!taxObjects.length">
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada objek pajak.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Daftar Tunggakan</h2>
                <div v-if="overdueBills.length" class="grid gap-3 md:grid-cols-2">
                    <article
                        v-for="bill in overdueBills"
                        :key="bill.id"
                        class="rounded-xl border border-rose-200 bg-rose-50 p-4"
                    >
                        <h3 class="font-semibold text-rose-900">{{ bill.tax_object.citizen.name }}</h3>
                        <p class="mt-1 text-xs text-rose-800">{{ bill.tax_object.address }}</p>
                        <p class="mt-3 text-sm font-semibold text-rose-900">
                            {{ rupiah(bill.amount) }} · Jatuh tempo {{ bill.due_date }}
                        </p>
                    </article>
                </div>
                <p v-else class="rounded-xl border border-slate-200 bg-white px-5 py-6 text-sm text-slate-500">
                    Belum ada tagihan yang menjadi tunggakan.
                </p>
            </section>
        </div>
    </MainLayout>
</template>
