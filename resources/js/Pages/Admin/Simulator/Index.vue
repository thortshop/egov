<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    simulationDate: {
        type: Object,
        required: true,
    },
    applicationCount: {
        type: Number,
        required: true,
    },
});

const confirmingReset = ref(false);
const resetForm = useForm({
    confirmation: '',
});
const canReset = computed(() => resetForm.confirmation === 'RESET');

function beginReset() {
    confirmingReset.value = true;
}

function cancelReset() {
    confirmingReset.value = false;
    resetForm.reset();
    resetForm.clearErrors();
}

function resetSimulation() {
    if (!canReset.value || resetForm.processing) {
        return;
    }

    resetForm.post('/simulator/reset', {
        onSuccess: () => {
            confirmingReset.value = false;
            resetForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Pusat Kendali Simulasi" />

    <MainLayout>
        <div class="space-y-6">
            <header class="space-y-2">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Administrasi · Mode Petugas
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Pusat Kendali Simulasi
                </h1>
                <p class="text-sm text-slate-600">
                    Pantau waktu simulasi dan jumlah pengajuan, atau kembalikan simulasi ke kondisi awal.
                </p>
            </header>

            <section class="grid gap-4 sm:grid-cols-2" aria-label="Status simulasi">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-semibold text-slate-600">Waktu Saat Ini</h2>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        {{ props.simulationDate.formatted }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ props.simulationDate.is_simulated ? 'Waktu sedang disimulasikan.' : 'Mengikuti waktu aktual.' }}
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-semibold text-slate-600">Total Data Pengajuan</h2>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        {{ props.applicationCount }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Pengajuan simulasi yang tersimpan saat ini.</p>
                </article>
            </section>

            <section class="rounded-xl border border-rose-200 bg-white p-5 shadow-xs sm:p-6">
                <div class="max-w-3xl">
                    <h2 class="text-lg font-bold text-slate-900">Reset Seluruh Simulasi</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Tindakan ini menghapus seluruh pengajuan, dokumen, log, notifikasi, dan audit log simulasi.
                        Konfigurasi SLA/alur kerja dan waktu simulasi akan dikembalikan ke kondisi awal.
                        Data master tetap dipertahankan. Tindakan ini tidak dapat dibatalkan.
                    </p>

                    <button
                        v-if="!confirmingReset"
                        type="button"
                        class="mt-5 inline-flex min-h-12 items-center justify-center rounded-lg bg-rose-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700"
                        @click="beginReset"
                    >
                        Reset Seluruh Simulasi
                    </button>

                    <form
                        v-else
                        class="mt-5 space-y-4 rounded-lg border border-rose-200 bg-rose-50 p-4"
                        @submit.prevent="resetSimulation"
                    >
                        <div>
                            <label for="reset-confirmation" class="block text-sm font-semibold text-rose-950">
                                Ketik RESET untuk mengonfirmasi
                            </label>
                            <input
                                id="reset-confirmation"
                                v-model="resetForm.confirmation"
                                type="text"
                                autocomplete="off"
                                class="mt-2 block w-full max-w-sm rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-200"
                                :aria-invalid="Boolean(resetForm.errors.confirmation)"
                                aria-describedby="reset-confirmation-help"
                            >
                            <p id="reset-confirmation-help" class="mt-1 text-xs text-rose-800">
                                Konfirmasi harus sama persis dengan RESET.
                            </p>
                            <p v-if="resetForm.errors.confirmation" class="mt-1 text-sm font-medium text-rose-800">
                                {{ resetForm.errors.confirmation }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <button
                                type="submit"
                                class="rounded-lg bg-rose-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-800 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="!canReset || resetForm.processing"
                            >
                                {{ resetForm.processing ? 'Mereset...' : 'Konfirmasi Reset' }}
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                :disabled="resetForm.processing"
                                @click="cancelReset"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </MainLayout>
</template>
