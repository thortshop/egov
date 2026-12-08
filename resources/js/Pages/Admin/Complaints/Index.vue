<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    complaints: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const activeComplaintId = ref(null);
const responseForms = reactive(Object.fromEntries(
    props.complaints.map((complaint) => [
        complaint.id,
        {
            status: 'in_progress',
            response_notes: '',
            processing: false,
        },
    ]),
));

function toggleResponseForm(complaint) {
    activeComplaintId.value = activeComplaintId.value === complaint.id ? null : complaint.id;
}

function respond(complaint) {
    const form = responseForms[complaint.id];
    form.processing = true;

    router.post(`/admin/complaints/${complaint.id}/respond`, {
        status: form.status,
        response_notes: form.response_notes,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            form.response_notes = '';
            activeComplaintId.value = null;
        },
        onFinish: () => {
            form.processing = false;
        },
    });
}

function statusLabel(status) {
    return {
        open: 'Baru',
        in_progress: 'Sedang Ditindaklanjuti',
        resolved: 'Selesai',
        rejected: 'Ditolak',
    }[status] ?? status;
}

function statusClass(status) {
    return {
        open: 'bg-amber-50 text-amber-800 ring-amber-200',
        in_progress: 'bg-indigo-50 text-indigo-800 ring-indigo-200',
        resolved: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        rejected: 'bg-rose-50 text-rose-800 ring-rose-200',
    }[status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
}
</script>

<template>
    <Head title="Pengaduan Masyarakat (Petugas)" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Simulasi Sisi Petugas
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Pengaduan Masyarakat
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Tinjau pengaduan warga dan catat tindak lanjut OPD.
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

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Warga / Pengaduan</th>
                            <th class="px-4 py-3">OPD / Kategori</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="complaint in complaints" :key="complaint.id">
                            <td class="min-w-72 px-4 py-4 align-top">
                                <div class="font-semibold text-slate-900">{{ complaint.title }}</div>
                                <p class="mt-1 max-w-xl whitespace-pre-line text-xs leading-5 text-slate-600">
                                    {{ complaint.description }}
                                </p>
                                <p class="mt-2 text-xs text-slate-500">
                                    {{ complaint.citizen.name }} · {{ complaint.created_at }}
                                </p>
                            </td>
                            <td class="min-w-48 px-4 py-4 align-top">
                                <div class="text-xs font-medium text-slate-800">{{ complaint.organization.name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ complaint.category }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 align-top">
                                <span
                                    :class="[
                                        'inline-flex rounded-md px-2.5 py-1 text-xs font-semibold ring-1',
                                        statusClass(complaint.status),
                                    ]"
                                >
                                    {{ statusLabel(complaint.status) }}
                                </span>
                                <p v-if="complaint.resolved_at" class="mt-2 text-xs text-slate-500">
                                    {{ complaint.resolved_at }}
                                </p>
                            </td>
                            <td class="min-w-64 px-4 py-4 align-top">
                                <p
                                    v-if="complaint.response_notes"
                                    class="mb-3 whitespace-pre-line text-xs leading-5 text-slate-700"
                                >
                                    {{ complaint.response_notes }}
                                </p>
                                <button
                                    v-if="['open', 'in_progress'].includes(complaint.status)"
                                    type="button"
                                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100"
                                    @click="toggleResponseForm(complaint)"
                                >
                                    {{ activeComplaintId === complaint.id ? 'Tutup' : 'Tindak Lanjut' }}
                                </button>

                                <form
                                    v-if="activeComplaintId === complaint.id"
                                    class="mt-3 space-y-2"
                                    @submit.prevent="respond(complaint)"
                                >
                                    <label class="block text-xs font-medium text-slate-700">
                                        Status tindak lanjut
                                        <select
                                            v-model="responseForms[complaint.id].status"
                                            required
                                            class="mt-1 w-full rounded-lg border-slate-300 text-xs"
                                        >
                                            <option value="in_progress">Sedang Ditindaklanjuti</option>
                                            <option value="resolved">Selesai</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-700">
                                        Catatan
                                        <textarea
                                            v-model="responseForms[complaint.id].response_notes"
                                            required
                                            maxlength="1000"
                                            rows="3"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-xs"
                                        />
                                    </label>
                                    <button
                                        type="submit"
                                        :disabled="responseForms[complaint.id].processing"
                                        class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-800 disabled:opacity-50"
                                    >
                                        {{ responseForms[complaint.id].processing ? 'Menyimpan...' : 'Simpan Tindak Lanjut' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr v-if="!complaints.length">
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada pengaduan yang masuk.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-xs text-slate-500">
                Dasar hukum: Perpres No. 76 Tahun 2013. Alur tindak lanjut ini merupakan asumsi simulasi.
            </p>
        </div>
    </MainLayout>
</template>
