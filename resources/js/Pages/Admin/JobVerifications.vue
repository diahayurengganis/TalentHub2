<script setup>
defineProps({ jobs: Array });
</script>

<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Verifikasi Lowongan Pekerjaan & Magang</h1>
    
    <div class="bg-white rounded-xl shadow overflow-hidden border border-gray-100">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50 border-b text-gray-600 text-sm">
            <th class="p-4">Perusahaan</th>
            <th class="p-4">Judul Lowongan</th>
            <th class="p-4">Tipe</th>
            <th class="p-4">Status</th>
            <th class="p-4 text-center">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="job in jobs" :key="job.id" class="border-b hover:bg-gray-50 text-sm">
            <td class="p-4 font-semibold text-gray-800">{{ job.company }}</td>
            <td class="p-4 text-gray-600">{{ job.title }}</td>
            <td class="p-4 text-gray-600">{{ job.type }}</td>
            <td class="p-4">
              <span class="bg-amber-100 text-amber-700 px-3 py-1 rounded-full text-xs font-semibold">
                {{ job.status }}
              </span>
            </td>
            <td class="p-4 text-center space-x-2">
              <button class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-green-700 transition">Setujui</button>
              <button class="bg-red-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-red-700 transition">Tolak</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>