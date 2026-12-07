<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login');
}
</script>

<template>
    <Head title="Login" />

    <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-700 text-lg font-bold text-white shadow-sm">
                    EG
                </div>
                <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
                    Masuk ke EGOV
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Simulator Pemerintahan Kabupaten Kuningan
                </p>
            </div>

            <form
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                @submit.prevent="submit"
            >
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-800">
                        Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        required
                        autofocus
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                    >
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600" role="alert">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-800">
                        Kata Sandi
                    </label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                    >
                    Ingat saya
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? 'Memproses...' : 'Login' }}
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-slate-500">
                Gunakan akun simulasi. Jangan masukkan data atau kredensial pribadi.
            </p>
        </div>
    </main>
</template>
