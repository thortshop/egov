<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../../../Layouts/MainLayout.vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
});

function formatValues(values) {
    return JSON.stringify(values, null, 2);
}
</script>

<template>
    <Head title="Audit Log Sistem (Mode Petugas)" />

    <MainLayout>
        <div class="space-y-6">
            <header class="space-y-2">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-indigo-200">
                    Riwayat Sistem · Mode Petugas
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Audit Log Sistem
                </h1>
                <p class="text-sm text-slate-600">
                    Riwayat perubahan konfigurasi SLA dan langkah workflow.
                </p>
            </header>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="px-4 py-3">Waktu</th>
                                <th scope="col" class="px-4 py-3">Petugas</th>
                                <th scope="col" class="px-4 py-3">Aksi</th>
                                <th scope="col" class="px-4 py-3">Detail Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="log in props.logs.data" :key="log.id" class="align-top">
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                                    {{ log.created_at }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 font-medium text-slate-900">
                                    {{ log.user.name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-700">
                                    {{ log.action }}
                                </td>
                                <td class="min-w-72 px-4 py-4">
                                    <p class="font-medium text-slate-900">{{ log.description }}</p>
                                    <details
                                        v-if="log.old_values || log.new_values"
                                        class="mt-2 text-xs text-slate-600"
                                    >
                                        <summary class="cursor-pointer font-medium text-indigo-700">
                                            Lihat data sebelum/sesudah
                                        </summary>
                                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                            <div v-if="log.old_values">
                                                <h2 class="font-semibold">Sebelum</h2>
                                                <pre class="mt-1 overflow-x-auto rounded bg-slate-50 p-2">{{ formatValues(log.old_values) }}</pre>
                                            </div>
                                            <div v-if="log.new_values">
                                                <h2 class="font-semibold">Sesudah</h2>
                                                <pre class="mt-1 overflow-x-auto rounded bg-slate-50 p-2">{{ formatValues(log.new_values) }}</pre>
                                            </div>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                            <tr v-if="props.logs.data.length === 0">
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada perubahan konfigurasi yang tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="props.logs.last_page > 1"
                    class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm"
                >
                    <Link
                        v-if="props.logs.prev_page_url"
                        :href="props.logs.prev_page_url"
                        class="font-medium text-indigo-700 hover:text-indigo-900"
                    >
                        Halaman sebelumnya
                    </Link>
                    <span v-else />
                    <span class="text-slate-600">
                        Halaman {{ props.logs.current_page }} dari {{ props.logs.last_page }}
                    </span>
                    <Link
                        v-if="props.logs.next_page_url"
                        :href="props.logs.next_page_url"
                        class="font-medium text-indigo-700 hover:text-indigo-900"
                    >
                        Halaman berikutnya
                    </Link>
                    <span v-else />
                </div>
            </div>
        </div>
    </MainLayout>
</template>
