<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import MainLayout from '../../Layouts/MainLayout.vue';

const props = defineProps({
    services: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    service_id: props.services[0]?.id ?? '',
    nik: '',
    applicant_name: '',
    documents: {},
});

const selectedService = computed(() =>
    props.services.find((service) => service.id === form.service_id) ?? null
);

watch(() => form.service_id, () => {
    form.documents = {};
});

function submitApplication() {
    form.post('/applications', {
        onSuccess: () => {
            form.reset('nik', 'applicant_name', 'documents');
        },
    });
}

function selectDocument(event, requirementId) {
    const file = event.target.files?.[0];
    if (file) {
        form.documents[requirementId] = file;
    } else {
        delete form.documents[requirementId];
    }
}
</script>

<template>
    <Head title="Ajukan Izin (Mode Warga)" />

    <MainLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <div>
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                    Simulasi Sisi Warga
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Formulir Pengajuan Permohonan Izin
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Gunakan identitas fiktif untuk mensimulasikan pengajuan layanan. Setiap permohonan otomatis tercatat pada audit trail.
                </p>
            </div>

            <form
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
                @submit.prevent="submitApplication"
            >
                <div>
                    <label for="applicant_name" class="block text-sm font-medium text-slate-800">
                        Nama Pemohon (Wajib Fiktif, Tanpa NIK Asli)
                    </label>
                    <input
                        id="applicant_name"
                        v-model="form.applicant_name"
                        type="text"
                        required
                        placeholder="Contoh: Budi Santoso (Fiktif)"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                    >
                    <p v-if="form.errors.applicant_name" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.applicant_name }}
                    </p>
                </div>

                <div>
                    <label for="nik" class="block text-sm font-medium text-slate-800">
                        NIK (16 digit fiktif)
                    </label>
                    <input
                        id="nik"
                        v-model="form.nik"
                        type="text"
                        inputmode="numeric"
                        maxlength="16"
                        required
                        autocomplete="off"
                        placeholder="Masukkan NIK fiktif yang terdaftar"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                    >
                    <p class="mt-1 text-xs text-slate-500">
                        Gunakan data simulasi; jangan masukkan NIK asli.
                    </p>
                    <p v-if="form.errors.nik" class="mt-1 text-xs text-rose-600" role="alert">
                        {{ form.errors.nik }}
                    </p>
                </div>

                <div>
                    <label for="service_id" class="block text-sm font-medium text-slate-800">
                        Pilih Jenis Layanan Perizinan
                    </label>
                    <select
                        id="service_id"
                        v-model="form.service_id"
                        required
                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                    >
                        <option
                            v-for="service in services"
                            :key="service.id"
                            :value="service.id"
                        >
                            {{ service.name }} — {{ service.organization_name }}
                        </option>
                    </select>
                    <p v-if="form.errors.service_id" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.service_id }}
                    </p>
                </div>

                <div
                    v-if="selectedService"
                    class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-800">
                            Persyaratan Dokumen ({{ selectedService.name }})
                        </h2>
                        <span
                            v-if="selectedService.is_assumption"
                            class="inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-amber-200"
                        >
                            Asumsi Simulasi
                        </span>
                    </div>
                    <ul class="mt-2.5 space-y-3 text-xs text-slate-700">
                        <li
                            v-for="req in selectedService.requirements"
                            :key="`${form.service_id}-${req.id}`"
                            class="grid gap-2 border-t border-slate-200 pt-3 sm:grid-cols-[1fr_auto]"
                        >
                            <div class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" />
                                <span>{{ req.name }}</span>
                                <span class="rounded bg-white px-1.5 py-0.5 text-[11px] text-slate-600 ring-1 ring-slate-200">
                                    {{ req.is_mandatory ? 'Wajib' : 'Opsional' }}
                                </span>
                            </div>
                            <div>
                                <input
                                    :id="`document-${req.id}`"
                                    type="file"
                                    accept=".pdf,.jpg,.png,application/pdf,image/jpeg,image/png"
                                    class="block w-full text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-emerald-50 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-emerald-800 hover:file:bg-emerald-100"
                                    @change="selectDocument($event, req.id)"
                                >
                                <p class="mt-1 text-[11px] text-slate-500">PDF/JPG/PNG, maksimal 2 MB.</p>
                                <p
                                    v-if="form.errors[`documents.${req.id}`]"
                                    class="mt-1 text-xs text-rose-600"
                                    role="alert"
                                >
                                    {{ form.errors[`documents.${req.id}`] }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Permohonan' }}
                    </button>
                </div>
            </form>
        </div>
    </MainLayout>
</template>
