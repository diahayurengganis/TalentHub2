<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    partners: {
        type: Array,
        default: () => []
    }
});
</script>

<template>
    <Head title="Manajemen Mitra Industri" />

    <AdminLayout>
        <div class="space-y-6">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gradient-to-r from-blue-900 to-indigo-900 p-6 rounded-2xl text-white shadow-lg">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Manajemen Mitra Industri</h1>
                    <p class="text-indigo-200 text-sm mt-1">Kelola daftar perusahaan mitra, instansi, dan status kerja sama Talenthub Polibatam.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl text-sm font-medium border border-white/10 whitespace-nowrap">
                        Total Mitra: {{ partners.length }} Perusahaan
                    </span>
                </div>
            </div>

            <!-- Table Card Section -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Daftar Mitra Industri Aktif</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="py-4 px-6">Nama Perusahaan</th>
                                <th class="py-4 px-6">Sektor / Industri</th>
                                <th class="py-4 px-6">Email Kontak</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-right">Aksi / Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <!-- Loop data dinamis dari backend -->
                            <tr v-for="partner in partners" :key="partner.id" class="hover:bg-slate-50/50 transition align-middle">
                                <td class="py-4 px-6 font-semibold text-slate-900">{{ partner.name ?? partner.company_name }}</td>
                                <td class="py-4 px-6 text-slate-600">{{ partner.sector ?? 'Teknologi' }}</td>
                                <td class="py-4 px-6 text-slate-600">{{ partner.email }}</td>
                                <td class="py-4 px-6">
                                    <span :class="[
                                        partner.status === 'active' || !partner.status 
                                            ? 'bg-emerald-50 text-emerald-600 border-emerald-200' 
                                            : 'bg-amber-50 text-amber-600 border-amber-200',
                                        'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border'
                                    ]">
                                        ● {{ partner.status ? partner.status.charAt(0).toUpperCase() + partner.status.slice(1) : 'Active' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <!-- Tombol menggunakan Inertia Link agar aktif berpindah halaman -->
                                    <Link 
                                        :href="`/dashboard/tu/partners/${partner.id}/manage`"
                                        class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                    >
                                        Kelola
                                    </Link>
                                </td>
                            </tr>
                            <!-- Tampilan kosong jika data belum ada -->
                            <tr v-if="partners.length === 0">
                                <td colspan="5" class="py-8 text-center text-slate-400 text-sm">
                                    Belum ada data mitra industri yang terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>