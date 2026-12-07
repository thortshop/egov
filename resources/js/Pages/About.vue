<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
</script>

<template>
    <Head title="Tentang Simulator" />

    <MainLayout>
        <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <div class="max-w-3xl">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                    Acuan Regulasi: Perda Kabupaten Kuningan No. 6 Tahun 2024
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    Simulator Tata Kelola Pemerintahan Kabupaten
                </h1>
                <p class="mt-3 text-base leading-relaxed text-slate-600">
                    Lingkungan simulasi terstruktur untuk akademisi dan birokrat dalam memetakan
                    Organisasi Perangkat Daerah (OPD), jabatan struktural eselon, alur layanan
                    perizinan lintas-OPD, serta evaluasi dampak SLA.
                </p>
            </div>

            <div class="mt-8 grid gap-5 sm:grid-cols-2">
                <Link
                    href="/organizations"
                    class="group rounded-xl border border-slate-200 bg-slate-50/70 p-6 transition hover:border-emerald-300 hover:bg-emerald-50/40"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-slate-900 group-hover:text-emerald-800">
                            Daftar Perangkat Daerah (OPD)
                        </h2>
                        <span class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200">
                            60 Unit
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">
                        Telusuri Sekretariat, Inspektorat, Dinas, Badan, dan Kecamatan beserta tipe
                        besaran organisasi dan dasar hukumnya.
                    </p>
                </Link>

                <Link
                    href="/licensing"
                    class="group rounded-xl border border-slate-200 bg-slate-50/70 p-6 transition hover:border-emerald-300 hover:bg-emerald-50/40"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-slate-900 group-hover:text-emerald-800">
                            Katalog Layanan &amp; SOP Perizinan
                        </h2>
                        <span class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200">
                            Lintas-OPD
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">
                        Lihat daftar layanan perizinan, syarat dokumen, tahapan alur kerja lintas-OPD
                        beserta target SLA, serta status keterlacakan regulasi.
                    </p>
                </Link>
            </div>
        </section>
    </MainLayout>
</template>
