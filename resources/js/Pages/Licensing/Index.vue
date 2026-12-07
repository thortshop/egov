<script setup>
import { Head } from '@inertiajs/vue3';
import MainLayout from '../../Layouts/MainLayout.vue';

defineProps({
    services: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <Head title="Layanan Perizinan" />

    <MainLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Katalog Layanan &amp; Alur Kerja Perizinan
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Daftar layanan perizinan beserta syarat dokumen, tahapan SOP, target SLA, dan status keterlacakan regulasi (INVARIANT 2).
                </p>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3.5">Layanan</th>
                                <th class="px-4 py-3.5">OPD Penyelenggara</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5">Keterlacakan (Legal Basis / Asumsi)</th>
                                <th class="px-4 py-3.5">Syarat Dokumen</th>
                                <th class="px-4 py-3.5">Tahapan Alur Kerja (SLA)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white align-top">
                            <tr
                                v-for="service in services"
                                :key="service.id"
                                class="hover:bg-slate-50/70"
                            >
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ service.name }}</div>
                                    <p v-if="service.description" class="mt-1 max-w-xs text-xs text-slate-500">
                                        {{ service.description }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-slate-700">
                                    {{ service.organization_name }}
                                </td>
                                <td class="px-4 py-4">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1',
                                            service.is_active
                                                ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                : 'bg-slate-100 text-slate-600 ring-slate-200',
                                        ]"
                                    >
                                        {{ service.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div v-if="service.legal_basis" class="text-xs font-medium text-slate-800">
                                        {{ service.legal_basis }}
                                    </div>
                                    <div v-if="service.source_document" class="text-xs text-slate-500">
                                        {{ service.source_document }}
                                    </div>
                                    <span
                                        v-if="service.is_assumption"
                                        class="inline-flex items-center rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-amber-200"
                                    >
                                        Asumsi Simulasi (is_assumption)
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <ul class="space-y-1.5">
                                        <li
                                            v-for="req in service.requirements"
                                            :key="req.id"
                                            class="flex items-center gap-2 text-xs text-slate-700"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" />
                                            <span>{{ req.name }}</span>
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">
                                                {{ req.is_mandatory ? 'Wajib' : 'Opsional' }}
                                            </span>
                                        </li>
                                    </ul>
                                </td>
                                <td class="px-4 py-4">
                                    <ol class="space-y-2">
                                        <li
                                            v-for="step in service.workflow_steps"
                                            :key="step.id"
                                            :class="[
                                                'rounded-lg border px-3 py-2 text-xs',
                                                step.is_cross_opd
                                                    ? 'border-indigo-200 bg-indigo-50/70'
                                                    : 'border-slate-200 bg-slate-50',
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
                                            <div class="mt-0.5 text-slate-600">
                                                OPD: {{ step.organization_name }}
                                            </div>
                                            <div class="mt-0.5 text-slate-500">
                                                Peran: {{ step.role_required }} · SLA: {{ step.sla_hours }} jam
                                            </div>
                                        </li>
                                    </ol>
                                </td>
                            </tr>
                            <tr v-if="services.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Belum ada layanan perizinan yang terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </MainLayout>
</template>
