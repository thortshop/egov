<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const currentUrl = computed(() => page.url);

const navItems = [
    { label: 'Home', href: '/', match: (url) => url === '/' },
    { label: 'OPD', href: '/organizations', match: (url) => url.startsWith('/organizations') },
    { label: 'Layanan', href: '/licensing', match: (url) => url.startsWith('/licensing') },
];
</script>

<template>
    <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <Link href="/" class="flex items-center gap-2.5">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold tracking-tight text-white shadow-sm">
                            EG
                        </span>
                        <div>
                            <div class="text-sm font-bold tracking-tight text-slate-900">
                                EGOV Simulator
                            </div>
                            <div class="text-xs text-slate-500">
                                Kab. Kuningan · Perda No. 6 Tahun 2024
                            </div>
                        </div>
                    </Link>
                </div>

                <nav class="flex items-center gap-1.5" aria-label="Navigasi Utama">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'rounded-lg px-3.5 py-2 text-sm font-medium transition-colors',
                            item.match(currentUrl)
                                ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>EGOV — Simulator Pemerintahan Kabupaten untuk Akademisi &amp; Birokrat (Non-Produksi).</span>
                <span>Seluruh data warga/pemohon bersifat fiktif (tanpa NIK asli).</span>
            </div>
        </footer>
    </div>
</template>
