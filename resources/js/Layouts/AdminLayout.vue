<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const page = usePage();
const showGuideModal = ref(false);

const isWaldos = computed(() => page.url.startsWith('/dashboard/waldos'));

const roleBadge = computed(() => (isWaldos.value ? 'WalDos' : 'Admin'));
const dashboardTitle = computed(() =>
  isWaldos.value ? 'Dasbor Wali Dosen' : 'Dasbor Administrator'
);

const displayName = computed(() => {
  if (isWaldos.value) {
    return page.props.waldosUser || page.props.auth?.user?.name || 'Wali Dosen';
  }
  return page.props.auth?.user?.name || 'Yudi Handoko';
});

const displayRole = computed(() =>
  isWaldos.value ? 'Academic Advisor' : 'Super Administrator'
);

const logoutUrl = computed(() => (isWaldos.value ? '/logout/waldos' : '/logout'));

const pendingQueueUrl = computed(() => {
  const base = '/dashboard/waldos/verifications';
  return `${base}?status=pending`;
});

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
      });

      Toast.fire({
        icon: flash.type || 'success',
        title: flash.message,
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

          <span class="text-lg font-bold text-white tracking-tight">
            Talenthub
            <span class="text-indigo-400 text-xs uppercase font-semibold">
              {{ roleBadge }}
            </span>
          </span>
        </div>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-grow p-4 space-y-1.5 overflow-y-auto">
        <template v-if="isWaldos">
          <Link
            href="/dashboard/waldos/verifications"
            :class="[
              $page.url.startsWith('/dashboard/waldos/verifications')
                ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold'
                : 'hover:bg-slate-800 hover:text-white',
              'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
            ]"
          >
            <i class="fa-solid fa-user-check"></i>
            Validasi Mahasiswa
          </Link>

          <button
            type="button"
            @click="showGuideModal = true"
            class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm hover:bg-slate-800 hover:text-white text-left transition"
          >
            <i class="fa-solid fa-circle-info"></i>
            Panduan Validasi
          </button>
        </template>

        <template v-else>
          <!-- 1. Verifikasi Mahasiswa -->
          <Link
            href="/dashboard/tu/verifications"
            :class="[
              $page.url.startsWith('/dashboard/tu/verifications')
                ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold'
                : 'hover:bg-slate-800 hover:text-white',
              'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
            ]"
          >
            <i class="fa-solid fa-users"></i>
            Verifikasi Mahasiswa
          </Link>

          <!-- 2. Manajemen Mitra -->
          <Link
            href="/dashboard/tu/partners"
            :class="[
              $page.url === '/dashboard/tu/partners'
                ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold'
                : 'hover:bg-slate-800 hover:text-white',
              'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
            ]"
          >
            <i class="fa-solid fa-building"></i>
            Manajemen Mitra
          </Link>

          <!-- 3. Verifikasi Lowongan -->
          <Link
            href="/dashboard/tu/job-vacancies"
            :class="[
              $page.url === '/dashboard/tu/job-vacancies'
                ? 'text-white bg-indigo-600/10 border-l-4 border-indigo-500 font-semibold'
                : 'hover:bg-slate-800 hover:text-white',
              'flex items-center gap-3 px-4 py-3 rounded-xl text-sm transition'
            ]"
          >
            <i class="fa-solid fa-briefcase"></i>
            Verifikasi Lowongan
          </Link>
        </template>
      </nav>

      <!-- Sidebar Footer -->
      <div class="p-4 border-t border-slate-800">
        <Link
          :href="logoutUrl"
          method="post"
          as="button"
          class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold hover:bg-rose-500/10 hover:text-rose-400 text-left transition"
        >
          <i class="fa-solid fa-power-off"></i>
          Logout
        </Link>
      </div>
    </aside>

    <!-- Main Workspace Section -->
    <div class="pl-64 flex flex-col flex-grow">

      <!-- Navbar Atas -->
      <header class="h-16 bg-white border-b border-slate-200 sticky top-0 px-8 flex items-center justify-between z-20">
        <div class="flex items-center gap-2">
          <i class="fa-solid fa-calendar-day text-slate-400"></i>
          <span class="text-sm font-medium text-slate-500">
            {{ dashboardTitle }}
          </span>
        </div>

        <!-- User Info -->
        <div class="flex items-center gap-3">
          <div class="text-right">
            <h5 class="text-sm font-bold text-slate-900 leading-tight">
              {{ displayName }}
            </h5>
            <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider">
              {{ displayRole }}
            </span>
          </div>

          <div class="w-10 h-10 rounded-full bg-slate-200 overflow-hidden border border-slate-300">
            <img
              src="https://placehold.co/100x100"
              alt="User Profile"
              class="object-cover w-full h-full"
            >
          </div>
        </div>
      </header>

      <!-- Panel Konten Utama -->
      <main class="p-8 flex-grow">
        <slot />
      </main>
    </div>

    <!-- Modal Panduan Validasi WalDos -->
    <div
      v-if="showGuideModal"
      class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4"
      @click.self="showGuideModal = false"
    >
      <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl border border-slate-200 space-y-4">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
          <div>
            <h3 class="text-base font-bold text-slate-900">
              Panduan Validasi Portofolio (WalDos)
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
              Acuan singkat pengecekan IPK, PBL, dan endorsement mahasiswa bimbingan.
            </p>
          </div>
          <button
            type="button"
            @click="showGuideModal = false"
            class="text-slate-400 hover:text-slate-600"
            aria-label="Tutup panduan"
          >
            <i class="fa-solid fa-xmark text-lg"></i>
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
          <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
            <h4 class="font-semibold text-slate-800 mb-1.5">1. Alur Pengecekan</h4>
            <ol class="list-decimal pl-4 space-y-1 text-slate-600 text-xs leading-relaxed">
              <li>Buka <strong>View Details</strong> pada baris mahasiswa.</li>
              <li>Klik <strong>Sync IPK &amp; PBL</strong> untuk menarik data terbaru.</li>
              <li>Periksa kesesuaian status lalu beri keputusan.</li>
            </ol>
          </div>

          <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
            <h4 class="font-semibold text-slate-800 mb-1.5">2. Kriteria Utama</h4>
            <ul class="list-disc pl-4 space-y-1 text-slate-600 text-xs leading-relaxed">
              <li>IPK / GPA dan semester ter-update.</li>
              <li>Daftar proyek PBL, prestasi, atau sertifikasi.</li>
              <li>Kelengkapan profil dan identitas mahasiswa.</li>
            </ul>
          </div>

          <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3.5">
            <h4 class="font-semibold text-emerald-900 mb-1">3. Aturan Approve</h4>
            <p class="text-xs text-emerald-800 leading-relaxed">
              Gunakan jika data akademik dan portofolio sudah sesuai serta layak di-endorse.
            </p>
          </div>

          <div class="rounded-xl bg-rose-50/70 border border-rose-200/70 p-3.5">
            <h4 class="font-semibold text-rose-900 mb-1">Aturan Reject / Revisi</h4>
            <p class="text-xs text-rose-800 leading-relaxed">
              Wajib sertakan catatan revisi yang jelas (misalnya data belum sinkron atau ada bagian kurang).
            </p>
          </div>
        </div>

        <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/70 px-3.5 py-2.5 text-xs text-indigo-900">
          <strong>Sumber data:</strong> Saat demo/pengujian bisa memakai <code class="font-semibold">mock</code>; bila integrasi kampus aktif akan tampil <code class="font-semibold">campus_api</code>.
        </div>

        <div class="pt-1 flex items-center justify-between gap-2">
          <Link
            :href="pendingQueueUrl"
            @click="showGuideModal = false"
            class="px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
          >
            Lihat Antrean Pending
          </Link>

          <button
            type="button"
            @click="showGuideModal = false"
            class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition"
          >
            Mengerti
          </button>
        </div>
      </div>
    </div>
  </div>
</template> 