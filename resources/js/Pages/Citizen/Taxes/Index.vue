<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

defineProps({
    bills: {
        type: Array,
        required: true,
    },
});

const processing = reactive({});

function payBill(bill) {
    processing[bill.id] = true;
    router.post(`/citizen/taxes/${bill.id}/pay`, {}, {
        preserveScroll: true,
        onFinish: () => {
            processing[bill.id] = false;
        },
    });
}

function statusLabel(status) {
    return {
        paid: 'Lunas',
        unpaid: 'Belum Dibayar',
        overdue: 'Overdue / Tunggakan',
    }[status] ?? status;
}

function statusClass(status) {
    return {
        paid: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        unpaid: 'bg-amber-50 text-amber-800 ring-amber-200',
        overdue: 'bg-rose-50 text-rose-800 ring-rose-200',
    }[status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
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
    <Head title="Pajak Daerah Saya" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                    Simulasi Sisi Warga
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Pajak Daerah Saya
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Lihat tagihan PBB-P2 untuk objek pajak yang terhubung dengan akun Anda.
                </p>
            </header>

            <section v-if="bills.length" class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="bill in bills"
                    :key="bill.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-900">Tagihan PBB-P2</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ bill.tax_object.address }}</p>
                        </div>
                        <span
                            :class="[
                                'inline-flex rounded-md px-2.5 py-1 text-xs font-semibold ring-1',
                                statusClass(bill.status),
                            ]"
                        >
                            {{ statusLabel(bill.status) }}
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Jumlah tagihan</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ rupiah(bill.amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Jatuh tempo</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ bill.due_date }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Luas tanah / bangunan</dt>
                            <dd class="mt-1 font-medium text-slate-800">
                                {{ bill.tax_object.land_area }} m² / {{ bill.tax_object.building_area }} m²
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">NJOP</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ rupiah(bill.tax_object.njop_value) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">
                            Dasar hukum: {{ bill.legal_basis }}
                        </p>
                        <button
                            v-if="bill.status !== 'paid'"
                            type="button"
                            :disabled="processing[bill.id]"
                            class="rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                            @click="payBill(bill)"
                        >
                            {{ processing[bill.id] ? 'Memproses...' : 'Bayar' }}
                        </button>
                        <span v-else class="text-xs font-medium text-emerald-700">
                            Dibayar {{ bill.paid_at || '' }}
                        </span>
                    </div>
                </article>
            </section>

            <div
                v-else
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="text-base font-semibold text-slate-800">Belum ada tagihan pajak</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Tagihan untuk objek pajak yang terhubung dengan akun Anda akan tampil di sini.
                </p>
            </div>
        </div>
    </MainLayout>
</template>
