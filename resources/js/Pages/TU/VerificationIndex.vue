<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'


// ==========================================================
// PROPS
// ==========================================================

const props = defineProps({
  students: {
    type: Object,
    default: () => ({
      data: [],
      links: [],
      total: 0,
      from: null,
      to: null,
    }),
  },

  pendingTasks: {
    type: Array,
    default: () => [],
  },

  stats: {
    type: Object,
    default: () => ({
      pending: 0,
      approved: 0,
      rejected: 0,
      total: 0,
    }),
  },

  filters: {
    type: Object,
    default: () => ({
      search: '',
      status: 'All',
    }),
  },
})


// ==========================================================
// STATE
// ==========================================================

const searchTerm = ref(
  props.filters?.search || ''
)

const statusTerm = ref(
  props.filters?.status || 'All'
)

const processingId = ref(null)

const selectedStudent = ref(null)


// ==========================================================
// COMPUTED
// ==========================================================

const studentList = computed(() => {
  return props.students?.data ?? []
})

const pendingTaskList = computed(() => {
  return props.pendingTasks ?? []
})

const statsData = computed(() => ({
  pending: props.stats?.pending ?? 0,
  approved: props.stats?.approved ?? 0,
  rejected: props.stats?.rejected ?? 0,
  total: props.stats?.total ?? 0,
}))


// ==========================================================
// WATCH FILTER
// ==========================================================

watch(
  () => props.filters,

  (filters) => {
    searchTerm.value =
      filters?.search || ''

    statusTerm.value =
      filters?.status || 'All'
  },

  {
    deep: true,
  }
)


// ==========================================================
// SEARCH
// ==========================================================

function searchStudents() {

  router.get(
    '/dashboard/tu/verifications',

    {
      search:
        searchTerm.value.trim() || undefined,

      status:
        statusTerm.value === 'All'
          ? undefined
          : statusTerm.value,
    },

    {
      preserveScroll: true,
      replace: true,
    }
  )
}


// ==========================================================
// RESET SEARCH
// ==========================================================

function clearSearch() {

  searchTerm.value = ''

  statusTerm.value = 'All'

  router.get(
    '/dashboard/tu/verifications',

    {},

    {
      preserveScroll: true,
      replace: true,
    }
  )
}


// ==========================================================
// DETAIL
// ==========================================================


async function openDetail(student) {
    selectedStudent.value = {
        ...student,
        loading: true,
    }

    try {
        const response = await fetch(
            `/dashboard/tu/verifications/${encodeURIComponent(student.id)}/detail`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            }
        )

        if (!response.ok) {
            throw new Error('Gagal mengambil data portofolio mahasiswa.')
        }

        const data = await response.json()

        selectedStudent.value = {
            ...data,
            loading: false,
        }
    } catch (error) {
        alert(error.message)
        selectedStudent.value = null
    }
}



function closeDetail() {

  selectedStudent.value = null
}


// ==========================================================
// UPDATE STATUS
// ==========================================================

function updateStatus(id, status) {

  /*
  |--------------------------------------------------------------------------
  | CEGAH DOUBLE REQUEST
  |--------------------------------------------------------------------------
  */

  if (processingId.value !== null) {
    return
  }


  // ========================================================
  // APPROVED
  // ========================================================

  if (status === 'Approved') {

    const confirmed = confirm(
      'Apakah Anda yakin ingin menyetujui data mahasiswa ini?'
    )

    if (!confirmed) {
      return
    }

    processingId.value = id

    router.put(
      `/dashboard/tu/verifications/${encodeURIComponent(id)}`,

      {
        status_verifikasi: 'Approved',
        catatan: null,
      },

      {
        preserveScroll: true,

        onFinish: () => {
          processingId.value = null
        },
      }
    )

    return
  }


  // ========================================================
  // REJECTED
  // ========================================================

  if (status === 'Rejected') {

    const catatan = window.prompt(
      'Masukkan catatan/alasan penolakan portofolio mahasiswa:',
      ''
    )


    /*
    |--------------------------------------------------------------------------
    | CANCEL
    |--------------------------------------------------------------------------
    */

    if (catatan === null) {
      return
    }


    /*
    |--------------------------------------------------------------------------
    | CATATAN WAJIB
    |--------------------------------------------------------------------------
    */

    if (catatan.trim() === '') {

      alert(
        'Catatan wajib diisi jika portofolio ditolak.'
      )

      return
    }


    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI
    |--------------------------------------------------------------------------
    */

    const confirmReject = confirm(
      `Portofolio akan ditolak dengan catatan:\n\n"${catatan.trim()}"\n\nLanjutkan?`
    )

    if (!confirmReject) {
      return
    }


    processingId.value = id


    router.put(
      `/dashboard/tu/verifications/${encodeURIComponent(id)}`,

      {
        status_verifikasi: 'Rejected',
        catatan: catatan.trim(),
      },

      {
        preserveScroll: true,

        onFinish: () => {
          processingId.value = null
        },
      }
    )

    return
  }


  // ========================================================
  // PENDING
  // ========================================================

  processingId.value = id

  router.put(
    `/dashboard/tu/verifications/${encodeURIComponent(id)}`,

    {
      status_verifikasi: 'Pending',
      catatan: null,
    },

    {
      preserveScroll: true,

      onFinish: () => {
        processingId.value = null
      },
    }
  )
}


// ==========================================================
// STATUS STYLE
// ==========================================================

function statusClass(status) {

  if (status === 'Approved') {

    return 'bg-emerald-50 text-emerald-700 border-emerald-200'
  }


  if (status === 'Rejected') {

    return 'bg-rose-50 text-rose-700 border-rose-200'
  }


  return 'bg-amber-50 text-amber-700 border-amber-200'
}


// ==========================================================
// STATUS TEXT
// ==========================================================

function statusText(status) {

  return status || 'Pending'
}


// ==========================================================
// FORMAT TANGGAL
// ==========================================================

function formatDate(date) {

  if (!date) {
    return '-'
  }

  const parsedDate = new Date(date)

  if (Number.isNaN(parsedDate.getTime())) {
    return '-'
  }

  return parsedDate.toLocaleString(
    'id-ID',
    {
      day: '2-digit',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    }
  )
}
</script>


<template>

  <AdminLayout>

    <div
      class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-10"
    >

      <div
        class="mx-auto max-w-7xl space-y-8"
      >


        <!-- ================================================= -->
        <!-- HEADER -->
        <!-- ================================================= -->

        <div
          class="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-700 p-7 text-white shadow-lg sm:flex-row sm:items-center"
        >

          <div>

            <h1
              class="text-2xl font-bold sm:text-3xl"
            >
              Verifikasi Data Mahasiswa (TU)
            </h1>

            <p
              class="mt-2 text-sm text-blue-100 sm:text-base"
            >
              Kelola, tinjau, dan verifikasi status portofolio serta prestasi mahasiswa Polibatam TalentHub.
            </p>

          </div>


          <div
            class="w-fit rounded-xl bg-white/20 px-5 py-3 text-sm font-semibold"
          >
            Panel Tata Usaha
          </div>

        </div>


        <!-- ================================================= -->
        <!-- STATISTICS -->
        <!-- ================================================= -->

        <div
          class="grid grid-cols-1 gap-5 md:grid-cols-3"
        >

          <!-- PENDING -->

          <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >

            <p
              class="text-sm font-medium text-slate-500"
            >
              MENUNGGU VERIFIKASI
            </p>

            <p
              class="mt-2 text-3xl font-bold text-amber-500"
            >
              {{ statsData.pending }}
            </p>

            <p
              class="mt-2 text-xs text-slate-400"
            >
              Mahasiswa yang harus diperiksa TU
            </p>

          </div>


          <!-- APPROVED -->

          <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >

            <p
              class="text-sm font-medium text-slate-500"
            >
              DISETUJUI
            </p>

            <p
              class="mt-2 text-3xl font-bold text-emerald-600"
            >
              {{ statsData.approved }}
            </p>

          </div>


          <!-- REJECTED -->

          <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >

            <p
              class="text-sm font-medium text-slate-500"
            >
              DITOLAK / REVISI
            </p>

            <p
              class="mt-2 text-3xl font-bold text-rose-600"
            >
              {{ statsData.rejected }}
            </p>

          </div>

        </div>


        <!-- ================================================= -->
        <!-- TUGAS VERIFIKASI BARU -->
        <!-- ================================================= -->

        <div
          v-if="pendingTaskList.length > 0"
          class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm"
        >

          <div
            class="border-b border-amber-100 bg-amber-50 px-6 py-5"
          >

            <div
              class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >

              <div>

                <h2
                  class="text-lg font-bold text-amber-800"
                >
                  📋 Tugas Verifikasi Baru
                </h2>

                <p
                  class="mt-1 text-sm text-amber-700"
                >
                  Ada
                  <strong>
                    {{ pendingTaskList.length }}
                  </strong>
                  mahasiswa yang menunggu pemeriksaan TU.
                </p>

              </div>


              <span
                class="inline-flex w-fit rounded-full bg-amber-500 px-3 py-1 text-xs font-bold text-white"
              >
                {{ pendingTaskList.length }} Pending
              </span>

            </div>

          </div>


          <!-- LIST TUGAS -->

          <div
            class="divide-y divide-slate-100"
          >

            <div
              v-for="student in pendingTaskList"
              :key="`task-${student.id}`"
              class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between"
            >

              <div
                class="min-w-0"
              >

                <p
                  class="font-bold text-slate-800"
                >
                  {{ student.name || '-' }}
                </p>

                <p
                  class="mt-1 text-sm text-slate-500"
                >
                  NIM:
                  {{ student.nim || student.id || '-' }}
                </p>

                <p
                  class="mt-1 text-xs text-slate-400"
                >
                  {{ student.prodi || student.jurusan || '-' }}
                </p>

                <p
                  v-if="student.verification_updated_at"
                  class="mt-2 text-xs font-medium text-amber-600"
                >
                  🕐 Pengajuan terakhir:
                  {{ formatDate(student.verification_updated_at) }}
                </p>

              </div>


              <button
                type="button"
                @click="openDetail(student)"
                class="whitespace-nowrap rounded-lg bg-amber-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-amber-600"
              >
                Periksa Data →
              </button>

            </div>

          </div>

        </div>


        <!-- ================================================= -->
        <!-- TIDAK ADA TUGAS -->
        <!-- ================================================= -->

        <div
          v-else
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >

          <div
            class="flex items-center gap-4"
          >

            <div
              class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600"
            >
              ✓
            </div>

            <div>

              <h2
                class="font-bold text-slate-800"
              >
                Tidak Ada Tugas Verifikasi
              </h2>

              <p
                class="mt-1 text-sm text-slate-500"
              >
                Saat ini tidak ada mahasiswa yang menunggu pemeriksaan TU.
              </p>

            </div>

          </div>

        </div>


        <!-- ================================================= -->
        <!-- DAFTAR PENGAJUAN -->
        <!-- ================================================= -->

        <div
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >

          <div
            class="p-6"
          >

            <h2
              class="text-lg font-bold text-slate-800"
            >
              Daftar Pengajuan Mahasiswa
            </h2>


            <!-- SEARCH + FILTER -->

            <form
              class="mt-5 flex flex-col gap-3 lg:flex-row"
              @submit.prevent="searchStudents"
            >

              <input
                v-model="searchTerm"
                type="text"
                placeholder="Cari nama mahasiswa atau NIM..."
                class="min-w-0 flex-1 rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
              />


              <select
                v-model="statusTerm"
                class="rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500"
              >

                <option value="All">
                  Semua Status
                </option>

                <option value="Pending">
                  Pending
                </option>

                <option value="Approved">
                  Approved
                </option>

                <option value="Rejected">
                  Rejected
                </option>

              </select>


              <div
                class="flex gap-2"
              >

                <button
                  type="submit"
                  class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                >
                  Cari
                </button>


                <button
                  type="button"
                  @click="clearSearch"
                  class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                  Reset
                </button>

              </div>

            </form>


            <p
              class="mt-4 text-sm text-slate-500"
            >
              Menampilkan
              {{ props.students?.from ?? 0 }}–{{ props.students?.to ?? 0 }}
              dari
              {{ props.students?.total ?? 0 }}
              pengajuan mahasiswa
            </p>

          </div>


          <!-- ================================================= -->
          <!-- TABLE -->
          <!-- ================================================= -->

          <div
            class="overflow-x-auto"
          >

            <table
              class="w-full min-w-[850px] table-auto"
            >

              <thead
                class="bg-slate-50"
              >

                <tr>

                  <th
                    class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500"
                  >
                    Nama Mahasiswa
                  </th>

                  <th
                    class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500"
                  >
                    NIM
                  </th>

                  <th
                    class="px-6 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-500"
                  >
                    Status Verifikasi
                  </th>

                  <th
                    class="px-6 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-500"
                  >
                    Aksi / Tindakan
                  </th>

                </tr>

              </thead>


              <tbody
                class="divide-y divide-slate-100"
              >

                <tr
                  v-for="student in studentList"
                  :key="student.id"
                  class="transition hover:bg-slate-50"
                >

                  <!-- NAME -->

                  <td
                    class="px-6 py-4"
                  >

                    <p
                      class="font-semibold text-slate-800"
                    >
                      {{ student.name || '-' }}
                    </p>

                  </td>


                  <!-- NIM -->

                  <td
                    class="px-6 py-4 text-sm text-slate-600"
                  >
                    {{ student.nim || student.id || '-' }}
                  </td>


                  <!-- STATUS -->

                  <td
                    class="px-6 py-4 text-center"
                  >

                    <span
                      class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold"
                      :class="statusClass(student.status_verifikasi)"
                    >
                      {{ statusText(student.status_verifikasi) }}
                    </span>

                  </td>


                  <!-- ACTION -->

                  <td
                    class="px-6 py-4"
                  >

                    <div
                      class="flex flex-wrap items-center justify-center gap-2"
                    >

                      <!-- DETAIL -->

                      <button
                        type="button"
                        @click.stop="openDetail(student)"
                        class="whitespace-nowrap rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700"
                      >
                        Lihat Detail
                      </button>


                      <!-- APPROVE -->

                      <button
                        type="button"
                        @click="updateStatus(student.id, 'Approved')"
                        :disabled="processingId !== null"
                        class="whitespace-nowrap rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                      >

                        {{
                          processingId === student.id
                            ? 'Memproses...'
                            : 'Setujui'
                        }}

                      </button>


                      <!-- REJECT -->

                      <button
                        type="button"
                        @click="updateStatus(student.id, 'Rejected')"
                        :disabled="processingId !== null"
                        class="whitespace-nowrap rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                      >

                        {{
                          processingId === student.id
                            ? 'Memproses...'
                            : 'Tolak'
                        }}

                      </button>

                    </div>

                  </td>

                </tr>


                <!-- EMPTY -->

                <tr
                  v-if="studentList.length === 0"
                >

                  <td
                    colspan="4"
                    class="px-6 py-12 text-center"
                  >

                    <p
                      class="font-semibold text-slate-600"
                    >
                      Tidak ada pengajuan mahasiswa.
                    </p>

                    <p
                      class="mt-1 text-sm text-slate-400"
                    >
                      Coba gunakan kata kunci atau filter status yang berbeda.
                    </p>

                  </td>

                </tr>

              </tbody>

            </table>

          </div>


          <!-- ================================================= -->
          <!-- PAGINATION -->
          <!-- ================================================= -->

          <div
            v-if="props.students?.links?.length > 0"
            class="flex flex-col gap-4 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
          >

            <p
              class="text-sm text-slate-500"
            >
              Halaman data pengajuan
            </p>


            <div
              class="flex flex-wrap items-center gap-1"
            >

              <template
                v-for="(link, index) in props.students.links"
                :key="index"
              >

                <Link
                  v-if="link.url"
                  :href="link.url"
                  preserve-scroll
                  class="rounded-lg border px-3 py-2 text-sm transition"
                  :class="
                    link.active
                      ? 'border-blue-600 bg-blue-600 font-semibold text-white'
                      : 'border-slate-200 text-slate-600 hover:bg-slate-50'
                  "
                  v-html="link.label"
                />

                <span
                  v-else
                  class="cursor-not-allowed rounded-lg border border-slate-100 px-3 py-2 text-sm text-slate-300"
                  v-html="link.label"
                />

              </template>

            </div>

          </div>

        </div>

      </div>

    </div>


    <!-- ===================================================== -->
    <!-- DETAIL MODAL -->
    <!-- ===================================================== -->

    <Teleport to="body">

      <div
        v-if="selectedStudent"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4"
        @click.self="closeDetail"
      >

        <div
          class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
          role="dialog"
          aria-modal="true"
        >

          <!-- MODAL HEADER -->

          <div
            class="flex items-center justify-between bg-gradient-to-r from-blue-600 to-indigo-700 p-5 text-white"
          >

            <div>

              <h2
                class="text-xl font-bold"
              >
                Detail Mahasiswa
              </h2>

              <p
                class="mt-1 text-sm text-blue-100"
              >
                Informasi profil TalentHub
              </p>

            </div>


            <button
              type="button"
              @click="closeDetail"
              class="rounded-lg px-3 py-1 text-3xl leading-none transition hover:bg-white/20"
            >
              &times;
            </button>

          </div>


          <div
            class="space-y-6 p-6"
          >

            <!-- ================================================= -->
            <!-- IDENTITY -->
            <!-- ================================================= -->

            <div
              class="flex items-center gap-4"
            >

              <img
                v-if="selectedStudent.profile_picture"
                :src="selectedStudent.profile_picture"
                alt="Foto profil mahasiswa"
                class="h-20 w-20 rounded-full border border-slate-200 object-cover"
                @error="$event.target.style.display = 'none'"
              />


              <div
                v-else
                class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-blue-50 text-2xl font-bold text-blue-700"
              >
                {{
                  (selectedStudent.name || 'M')
                    .charAt(0)
                    .toUpperCase()
                }}
              </div>


              <div
                class="min-w-0"
              >

                <h3
                  class="break-words text-lg font-bold text-slate-800"
                >
                  {{ selectedStudent.name || '-' }}
                </h3>

                <p
                  class="mt-1 text-sm text-slate-500"
                >
                  NIM:
                  {{ selectedStudent.nim || selectedStudent.id || '-' }}
                </p>

                <p
                  class="text-sm text-slate-500"
                >
                  {{ selectedStudent.prodi || '-' }}
                </p>


                <span
                  class="mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold"
                  :class="
                    statusClass(
                      selectedStudent.status_verifikasi
                    )
                  "
                >
                  {{ statusText(selectedStudent.status_verifikasi) }}
                </span>

              </div>

            </div>


            <!-- ================================================= -->
            <!-- WAKTU PENGAJUAN -->
            <!-- ================================================= -->

            <div
              v-if="selectedStudent.verification_updated_at"
              class="rounded-xl border border-blue-200 bg-blue-50 p-4"
            >

              <p
                class="text-xs font-bold uppercase tracking-wide text-blue-700"
              >
                Pengajuan Terakhir
              </p>

              <p
                class="mt-1 text-sm text-blue-800"
              >
                {{ formatDate(selectedStudent.verification_updated_at) }}
              </p>

            </div>


            <!-- ================================================= -->
            <!-- CATATAN VERIFIKASI -->
            <!-- ================================================= -->

            <div
              v-if="selectedStudent.catatan"
              class="rounded-xl border border-rose-200 bg-rose-50 p-4"
            >

              <p
                class="text-xs font-bold uppercase tracking-wide text-rose-700"
              >
                Catatan Verifikasi TU
              </p>

              <p
                class="mt-2 whitespace-pre-line break-words text-sm text-rose-800"
              >
                {{ selectedStudent.catatan }}
              </p>

            </div>


            <!-- ================================================= -->
            <!-- PROFILE -->
            <!-- ================================================= -->

            <div>

              <h3
                class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800"
              >
                Informasi Akademik dan Pribadi
              </h3>


              <div
                class="grid grid-cols-1 gap-4 sm:grid-cols-2"
              >

                <!-- JURUSAN -->

                <div>

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Jurusan
                  </p>

                  <p
                    class="mt-1 break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.jurusan || '-' }}
                  </p>

                </div>


                <!-- IPK -->

                <div>

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    IPK
                  </p>

                  <p
                    class="mt-1 text-sm text-slate-800"
                  >
                    {{ selectedStudent.gpa ?? '-' }}
                  </p>

                </div>


                <!-- EMAIL -->

                <div>

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Email Pribadi
                  </p>

                  <p
                    class="mt-1 break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.personal_email || '-' }}
                  </p>

                </div>


                <!-- PHONE -->

                <div>

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Nomor Telepon
                  </p>

                  <p
                    class="mt-1 break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.phone || '-' }}
                  </p>

                </div>


                <!-- ADDRESS -->

                <div
                  class="sm:col-span-2"
                >

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Alamat
                  </p>

                  <p
                    class="mt-1 whitespace-pre-line break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.address || '-' }}
                  </p>

                </div>


                <!-- SKILL -->

                <div
                  class="sm:col-span-2"
                >

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Keterampilan
                  </p>

                  <p
                    class="mt-1 whitespace-pre-line break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.skill || '-' }}
                  </p>

                </div>


                <!-- BIO -->

                <div
                  class="sm:col-span-2"
                >

                  <p
                    class="text-xs font-medium text-slate-500"
                  >
                    Profil / Biografi
                  </p>

                  <p
                    class="mt-1 whitespace-pre-line break-words text-sm text-slate-800"
                  >
                    {{ selectedStudent.profile || '-' }}
                  </p>

                </div>

              </div>

            </div>


            <!-- ================================================= -->
            <!-- SOCIAL MEDIA -->
            <!-- ================================================= -->

            <div>

              <h3
                class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800"
              >
                Media Sosial
              </h3>


              <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2"
              >

                <p
                  class="break-words text-sm text-slate-700"
                >
                  <strong>LinkedIn:</strong>
                  {{ selectedStudent.linkedin || '-' }}
                </p>


                <p
                  class="break-words text-sm text-slate-700"
                >
                  <strong>Instagram:</strong>
                  {{ selectedStudent.instagram || '-' }}
                </p>


                <p
                  class="break-words text-sm text-slate-700"
                >
                  <strong>Twitter:</strong>
                  {{ selectedStudent.twitter || '-' }}
                </p>


                <p
                  class="break-words text-sm text-slate-700"
                >
                  <strong>Facebook:</strong>
                  {{ selectedStudent.facebook || '-' }}
                </p>

              </div>

            </div>

<!-- ================================================= -->
<!-- PORTOFOLIO MAHASISWA -->
<!-- ================================================= -->

<div class="space-y-6">

  <!-- PRESTASI -->
  <section>
    <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
      Prestasi
    </h3>

    <div v-if="selectedStudent.achievements?.length" class="space-y-3">
      <div
        v-for="(item, index) in selectedStudent.achievements"
        :key="item.id || index"
        class="rounded-xl border border-slate-200 p-4"
      >
        <p class="font-semibold text-slate-800">
          {{ item.title || item.achievement || '-' }}
        </p>
        <p class="mt-1 text-sm text-slate-600">
          Kategori: {{ item.category || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Tingkat: {{ item.level || '-' }}
        </p>
        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
          {{ item.description || '-' }}
        </p>
        <p class="mt-1 text-xs text-slate-500">
          Penyelenggara: {{ item.organization || '-' }}
        </p>

        <div class="mt-3">
  <a
    v-if="item.attachment && item.attachment !== '-'"
    :href="item.attachment"
    target="_blank"
    rel="noopener noreferrer"
    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700"
  >
    📄 Lihat Bukti Prestasi
  </a>

  <span
    v-else
    class="text-xs italic text-slate-400"
  >
    Belum ada bukti prestasi.
  </span>
</div>
      </div>
    </div>

    <p v-else class="text-sm text-slate-500">
      Belum ada data prestasi.
    </p>
  </section>


  <!-- SERTIFIKASI -->
  <section>
    <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
      Sertifikasi
    </h3>

    <div v-if="selectedStudent.certifications?.length" class="space-y-3">
      <div
        v-for="(item, index) in selectedStudent.certifications"
        :key="item.id || index"
        class="rounded-xl border border-slate-200 p-4"
      >
        <p class="font-semibold text-slate-800">
          {{ item.title || '-' }}
        </p>
        <p class="mt-1 text-sm text-slate-600">
          Lembaga: {{ item.institution || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Mulai: {{ item.start_date || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Selesai: {{ item.end_date || '-' }}
        </p>
        <p class="mt-2 text-sm text-slate-700">
          {{ item.description || '-' }}

          <div class="mt-3">
    <a
        v-if="item.attachment && item.attachment !== '-'"
        :href="item.attachment"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-700"
    >
        📄 Lihat Bukti Sertifikat
    </a>

    <span
        v-else
        class="text-xs italic text-slate-400"
    >
        Belum ada bukti sertifikat.
    </span>
</div>
        </p>
      </div>
    </div>

    <p v-else class="text-sm text-slate-500">
      Belum ada data sertifikasi.
    </p>
  </section>


 
<!-- BAHASA -->
<section>
  <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
    Bahasa
  </h3>

  <div v-if="selectedStudent.languages?.length" class="space-y-3">
    <div
      v-for="(item, index) in selectedStudent.languages"
      :key="item.id || index"
      class="rounded-xl border border-slate-200 p-4"
    >
      <p class="font-semibold text-slate-800">
        {{ item.language || '-' }}
      </p>

      <p class="mt-1 text-sm text-slate-600">
        Status: {{ item.is_active ? 'Aktif' : 'Tidak Aktif' }}
      </p>

      <div v-if="item.attachments?.length" class="mt-3 space-y-3">
        <div
          v-for="(attachment, attachmentIndex) in item.attachments"
          :key="attachment.id || attachmentIndex"
          class="rounded-lg bg-slate-50 p-3"
        >
          <p class="text-sm text-slate-600">
            Sertifikat: {{ attachment.certificate || '-' }}
          </p>

          <p class="text-sm text-slate-600">
            Skor: {{ attachment.score || '-' }}
          </p>

          <div class="mt-3 flex flex-wrap gap-2">
            <a
              v-if="attachment.certificate && attachment.certificate !== '-'"
              :href="attachment.certificate"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
            >
              📄 Lihat Sertifikat Bahasa
            </a>

            <a
              v-if="attachment.attachment && attachment.attachment !== '-'"
              :href="attachment.attachment"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
            >
              📎 Lihat Bukti Bahasa
            </a>
          </div>

          <p
            v-if="
              (!attachment.certificate || attachment.certificate === '-') &&
              (!attachment.attachment || attachment.attachment === '-')
            "
            class="text-xs italic text-slate-400"
          >
            Belum ada bukti bahasa.
          </p>
        </div>
      </div>

      <p v-else class="mt-2 text-sm text-slate-500">
        Belum ada sertifikat atau hasil tes bahasa.
      </p>
    </div>
  </div>

  <p v-else class="text-sm text-slate-500">
    Belum ada data bahasa.
  </p>
</section>



  <!-- PENDIDIKAN -->
  <section>
    <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
      Pendidikan
    </h3>

    <div v-if="selectedStudent.educations?.length" class="space-y-3">
      <div
        v-for="(item, index) in selectedStudent.educations"
        :key="item.id || index"
        class="rounded-xl border border-slate-200 p-4"
      >
        <p class="font-semibold text-slate-800">
          {{ item.institution || '-' }}
        </p>
        <p class="mt-1 text-sm text-slate-600">
          Jenjang: {{ item.level || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Jurusan: {{ item.major || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Tahun:
          {{ item.year_start || '-' }} -
          {{ item.year_end || 'Sekarang' }}
        </p>
      </div>
    </div>

    <p v-else class="text-sm text-slate-500">
      Belum ada data pendidikan.
    </p>
  </section>


  <!-- PENGALAMAN KERJA -->
  <section>
    <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
      Pengalaman Kerja
    </h3>

    <div v-if="selectedStudent.experiences?.length" class="space-y-3">
      <div
        v-for="(item, index) in selectedStudent.experiences"
        :key="item.id || index"
        class="rounded-xl border border-slate-200 p-4"
      >
        <p class="font-semibold text-slate-800">
          {{ item.title || '-' }}
        </p>
        <p class="mt-1 text-sm text-slate-600">
          Perusahaan: {{ item.company || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Lokasi: {{ item.location || '-' }}
        </p>
        <p class="text-sm text-slate-600">
          Periode:
          {{ item.start_date || '-' }} -
          {{ item.end_date || 'Sekarang' }}
        </p>
        <p class="text-sm text-slate-600">
          Jenis pekerjaan: {{ item.employment_type || '-' }}
        </p>
      </div>
    </div>

    <p v-else class="text-sm text-slate-500">
      Belum ada pengalaman kerja.
    </p>
  </section>


  <!-- PRODUK / PROYEK -->
  <section>
    <h3 class="mb-3 border-b border-slate-200 pb-2 font-bold text-slate-800">
      Produk / Proyek
    </h3>

    <div v-if="selectedStudent.products?.length" class="space-y-3">
      <div
        v-for="(item, index) in selectedStudent.products"
        :key="item.id || index"
        class="rounded-xl border border-slate-200 p-4"
      >
        <p class="font-semibold text-slate-800">
          {{ item.title || '-' }}
        </p>
        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
          {{ item.description || '-' }}
        </p>

        <div v-if="item.thumbnail" class="mt-3">
  <p class="mb-2 text-xs font-semibold text-slate-600">
    Dokumentasi Proyek:
  </p>

  <a
    :href="item.thumbnail"
    target="_blank"
    rel="noopener noreferrer"
  >
    <img
      :src="item.thumbnail"
      alt="Dokumentasi Proyek"
      class="h-32 w-auto rounded-lg border border-slate-200 object-cover"
    />
  </a>
</div>

        <a
          v-if="item.link"
          :href="item.link"
          target="_blank"
          rel="noopener noreferrer"
          class="mt-2 inline-block text-sm font-medium text-blue-600 hover:underline"
        >
          Lihat Proyek
        </a>
      </div>
    </div>

    <p v-else class="text-sm text-slate-500">
      Belum ada produk atau proyek.
    </p>
  </section>

</div>


            <!-- ================================================= -->
            <!-- FOOTER -->
            <!-- ================================================= -->

            <div
              class="flex justify-end border-t border-slate-100 pt-4"
            >

              <button
                type="button"
                @click="closeDetail"
                class="rounded-lg bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200"
              >
                Tutup
              </button>

            </div>

          </div>

        </div>

      </div>

    </Teleport>

  </AdminLayout>

</template>