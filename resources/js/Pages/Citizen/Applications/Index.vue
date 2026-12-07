<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

defineProps({
    applications: {
        type: Array,
        required: true,
    },
});

const selectedApplication = ref(null);

function statusLabel(status) {
    const labels = {
        submitted: 'Diajukan',
        processing: 'Sedang Diproses',
        overdue: 'Melewati SLA',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        draft: 'Draft',
    };

    return labels[status] ?? status;
}

function statusClass(status) {
    const classes = {
        submitted: 'bg-sky-50 text-sky-800 ring-sky-200',
        processing: 'bg-amber-50 text-amber-800 ring-amber-200',
        overdue: 'bg-rose-100 text-rose-800 ring-rose-300',
        approved: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        rejected: 'bg-rose-50 text-rose-800 ring-rose-200',
        draft: 'bg-slate-100 text-slate-700 ring-slate-200',
    };

    return classes[status] ?? classes.draft;
}

function actionLabel(log) {
    if (log.notes?.includes('Permohonan Diterima')) {
        return 'Berkas diterima';
    }

    const labels = {
        approve: 'Disetujui',
        reject: 'Ditolak',
        revision: 'Perlu perbaikan',
    };

    return labels[log.action] ?? log.action;
}

function timeline(application) {
    return [
        {
            id: 'submitted',
            title: 'Permohonan diajukan',
            actor: null,
            notes: null,
            created_at: application.submitted_at,
        },
        ...application.logs.map((log) => ({
            ...log,
            title: `${actionLabel(log)} — ${log.step_name}`,
            actor: `${log.actor_title} (${log.actor_echelon})`,
        })),
    ];
}
</script>

<template>
    <Head title="Lacak Izin Saya" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                    Simulasi Sisi Warga
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Lacak Status Izin
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Pantau perkembangan permohonan dan catatan proses yang tercatat pada audit trail.
                </p>
            </header>

            <div v-if="applications.length" class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="application in applications"
                    :key="application.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                {{ application.service_name }}
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ application.organization_name }}
                            </p>
                        </div>
                        <span
                            :class="[
                                'inline-flex rounded-md px-2.5 py-1 text-xs font-semibold ring-1',
                                statusClass(application.status),
                            ]"
                        >
                            {{ statusLabel(application.status) }}
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal pengajuan</dt>
                            <dd class="mt-1 font-medium text-slate-800">
                                {{ application.submitted_at || '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Status SLA</dt>
                            <dd :class="['mt-1 font-medium', application.is_overdue ? 'text-rose-700' : 'text-slate-800']">
                                {{ application.sla_label }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                        <span class="text-xs text-slate-500">
                            {{ application.logs.length }} catatan audit
                        </span>
                        <button
                            type="button"
                            class="rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800"
                            @click="selectedApplication = application"
                        >
                            Lihat Detail
                        </button>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="text-base font-semibold text-slate-800">Belum ada permohonan izin</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Permohonan yang terhubung dengan akun Anda akan tampil di sini.
                </p>
            </div>
        </div>

        <div
            v-if="selectedApplication"
            class="fixed inset-0 z-30 flex items-center justify-center bg-slate-950/50 p-4"
            role="presentation"
            @click.self="selectedApplication = null"
        >
            <section
                class="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-7"
                role="dialog"
                aria-modal="true"
                aria-labelledby="application-detail-title"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                            Timeline perjalanan berkas
                        </p>
                        <h2 id="application-detail-title" class="mt-1 text-lg font-bold text-slate-900">
                            {{ selectedApplication.service_name }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ selectedApplication.organization_name }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        aria-label="Tutup detail"
                        @click="selectedApplication = null"
                    >
                        Tutup
                    </button>
                </div>

                <ol class="mt-6 space-y-0">
                    <li
                        v-for="(event, index) in timeline(selectedApplication)"
                        :key="event.id"
                        class="relative pb-6 pl-8 last:pb-0"
                    >
                        <span
                            :class="[
                                'absolute left-0 top-1 h-3 w-3 rounded-full ring-4 ring-white',
                                index === 0 ? 'bg-emerald-600' : 'bg-indigo-500',
                            ]"
                        />
                        <span
                            v-if="index < timeline(selectedApplication).length - 1"
                            class="absolute bottom-0 left-[5px] top-4 w-px bg-slate-200"
                        />
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">{{ event.title }}</h3>
                            <time class="text-xs text-slate-500">{{ event.created_at || 'Waktu tidak tersedia' }}</time>
                        </div>
                        <p v-if="event.actor" class="mt-1 text-xs text-slate-600">
                            Diproses oleh {{ event.actor }} · {{ event.organization_name }}
                        </p>
                        <p v-if="event.notes" class="mt-1 text-sm text-slate-700">
                            {{ event.notes }}
                        </p>
                    </li>
                </ol>
            </section>
        </div>
    </MainLayout>
</template>
