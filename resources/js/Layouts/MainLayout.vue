<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const currentUrl = computed(() => page.url);
const user = computed(() => page.props.auth?.user ?? null);
const isPetugas = computed(() => user.value?.is_petugas === true);
const isBapenda = computed(() => user.value?.is_bapenda === true);
const isDataHubAdmin = computed(() => user.value?.is_data_hub_admin === true);
const isVendor = computed(() => user.value?.is_vendor === true);
const notifications = computed(() => page.props.notifications ?? { unread_count: 0, latest: [] });
const notificationsOpen = ref(false);
const simulationDate = computed(() => page.props.simulationDate);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const navItems = computed(() => {
    const items = [
        { label: 'Dashboard', href: '/', match: (url) => url === '/' || url.startsWith('/dashboard') },
        { label: 'OPD', href: '/organizations', match: (url) => url.startsWith('/organizations') },
        { label: 'Layanan', href: '/licensing', match: (url) => url.startsWith('/licensing') },
        { label: 'Tentang', href: '/about', match: (url) => url.startsWith('/about') },
    ];

    if (isPetugas.value) {
        items.push({
            label: 'Pengaduan Masyarakat',
            href: '/admin/complaints',
            match: (url) => url.startsWith('/admin/complaints'),
        });
        items.push({
            label: 'Layanan Pernikahan (KUA)',
            href: '/admin/marriages',
            match: (url) => url.startsWith('/admin/marriages'),
        });
        items.push({
            label: 'Satu Data (Statistik)',
            href: isDataHubAdmin.value ? '/admin/datasets' : '/opd/datasets',
            match: (url) => url.startsWith('/admin/datasets') || url.startsWith('/opd/datasets'),
        });
        items.push({
            label: 'Proses Izin',
            href: '/admin/applications',
            match: (url) => url.startsWith('/admin/applications'),
        });
        items.push({
            label: 'Pengadaan Barang',
            href: '/admin/procurements',
            match: (url) => url.startsWith('/admin/procurements'),
        });
        if (isBapenda.value) {
            items.push({
                label: 'Pajak Daerah',
                href: '/admin/taxes',
                match: (url) => url.startsWith('/admin/taxes'),
            });
        }
        items.push({
            label: 'Pusat Kendali',
            href: '/admin/simulator',
            match: (url) => url.startsWith('/admin/simulator'),
        });
        items.push({
            label: 'Pengaturan Alur',
            href: '/admin/workflows',
            match: (url) => url.startsWith('/admin/workflows'),
        });
        items.push({
            label: 'Audit Log Sistem',
            href: '/admin/audit-logs',
            match: (url) => url.startsWith('/admin/audit-logs'),
        });
        items.push({
            label: 'Laporan Simulasi',
            href: '/reports/simulation',
            match: (url) => url.startsWith('/reports/simulation'),
        });
    } else if (isVendor.value) {
        items.push({
            label: 'Pengadaan Barang',
            href: '/vendor/procurements',
            match: (url) => url.startsWith('/vendor/procurements'),
        });
    } else if (user.value) {
        items.push({
            label: 'Ajukan Izin',
            href: '/applications/create',
            match: (url) => url.startsWith('/applications'),
        });
        items.push({
            label: 'Lacak Izin',
            href: '/my-applications',
            match: (url) => url.startsWith('/my-applications'),
        });
        items.push({
            label: 'Pajak Daerah',
            href: '/citizen/taxes',
            match: (url) => url.startsWith('/citizen/taxes'),
        });
        items.push({
            label: 'Pengaduan Masyarakat',
            href: '/citizen/complaints',
            match: (url) => url.startsWith('/citizen/complaints'),
        });
        items.push({
            label: 'Layanan Pernikahan (KUA)',
            href: '/citizen/marriages',
            match: (url) => url.startsWith('/citizen/marriages'),
        });
    }

    return items;
});

function advanceTime(payload) {
    router.post('/simulator/time-travel', payload, { preserveScroll: true });
}

function logout() {
    router.post('/logout');
}

function markNotificationAsRead(id) {
    router.post(`/notifications/${id}/mark-as-read`, {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
        <header class="app-chrome sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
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

                <div class="flex flex-wrap items-center gap-3">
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

                    <div v-if="user" class="relative">
                        <button
                            type="button"
                            class="relative rounded-lg border border-slate-300 p-2 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                            aria-label="Notifikasi"
                            :aria-expanded="notificationsOpen"
                            @click="notificationsOpen = !notificationsOpen"
                        >
                            <svg
                                aria-hidden="true"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 0 0-12 0v.75a8.967 8.967 0 0 1-2.31 6.022 23.848 23.848 0 0 0 5.453 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"
                                />
                            </svg>
                            <span
                                v-if="notifications.unread_count > 0"
                                class="absolute -right-1 -top-1 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-none text-white"
                            >
                                {{ notifications.unread_count > 99 ? '99+' : notifications.unread_count }}
                            </span>
                        </button>

                        <div
                            v-if="notificationsOpen"
                            class="absolute right-0 z-30 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
                        >
                            <div class="border-b border-slate-100 px-4 py-3">
                                <h2 class="text-sm font-semibold text-slate-900">Notifikasi</h2>
                            </div>
                            <ul v-if="notifications.latest.length" class="max-h-96 overflow-y-auto">
                                <li
                                    v-for="notification in notifications.latest"
                                    :key="notification.id"
                                    class="border-b border-slate-100 last:border-b-0"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50"
                                        @click="markNotificationAsRead(notification.id)"
                                    >
                                        <span
                                            :class="[
                                                'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                                                notification.read_at ? 'bg-slate-200' : 'bg-emerald-600',
                                            ]"
                                        />
                                        <span class="min-w-0">
                                            <span class="block text-xs leading-5 text-slate-800">
                                                {{ notification.data.message }}
                                            </span>
                                            <span class="mt-1 block text-[11px] text-slate-500">
                                                {{ notification.created_at }}
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            </ul>
                            <p v-else class="px-4 py-6 text-center text-xs text-slate-500">
                                Belum ada notifikasi.
                            </p>
                        </div>
                    </div>

                    <div v-if="user" class="flex items-center gap-3 border-l border-slate-200 pl-3">
                        <div class="text-right">
                            <div class="text-xs font-semibold text-slate-900">
                                {{ user.name }}
                            </div>
                            <div class="text-[11px] text-slate-500">
                                {{ user.position_title || 'Warga' }}
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                            @click="logout"
                        >
                            Logout
                        </button>
                    </div>
                    <Link
                        v-else
                        href="/login"
                        class="rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800"
                    >
                        Login
                    </Link>
                </div>
            </div>

            <div
                v-if="isPetugas && simulationDate"
                class="border-t border-slate-100 bg-indigo-50/70"
            >
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2 text-indigo-950">
                        <span class="font-semibold">Waktu Simulasi:</span>
                        <span class="rounded bg-white px-2 py-0.5 font-mono font-semibold text-indigo-900 ring-1 ring-indigo-200">
                            {{ simulationDate.formatted }}
                        </span>
                        <span
                            v-if="simulationDate.is_simulated"
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-900 ring-1 ring-amber-300"
                        >
                            TIME TRAVEL
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            class="rounded-md bg-white px-2.5 py-1 font-semibold text-indigo-800 ring-1 ring-indigo-200 transition hover:bg-indigo-100"
                            @click="advanceTime({ hours: 1 })"
                        >
                            Maju 1 Jam
                        </button>
                        <button
                            type="button"
                            class="rounded-md bg-white px-2.5 py-1 font-semibold text-indigo-800 ring-1 ring-indigo-200 transition hover:bg-indigo-100"
                            @click="advanceTime({ days: 1 })"
                        >
                            Maju 1 Hari
                        </button>
                        <button
                            v-if="simulationDate.is_simulated"
                            type="button"
                            class="rounded-md bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 ring-1 ring-rose-200 transition hover:bg-rose-100"
                            @click="advanceTime({ reset: true })"
                        >
                            Reset Waktu
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="flashSuccess"
                class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
            >
                {{ flashSuccess }}
            </div>
            <div
                v-if="flashError"
                class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800"
            >
                {{ flashError }}
            </div>
            <slot />
        </main>

        <footer class="app-chrome border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>EGOV — Simulator Pemerintahan Kabupaten untuk Akademisi &amp; Birokrat (Non-Produksi).</span>
                <span>Seluruh data warga/pemohon bersifat fiktif (tanpa NIK asli).</span>
            </div>
        </footer>
    </div>
</template>
