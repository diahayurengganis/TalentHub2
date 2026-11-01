<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    partnerId: [String, Number]
});
</script>

<template>
    <Head title="Kelola Mitra Industri" />

    <AdminLayout>
        <div class="space-y-6">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gradient-to-r from-blue-900 to-indigo-900 p-6 rounded-2xl text-white shadow-lg">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Kelola Mitra Industri (ID: {{ partnerId }})</h1>
                    <p class="text-indigo-200 text-sm mt-1">Halaman pengaturan, rincian, dan pembaruan status kerja sama mitra.</p>
                </div>
                <div>
                    <Link 
                        href="/dashboard/tu/partners" 
                        class="px-4 py-2 bg-white/10 hover:bg-white/25 backdrop-blur-md rounded-xl text-sm font-medium border border-white/10 transition inline-block text-white"
                    >
                        ← Kembali
                    </Link>
                </div>
            </div>

            <!-- Content Card -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="text-lg font-bold text-slate-800 mb-2">Informasi Pengelolaan Mitra</h3>
                <p class="text-slate-600 text-sm">
                    Fitur detail dan formulir pembaruan data untuk mitra industri dengan ID <strong>{{ partnerId }}</strong> siap dikonfigurasi di sini.
                </p>
            </div>
        </div>
    </AdminLayout>
</template>