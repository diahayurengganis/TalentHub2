<script setup>
import { ref, computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Swal from 'sweetalert2';

defineOptions({ layout: AdminLayout });

const props = defineProps({
  students: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({ search: '', status: '' }),
  },
  stats: {
    type: Object,
    default: () => ({ total: 0, pending: 0, approved: 0, rejected: 0 }),
  },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const search = ref(props.filters.search || '');
const status = ref(
  props.filters.status && props.filters.status !== 'All'
    ? props.filters.status
    : ''
);
const isFiltering = ref(false);
const processingId = ref(null);

const showDetailModal = ref(false);
const selectedStudent = ref(null);
const loadingDetail = ref(false);
const syncingStudent = ref(false);
const syncMeta = ref(null);

const getStudentId = (student) => student?.id_mhs || student?.id || student?.nim;

const getCsrfToken = () =>
  document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const applyFilter = () => {
  isFiltering.value = true;
  router.get(
    route('waldos.verifications.index'),
    {
      search: search.value || undefined,
      status: status.value || undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      onFinish: () => {
        isFiltering.value = false;
      },
    }
  );
};

const resetFilter = () => {
  search.value = '';
  status.value = '';
  applyFilter();
};

const openDetail = async (studentOrId) => {
  const id = typeof studentOrId === 'object' ? getStudentId(studentOrId) : studentOrId;
  if (!id) {
    Swal.fire({
      icon: 'error',
      title: 'Invalid Student ID',
      text: 'Could not find student ID to load details.',
    });
    return;
  }

  loadingDetail.value = true;
  showDetailModal.value = true;
  selectedStudent.value = null;
  syncMeta.value = null;

  try {
    const url = route('waldos.verifications.detail', { id });
    const response = await fetch(url, {
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
        Accept: 'application/json',
      },
    });

    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.message || 'Failed to load student details.');
    }

    selectedStudent.value = data.student;
  } catch (err) {
    showDetailModal.value = false;
    Swal.fire({
      icon: 'error',
      title: 'Failed to Load Details',
      text: err.message || 'An error occurred while fetching student data.',
    });
  } finally {
    loadingDetail.value = false;
  }
};

const closeDetailModal = () => {
  showDetailModal.value = false;
  selectedStudent.value = null;
  syncMeta.value = null;
};

const syncStudentAcademic = async () => {
  const id = getStudentId(selectedStudent.value);
  if (!id || syncingStudent.value) return;

  syncingStudent.value = true;
  try {
    const url = route('waldos.verifications.sync', { id });
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
        Accept: 'application/json',
      },
    });

    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.message || 'Failed to synchronize IPK & PBL.');
    }

    if (selectedStudent.value) {
      if (data.gpa !== undefined && data.gpa !== null) {
        selectedStudent.value.gpa = data.gpa;
        selectedStudent.value.ipk = data.gpa;
      }
      if (Array.isArray(data.pbl)) {
        selectedStudent.value.pbl = data.pbl;
      }
    }

    syncMeta.value = {
      source: data.source || 'mock',
      synced_at: data.synced_at || new Date().toLocaleString(),
    };

    router.reload({
      only: ['students', 'stats'],
      preserveScroll: true,
      preserveState: true,
    });

    Swal.fire({
      icon: 'success',
      title: 'Synchronized',
      text: `IPK & PBL updated via ${syncMeta.value.source}.`,
      timer: 1800,
      showConfirmButton: false,
    });
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Sync Failed',
      text: err.message || 'Could not synchronize student academic data.',
    });
  } finally {
    syncingStudent.value = false;
  }
};

const approveStudent = async (student) => {
  const id = getStudentId(student);
  if (!id) return;

  const result = await Swal.fire({
    title: 'Approve & Endorse?',
    html: `Validate and endorse the portfolio achievements of <b>${student.name}</b> (${student.nim || id})?`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#16a34a',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, Approve',
    cancelButtonText: 'Cancel',
  });

  if (!result.isConfirmed) return;

  processingId.value = id;
  try {
    router.put(
      route('waldos.verifications.update', { id }),
      {
        status_verifikasi: 'Approved',
        catatan: null,
      },
      {
        preserveScroll: true,
        onSuccess: () => {
          if (selectedStudent.value && getStudentId(selectedStudent.value) === id) {
            selectedStudent.value.status_verifikasi = 'Approved';
            selectedStudent.value.catatan = null;
          }
        },
        onError: (errors) => {
          Swal.fire({
            icon: 'error',
            title: 'Failed to Approve',
            text:
              Object.values(errors || {}).flat().join(', ') ||
              'Could not update validation status. Please check your route/controller.',
          });
        },
        onFinish: () => {
          processingId.value = null;
        },
      }
    );
  } catch (err) {
    processingId.value = null;
    Swal.fire({
      icon: 'error',
      title: 'Route Error',
      text: err?.message || 'Failed to build verification update route.',
    });
  }
};

const rejectStudent = async (student) => {
  const id = getStudentId(student);
  if (!id) return;

  const { value: reason, isConfirmed } = await Swal.fire({
    title: 'Request Revision / Reject Validation',
    html: `Enter advisory notes or rejection reason for <b>${student.name}</b>:`,
    input: 'textarea',
    inputPlaceholder: 'Example: Attach certificate proof or clarify your role in the PBL project...',
    inputAttributes: {
      'aria-label': 'Advisory notes or rejection reason',
      maxlength: 500,
    },
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Send Revision Notes',
    cancelButtonText: 'Cancel',
    inputValidator: (value) => {
      if (!value || !value.trim()) {
        return 'Advisory notes / reason is required!';
      }
      return null;
    },
  });

  if (!isConfirmed) return;

  processingId.value = id;
  try {
    router.put(
      route('waldos.verifications.update', { id }),
      {
        status_verifikasi: 'Rejected',
        catatan: reason.trim(),
      },
      {
        preserveScroll: true,
        onSuccess: () => {
          if (selectedStudent.value && getStudentId(selectedStudent.value) === id) {
            selectedStudent.value.status_verifikasi = 'Rejected';
            selectedStudent.value.catatan = reason.trim();
          }
        },
        onError: (errors) => {
          Swal.fire({
            icon: 'error',
            title: 'Failed to Reject',
            text:
              Object.values(errors || {}).flat().join(', ') ||
              'Could not send revision notes. Please check your route/controller.',
          });
        },
        onFinish: () => {
          processingId.value = null;
        },
      }
    );
  } catch (err) {
    processingId.value = null;
    Swal.fire({
      icon: 'error',
      title: 'Route Error',
      text: err?.message || 'Failed to build verification update route.',
    });
  }
};

const statusBadgeClass = (st) => {
  switch (st) {
    case 'Approved':
      return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    case 'Rejected':
      return 'bg-rose-100 text-rose-800 border-rose-200';
    default:
      return 'bg-amber-100 text-amber-800 border-amber-200';
  }
};

const statusLabel = (st) => {
  switch (st) {
    case 'Approved':
      return 'Approved';
    case 'Rejected':
      return 'Rejected / Revision';
    default:
      return 'Pending';
  }
};

const portfolioSections = [
  { key: 'pbl', label: 'Project Based Learning (PBL)' },
  { key: 'achievements', label: 'Achievements & Competitions' },
  { key: 'certifications', label: 'Certifications & Trainings' },
  { key: 'organizations', label: 'Organizations & Activities' },
];
</script>

<template>
  <Head title="Academic Advisor Validation & Endorsement" />

  <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Student Portfolio Validation & Endorsement
        </h1>
        <p class="text-sm text-slate-500">
          Review portfolios, add advisory notes, and endorse student profiles as an Academic Advisor.
        </p>
      </div>
    </div>

    <div
      v-if="flashSuccess"
      class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
    >
      {{ flashSuccess }}
    </div>
    <div
      v-if="flashError"
      class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800"
    >
      {{ flashError }}
    </div>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
      <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase text-slate-500">Total Students</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ stats.total }}</p>
      </div>
      <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
        <p class="text-xs font-medium uppercase text-amber-700">Pending</p>
        <p class="mt-1 text-2xl font-bold text-amber-800">{{ stats.pending }}</p>
      </div>
      <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
        <p class="text-xs font-medium uppercase text-emerald-700">Approved</p>
        <p class="mt-1 text-2xl font-bold text-emerald-800">{{ stats.approved }}</p>
      </div>
      <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 shadow-sm">
        <p class="text-xs font-medium uppercase text-rose-700">Rejected / Revision</p>
        <p class="mt-1 text-2xl font-bold text-rose-800">{{ stats.rejected }}</p>
      </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
      <form @submit.prevent="applyFilter" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex-1">
          <input
            v-model="search"
            type="text"
            placeholder="Search name, student ID, email, or study program..."
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
          />
        </div>
        <div class="w-full sm:w-48">
          <select
            v-model="status"
            @change="applyFilter"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
          >
            <option value="">All Statuses</option>
            <option value="Pending">Pending</option>
            <option value="Approved">Approved</option>
            <option value="Rejected">Rejected / Revision</option>
          </select>
        </div>
        <div class="flex gap-2">
          <button
            type="submit"
            :disabled="isFiltering"
            class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
          >
            Search
          </button>
          <button
            type="button"
            @click="resetFilter"
            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            Reset
          </button>
        </div>
      </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
            <tr>
              <th class="px-4 py-3">Student</th>
              <th class="px-4 py-3">Program / Cohort</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3">Advisory Notes</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            <tr v-if="students.data.length === 0">
              <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                No student records match the current filter.
              </td>
            </tr>

            <tr
              v-for="student in students.data"
              :key="getStudentId(student)"
              class="hover:bg-slate-50/70"
            >
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ student.name }}</div>
                <div class="text-xs text-slate-500">
                  ID: {{ student.nim || getStudentId(student) }} · {{ student.personal_email || student.email || '-' }}
                </div>
              </td>
              <td class="px-4 py-3.5">
                <div class="text-slate-800">{{ student.prodi || '-' }}</div>
                <div class="text-xs text-slate-500">{{ student.jurusan || student.angkatan || '-' }}</div>
              </td>
              <td class="px-4 py-3.5">
                <span
                  class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                  :class="statusBadgeClass(student.status_verifikasi)"
                >
                  {{ statusLabel(student.status_verifikasi) }}
                </span>
              </td>
              <td class="max-w-xs px-4 py-3.5 text-xs text-slate-600">
                <p v-if="student.catatan" class="line-clamp-2">{{ student.catatan }}</p>
                <span v-else class="italic text-slate-400">-</span>
              </td>
              <td class="whitespace-nowrap px-4 py-3.5 text-right">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="openDetail(student)"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                  >
                    View Details
                  </button>
                  <button
                    type="button"
                    :disabled="processingId === getStudentId(student)"
                    @click="approveStudent(student)"
                    class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40"
                  >
                    Approve
                  </button>
                  <button
                    type="button"
                    :disabled="processingId === getStudentId(student)"
                    @click="rejectStudent(student)"
                    class="rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-40"
                  >
                    Reject
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="students.links && students.links.length > 3"
        class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600"
      >
        <div>
          Showing {{ students.from || 0 }} - {{ students.to || 0 }} of {{ students.total || 0 }} records
        </div>
        <div class="flex flex-wrap gap-1">
          <template v-for="(link, idx) in students.links" :key="idx">
            <button
              v-if="link.url"
              type="button"
              @click="router.visit(link.url, { preserveScroll: true, preserveState: true })"
              class="rounded-lg border px-3 py-1.5 font-medium"
              :class="
                link.active
                  ? 'border-blue-600 bg-blue-600 text-white'
                  : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
              "
              v-html="link.label"
            />
            <span
              v-else
              class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-slate-400"
              v-html="link.label"
            />
          </template>
        </div>
      </div>
    </div>

    <div
      v-if="showDetailModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
      @click.self="closeDetailModal"
    >
      <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-xl">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-6 py-4">
          <h2 class="text-lg font-bold text-slate-900">Student Portfolio & Achievement Details</h2>
          <div class="flex items-center gap-2">
            <button
              v-if="selectedStudent && !loadingDetail"
              type="button"
              :disabled="syncingStudent"
              @click="syncStudentAcademic"
              class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
            >
              {{ syncingStudent ? 'Syncing...' : 'Sync IPK & PBL' }}
            </button>
            <button
              type="button"
              @click="closeDetailModal"
              class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
            >
              ✕
            </button>
          </div>
        </div>

        <div class="space-y-6 p-6 text-sm">
          <div v-if="loadingDetail" class="py-12 text-center text-slate-500">
            Loading student details...
          </div>

          <template v-else-if="selectedStudent">
            <div
              v-if="syncMeta"
              class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900"
            >
              <span>
                Last synced via <b>{{ syncMeta.source }}</b>
              </span>
              <span>{{ syncMeta.synced_at }}</span>
            </div>

            <div class="grid grid-cols-1 gap-4 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
              <div>
                <span class="text-xs text-slate-500">Full Name</span>
                <p class="font-semibold text-slate-900">{{ selectedStudent.name }}</p>
              </div>
              <div>
                <span class="text-xs text-slate-500">Student ID</span>
                <p class="font-semibold text-slate-900">{{ selectedStudent.nim || getStudentId(selectedStudent) }}</p>
              </div>
              <div>
                <span class="text-xs text-slate-500">Email</span>
                <p class="font-medium text-slate-800">{{ selectedStudent.email || selectedStudent.personal_email || '-' }}</p>
              </div>
              <div>
                <span class="text-xs text-slate-500">Program / Department</span>
                <p class="font-medium text-slate-800">
                  {{ selectedStudent.prodi || '-' }} ({{ selectedStudent.jurusan || selectedStudent.angkatan || '-' }})
                </p>
              </div>
              <div>
                <span class="text-xs text-slate-500">Validation Status</span>
                <div class="mt-0.5">
                  <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                    :class="statusBadgeClass(selectedStudent.status_verifikasi)"
                  >
                    {{ statusLabel(selectedStudent.status_verifikasi) }}
                  </span>
                </div>
              </div>
              <div>
                <span class="text-xs text-slate-500">GPA / Semester</span>
                <p class="font-medium text-slate-800">
                  {{ selectedStudent.ipk || selectedStudent.gpa || '-' }} / {{ selectedStudent.semester || '-' }}
                </p>
              </div>
            </div>

            <div>
              <h3 class="mb-2 border-b border-slate-200 pb-2 font-bold text-slate-800">
                Profile Summary / About
              </h3>
              <p class="whitespace-pre-line text-slate-700">
                {{ selectedStudent.about || selectedStudent.profile || 'No profile summary available.' }}
              </p>
            </div>

            <div>
              <h3 class="mb-2 border-b border-slate-200 pb-2 font-bold text-slate-800">
                Skills
              </h3>
              <p class="whitespace-pre-line text-slate-700">
                {{ selectedStudent.skill || selectedStudent.skills || '-' }}
              </p>
            </div>

            <div class="space-y-3">
              <h3 class="border-b border-slate-200 pb-2 font-bold text-slate-800">
                Portfolio Achievements & Activities Summary
              </h3>

              <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div
                  v-for="section in portfolioSections"
                  :key="section.key"
                  class="rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                >
                  <p class="text-xs font-bold text-slate-700">{{ section.label }}</p>

                  <template
                    v-if="
                      Array.isArray(selectedStudent[section.key]) &&
                      selectedStudent[section.key].length > 0
                    "
                  >
                    <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-slate-600">
                      <li v-for="(item, idx) in selectedStudent[section.key]" :key="idx">
                        {{
                          typeof item === 'string'
                            ? item
                            : item.title || item.name || JSON.stringify(item)
                        }}
                      </li>
                    </ul>
                  </template>
                  <p v-else class="mt-1.5 text-xs text-slate-400">
                    No synced data or not yet exposed by API.
                  </p>
                </div>
              </div>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4">
              <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wide text-blue-800">
                  Academic Advisor Endorsement / Validation Notes
                </p>
                <span class="rounded-full bg-blue-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                  {{
                    selectedStudent.status_verifikasi === 'Approved'
                      ? 'Endorsed'
                      : 'Needs Review'
                  }}
                </span>
              </div>

              <p class="mt-2 whitespace-pre-line break-words text-sm text-slate-700">
                {{
                  selectedStudent.recommendation_note ||
                  selectedStudent.catatan ||
                  'No advisory or endorsement notes recorded yet.'
                }}
              </p>
            </div>
          </template>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-3">
          <button
            type="button"
            @click="closeDetailModal"
            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  </div>
</template>