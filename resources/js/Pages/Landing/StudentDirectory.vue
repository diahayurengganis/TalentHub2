<script setup>
import { Link } from '@inertiajs/vue3'

const props = defineProps({
    students: {
        type: Array,
        default: () => [],
    },
})
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="border-b bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">
                <div>
                    <h1 class="text-2xl font-bold text-blue-900">
                        Polibatam TalentHub
                    </h1>
                    <p class="text-sm text-gray-500">
                        Student Talent Directory
                    </p>
                </div>

                <Link
                    href="/"
                    class="rounded-lg px-4 py-2 text-sm font-medium text-blue-600 hover:bg-blue-50"
                >
                    Home
                </Link>
            </div>
        </header>

        <!-- Content -->
        <main class="mx-auto max-w-7xl px-6 py-10">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-gray-900">
                    Student Directory
                </h2>

                <p class="mt-2 text-gray-600">
                    Temukan profil dan portofolio mahasiswa Politeknik Negeri Batam.
                </p>
            </div>

            <!-- Empty -->
            <div
                v-if="students.length === 0"
                class="rounded-2xl bg-white p-10 text-center shadow-sm"
            >
                <h3 class="text-lg font-semibold text-gray-800">
                    Belum ada data mahasiswa
                </h3>

                <p class="mt-2 text-gray-500">
                    Data mahasiswa belum tersedia.
                </p>
            </div>

            <!-- Student List -->
            <div
                v-else
                class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="student in students"
                    :key="student.id_mhs"
                    class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-1 hover:shadow-md"
                >
                    <div class="p-6">
                        <!-- Avatar -->
                        <div class="mb-4 flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-full bg-blue-100 text-xl font-bold text-blue-700"
                            >
                                <img
                                    v-if="student.profile?.profile_picture"
                                    :src="student.profile.profile_picture"
                                    :alt="student.name"
                                    class="h-full w-full object-cover"
                                />

                                <span v-else>
                                    {{ student.name?.charAt(0) }}
                                </span>
                            </div>

                            <div>
                                <h3 class="font-bold text-gray-900">
                                    {{ student.name }}
                                </h3>

                                <p class="text-sm text-gray-500">
                                    {{ student.id_mhs }}
                                </p>
                            </div>
                        </div>

                        <!-- Information -->
                        <div class="space-y-1 text-sm text-gray-600">
                            <p>
                                <span class="font-medium">Prodi:</span>
                                {{ student.prodi || '-' }}
                            </p>

                            <p>
                                <span class="font-medium">Jurusan:</span>
                                {{ student.jurusan || '-' }}
                            </p>
                        </div>

                        <!-- Button -->
                        <Link
                            :href="`/students/${student.id_mhs}`"
                            class="mt-5 block rounded-lg bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-blue-700"
                        >
                            View Public CV
                        </Link>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>