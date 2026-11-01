<script setup>
defineProps({ partners: Array });
</script>

<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Manajemen Mitra Industri</h1>
    
    <div class="bg-white rounded-xl shadow overflow-hidden border border-gray-100">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50 border-b text-gray-600 text-sm">
            <th class="p-4">Nama Perusahaan</th>
            <th class="p-4">Sektor / Industri</th>
            <th class="p-4">Email Kontak</th>
            <th class="p-4">Status</th>
            <th class="p-4 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="partner in partners" :key="partner.id" class="border-b hover:bg-gray-50 text-sm">
            <td class="p-4 font-semibold text-gray-800">{{ partner.name }}</td>
            <td class="p-4 text-gray-600">{{ partner.sector }}</td>
            <td class="p-4 text-gray-600">{{ partner.email }}</td>
            <td class="p-4">
              <span :class="partner.status === 'Active' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'" class="px-3 py-1 rounded-full text-xs font-semibold">
                {{ partner.status }}
              </span>
            </td>
            <td class="p-4 text-center">
              <button class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-blue-700 transition">Kelola</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>