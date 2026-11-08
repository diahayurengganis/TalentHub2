<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

defineProps({
    vacancies: {
        type: Array,
        default: () => []
    }
});

// Fungsi interaktif untuk menyetujui atau menolak lowongan
const updateStatus = (id, status) => {
    Swal.fire({
        title: `Konfirmasi ${status === 'approved' ? 'Persetujuan' : 'Penolakan'}`,
        text: `Apakah Anda yakin ingin ${status === 'approved' ? 'menyetujui' : 'menolak'} pengajuan lowongan ini?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: status === 'approved' ? '#059669' : '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: `Ya, ${status === 'approved' ? 'Setujui' : 'Tolak'}!`,
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            router.put(`/dashboard/tu/job-vacancies/${id}/status`, {
                status: status
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire(
                        'Berhasil!',
                        `Lowongan berhasil ${status === 'approved' ? 'disetujui' : 'ditolak'}.`,
                        'success'
                    );
                }
            });
        }
    });
};
</script>

<template>
    <Head title="Verifikasi Lowongan" />

    <AdminLayout>
        <div class="space-y-6">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-gradient-to-r from-blue-900 to-indigo-900 p-6 rounded-2xl text-white shadow-lg">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Verifikasi Lowongan Pekerjaan & Magang</h1>
                    <p class="text-indigo-200 text-sm mt-1">Tinjau, setujui, atau kelola lowongan yang diajukan oleh mitra industri Talenthub Polibatam.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl text-sm font-medium border border-white/10 whitespace-nowrap">
                        Total Pengajuan: {{ vacancies.length }} Lowongan
                    </span>
                </div>
            </div>

            <!-- Table Card Section -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Daftar Pengajuan Lowongan</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="py-4 px-6 w-1/4">Perusahaan</th>
                                <th class="py-4 px-6 w-1/3">Judul Lowongan</th>
                                <th class="py-4 px-6 whitespace-nowrap">Tipe</th>
                                <th class="py-4 px-6 whitespace-nowrap">Status</th>
                                <th class="py-4 px-6 text-right whitespace-nowrap">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <!-- Loop data dinamis dari backend -->
                            <tr v-for="vacancy in vacancies" :key="vacancy.id" class="hover:bg-slate-50/50 transition align-middle">
                                <td class="py-4 px-6 font-semibold text-slate-900">{{ vacancy.company_name ?? vacancy.partner?.name }}</td>
                                <td class="py-4 px-6 text-slate-700 font-medium">{{ vacancy.title ?? vacancy.job_title }}</td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-semibold whitespace-nowrap">
                                        {{ vacancy.type ?? 'Magang MBKM' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span :class="[
                                        vacancy.status === 'approved' 
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200' 
                                            : vacancy.status === 'rejected' 
                                            ? 'bg-rose-50 text-rose-700 border-rose-200' 
                                            : 'bg-amber-50 text-amber-700 border-amber-200',
                                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border'
                                    ]">
                                        <span :class="[
                                            vacancy.status === 'approved' ? 'bg-emerald-500' : vacancy.status === 'rejected' ? 'bg-rose-500' : 'bg-amber-500',
                                            'w-1.5 h-1.5 rounded-full'
                                        ]"></span> 
                                        {{ vacancy.status ? vacancy.status.charAt(0).toUpperCase() + vacancy.status.slice(1) : 'Menunggu' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button 
                                            @click="updateStatus(vacancy.id, 'approved')"
                                            class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                        >
                                            Setujui
                                        </button>
                                        <button 
                                            @click="updateStatus(vacancy.id, 'rejected')"
                                            class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <!-- Kondisi jika data kosong -->
                            <tr v-if="vacancies.length === 0">
                                <td colspan="5" class="py-8 text-center text-slate-400 text-sm">
                                    Belum ada pengajuan lowongan pekerjaan atau magang.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>