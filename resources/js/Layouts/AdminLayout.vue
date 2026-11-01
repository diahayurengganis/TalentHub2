<script setup>
import { ref, watch, onMounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const page = usePage();

// Toast Notifikasi Fitur Belum Siap (jika masih diperlukan untuk fitur lain)
const underDevelopment = (featureName) => {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
        color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
    });

    Toast.fire({
        icon: 'info',
        title: `Fitur ${featureName} sedang dalam tahap pengembangan.`
    });
};

watch(
    () => page.props.flash_message,
    (flash) => {
        if (!flash || !flash.message) return;

        if (flash.display === 'toast') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });

            Toast.fire({
                icon: flash.type || 'success',
                title: flash.message
            });
        }
        else if (flash.display === 'modal') {
            Swal.fire({
                title: flash.title || 'Informasi',
                text: flash.message,
                icon: flash.type || 'info',
                confirmButtonColor: '#1e3a8a',
                background: document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
            });
        }
    },
    { immediate: true, deep: true }
);
</script>

<template>
  <div class="min-h-screen bg-slate-100 flex font-sans">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-400 flex flex-col fixed inset-y-0 left-0 z-30">
      <!-- Sidebar Header / Logo -->
      <div class="h-16 px-6 flex items-center border-b border-slate-800">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center">
            <i class="fa-solid fa-cubes text-white text-md"></i>
          </div>
          <span class="text-lg font-bold text-white tracking-tight">Talenthub <span class="text-indigo-400 text-xs uppercase font-semibold">Admin</span></span>
        </div>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-grow p-4 space-y-1.5 overflow-y-auto">
        <!-- 1. Ikhtisar Dasbor -->
        <Link 
          href="/dashboard/tu/overview" 
          :class="[
            $page.url === '/dashboard/tu/overview' 
              ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold' 
              : 'hover:bg-slate-800 hover:text-white',
            'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
          ]"
        >
          <i class="fa-solid fa-chart-pie"></i> Ikhtisar Dasbor
        </Link>

        <!-- 2. Verifikasi Mahasiswa -->
        <Link 
          href="/dashboard/tu/verifications" 
          :class="[
            $page.url.startsWith('/dashboard/tu/verifications') 
              ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold' 
              : 'hover:bg-slate-800 hover:text-white',
            'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
          ]"
        >
          <i class="fa-solid fa-users"></i> Verifikasi Mahasiswa
        </Link>

        <!-- 3. Manajemen Mitra -->
        <Link 
          href="/dashboard/tu/partners" 
          :class="