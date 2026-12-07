<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    applications: {
        type: Array,
        required: true,
    },
    positions: {
        type: Array,
        required: true,
    },
    opd: {
        type: Object,
        default: null,
    },
    scope: {
        type: String,
        default: 'my',
    },
});

const defaultActorId = props.positions[0]?.id ?? '';
const formState = reactive({});
const selectedDocument = ref(null);

function getState(applicationId) {
    if (!formState[applicationId]) {
        formState[applicationId] = {
            actor_id: defaultActorId,
            notes: '',
            processing: false,
        };
    }

    return formState[applicationId];
}

function submitDecision(applicationId, action) {
    const state = getState(applicationId);
    state.processing = true;

    router.post(
        `/admin/applications/${applicationId}/action`,
        {
            action,
            actor_id: state.actor_id,
            notes: state.notes,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                state.processing = false;
            },
        }
    );
}

function setTaskScope(scope) {
    router.get(
        '/admin/applications',
        scope === 'all' ? { scope: 'all' } : {},
        {
            preserveScroll: true,
            replace: true,
        }
    );
}

function verifyDocument(documentId) {
    router.post(`/admin/documents/${documentId}/verify`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            selectedDocument.value = null;
        },
    });
}

function statusBadgeClass(status) {
    const map = {
        submitted: 'bg-sky-50 text-sky-800 ring-sky-200',
        processing: 'bg-amber-50 text-amber-800 ring-amber-200',
        overdue: 'bg-rose-100 text-rose-800 ring-rose-300',
        approved: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        rejected: 'bg-rose-50 text-rose-800 ring-rose-200',
        draft: 'bg-slate-100 text-slate-700 ring-slate-200',
    };

    return map[status] || 'bg-slate-100 text-slate-700 ring-slate-200';
}

function slaBadgeClass(app) {
    if (app.is_overdue) {
        return 'bg-rose-100 text-rose-800 ring-rose-300';
    }

    if (app.sla_label === 'Selesai') {
        return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    }

    return 'bg-amber-50 text-amber-800 ring-amber-200';
}
</script>

<template>
    <Head title="Pemrosesan Izin (Mode Petugas)" />

    <MainLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                        Simulasi Sisi Petugas OPD
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        Daftar Permohonan Perizinan Masuk
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Proses keputusan Approve atau Reject beserta aktor jabatan dan catatan ke dalam ApplicationLog.
                    </p>
                </div>

                <div class="rounded-lg bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-xs ring-1 ring-slate-200">
                    Total Permohonan: <span class="font-bold text-slate-900">{{ applications.length }}</span>
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-slate-800">
                    Tugas untuk: <span class="text-indigo-800">{{ opd?.name || 'OPD tidak ditentukan' }}</span>
                </p>
                <div class="inline-flex self-start rounded-lg bg-slate-100 p-1 sm:self-auto" aria-label="Filter tugas">
                    <button
                        type="button"
                        :aria-pressed="scope === 'my'"
                        :class="scope === 'my' ? 'bg-white text-indigo-800 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold"
                        @click="setTaskScope('my')"
                    >
                        Tugas OPD Saya
                    </button>
                    <button
                        type="button"
                        :aria-pressed="scope === 'all'"
                        :class="scope === 'all' ? 'bg-white text-indigo-800 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold"
                        @click="setTaskScope('all')"
                    >
                        Semua Tugas
                    </button>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3.5">Pemohon &amp; Layanan</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">SLA Tracker</th>
                                <th class="px-4 py-3.5">Alur Langkah &amp; Audit Trail</th>
                                <th class="px-4 py-3.5">Aksi Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white align-top">
                            <tr
                                v-for="app in applications"
                                :key="app.id"
                                :class="app.is_overdue ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/70'"
                            >
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ app.applicant_name }}</div>
                                    <div class="mt-0.5 text-xs text-slate-600">NIK: {{ app.nik || '—' }}</div>
                                    <div class="mt-0.5 text-xs font-medium text-slate-700">{{ app.service_name }}</div>
                                    <div class="text-xs text-slate-500">{{ app.organization_name }}</div>
                                    <div v-if="app.submitted_at" class="mt-1 text-[11px] text-slate-400">
                                        Diajukan: {{ app.submitted_at }}
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold uppercase ring-1',
                                            statusBadgeClass(app.status),
                                        ]"
                                    >
                                        {{ app.status }}
                                    </span>
                                    <div v-if="app.completed_at" class="mt-1.5 text-[11px] text-slate-500">
                                        Selesai: {{ app.completed_at }}
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1',
                                            slaBadgeClass(app),
                                        ]"
                                    >
                                        {{ app.sla_label }}
                                    </span>
                                    <div class="mt-1.5 text-[11px] text-slate-500">
                                        Batas: {{ app.deadline_at }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Total SLA: {{ app.total_sla_hours }} Jam
                                    </div>
                                </td>
                                <td class="px-4 py-4 space-y-3">
                                    <div>
                                        <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                            Tahapan SOP Lintas-OPD
                                        </div>
                                        <ol class="space-y-1.5">
                                            <li
                                                v-for="step in app.workflow_steps"
                                                :key="step.id"
                                                :class="[
                                                    'rounded-lg border px-2.5 py-1.5 text-xs',
                                                    step.is_cross_opd
                                                        ? 'border-indigo-200 bg-indigo-50/70'
                                                        : 'border-slate-200 bg-white',
                                                ]"
                                            >
                                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                    <span class="font-medium text-slate-900">
                                                        {{ step.step_order }}. {{ step.name }}
                                                    </span>
                                                    <span
                                                        v-if="step.is_cross_opd"
                                                        class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800 ring-1 ring-indigo-300"
                                                    >
                                                        Lintas OPD
                                                    </span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-600">
                                                    OPD: {{ step.organization_name }} · SLA: {{ step.sla_hours }} jam
                                                </div>
                                            </li>
                                        </ol>
                                    </div>

                                    <div>
                                        <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                            Berkas Persyaratan
                                        </div>
                                        <div v-if="app.documents.length" class="space-y-1.5">
                                            <button
                                                v-for="document in app.documents"
                                                :key="document.id"
                                                type="button"
                                                class="block rounded-md bg-indigo-50 px-2.5 py-1.5 text-left text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200 hover:bg-indigo-100"
                                                @click="selectedDocument = document"
                                            >
                                                Lihat Berkas · {{ document.requirement_name }}
                                                <span v-if="document.is_verified" class="ml-1 text-emerald-700">Terverifikasi</span>
                                            </button>
                                        </div>
                                        <p v-else class="text-xs text-slate-500">Belum ada berkas yang diunggah.</p>
                                    </div>

                                    <div>
                                        <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                            Riwayat Audit Trail
                                        </div>
                                        <ol class="space-y-2">
                                            <li
                                                v-for="log in app.logs"
                                                :key="log.id"
                                                class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs"
                                            >
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="font-semibold text-slate-800">{{ log.step_name }}</span>
                                                    <div class="flex items-center gap-1">
                                                        <span
                                                            v-if="log.is_cross_opd"
                                                            class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800 ring-1 ring-indigo-300"
                                                        >
                                                            Lintas OPD
                                                        </span>
                                                        <span class="rounded bg-white px-1.5 py-0.5 text-[11px] font-medium uppercase text-slate-700 ring-1 ring-slate-200">
                                                            {{ log.action }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-500">
                                                    OPD Langkah: {{ log.organization_name }}
                                                </div>
                                                <div class="mt-0.5 text-slate-600">
                                                    Aktor: {{ log.actor_title }} ({{ log.actor_echelon }})
                                                </div>
                                                <div v-if="log.notes" class="mt-0.5 text-slate-700">
                                                    "{{ log.notes }}"
                                                </div>
                                            </li>
                                        </ol>
                                    </div>
                                </td>
                                <td class="px-4 py-4 min-w-[260px]">
                                    <div
                                        v-if="(app.raw_status === 'submitted' || app.raw_status === 'processing') && app.active_step_organization_id === opd?.id"
                                        class="space-y-2.5"
                                    >
                                        <select
                                            v-model="getState(app.id).actor_id"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-indigo-600 focus:outline-none"
                                        >
                                            <option
                                                v-for="pos in positions"
                                                :key="pos.id"
                                                :value="pos.id"
                                            >
                                                {{ pos.title }} ({{ pos.echelon }})
                                            </option>
                                        </select>
                                        <input
                                            v-model="getState(app.id).notes"
                                            type="text"
                                            placeholder="Catatan verifikasi/keputusan..."
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:outline-none"
                                        >
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                :disabled="getState(app.id).processing"
                                                class="flex-1 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                                                @click="submitDecision(app.id, 'approve')"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                type="button"
                                                :disabled="getState(app.id).processing"
                                                class="flex-1 rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-800 disabled:opacity-50"
                                                @click="submitDecision(app.id, 'reject')"
                                            >
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                    <div v-else class="text-xs font-medium text-slate-500">
                                        {{ app.raw_status === 'submitted' || app.raw_status === 'processing' ? 'Tugas ini berada di OPD lain.' : 'Keputusan final telah tercatat.' }}
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="applications.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada permohonan izin yang masuk. Beralihlah ke Mode Warga untuk mengajukan permohonan simulasi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div
            v-if="selectedDocument"
            class="fixed inset-0 z-30 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="document-preview-title"
            @click.self="selectedDocument = null"
        >
            <section class="w-full max-w-3xl space-y-4 rounded-2xl bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="document-preview-title" class="text-lg font-semibold text-slate-900">
                            {{ selectedDocument.requirement_name }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ selectedDocument.is_verified ? 'Berkas terverifikasi' : 'Menunggu verifikasi petugas' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        @click="selectedDocument = null"
                    >
                        Tutup
                    </button>
                </div>

                <img
                    v-if="selectedDocument.is_image"
                    :src="selectedDocument.file_url"
                    :alt="`Pratinjau ${selectedDocument.requirement_name}`"
                    class="max-h-[65vh] w-full rounded-lg border border-slate-200 object-contain"
                >
                <a
                    :href="selectedDocument.file_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800 underline hover:bg-slate-200"
                >
                    Buka / Unduh Berkas
                </a>

                <div class="flex justify-end border-t border-slate-200 pt-3">
                    <button
                        v-if="!selectedDocument.is_verified"
                        type="button"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                        @click="verifyDocument(selectedDocument.id)"
                    >
                        Verifikasi Berkas
                    </button>
                    <span v-else class="text-sm font-semibold text-emerald-700">
                        Berkas sudah diverifikasi
                    </span>
                </div>
            </section>
        </div>
    </MainLayout>
</template>
