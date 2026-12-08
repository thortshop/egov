<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

defineProps({
    complaints: {
        type: Array,
        required: true,
    },
    organizations: {
        type: Array,
        required: true,
    },
});

const formVisible = ref(false);
const form = useForm({
    organization_id: '',
    title: '',
    description: '',
    category: '',
});

function submitComplaint() {
    form.post('/citizen/complaints', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            formVisible.value = false;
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
    <Head title="Pengaduan Masyarakat Saya" />

    <MainLayout>
        <div class="space-y-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                        Simulasi Sisi Warga
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        Pengaduan Masyarakat
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Sampaikan pengaduan simulasi kepada OPD dan pantau tindak lanjutnya.
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800"
                    @click="formVisible = !formVisible"
                >
                    {{ formVisible ? 'Tutup Formulir' : 'Buat Pengaduan Baru' }}
                </button>
            </header>

            <form
                v-if="formVisible"
                class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-2"
                @submit.prevent="submitComplaint"
            >
                <div class="md:col-span-2">
                    <h2 class="font-semibold text-slate-900">Formulir Pengaduan</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Dasar hukum: Perpres No. 76 Tahun 2013. Alur dan kategori pada simulator merupakan asumsi simulasi.
                    </p>
                </div>

                <label class="text-sm font-medium text-slate-700">
                    OPD tujuan
                    <select
                        v-model="form.organization_id"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                        <option value="" disabled>Pilih OPD tujuan</option>
                        <option v-for="organization in organizations" :key="organization.id" :value="organization.id">
                            {{ organization.name }}
                        </option>
                    </select>
                    <span v-if="form.errors.organization_id" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.organization_id }}
                    </span>
                </label>

                <label class="text-sm font-medium text-slate-700">
                    Kategori
                    <input
                        v-model="form.category"
                        required
                        maxlength="100"
                        type="text"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                        placeholder="Contoh: Infrastruktur"
                    >
                    <span v-if="form.errors.category" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.category }}
                    </span>
                </label>

                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    Judul pengaduan
                    <input
                        v-model="form.title"
                        required
                        maxlength="150"
                        type="text"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                    <span v-if="form.errors.title" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.title }}
                    </span>
                </label>

                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    Uraian
                    <textarea
                        v-model="form.description"
                        required
                        maxlength="5000"
                        rows="4"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    />
                    <span v-if="form.errors.description" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.description }}
                    </span>
                </label>

                <div class="md:col-span-2">
                    <button
                        type="submit"
                        :disabled="form.processing || !organizations.length"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Pengaduan' }}
                    </button>
                </div>
            </form>

            <section v-if="complaints.length" class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="complaint in complaints"
                    :key="complaint.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ complaint.title }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ complaint.organization.name }}</p>
                        </div>
                        <span
                            :class="[
                                'inline-flex rounded-md px-2.5 py-1 text-xs font-semibold ring-1',
                                statusClass(complaint.status),
                            ]"
                        >
                            {{ statusLabel(complaint.status) }}
                        </span>
                    </div>

                    <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ complaint.description }}
                    </p>

                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-xs">
                        <div>
                            <dt class="text-slate-500">Kategori</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ complaint.category }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Dibuat</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ complaint.created_at }}</dd>
                        </div>
                    </dl>

                    <div
                        v-if="complaint.response_notes"
                        class="mt-4 rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-950"
                    >
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-indigo-700">
                            Catatan Tindak Lanjut
                        </h3>
                        <p class="mt-1 whitespace-pre-line">{{ complaint.response_notes }}</p>
                    </div>

                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                        Dasar hukum: {{ complaint.legal_basis }} · Asumsi simulasi
                    </p>
                </article>
            </section>

            <div
                v-else
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="text-base font-semibold text-slate-800">Belum ada pengaduan</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pengaduan yang Anda kirim akan tampil di halaman ini.
                </p>
            </div>
        </div>
    </MainLayout>
</template>
