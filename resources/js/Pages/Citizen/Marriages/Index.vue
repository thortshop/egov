<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

defineProps({
    marriages: {
        type: Array,
        required: true,
    },
    statuses: {
        type: Object,
        required: true,
    },
});

const formVisible = ref(false);
const form = useForm({
    groom_name: '',
    bride_name: '',
    dowry_amount: '',
});

function submitMarriage() {
    form.post('/citizen/marriages', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            formVisible.value = false;
        },
    });
}

function formatAmount(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(amount));
}

function formatDate(date) {
    if (!date) {
        return 'Belum ditetapkan';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeZone: 'UTC',
    }).format(new Date(`${date}T00:00:00Z`));
}
</script>

<template>
    <Head title="Layanan Pernikahan (KUA)" />

    <MainLayout>
        <div class="space-y-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                        Simulasi Sisi Warga
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        Layanan Pernikahan (KUA)
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Ajukan pendaftaran pernikahan simulasi dan pantau verifikasi berkas serta jadwal akad.
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800"
                    @click="formVisible = !formVisible"
                >
                    {{ formVisible ? 'Tutup Formulir' : 'Ajukan Pendaftaran Nikah' }}
                </button>
            </header>

            <form
                v-if="formVisible"
                class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-2"
                @submit.prevent="submitMarriage"
            >
                <div class="md:col-span-2">
                    <h2 class="font-semibold text-slate-900">Formulir Pendaftaran Pernikahan</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Dasar hukum: UU No. 1 Tahun 1974 tentang Perkawinan &amp; PMA No. 20 Tahun 2019.
                        Alur koordinasi dan status pada simulator merupakan asumsi pembelajaran. Gunakan nama fiktif, bukan data warga nyata.
                    </p>
                </div>

                <label class="text-sm font-medium text-slate-700">
                    Nama calon pengantin pria
                    <input
                        v-model="form.groom_name"
                        required
                        maxlength="255"
                        type="text"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                    <span v-if="form.errors.groom_name" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.groom_name }}
                    </span>
                </label>

                <label class="text-sm font-medium text-slate-700">
                    Nama calon pengantin wanita
                    <input
                        v-model="form.bride_name"
                        required
                        maxlength="255"
                        type="text"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                    <span v-if="form.errors.bride_name" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.bride_name }}
                    </span>
                </label>

                <label class="text-sm font-medium text-slate-700 md:col-span-2">
                    Nilai mahar (rupiah)
                    <input
                        v-model="form.dowry_amount"
                        required
                        min="0"
                        step="0.01"
                        type="number"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm"
                    >
                    <span v-if="form.errors.dowry_amount" class="mt-1 block text-xs text-rose-700">
                        {{ form.errors.dowry_amount }}
                    </span>
                </label>

                <div class="md:col-span-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan' }}
                    </button>
                </div>
            </form>

            <section v-if="marriages.length" class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="marriage in marriages"
                    :key="marriage.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-900">
                                {{ marriage.groom_name }} &amp; {{ marriage.bride_name }}
                            </h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Jadwal akad: {{ formatDate(marriage.wedding_date) }}
                            </p>
                        </div>
                        <span class="inline-flex rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                            {{ statuses[marriage.status] ?? marriage.status }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-xs">
                        <div>
                            <dt class="text-slate-500">Mahar</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ formatAmount(marriage.dowry_amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Diajukan</dt>
                            <dd class="mt-1 font-medium text-slate-800">{{ marriage.created_at }}</dd>
                        </div>
                    </dl>

                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                        Dasar hukum: {{ marriage.legal_basis }} · Asumsi alur simulasi.
                    </p>
                </article>
            </section>

            <div
                v-else
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="text-base font-semibold text-slate-800">Belum ada pendaftaran pernikahan</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pengajuan yang Anda kirim akan tampil di halaman ini.
                </p>
            </div>
        </div>
    </MainLayout>
</template>
