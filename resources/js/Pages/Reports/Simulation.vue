<script setup>
import { computed } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
});

const printDate = computed(() => new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
}).format(new Date()));

const busiestOpd = computed(() => props.metrics.applications_per_opd[0] ?? null);
const highestOverdueOpd = computed(() => props.metrics.overdue_per_opd[0] ?? null);

const conclusion = computed(() => {
    if (!busiestOpd.value) {
        return 'Belum terdapat permohonan dalam simulasi ini sehingga analisis beban kerja dan keterlambatan belum dapat disusun.';
    }

    return `Berdasarkan simulasi saat ini, OPD dengan beban kerja tertinggi adalah ${busiestOpd.value.organization_name} dengan ${busiestOpd.value.count} permohonan. Terdapat ${props.metrics.overdue_count} permohonan yang melewati batas SLA. Tingkat keterlambatan tertinggi tercatat pada ${highestOverdueOpd.value.organization_name} (${highestOverdueOpd.value.overdue_rate}% dari ${highestOverdueOpd.value.application_count} permohonan).`;
});

function printReport() {
    window.print();
}
</script>

<template>
    <article class="report-paper mx-auto max-w-5xl rounded-lg border border-slate-200 bg-white px-8 py-10 shadow-sm sm:px-12">
        <div class="screen-only mb-6 flex justify-end">
            <button
                type="button"
                class="rounded-md bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                @click="printReport"
            >
                Cetak Laporan (PDF)
            </button>
        </div>

        <header class="report-heading border-b-2 border-slate-800 pb-5 text-center">
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-slate-700">
                Pemerintah Kabupaten Kuningan
            </p>
            <h1 class="mt-2 text-2xl font-bold uppercase tracking-wide text-slate-950">
                Laporan Hasil Simulasi
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Evaluasi Dampak Pelayanan dan Kinerja SLA
            </p>
        </header>

        <div class="mt-5 flex flex-wrap justify-between gap-2 text-sm text-slate-700">
            <p><span class="font-semibold">Daerah acuan:</span> Kabupaten Kuningan</p>
            <p><span class="font-semibold">Tanggal cetak:</span> {{ printDate }}</p>
        </div>

        <section class="mt-8" aria-labelledby="summary-heading">
            <h2 id="summary-heading" class="mb-3 text-lg font-bold text-slate-900">
                Ringkasan Metrik
            </h2>
            <table class="report-table w-full border-collapse text-left text-sm">
                <thead>
                    <tr>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">Indikator</th>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">Hasil</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">Total permohonan</th>
                        <td class="border border-slate-400 px-3 py-2">{{ metrics.total_applications }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">Disetujui</th>
                        <td class="border border-slate-400 px-3 py-2">{{ metrics.approved_count }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">Ditolak</th>
                        <td class="border border-slate-400 px-3 py-2">{{ metrics.rejected_count }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">Melewati batas SLA</th>
                        <td class="border border-slate-400 px-3 py-2">{{ metrics.overdue_count }}</td>
                    </tr>
                    <tr>
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">Rata-rata waktu penyelesaian</th>
                        <td class="border border-slate-400 px-3 py-2">{{ metrics.average_completion_hours }} jam</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="mt-8" aria-labelledby="opd-heading">
            <h2 id="opd-heading" class="mb-3 text-lg font-bold text-slate-900">
                Analisis Keterlambatan per OPD
            </h2>
            <table class="report-table w-full border-collapse text-left text-sm">
                <thead>
                    <tr>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">OPD</th>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">Jumlah Permohonan</th>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">Overdue</th>
                        <th class="border border-slate-400 bg-slate-100 px-3 py-2">Tingkat Overdue</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="opd in metrics.overdue_per_opd" :key="opd.organization_name">
                        <th scope="row" class="border border-slate-400 px-3 py-2 font-medium">
                            {{ opd.organization_name }}
                        </th>
                        <td class="border border-slate-400 px-3 py-2">{{ opd.application_count }}</td>
                        <td class="border border-slate-400 px-3 py-2">{{ opd.overdue_count }}</td>
                        <td class="border border-slate-400 px-3 py-2">{{ opd.overdue_rate }}%</td>
                    </tr>
                    <tr v-if="metrics.overdue_per_opd.length === 0">
                        <td colspan="4" class="border border-slate-400 px-3 py-4 text-center text-slate-600">
                            Belum ada data permohonan untuk dianalisis.
                        </td>
                    </tr>
                </tbody>
            </table>
            <p class="mt-2 text-xs text-slate-600">
                Diurutkan berdasarkan persentase permohonan yang melewati SLA, lalu jumlah overdue.
            </p>
        </section>

        <section class="mt-8" aria-labelledby="conclusion-heading">
            <h2 id="conclusion-heading" class="mb-2 text-lg font-bold text-slate-900">
                Kesimpulan
            </h2>
            <p class="text-sm leading-6 text-slate-800">{{ conclusion }}</p>
        </section>

        <footer class="mt-12 border-t border-slate-300 pt-3 text-center text-xs text-slate-600">
            Dokumen ini dihasilkan oleh EGOV Simulator untuk kebutuhan evaluasi simulasi.
        </footer>
    </article>
</template>

<style scoped>
@media print {
    :global(body) {
        background: #fff !important;
        color: #000 !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }

    :global(.app-chrome),
    .screen-only {
        display: none !important;
    }

    :global(main) {
        max-width: none !important;
        padding: 0 !important;
    }

    .report-paper {
        max-width: none;
        margin: 0;
        padding: 0;
        border: 0;
        box-shadow: none;
    }

    .report-heading,
    .report-table th {
        color: #000 !important;
        background: #fff !important;
    }

    .report-table th,
    .report-table td {
        border-color: #555 !important;
    }

    section,
    tr {
        break-inside: avoid;
    }
}
</style>
