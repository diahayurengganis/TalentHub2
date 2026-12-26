<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AcademicSyncService
{
    /**
     * Sinkronisasi data IPK & PBL untuk satu mahasiswa berdasarkan id_mhs / NIM.
     */
    public function syncStudent(string $idMhs): array
    {
        $apiUrl = env('CAMPUS_SYNC_API_URL');
        $source = 'mock';
        $payload = null;

        // 1. Jika URL API kampus diisi di .env, coba ambil dari sana
        if (!empty($apiUrl)) {
            try {
                $response = Http::timeout(5)
                    ->acceptJson()
                    ->get(rtrim($apiUrl, '/') . "/students/{$idMhs}");

                if ($response->successful()) {
                    $payload = $response->json();
                    $source = 'campus_api';
                }
            } catch (\Throwable $e) {
                // Jika API kampus mati/timeout, diam-diam fallback ke data mock
                $payload = null;
            }
        }

        // 2. Fallback: Mode Mock (untuk demo PBL tanpa akses server kampus)
        if ($payload === null) {
            $payload = $this->getMockData($idMhs);
            $source = 'mock';
        }

        // 3. Simpan IPK ke tabel student_profile (jika kolomnya ada)
        if (Schema::hasTable('student_profile') && isset($payload['gpa'])) {
            $updateData = ['gpa' => $payload['gpa']];

            if (Schema::hasColumn('student_profile', 'updated_at')) {
                $updateData['updated_at'] = now();
            }

            DB::table('student_profile')->updateOrInsert(
                ['id_mhs' => $idMhs],
                $updateData
            );
        }

        return [
            'success' => true,
            'source' => $source,
            'synced_at' => now()->toDateTimeString(),
            'gpa' => $payload['gpa'] ?? null,
            'pbl' => $payload['pbl'] ?? [],
        ];
    }

    /**
     * Data contoh untuk simulasi sinkronisasi IPK & PBL.
     */
    private function getMockData(string $idMhs): array
    {
        return [
            'gpa' => '3.78',
            'pbl' => [
                'TalentHub Polibatam (Web Platform)',
                'Sistem Informasi Manajemen Akademik',
            ],
        ];
    }
}