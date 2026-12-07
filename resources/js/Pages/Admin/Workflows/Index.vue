<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    services: {
        type: Array,
        required: true,
    },
    organizations: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const slaForms = reactive({});
const stepForms = reactive({});

function slaForm(step) {
    if (!slaForms[step.id]) {
        slaForms[step.id] = { sla_hours: step.sla_hours, processing: false };
    }

    return slaForms[step.id];
}

function stepForm(service) {
    if (!stepForms[service.id]) {
        stepForms[service.id] = {
            name: '',
            role_required: '',
            sla_hours: 24,
            organization_id: '',
            legal_basis: 'Asumsi simulasi: ',
            source_document: '',
            is_assumption: true,
            processing: false,
        };
    }

    return stepForms[service.id];
}

function updateSla(step) {
    const form = slaForm(step);
    form.processing = true;

    router.patch(`/admin/workflows/${step.id}/sla`, {
        sla_hours: form.sla_hours,
    }, {
        preserveScroll: true,
        onFinish: () => {
            form.processing = false;
        },
    });
}

function createStep(service) {
    const form = stepForm(service);
    form.processing = true;

    router.post(`/admin/workflows/${service.id}/steps`, {
        name: form.name,
        role_required: form.role_required,
        sla_hours: form.sla_hours,
        organization_id: form.organization_id || null,
        legal_basis: form.legal_basis,
        source_document: form.source_document || null,
        is_assumption: form.is_assumption,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            Object.assign(form, {
                name: '',
                role_required: '',
                sla_hours: 24,
                organization_id: '',
                legal_basis: 'Asumsi simulasi: ',
                source_document: '',
                is_assumption: true,
            });
        },
        onFinish: () => {
            form.processing = false;
        },
    });
}

function deleteStep(step) {
    if (!window.confirm(`Hapus langkah "${step.name}"?`)) {
        return;
    }

    router.delete(`/admin/workflows/${step.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Pengaturan Alur (Mode Petugas)" />

    <MainLayout>
        <div class="space-y-6">
            <header class="space-y-3">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Konfigurasi Simulator · Mode Petugas
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Pengaturan Alur &amp; SLA
                </h1>
                <p class="text-sm text-slate-600">
                    Kelola tahapan layanan dan target waktu untuk simulasi kebijakan birokrasi.
                </p>
                <div class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-sm font-medium text-amber-900">
                    Perubahan ini akan mempengaruhi simulasi perizinan selanjutnya.
                </div>
            </header>

            <div
                v-if="Object.keys(page.props.errors || {}).length"
                class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                role="alert"
            >
                <div v-for="(message, field) in page.props.errors" :key="field">
                    {{ message }}
                </div>
            </div>

            <section
                v-for="service in props.services"
                :key="service.id"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs"
            >
                <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">{{ service.name }}</h2>
                    <p class="mt-1 text-xs text-slate-600">
                        OPD penyelenggara: {{ service.organization_name }}
                    </p>
                </div>

                <div class="space-y-5 p-5">
                    <div v-if="service.workflow_steps.length" class="space-y-3">
                        <article
                            v-for="step in service.workflow_steps"
                            :key="step.id"
                            class="grid gap-4 rounded-lg border border-slate-200 p-4 lg:grid-cols-[minmax(0,1fr)_auto]"
                        >
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900">
                                        {{ step.step_order }}. {{ step.name }}
                                    </span>
                                    <span
                                        v-if="step.is_cross_opd"
                                        class="rounded bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800"
                                    >
                                        Lintas OPD
                                    </span>
                                    <span
                                        v-if="step.is_assumption"
                                        class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900"
                                    >
                                        Asumsi simulasi
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-600">
                                    {{ step.organization_name }} · {{ step.role_required }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-end gap-2">
                                <form class="flex items-end gap-2" @submit.prevent="updateSla(step)">
                                    <label class="text-xs font-medium text-slate-700">
                                        SLA (jam)
                                        <input
                                            v-model.number="slaForm(step).sla_hours"
                                            type="number"
                                            min="1"
                                            required
                                            class="mt-1 block w-24 rounded-md border border-slate-300 px-2.5 py-2 text-sm text-slate-900 focus:border-indigo-600 focus:outline-none"
                                        >
                                    </label>
                                    <button
                                        type="submit"
                                        :disabled="slaForm(step).processing"
                                        class="rounded-md bg-indigo-700 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                                    >
                                        Edit SLA
                                    </button>
                                </form>
                                <button
                                    type="button"
                                    class="rounded-md border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                    @click="deleteStep(step)"
                                >
                                    Hapus Langkah
                                </button>
                            </div>
                        </article>
                    </div>
                    <p v-else class="text-sm text-slate-500">
                        Layanan ini belum memiliki langkah workflow.
                    </p>

                    <form
                        class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4"
                        @submit.prevent="createStep(service)"
                    >
                        <h3 class="text-sm font-semibold text-slate-900">Tambah Langkah</h3>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <label class="text-xs font-medium text-slate-700">
                                Nama langkah
                                <input
                                    v-model="stepForm(service).name"
                                    required
                                    maxlength="255"
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                            </label>
                            <label class="text-xs font-medium text-slate-700">
                                Peran yang dibutuhkan
                                <input
                                    v-model="stepForm(service).role_required"
                                    required
                                    maxlength="255"
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                            </label>
                            <label class="text-xs font-medium text-slate-700">
                                OPD penanggung jawab
                                <select
                                    v-model="stepForm(service).organization_id"
                                    class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                                    <option value="">Gunakan OPD penyelenggara</option>
                                    <option
                                        v-for="organization in props.organizations"
                                        :key="organization.id"
                                        :value="organization.id"
                                    >
                                        {{ organization.name }}
                                    </option>
                                </select>
                            </label>
                            <label class="text-xs font-medium text-slate-700">
                                SLA (jam)
                                <input
                                    v-model.number="stepForm(service).sla_hours"
                                    type="number"
                                    min="1"
                                    required
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                            </label>
                            <label class="text-xs font-medium text-slate-700">
                                Dasar hukum / uraian asumsi
                                <input
                                    v-model="stepForm(service).legal_basis"
                                    required
                                    maxlength="255"
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                            </label>
                            <label class="text-xs font-medium text-slate-700">
                                Dokumen sumber
                                <input
                                    v-model="stepForm(service).source_document"
                                    :required="!stepForm(service).is_assumption"
                                    maxlength="255"
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                                >
                            </label>
                        </div>
                        <label class="mt-3 flex items-center gap-2 text-xs text-slate-700">
                            <input
                                v-model="stepForm(service).is_assumption"
                                type="checkbox"
                                class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600"
                            >
                            Tandai sebagai asumsi simulasi
                        </label>
                        <button
                            type="submit"
                            :disabled="stepForm(service).processing"
                            class="mt-4 rounded-md bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
                        >
                            Tambah Langkah
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </MainLayout>
</template>
