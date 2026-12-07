<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import MainLayout from '../../Layouts/MainLayout.vue';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const simulatorRole = computed(() => page.props.simulatorRole || 'warga');

function generateDummyData() {
    if (!window.confirm('Buat 50 data pengajuan simulasi?')) {
        return;
    }

    router.post('/simulator/generate-data');
}

const chartData = computed(() => ({
    labels: props.metrics.applications_per_opd.map((item) => item.organization_name),
    datasets: [
        {
            label: 'Jumlah Permohonan',
            backgroundColor: '#047857',
            borderRadius: 6,
            maxBarThickness: 48,
            data: props.metrics.applications_per_opd.map((item) => item.count),
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
        tooltip: {
            backgroundColor: '#0f172a',
            padding: 10,
            cornerRadius: 8,
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                precision: 0,
                color: '#475569',
            },
            grid: {
                color: '#e2e8f0',
            },
        },
        x: {
            ticks: {
                color: '#334155',
            },
            grid: {
                display: false,
            },
        },
    },
};

const statCards = computed(() => [
    {
        label: 'Total Permohonan',
        value: props.metrics.total_applications,
        subtitle: 'Seluruh permohonan masuk',
        cardClass: 'border-slate-200 bg-white',
        valueClass: 'text-slate-900',
        badgeClass: 'bg-slate-100 text-slate-700',
    },
    {
        label: 'Disetujui (Approved)',
        value: props.metrics.approved_count,
        subtitle: 'Keputusan terbit izin',
        cardClass: 'border-emerald-200 bg-emerald-50/60',
        valueClass: 'text-emerald-800',
        badgeClass: 'bg-emerald-100 text-emerald-800',
    },
    {
        label: 'Ditolak (Rejected)',
        value: props.metrics.rejected_count,
        subtitle: 'Permohonan tidak disetujui',
        cardClass: 'border-rose-200 bg-rose-50/50',
        valueClass: 'text-rose-800',
        badgeClass: 'bg-rose-100 text-rose-800',
    },
    {
        label: 'Terlambat (Overdue)',
        value: props.metrics.overdue_count,
        subtitle: 'Melewati batas SLA aktif',
        cardClass: 'border-amber-300 bg-amber-50/70',
        valueClass: 'text-amber-900',
        badgeClass: 'bg-amber-200/80 text-amber-950',
    },
]);
</script>

<template>
    <Head title="Dashboard Observability" />

    <MainLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 rounded-2xl bg-slate-900 p-6 text-white shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-300 ring-1 ring-emerald-400/30">
                        Observability Simulator · Kab. Kuningan
                    </span>
                    <h1 class="mt-2.5 text-2xl font-bold tracking-tight sm:text-3xl">
                        Dashboard Perizinan &amp; Kinerja Birokrasi
                    </h1>
                    <p class="mt-1 text-sm text-slate-300">
                        Pantau volume permohonan, tingkat persetujuan, keterlambatan SLA, serta beban kerja tiap OPD penyelenggara.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        v-if="simulatorRole === 'petugas'"
                        type="button"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-500"
                        @click="generateDummyData"
                    >
                        Generate Dummy Data
                    </button>
                    <Link
                        :href="simulatorRole === 'petugas' ? '/admin/applications' : '/applications/create'"
                        class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-500"
                    >
                        {{ simulatorRole === 'petugas' ? 'Buka Antrean Petugas' : 'Ajukan Permohonan Baru' }}
                    </Link>
                    <Link
                        href="/licensing"
                        class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-200 ring-1 ring-slate-700 transition hover:bg-slate-700"
                    >
                        Lihat SOP &amp; SLA
                    </Link>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="card in statCards"
                    :key="card.label"
                    :class="['rounded-2xl border p-5 shadow-xs transition', card.cardClass]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                            {{ card.label }}
                        </span>
                        <span :class="['rounded-md px-2 py-0.5 text-[11px] font-semibold', card.badgeClass]">
                            Live
                        </span>
                    </div>
                    <div :class="['mt-3 text-3xl font-extrabold tracking-tight', card.valueClass]">
                        {{ card.value }}
                    </div>
                    <p class="mt-1 text-xs text-slate-600">
                        {{ card.subtitle }}
                    </p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Jumlah Permohonan per OPD
                            </h2>
                            <p class="text-xs text-slate-500">
                                Distribusi permohonan berdasarkan OPD penyelenggara layanan.
                            </p>
                        </div>
                    </div>

                    <div v-if="metrics.applications_per_opd.length > 0" class="mt-5 h-72">
                        <Bar :data="chartData" :options="chartOptions" />
                    </div>
                    <div
                        v-else
                        class="mt-5 flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center"
                    >
                        <p class="text-sm font-medium text-slate-700">
                            Belum ada data permohonan untuk divisualisasikan.
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Ajukan permohonan simulasi melalui Mode Warga untuk mulai melihat grafik beban kerja OPD.
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Rata-rata Waktu Penyelesaian
                        </div>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-indigo-700">
                                {{ metrics.average_completion_hours }}
                            </span>
                            <span class="text-sm font-medium text-slate-600">Jam</span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Dihitung dari selisih waktu penyelesaian (completed_at) terhadap waktu pengajuan (submitted_at).
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <h3 class="text-sm font-bold text-slate-900">
                            Peringkat Beban OPD
                        </h3>
                        <ul v-if="metrics.applications_per_opd.length > 0" class="mt-3 space-y-2.5">
                            <li
                                v-for="opd in metrics.applications_per_opd"
                                :key="opd.organization_name"
                                class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs"
                            >
                                <span class="font-medium text-slate-800">{{ opd.organization_name }}</span>
                                <span class="rounded-md bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800">
                                    {{ opd.count }}
                                </span>
                            </li>
                        </ul>
                        <p v-else class="mt-2 text-xs text-slate-500">
                            Belum ada permohonan yang masuk ke OPD.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </MainLayout>
</template>
