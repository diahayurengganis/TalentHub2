<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
  username: '',
  password: '',
});

const submit = () => {
  form.post(route('waldos.login.submit'), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Academic Advisor Login" />

  <div class="min-h-screen flex items-center justify-center bg-slate-100 px-4 py-10">
    <div class="w-full max-w-md rounded-3xl border border-slate-200/80 bg-white p-8 shadow-xl">
      <div class="mb-6 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-600 text-lg font-black text-white shadow-md shadow-blue-600/20">
          WD
        </div>

        <h1 class="mt-4 text-2xl font-black text-slate-900">
          Academic Advisor Login
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Sign in to review, endorse, and verify student portfolios.
        </p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wide text-slate-600">
            Username
          </label>
          <input
            v-model="form.username"
            type="text"
            required
            autofocus
            class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            placeholder="Enter Academic Advisor username"
          />
          <p v-if="form.errors.username" class="mt-1 text-xs font-semibold text-rose-600">
            {{ form.errors.username }}
          </p>
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wide text-slate-600">
            Password
          </label>
          <input
            v-model="form.password"
            type="password"
            required
            class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
            placeholder="Enter password"
          />
          <p v-if="form.errors.password" class="mt-1 text-xs font-semibold text-rose-600">
            {{ form.errors.password }}
          </p>
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="mt-2 w-full rounded-xl bg-blue-600 py-3 text-sm font-bold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{ form.processing ? 'Signing in...' : 'Sign in as Academic Advisor' }}
        </button>
      </form>

      <div class="mt-6 text-center">
        <Link :href="route('landing')" class="text-xs font-semibold text-slate-500 transition hover:text-blue-600">
          ← Back to home page
        </Link>
      </div>

      <p class="mt-6 text-center text-[11px] font-medium text-slate-400">
        TalentHub · Academic Advisor Portal
      </p>
    </div>
  </div>
</template>