<?php

namespace App\Http\Controllers\TU;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TUController extends Controller
{
    // Menampilkan halaman login TU
    public function showLogin(Request $request)
    {
        if ($request->session()->get('tu_authenticated') === true) {
            return redirect()->route('tu.verifications.index');
        }

        return Inertia::render('TU/Login');
    }

    // Memproses login TU
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $demoUsername = (string) config('talenthub.tu_demo.username');
        $demoPassword = (string) config('talenthub.tu_demo.password');

        if (
            $demoUsername === '' ||
            $demoPassword === '' ||
            !hash_equals($demoUsername, $credentials['username']) ||
            !hash_equals($demoPassword, $credentials['password'])
        ) {
            return back()->withErrors([
                'username' => 'Username atau password TU salah.',
            ]);
        }

        $request->session()->regenerate();

        $request->session()->put([
            'tu_authenticated' => true,
            'tu_username' => $credentials['username'],
            'tu_last_activity' => time(),
        ]);

        return redirect()
            ->route('tu.verifications.index')
            ->with('success', 'Login TU berhasil.');
    }

    // Logout TU
    public function logout(Request $request)
    {
        $request->session()->forget([
            'tu_authenticated',
            'tu_username',
            'tu_last_activity',
        ]);

        $request->session()->regenerateToken();

        return redirect()
            ->route('tu.login')
            ->with('success', 'Logout TU berhasil.');
    }

    // Memastikan pengguna sudah login
    private function ensureTUAuthenticated(Request $request)
    {
        if ($request->session()->get('tu_authenticated') !== true) {
            return redirect()->route('tu.login');
        }

        return null;
    }

    // Dashboard verifikasi mahasiswa
    public function verificationIndex(Request $request)
    {
        if ($response = $this->ensureTUAuthenticated($request)) {
            return $response;
        }

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'All');

        $allowedStatuses = [
            'All',
            'Pending',
            'Approved',
            'Rejected',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'All';
        }

        // Mengambil data mahasiswa beserta profil dan verifikasinya
        $query = Student::query()
            ->leftJoin(
                'student_verifications',
                'students.id',
                '=',
                'student_verifications.id_mhs'
            )
            ->leftJoin(
                'student_profile',
                'students.id',
                '=',
                'student_profile.id_mhs'
            )
            ->select([
                'students.id as id_mhs',
                'students.name',
                'students.prodi',
                'students.jurusan',

                'student_verifications.status_verifikasi',

                'student_profile.profile as profile_bio',
                'student_profile.gpa',
                'student_profile.personal_email',
                'student_profile.profile_picture',
                'student_profile.address',
                'student_profile.phone',
                'student_profile.skill',
            ]);

        // Pencarian nama atau NIM
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('students.name', 'like', "%{$search}%")
                  ->orWhere('students.id', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan status verifikasi
        if ($status === 'Pending') {
            $query->where(function ($q) {
                $q->whereNull('student_verifications.id_mhs')
                  ->orWhereNull('student_verifications.status_verifikasi')
                  ->orWhere(
                      'student_verifications.status_verifikasi',
                      'Pending'
                  );
            });
        } elseif (in_array($status, ['Approved', 'Rejected'], true)) {
            $query->where(
                'student_verifications.status_verifikasi',
                $status
            );
        }

        // Pagination
        $students = $query
            ->orderBy('students.name')
            ->paginate(15)
            ->withQueryString();

        // Menyesuaikan data dengan frontend Inertia
        $students->getCollection()->transform(function ($student) {
            return [
                'id' => $student->id_mhs,
                'nim' => $student->id_mhs,
                'name' => $student->name,
                'prodi' => $student->prodi,
                'jurusan' => $student->jurusan,

                'status_verifikasi' =>
                    $student->status_verifikasi ?: 'Pending',

                'profile' => $student->profile_bio,
                'gpa' => $student->gpa,
                'personal_email' => $student->personal_email,
                'profile_picture' => $student->profile_picture,
                'address' => $student->address,
                'phone' => $student->phone,
                'skill' => $student->skill,

                // Kolom sosial media tidak ada di database
                'linkedin' => null,
                'instagram' => null,
                'twitter' => null,
                'facebook' => null,
            ];
        });

        // Total mahasiswa
        $totalStudents = Student::count();

        // Statistik Approved
        $approved = DB::table('student_verifications')
            ->join(
                'students',
                'students.id',
                '=',
                'student_verifications.id_mhs'
            )
            ->where('status_verifikasi', 'Approved')
            ->distinct()
            ->count('students.id');

        // Statistik Rejected
        $rejected = DB::table('student_verifications')
            ->join(
                'students',
                'students.id',
                '=',
                'student_verifications.id_mhs'
            )
            ->where('status_verifikasi', 'Rejected')
            ->distinct()
            ->count('students.id');

        // Statistik Pending
        $pending = max(
            0,
            $totalStudents - $approved - $rejected
        );

        return Inertia::render('TU/VerificationIndex', [
            'students' => $students,

            'stats' => [
                'total' => $totalStudents,
                'pending' => $pending,
                'approved' => $approved,
                'rejected' => $rejected,
            ],

            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    // Approve atau Reject verifikasi mahasiswa
    public function updateVerification(Request $request, $id)
    {
        if ($response = $this->ensureTUAuthenticated($request)) {
            return $response;
        }

        $validated = $request->validate([
            'status_verifikasi' =>
                'required|in:Approved,Rejected,Pending',
        ]);

        // Memastikan mahasiswa tersedia
        $student = Student::where('id', $id)->firstOrFail();

        $existing = DB::table('student_verifications')
            ->where('id_mhs', $student->id)
            ->first();

        if ($existing) {
            // Memperbarui data verifikasi
            DB::table('student_verifications')
                ->where('id_mhs', $student->id)
                ->update([
                    'status_verifikasi' =>
                        $validated['status_verifikasi'],
                    'verified_by' =>
                        $request->session()->get('tu_username'),
                    'updated_at' => now(),
                ]);
        } else {
            // Membuat data verifikasi baru
            DB::table('student_verifications')
                ->insert([
                    'id_mhs' => $student->id,
                    'status_verifikasi' =>
                        $validated['status_verifikasi'],
                    'verified_by' =>
                        $request->session()->get('tu_username'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return redirect()->back()->with(
            'success',
            'Status verifikasi berhasil disimpan.'
        );
    }
}
