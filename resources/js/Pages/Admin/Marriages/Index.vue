<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    marriages: {
        type: Array,
        required: true,
    },
    statuses: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const forms = reactive(Object.fromEntries(
    props.marriages.map((marriage) => [
        marriage.id,
        {
            wedding_date: '',
            processing: false,
        },
    ]),
));

function verifyDocuments(marriage) {
    const form = forms[marriage.id];
    form.processing = true;

    router.post(`/admin/marriages/${marriage.id}/verify-docs`, {}, {
        preserveScroll: true,
        onFinish: () => {
            form.processing = false;
        },
    });
}

function registerKua(marriage) {
    const form = forms[marriage.id];
    form.processing = true;

    router.post(`/admin/marriages/${marriage.id}/register-kua`, {
        wedding_date: form.wedding_date,
    }, {
        preserveScroll: true,
        onFinish: () => {
            form.processing = false;
        },
    });
}
</script>

<template>
    <Head title="Layanan Pernikahan (KUA) — Petugas" />

    <MainLayout>
        <div class="space-y-6">
            <header>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Simulasi Sisi Petugas
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Layanan Pernikahan (KUA)
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Verifikasi berkas N1-N4 dan catat jadwal akad/penyelesaian pendaftaran KUA.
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
                            <th class="px-4 py-3">Pemohon / Pasangan</th>
                            <th class="px-4 py-3">Mahar</th>
                            <th class="px-4 py-3">Jadwal Akad</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="marriage in marriages" :key="marriage.id">
                            <td class="min-w-64 px-4 py-4 align-top">
                                <div class="font-semibold text-slate-900">
                                    {{ marriage.groom_name }} &amp; {{ marriage.bride_name }}
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Pemohon: {{ marriage.citizen.name }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 align-top">
                                Rp {{ Number(marriage.dowry_amount).toLocaleString('id-ID') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 align-top">
                                {{ marriage.wedding_date ?? 'Belum ditetapkan' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 align-top">
                                <span class="inline-flex rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                                    {{ statuses[marriage.status] ?? marriage.status }}
                                </span>
                            </td>
                            <td class="min-w-64 px-4 py-4 align-top">
                                <button
                                    v-if="marriage.status === 'waiting_for_n1_n4'"
                                    type="button"
                                    :disabled="forms[marriage.id].processing"
                                    class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-800 disabled:opacity-50"
                                    @click="verifyDocuments(marriage)"
                                >
                                    {{ forms[marriage.id].processing ? 'Memproses...' : 'Verifikasi Berkas N1-N4' }}
                                </button>

                                <form
                                    v-else-if="marriage.status === 'registered_kua'"
                                    class="space-y-2"
                                    @submit.prevent="registerKua(marriage)"
                                >
                                    <label class="block text-xs font-medium text-slate-700">
                                        Tanggal akad
                                        <input
                                            v-model="forms[marriage.id].wedding_date"
                                            required
                                            type="date"
                                            class="mt-1 w-full rounded-lg border-slate-300 text-xs"
                                        >
                                    </label>
                                    <button
                                        type="submit"
                                        :disabled="forms[marriage.id].processing"
                                        class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                                    >
                                        {{ forms[marriage.id].processing ? 'Memproses...' : 'Daftarkan ke KUA' }}
                                    </button>
                                </form>
                                <span v-else class="text-xs text-slate-500">
                                    Tidak ada tindakan lanjutan.
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!marriages.length">
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada pendaftaran pernikahan yang masuk.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-xs text-slate-500">
                Dasar hukum: UU No. 1 Tahun 1974 tentang Perkawinan &amp; PMA No. 20 Tahun 2019.
                Alur N1-N4 dan status merupakan asumsi simulasi pembelajaran.
            </p>
        </div>
    </MainLayout>
</template>
