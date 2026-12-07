<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import MainLayout from '../../Layouts/MainLayout.vue';

const props = defineProps({
    organizations: {
        type: Array,
        required: true,
    },
});

const search = ref('');
const selectedType = ref('ALL');

const types = ['ALL', 'Sekretariat', 'Inspektorat', 'Dinas', 'Badan', 'Kecamatan'];

const filteredOrganizations = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return props.organizations.filter((org) => {
        const matchesType = selectedType.value === 'ALL' || org.type === selectedType.value;
        const matchesKeyword = !keyword
            || org.name.toLowerCase().includes(keyword)
            || org.legal_basis.toLowerCase().includes(keyword);

        return matchesType && matchesKeyword;
    });
});

const summaryCounts = computed(() => {
    const counts = {
        total: props.organizations.length,
        Sekretariat: 0,
        Inspektorat: 0,
        Dinas: 0,
        Badan: 0,
        Kecamatan: 0,
    };

    for (const org of props.organizations) {
        if (org.type in counts) {
            counts[org.type] += 1;
        }
    }

    return counts;
});

function typeBadgeClass(type) {
    const map = {
        Sekretariat: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        Inspektorat: 'bg-purple-50 text-purple-700 ring-purple-200',
        Dinas: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        Badan: 'bg-amber-50 text-amber-800 ring-amber-200',
        Kecamatan: 'bg-sky-50 text-sky-700 ring-sky-200',
    };

    return map[type] || 'bg-slate-100 text-slate-700 ring-slate-200';
}
</script>

<template>
    <Head title="Daftar OPD" />

    <MainLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Organisasi Perangkat Daerah (OPD) Kabupaten Kuningan
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Seluruh unit perangkat daerah berikut tercatat sesuai struktur Perda Kabupaten Kuningan Nomor 6 Tahun 2024.
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-xs ring-1 ring-slate-200">
                    <span>Total OPD Terdaftar:</span>
                    <span class="text-sm font-bold text-emerald-700">{{ summaryCounts.total }}</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div
                    v-for="unitType in ['Sekretariat', 'Inspektorat', 'Dinas', 'Badan', 'Kecamatan']"
                    :key="unitType"
                    class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs"
                >
                    <div class="text-xs font-medium text-slate-500">{{ unitType }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ summaryCounts[unitType] }}</div>
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama OPD atau dasar hukum..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none sm:max-w-sm"
                >

                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="typeOption in types"
                        :key="typeOption"
                        type="button"
                        :class="[
                            'rounded-lg px-3 py-1.5 text-xs font-medium transition',
                            selectedType === typeOption
                                ? 'bg-emerald-700 text-white shadow-xs'
                                : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                        ]"
                        @click="selectedType = typeOption"
                    >
                        {{ typeOption === 'ALL' ? 'Semua' : typeOption }}
                    </button>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3.5 w-12">No</th>
                                <th class="px-4 py-3.5">Nama OPD</th>
                                <th class="px-4 py-3.5">Jenis</th>
                                <th class="px-4 py-3.5">Tipologi</th>
                                <th class="px-4 py-3.5">Dasar Hukum &amp; Dokumen Sumber</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr
                                v-for="(org, index) in filteredOrganizations"
                                :key="org.id"
                                class="hover:bg-slate-50/80"
                            >
                                <td class="px-4 py-3 text-slate-500">{{ index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ org.name }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1',
                                            typeBadgeClass(org.type),
                                        ]"
                                    >
                                        {{ org.type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ org.eselon_type }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ org.legal_basis }}</div>
                                    <div class="text-xs text-slate-500">{{ org.source_document }}</div>
                                    <span
                                        v-if="org.is_assumption"
                                        class="mt-1 inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 ring-1 ring-amber-200"
                                    >
                                        Asumsi Simulasi
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="filteredOrganizations.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                    Tidak ada OPD yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </MainLayout>
</template>
